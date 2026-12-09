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
use App\Services\EventPromoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventPublicController extends Controller
{
    public function __construct(protected EventPromoService $eventService) {}

    public function index()
    {
        $events = EventPromo::visiblePublic()
            ->withCount(['approvedItems', 'vouchers', 'reminders'])
            ->orderByDesc('priority')
            ->orderBy('mulai_pada', 'asc')
            ->get();

        $liveEvents = $events->filter(fn (EventPromo $e) => $e->isLive())->values();
        $upcomingEvents = $events->filter(fn (EventPromo $e) => $e->isTeaser())->values();

        $remindedIds = Auth::check()
            ? EventReminder::where('user_id', Auth::id())->pluck('id_event')->all()
            : [];

        return view('event.index', compact('liveEvents', 'upcomingEvents', 'remindedIds'));
    }

    public function show(string $slug)
    {
        $event = EventPromo::withCount('reminders')->where('slug', $slug)->firstOrFail();
        $phase = $event->phase();

        $isAdmin = Auth::check() && (int) Auth::user()->role_id === Role::ADMIN->value;
        if (!$isAdmin && !in_array($phase, ['live', 'upcoming_teaser'], true)) {
            abort(404, 'Event promo tidak ditemukan atau sudah berakhir.');
        }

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

        return view('event.show', compact(
            'event',
            'phase',
            'items',
            'stockMap',
            'vouchers',
            'claimedVoucherIds',
            'userReminder'
        ));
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

        $reminder = EventReminder::updateOrCreate(
            [
                'id_event' => $event->id_event,
                'user_id' => Auth::id(),
            ],
            [
                'channel' => $validated['channel'] ?? 'both',
                'notified_at' => null,
            ]
        );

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
            return redirect()->back()->with('error', 'Hanya akun pelanggan yang dapat mengklaim voucher event.');
        }

        $voucher = Voucher::where('id_voucher', $voucherId)
            ->where('id_event', $id)
            ->where('is_active', true)
            ->firstOrFail();

        $now = now();
        if ($voucher->berlaku_dari && $now->lt($voucher->berlaku_dari)) {
            return redirect()->back()->with('error', 'Sesi Voucher Drop ini belum dibuka. Tunggu hingga pukul ' . $voucher->berlaku_dari->format('H:i') . ' WIB.');
        }

        if ($voucher->berlaku_sampai && $now->gt($voucher->berlaku_sampai)) {
            return redirect()->back()->with('error', 'Masa klaim voucher ini sudah berakhir.');
        }

        if ($voucher->kuota_total !== null && $voucher->kuota_terpakai >= $voucher->kuota_total) {
            return redirect()->back()->with('error', 'Maaf, kuota voucher drop ini sudah habis.');
        }

        $already = VoucherKlaim::where('id_voucher', $voucher->id_voucher)
            ->where('id_customer', $customer->id)
            ->exists();

        if ($already) {
            return redirect()->back()->with('success', "Kode voucher {$voucher->kode} sudah tersimpan di akun Anda. Gunakan saat checkout.");
        }

        VoucherKlaim::create([
            'id_voucher' => $voucher->id_voucher,
            'id_customer' => $customer->id,
            'id_pembelian' => null,
            'created_at' => now(),
        ]);

        return redirect()->back()->with('success', "Berhasil mengklaim voucher {$voucher->kode}! Salin atau pilih kode ini saat checkout.");
    }
}
