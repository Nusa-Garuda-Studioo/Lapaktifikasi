<?php

namespace App\Services;

use App\Enums\StokStatus;
use App\Models\EventPromo;
use App\Models\MitraIndustri;
use App\Models\News;
use App\Models\Produk;
use App\Models\SettingWebsite;
use App\Models\StokAkun;
use App\Models\Testimoni;
use App\Models\Toko;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

class AppCacheService
{
    public const DOMAIN_LANDING = 'landing';
    public const DOMAIN_CATALOG = 'catalog';
    public const DOMAIN_SHOPS = 'shops';
    public const DOMAIN_EVENTS = 'events';
    public const DOMAIN_NEWS = 'news';
    public const DOMAIN_SITEMAP = 'sitemap';
    public const DOMAIN_DASHBOARD = 'dashboard';
    public const DOMAIN_SETTINGS = 'settings';

    public const ALL_DOMAINS = [
        self::DOMAIN_LANDING => 'Landing Page, Mitra & Testimoni',
        self::DOMAIN_CATALOG => 'Katalog, Detail Produk & Stok Publik',
        self::DOMAIN_SHOPS => 'Daftar Toko, Profil Toko & Review',
        self::DOMAIN_EVENTS => 'Event Promo, Flash Sale & War 12.12',
        self::DOMAIN_NEWS => 'Berita & Artikel Publik',
        self::DOMAIN_SITEMAP => 'Sitemap XML (SEO)',
        self::DOMAIN_DASHBOARD => 'Dashboard Admin/Seller & Live Badges',
        self::DOMAIN_SETTINGS => 'Pengaturan Website, Komisi & Tier',
    ];

    /** @var array<string, int> Cache in-memory versi domain per request untuk hemat roundtrip Redis */
    private static array $requestVersions = [];

    private static bool $redisDownForRequest = false;

    public static function clearRuntimeState(): void
    {
        self::$requestVersions = [];
        self::$redisDownForRequest = false;
    }

    /**
     * Ambil versi integer saat ini untuk domain tertentu (O(1)).
     */
    public function version(string $domain): int
    {
        if (isset(self::$requestVersions[$domain])) {
            return self::$requestVersions[$domain];
        }

        if (self::$redisDownForRequest) {
            return 1;
        }

        $verKey = "app_ver:{$domain}";
        try {
            $ver = Cache::get($verKey);
            if (!is_numeric($ver) || (int) $ver < 1) {
                Cache::forever($verKey, 1);
                $ver = 1;
            }
            $intVer = (int) $ver;
            self::$requestVersions[$domain] = $intVer;
            return $intVer;
        } catch (\Throwable $e) {
            $this->handleCacheFailure('version:' . $domain, $e);
            return 1;
        }
    }

    /**
     * Naikkan versi 1 atau beberapa domain (O(1) INCR — langsung menginvalidasi semua halaman/filter/pagination).
     *
     * @param string|array<int, string> $domains
     */
    public function bump(string|array $domains): void
    {
        $list = is_array($domains) ? $domains : [$domains];

        foreach (array_unique($list) as $domain) {
            $verKey = "app_ver:{$domain}";
            try {
                if (!Cache::has($verKey)) {
                    Cache::forever($verKey, 2);
                    self::$requestVersions[$domain] = 2;
                } else {
                    $newVer = (int) Cache::increment($verKey);
                    self::$requestVersions[$domain] = max(2, $newVer);
                }
            } catch (\Throwable $e) {
                $this->handleCacheFailure('bump:' . $domain, $e);
                unset(self::$requestVersions[$domain]);
            }

            $this->forgetLegacyKeysForDomain($domain);
        }
    }

    /**
     * Simpan & ambil data dari Redis dengan Versioned Key, Anti-Stampede Lock, dan Safe Fallback.
     */
    public function remember(
        string $domain,
        string $key,
        int $ttlSeconds,
        callable $callback,
        bool $useStampedeLock = true
    ): mixed {
        if (self::$redisDownForRequest || $ttlSeconds <= 0) {
            return $callback();
        }

        $fullKey = $this->buildVersionedKey($domain, $key);

        try {
            $cached = Cache::get($fullKey);
            if ($cached !== null) {
                return $cached;
            }
        } catch (\Throwable $e) {
            $this->handleCacheFailure('get:' . $fullKey, $e);
            return $callback();
        }

        // Anti-Stampede Lock untuk key panas agar ribuan user serentak tidak memukul DB bersamaan
        if ($useStampedeLock && !app()->runningUnitTests()) {
            $lock = null;
            try {
                $lock = Cache::lock("stampede:{$fullKey}", 8);
                if ($lock->block(3)) {
                    $secondCheck = Cache::get($fullKey);
                    if ($secondCheck !== null) {
                        return $secondCheck;
                    }

                    $value = $callback();
                    if ($value !== null) {
                        Cache::put($fullKey, $value, $ttlSeconds);
                    }
                    return $value;
                }
            } catch (\Throwable $e) {
                // Jika lock timeout atau driver tak mendukung lock, tetap lanjut hitung nilai dengan aman
            } finally {
                if ($lock) {
                    try {
                        $lock->release();
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        $value = $callback();
        if ($value !== null) {
            try {
                Cache::put($fullKey, $value, $ttlSeconds);
            } catch (\Throwable $e) {
                $this->handleCacheFailure('put:' . $fullKey, $e);
            }
        }

        return $value;
    }

    public function buildVersionedKey(string $domain, string $key): string
    {
        $ver = $this->version($domain);
        return "lp:{$domain}:v{$ver}:{$key}";
    }

    /**
     * Bersihkan seluruh cache pada 1 domain spesifik (aman, tidak menyentuh Session DB 2 atau Queue DB 0).
     */
    public function flushDomain(string $domain): void
    {
        $this->bump($domain);
    }

    /**
     * Bersihkan seluruh cache aplikasi (DB 1 Redis) tanpa menyentuh Session Login (DB 2) maupun Queue (DB 0).
     */
    public function flushAllPublic(): array
    {
        $flushedRedisDb = false;

        if (config('cache.default') === 'redis') {
            try {
                Redis::connection('cache')->flushdb();
                $flushedRedisDb = true;
            } catch (\Throwable $e) {
                $this->handleCacheFailure('flushdb', $e);
            }
        }

        self::$requestVersions = [];
        $this->bump(array_keys(self::ALL_DOMAINS));

        return [
            'flushed_redis_cache_db' => $flushedRedisDb,
            'domains_bumped' => array_keys(self::ALL_DOMAINS),
        ];
    }

    /**
     * Memanaskan cache halaman-halaman terpanas (Landing, Katalog, Toko, Event, News, Sitemap, Settings).
     *
     * @return array<string, mixed>
     */
    public function warmup(): array
    {
        $started = microtime(true);
        $warmed = [];

        // 1. Settings & Landing
        try {
            if (Schema::hasTable('setting_websites')) {
                SettingWebsite::getCached();
                $warmed['settings'] = true;
            }
        } catch (\Throwable $e) {
            $warmed['settings'] = 'skip: ' . $e->getMessage();
        }

        try {
            if (Schema::hasTable('tbl_produk') && Schema::hasTable('tbl_toko')) {
                $this->remember(self::DOMAIN_LANDING, 'home_produk_terbaru', 180, function () {
                    return Produk::publik()
                        ->with(['toko', 'tipeLayanan.varianLayanan'])
                        ->orderByDesc('id_produk')
                        ->limit(8)
                        ->get();
                }, false);

                $this->remember(self::DOMAIN_LANDING, 'home_toko_pilihan', 300, function () {
                    return Toko::where('status', 'aktif')
                        ->where('is_banned', false)
                        ->whereNotNull('slug')
                        ->orderByDesc('jumlah_review')
                        ->limit(8)
                        ->get();
                }, false);

                if (Schema::hasTable('mitra_industris')) {
                    $this->remember(self::DOMAIN_LANDING, 'mitras', 3600, function () {
                        return MitraIndustri::where('is_active', true)->orderBy('id', 'desc')->get();
                    }, false);
                }
                if (Schema::hasTable('testimonis')) {
                    $this->remember(self::DOMAIN_LANDING, 'testimonis', 3600, function () {
                        return Testimoni::where('is_active', true)->orderBy('id', 'desc')->get();
                    }, false);
                }

                $warmed['landing'] = true;
            }
        } catch (\Throwable $e) {
            $warmed['landing'] = 'skip: ' . $e->getMessage();
        }

        // 2. Event Featured & Active Variant Promo Map
        try {
            $eventService = app(EventPromoService::class);
            if ($eventService->hasEventTables()) {
                $eventService->getFeaturedBannerEvent();
                $eventService->getActiveVariantPromoMap();

                $liveEvents = EventPromo::visiblePublic()->get();
                $warService = app(WarDropService::class);
                foreach ($liveEvents as $ev) {
                    foreach ($ev->approvedItems()->get() as $it) {
                        if ($it->isWarProtected()) {
                            $warService->syncPool($it);
                        }
                    }
                }
                $warmed['events_and_war_pools'] = $liveEvents->count();
            }
        } catch (\Throwable $e) {
            $warmed['events_and_war_pools'] = 'skip: ' . $e->getMessage();
        }

        // 3. Berita terbaru halaman 1
        try {
            if (Schema::hasTable((new News())->getTable())) {
                app(NewsService::class)->getPublishedList(12);
                $warmed['news'] = true;
            }
        } catch (\Throwable $e) {
            $warmed['news'] = 'skip: ' . $e->getMessage();
        }

        // 4. Sitemap XML
        try {
            if (Schema::hasTable('tbl_produk')) {
                app(\App\Http\Controllers\SitemapController::class)->buildSitemapXml();
                $warmed['sitemap'] = true;
            }
        } catch (\Throwable $e) {
            $warmed['sitemap'] = 'skip: ' . $e->getMessage();
        }

        return [
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
            'warmed' => $warmed,
        ];
    }

    /**
     * Kumpulkan telemetri kesehatan Redis real-time untuk panel Admin Dashboard.
     *
     * @return array<string, mixed>
     */
    public function getRedisTelemetry(): array
    {
        $versions = [];
        foreach (array_keys(self::ALL_DOMAINS) as $domain) {
            $versions[$domain] = $this->version($domain);
        }

        $base = [
            'cache_store' => (string) config('cache.default'),
            'session_driver' => (string) config('session.driver'),
            'session_connection' => (string) (config('session.connection') ?: 'default'),
            'queue_connection' => (string) config('queue.default'),
            'redis_client' => (string) config('database.redis.client', 'predis'),
            'connected' => false,
            'ping_ms' => null,
            'redis_version' => null,
            'used_memory_human' => '-',
            'used_memory_peak_human' => '-',
            'maxmemory_human' => '-',
            'connected_clients' => 0,
            'uptime_days' => 0,
            'keyspace_hits' => 0,
            'keyspace_misses' => 0,
            'hit_ratio_percent' => null,
            'db_keys' => [
                'default_db0' => 0,
                'cache_db1' => 0,
                'session_db2' => 0,
            ],
            'domain_versions' => $versions,
            'error' => null,
        ];

        try {
            $t0 = microtime(true);
            $cacheConn = Redis::connection('cache');
            $pong = $cacheConn->ping();
            $pingMs = round((microtime(true) - $t0) * 1000, 2);

            if (!$pong) {
                $base['error'] = 'Redis tidak merespons PING.';
                return $base;
            }

            $base['connected'] = true;
            $base['ping_ms'] = $pingMs;

            $info = $cacheConn->info();
            $flat = $this->flattenRedisInfo($info);

            $hits = (int) ($flat['keyspace_hits'] ?? 0);
            $misses = (int) ($flat['keyspace_misses'] ?? 0);
            $total = $hits + $misses;

            $base['redis_version'] = $flat['redis_version'] ?? null;
            $base['used_memory_human'] = $flat['used_memory_human'] ?? '-';
            $base['used_memory_peak_human'] = $flat['used_memory_peak_human'] ?? '-';
            $base['maxmemory_human'] = !empty($flat['maxmemory_human']) && $flat['maxmemory_human'] !== '0B'
                ? $flat['maxmemory_human']
                : 'Unlimited';
            $base['connected_clients'] = (int) ($flat['connected_clients'] ?? 0);
            $base['uptime_days'] = (int) ($flat['uptime_in_days'] ?? 0);
            $base['keyspace_hits'] = $hits;
            $base['keyspace_misses'] = $misses;
            $base['hit_ratio_percent'] = $total > 0 ? round(($hits / $total) * 100, 1) : 100.0;

            $base['db_keys']['default_db0'] = (int) Redis::connection('default')->dbsize();
            $base['db_keys']['cache_db1'] = (int) $cacheConn->dbsize();
            $base['db_keys']['session_db2'] = (int) Redis::connection('session')->dbsize();
        } catch (\Throwable $e) {
            $base['connected'] = false;
            $base['error'] = $e->getMessage();
        }

        return $base;
    }

    /**
     * @param mixed $info
     * @return array<string, mixed>
     */
    private function flattenRedisInfo(mixed $info): array
    {
        if (!is_array($info)) {
            return [];
        }

        $flat = [];
        foreach ($info as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $ik => $iv) {
                    $flat[(string) $ik] = $iv;
                }
            } else {
                $flat[(string) $k] = $v;
            }
        }
        return $flat;
    }

    private function forgetLegacyKeysForDomain(string $domain): void
    {
        try {
            match ($domain) {
                self::DOMAIN_LANDING => (function () {
                    Cache::forget('landing_mitras');
                    Cache::forget('landing_testimonis');
                    Cache::forget('api_landing_home');
                })(),
                self::DOMAIN_EVENTS => (function () {
                    Cache::forget('event_promo_featured_banner');
                    Cache::forget('event_promo_active_variant_map');
                    Cache::forget('api_events_public_list');
                    Cache::forget('event_duabelas_data');
                    Cache::forget('war_mode_active_flag');
                })(),
                self::DOMAIN_SETTINGS => (function () {
                    Cache::forget('setting_website_global');
                    Cache::forget('setting_website_cached');
                    Cache::forget('api_payment_channels');
                })(),
                self::DOMAIN_NEWS => Cache::forget('api_landing_home'),
                default => null,
            };
        } catch (\Throwable $e) {
            // non-blocking
        }
    }

    private function handleCacheFailure(string $op, \Throwable $e): void
    {
        if (!self::$redisDownForRequest) {
            Log::warning("AppCacheService fallback ke DB ({$op}): " . $e->getMessage());
        }
        self::$redisDownForRequest = true;
    }
}
