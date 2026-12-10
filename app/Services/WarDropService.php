<?php

namespace App\Services;

use App\Enums\PembelianStatus;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\Pembelian;
use App\Models\User;
use App\Models\WarDropAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WarDropService
{
    private const ACQUIRE_LUA = <<<'LUA'
local stockKey = KEYS[1]
local userHash = KEYS[2]
local soldKey  = KEYS[3]
local userId   = ARGV[1]
local maxUser  = tonumber(ARGV[2])

if redis.call('EXISTS', stockKey) == 0 then
    return {-3, 0}
end

local used = tonumber(redis.call('HGET', userHash, userId) or '0')
if used >= maxUser then
    return {-2, tonumber(redis.call('GET', stockKey) or '0')}
end

local rem = tonumber(redis.call('GET', stockKey) or '0')
if rem <= 0 then
    redis.call('SETEX', soldKey, 3600, '1')
    return {-1, 0}
end

local after = redis.call('DECR', stockKey)
redis.call('HINCRBY', userHash, userId, 1)
if after <= 0 then
    redis.call('SETEX', soldKey, 3600, '1')
end
return {1, after}
LUA;

    private const RELEASE_LUA = <<<'LUA'
local stockKey = KEYS[1]
local userHash = KEYS[2]
local soldKey  = KEYS[3]
local userId   = ARGV[1]
local maxCap   = tonumber(ARGV[2])

if redis.call('EXISTS', stockKey) == 1 then
    local cur = tonumber(redis.call('GET', stockKey) or '0')
    if cur < maxCap then
        redis.call('INCR', stockKey)
    end
end

if userId ~= '' then
    local used = tonumber(redis.call('HGET', userHash, userId) or '0')
    if used > 1 then
        redis.call('HINCRBY', userHash, userId, -1)
    elseif used == 1 then
        redis.call('HDEL', userHash, userId)
    end
end

redis.call('DEL', soldKey)
return 1
LUA;

    private static ?bool $redisHealthy = null;
    private static ?bool $hasWarColumns = null;
    private static ?bool $hasAttemptTable = null;

    public static function resetRuntimeCaches(): void
    {
        self::$redisHealthy = null;
        self::$hasWarColumns = null;
        self::$hasAttemptTable = null;
    }

    public function hasWarColumns(): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::hasTable('tbl_event_item') && Schema::hasColumn('tbl_event_item', 'is_war_item');
        }

        if (self::$hasWarColumns === null) {
            self::$hasWarColumns = Schema::hasTable('tbl_event_item')
                && Schema::hasColumn('tbl_event_item', 'is_war_item');
        }

        return self::$hasWarColumns;
    }

    public function hasAttemptTable(): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::hasTable('tbl_war_drop_attempts');
        }

        if (self::$hasAttemptTable === null) {
            self::$hasAttemptTable = Schema::hasTable('tbl_war_drop_attempts');
        }

        return self::$hasAttemptTable;
    }

    /**
     * Cek apakah Redis aktif sebagai cache driver dan benar-benar sehat (fail-fast tanpa timeout berulang).
     */
    public function canUseRedis(): bool
    {
        if (config('cache.default') !== 'redis') {
            return false;
        }

        if (self::$redisHealthy !== null) {
            return self::$redisHealthy;
        }

        try {
            $pong = Redis::connection('cache')->ping();
            self::$redisHealthy = (bool) $pong;
        } catch (\Throwable $e) {
            Log::warning('WarDropService: Redis tidak tersedia, fallback ke mode DB Atomic.', [
                'error' => $e->getMessage(),
            ]);
            self::$redisHealthy = false;
        }

        return self::$redisHealthy;
    }

    public static function resolveClientIp(Request $request): string
    {
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP)) {
            return $cfIp;
        }

        return (string) ($request->ip() ?: '0.0.0.0');
    }

    /**
     * Cek apakah varian terikat item War yang masih terkunci sebelum waktu mulai_pada (anti colong start).
     */
    public function getPreStartLockedItemForVarian(int $idVarian): ?EventItem
    {
        if (!$this->hasWarColumns()) {
            return null;
        }

        $now = now();
        $cacheKey = "war_prestart_lock_v:{$idVarian}";

        $resolver = function () use ($idVarian, $now): ?int {
            $item = EventItem::where('id_varian', $idVarian)
                ->where('status', 'approved')
                ->where('is_war_item', true)
                ->where('war_lock_before_start', true)
                ->whereHas('event', function ($q) use ($now) {
                    $q->where('is_active', true)
                        ->where('mulai_pada', '>', $now)
                        ->where('selesai_pada', '>=', $now);
                })
                ->first();

            return $item?->id_event_item;
        };

        $lockedItemId = app()->runningUnitTests()
            ? $resolver()
            : Cache::remember($cacheKey, 5, $resolver);

        if (!$lockedItemId) {
            return null;
        }

        $item = EventItem::with('event')->find($lockedItemId);
        if ($item && $item->event && $item->event->mulai_pada && now()->lt($item->event->mulai_pada)) {
            return $item;
        }

        Cache::forget($cacheKey);
        return null;
    }

    /**
     * Cek apakah varian sedang menjadi item War aktif (untuk menutup celah bypass /api/v1/checkout).
     */
    public function getActiveWarItemForVarian(int $idVarian): ?EventItem
    {
        if (!$this->hasWarColumns()) {
            return null;
        }

        $now = now();

        return EventItem::with('event')
            ->where('id_varian', $idVarian)
            ->where('status', 'approved')
            ->where('is_war_item', true)
            ->whereHas('event', function ($q) use ($now) {
                $q->where('is_active', true)
                    ->where('mulai_pada', '<=', $now)
                    ->where('selesai_pada', '>=', $now);
            })
            ->first();
    }

    /**
     * Sinkronisasi pool War Redis/Cache dengan sisa kuota aktual di DB.
     */
    public function syncPool(EventItem $item): int
    {
        $item->refresh();
        $remaining = $item->remainingQuota();
        $id = $item->id_event_item;

        Cache::forget("war_item_soldout:{$id}");
        Cache::forget("war_item_snapshot:{$id}");
        if ($item->event) {
            Cache::forget("war_status_payload:{$item->event->slug}");
        }

        if ($remaining <= 0) {
            Cache::put("war_item_soldout:{$id}", true, 120);
        }

        if ($this->canUseRedis()) {
            try {
                $redis = Redis::connection('cache');
                $stockKey = $this->redisStockKey($id);
                $userHash = $this->redisUserHashKey($id);
                $soldKey = $this->redisSoldKey($id);

                $redis->setex($stockKey, 86400, (string) $remaining);
                $redis->del($userHash);

                // Rehydrate pemakai aktif dari DB agar batas per customer tetap akurat pasca sync
                $existingCounts = Pembelian::where('id_event_item', $id)
                    ->whereIn('status', [PembelianStatus::PENDING, PembelianStatus::SUCCESS])
                    ->join('tbl_customer', 'tbl_customer.id', '=', 'tbl_pembelian.id_customer')
                    ->selectRaw('tbl_customer.user_id, count(*) as total')
                    ->groupBy('tbl_customer.user_id')
                    ->pluck('total', 'user_id')
                    ->all();

                foreach ($existingCounts as $uid => $cnt) {
                    if ($uid) {
                        $redis->hset($userHash, (string) $uid, (string) $cnt);
                    }
                }
                if (!empty($existingCounts)) {
                    $redis->expire($userHash, 86400);
                }

                if ($remaining <= 0) {
                    $redis->setex($soldKey, 3600, '1');
                } else {
                    $redis->del($soldKey);
                }
            } catch (\Throwable $e) {
                Log::warning('WarDropService::syncPool Redis error: ' . $e->getMessage());
            }
        }

        return $remaining;
    }

    /**
     * Terbitkan Server-Signed Drop Token (hanya jika jam server >= mulai_pada dan stok belum habis).
     *
     * @return array<string, mixed>
     */
    public function issueDropToken(EventItem $item, User $user): array
    {
        $event = $item->event;
        $now = now();
        $serverNowMs = (int) round(microtime(true) * 1000);

        if (!$event || !$event->is_active || $item->status !== 'approved') {
            return [
                'ok' => false,
                'http_status' => 404,
                'status' => 'inactive',
                'message' => 'Item promo War tidak aktif.',
                'server_now_ms' => $serverNowMs,
            ];
        }

        if ($event->mulai_pada && $now->lt($event->mulai_pada)) {
            return [
                'ok' => false,
                'http_status' => 425,
                'status' => 'too_early',
                'message' => 'Drop belum dibuka. Tunggu sampai waktu mulai tepat pada jam server.',
                'server_now_ms' => $serverNowMs,
                'starts_at_ms' => $event->mulai_pada->getTimestampMs(),
            ];
        }

        if ($event->selesai_pada && $now->gt($event->selesai_pada)) {
            return [
                'ok' => false,
                'http_status' => 410,
                'status' => 'ended',
                'message' => 'Sesi War Event ini sudah berakhir.',
                'server_now_ms' => $serverNowMs,
            ];
        }

        if ($this->isFastSoldOut($item)) {
            return array_merge([
                'ok' => false,
                'http_status' => 200,
                'status' => 'sold_out',
                'message' => 'Maaf, kuota drop ini sudah habis.',
                'server_now_ms' => $serverNowMs,
            ], $this->getSoldOutSnapshot($item));
        }

        $nonce = Str::random(24);
        $payload = [
            'i' => (int) $item->id_event_item,
            'u' => (int) $user->id,
            'n' => $nonce,
            'iat' => $serverNowMs,
            'exp' => $now->copy()->addSeconds(45)->timestamp,
        ];

        $encoded = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, $this->signingSecret());

        return [
            'ok' => true,
            'http_status' => 200,
            'status' => 'ready',
            'drop_token' => $encoded . '.' . $sig,
            'expires_in' => 45,
            'server_now_ms' => $serverNowMs,
        ];
    }

    /**
     * Verifikasi & konsumsi single-use Server-Signed Drop Token.
     *
     * @return array{ok: bool, reason: string, nonce: ?string}
     */
    public function verifyAndConsumeDropToken(string $token, EventItem $item, User $user): array
    {
        $parts = explode('.', trim($token), 2);
        if (count($parts) !== 2) {
            return ['ok' => false, 'reason' => 'malformed', 'nonce' => null];
        }

        [$encoded, $sig] = $parts;
        $expectedSig = hash_hmac('sha256', $encoded, $this->signingSecret());
        if (!hash_equals($expectedSig, $sig)) {
            return ['ok' => false, 'reason' => 'invalid_signature', 'nonce' => null];
        }

        $padded = strtr($encoded, '-_', '+/');
        $rem = strlen($padded) % 4;
        if ($rem > 0) {
            $padded .= str_repeat('=', 4 - $rem);
        }

        $payload = json_decode((string) base64_decode($padded, true), true);
        if (!is_array($payload)) {
            return ['ok' => false, 'reason' => 'invalid_payload', 'nonce' => null];
        }

        if ((int) ($payload['i'] ?? 0) !== (int) $item->id_event_item) {
            return ['ok' => false, 'reason' => 'item_mismatch', 'nonce' => null];
        }

        if ((int) ($payload['u'] ?? 0) !== (int) $user->id) {
            return ['ok' => false, 'reason' => 'user_mismatch', 'nonce' => null];
        }

        if ((int) ($payload['exp'] ?? 0) < now()->timestamp) {
            return ['ok' => false, 'reason' => 'expired', 'nonce' => null];
        }

        $nonce = (string) ($payload['n'] ?? '');
        if ($nonce === '') {
            return ['ok' => false, 'reason' => 'missing_nonce', 'nonce' => null];
        }

        // Konsumsi nonce sekali pakai secara atomik (anti-replay)
        $consumed = Cache::add("war_drop_nonce:{$nonce}", 1, 90);
        if (!$consumed) {
            return ['ok' => false, 'reason' => 'replay', 'nonce' => $nonce];
        }

        return ['ok' => true, 'reason' => 'ok', 'nonce' => $nonce];
    }

    /**
     * O(1) Fail-Fast Atomic Pre-Gate (Redis Lua primary, DB Atomic Conditional Update fallback).
     *
     * @return array{acquired: bool, reason: string, mode: string, quota_pre_reserved: bool, remaining: int}
     */
    public function tryAcquireSlot(EventItem $item, User $user, int $customerId): array
    {
        $id = $item->id_event_item;
        $maxPerCustomer = max(1, (int) ($item->max_per_customer ?: $item->event?->default_max_per_customer ?: 1));

        // 1. Fast-fail cek memori/cache soldout sebelum menyentuh DB atau Redis Lua
        if ($this->isFastSoldOut($item)) {
            $this->incrementSoldOutHitCounter($id);
            return [
                'acquired' => false,
                'reason' => 'sold_out',
                'mode' => 'fast_cache',
                'quota_pre_reserved' => false,
                'remaining' => 0,
            ];
        }

        // 2. Jalur Primary: Redis Atomic Lua Script (<1ms, 0 DB connection untuk yang kalah)
        if ($this->canUseRedis()) {
            try {
                $redis = Redis::connection('cache');
                $keys = [
                    $this->redisStockKey($id),
                    $this->redisUserHashKey($id),
                    $this->redisSoldKey($id),
                ];

                $res = $redis->eval(self::ACQUIRE_LUA, 3, $keys[0], $keys[1], $keys[2], (string) $user->id, (string) $maxPerCustomer);
                $code = (int) ($res[0] ?? -3);
                $remaining = max(0, (int) ($res[1] ?? 0));

                if ($code === -3) {
                    // Pool Redis belum terinisialisasi -> sync dari DB lalu coba 1x lagi
                    $this->syncPool($item);
                    $res = $redis->eval(self::ACQUIRE_LUA, 3, $keys[0], $keys[1], $keys[2], (string) $user->id, (string) $maxPerCustomer);
                    $code = (int) ($res[0] ?? -1);
                    $remaining = max(0, (int) ($res[1] ?? 0));
                }

                if ($code === 1) {
                    if ($remaining <= 0) {
                        Cache::put("war_item_soldout:{$id}", true, 120);
                    }
                    return [
                        'acquired' => true,
                        'reason' => 'ok',
                        'mode' => 'redis_lua',
                        'quota_pre_reserved' => false,
                        'remaining' => $remaining,
                    ];
                }

                if ($code === -2) {
                    return [
                        'acquired' => false,
                        'reason' => 'limit_reached',
                        'mode' => 'redis_lua',
                        'quota_pre_reserved' => false,
                        'remaining' => $remaining,
                    ];
                }

                Cache::put("war_item_soldout:{$id}", true, 120);
                $this->incrementSoldOutHitCounter($id);
                return [
                    'acquired' => false,
                    'reason' => 'sold_out',
                    'mode' => 'redis_lua',
                    'quota_pre_reserved' => false,
                    'remaining' => 0,
                ];
            } catch (\Throwable $e) {
                Log::warning('WarDropService Redis eval gagal, fallback ke DB Atomic: ' . $e->getMessage());
                self::$redisHealthy = false;
            }
        }

        // 3. Jalur Fallback Non-Redis: cek batas per customer lalu 1 query Atomic Conditional Update (tanpa lock antrean)
        $usedByCustomer = Pembelian::where('id_customer', $customerId)
            ->where('id_event_item', $id)
            ->whereIn('status', [PembelianStatus::PENDING, PembelianStatus::SUCCESS])
            ->count();

        if ($usedByCustomer >= $maxPerCustomer) {
            return [
                'acquired' => false,
                'reason' => 'limit_reached',
                'mode' => 'db_atomic',
                'quota_pre_reserved' => false,
                'remaining' => $item->remainingQuota(),
            ];
        }

        $affected = DB::table('tbl_event_item')
            ->where('id_event_item', $id)
            ->where('status', 'approved')
            ->whereRaw('(kuota_terpakai + kuota_direservasi) < kuota_promo')
            ->update([
                'kuota_direservasi' => DB::raw('kuota_direservasi + 1'),
                'updated_at' => now(),
            ]);

        if ($affected === 0) {
            Cache::put("war_item_soldout:{$id}", true, 120);
            $this->incrementSoldOutHitCounter($id);
            return [
                'acquired' => false,
                'reason' => 'sold_out',
                'mode' => 'db_atomic',
                'quota_pre_reserved' => false,
                'remaining' => 0,
            ];
        }

        $item->refresh();
        $rem = $item->remainingQuota();
        if ($rem <= 0) {
            Cache::put("war_item_soldout:{$id}", true, 120);
        }

        return [
            'acquired' => true,
            'reason' => 'ok',
            'mode' => 'db_atomic',
            'quota_pre_reserved' => true,
            'remaining' => $rem,
        ];
    }

    /**
     * Kembalikan slot ke War Pool saat rollback error DB, batal bayar, atau TTL 5 menit habis.
     */
    public function releaseSlot(EventItem $item, ?int $userId = null, bool $decrementDbReserved = false): void
    {
        $id = $item->id_event_item;

        if ($decrementDbReserved) {
            DB::table('tbl_event_item')
                ->where('id_event_item', $id)
                ->where('kuota_direservasi', '>', 0)
                ->update([
                    'kuota_direservasi' => DB::raw('kuota_direservasi - 1'),
                    'updated_at' => now(),
                ]);
        }

        Cache::forget("war_item_soldout:{$id}");
        Cache::forget("war_item_snapshot:{$id}");
        if ($item->event) {
            Cache::forget("war_status_payload:{$item->event->slug}");
        }

        if ($this->canUseRedis()) {
            try {
                $redis = Redis::connection('cache');
                $redis->eval(
                    self::RELEASE_LUA,
                    3,
                    $this->redisStockKey($id),
                    $this->redisUserHashKey($id),
                    $this->redisSoldKey($id),
                    $userId ? (string) $userId : '',
                    (string) $item->kuota_promo
                );
            } catch (\Throwable $e) {
                Log::warning('WarDropService::releaseSlot Redis error: ' . $e->getMessage());
            }
        }
    }

    public function isFastSoldOut(EventItem $item): bool
    {
        $id = $item->id_event_item;
        if (Cache::get("war_item_soldout:{$id}") === true) {
            return true;
        }

        if ($this->canUseRedis()) {
            try {
                $sold = Redis::connection('cache')->get($this->redisSoldKey($id));
                if ($sold === '1' || $sold === 1) {
                    Cache::put("war_item_soldout:{$id}", true, 120);
                    return true;
                }
            } catch (\Throwable $e) {
                // fallback
            }
        }

        return false;
    }

    /**
     * Ambil snapshot pemenang & kecepatan habis (di-cache 5 detik agar 6.999 user kalah tidak memukul DB).
     *
     * @return array<string, mixed>
     */
    public function getSoldOutSnapshot(EventItem $item): array
    {
        $id = $item->id_event_item;
        $cacheKey = "war_item_snapshot:{$id}";

        $resolver = function () use ($id): array {
            $fresh = EventItem::find($id);
            $winnerName = $fresh?->war_winner_display_name ?? null;
            $elapsedMs = $fresh?->war_elapsed_ms ?? null;

            return [
                'winner_display_name' => $winnerName,
                'elapsed_ms' => $elapsedMs !== null ? (int) $elapsedMs : null,
                'elapsed_seconds' => $elapsedMs !== null ? round(((int) $elapsedMs) / 1000, 2) : null,
                'kuota_promo' => (int) ($fresh?->kuota_promo ?? 0),
                'remaining' => $fresh ? $fresh->remainingQuota() : 0,
            ];
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return Cache::remember($cacheKey, 5, $resolver);
    }

    public function forgetEventStatusCache(?EventPromo $event): void
    {
        if ($event) {
            Cache::forget("war_status_payload:{$event->slug}");
            Cache::forget("live_event_payload:{$event->slug}");
            Cache::forget("event_public_show:{$event->slug}");
        }
        Cache::forget('event_duabelas_data');
        app(AppCacheService::class)->bump([
            AppCacheService::DOMAIN_EVENTS,
            AppCacheService::DOMAIN_CATALOG,
            AppCacheService::DOMAIN_DASHBOARD,
        ]);
    }

    public function recordAttempt(
        int $eventItemId,
        ?int $userId,
        ?int $pembelianId,
        string $status,
        ?int $elapsedMs,
        Request $request,
        ?string $dropTokenNonce = null
    ): void {
        if (!$this->hasAttemptTable()) {
            return;
        }

        // Untuk sold_out massal (6.999 user), hindari banjir INSERT DB: simpan 25 sampel awal saja
        if ($status === 'sold_out') {
            $hits = $this->incrementSoldOutHitCounter($eventItemId);
            if ($hits > 25) {
                return;
            }
        }

        try {
            WarDropAttempt::create([
                'id_event_item' => $eventItemId,
                'user_id' => $userId,
                'id_pembelian' => $pembelianId,
                'status' => $status,
                'elapsed_ms' => $elapsedMs,
                'ip_address' => substr(self::resolveClientIp($request), 0, 45),
                'user_agent_hash' => hash('sha256', (string) $request->userAgent()),
                'drop_token_id' => $dropTokenNonce ? substr($dropTokenNonce, 0, 64) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('WarDropService::recordAttempt error: ' . $e->getMessage());
        }
    }

    public function getSoldOutHitCount(int $eventItemId): int
    {
        return (int) Cache::get("war_item_soldout_hits:{$eventItemId}", 0);
    }

    private function incrementSoldOutHitCounter(int $eventItemId): int
    {
        $key = "war_item_soldout_hits:{$eventItemId}";
        try {
            if (!Cache::has($key)) {
                Cache::put($key, 1, 86400);
                return 1;
            }
            return (int) Cache::increment($key);
        } catch (\Throwable $e) {
            return 1;
        }
    }

    private function signingSecret(): string
    {
        return (string) config('app.key', 'lapaktifikasi-war-secret');
    }

    private function redisStockKey(int $id): string
    {
        return "war:item:{$id}:stock";
    }

    private function redisUserHashKey(int $id): string
    {
        return "war:item:{$id}:users";
    }

    private function redisSoldKey(int $id): string
    {
        return "war:item:{$id}:soldout";
    }
}
