<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\TipeLayanan;
use App\Models\VarianLayanan;
use App\Models\StokAkun;
use App\Models\Pembelian;
use App\Models\CustomerModel;
use App\Models\CustomerTier;
use App\Models\Voucher;
use App\Models\VoucherKlaim;
use App\Models\Toko;
use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Services\PaymentProcessingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PremiumCustomerController extends Controller
{
    protected PaymentProcessingService $paymentProcessor;

    public function __construct(PaymentProcessingService $paymentProcessor)
    {
        $this->paymentProcessor = $paymentProcessor;
    }
    // === 1. Listing Produk -> Tipe Layanan -> Varian ===
    public function katalog(Request $request)
    {
        $search = $request->input('search');
        $toko_slug = $request->input('toko'); // Now using 'toko' slug
        $kategori = $request->input('kategori');

        // Parameter lama ?id_toko= dialihkan ke ?toko={slug}
        if ($request->filled('id_toko') && !$toko_slug) {
            $legacy = Toko::find($request->input('id_toko'));
            if ($legacy) {
                return redirect()->route('premium.katalog', array_merge(
                    $request->except('id_toko'),
                    ['toko' => $legacy->slug ?: $legacy->id_toko]
                ), 301);
            }
        }

        $appCache = app(\App\Services\AppCacheService::class);
        $toko = null;
        $id_toko = null;
        if ($toko_slug) {
            $toko = $appCache->remember(\App\Services\AppCacheService::DOMAIN_SHOPS, 'toko_lookup:' . md5((string) $toko_slug), 180, function () use ($toko_slug) {
                $found = Toko::with('badges')->where('slug', $toko_slug)->first();
                if (!$found) {
                    $found = Toko::with('badges')->find($toko_slug);
                }
                return $found;
            });
            if ($toko && $toko->is_banned) {
                return view('premium_customer.banned_store', ['banned_reason' => $toko->banned_reason, 'nama_toko' => $toko->nama_toko]);
            }
            if ($toko) {
                $id_toko = $toko->id_toko;
            }
        }

        $catalogCacheKey = 'katalog:' . md5(json_encode([
            'kategori' => $kategori ?: 'all',
            'search' => mb_strtolower(trim((string) $search)),
            'toko' => $id_toko,
        ]));

        // Cache katalog publik + stok per varian di Redis (auto-invalidation saat produk/varian/stok berubah)
        $produk = $appCache->remember(\App\Services\AppCacheService::DOMAIN_CATALOG, $catalogCacheKey, 180, function () use ($kategori, $search, $id_toko) {
            $query = Produk::publik();

            if ($kategori && in_array($kategori, ['premium', 'digital'])) {
                $query->where('tipe_produk', $kategori);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_produk', 'like', '%' . $search . '%')
                        ->orWhere('deskripsi', 'like', '%' . $search . '%');
                });
            }

            if ($id_toko) {
                $query->where('id_toko', $id_toko);
            }

            $items = $query->with([
                'toko',
                'tipeLayanan' => function ($query) {
                    $query->whereIn('status', ['aktif', 'active'])
                        ->with([
                            'varianLayanan' => function ($vQuery) {
                                $vQuery->whereIn('status', ['aktif', 'active']);
                            }
                        ]);
                }
            ])->get();

            $allVarianIds = [];
            foreach ($items as $prod) {
                if ($prod->tipe_produk !== 'digital') {
                    foreach ($prod->tipeLayanan as $tipe) {
                        foreach ($tipe->varianLayanan as $varian) {
                            $allVarianIds[] = $varian->id_varian;
                        }
                    }
                }
            }

            $stockCounts = [];
            if (!empty($allVarianIds)) {
                $stockCounts = StokAkun::whereIn('id_varian', $allVarianIds)
                    ->where('status', StokStatus::TERSEDIA)
                    ->groupBy('id_varian')
                    ->selectRaw('id_varian, count(*) as total')
                    ->pluck('total', 'id_varian')
                    ->toArray();
            }

            foreach ($items as $prod) {
                foreach ($prod->tipeLayanan as $tipe) {
                    foreach ($tipe->varianLayanan as $varian) {
                        $varian->stok_tersedia = $prod->tipe_produk === 'digital'
                            ? 999
                            : (int) ($stockCounts[$varian->id_varian] ?? 0);
                    }
                }
            }

            return $items;
        });

        $idCustomerUser = \Illuminate\Support\Facades\Auth::id() ?? session('id');
        $customer = $idCustomerUser ? CustomerModel::where('user_id', $idCustomerUser)->first() : null;

        $reviews = null;
        $ratingDistribution = [];
        if ($id_toko && $toko) {
            $reviewPage = max(1, (int) $request->query('page', 1));
            $shopReviewBundle = $appCache->remember(\App\Services\AppCacheService::DOMAIN_SHOPS, "shop_rating_dist:{$id_toko}", 180, function () use ($id_toko, $toko) {
                $avgRating = \App\Models\Review::where('id_toko', $id_toko)->avg('rating') ?? 0;
                $countReviews = \App\Models\Review::where('id_toko', $id_toko)->count();

                if ((float) $toko->rating_rata_rata !== (float) round($avgRating, 2) || (int) $toko->jumlah_review !== (int) $countReviews) {
                    Toko::where('id_toko', $id_toko)->update([
                        'rating_rata_rata' => round($avgRating, 2),
                        'jumlah_review' => $countReviews,
                    ]);
                }

                $distributionRaw = \App\Models\Review::where('id_toko', $id_toko)
                    ->selectRaw('rating, count(*) as count')
                    ->groupBy('rating')
                    ->pluck('count', 'rating')
                    ->toArray();

                $dist = [];
                for ($i = 1; $i <= 5; $i++) {
                    $dist[$i] = (int) ($distributionRaw[$i] ?? 0);
                }

                return [
                    'avg' => round((float) $avgRating, 2),
                    'count' => (int) $countReviews,
                    'distribution' => $dist,
                ];
            });

            $toko->rating_rata_rata = $shopReviewBundle['avg'];
            $toko->jumlah_review = $shopReviewBundle['count'];
            $ratingDistribution = $shopReviewBundle['distribution'];

            $reviews = $appCache->remember(\App\Services\AppCacheService::DOMAIN_SHOPS, "shop_reviews:{$id_toko}:p{$reviewPage}", 180, function () use ($id_toko) {
                return \App\Models\Review::with('customer.user')
                    ->where('id_toko', $id_toko)
                    ->orderBy('created_at', 'desc')
                    ->paginate(10);
            })->withQueryString();
        }

        $eventService = app(\App\Services\EventPromoService::class);
        $featuredEvent = $eventService->getFeaturedBannerEvent();
        $eventPromoMap = $eventService->getActiveProductPromoMap($produk->pluck('id_produk')->map(fn ($id) => (int) $id)->all());

        return view('premium_customer.katalog', compact('produk', 'customer', 'toko', 'reviews', 'ratingDistribution', 'featuredEvent', 'eventPromoMap'));
    }

    /**
     * Tampilkan detail produk secara langsung dari rute /produk/{product_slug} (SEO Friendly)
     */
    public function showWithoutStore(string $product_slug)
    {
        return $this->show('all', $product_slug);
    }

    public function show(string $store_slug, string $product_slug)
    {
        $productId = null;
        if (is_numeric($product_slug)) {
            $productId = (int) $product_slug;
        } elseif (preg_match('/-(\d+)$/', $product_slug, $matches)) {
            $productId = (int) $matches[1];
        }

        $baseQuery = function () {
            return Produk::with([
                'toko.badges',
                'tipeLayanan' => function ($q) {
                    $q->whereIn(\DB::raw('LOWER(status)'), ['aktif', 'active'])
                      ->with([
                          'varianLayanan' => function ($vq) {
                              $vq->whereIn(\DB::raw('LOWER(status)'), ['aktif', 'active']);
                          }
                      ]);
                }
            ]);
        };

        $produk = null;

        // 1. Cari by ID produk jika ada
        if ($productId) {
            $produk = $baseQuery()->where('id_produk', $productId)->first();
        }

        // 2. Cari by slug string atau nama produk di database
        if (!$produk) {
            $cleanName = str_replace('-', ' ', strtolower($product_slug));
            $produk = $baseQuery()->where(function ($q) use ($product_slug, $cleanName) {
                $q->where('id_produk', $product_slug)
                  ->orWhereRaw("LOWER(REPLACE(REPLACE(REPLACE(REPLACE(nama_produk, ' ', '-'), '(', ''), ')', ''), '/', '')) = ?", [strtolower($product_slug)])
                  ->orWhere('nama_produk', 'like', '%' . $cleanName . '%');
            })->first();
        }

        // 3. Fallback cerdas: Cocokkan dengan Str::slug() secara lightweight tanpa eager-load seluruh tabel
        if (!$produk) {
            $candidateProducts = Produk::select('id_produk', 'nama_produk')
                ->whereIn('status', ['aktif', 'active'])
                ->get();
            $targetSlug = Str::slug($product_slug);
            $foundId = null;
            foreach ($candidateProducts as $candidate) {
                $itemSlug = Str::slug($candidate->nama_produk);
                $itemSlugWithId = $itemSlug . '-' . $candidate->id_produk;
                if ($targetSlug === $itemSlug || $targetSlug === $itemSlugWithId || str_contains($targetSlug, $itemSlug) || str_contains($itemSlug, $targetSlug)) {
                    $foundId = $candidate->id_produk;
                    break;
                }
            }
            if ($foundId) {
                $produk = $baseQuery()->find($foundId);
            }
        }

        // 4. Jika store_slug dan product_slug tertukar di URL pengguna
        if (!$produk && $store_slug !== 'all') {
            if (is_numeric($store_slug)) {
                $produk = $baseQuery()->where('id_produk', (int) $store_slug)->first();
            }
        }

        if (!$produk || !in_array(strtolower(trim($produk->status)), ['aktif', 'active'])) {
            abort(404, 'Produk tidak ditemukan atau sudah tidak aktif.');
        }

        // Semua varian URL (id, slug lama, toko salah) dialihkan ke satu URL kanonik.
        if (!$produk->toko?->is_banned && rawurldecode(request()->url()) !== rawurldecode($produk->url_publik)) {
            session()->reflash();
            $query = request()->getQueryString();

            return redirect()->to($produk->url_publik . ($query ? '?' . $query : ''), 301);
        }

        return $this->renderDetailView($produk);
    }

    public function detail($id)
    {
        return $this->show('all', (string) $id);
    }

    private function renderDetailView(Produk $produk)
    {
        $toko = $produk->toko;
        if ($toko && $toko->is_banned) {
            return view('premium_customer.banned_store', ['banned_reason' => $toko->banned_reason, 'nama_toko' => $toko->nama_toko]);
        }

        $appCache = app(\App\Services\AppCacheService::class);
        $variantIds = $produk->tipeLayanan->flatMap->varianLayanan->pluck('id_varian')->toArray();

        // Cache stok, galeri & rentang harga produk di Redis (auto-invalidation saat stok/varian berubah)
        $detailBundle = $appCache->remember(\App\Services\AppCacheService::DOMAIN_CATALOG, "detail_bundle:{$produk->id_produk}", 120, function () use ($produk, $variantIds) {
            $stokCounts = [];
            if (!empty($variantIds) && $produk->tipe_produk !== 'digital') {
                $stokCounts = StokAkun::whereIn('id_varian', $variantIds)
                    ->where('status', StokStatus::TERSEDIA)
                    ->selectRaw('id_varian, count(*) as count')
                    ->groupBy('id_varian')
                    ->pluck('count', 'id_varian')
                    ->toArray();
            }

            $gallery = [];
            if ($produk->gambar) {
                $gallery[] = asset('assets/img/produk_premium/' . $produk->gambar);
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('tbl_screenshots_produk')) {
                $screenshots = \DB::table('tbl_screenshots_produk')->where('produk_id', $produk->id_produk)->get();
                foreach ($screenshots as $ss) {
                    if (isset($ss->folder) && isset($ss->gambar)) {
                        $gallery[] = asset('assets/' . $ss->folder . '/' . $ss->gambar);
                    }
                }
            }

            return [
                'stokCounts' => $stokCounts,
                'gallery' => $gallery,
            ];
        });

        $stokCounts = $detailBundle['stokCounts'];
        $gallery = $detailBundle['gallery'];

        $prices = [];
        foreach ($produk->tipeLayanan as $tipe) {
            foreach ($tipe->varianLayanan as $varian) {
                $varian->stok_tersedia = $produk->tipe_produk === 'digital'
                    ? 999
                    : ($stokCounts[$varian->id_varian] ?? 0);
                $prices[] = (float) $varian->harga;
            }
        }

        $minPrice = count($prices) > 0 ? min($prices) : 0;
        $maxPrice = count($prices) > 0 ? max($prices) : 0;

        $idCustomerUser = \Illuminate\Support\Facades\Auth::id() ?? session('id');
        $customer = $idCustomerUser ? CustomerModel::where('user_id', $idCustomerUser)->first() : null;

        $reviews = null;
        $ratingDistribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

        if ($toko) {
            $reviewPage = max(1, (int) request()->query('page', 1));
            $reviews = $appCache->remember(\App\Services\AppCacheService::DOMAIN_SHOPS, "shop_reviews:{$toko->id_toko}:p{$reviewPage}", 180, function () use ($toko) {
                return \App\Models\Review::with('customer.user')
                    ->where('id_toko', $toko->id_toko)
                    ->orderBy('created_at', 'desc')
                    ->paginate(10);
            })->withQueryString();

            $ratingDistribution = $appCache->remember(\App\Services\AppCacheService::DOMAIN_SHOPS, "shop_rating_only:{$toko->id_toko}", 180, function () use ($toko) {
                $distributionRaw = \App\Models\Review::where('id_toko', $toko->id_toko)
                    ->selectRaw('rating, count(*) as count')
                    ->groupBy('rating')
                    ->pluck('count', 'rating')
                    ->toArray();

                $dist = [];
                for ($i = 1; $i <= 5; $i++) {
                    $dist[$i] = (int) ($distributionRaw[$i] ?? 0);
                }
                return $dist;
            });
        }

        $checkoutVouchers = collect();
        if (config('features.checkout_breakdown') && $customer) {
            $checkoutVouchers = app(\App\Services\CheckoutVoucherService::class)->available($toko?->id_toko, $customer->id);
        }

        $eventPromoMap = app(\App\Services\EventPromoService::class)->getActiveVariantPromoMap(
            array_map('intval', $variantIds)
        );

        return view('premium_customer.detail', compact(
            'produk', 
            'customer', 
            'toko', 
            'reviews', 
            'ratingDistribution',
            'minPrice',
            'maxPrice',
            'gallery', 'checkoutVouchers', 'eventPromoMap'
        ));
    }

    // === 2. Riwayat Pembelian Customer ===
    public function riwayat(Request $request)
    {
        $idCustomerUser = \Illuminate\Support\Facades\Auth::id() ?? session('id');
        $customer = $idCustomerUser ? CustomerModel::where('user_id', $idCustomerUser)->first() : null;

        if (!$customer) {
            return redirect('/')->with('error', 'Profil pelanggan tidak ditemukan.');
        }

        // Sinkronisasi transaksi pending dalam 24 jam terakhir secara aman
        $pendingPurchases = Pembelian::where('id_customer', $customer->id)
            ->where('status', PembelianStatus::PENDING)
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        foreach ($pendingPurchases as $pPending) {
            $hasGatewayTx = !empty($pPending->payment_gateway) && !empty($pPending->gateway_reference);
            $isExpiredByTime = $pPending->reserved_until && $pPending->reserved_until < now();

            if ($hasGatewayTx) {
                $cacheKey = 'verify_riwayat_order_' . $pPending->order_id;
                if ($isExpiredByTime || !Cache::has($cacheKey)) {
                    Cache::put($cacheKey, true, 20);
                    try {
                        $gatewayName = $pPending->payment_gateway;
                        $gateway = \App\Services\Gateways\PaymentGatewayFactory::make($gatewayName);
                        $statusData = $gateway->verifyStatus($pPending->order_id, (int) round((float) $pPending->harga_saat_beli));

                        if ($statusData['status'] === PembelianStatus::SUCCESS) {
                            $this->paymentProcessor->markAsSuccess($pPending, [
                                'payment_type' => $statusData['payment_type'] ?? $gatewayName,
                                'payment_gateway' => $gatewayName,
                                'gross_amount' => $statusData['gross_amount'] ?? $pPending->harga_saat_beli,
                                'transaction_id' => $statusData['transaction_id'] ?? null,
                            ]);
                            continue;
                        }
                        if (in_array($statusData['status'], [PembelianStatus::FAILED, PembelianStatus::EXPIRED], true)) {
                            $this->paymentProcessor->markAsFailed($pPending, $statusData['status']->value ?? 'expire', $gatewayName);
                            continue;
                        }
                    } catch (\Throwable $e) {
                        // fallback to expiry check below
                    }
                }
            }

            if ($isExpiredByTime) {
                try {
                    $this->paymentProcessor->markAsFailed($pPending, 'expire', $pPending->payment_gateway ?? 'system');
                } catch (\Throwable $e) {
                }
            }
        }

        $startDateInput = $request->input('start_date');
        $endDateInput = $request->input('end_date');
        $statusFilter = strtolower(trim((string) $request->query('status', '')));

        $query = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'pembayaran', 'review'])
            ->where('id_customer', $customer->id);

        if ($statusFilter === 'pending') {
            $query->where('status', PembelianStatus::PENDING)
                ->where(function ($q) {
                    $q->whereNull('reserved_until')->orWhere('reserved_until', '>', now());
                });
        } elseif ($statusFilter === 'success') {
            $query->where('status', PembelianStatus::SUCCESS);
        } elseif (in_array($statusFilter, ['failed', 'expired', 'cancelled'], true)) {
            $query->where(function ($q) {
                $q->whereIn('status', [
                    PembelianStatus::FAILED,
                    PembelianStatus::EXPIRED,
                    PembelianStatus::CANCELLED,
                ])->orWhere(function ($sub) {
                    $sub->where('status', PembelianStatus::PENDING)
                        ->whereNotNull('reserved_until')
                        ->where('reserved_until', '<=', now());
                });
            });
        }

        if ($startDateInput && $endDateInput) {
            try {
                $startDate = \Illuminate\Support\Carbon::parse($startDateInput)->startOfDay();
                $endDate = \Illuminate\Support\Carbon::parse($endDateInput)->endOfDay();

                if ($startDate->greaterThan($endDate)) {
                    return redirect()->back()->with('error', 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
                }

                if ($startDate->diffInDays($endDate) > 365) {
                    return redirect()->back()->with('error', 'Rentang tanggal maksimal adalah 1 tahun.');
                }

                $query->whereBetween('created_at', [$startDate, $endDate]);
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Format tanggal tidak valid.');
            }
        }

        $pembelian = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('premium_customer.riwayat', compact('pembelian'));
    }

    // === 3. Tampilkan Kredensial (Decrypt On-Demand) ===
    public function kredensial($order_id)
    {
        $pembelian = Pembelian::with(['stokAkun', 'varianLayanan.tipeLayanan.produk'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $this->authorize('view', $pembelian);

        // JANGAN PERNAH expose password KECUALI jika status sudah 'success' dan miliknya sendiri.
        if ($pembelian->status !== PembelianStatus::SUCCESS) {
            return response()->json(['error' => 'Pembayaran belum diselesaikan atau transaksi expired.'], 403);
        }

        if (!$pembelian->stokAkun || (int) $pembelian->stokAkun->id_pembelian !== (int) $pembelian->id_pembelian) {
            $ticketId = \Illuminate\Support\Facades\Schema::hasTable('tbl_laporan')
                ? \App\Models\Laporan::where('id_pembelian', $pembelian->id_pembelian)->latest('id')->value('id')
                : null;

            return response()->json([
                'awaiting_stock' => true,
                'error' => 'Pembayaran Anda sudah diterima, namun stok sedang disiapkan oleh Seller/Admin. Tim kami sudah mendapatkan notifikasi prioritas.',
                'laporan_url' => $ticketId ? route('laporan.show', $ticketId) : route('customer.laporan'),
            ], 202);
        }

        // Laravel automatically decrypts password_encrypted due to encrypted cast on StokAkun model
        return response()->json([
            'awaiting_stock' => false,
            'email_username' => $pembelian->stokAkun->email_username,
            'password' => $pembelian->stokAkun->password_encrypted,
            'catatan' => $pembelian->stokAkun->catatan,
        ]);
    }

    // === 3b. Download File Digital ===
    public function downloadDigital($order_id)
    {
        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk', 'customer'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $this->authorize('view', $pembelian);

        if ($pembelian->status !== \App\Enums\PembelianStatus::SUCCESS) {
            return redirect()->back()->with('error', 'Pembayaran belum diselesaikan atau transaksi expired.');
        }

        if ($pembelian->varianLayanan->tipeLayanan->produk->tipe_produk !== 'digital') {
            return redirect()->back()->with('error', 'Ini bukan produk digital.');
        }

        if (empty($pembelian->varianLayanan->file_path)) {
            return redirect()->back()->with('error', 'File belum tersedia. Silakan hubungi seller.');
        }

        $privatePath = storage_path('app/private/file_digital/' . $pembelian->varianLayanan->file_path);
        $publicPath = public_path('assets/file_digital/' . $pembelian->varianLayanan->file_path);

        if (file_exists($privatePath)) {
            $filePath = $privatePath;
        } elseif (file_exists($publicPath)) {
            $filePath = $publicPath;
        } else {
            return redirect()->back()->with('error', 'File tidak ditemukan di server.');
        }

        $friendlyName = \Illuminate\Support\Str::slug($pembelian->varianLayanan->nama_varian) . '.' . pathinfo($filePath, PATHINFO_EXTENSION);
        return response()->download($filePath, $friendlyName);
    }

    // === 4. Download Invoice PDF ===
    public function downloadInvoice($order_id)
    {
        $pembelian = Pembelian::with([
            'customer.user',
            'varianLayanan.tipeLayanan.produk.toko',
            'pembayaran'
        ])
        ->where('order_id', $order_id)
        ->firstOrFail();

        $this->authorize('view', $pembelian);

        if ($pembelian->status !== PembelianStatus::SUCCESS) {
            return redirect()->back()->with('error', 'Invoice hanya tersedia untuk transaksi yang sudah sukses.');
        }

        $pdf = Pdf::loadView('invoice.pdf_invoice', compact('pembelian'));
        
        return $pdf->download("invoice-{$order_id}.pdf");
    }

    // === 5. Form Review Toko ===
    public function reviewShow($order_id)
    {
        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'review'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $this->authorize('view', $pembelian);

        if ($pembelian->status !== PembelianStatus::SUCCESS) {
            return redirect()->route('premium.riwayat')->with('error', 'Review hanya dapat diberikan untuk transaksi yang sukses.');
        }

        if ($pembelian->review) {
            return redirect()->route('premium.riwayat')->with('error', 'Kamu sudah memberikan review untuk transaksi ini.');
        }

        return view('premium_customer.review_form', compact('pembelian'));
    }

    // === 6. Simpan Review Toko ===
    public function reviewStore(Request $request, $order_id)
    {
        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'review', 'customer'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $this->authorize('view', $pembelian);

        if ($pembelian->status !== PembelianStatus::SUCCESS) {
            return redirect()->route('premium.riwayat')->with('error', 'Review hanya dapat diberikan untuk transaksi yang sukses.');
        }

        if ($pembelian->review) {
            return redirect()->route('premium.riwayat')->with('error', 'Kamu sudah memberikan review untuk transaksi ini.');
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:1000',
        ], [
            'rating.required' => 'Rating wajib diisi.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 5.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        // Sanitize komentar
        $komentar = $request->input('komentar') ? strip_tags($request->input('komentar')) : null;
        $produk = $pembelian->varianLayanan?->tipeLayanan?->produk;
        $toko = $produk?->toko;

        if (!$toko) {
            return redirect()->route('premium.riwayat')->with('error', 'Data toko untuk transaksi ini tidak ditemukan.');
        }

        try {
            $alreadyReviewed = false;
            \Illuminate\Support\Facades\DB::transaction(function () use ($pembelian, $produk, $toko, $request, $komentar, &$alreadyReviewed) {
                $lockedOrder = Pembelian::where('id_pembelian', $pembelian->id_pembelian)->lockForUpdate()->first();
                if (\App\Models\Review::where('id_pembelian', $lockedOrder->id_pembelian)->exists()) {
                    $alreadyReviewed = true;
                    return;
                }

                $reviewPayload = [
                    'id_pembelian' => $lockedOrder->id_pembelian,
                    'id_toko' => $toko->id_toko,
                    'id_customer' => $lockedOrder->id_customer,
                    'rating' => (int) $request->input('rating'),
                    'komentar' => $komentar,
                ];
                if ($produk && \Illuminate\Support\Facades\Schema::hasColumn('tbl_review', 'produk_id')) {
                    $reviewPayload['produk_id'] = $produk->id_produk;
                }

                \App\Models\Review::create($reviewPayload);

                $lockedToko = Toko::where('id_toko', $toko->id_toko)->lockForUpdate()->first();
                if ($lockedToko) {
                    $lockedToko->syncRatings();
                }
            });

            if ($alreadyReviewed) {
                return redirect()->route('premium.riwayat')->with('success', 'Review kamu untuk transaksi ini sudah tersimpan.');
            }
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return redirect()->route('premium.riwayat')->with('success', 'Review kamu untuk transaksi ini sudah tersimpan.');
        }

        return redirect()->route('premium.riwayat')->with('success', 'Terima kasih! Review kamu berhasil disimpan.');
    }

    // === 5. Member / Level Saya ===
    public function member(Request $request)
    {
        $idCustomerUser = \Illuminate\Support\Facades\Auth::id() ?? session('id');
        $customer = $idCustomerUser ? CustomerModel::with(['tier', 'user'])->where('user_id', $idCustomerUser)->first() : null;

        if (!$customer) {
            return redirect('/')->with('error', 'Profil pelanggan tidak ditemukan.');
        }

        // 1. Progress ke tier berikutnya
        $progressInfo = $customer->progressKeTierBerikutnya();

        // 2. Daftar semua tier
        $allTiers = CustomerTier::orderBy('urutan', 'asc')->get();

        // 3. Voucher yang eligible (aktif, sudah mulai berlaku, belum expired, kuota tersedia, toko aktif tidak dibanned)
        $vouchers = Voucher::with('toko')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('berlaku_dari')->orWhere('berlaku_dari', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', now()->startOfDay());
            })
            ->where(function ($q) {
                $q->whereNull('kuota_total')->orWhereColumn('kuota_terpakai', '<', 'kuota_total');
            })
            ->where(function ($q) {
                $q->where('scope', 'global')
                    ->orWhereHas('toko', fn ($tokoQ) => $tokoQ->where('status', 'aktif')->where('is_banned', false));
            })
            ->orderBy('created_at', 'desc')
            ->get();

        // Customer's claimed voucher IDs
        $claimedVoucherIds = VoucherKlaim::where('id_customer', $customer->id)
            ->pluck('id_voucher')
            ->toArray();

        return view('premium_customer.member', compact(
            'customer',
            'progressInfo',
            'allTiers',
            'vouchers',
            'claimedVoucherIds'
        ));
    }

    // === 6. Klaim Voucher Customer ===
    public function klaimVoucher(Request $request, $id_voucher)
    {
        $idCustomerUser = \Illuminate\Support\Facades\Auth::id();
        $customer = CustomerModel::where('user_id', $idCustomerUser)->first();

        if (!$customer) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'Profil pelanggan tidak ditemukan.'], 404);
            }
            return redirect()->back()->with('error', 'Profil pelanggan tidak ditemukan.');
        }

        try {
            $claimResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id_voucher, $customer) {
                $voucher = Voucher::where('id_voucher', $id_voucher)->lockForUpdate()->first();

                if (!$voucher || !$voucher->is_active) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Voucher tidak aktif atau tidak ditemukan.'];
                }

                $now = now();
                if ($voucher->berlaku_dari && $now->lt($voucher->berlaku_dari)) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Voucher belum berlaku.'];
                }

                if ($voucher->berlaku_sampai && $now->gt(\Carbon\Carbon::parse($voucher->berlaku_sampai)->endOfDay())) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Voucher telah kedaluwarsa.'];
                }

                if ($voucher->kuota_total !== null && $voucher->kuota_terpakai >= $voucher->kuota_total) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Kuota voucher telah habis.'];
                }

                $alreadyClaimed = VoucherKlaim::where('id_voucher', $voucher->id_voucher)
                    ->where('id_customer', $customer->id)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyClaimed) {
                    return ['ok' => false, 'code' => 400, 'message' => 'Anda sudah mengklaim voucher ini.', 'already_claimed' => true];
                }

                VoucherKlaim::create([
                    'id_voucher' => $voucher->id_voucher,
                    'id_customer' => $customer->id,
                    'id_pembelian' => null,
                    'created_at' => now(),
                ]);

                return ['ok' => true, 'code' => 200, 'message' => 'Voucher berhasil diklaim!'];
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $claimResult = ['ok' => false, 'code' => 400, 'message' => 'Anda sudah mengklaim voucher ini.', 'already_claimed' => true];
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => $claimResult['ok'],
                'already_claimed' => $claimResult['already_claimed'] ?? false,
                'message' => $claimResult['message'],
            ], $claimResult['code']);
        }

        return redirect()->back()->with($claimResult['ok'] ? 'success' : 'error', $claimResult['message']);
    }

    // === 7. Referral Dashboard ===
    public function referral(Request $request)
    {
        $idCustomerUser = \Illuminate\Support\Facades\Auth::id();
        $customer = CustomerModel::with('tier')->where('user_id', $idCustomerUser)->first();

        if (!$customer) {
            return redirect('/')->with('error', 'Profil pelanggan tidak ditemukan.');
        }

        if (empty($customer->kode_referral)) {
            \Illuminate\Support\Facades\DB::transaction(function () use (&$customer) {
                $locked = CustomerModel::where('id', $customer->id)->lockForUpdate()->first();
                if ($locked && empty($locked->kode_referral)) {
                    do {
                        $candidate = 'REF-' . strtoupper(\Illuminate\Support\Str::random(6));
                    } while (CustomerModel::where('kode_referral', $candidate)->exists());
                    $locked->kode_referral = $candidate;
                    $locked->save();
                }
                if ($locked) {
                    $customer = $locked->load('tier');
                }
            });
        }

        $shareUrl = url('/pendaftaran?ref=' . $customer->kode_referral);
        $bonusAmount = (float) config('referral.bonus_akumulasi', 50000);

        $referredCustomers = CustomerModel::with('user')
            ->where('direferensikan_oleh', $customer->id)
            ->get();

        return view('premium_customer.referral', compact('customer', 'shareUrl', 'bonusAmount', 'referredCustomers'));
    }
}
