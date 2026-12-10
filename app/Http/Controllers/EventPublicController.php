<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\EventReminder;
use App\Models\StokAkun;
use App\Models\Voucher;
use App\Models\VoucherKlaim;
use App\Services\AppCacheService;
use App\Services\EventPromoService;
use App\Services\TurnstileService;
use App\Services\WarModeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EventPublicController extends Controller
{
    public function __construct(protected EventPromoService $eventService) {}

    /**
     * Halaman khusus Event 12.12 (/duabelas) terintegrasi dengan War Arena live bila tersedia di DB.
     */
    public function duabelas()
    {
        $warModeActive = app(WarModeService::class)->isActive();
        $turnstile = app(TurnstileService::class);
        $serverNowMs = (int) round(microtime(true) * 1000);

        $resolver = function (): array {
            if (!Schema::hasTable('tbl_event_promo')) {
                return ['event' => null, 'mainWarItem' => null, 'warItems' => collect()];
            }

            $event = EventPromo::where('is_active', true)
                ->where(function ($q) {
                    $q->where('slug', 'like', '%12-12%')
                        ->orWhere('slug', 'like', '%1212%')
                        ->orWhere('slug', 'like', '%duabelas%')
                        ->orWhere('tipe_event', 'tanggal_kembar');
                })
                ->orderByDesc('priority')
                ->orderByDesc('id_event')
                ->first();

            if (!$event) {
                return ['event' => null, 'mainWarItem' => null, 'warItems' => collect()];
            }

            $items = EventItem::with(['varianLayanan.tipeLayanan.produk.toko', 'toko'])
                ->where('id_event', $event->id_event)
                ->where('status', 'approved')
                ->orderBy('urutan')
                ->orderBy('id_event_item')
                ->get();

            $warItems = $items->filter(fn (EventItem $i) => $i->isWarProtected())->values();
            $mainWarItem = $warItems->first(fn (EventItem $i) => $i->isFreeDrop())
                ?? $warItems->first();

            return [
                'event' => $event,
                'mainWarItem' => $mainWarItem,
                'warItems' => $warItems,
            ];
        };

        $ttl = $warModeActive ? 3 : 60;
        $bundle = app()->runningUnitTests()
            ? $resolver()
            : app(AppCacheService::class)->remember(AppCacheService::DOMAIN_EVENTS, 'duabelas_data', $ttl, $resolver);

        return view('event.duabelas', [
            'warEvent' => $bundle['event'],
            'mainWarItem' => $bundle['mainWarItem'],
            'warItems' => $bundle['warItems'],
            'warModeActive' => $warModeActive,
            'serverNowMs' => $serverNowMs,
            'turnstileEnabled' => $turnstile->isEnabled(),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function index()
    {
        $warModeActive = app(WarModeService::class)->isActive();
        $ttl = $warModeActive ? 5 : 60;

        $events = app(AppCacheService::class)->remember(
            AppCacheService::DOMAIN_EVENTS,
            'public_index',
            $ttl,
            function () {
                return EventPromo::visiblePublic()
                    ->withCount(['approvedItems', 'vouchers', 'reminders'])
                    ->orderByDesc('priority')
                    ->orderBy('mulai_pada', 'asc')
                    ->get();
            }
        );

        $liveEvents = $events->filter(fn (EventPromo $e) => $e->isLive())->values();
        $upcomingEvents = $events->filter(fn (EventPromo $e) => $e->isTeaser())->values();

        $remindedIds = Auth::check()
            ? EventReminder::where('user_id', Auth::id())->pluck('id_event')->all()
            : [];

        return view('event.index', compact('liveEvents', 'upcomingEvents', 'remindedIds'));
    }

    public function show(string $slug)
    {
        $warModeActive = app(WarModeService::class)->isActive();
        $turnstile = app(TurnstileService::class);
        $serverNowMs = (int) round(microtime(true) * 1000);

        $publicResolver = function () use ($slug): array {
            $event = EventPromo::withCount('reminders')->where('slug', $slug)->firstOrFail();

            $items = EventItem::with(['varianLayanan.tipeLayanan.produk.toko', 'toko'])
                ->where('id_event', $event->id_event)
                ->where('status', 'approved')
                ->whereHas('varianLayanan', fn ($q) => $q->whereIn('status', ['aktif', 'active']))
                ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->whereIn('status', ['aktif', 'active']))
                ->whereHas('toko', fn ($q) => $q->where('status', 'aktif')->where('is_banned', false))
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

            $vouchers = Voucher::where('id_event', $event->id_event)
                ->where('is_active', true)
                ->orderBy('berlaku_dari', 'asc')
                ->get();

            return compact('event', 'items', 'stockMap', 'vouchers');
        };

        $showTtl = $warModeActive ? 3 : 60;
        $publicData = app()->runningUnitTests()
            ? $publicResolver()
            : app(AppCacheService::class)->remember(AppCacheService::DOMAIN_EVENTS, "public_show:{$slug}", $showTtl, $publicResolver);

        /** @var EventPromo $event */
        $event = $publicData['event'];
        $items = $publicData['items'];
        $stockMap = $publicData['stockMap'];
        $vouchers = $publicData['vouchers'];
        $phase = $event->phase();

        $isAdmin = Auth::check() && (int) Auth::user()->role_id === Role::ADMIN->value;
        if (!$isAdmin && !in_array($phase, ['live', 'upcoming_teaser'], true)) {
            abort(404, 'Event promo tidak ditemukan atau sudah berakhir.');
        }

        $claimedVoucherIds = [];
        if (Auth::check()) {
            $customer = CustomerModel::where('user_id', Auth::id())->first();
            if ($customer) {
                $claimedVoucherIds = VoucherKlaim::where('id_customer', $customer->id)
                    ->whereIn('id_voucher', $vouchers->pluck('id_voucher'))
                    ->pluck('id_voucher')
                    ->all();
            }
        }

        $userReminder = Auth::check()
            ? EventReminder::where('id_event', $event->id_event)->where('user_id', Auth::id())->first()
            : null;

        return view('event.show', [
            'event' => $event,
            'phase' => $phase,
            'items' => $items,
            'stockMap' => $stockMap,
            'vouchers' => $vouchers,
            'claimedVoucherIds' => $claimedVoucherIds,
            'userReminder' => $userReminder,
            'warModeActive' => $warModeActive,
            'serverNowMs' => $serverNowMs,
            'turnstileEnabled' => $turnstile->isEnabled(),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function remind(Request $request, $id)
    {
        $event = EventPromo::findOrFail($id);
        if (!$event->is_active || ($event->selesai_pada && now()->gt($event->selesai_pada))) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Event ini sudah berakhir.'], 422);
            }
            return redirect()->back()->with('error', 'Event ini sudah berakhir.');
        }

        $validated = $request->validate([
            'channel' => 'nullable|in:webpush,telegram,both',
        ]);

        try {
            $reminder = EventReminder::firstOrCreate(
                [
                    'id_event' => $event->id_event,
                    'user_id' => Auth::id(),
                ],
                [
                    'channel' => $validated['channel'] ?? 'both',
                    'notified_at' => null,
                ]
            );
            if ($reminder->channel !== ($validated['channel'] ?? 'both')) {
                $reminder->update(['channel' => $validated['channel'] ?? 'both']);
            }
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $reminder = EventReminder::where('id_event', $event->id_event)
                ->where('user_id', Auth::id())
                ->first();
        }

        $msg = "Pengingat untuk '{$event->nama_event}' berhasil diaktifkan. Kami akan memberi tahu Anda saat event dimulai.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'reminder' => $reminder,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function unremind(Request $request, $id)
    {
        EventReminder::where('id_event', $id)
            ->where('user_id', Auth::id())
            ->delete();

        $msg = 'Pengingat event berhasil dibatalkan.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function claimVoucher(Request $request, $id, $voucherId)
    {
        $customer = CustomerModel::where('user_id', Auth::id())->first();
        if (!$customer) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Hanya akun pelanggan yang dapat mengklaim voucher event.'], 403);
            }
            return redirect()->back()->with('error', 'Hanya akun pelanggan yang dapat mengklaim voucher event.');
        }

        try {
            $res = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $voucherId, $customer) {
                $voucher = Voucher::where('id_voucher', $voucherId)
                    ->where('id_event', $id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();

                $now = now();
                if ($voucher->berlaku_dari && $now->lt($voucher->berlaku_dari)) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Sesi Voucher Drop ini belum dibuka. Tunggu hingga pukul ' . $voucher->berlaku_dari->format('H:i') . ' WIB.'];
                }

                if ($voucher->berlaku_sampai && $now->gt($voucher->berlaku_sampai)) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Masa klaim voucher ini sudah berakhir.'];
                }

                if ($voucher->kuota_total !== null && $voucher->kuota_terpakai >= $voucher->kuota_total) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Maaf, kuota voucher drop ini sudah habis.'];
                }

                $already = VoucherKlaim::where('id_voucher', $voucher->id_voucher)
                    ->where('id_customer', $customer->id)
                    ->lockForUpdate()
                    ->exists();

                if ($already) {
                    return ['ok' => true, 'already_claimed' => true, 'kode' => $voucher->kode, 'code' => 200, 'message' => "Kode voucher {$voucher->kode} sudah tersimpan di akun Anda. Gunakan saat checkout."];
                }

                VoucherKlaim::create([
                    'id_voucher' => $voucher->id_voucher,
                    'id_customer' => $customer->id,
                    'id_pembelian' => null,
                    'created_at' => now(),
                ]);

                return ['ok' => true, 'already_claimed' => false, 'kode' => $voucher->kode, 'code' => 200, 'message' => "Berhasil mengklaim voucher {$voucher->kode}! Salin atau pilih kode ini saat checkout."];
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $voucher = Voucher::find($voucherId);
            $kode = $voucher?->kode ?? '';
            $res = ['ok' => true, 'already_claimed' => true, 'kode' => $kode, 'code' => 200, 'message' => "Kode voucher {$kode} sudah tersimpan di akun Anda. Gunakan saat checkout."];
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => $res['ok'],
                'already_claimed' => $res['already_claimed'] ?? false,
                'kode' => $res['kode'] ?? null,
                'message' => $res['message'],
            ], $res['code']);
        }

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
