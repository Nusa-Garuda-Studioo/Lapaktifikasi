<?php

namespace App\Http\Controllers;

use App\Enums\StokStatus;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\VarianLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SellerEventController extends Controller
{
    public function index()
    {
        $toko = Toko::where('user_id', Auth::id())->first();
        if (!$toko) {
            return redirect('/seller/dashboard')->with('error', 'Profil toko Anda tidak ditemukan.');
        }

        $openEvents = EventPromo::where('is_active', true)
            ->where('selesai_pada', '>', now())
            ->withCount(['approvedItems', 'vouchers'])
            ->orderBy('mulai_pada', 'asc')
            ->get();

        $mySubmissions = EventItem::with(['event', 'varianLayanan.tipeLayanan.produk'])
            ->where('id_toko', $toko->id_toko)
            ->orderByDesc('created_at')
            ->get();

        $sellerVariants = VarianLayanan::with(['tipeLayanan.produk'])
            ->whereIn('status', ['aktif', 'active'])
            ->whereHas('tipeLayanan', fn ($q) => $q->whereIn('status', ['aktif', 'active']))
            ->whereHas('tipeLayanan.produk', function ($q) use ($toko) {
                $q->where('id_toko', $toko->id_toko)
                    ->whereIn('status', ['aktif', 'active']);
            })
            ->orderBy('id_varian', 'desc')
            ->get();

        $stokCounts = StokAkun::whereIn('id_varian', $sellerVariants->pluck('id_varian'))
            ->where('status', StokStatus::TERSEDIA)
            ->selectRaw('id_varian, count(*) as total')
            ->groupBy('id_varian')
            ->pluck('total', 'id_varian')
            ->all();

        return view('seller.event.index', compact('toko', 'openEvents', 'mySubmissions', 'sellerVariants', 'stokCounts'));
    }

    public function submitItem(Request $request, $id)
    {
        $toko = Toko::where('user_id', Auth::id())->first();
        if (!$toko || $toko->is_banned || $toko->status !== 'aktif') {
            return redirect()->back()->with('error', 'Hanya toko aktif yang dapat mendaftarkan produk ke Event.');
        }

        $event = EventPromo::findOrFail($id);
        if (!$event->isAcceptingSellerSubmissions()) {
            return redirect()->back()->with('error', 'Event ini sudah ditutup atau tidak menerima pengajuan baru.');
        }

        $validated = $request->validate([
            'id_varian' => 'required|exists:tbl_varian_layanan,id_varian',
            'harga_promo' => 'required|numeric|min:1000',
            'kuota_promo' => 'required|integer|min:1|max:5000',
            'max_per_customer' => 'nullable|integer|min:1|max:10',
        ], [
            'harga_promo.min' => 'Harga promo minimal Rp 1.000 agar dapat diproses payment gateway.',
        ]);

        $varian = VarianLayanan::with('tipeLayanan.produk')
            ->where('id_varian', $validated['id_varian'])
            ->whereHas('tipeLayanan.produk', fn ($q) => $q->where('id_toko', $toko->id_toko))
            ->first();

        if (!$varian) {
            return redirect()->back()->with('error', 'Varian layanan tidak ditemukan atau bukan milik toko Anda.');
        }

        if ((float) $validated['harga_promo'] >= (float) $varian->harga) {
            return redirect()->back()
                ->with('error', 'Harga promo harus lebih rendah dari harga normal (Rp ' . number_format((float) $varian->harga, 0, ',', '.') . ').')
                ->withInput();
        }

        try {
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($event, $varian, $toko, $validated) {
                $existing = EventItem::where('id_event', $event->id_event)
                    ->where('id_varian', $varian->id_varian)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if ($existing->status === 'rejected') {
                        $existing->update([
                            'harga_normal_snapshot' => (float) $varian->harga,
                            'harga_promo' => round((float) $validated['harga_promo']),
                            'kuota_promo' => (int) $validated['kuota_promo'],
                            'max_per_customer' => (int) ($validated['max_per_customer'] ?? $event->default_max_per_customer ?? 1),
                            'status' => 'pending',
                            'rejection_reason' => null,
                            'submitted_by' => Auth::id(),
                        ]);

                        return ['ok' => true, 'message' => 'Pengajuan ulang berhasil dikirim dan menunggu persetujuan Admin.'];
                    }

                    return ['ok' => false, 'message' => 'Varian ini sudah diajukan atau sudah disetujui pada Event tersebut.'];
                }

                EventItem::create([
                    'id_event' => $event->id_event,
                    'id_varian' => $varian->id_varian,
                    'id_toko' => $toko->id_toko,
                    'harga_normal_snapshot' => (float) $varian->harga,
                    'harga_promo' => round((float) $validated['harga_promo']),
                    'kuota_promo' => (int) $validated['kuota_promo'],
                    'max_per_customer' => (int) ($validated['max_per_customer'] ?? $event->default_max_per_customer ?? 1),
                    'status' => 'pending',
                    'submitted_by' => Auth::id(),
                ]);

                return ['ok' => true, 'message' => "Pengajuan varian untuk '{$event->nama_event}' berhasil dikirim. Menunggu moderasi Admin."];
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return redirect()->route('seller.event.index')
                ->with('info', 'Varian ini sudah diajukan pada Event tersebut.');
        }

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->route('seller.event.index')->with('success', $result['message']);
    }

    public function cancelSubmission($itemId)
    {
        $toko = Toko::where('user_id', Auth::id())->first();
        if (!$toko) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        $res = \Illuminate\Support\Facades\DB::transaction(function () use ($itemId, $toko) {
            $item = EventItem::where('id_event_item', $itemId)
                ->where('id_toko', $toko->id_toko)
                ->lockForUpdate()
                ->first();

            if (!$item) {
                return ['ok' => true, 'message' => 'Pengajuan sudah dibatalkan sebelumnya.'];
            }

            if ($item->status !== 'pending') {
                return ['ok' => false, 'message' => 'Hanya pengajuan berstatus Pending yang dapat dibatalkan.'];
            }

            $item->delete();
            return ['ok' => true, 'message' => 'Pengajuan produk untuk event berhasil dibatalkan.'];
        });

        if (!$res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->route('seller.event.index')->with('success', $res['message']);
    }
}
