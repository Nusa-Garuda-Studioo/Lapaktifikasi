<?php

namespace App\Http\Controllers\Api;

use App\Enums\StokStatus;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\EventReminder;
use App\Models\StokAkun;
use App\Models\Voucher;
use App\Services\EventPromoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EventController extends ApiController
{
    public function __construct(protected EventPromoService $eventService) {}

    public function index(Request $request)
    {
        if (!$this->eventService->hasEventTables()) {
            return $this->sendResponse([
                'featured_event' => null,
                'live_events' => [],
                'upcoming_events' => [],
            ], 'Daftar event promo berhasil diambil');
        }

        $payload = app(\App\Services\AppCacheService::class)->remember(
            \App\Services\AppCacheService::DOMAIN_EVENTS,
            'api_events_index',
            60,
            function () {
                $featured = $this->eventService->getFeaturedBannerEvent();
                $events = EventPromo::visiblePublic()
                    ->withCount(['approvedItems', 'vouchers', 'reminders'])
                    ->orderByDesc('priority')
                    ->orderBy('mulai_pada', 'asc')
                    ->get();

                $serialize = fn (EventPromo $e) => [
                    'id_event' => $e->id_event,
                    'nama_event' => $e->nama_event,
                    'slug' => $e->slug,
                    'tipe_event' => $e->tipe_event,
                    'tipe_label' => $e->tipeLabel(),
                    'tagline' => $e->tagline,
                    'banner_url' => $e->banner_image ? asset($e->banner_image) : null,
                    'accent_color' => $e->accent_color ?: '#5417D7',
                    'phase' => $e->phase(),
                    'teaser_mulai_pada' => $e->teaser_mulai_pada?->toIso8601String(),
                    'mulai_pada' => $e->mulai_pada?->toIso8601String(),
                    'selesai_pada' => $e->selesai_pada?->toIso8601String(),
                    'allow_voucher_stacking' => (bool) $e->allow_voucher_stacking,
                    'approved_items_count' => (int) ($e->approved_items_count ?? 0),
                    'vouchers_count' => (int) ($e->vouchers_count ?? 0),
                    'reminders_count' => (int) ($e->reminders_count ?? 0),
                ];

                return [
                    'featured_event' => $featured ? $serialize($featured) : null,
                    'live_events' => $events->filter(fn (EventPromo $e) => $e->isLive())->values()->map($serialize)->all(),
                    'upcoming_events' => $events->filter(fn (EventPromo $e) => $e->isTeaser())->values()->map($serialize)->all(),
                ];
            }
        );

        return $this->sendResponse($payload, 'Daftar event promo berhasil diambil');
    }

    public function show(Request $request, string $slug)
    {
        if (!$this->eventService->hasEventTables()) {
            return $this->sendError('Event tidak ditemukan.', [], 404);
        }

        $event = EventPromo::withCount('reminders')->where('slug', $slug)->first();
        if (!$event || !in_array($event->phase(), ['live', 'upcoming_teaser'], true)) {
            return $this->sendError('Event promo tidak ditemukan atau sudah berakhir.', [], 404);
        }

        $items = EventItem::with(['varianLayanan.tipeLayanan.produk.toko', 'toko'])
            ->where('id_event', $event->id_event)
            ->where('status', 'approved')
            ->orderBy('urutan')
            ->orderBy('id_event_item')
            ->get();

        $variantIds = $items->pluck('id_varian')->all();
        $stockMap = !empty($variantIds)
            ? StokAkun::whereIn('id_varian', $variantIds)
                ->where('status', StokStatus::TERSEDIA)
                ->selectRaw('id_varian, count(*) as total')
                ->groupBy('id_varian')
                ->pluck('total', 'id_varian')
                ->all()
            : [];

        $now = now();
        $vouchers = Voucher::where('id_event', $event->id_event)
            ->where('is_active', true)
            ->orderBy('berlaku_dari', 'asc')
            ->get()
            ->map(function (Voucher $v) use ($now) {
                $dropStatus = 'open';
                if ($v->berlaku_dari && $now->lt($v->berlaku_dari)) {
                    $dropStatus = 'upcoming';
                } elseif ($v->berlaku_sampai && $now->gt($v->berlaku_sampai)) {
                    $dropStatus = 'expired';
                } elseif ($v->kuota_total !== null && $v->kuota_terpakai >= $v->kuota_total) {
                    $dropStatus = 'exhausted';
                }

                return [
                    'id_voucher' => $v->id_voucher,
                    'kode' => $v->kode,
                    'drop_label' => $v->drop_label,
                    'is_flash_drop' => (bool) $v->is_flash_drop,
                    'tipe_diskon' => $v->tipe_diskon,
                    'nilai_diskon' => (float) $v->nilai_diskon,
                    'maksimal_potongan' => $v->maksimal_potongan !== null ? (float) $v->maksimal_potongan : null,
                    'minimal_transaksi' => (float) $v->minimal_transaksi,
                    'kuota_total' => $v->kuota_total,
                    'kuota_terpakai' => (int) $v->kuota_terpakai,
                    'berlaku_dari' => $v->berlaku_dari?->toIso8601String(),
                    'berlaku_sampai' => $v->berlaku_sampai?->toIso8601String(),
                    'drop_status' => $dropStatus,
                ];
            });

        $user = auth('sanctum')->user();
        $isReminded = $user
            ? EventReminder::where('id_event', $event->id_event)->where('user_id', $user->id)->exists()
            : false;

        return $this->sendResponse([
            'event' => [
                'id_event' => $event->id_event,
                'nama_event' => $event->nama_event,
                'slug' => $event->slug,
                'tipe_event' => $event->tipe_event,
                'tipe_label' => $event->tipeLabel(),
                'tagline' => $event->tagline,
                'deskripsi' => $event->deskripsi,
                'banner_url' => $event->banner_image ? asset($event->banner_image) : null,
                'accent_color' => $event->accent_color ?: '#5417D7',
                'phase' => $event->phase(),
                'mulai_pada' => $event->mulai_pada?->toIso8601String(),
                'selesai_pada' => $event->selesai_pada?->toIso8601String(),
                'allow_voucher_stacking' => (bool) $event->allow_voucher_stacking,
                'reminders_count' => (int) ($event->reminders_count ?? 0),
                'is_reminded' => $isReminded,
            ],
            'items' => $items->map(function (EventItem $item) use ($stockMap) {
                $produk = $item->varianLayanan?->tipeLayanan?->produk;
                $isDigital = $produk?->tipe_produk === 'digital';
                return [
                    'id_event_item' => $item->id_event_item,
                    'id_varian' => $item->id_varian,
                    'id_produk' => $produk?->id_produk,
                    'nama_produk' => $produk?->nama_produk,
                    'tipe_produk' => $produk?->tipe_produk,
                    'nama_tipe' => $item->varianLayanan?->tipeLayanan?->nama_tipe,
                    'nama_varian' => $item->varianLayanan?->nama_varian,
                    'nama_toko' => $item->toko?->nama_toko,
                    'harga_normal' => (float) $item->harga_normal_snapshot,
                    'harga_promo' => (float) $item->harga_promo,
                    'discount_percent' => $item->discountPercent(),
                    'kuota_promo' => (int) $item->kuota_promo,
                    'remaining_quota' => $item->remainingQuota(),
                    'max_per_customer' => (int) $item->max_per_customer,
                    'stok_tersedia' => $isDigital ? 999 : (int) ($stockMap[$item->id_varian] ?? 0),
                ];
            }),
            'vouchers' => $vouchers,
        ], 'Detail event promo berhasil diambil');
    }

    public function remind(Request $request, $id)
    {
        $event = EventPromo::find($id);
        if (!$event || !$event->is_active || ($event->selesai_pada && now()->gt($event->selesai_pada))) {
            return $this->sendError('Event promo tidak ditemukan atau sudah berakhir.', [], 404);
        }

        $validator = Validator::make($request->all(), [
            'channel' => 'nullable|in:webpush,telegram,both',
        ]);
        if ($validator->fails()) {
            return $this->sendError('Validasi gagal', $validator->errors()->toArray(), 422);
        }

        $reminder = EventReminder::updateOrCreate(
            ['id_event' => $event->id_event, 'user_id' => $request->user()->id],
            ['channel' => $request->input('channel', 'both'), 'notified_at' => null]
        );

        return $this->sendResponse($reminder, 'Pengingat event berhasil diaktifkan.', 201);
    }

    public function unremind(Request $request, $id)
    {
        EventReminder::where('id_event', $id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return $this->sendResponse([], 'Pengingat event berhasil dibatalkan.');
    }
}
