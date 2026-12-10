<?php

namespace App\Http\Controllers;

use App\Enums\PembelianStatus;
use App\Enums\Role;
use App\Enums\StokStatus;
use App\Exceptions\StokHabisException;
use App\Models\CustomerModel;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\Pembelian;
use App\Models\PembelianPaymentAttempt;
use App\Models\StokAkun;
use App\Services\PaymentProcessingService;
use App\Services\TurnstileService;
use App\Services\WarDropService;
use App\Services\WarModeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WarDropController extends Controller
{
    public function __construct(
        protected WarDropService $warService,
        protected WarModeService $warModeService,
        protected TurnstileService $turnstileService
    ) {}

    /**
     * Endpoint ultra-ringan status War Event (micro-cached 2 detik) + jam server akurat.
     */
    public function status(string $slug): JsonResponse
    {
        $serverNowMs = (int) round(microtime(true) * 1000);
        $cacheKey = "war_status_payload:{$slug}";

        $resolver = function () use ($slug): ?array {
            $event = EventPromo::with(['approvedItems.varianLayanan.tipeLayanan.produk'])
                ->where('slug', $slug)
                ->first();

            if (!$event) {
                return null;
            }

            $now = now();
            $phase = $event->phase();

            $itemsPayload = [];
            foreach ($event->approvedItems as $item) {
                $remaining = $item->remainingQuota();
                $itemStatus = 'live';
                if ($phase === 'ended' || !$event->is_active) {
                    $itemStatus = 'ended';
                } elseif ($event->mulai_pada && $now->lt($event->mulai_pada)) {
                    $itemStatus = 'upcoming';
                } elseif ($remaining <= 0) {
                    $itemStatus = 'sold_out';
                }

                $itemsPayload[$item->id_event_item] = [
                    'id_event_item' => (int) $item->id_event_item,
                    'id_varian' => (int) $item->id_varian,
                    'is_war_item' => $item->isWarProtected(),
                    'is_free' => $item->isFreeDrop(),
                    'harga_normal' => (int) round((float) $item->harga_normal_snapshot),
                    'harga_promo' => (int) round((float) $item->harga_promo),
                    'kuota_promo' => (int) $item->kuota_promo,
                    'remaining' => $remaining,
                    'status' => $itemStatus,
                    'payment_ttl_minutes' => $item->effectivePaymentTtlMinutes(),
                    'winner_display_name' => $item->war_winner_display_name ?? null,
                    'elapsed_ms' => $item->war_elapsed_ms !== null ? (int) $item->war_elapsed_ms : null,
                    'elapsed_seconds' => $item->war_elapsed_ms !== null ? round(((int) $item->war_elapsed_ms) / 1000, 2) : null,
                ];
            }

            return [
                'event' => [
                    'id_event' => (int) $event->id_event,
                    'slug' => $event->slug,
                    'nama_event' => $event->nama_event,
                    'phase' => $phase,
                    'is_active' => (bool) $event->is_active,
                    'mulai_pada_ms' => $event->mulai_pada?->getTimestampMs(),
                    'selesai_pada_ms' => $event->selesai_pada?->getTimestampMs(),
                ],
                'items' => $itemsPayload,
            ];
        };

        $data = app()->runningUnitTests()
            ? $resolver()
            : Cache::remember($cacheKey, 2, $resolver);

        if ($data === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Event tidak ditemukan.',
                'server_now_ms' => $serverNowMs,
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'server_now_ms' => $serverNowMs,
            'war_mode' => $this->warModeService->isActive(),
            'turnstile_enabled' => $this->turnstileService->isEnabled(),
            'event' => $data['event'],
            'items' => $data['items'],
        ]);
    }

    /**
     * Terbitkan Server-Signed Drop Token (hanya aktif saat jam server >= mulai_pada).
     */
    public function token(Request $request, int $eventItem): JsonResponse
    {
        $user = Auth::user();
        if (!$user || (int) $user->role_id !== Role::CUSTOMER->value) {
            return response()->json([
                'ok' => false,
                'status' => 'forbidden',
                'message' => 'Hanya akun pelanggan yang dapat mengikuti War Event.',
            ], 403);
        }

        $item = EventItem::with('event')->find($eventItem);
        if (!$item) {
            return response()->json([
                'ok' => false,
                'status' => 'not_found',
                'message' => 'Item War tidak ditemukan.',
            ], 404);
        }

        $result = $this->warService->issueDropToken($item, $user);
        $httpStatus = (int) ($result['http_status'] ?? 200);
        unset($result['http_status']);

        return response()->json($result, $httpStatus);
    }

    /**
     * Klaim 1-Klik Item War (Rp 0 Instan atau Berbayar TTL 5 Menit) via Dual-Mode Atomic Gate.
     */
    public function claim(Request $request, int $eventItem): JsonResponse
    {
        $serverNowMs = (int) round(microtime(true) * 1000);
        $user = Auth::user();

        if (!$user || (int) $user->role_id !== Role::CUSTOMER->value) {
            return response()->json([
                'ok' => false,
                'status' => 'forbidden',
                'message' => 'Klaim War hanya tersedia untuk akun Pelanggan.',
                'server_now_ms' => $serverNowMs,
            ], 403);
        }

        $item = EventItem::with(['event', 'varianLayanan.tipeLayanan.produk.toko'])->find($eventItem);
        if (!$item || $item->status !== 'approved' || !$item->event || !$item->event->is_active) {
            return response()->json([
                'ok' => false,
                'status' => 'inactive',
                'message' => 'Item promo War tidak aktif atau tidak ditemukan.',
                'server_now_ms' => $serverNowMs,
            ], 404);
        }

        $event = $item->event;
        $now = now();

        // 1. Pre-start lock berbasis jam server (anti colong start / clock skew client)
        if ($event->mulai_pada && $now->lt($event->mulai_pada)) {
            $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'rejected_early', null, $request);

            return response()->json([
                'ok' => false,
                'status' => 'too_early',
                'message' => 'Sesi War belum dibuka. Tunggu hingga hitung mundur jam server selesai.',
                'server_now_ms' => $serverNowMs,
                'starts_at_ms' => $event->mulai_pada->getTimestampMs(),
            ], 425);
        }

        if ($event->selesai_pada && $now->gt($event->selesai_pada)) {
            return response()->json([
                'ok' => false,
                'status' => 'ended',
                'message' => 'Sesi War Event ini sudah berakhir.',
                'server_now_ms' => $serverNowMs,
            ], 410);
        }

        // 2. Verifikasi Cloudflare Turnstile (anti-bot)
        $turnstileToken = (string) ($request->input('turnstile_token') ?: $request->input('cf-turnstile-response') ?: '');
        $turnstileCheck = $this->turnstileService->verify($turnstileToken, $request);
        if (!$turnstileCheck['ok']) {
            $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'rejected_bot', null, $request);

            return response()->json([
                'ok' => false,
                'status' => 'turnstile_failed',
                'message' => $turnstileCheck['message'],
                'server_now_ms' => $serverNowMs,
            ], 422);
        }

        // 3. Verifikasi & konsumsi Server-Signed Single-Use Drop Token (anti direct script & replay)
        $dropToken = (string) $request->input('drop_token', '');
        $tokenCheck = $this->warService->verifyAndConsumeDropToken($dropToken, $item, $user);
        if (!$tokenCheck['ok']) {
            $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'rejected_bot', null, $request, $tokenCheck['nonce']);

            return response()->json([
                'ok' => false,
                'status' => 'invalid_token',
                'message' => 'Token keamanan drop tidak valid atau sudah dipakai. Silakan klik sekali lagi.',
                'server_now_ms' => $serverNowMs,
            ], 403);
        }

        // Pastikan profil customer ada (ramah user baru daftar di H-0)
        $customerDefaults = Schema::hasColumn('tbl_customer', 'nama_customer')
            ? ['nama_customer' => $user->name ?: 'Pelanggan']
            : [];
        $customer = CustomerModel::firstOrCreate(
            ['user_id' => $user->id],
            $customerDefaults
        );

        // 4. O(1) Fail-Fast Atomic Pre-Gate (6.999 user kalah ditolak sebelum membuka transaksi DB)
        $slot = $this->warService->tryAcquireSlot($item, $user, (int) $customer->id);
        if (!$slot['acquired']) {
            if ($slot['reason'] === 'limit_reached') {
                $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'rejected_limit', null, $request, $tokenCheck['nonce']);

                return response()->json([
                    'ok' => false,
                    'status' => 'limit_reached',
                    'message' => 'Anda sudah mengklaim item War ini sebelumnya (batas 1 klaim per akun).',
                    'server_now_ms' => $serverNowMs,
                ], 409);
            }

            $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'sold_out', null, $request, $tokenCheck['nonce']);
            $snapshot = $this->warService->getSoldOutSnapshot($item);

            return response()->json(array_merge([
                'ok' => false,
                'status' => 'sold_out',
                'message' => 'Maaf, kuota drop ini sudah habis dimenangkan peserta lain.',
                'redirect_promo_anchor' => '#diskon-app',
                'server_now_ms' => $serverNowMs,
            ], $snapshot), 200);
        }

        // 5. Hanya pemenang slot (misal 1 dari 7.000) yang masuk transaksi DB!
        $elapsedMs = $event->mulai_pada
            ? max(0, (int) round((microtime(true) * 1000) - $event->mulai_pada->getTimestampMs()))
            : 0;
        $maskedWinner = EventItem::maskWinnerName($user->name ?: $customer->nama_customer);
        $ttlMinutes = $item->effectivePaymentTtlMinutes();

        try {
            $txResult = DB::transaction(function () use ($item, $customer, $slot, $elapsedMs, $maskedWinner, $ttlMinutes) {
                $lockedItem = EventItem::with(['event', 'varianLayanan.tipeLayanan.produk.toko'])
                    ->where('id_event_item', $item->id_event_item)
                    ->lockForUpdate()
                    ->first();

                if (!$lockedItem || $lockedItem->status !== 'approved' || !$lockedItem->event?->isLive()) {
                    throw new \RuntimeException('Sesi War Event ini sudah tidak aktif.');
                }

                $maxPerCustomer = max(1, (int) ($lockedItem->max_per_customer ?: $lockedItem->event->default_max_per_customer ?: 1));
                $usedCount = Pembelian::where('id_customer', $customer->id)
                    ->where('id_event_item', $lockedItem->id_event_item)
                    ->whereIn('status', [PembelianStatus::PENDING, PembelianStatus::SUCCESS])
                    ->count();

                if ($usedCount >= $maxPerCustomer) {
                    throw new \RuntimeException('Anda sudah mencapai batas klaim untuk item War ini.');
                }

                // Jika lewat Redis Lua, increment kuota_direservasi di DB sekarang secara atomik
                if (!$slot['quota_pre_reserved']) {
                    if (!$lockedItem->hasRemainingQuota()) {
                        throw new StokHabisException('Kuota War Event sudah habis.');
                    }
                    $lockedItem->increment('kuota_direservasi');
                    $lockedItem->refresh();
                }

                $varian = $lockedItem->varianLayanan;
                $produk = $varian?->tipeLayanan?->produk;
                if (!$varian || !$produk) {
                    throw new \RuntimeException('Data produk atau varian tidak lengkap.');
                }

                $isDigital = $produk->tipe_produk === 'digital';
                $stok = null;

                if (!$isDigital) {
                    $stokQuery = StokAkun::where('id_varian', $varian->id_varian)
                        ->where('status', StokStatus::TERSEDIA)
                        ->orderBy('created_at', 'asc');

                    if (DB::getDriverName() === 'mysql') {
                        $stokQuery->lock('for update skip locked');
                    } else {
                        $stokQuery->lockForUpdate();
                    }

                    $stok = $stokQuery->first();
                    if (!$stok) {
                        throw new StokHabisException('Stok akun fisik untuk varian ini sudah habis.');
                    }
                }

                $hargaNormal = (float) $varian->harga;
                $hargaPromo = min($hargaNormal, round((float) $lockedItem->harga_promo));
                $isFree = ((int) round($hargaPromo)) <= 0;
                $potonganEvent = max(0.0, $hargaNormal - $hargaPromo);
                $reservedUntil = now()->addMinutes($ttlMinutes);

                if ($stok) {
                    $stok->update([
                        'status' => StokStatus::RESERVED,
                        'reserved_at' => now(),
                        'reserved_expired_at' => $reservedUntil,
                    ]);
                }

                $pembelian = Pembelian::create([
                    'order_id' => (string) Str::ulid(),
                    'id_customer' => $customer->id,
                    'id_varian' => $varian->id_varian,
                    'id_stok' => $stok?->id_stok,
                    'harga_saat_beli' => $hargaPromo,
                    'id_event_item' => $lockedItem->id_event_item,
                    'harga_normal_sebelum_promo' => $hargaNormal,
                    'potongan_event' => $potonganEvent,
                    'nominal_diskon' => 0,
                    'status' => PembelianStatus::PENDING,
                    'reserved_until' => $reservedUntil,
                ]);

                if ($stok) {
                    $stok->update(['id_pembelian' => $pembelian->id_pembelian]);
                }

                if (Schema::hasTable('tbl_pembelian_payment_attempts')) {
                    PembelianPaymentAttempt::create([
                        'id_pembelian' => $pembelian->id_pembelian,
                        'order_id' => $pembelian->order_id,
                        'status' => 'active',
                    ]);
                }

                // Catat transparansi pemenang & kecepatan habis pada EventItem
                if (Schema::hasColumn('tbl_event_item', 'war_winner_display_name') && !$lockedItem->hasRemainingQuota()) {
                    $lockedItem->update([
                        'war_sold_out_at' => now(),
                        'war_elapsed_ms' => $elapsedMs,
                        'war_winner_display_name' => $maskedWinner,
                    ]);
                }

                return [
                    'pembelian' => $pembelian,
                    'is_free' => $isFree,
                    'reserved_until_ms' => $reservedUntil->getTimestampMs(),
                    'is_digital' => $isDigital,
                ];
            });

            /** @var Pembelian $pembelian */
            $pembelian = $txResult['pembelian'];

            // Untuk Main Prize Rp 0: langsung konfirmasi lunas otomatis via PaymentProcessingService
            if ($txResult['is_free']) {
                app(PaymentProcessingService::class)->markAsSuccess($pembelian, [
                    'payment_type' => 'war_drop_free',
                    'payment_gateway' => 'war_drop',
                    'gross_amount' => 0,
                    'transaction_id' => 'WAR-' . $pembelian->order_id,
                ]);

                $this->warService->recordAttempt(
                    $item->id_event_item,
                    $user->id,
                    $pembelian->id_pembelian,
                    'won',
                    $elapsedMs,
                    $request,
                    $tokenCheck['nonce']
                );
                $this->warService->forgetEventStatusCache($event);

                return response()->json([
                    'ok' => true,
                    'status' => 'won',
                    'is_free' => true,
                    'message' => 'Selamat! Anda berhasil memenangkan Main Prize Rp 0!',
                    'order_id' => $pembelian->order_id,
                    'order_url' => route('premium.riwayat'),
                    'credential_url' => $txResult['is_digital']
                        ? route('premium.digital.download', $pembelian->order_id)
                        : route('premium.kredensial', $pembelian->order_id),
                    'winner_display_name' => $maskedWinner,
                    'elapsed_ms' => $elapsedMs,
                    'elapsed_seconds' => round($elapsedMs / 1000, 2),
                    'server_now_ms' => (int) round(microtime(true) * 1000),
                ], 200);
            }

            // Untuk item War berbayar (Diskon 90%): TTL 5 menit -> arahkan ke halaman pembayaran
            $this->warService->recordAttempt(
                $item->id_event_item,
                $user->id,
                $pembelian->id_pembelian,
                'reserved',
                $elapsedMs,
                $request,
                $tokenCheck['nonce']
            );
            $this->warService->forgetEventStatusCache($event);

            return response()->json([
                'ok' => true,
                'status' => 'reserved',
                'is_free' => false,
                'message' => "Slot promo berhasil diamankan! Selesaikan pembayaran dalam {$ttlMinutes} menit sebelum kuota dilepas kembali.",
                'order_id' => $pembelian->order_id,
                'payment_url' => route('metode_pembayaran', $pembelian->order_id),
                'payment_ttl_minutes' => $ttlMinutes,
                'reserved_until_ms' => $txResult['reserved_until_ms'],
                'elapsed_ms' => $elapsedMs,
                'elapsed_seconds' => round($elapsedMs / 1000, 2),
                'server_now_ms' => (int) round(microtime(true) * 1000),
            ], 200);
        } catch (StokHabisException $e) {
            // Kembalikan slot jika stok fisik ternyata kosong
            $this->warService->releaseSlot($item, $user->id, $slot['quota_pre_reserved']);
            $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'sold_out', $elapsedMs, $request, $tokenCheck['nonce']);
            $snapshot = $this->warService->getSoldOutSnapshot($item);

            return response()->json(array_merge([
                'ok' => false,
                'status' => 'sold_out',
                'message' => 'Maaf, stok drop ini sudah habis.',
                'redirect_promo_anchor' => '#diskon-app',
                'server_now_ms' => (int) round(microtime(true) * 1000),
            ], $snapshot), 200);
        } catch (\Throwable $e) {
            // CRITICAL: Kembalikan slot agar stok 1 tidak pernah nyangkut/hilang akibat error DB sementara
            $this->warService->releaseSlot($item, $user->id, $slot['quota_pre_reserved']);
            $this->warService->recordAttempt($item->id_event_item, $user->id, null, 'failed_db', $elapsedMs, $request, $tokenCheck['nonce']);

            Log::error('WarDropController::claim gagal setelah acquire slot', [
                'id_event_item' => $item->id_event_item,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'status' => 'error',
                'message' => $e->getMessage() ?: 'Terjadi kendala saat memproses klaim. Silakan coba lagi.',
                'server_now_ms' => (int) round(microtime(true) * 1000),
            ], 500);
        }
    }
}
