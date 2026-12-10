<?php

namespace App\Services;

use App\Enums\PembelianStatus;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\Pembelian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EventPromoService
{
    private static ?bool $tablesReady = null;

    public static function resetSchemaCache(): void
    {
        self::$tablesReady = null;
    }

    public function hasEventTables(): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::hasTable('tbl_event_promo') && Schema::hasTable('tbl_event_item');
        }

        if (self::$tablesReady === null) {
            self::$tablesReady = Schema::hasTable('tbl_event_promo') && Schema::hasTable('tbl_event_item');
        }

        return self::$tablesReady;
    }

    /**
     * Ambil 1 event prioritas tertinggi untuk ditampilkan pada Banner Landing & Katalog.
     * Prioritas: Event Live tertinggi -> jika tidak ada, Teaser Akan Datang terdekat.
     */
    public function getFeaturedBannerEvent(): ?EventPromo
    {
        if (!$this->hasEventTables()) {
            return null;
        }

        $resolver = function (): ?EventPromo {
            $live = EventPromo::live()
                ->withCount(['approvedItems', 'vouchers'])
                ->orderByDesc('priority')
                ->orderBy('selesai_pada', 'asc')
                ->first();

            if ($live) {
                return $live;
            }

            $now = now();
            return EventPromo::where('is_active', true)
                ->whereNotNull('teaser_mulai_pada')
                ->where('teaser_mulai_pada', '<=', $now)
                ->where('mulai_pada', '>', $now)
                ->where('selesai_pada', '>=', $now)
                ->withCount(['approvedItems', 'vouchers'])
                ->orderByDesc('priority')
                ->orderBy('mulai_pada', 'asc')
                ->first();
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return app(AppCacheService::class)->remember(AppCacheService::DOMAIN_EVENTS, 'featured_banner', 60, $resolver);
    }

    /**
     * Ambil map [id_varian => EventItem] untuk varian yang sedang aktif di Event Live & masih punya kuota.
     *
     * @param array<int> $variantIds
     * @return array<int, EventItem>
     */
    public function getActiveVariantPromoMap(array $variantIds = []): array
    {
        if (!$this->hasEventTables()) {
            return [];
        }

        $resolver = function (): array {
            $now = now();
            $items = EventItem::with('event')
                ->where('status', 'approved')
                ->whereRaw('(kuota_terpakai + kuota_direservasi) < kuota_promo')
                ->whereHas('event', function ($q) use ($now) {
                    $q->where('is_active', true)
                        ->where('mulai_pada', '<=', $now)
                        ->where('selesai_pada', '>=', $now);
                })
                ->get();

            // Jika 1 varian ikut lebih dari 1 event live bersamaan, pilih priority tertinggi lalu harga termurah
            $map = [];
            foreach ($items as $item) {
                $vid = (int) $item->id_varian;
                if (!isset($map[$vid])) {
                    $map[$vid] = $item;
                    continue;
                }

                $existing = $map[$vid];
                $newPriority = (int) ($item->event?->priority ?? 0);
                $oldPriority = (int) ($existing->event?->priority ?? 0);

                if ($newPriority > $oldPriority || ($newPriority === $oldPriority && (float) $item->harga_promo < (float) $existing->harga_promo)) {
                    $map[$vid] = $item;
                }
            }

            return $map;
        };

        $fullMap = app()->runningUnitTests()
            ? $resolver()
            : app(AppCacheService::class)->remember(AppCacheService::DOMAIN_EVENTS, 'active_variant_promo_map', 30, $resolver);

        if (empty($variantIds)) {
            return $fullMap;
        }

        $filtered = [];
        foreach ($variantIds as $vid) {
            $intId = (int) $vid;
            if (isset($fullMap[$intId])) {
                $filtered[$intId] = $fullMap[$intId];
            }
        }

        return $filtered;
    }

    /**
     * Ambil ringkasan promo Event terbaik per produk [id_produk => array] untuk badge di kartu katalog/landing.
     *
     * @param array<int> $productIds
     * @return array<int, array<string, mixed>>
     */
    public function getActiveProductPromoMap(array $productIds = []): array
    {
        if (!$this->hasEventTables() || empty($productIds)) {
            return [];
        }

        $now = now();
        $items = EventItem::with(['event', 'varianLayanan.tipeLayanan'])
            ->where('status', 'approved')
            ->whereRaw('(kuota_terpakai + kuota_direservasi) < kuota_promo')
            ->whereHas('event', function ($q) use ($now) {
                $q->where('is_active', true)
                    ->where('mulai_pada', '<=', $now)
                    ->where('selesai_pada', '>=', $now);
            })
            ->whereHas('varianLayanan.tipeLayanan', function ($q) use ($productIds) {
                $q->whereIn('id_produk', $productIds);
            })
            ->get();

        $map = [];
        foreach ($items as $item) {
            $productId = (int) ($item->varianLayanan?->tipeLayanan?->id_produk ?? 0);
            if ($productId <= 0) {
                continue;
            }

            $promoPrice = (float) $item->harga_promo;
            if (!isset($map[$productId]) || $promoPrice < $map[$productId]['harga_promo']) {
                $map[$productId] = [
                    'id_event_item' => $item->id_event_item,
                    'event_name' => $item->event?->nama_event ?? 'Promo Event',
                    'event_slug' => $item->event?->slug,
                    'accent_color' => $item->event?->accent_color ?: '#5417D7',
                    'harga_normal' => (float) $item->harga_normal_snapshot,
                    'harga_promo' => $promoPrice,
                    'discount_percent' => $item->discountPercent(),
                    'remaining_quota' => $item->remainingQuota(),
                    'kuota_promo' => (int) $item->kuota_promo,
                ];
            }
        }

        return $map;
    }

    /**
     * Cari 1 EventItem aktif & masih tersedia untuk varian tertentu.
     */
    public function resolveActiveEventItemForVarian(int $idVarian): ?EventItem
    {
        $map = $this->getActiveVariantPromoMap([$idVarian]);
        return $map[$idVarian] ?? null;
    }

    /**
     * Kunci kuota Flash Sale secara atomik di dalam DB::transaction checkout.
     *
     * @throws \RuntimeException jika kuota habis atau melebihi batas per customer.
     */
    public function reserveQuota(int $eventItemId, int $customerId): EventItem
    {
        $item = EventItem::with('event')
            ->where('id_event_item', $eventItemId)
            ->lockForUpdate()
            ->first();

        if (!$item || $item->status !== 'approved' || !$item->event || !$item->event->isLive()) {
            throw new \RuntimeException('Promo Event untuk varian ini sudah berakhir atau tidak aktif.');
        }

        if (!$item->hasRemainingQuota()) {
            throw new \RuntimeException('Maaf, kuota Flash Sale untuk varian ini sudah habis.');
        }

        $maxPerCustomer = max(1, (int) ($item->max_per_customer ?: $item->event->default_max_per_customer ?: 1));

        $customerUsedCount = Pembelian::where('id_customer', $customerId)
            ->where('id_event_item', $item->id_event_item)
            ->whereIn('status', [PembelianStatus::PENDING, PembelianStatus::SUCCESS])
            ->count();

        if ($customerUsedCount >= $maxPerCustomer) {
            throw new \RuntimeException("Batas pembelian promo Event ini maksimal {$maxPerCustomer} kali per akun untuk menjaga kuota tetap adil.");
        }

        $item->increment('kuota_direservasi');
        $item->refresh();

        return $item;
    }

    /**
     * Pindahkan kuota dari direservasi -> terpakai saat pembayaran lunas (SUCCESS).
     * Dipanggil di dalam DB::transaction PaymentProcessingService::markAsSuccess().
     */
    public function commitQuota(Pembelian $pembelian, bool $wasPending = true): void
    {
        if (empty($pembelian->id_event_item) || !$this->hasEventTables()) {
            return;
        }

        $item = EventItem::where('id_event_item', $pembelian->id_event_item)
            ->lockForUpdate()
            ->first();

        if (!$item) {
            return;
        }

        // Hanya kurangi kuota_direservasi jika pesanan sebelumnya masih PENDING (belum di-release saat EXPIRED/CANCELLED)
        if ($wasPending && (int) $item->kuota_direservasi > 0) {
            $item->decrement('kuota_direservasi');
        }
        $item->increment('kuota_terpakai');
    }

    /**
     * Kembalikan kuota direservasi saat pesanan batal/expired/gagal (FAILED/EXPIRED/CANCELLED).
     * Dipanggil di dalam DB::transaction PaymentProcessingService::markAsFailed().
     */
    public function releaseQuota(Pembelian $pembelian): void
    {
        if (empty($pembelian->id_event_item) || !$this->hasEventTables()) {
            return;
        }

        $item = EventItem::where('id_event_item', $pembelian->id_event_item)
            ->lockForUpdate()
            ->first();

        if (!$item) {
            return;
        }

        if ((int) $item->kuota_direservasi > 0) {
            $item->decrement('kuota_direservasi');
        }

        // Kembalikan juga slot ke War Pool (Redis/fast-cache) agar kuota yang gagal bayar langsung terbuka lagi
        try {
            $userId = $pembelian->customer?->user_id;
            app(WarDropService::class)->releaseSlot($item, $userId ? (int) $userId : null, false);
        } catch (\Throwable $e) {
            // non-blocking
        }
    }

    /**
     * Generator preset 1-klik untuk Event Tanggal Kembar (1.1 - 12.12), Payday, atau Flash Sale Harian.
     *
     * @return array<string, mixed>
     */
    public function buildPreset(string $type, ?int $month = null, ?int $year = null, ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ? $referenceDate->copy() : now())->timezone(config('app.timezone', 'Asia/Jakarta'));

        if ($type === 'payday') {
            $target = $now->copy();
            if ($month !== null && $month >= 1 && $month <= 12) {
                $target->setDate($year ?? $now->year, $month, 25);
            } else {
                if ($now->day > 28) {
                    $target->addMonthNoOverflow();
                }
                $target->setDate($year ?? $target->year, $target->month, 25);
            }

            $monthName = $target->translatedFormat('F');
            $start = $target->copy()->setTime(0, 0, 0);
            $end = $target->copy()->addDays(3)->setTime(23, 59, 59);
            $teaser = $start->copy()->subDays(2);

            return [
                'nama_event' => "Payday Sale {$monthName} {$target->year}",
                'tipe_event' => 'payday',
                'tagline' => "Gajian lebih hemat! Diskon spesial akun premium & produk digital 25-28 {$monthName}.",
                'deskripsi' => "Nikmati potongan harga khusus periode gajian untuk berbagai akun premium dan produk digital pilihan selama kuota promo tersedia.",
                'accent_color' => '#5417D7',
                'teaser_mulai_pada' => $teaser->format('Y-m-d\TH:i'),
                'mulai_pada' => $start->format('Y-m-d\TH:i'),
                'selesai_pada' => $end->format('Y-m-d\TH:i'),
                'priority' => 20,
                'allow_voucher_stacking' => false,
                'default_max_per_customer' => 1,
            ];
        }

        if ($type === 'flash_sale') {
            $start = $now->copy()->addHour()->startOfHour();
            $end = $start->copy()->addHours(2);

            return [
                'nama_event' => 'Flash Sale Kilat ' . $start->format('d M H:i'),
                'tipe_event' => 'flash_sale',
                'tagline' => 'Harga spesial terbatas selama 2 jam. Siapa cepat dia dapat!',
                'deskripsi' => 'Sesi Flash Sale berkuota ketat untuk layanan pilihan. Promo otomatis berakhir saat waktu atau kuota habis.',
                'accent_color' => '#5417D7',
                'teaser_mulai_pada' => $now->format('Y-m-d\TH:i'),
                'mulai_pada' => $start->format('Y-m-d\TH:i'),
                'selesai_pada' => $end->format('Y-m-d\TH:i'),
                'priority' => 25,
                'allow_voucher_stacking' => false,
                'default_max_per_customer' => 1,
            ];
        }

        // Default: tanggal_kembar (1.1 .. 12.12)
        if ($month !== null && $month >= 1 && $month <= 12) {
            $targetMonth = $month;
            $targetYear = $year ?? $now->year;
        } else {
            // Cari tanggal kembar terdekat (termasuk hari ini jika hari == bulan)
            if ($now->day <= $now->month) {
                $targetMonth = $now->month;
                $targetYear = $year ?? $now->year;
            } elseif ($now->month < 12) {
                $targetMonth = $now->month + 1;
                $targetYear = $year ?? $now->year;
            } else {
                $targetMonth = 1;
                $targetYear = $year ?? ($now->year + 1);
            }
        }

        $eventDate = Carbon::create($targetYear, $targetMonth, $targetMonth, 0, 0, 0, $now->getTimezone());
        $label = "{$targetMonth}.{$targetMonth}";
        $start = $eventDate->copy()->setTime(0, 0, 0);
        $end = $eventDate->copy()->setTime(23, 59, 59);
        $teaser = $start->copy()->subDays(3);

        return [
            'nama_event' => "Promo Tanggal Kembar {$label} {$targetYear}",
            'tipe_event' => 'tanggal_kembar',
            'tagline' => "Pesta diskon {$label}! Flash Sale harga coret & Voucher Drop eksklusif sepanjang hari.",
            'deskripsi' => "Rayakan momen Tanggal Kembar {$label} dengan penawaran terbaik akun premium dan produk digital pilihan. Klaim voucher drop di jam tertentu dan amankan slot Flash Sale sebelum kehabisan.",
            'accent_color' => '#5417D7',
            'teaser_mulai_pada' => $teaser->format('Y-m-d\TH:i'),
            'mulai_pada' => $start->format('Y-m-d\TH:i'),
            'selesai_pada' => $end->format('Y-m-d\TH:i'),
            'priority' => 30,
            'allow_voucher_stacking' => false,
            'default_max_per_customer' => 1,
        ];
    }
}
