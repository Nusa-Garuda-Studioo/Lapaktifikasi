<?php

namespace App\Http\Controllers;

use App\Enums\PembelianStatus;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\Pembelian;
use App\Models\VarianLayanan;
use App\Models\Voucher;
use App\Models\WarDropAttempt;
use App\Services\EventBroadcastService;
use App\Services\EventPromoService;
use App\Services\WarDropService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminEventController extends Controller
{
    public function __construct(
        protected EventPromoService $eventService,
        protected EventBroadcastService $broadcastService
    ) {}

    public function index()
    {
        $events = EventPromo::withCount([
            'items as approved_items_count' => fn ($q) => $q->where('status', 'approved'),
            'items as pending_items_count' => fn ($q) => $q->where('status', 'pending'),
            'vouchers',
            'reminders',
        ])
            ->orderByDesc('is_active')
            ->orderByDesc('priority')
            ->orderByDesc('mulai_pada')
            ->paginate(12);

        $pendingSubmissionsTotal = EventItem::where('status', 'pending')->count();
        $liveEventsCount = EventPromo::live()->count();

        return view('admin.event.index', compact('events', 'pendingSubmissionsTotal', 'liveEventsCount'));
    }

    public function create(Request $request)
    {
        $presetType = $request->query('preset');
        $preset = in_array($presetType, ['tanggal_kembar', 'payday', 'flash_sale'], true)
            ? $this->eventService->buildPreset($presetType)
            : null;

        return view('admin.event.form', [
            'event' => null,
            'preset' => $preset,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_event' => 'required|string|max:150',
            'tipe_event' => 'required|in:tanggal_kembar,payday,ramadan,flash_sale,custom',
            'tagline' => 'nullable|string|max:220',
            'deskripsi' => 'nullable|string|max:3000',
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'teaser_mulai_pada' => 'nullable|date',
            'mulai_pada' => 'required|date',
            'selesai_pada' => 'required|date|after:mulai_pada',
            'priority' => 'nullable|integer|min:1|max:999',
            'default_max_per_customer' => 'nullable|integer|min:1|max:20',
            'war_window_before_minutes' => 'nullable|integer|min:0|max:120',
            'war_window_after_minutes' => 'nullable|integer|min:0|max:240',
            'war_payment_ttl_minutes' => 'nullable|integer|min:1|max:60',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'nama_event.required' => 'Nama event wajib diisi.',
            'mulai_pada.required' => 'Waktu mulai event wajib diisi.',
            'selesai_pada.required' => 'Waktu selesai event wajib diisi.',
            'selesai_pada.after' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            'accent_color.regex' => 'Warna aksen harus berformat hex (contoh: #5417D7).',
        ]);

        if (!empty($validated['teaser_mulai_pada']) && strtotime($validated['teaser_mulai_pada']) > strtotime($validated['mulai_pada'])) {
            return redirect()->back()
                ->withErrors(['teaser_mulai_pada' => 'Waktu mulai teaser tidak boleh melebihi waktu mulai event.'])
                ->withInput();
        }

        $bannerPath = null;
        if ($request->hasFile('banner_image')) {
            $file = $request->file('banner_image');
            $filename = 'event_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $dir = public_path('assets/img/events');
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $file->move($dir, $filename);
            $bannerPath = 'assets/img/events/' . $filename;
        }

        $createPayload = [
            'nama_event' => trim($validated['nama_event']),
            'slug' => EventPromo::generateUniqueSlug($validated['nama_event']),
            'tipe_event' => $validated['tipe_event'],
            'tagline' => $validated['tagline'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'banner_image' => $bannerPath,
            'accent_color' => ($validated['accent_color'] ?? null) ?: '#5417D7',
            'teaser_mulai_pada' => ($validated['teaser_mulai_pada'] ?? null) ?: null,
            'mulai_pada' => $validated['mulai_pada'],
            'selesai_pada' => $validated['selesai_pada'],
            'is_active' => $request->boolean('is_active', true),
            'priority' => (int) ($validated['priority'] ?? 20),
            'allow_voucher_stacking' => $request->boolean('allow_voucher_stacking', false),
            'default_max_per_customer' => (int) ($validated['default_max_per_customer'] ?? 1),
            'created_by' => Auth::id(),
        ];

        if (Schema::hasColumn('tbl_event_promo', 'war_mode_enabled')) {
            $createPayload['war_mode_enabled'] = $request->boolean('war_mode_enabled', false);
            $createPayload['war_window_before_minutes'] = (int) ($validated['war_window_before_minutes'] ?? 10);
            $createPayload['war_window_after_minutes'] = (int) ($validated['war_window_after_minutes'] ?? 20);
            $createPayload['war_payment_ttl_minutes'] = (int) ($validated['war_payment_ttl_minutes'] ?? 5);
        }

        $event = EventPromo::create($createPayload);

        return redirect()->route('admin.event.show', $event->id_event)
            ->with('success', "Event '{$event->nama_event}' berhasil dibuat. Silakan tambahkan produk Flash Sale atau Voucher Drop.");
    }

    public function show($id)
    {
        $event = EventPromo::withCount('reminders')->findOrFail($id);

        $approvedItems = EventItem::with(['varianLayanan.tipeLayanan.produk', 'toko'])
            ->where('id_event', $event->id_event)
            ->where('status', 'approved')
            ->orderBy('urutan')
            ->orderBy('id_event_item')
            ->get();

        $pendingItems = EventItem::with(['varianLayanan.tipeLayanan.produk', 'toko', 'submitter'])
            ->where('id_event', $event->id_event)
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get();

        $rejectedItems = EventItem::with(['varianLayanan.tipeLayanan.produk', 'toko'])
            ->where('id_event', $event->id_event)
            ->where('status', 'rejected')
            ->orderByDesc('updated_at')
            ->get();

        $vouchers = Voucher::where('id_event', $event->id_event)
            ->orderBy('berlaku_dari', 'asc')
            ->get();

        // Varian aktif dari toko aktif untuk ditambahkan langsung oleh Admin
        $existingVariantIds = EventItem::where('id_event', $event->id_event)->pluck('id_varian')->all();
        $availableVariants = VarianLayanan::with(['tipeLayanan.produk.toko'])
            ->whereIn('status', ['aktif', 'active'])
            ->whereNotIn('id_varian', $existingVariantIds)
            ->whereHas('tipeLayanan', fn ($q) => $q->whereIn('status', ['aktif', 'active']))
            ->whereHas('tipeLayanan.produk', fn ($q) => $q->whereIn('status', ['aktif', 'active']))
            ->whereHas('tipeLayanan.produk.toko', fn ($q) => $q->where('status', 'aktif')->where('is_banned', false))
            ->orderBy('id_varian', 'desc')
            ->limit(200)
            ->get();

        $itemIds = EventItem::where('id_event', $event->id_event)->pluck('id_event_item');
        $stats = [
            'total_orders' => Pembelian::whereIn('id_event_item', $itemIds)->count(),
            'success_orders' => Pembelian::whereIn('id_event_item', $itemIds)->where('status', PembelianStatus::SUCCESS)->count(),
            'revenue' => (float) Pembelian::whereIn('id_event_item', $itemIds)->where('status', PembelianStatus::SUCCESS)->sum('harga_saat_beli'),
            'total_discount' => (float) Pembelian::whereIn('id_event_item', $itemIds)->where('status', PembelianStatus::SUCCESS)->sum('potongan_event'),
        ];

        $warAttempts = collect();
        $warSoldOutHits = [];
        $warService = app(WarDropService::class);
        if ($warService->hasAttemptTable() && $itemIds->isNotEmpty()) {
            $warAttempts = WarDropAttempt::with(['user', 'eventItem.varianLayanan.tipeLayanan.produk', 'pembelian'])
                ->whereIn('id_event_item', $itemIds)
                ->whereIn('status', ['won', 'reserved', 'rejected_bot', 'failed_db'])
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
        }
        foreach ($approvedItems as $it) {
            if ($it->isWarProtected()) {
                $warSoldOutHits[$it->id_event_item] = $warService->getSoldOutHitCount($it->id_event_item);
            }
        }
        $warRedisActive = $warService->canUseRedis();

        return view('admin.event.show', compact(
            'event',
            'approvedItems',
            'pendingItems',
            'rejectedItems',
            'vouchers',
            'availableVariants',
            'stats',
            'warAttempts',
            'warSoldOutHits',
            'warRedisActive'
        ));
    }

    public function edit($id)
    {
        $event = EventPromo::findOrFail($id);

        return view('admin.event.form', [
            'event' => $event,
            'preset' => null,
        ]);
    }

    public function update(Request $request, $id)
    {
        $event = EventPromo::findOrFail($id);

        $validated = $request->validate([
            'nama_event' => 'required|string|max:150',
            'tipe_event' => 'required|in:tanggal_kembar,payday,ramadan,flash_sale,custom',
            'tagline' => 'nullable|string|max:220',
            'deskripsi' => 'nullable|string|max:3000',
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'teaser_mulai_pada' => 'nullable|date',
            'mulai_pada' => 'required|date',
            'selesai_pada' => 'required|date|after:mulai_pada',
            'priority' => 'nullable|integer|min:1|max:999',
            'default_max_per_customer' => 'nullable|integer|min:1|max:20',
            'war_window_before_minutes' => 'nullable|integer|min:0|max:120',
            'war_window_after_minutes' => 'nullable|integer|min:0|max:240',
            'war_payment_ttl_minutes' => 'nullable|integer|min:1|max:60',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if (!empty($validated['teaser_mulai_pada']) && strtotime($validated['teaser_mulai_pada']) > strtotime($validated['mulai_pada'])) {
            return redirect()->back()
                ->withErrors(['teaser_mulai_pada' => 'Waktu mulai teaser tidak boleh melebihi waktu mulai event.'])
                ->withInput();
        }

        if ($request->hasFile('banner_image')) {
            if ($event->banner_image && File::exists(public_path($event->banner_image))) {
                @File::delete(public_path($event->banner_image));
            }
            $file = $request->file('banner_image');
            $filename = 'event_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $dir = public_path('assets/img/events');
            if (!File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $file->move($dir, $filename);
            $event->banner_image = 'assets/img/events/' . $filename;
        }

        $event->nama_event = trim($validated['nama_event']);
        $event->tipe_event = $validated['tipe_event'];
        $event->tagline = $validated['tagline'] ?? null;
        $event->deskripsi = $validated['deskripsi'] ?? null;
        $event->accent_color = ($validated['accent_color'] ?? null) ?: '#5417D7';
        $event->teaser_mulai_pada = ($validated['teaser_mulai_pada'] ?? null) ?: null;
        $event->mulai_pada = $validated['mulai_pada'];
        $event->selesai_pada = $validated['selesai_pada'];
        $event->is_active = $request->boolean('is_active');
        $event->priority = (int) ($validated['priority'] ?? 20);
        $event->allow_voucher_stacking = $request->boolean('allow_voucher_stacking');
        $event->default_max_per_customer = (int) ($validated['default_max_per_customer'] ?? 1);
        if (Schema::hasColumn('tbl_event_promo', 'war_mode_enabled')) {
            $event->war_mode_enabled = $request->boolean('war_mode_enabled');
            $event->war_window_before_minutes = (int) ($request->input('war_window_before_minutes', $event->war_window_before_minutes ?? 10));
            $event->war_window_after_minutes = (int) ($request->input('war_window_after_minutes', $event->war_window_after_minutes ?? 20));
            $event->war_payment_ttl_minutes = max(1, min(60, (int) ($request->input('war_payment_ttl_minutes', $event->war_payment_ttl_minutes ?? 5))));
        }
        $event->save();

        return redirect()->route('admin.event.show', $event->id_event)
            ->with('success', 'Pengaturan event berhasil diperbarui.');
    }

    public function toggleStatus($id)
    {
        $event = EventPromo::findOrFail($id);
        $event->is_active = !$event->is_active;
        $event->save();

        $label = $event->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->back()->with('success', "Event '{$event->nama_event}' berhasil {$label}.");
    }

    public function destroy($id)
    {
        $event = EventPromo::findOrFail($id);
        $itemIds = EventItem::where('id_event', $event->id_event)->pluck('id_event_item');
        $hasOrders = Pembelian::whereIn('id_event_item', $itemIds)->exists();

        if ($hasOrders) {
            $event->update(['is_active' => false]);
            return redirect()->route('admin.event.index')
                ->with('success', 'Event memiliki riwayat transaksi sehingga dinonaktifkan agar histori pesanan tetap aman.');
        }

        if ($event->banner_image && File::exists(public_path($event->banner_image))) {
            @File::delete(public_path($event->banner_image));
        }

        EventItem::where('id_event', $event->id_event)->delete();
        Voucher::where('id_event', $event->id_event)->update(['id_event' => null, 'is_flash_drop' => false]);
        $event->reminders()->delete();
        $event->delete();

        return redirect()->route('admin.event.index')->with('success', 'Event berhasil dihapus.');
    }

    public function storeItem(Request $request, $id)
    {
        $event = EventPromo::findOrFail($id);

        $validated = $request->validate([
            'id_varian' => 'required|exists:tbl_varian_layanan,id_varian',
            'harga_promo' => 'required|numeric|min:0',
            'kuota_promo' => 'required|integer|min:1|max:10000',
            'max_per_customer' => 'nullable|integer|min:1|max:20',
            'urutan' => 'nullable|integer|min:0|max:999',
            'war_payment_ttl_minutes' => 'nullable|integer|min:1|max:60',
        ], [
            'harga_promo.min' => 'Harga promo minimal Rp 0 (Gratis 100%) atau Rp 1.000 ke atas.',
        ]);

        $hargaPromoVal = round((float) $validated['harga_promo']);
        if ($hargaPromoVal > 0 && $hargaPromoVal < 1000) {
            return redirect()->back()
                ->with('error', 'Harga promo harus Rp 0 (Main Prize Gratis 100%) atau minimal Rp 1.000 agar dapat diproses gateway pembayaran.')
                ->withInput();
        }

        $varian = VarianLayanan::with('tipeLayanan.produk.toko')->findOrFail($validated['id_varian']);
        $produk = $varian->tipeLayanan?->produk;

        if (!$produk || !$produk->toko) {
            return redirect()->back()->with('error', 'Data produk atau toko untuk varian ini tidak lengkap.');
        }

        if ($hargaPromoVal >= (float) $varian->harga) {
            return redirect()->back()
                ->with('error', 'Harga promo harus lebih rendah daripada harga normal (Rp ' . number_format((float) $varian->harga, 0, ',', '.') . ').')
                ->withInput();
        }

        $exists = EventItem::where('id_event', $event->id_event)
            ->where('id_varian', $varian->id_varian)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'Varian ini sudah terdaftar di dalam event ini.');
        }

        $isWarItem = $request->boolean('is_war_item', $hargaPromoVal <= 0);
        $itemPayload = [
            'id_event' => $event->id_event,
            'id_varian' => $varian->id_varian,
            'id_toko' => $produk->id_toko,
            'harga_normal_snapshot' => (float) $varian->harga,
            'harga_promo' => $hargaPromoVal,
            'kuota_promo' => (int) $validated['kuota_promo'],
            'max_per_customer' => (int) ($validated['max_per_customer'] ?? $event->default_max_per_customer ?? 1),
            'status' => 'approved',
            'submitted_by' => Auth::id(),
            'urutan' => (int) ($validated['urutan'] ?? 0),
        ];

        if (Schema::hasColumn('tbl_event_item', 'is_war_item')) {
            $itemPayload['is_war_item'] = $isWarItem;
            $itemPayload['war_lock_before_start'] = $request->boolean('war_lock_before_start', true);
            $itemPayload['war_payment_ttl_minutes'] = !empty($validated['war_payment_ttl_minutes'])
                ? (int) $validated['war_payment_ttl_minutes']
                : null;
        }

        $createdItem = EventItem::create($itemPayload);
        if ($isWarItem) {
            app(WarDropService::class)->syncPool($createdItem);
        }

        return redirect()->route('admin.event.show', $event->id_event)
            ->with('success', "Varian '{$produk->nama_produk} - {$varian->nama_varian}' berhasil ditambahkan ke Event.");
    }

    public function approveItem($id, $itemId)
    {
        $approved = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $itemId) {
            $item = EventItem::where('id_event', $id)->where('id_event_item', $itemId)->lockForUpdate()->first();
            if (!$item) {
                return false;
            }
            $item->update([
                'status' => 'approved',
                'rejection_reason' => null,
            ]);
            return true;
        });

        if (!$approved) {
            return redirect()->route('admin.event.show', $id)
                ->with('error', 'Pengajuan tidak ditemukan atau baru saja dibatalkan oleh Seller.');
        }

        return redirect()->route('admin.event.show', $id)
            ->with('success', 'Pengajuan produk Seller berhasil disetujui untuk tayang pada Event.');
    }

    public function rejectItem(Request $request, $id, $itemId)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar Seller dapat memperbaikinya.',
        ]);

        $rejected = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $itemId, $request) {
            $item = EventItem::where('id_event', $id)->where('id_event_item', $itemId)->lockForUpdate()->first();
            if (!$item) {
                return false;
            }
            $item->update([
                'status' => 'rejected',
                'rejection_reason' => trim($request->rejection_reason),
            ]);
            return true;
        });

        if (!$rejected) {
            return redirect()->route('admin.event.show', $id)
                ->with('error', 'Pengajuan tidak ditemukan atau sudah dibatalkan oleh Seller.');
        }

        return redirect()->route('admin.event.show', $id)
            ->with('success', 'Pengajuan produk Seller telah ditolak beserta alasannya.');
    }

    public function destroyItem($id, $itemId)
    {
        $res = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $itemId) {
            $item = EventItem::where('id_event', $id)->where('id_event_item', $itemId)->lockForUpdate()->first();
            if (!$item) {
                return ['ok' => true, 'message' => 'Item Flash Sale sudah dihapus.'];
            }

            if ((int) $item->kuota_terpakai > 0 || (int) $item->kuota_direservasi > 0) {
                return ['ok' => false, 'message' => 'Item tidak dapat dihapus karena sudah memiliki transaksi berjalan atau selesai.'];
            }

            $item->delete();
            return ['ok' => true, 'message' => 'Item Flash Sale berhasil dihapus dari event.'];
        });

        if (!$res['ok']) {
            return redirect()->back()->with('error', $res['message']);
        }

        return redirect()->route('admin.event.show', $id)->with('success', $res['message']);
    }

    public function storeVoucher(Request $request, $id)
    {
        $event = EventPromo::findOrFail($id);

        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:tbl_voucher,kode',
            'tipe_diskon' => 'required|in:persen,nominal',
            'nilai_diskon' => 'required|numeric|min:1',
            'maksimal_potongan' => 'nullable|numeric|min:0',
            'minimal_transaksi' => 'required|numeric|min:0',
            'kuota_total' => 'required|integer|min:1',
            'drop_label' => 'nullable|string|max:60',
            'berlaku_dari' => 'required|date',
            'berlaku_sampai' => 'required|date|after:berlaku_dari',
        ]);

        if ($validated['tipe_diskon'] === 'persen' && (float) $validated['nilai_diskon'] > 100) {
            return redirect()->back()->with('error', 'Diskon persentase maksimal 100%.')->withInput();
        }

        Voucher::create([
            'kode' => strtoupper(trim($validated['kode'])),
            'tipe_diskon' => $validated['tipe_diskon'],
            'nilai_diskon' => $validated['nilai_diskon'],
            'maksimal_potongan' => $validated['tipe_diskon'] === 'persen' ? (($validated['maksimal_potongan'] ?? null) ?: null) : null,
            'minimal_transaksi' => $validated['minimal_transaksi'],
            'kuota_total' => $validated['kuota_total'],
            'kuota_terpakai' => 0,
            'berlaku_dari' => $validated['berlaku_dari'],
            'berlaku_sampai' => $validated['berlaku_sampai'],
            'scope' => 'global',
            'id_toko' => null,
            'id_event' => $event->id_event,
            'is_flash_drop' => $request->boolean('is_flash_drop', true),
            'drop_label' => ($validated['drop_label'] ?? null) ?: 'Voucher Event',
            'dibuat_oleh' => Auth::id(),
            'is_active' => true,
        ]);

        return redirect()->route('admin.event.show', $event->id_event)
            ->with('success', 'Voucher Drop Event berhasil dibuat dan ditautkan.');
    }

    public function toggleWarMode($id)
    {
        $event = EventPromo::findOrFail($id);
        if (!Schema::hasColumn('tbl_event_promo', 'war_mode_enabled')) {
            return redirect()->back()->with('error', 'Kolom War Mode belum termigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $event->war_mode_enabled = !$event->war_mode_enabled;
        $event->save();

        $warService = app(WarDropService::class);
        $warService->forgetEventStatusCache($event);

        // Saat War Mode dinyalakan, sinkronkan semua item War agar Redis pool siap sebelum 12:12
        if ($event->war_mode_enabled) {
            foreach ($event->approvedItems()->get() as $item) {
                if ($item->isWarProtected()) {
                    $warService->syncPool($item);
                }
            }
        }

        $label = $event->war_mode_enabled ? 'DIAKTIFKAN (Polling non-esensial di-pause, micro-cache aktif)' : 'DINONAKTIFKAN (kembali ke mode otomatis jendela H-10m/H+20m)';
        return redirect()->back()->with('success', "War Mode untuk '{$event->nama_event}' berhasil {$label}.");
    }

    public function syncWarPool($id, $itemId)
    {
        $item = EventItem::with('event')
            ->where('id_event', $id)
            ->where('id_event_item', $itemId)
            ->firstOrFail();

        $remaining = app(WarDropService::class)->syncPool($item);

        return redirect()->route('admin.event.show', $id)
            ->with('success', "War Pool item #{$item->id_event_item} berhasil disinkronkan. Sisa slot siap war: {$remaining} / {$item->kuota_promo}.");
    }

    public function broadcast(Request $request, $id)
    {
        $event = EventPromo::findOrFail($id);
        $idempotency = app(\App\Services\IdempotencyService::class);
        if (!$idempotency->acquireActionGuard('event_broadcast', (string) $event->id_event, 60)) {
            return redirect()->route('admin.event.show', $event->id_event)
                ->with('info', 'Broadcast event sedang berjalan atau baru saja dikirim dalam 60 detik terakhir.');
        }

        $includeAll = $request->boolean('all_subscribers', false);

        $summary = $this->broadcastService->broadcastEventStart($event, $includeAll);
        $event->update(['auto_broadcast_sent_at' => now()]);

        return redirect()->route('admin.event.show', $event->id_event)
            ->with('success', "Broadcast selesai: {$summary['reminders_processed']} pengingat diproses, Web Push {$summary['push_sent']} terkirim ({$summary['push_failed']} gagal), Telegram {$summary['telegram_sent']} terkirim.");
    }
}
