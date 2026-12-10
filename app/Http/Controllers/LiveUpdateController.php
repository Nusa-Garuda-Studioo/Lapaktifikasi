<?php

namespace App\Http\Controllers;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\Laporan;
use App\Models\LaporanPesan;
use App\Models\MutasiSaldo;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\VarianLayanan;
use App\Models\VoucherKlaim;
use App\Services\AppCacheService;
use App\Services\EventPromoService;
use App\Services\Laporan\TicketAccess;
use App\Services\WarModeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class LiveUpdateController extends Controller
{
    /**
     * Counter live untuk Sidebar & Topbar semua role (Customer, Seller, Admin).
     */
    public function badges(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        // Saat War Mode aktif (H-10m s/d H+20m atau toggle manual Admin), hentikan query DB badge non-esensial
        if (app(WarModeService::class)->isActive()) {
            return response()->json([
                'role_id' => (int) $user->role_id,
                'war_mode' => true,
                'paused' => true,
                'badges' => [],
                'hash' => 'war_paused',
                'server_now_ts' => now()->timestamp,
            ]);
        }

        $badges = app(AppCacheService::class)->remember(
            AppCacheService::DOMAIN_DASHBOARD,
            "live_badges:r{$user->role_id}:u{$user->id}",
            10,
            function () use ($user): array {
                $res = [];

                if ($user->role_id == 1) {
                    $res['admin_laporan'] = Schema::hasTable('tbl_laporan')
                        ? Laporan::whereIn('status', ['pending', 'proses'])->count()
                        : 0;
                    $res['admin_event_pending'] = Schema::hasTable('tbl_event_item')
                        ? EventItem::where('status', 'pending')->count()
                        : 0;
                    $res['admin_awaiting_stock'] = Pembelian::where('status', PembelianStatus::SUCCESS)
                        ->whereNull('id_stok')
                        ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('tipe_produk', '!=', 'digital'))
                        ->count();
                    $res['admin_today_orders'] = Pembelian::whereDate('created_at', today())->count();
                } elseif ($user->role_id == 3) {
                    $toko = Toko::where('user_id', $user->id)->first();
                    $tokoId = $toko?->id_toko;

                    $res['seller_laporan'] = ($tokoId && Schema::hasTable('tbl_laporan'))
                        ? app(TicketAccess::class)->scope(Laporan::query(), $user)->whereIn('status', ['pending', 'proses'])->count()
                        : 0;
                    $res['seller_awaiting_stock'] = $tokoId
                        ? Pembelian::where('status', PembelianStatus::SUCCESS)
                            ->whereNull('id_stok')
                            ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('id_toko', $tokoId)->where('tipe_produk', '!=', 'digital'))
                            ->count()
                        : 0;
                    $res['seller_today_sales'] = $tokoId
                        ? Pembelian::where('status', PembelianStatus::SUCCESS)
                            ->whereDate('created_at', today())
                            ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('id_toko', $tokoId))
                            ->count()
                        : 0;
                } else {
                    $customer = CustomerModel::where('user_id', $user->id)->first();
                    $res['customer_pending_orders'] = $customer
                        ? Pembelian::where('id_customer', $customer->id)
                            ->where('status', PembelianStatus::PENDING)
                            ->where(fn ($q) => $q->whereNull('reserved_until')->orWhere('reserved_until', '>', now()))
                            ->count()
                        : 0;
                    $res['customer_laporan'] = Schema::hasTable('tbl_laporan')
                        ? Laporan::where('user_id', $user->id)->whereIn('status', ['pending', 'proses'])->count()
                        : 0;
                }

                return $res;
            },
            false
        );

        return response()->json([
            'role_id' => (int) $user->role_id,
            'badges' => $badges,
            'hash' => md5(json_encode($badges)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live stock & Flash Sale quota untuk halaman Detail Produk (publik).
     */
    public function produk(int $id): JsonResponse
    {
        $warActive = app(WarModeService::class)->isActive();
        $ttl = $warActive ? 2 : 3;

        $resolver = function () use ($id): array {
            $produk = Produk::with(['tipeLayanan.varianLayanan'])->findOrFail($id);
            $isDigital = $produk->tipe_produk === 'digital';
            $varianIds = [];
            foreach ($produk->tipeLayanan as $t) {
                foreach ($t->varianLayanan as $v) {
                    $varianIds[] = $v->id_varian;
                }
            }

            $stokCounts = [];
            if (!$isDigital && !empty($varianIds)) {
                $stokCounts = StokAkun::whereIn('id_varian', $varianIds)
                    ->where('status', StokStatus::TERSEDIA)
                    ->selectRaw('id_varian, count(*) as total')
                    ->groupBy('id_varian')
                    ->pluck('total', 'id_varian')
                    ->all();
            }

            $promoMap = app(EventPromoService::class)->getActiveVariantPromoMap($varianIds);

            $variants = [];
            foreach ($produk->tipeLayanan as $t) {
                foreach ($t->varianLayanan as $v) {
                    $promo = $promoMap[$v->id_varian] ?? null;
                    $baseHarga = (int) round((float) $v->harga);
                    $effectiveHarga = $promo ? min($baseHarga, (int) round((float) $promo->harga_promo)) : $baseHarga;
                    $sisaKuota = $promo ? max(0, (int) $promo->kuota_promo - (int) $promo->kuota_terpakai - (int) $promo->kuota_direservasi) : null;

                    $variants[$v->id_varian] = [
                        'stok' => $isDigital ? 999 : (int) ($stokCounts[$v->id_varian] ?? 0),
                        'harga_normal' => $baseHarga,
                        'harga_efektif' => $effectiveHarga,
                        'has_promo' => $promo !== null && $effectiveHarga < $baseHarga,
                        'sisa_kuota_promo' => $sisaKuota,
                        'status' => $v->status,
                        'is_digital' => $isDigital,
                    ];
                }
            }

            return [
                'id_produk' => $produk->id_produk,
                'variants' => $variants,
                'hash' => md5(json_encode($variants)),
            ];
        };

        $cached = app()->runningUnitTests()
            ? $resolver()
            : app(AppCacheService::class)->remember(AppCacheService::DOMAIN_CATALOG, "live_produk:{$id}", $ttl, $resolver);

        return response()->json($cached + [
            'war_mode' => $warActive,
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live status Event, kuota Flash Sale & Voucher Drop (publik, micro-cached 2-5 detik).
     */
    public function event(string $slug): JsonResponse
    {
        $warActive = app(WarModeService::class)->isActive();
        $ttl = $warActive ? 2 : 5;
        $now = now();

        $resolver = function () use ($slug): array {
            $event = EventPromo::with(['items.varianLayanan', 'vouchers'])
                ->where('slug', $slug)
                ->firstOrFail();

            $nowInner = now();
            $phase = 'live';
            if ($event->mulai_pada && $nowInner->lt($event->mulai_pada)) {
                $phase = 'upcoming';
            } elseif ($event->selesai_pada && $nowInner->gt($event->selesai_pada)) {
                $phase = 'ended';
            }

            $items = [];
            foreach ($event->items->where('status', 'approved') as $item) {
                $sisaKuota = max(0, (int) $item->kuota_promo - (int) $item->kuota_terpakai - (int) $item->kuota_direservasi);
                $items[$item->id_event_item] = [
                    'sisa_kuota' => $sisaKuota,
                    'kuota_promo' => (int) $item->kuota_promo,
                    'kuota_terpakai' => (int) $item->kuota_terpakai,
                    'sold_out' => $sisaKuota <= 0,
                    'is_war_item' => $item->isWarProtected(),
                    'winner_display_name' => $item->war_winner_display_name ?? null,
                    'elapsed_ms' => $item->war_elapsed_ms !== null ? (int) $item->war_elapsed_ms : null,
                ];
            }

            $vouchers = [];
            foreach ($event->vouchers->where('is_active', true) as $v) {
                $sisa = $v->kuota_total !== null ? max(0, (int) $v->kuota_total - (int) $v->kuota_terpakai) : null;
                $isOpen = (!$v->berlaku_dari || $nowInner->gte($v->berlaku_dari))
                    && (!$v->berlaku_sampai || $nowInner->lte($v->berlaku_sampai));

                $vouchers[$v->id_voucher] = [
                    'is_open' => $isOpen,
                    'sisa_kuota' => $sisa,
                    'sold_out' => $sisa !== null && $sisa <= 0,
                    'claimed' => false,
                    'kode' => $v->kode,
                ];
            }

            return [
                'phase' => $phase,
                'is_live' => $phase === 'live' && (bool) $event->is_active,
                'reminders_count' => $event->reminders()->count(),
                'items' => $items,
                'vouchers' => $vouchers,
            ];
        };

        $payload = app()->runningUnitTests()
            ? $resolver()
            : app(AppCacheService::class)->remember(AppCacheService::DOMAIN_EVENTS, "live_event:{$slug}", $ttl, $resolver);

        // Gabungkan status voucher milik user (di luar cache publik; dilewati saat War Mode untuk hemat DB)
        if (!$warActive && Auth::check() && Auth::user()->role_id == 2 && !empty($payload['vouchers'])) {
            $customerId = CustomerModel::where('user_id', Auth::id())->value('id');
            if ($customerId) {
                $claimedVoucherIds = VoucherKlaim::where('id_customer', $customerId)
                    ->whereIn('id_voucher', array_keys($payload['vouchers']))
                    ->pluck('id_voucher')
                    ->all();
                foreach ($claimedVoucherIds as $vid) {
                    if (isset($payload['vouchers'][$vid])) {
                        $payload['vouchers'][$vid]['claimed'] = true;
                    }
                }
            }
        }

        return response()->json($payload + [
            'war_mode' => $warActive,
            'hash' => md5(json_encode($payload)),
            'server_now_ts' => $now->timestamp,
            'server_now_ms' => (int) round(microtime(true) * 1000),
        ]);
    }

    /**
     * Live status order pada halaman Riwayat Pesanan Customer (tanpa refresh).
     */
    public function riwayat(Request $request): JsonResponse
    {
        $user = Auth::user();
        $customer = CustomerModel::where('user_id', $user->id)->first();
        if (!$customer) {
            return response()->json(['orders' => [], 'server_now_ts' => now()->timestamp]);
        }

        $rawIds = (string) $request->query('order_ids', '');
        $orderIds = array_values(array_filter(array_slice(explode(',', $rawIds), 0, 25)));

        $query = Pembelian::with('varianLayanan.tipeLayanan.produk')
            ->where('id_customer', $customer->id);

        if (!empty($orderIds)) {
            $query->whereIn('order_id', $orderIds);
        } else {
            $query->latest('id_pembelian')->limit(15);
        }

        $orders = $query->get();
        $data = [];

        foreach ($orders as $order) {
            $statusVal = strtolower($order->status instanceof PembelianStatus ? $order->status->value : (string) $order->status);
            $isDigital = $order->isDigitalProduct();
            $awaitingStock = $order->isAwaitingStockFulfillment();

            $ticketId = null;
            if ($awaitingStock && Schema::hasTable('tbl_laporan')) {
                $ticketId = Laporan::where('id_pembelian', $order->id_pembelian)->latest('id')->value('id');
            }

            $data[$order->order_id] = [
                'status' => $statusVal,
                'is_digital' => $isDigital,
                'awaiting_stock' => $awaitingStock,
                'expires_at_ts' => $order->reserved_until ? $order->reserved_until->timestamp : null,
                'kredensial_url' => ($statusVal === 'success' && !$isDigital && !$awaitingStock) ? route('premium.kredensial', $order->order_id) : null,
                'download_url' => ($statusVal === 'success' && $isDigital) ? route('premium.digital.download', $order->order_id) : null,
                'invoice_url' => $statusVal === 'success' ? route('premium.invoice.download', $order->order_id) : null,
                'pay_url' => $statusVal === 'pending' ? route('metode_pembayaran', $order->order_id) : null,
                'laporan_url' => $ticketId ? route('laporan.show', $ticketId) : route('customer.laporan'),
            ];
        }

        return response()->json([
            'orders' => $data,
            'hash' => md5(json_encode($data)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live polling pesan & status untuk halaman Thread Laporan (Web + Telegram real-time).
     */
    public function laporanThread(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $laporan = Laporan::findOrFail($id);
        abort_unless(app(TicketAccess::class)->canView($user, $laporan), 403);

        $afterId = max(0, (int) $request->query('after_id', 0));

        $newMessages = LaporanPesan::with('sender')
            ->where('laporan_id', $laporan->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id', 'asc')
            ->limit(50)
            ->get()
            ->map(function (LaporanPesan $msg) use ($user) {
                return [
                    'id' => $msg->id,
                    'sender_user_id' => $msg->sender_user_id,
                    'is_mine' => (int) $msg->sender_user_id === (int) $user->id,
                    'sender_name' => $msg->sender?->name ?? 'Pengguna',
                    'sender_role' => $msg->sender_role,
                    'body' => $msg->body,
                    'sumber' => $msg->sumber,
                    'lampiran_url' => $msg->lampiran ? asset('assets/img/laporan/' . $msg->lampiran) : null,
                    'lampiran_is_pdf' => $msg->lampiran ? str_ends_with(strtolower($msg->lampiran), '.pdf') : false,
                    'created_at_formatted' => $msg->created_at?->format('d M Y, H:i'),
                ];
            })
            ->values();

        return response()->json([
            'laporan_id' => $laporan->id,
            'status' => $laporan->status,
            'is_closed' => $laporan->status === 'selesai',
            'first_response_at' => $laporan->first_response_at?->format('d M Y, H:i'),
            'total_messages' => LaporanPesan::where('laporan_id', $laporan->id)->count(),
            'messages' => $newMessages,
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live ringkasan daftar Laporan untuk Customer & Admin.
     */
    public function laporanList(): JsonResponse
    {
        $user = Auth::user();
        $query = $user->role_id == 1
            ? Laporan::withCount('pesan')
            : app(TicketAccess::class)->scope(Laporan::withCount('pesan'), $user);

        $rows = $query->orderBy('created_at', 'desc')->limit(50)->get();

        $items = [];
        $counts = ['pending' => 0, 'proses' => 0, 'selesai' => 0];
        foreach ($rows as $row) {
            if (isset($counts[$row->status])) {
                $counts[$row->status]++;
            }
            $items[$row->id] = [
                'id' => $row->id,
                'status' => $row->status,
                'pesan_count' => (int) ($row->pesan_count ?? 0),
                'updated_at_ts' => $row->updated_at?->timestamp ?? 0,
            ];
        }

        return response()->json([
            'total' => $rows->count(),
            'counts' => $counts,
            'items' => $items,
            'hash' => md5(json_encode($items)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live Dashboard Seller (stat cards, tiket aktif, status Telegram, mutasi terbaru).
     */
    public function sellerDashboard(): JsonResponse
    {
        $user = Auth::user();
        $toko = Toko::where('user_id', $user->id)->first();
        if (!$toko) {
            return response()->json(['error' => 'Toko tidak ditemukan'], 404);
        }

        $stats = app(AppCacheService::class)->remember(
            AppCacheService::DOMAIN_DASHBOARD,
            "live_seller_dash:{$toko->id_toko}",
            10,
            function () use ($toko, $user): array {
                $baseSuccess = Pembelian::where('status', PembelianStatus::SUCCESS)
                    ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('id_toko', $toko->id_toko));

                return [
                    'total_order_sukses' => (clone $baseSuccess)->count(),
                    'total_omzet' => (int) round((float) (clone $baseSuccess)->sum('harga_saat_beli')),
                    'awaiting_stock_count' => (clone $baseSuccess)
                        ->whereNull('id_stok')
                        ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('tipe_produk', '!=', 'digital'))
                        ->count(),
                    'active_tickets_count' => Schema::hasTable('tbl_laporan')
                        ? app(TicketAccess::class)->scope(Laporan::query(), $user)->whereIn('status', ['pending', 'proses'])->count()
                        : 0,
                    'latest_mutasi_id' => (int) (MutasiSaldo::where('id_toko', $toko->id_toko)->max('id') ?? 0),
                ];
            },
            false
        );

        $freshUser = $user->fresh();
        $payload = array_merge($stats, [
            'saldo_toko' => (int) round((float) $toko->saldo),
            'telegram_linked' => !empty($freshUser?->telegram_chat_id) && is_null($freshUser?->telegram_blocked_at),
            'telegram_blocked' => !is_null($freshUser?->telegram_blocked_at),
        ]);

        return response()->json($payload + [
            'hash' => md5(json_encode($payload)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live Dashboard Admin (order hari ini, penjualan hari ini, terjual hari ini, antrean operasional).
     */
    public function adminDashboard(): JsonResponse
    {
        $todayStr = today()->toDateString();
        $payload = app(AppCacheService::class)->remember(
            AppCacheService::DOMAIN_DASHBOARD,
            "live_admin_dash:{$todayStr}",
            10,
            function (): array {
                $today = today();
                return [
                    'order_hari_ini' => Pembelian::whereDate('created_at', $today)->count(),
                    'penjualan_hari_ini' => (int) round((float) Pembelian::whereDate('created_at', $today)
                        ->where('status', PembelianStatus::SUCCESS)
                        ->sum('harga_saat_beli')),
                    'terjual_hari_ini' => Pembelian::whereDate('created_at', $today)
                        ->where('status', PembelianStatus::SUCCESS)
                        ->count(),
                    'awaiting_stock_count' => Pembelian::where('status', PembelianStatus::SUCCESS)
                        ->whereNull('id_stok')
                        ->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('tipe_produk', '!=', 'digital'))
                        ->count(),
                    'active_tickets_count' => Schema::hasTable('tbl_laporan')
                        ? Laporan::whereIn('status', ['pending', 'proses'])->count()
                        : 0,
                ];
            },
            false
        );

        return response()->json($payload + [
            'hash' => md5(json_encode($payload)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live status stok di halaman Inventaris Premium (Seller / Admin).
     */
    public function inventaris(Request $request): JsonResponse
    {
        $user = Auth::user();
        $tokoId = null;
        if ($user->role_id != 1) {
            $tokoId = Toko::where('user_id', $user->id)->value('id_toko');
            if (!$tokoId) {
                return response()->json(['stok_statuses' => [], 'varian_summary' => [], 'hash' => '']);
            }
        }

        $rawStokIds = (string) $request->query('stok_ids', '');
        $stokIds = array_values(array_filter(array_map('intval', array_slice(explode(',', $rawStokIds), 0, 100))));

        $stokQuery = StokAkun::query();
        if ($tokoId) {
            $stokQuery->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('id_toko', $tokoId));
        }

        $stokStatuses = [];
        if (!empty($stokIds)) {
            $rows = (clone $stokQuery)->whereIn('id_stok', $stokIds)->get(['id_stok', 'status']);
            foreach ($rows as $row) {
                $stokStatuses[$row->id_stok] = $row->status instanceof StokStatus ? $row->status->value : (string) $row->status;
            }
        }

        $summaryRows = (clone $stokQuery)
            ->selectRaw('id_varian, status, count(*) as total')
            ->groupBy('id_varian', 'status')
            ->get();

        $varianSummary = [];
        foreach ($summaryRows as $r) {
            $st = $r->status instanceof StokStatus ? $r->status->value : (string) $r->status;
            if (!isset($varianSummary[$r->id_varian])) {
                $varianSummary[$r->id_varian] = ['tersedia' => 0, 'reserved' => 0, 'terjual' => 0];
            }
            $varianSummary[$r->id_varian][$st] = (int) $r->total;
        }

        $payload = [
            'stok_statuses' => $stokStatuses,
            'varian_summary' => $varianSummary,
        ];

        return response()->json($payload + [
            'hash' => md5(json_encode($payload)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live status pesanan di halaman Histori Penjualan (Seller / Admin).
     */
    public function histori(Request $request): JsonResponse
    {
        $user = Auth::user();
        $tokoId = null;
        if ($user->role_id != 1) {
            $tokoId = Toko::where('user_id', $user->id)->value('id_toko');
            if (!$tokoId) {
                return response()->json(['orders' => [], 'total_count' => 0, 'hash' => '']);
            }
        }

        $rawOrderIds = (string) $request->query('order_ids', '');
        $orderIds = array_values(array_filter(array_slice(explode(',', $rawOrderIds), 0, 50)));

        $baseQuery = Pembelian::with(['pembayaran', 'varianLayanan.tipeLayanan.produk']);
        if ($tokoId) {
            $baseQuery->whereHas('varianLayanan.tipeLayanan.produk', fn ($q) => $q->where('id_toko', $tokoId))
                ->where('status', PembelianStatus::SUCCESS);
        }

        $totalCount = (clone $baseQuery)->count();
        $rows = !empty($orderIds)
            ? (clone $baseQuery)->whereIn('order_id', $orderIds)->get()
            : (clone $baseQuery)->latest('id_pembelian')->limit(25)->get();

        $orders = [];
        foreach ($rows as $o) {
            $pay = $o->pembayaran->first();
            $statusVal = strtolower($o->status instanceof PembelianStatus ? $o->status->value : (string) $o->status);
            $orders[$o->order_id] = [
                'status' => $statusVal,
                'awaiting_stock' => $o->isAwaitingStockFulfillment(),
                'has_stok' => $o->id_stok !== null,
                'wa_sent' => (bool) ($pay?->wa_sent_at !== null),
                'wa_retry_count' => (int) ($pay?->wa_retry_count ?? 0),
                'id_pembayaran' => $pay?->id_pembayaran,
            ];
        }

        $payload = [
            'orders' => $orders,
            'total_count' => $totalCount,
        ];

        return response()->json($payload + [
            'hash' => md5(json_encode($payload)),
            'server_now_ts' => now()->timestamp,
        ]);
    }

    /**
     * Live Saldo & Mutasi Saldo (Seller sendiri atau Admin melihat detail toko).
     */
    public function mutasi(Request $request): JsonResponse
    {
        $user = Auth::user();
        if ($user->role_id == 1 && $request->filled('id_toko')) {
            $toko = Toko::findOrFail((int) $request->query('id_toko'));
        } else {
            $toko = Toko::where('user_id', $user->id)->firstOrFail();
        }

        $mutasiCount = MutasiSaldo::where('id_toko', $toko->id_toko)->count();
        $latest = MutasiSaldo::where('id_toko', $toko->id_toko)
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'tipe' => $m->tipe,
                'nominal' => (int) round((float) $m->nominal),
                'saldo_akhir' => (int) round((float) $m->saldo_akhir),
                'keterangan' => $m->keterangan,
                'created_at' => $m->created_at?->format('d M Y, H:i'),
            ])
            ->values();

        $payload = [
            'id_toko' => $toko->id_toko,
            'saldo' => (int) round((float) $toko->saldo),
            'mutasi_count' => $mutasiCount,
            'latest_id' => (int) ($latest->first()['id'] ?? 0),
            'latest' => $latest,
        ];

        return response()->json($payload + [
            'hash' => md5(json_encode($payload)),
            'server_now_ts' => now()->timestamp,
        ]);
    }
}
