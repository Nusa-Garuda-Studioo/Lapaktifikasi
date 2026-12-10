<?php

namespace App\Http\Controllers;

use App\Enums\PembelianStatus;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentValidationException;
use App\Mail\MailProdukBeli;
use App\Models\BeliProdukModel;
use App\Models\CustomerModel;
use App\Models\PembayaranModel;
use App\Models\Pembelian;
use App\Models\ProdukModel;
use App\Models\User;
use App\Models\VarianLayanan;
use App\Services\Gateways\PakasirGateway;
use App\Services\Gateways\PaymentGatewayFactory;
use App\Services\Gateways\TriPayGateway;
use App\Services\PaymentChannelCatalogService;
use App\Services\PaymentProcessingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PembayaranController extends Controller
{
    protected PaymentProcessingService $paymentProcessor;
    protected PaymentChannelCatalogService $channelCatalog;

    public function __construct(
        PaymentProcessingService $paymentProcessor,
        PaymentChannelCatalogService $channelCatalog
    ) {
        $this->paymentProcessor = $paymentProcessor;
        $this->channelCatalog = $channelCatalog;
    }

    private function syncTransactionStatus(string $order_id, $beli_produk = null, bool $force = false)
    {
        $cacheKey = 'sync_status_' . $order_id;
        if (!$force && Cache::has($cacheKey)) {
            return null;
        }
        Cache::put($cacheKey, true, 20);

        // 1. Premium / Digital order (Pembelian)
        $pembelian = Pembelian::where('order_id', $order_id)->first();
        if ($pembelian) {
            if ($pembelian->status === PembelianStatus::SUCCESS) {
                return $pembelian;
            }

            // Jika belum ada transaksi aktif di gateway manapun, jangan panggil API gateway sia-sia
            if (empty($pembelian->gateway_reference) && empty($pembelian->payment_gateway)) {
                if ($pembelian->reserved_until && $pembelian->reserved_until < now()) {
                    $this->paymentProcessor->markAsFailed($pembelian, 'expire', 'system');
                }
                return $pembelian->fresh();
            }

            $gatewayName = $pembelian->payment_gateway ?: 'midtrans';

            try {
                $gateway = PaymentGatewayFactory::make($gatewayName);
                $statusData = $gateway->verifyStatus($order_id, (int) round((float) $pembelian->harga_saat_beli));

                if ($statusData['status'] === PembelianStatus::SUCCESS) {
                    $expectedAmount = (int) round((float) $pembelian->harga_saat_beli);
                    $verifiedGross = isset($statusData['gross_amount']) ? (int) round((float) $statusData['gross_amount']) : $expectedAmount;
                    if ($expectedAmount > 0 && $verifiedGross > 0 && $verifiedGross < $expectedAmount) {
                        Log::warning('syncTransactionStatus rejected underpaid amount', [
                            'order_id' => $order_id,
                            'expected' => $expectedAmount,
                            'verified' => $verifiedGross,
                        ]);
                        return $pembelian->fresh();
                    }

                    $this->paymentProcessor->markAsSuccess($pembelian, [
                        'payment_type' => $statusData['payment_type'] ?? $gatewayName,
                        'payment_gateway' => $gatewayName,
                        'gross_amount' => $verifiedGross ?: $pembelian->harga_saat_beli,
                        'transaction_id' => $statusData['transaction_id'] ?? null,
                        'matched_order_id' => $order_id,
                    ]);
                } elseif (in_array($statusData['status'], [PembelianStatus::FAILED, PembelianStatus::EXPIRED], true)) {
                    $this->paymentProcessor->markAsFailed($pembelian, $statusData['status']->value ?? 'failed', $gatewayName);
                } elseif ($pembelian->reserved_until && $pembelian->reserved_until < now()) {
                    $this->paymentProcessor->markAsFailed($pembelian, 'expire', $gatewayName);
                }
            } catch (\Throwable $e) {
                if ($pembelian->reserved_until && $pembelian->reserved_until < now()) {
                    $this->paymentProcessor->markAsFailed($pembelian, 'expire', $gatewayName);
                }
            }

            return $pembelian->fresh();
        }

        // 2. Fallback Legacy ZIP order
        if (!$beli_produk) {
            $beli_produk = BeliProdukModel::where('order_id', $order_id)->first();
        }

        if (!$beli_produk || $beli_produk->status == 'success') {
            return $beli_produk;
        }

        try {
            $gateway = PaymentGatewayFactory::make('midtrans');
            $statusData = $gateway->verifyStatus($order_id);
            if ($statusData['status'] === PembelianStatus::SUCCESS) {
                $tanggal_saat_ini = date('Y-m-d');

                if (!PembayaranModel::where('order_id', $order_id)->exists()) {
                    PembayaranModel::create([
                        'total' => $statusData['gross_amount'],
                        'metode' => $statusData['payment_type'] ?? 'midtrans',
                        'order_id' => $order_id,
                    ]);
                }

                $beli_produk->update([
                    'status' => 'success',
                    'tanggal_transaksi' => $tanggal_saat_ini,
                ]);

                $produk = ProdukModel::find($beli_produk->produk_id);
                $user = User::find($beli_produk->user_id);

                if ($user && $produk) {
                    try {
                        Mail::to($user->email)->send(new MailProdukBeli(
                            $user->name,
                            $produk->nama_produk,
                            $produk->deskripsi,
                            $statusData['gross_amount'] ?? $beli_produk->harga_beli,
                            $order_id
                        ));
                    } catch (\Throwable $mailEx) {
                        Log::error('Failed to send mail in syncTransactionStatus: ' . $mailEx->getMessage());
                    }
                }
            } elseif (in_array($statusData['raw_status'] ?? '', ['deny', 'expire', 'cancel'], true)) {
                $beli_produk->update(['status' => 'deny']);
            }
        } catch (\Throwable $e) {
            // Order might not exist on Midtrans yet
        }

        return $beli_produk;
    }

    public function index()
    {
        return redirect()->route('premium.riwayat');
    }

    private function isStoreUnavailable(Pembelian $pembelian): bool
    {
        $pembelian->loadMissing('varianLayanan.tipeLayanan.produk.toko');
        $toko = $pembelian->varianLayanan?->tipeLayanan?->produk?->toko;
        if (!$toko) {
            return false;
        }
        $isActive = in_array(strtolower((string) $toko->status), ['aktif', 'active'], true);

        return (bool) $toko->is_banned || !$isActive;
    }

    private function recordPaymentAttempt(Pembelian $pembelian, string $orderId, ?string $gateway, ?string $reference, string $status = 'active'): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('tbl_pembelian_payment_attempts')) {
            return;
        }
        try {
            \App\Models\PembelianPaymentAttempt::updateOrCreate(
                ['order_id' => $orderId],
                [
                    'id_pembelian' => $pembelian->id_pembelian,
                    'payment_gateway' => $gateway,
                    'gateway_reference' => $reference,
                    'status' => $status,
                ]
            );
        } catch (\Throwable $e) {
            Log::debug('recordPaymentAttempt skipped: ' . $e->getMessage());
        }
    }

    public function metode_pembayaran(Request $request, string $order_id)
    {
        $user = Auth::user() ?? (session()->has('id') ? User::find(session('id')) : null);
        if (!$user) {
            return redirect()->route('login')->with('error', 'Silakan masuk terlebih dahulu untuk melanjutkan pembayaran.');
        }

        $pembelian = Pembelian::findByOrderIdOrAttempt($order_id);
        if ($pembelian) {
            $this->authorize('view', $pembelian);

            // Jika user mengakses order_id lama (dari tab lama / tombol Back setelah Ganti Metode), arahkan halus ke order_id aktif
            if ($pembelian->order_id !== $order_id) {
                return redirect()->route('metode_pembayaran', $pembelian->order_id);
            }

            // Force sync jika waktu reservasi sudah lewat atau diminta manual refresh agar tidak salah expire pesanan lunas
            $isOverdue = $pembelian->reserved_until && $pembelian->reserved_until < now();
            $forceSync = $isOverdue || $request->boolean('refresh');
            if ($pembelian->status === PembelianStatus::PENDING && (!empty($pembelian->gateway_reference) || $isOverdue)) {
                $this->syncTransactionStatus($order_id, null, $forceSync);
            }

            $pembelian = Pembelian::where('order_id', $order_id)->first();

            if ($pembelian->status === PembelianStatus::SUCCESS) {
                return redirect()->route('premium.riwayat')->with('success', 'Pembayaran berhasil dikonfirmasi. Pesanan Anda sudah aktif.');
            }

            if ($pembelian->status === PembelianStatus::PENDING && $this->isStoreUnavailable($pembelian)) {
                $this->paymentProcessor->markAsFailed($pembelian, 'cancelled', 'store_disabled');
                return redirect()->route('premium.riwayat')
                    ->with('error', 'Toko penjual sedang dinonaktifkan sehingga pesanan menunggu pembayaran dibatalkan otomatis.');
            }

            if (
                in_array($pembelian->status, [PembelianStatus::EXPIRED, PembelianStatus::CANCELLED, PembelianStatus::FAILED], true)
                || ($pembelian->reserved_until && $pembelian->reserved_until < now())
            ) {
                if ($pembelian->status === PembelianStatus::PENDING) {
                    $this->paymentProcessor->markAsFailed($pembelian, 'expire', $pembelian->payment_gateway ?? 'system');
                }
                return redirect()->route('premium.riwayat')
                    ->with('error', 'Batas waktu pembayaran untuk pesanan ini telah habis sehingga transaksi dibatalkan otomatis. Silakan buat pesanan baru.');
            }

            $nomorTeleponCustomer = CustomerModel::where('user_id', $user->id)->first();
            $varian = VarianLayanan::with('tipeLayanan.produk')->findOrFail($pembelian->id_varian);
            $tipe = $varian->tipeLayanan;
            $produk = $tipe->produk;

            $pathId = $pembelian->order_id;
            $orderIdProduk = $pembelian->order_id;
            $reserved_expired_at = $pembelian->reserved_until;

            $hasActiveTransaction = false;
            $tripayActiveDetail = null;
            $tripayDetailLoadError = false;
            $pakasirRedirectUrl = null;
            $midtransSnapToken = null;

            if ($pembelian->payment_gateway === 'pakasir' && $pembelian->gateway_reference && $reserved_expired_at && $reserved_expired_at->isFuture()) {
                $hasActiveTransaction = true;
                try {
                    $pakasirRedirectUrl = (new PakasirGateway())->buildRedirectUrl($pembelian);
                } catch (\Throwable $e) {
                    Log::warning('Failed to build active Pakasir redirect URL: ' . $e->getMessage());
                }
            } elseif ($pembelian->payment_gateway === 'tripay' && $pembelian->gateway_reference && $reserved_expired_at && $reserved_expired_at->isFuture()) {
                $hasActiveTransaction = true;
                try {
                    $tripayGateway = PaymentGatewayFactory::make('tripay');
                    $tripayActiveDetail = $tripayGateway->verifyStatus($pembelian->order_id, (int) round((float) $pembelian->harga_saat_beli));
                    if (empty($tripayActiveDetail['raw_response'])) {
                        $tripayDetailLoadError = true;
                    }
                } catch (\Throwable $e) {
                    $tripayDetailLoadError = true;
                    Log::warning('Failed to load active TriPay transaction details: ' . $e->getMessage());
                }
            } elseif ($pembelian->payment_gateway === 'midtrans' && $pembelian->gateway_reference && $reserved_expired_at && $reserved_expired_at->isFuture()) {
                $hasActiveTransaction = true;
                $midtransSnapToken = $pembelian->gateway_reference;
            }

            $tripayChannels = [];
            $paymentCatalog = null;
            if (!$hasActiveTransaction) {
                $paymentCatalog = $this->channelCatalog->buildForOrder((int) round((float) $pembelian->harga_saat_beli));
                if (in_array('tripay', $paymentCatalog['active_gateways'], true)) {
                    try {
                        $tripayChannels = (new TriPayGateway())->getPaymentChannels();
                    } catch (\Throwable $e) {
                        $tripayChannels = [];
                    }
                }
            }

            return view('pembayaran.metode_pembayaran', compact(
                'produk',
                'pathId',
                'orderIdProduk',
                'user',
                'nomorTeleponCustomer',
                'pembelian',
                'varian',
                'reserved_expired_at',
                'hasActiveTransaction',
                'tripayActiveDetail',
                'tripayDetailLoadError',
                'pakasirRedirectUrl',
                'midtransSnapToken',
                'tripayChannels',
                'paymentCatalog'
            ));
        }

        // Legacy ZIP product order fallback
        $beli_produk = BeliProdukModel::where('order_id', $order_id)->first();
        if (!$beli_produk) {
            return redirect()->route('premium.riwayat')->with('error', 'Pesanan tidak ditemukan.');
        }

        if ($beli_produk->status == 'success') {
            return redirect()->route('premium.riwayat')->with('success', 'Pembayaran berhasil dikonfirmasi.');
        }

        $produk = ProdukModel::find($beli_produk->produk_id);
        $nomorTeleponCustomer = CustomerModel::where('user_id', $user->id)->first();

        \Midtrans\Config::$serverKey = (string) config('midtrans.server_key', '');
        \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production', false);
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        $params = [
            'item_details' => [[
                'id' => (string) $produk->id_produk,
                'price' => (int) round((float) $produk->harga),
                'quantity' => (int) ($beli_produk->qty ?? 1),
                'name' => Str::limit((string) $produk->nama_produk, 47, '...'),
            ]],
            'transaction_details' => [
                'order_id' => $beli_produk->order_id,
                'gross_amount' => (int) round((float) $produk->harga),
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $nomorTeleponCustomer?->nomor_telepon ?? '',
            ],
            'callbacks' => [
                'finish' => route('bukti_pembayaran.status', ['order_id' => $beli_produk->order_id]),
            ],
        ];

        $pathId = $beli_produk->order_id;
        $orderIdProduk = $beli_produk->order_id;

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'has already been taken')) {
                try {
                    $status = \Midtrans\Transaction::status($orderIdProduk);
                    if ($status->transaction_status == 'pending') {
                        return redirect()->route('premium.riwayat')->with('error', 'Pembayaran sedang menunggu penyelesaian di Midtrans.');
                    }
                } catch (\Throwable $statusEx) {
                    // ignore
                }
            }
            return redirect()->route('premium.riwayat')->with('error', 'Layanan Midtrans sedang mengalami kendala. Silakan coba lagi beberapa saat lagi.');
        }

        return view('pembayaran.metode_pembayaran', compact('produk', 'snapToken', 'pathId', 'orderIdProduk', 'user', 'nomorTeleponCustomer'));
    }

    public function generate_transaksi(Request $request, string $order_id)
    {
        $pembelian = Pembelian::where('order_id', $order_id)->first();
        if (!$pembelian) {
            $rotated = Pembelian::findByOrderIdOrAttempt($order_id);
            if ($rotated) {
                $this->authorize('view', $rotated);
                return response()->json([
                    'success' => false,
                    'error_category' => 'payment_rule',
                    'error_code' => 'ORDER_ROTATED',
                    'title' => 'Metode Pembayaran Sudah Diubah',
                    'error' => 'Halaman pembayaran Anda sudah diperbarui di tab lain. Mengalihkan ke halaman terbaru...',
                    'message' => 'Halaman pembayaran Anda sudah diperbarui di tab lain.',
                    'redirect_url' => route('metode_pembayaran', $rotated->order_id),
                ], 409);
            }

            return response()->json([
                'success' => false,
                'error_category' => 'payment_rule',
                'error_code' => 'ORDER_NOT_FOUND',
                'title' => 'Pesanan Tidak Ditemukan',
                'error' => 'Data pesanan tidak ditemukan atau sudah dihapus.',
                'message' => 'Data pesanan tidak ditemukan atau sudah dihapus.',
            ], 404);
        }

        $this->authorize('view', $pembelian);

        $lock = null;
        try {
            try {
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 15);
                $lock->block(10);
            } catch (\Throwable $e) {
            }

            $pembelian->refresh();

            // Guard status transaksi sebelum membuat pembayaran di gateway
            if ($pembelian->status === PembelianStatus::SUCCESS) {
                return response()->json([
                    'success' => false,
                    'error_category' => 'payment_rule',
                    'error_code' => 'ORDER_ALREADY_PAID',
                    'title' => 'Pesanan Sudah Dibayar',
                    'error' => 'Pesanan ini sudah berhasil dibayar sebelumnya.',
                    'message' => 'Pesanan ini sudah berhasil dibayar sebelumnya.',
                    'redirect_url' => route('premium.riwayat'),
                ], 409);
            }

            if ($pembelian->status === PembelianStatus::PENDING && $this->isStoreUnavailable($pembelian)) {
                $this->paymentProcessor->markAsFailed($pembelian, 'cancelled', 'store_disabled');
                return response()->json([
                    'success' => false,
                    'error_category' => 'payment_rule',
                    'error_code' => 'STORE_DISABLED',
                    'title' => 'Toko Sedang Dinonaktifkan',
                    'error' => 'Toko penjual sedang dinonaktifkan sehingga pesanan ini dibatalkan otomatis.',
                    'message' => 'Toko penjual sedang dinonaktifkan sehingga pesanan ini dibatalkan otomatis.',
                    'redirect_url' => route('premium.riwayat'),
                ], 422);
            }

            if (
                $pembelian->status !== PembelianStatus::PENDING
                || ($pembelian->reserved_until && $pembelian->reserved_until->isPast())
            ) {
                if ($pembelian->status === PembelianStatus::PENDING) {
                    $this->syncTransactionStatus($order_id, null, true);
                    $pembelian->refresh();
                    if ($pembelian->status === PembelianStatus::SUCCESS) {
                        return response()->json([
                            'success' => false,
                            'error_category' => 'payment_rule',
                            'error_code' => 'ORDER_ALREADY_PAID',
                            'title' => 'Pesanan Sudah Dibayar',
                            'error' => 'Pembayaran Anda baru saja terkonfirmasi lunas.',
                            'message' => 'Pembayaran Anda baru saja terkonfirmasi lunas.',
                            'redirect_url' => route('premium.riwayat'),
                        ], 409);
                    }
                    $this->paymentProcessor->markAsFailed($pembelian, 'expire', $pembelian->payment_gateway ?? 'system');
                }

                return response()->json([
                    'success' => false,
                    'error_category' => 'payment_rule',
                    'error_code' => 'ORDER_EXPIRED',
                    'title' => 'Batas Waktu Pesanan Berakhir',
                    'error' => 'Waktu pembayaran untuk pesanan ini telah habis dan pesanan dibatalkan otomatis.',
                    'message' => 'Waktu pembayaran untuk pesanan ini telah habis dan pesanan dibatalkan otomatis.',
                    'suggestion' => 'Silakan kembali ke katalog untuk membuat pesanan baru.',
                    'redirect_url' => route('premium.katalog'),
                ], 422);
            }

            $gateway_name = strtolower(trim((string) $request->input('gateway', 'tripay')));
            $channel = strtoupper(trim((string) $request->input('channel', 'QRIS')));
            $amount = (int) round((float) $pembelian->harga_saat_beli);

            // Validasi status aktif gateway, ketersediaan channel, dan batas min/max nominal
            try {
                $this->channelCatalog->validateSelection($gateway_name, $channel, $amount);
            } catch (PaymentValidationException $e) {
                return response()->json($e->toResponseArray(), $e->httpStatus);
            }

            $hasLiveTx = !empty($pembelian->payment_gateway)
                && !empty($pembelian->gateway_reference)
                && (!$pembelian->reserved_until || $pembelian->reserved_until->isFuture());

            // Cegah 2 tab membuat tagihan aktif di 2 gateway berbeda untuk order yang sama
            if ($hasLiveTx && $pembelian->payment_gateway !== $gateway_name) {
                return response()->json([
                    'success' => false,
                    'error_category' => 'payment_rule',
                    'error_code' => 'PAYMENT_METHOD_ALREADY_ACTIVE',
                    'title' => 'Tagihan Aktif Sudah Dibuat',
                    'error' => 'Pesanan ini sudah memiliki tagihan aktif pada metode pembayaran lain. Klik Ganti Metode terlebih dahulu jika ingin berpindah.',
                    'message' => 'Pesanan ini sudah memiliki tagihan aktif pada metode pembayaran lain.',
                    'redirect_url' => route('metode_pembayaran', $pembelian->order_id),
                ], 409);
            }

            // Reuse transaksi aktif jika user mengklik metode yang sama
            if ($hasLiveTx && $gateway_name === 'pakasir') {
                try {
                    $redirectUrl = (new PakasirGateway())->buildRedirectUrl($pembelian);
                    return response()->json([
                        'success' => true,
                        'gateway' => 'pakasir',
                        'redirect_url' => $redirectUrl,
                    ]);
                } catch (PaymentGatewayException $e) {
                    $alt = $this->channelCatalog->findAlternativeOption('pakasir', 'qris', $amount);
                    $payload = $e->toResponseArray();
                    $payload['recommended_option'] = $alt;
                    return response()->json($payload, $e->httpStatus);
                }
            }

            if ($hasLiveTx && $gateway_name === 'tripay') {
                return response()->json(['success' => true, 'gateway' => 'tripay']);
            }

            if ($hasLiveTx && $gateway_name === 'midtrans') {
                return response()->json([
                    'success' => true,
                    'gateway' => 'midtrans',
                    'snapToken' => $pembelian->gateway_reference,
                ]);
            }

            try {
                if ($gateway_name === 'pakasir') {
                    $pakasir = new PakasirGateway();
                    $redirectUrl = $pakasir->buildRedirectUrl($pembelian);

                    $pembelian->update([
                        'payment_gateway' => 'pakasir',
                        'gateway_reference' => 'redirect',
                    ]);
                    $this->recordPaymentAttempt($pembelian, $pembelian->order_id, 'pakasir', 'redirect', 'active');

                    return response()->json([
                        'success' => true,
                        'gateway' => 'pakasir',
                        'redirect_url' => $redirectUrl,
                    ]);
                }

                if ($gateway_name === 'tripay') {
                    $gateway = PaymentGatewayFactory::make('tripay');
                    $transactionData = $gateway->createTransaction($pembelian, $channel);
                    $pembelian->refresh();
                    $this->recordPaymentAttempt($pembelian, $pembelian->order_id, 'tripay', $pembelian->gateway_reference, 'active');

                    return response()->json([
                        'success' => true,
                        'gateway' => 'tripay',
                        'data' => $transactionData,
                    ]);
                }

                $gateway = PaymentGatewayFactory::make($gateway_name);
                $transactionData = $gateway->createTransaction($pembelian, 'qris');
                $pembelian->refresh();
                $this->recordPaymentAttempt($pembelian, $pembelian->order_id, 'midtrans', $transactionData['token'] ?? $pembelian->gateway_reference, 'active');

                return response()->json([
                    'success' => true,
                    'gateway' => 'midtrans',
                    'snapToken' => $transactionData['token'] ?? null,
                ]);
            } catch (PaymentValidationException $e) {
                $payload = $e->toResponseArray();
                if (empty($payload['recommended_option'])) {
                    $payload['recommended_option'] = $this->channelCatalog->findAlternativeOption($gateway_name, $channel, $amount);
                }
                return response()->json($payload, $e->httpStatus);
            } catch (PaymentGatewayException $e) {
                Log::error('generate_transaksi gateway error', [
                    'order_id' => $order_id,
                    'gateway' => $gateway_name,
                    'channel' => $channel,
                    'code' => $e->errorCode,
                    'detail' => $e->technicalDetail ?? $e->getMessage(),
                ]);

                $payload = $e->toResponseArray();
                $alt = $this->channelCatalog->findAlternativeOption($gateway_name, $channel, $amount);
                $payload['recommended_option'] = $alt;
                if ($alt && empty($payload['suggestion'])) {
                    $payload['suggestion'] = 'Gunakan ' . $alt['name'] . ' sebagai metode pembayaran alternatif.';
                }

                return response()->json($payload, $e->httpStatus);
            } catch (\Throwable $e) {
                Log::error('generate_transaksi unexpected error', [
                    'order_id' => $order_id,
                    'gateway' => $gateway_name,
                    'channel' => $channel,
                    'error' => $e->getMessage(),
                ]);

                $alt = $this->channelCatalog->findAlternativeOption($gateway_name, $channel, $amount);

                return response()->json([
                    'success' => false,
                    'error_category' => 'system_gateway',
                    'error_code' => 'SYSTEM_INTERNAL_ERROR',
                    'title' => 'Gangguan Sistem Pembayaran',
                    'error' => 'Terjadi kendala teknis di server saat menyiapkan tagihan pembayaran (bukan kesalahan saldo atau data Anda).',
                    'message' => 'Terjadi kendala teknis di server saat menyiapkan tagihan pembayaran (bukan kesalahan saldo atau data Anda).',
                    'suggestion' => $alt
                        ? 'Silakan coba lagi atau pindah ke ' . $alt['name'] . '.'
                        : 'Silakan coba beberapa saat lagi atau hubungi admin.',
                    'recommended_option' => $alt,
                ], 500);
            }
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
        }
    }

    /**
     * Reset transaksi gateway aktif agar pembeli dapat mengganti metode pembayaran tanpa menunggu 15 menit.
     */
    public function switch_metode(Request $request, string $order_id)
    {
        $pembelian = Pembelian::findByOrderIdOrAttempt($order_id);
        if (!$pembelian) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'error' => 'Pesanan tidak ditemukan.'], 404)
                : redirect()->route('premium.riwayat')->with('error', 'Pesanan tidak ditemukan.');
        }

        $this->authorize('view', $pembelian);

        $lock = null;
        try {
            try {
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 15);
                $lock->block(10);
            } catch (\Throwable $e) {
            }

            $pembelian->refresh();

            // Jika order_id sudah dirotasi oleh tab lain, kembalikan langsung URL baru tanpa rotasi ganda
            if ($pembelian->order_id !== $order_id) {
                $redirectUrl = route('metode_pembayaran', $pembelian->order_id);
                return $request->expectsJson()
                    ? response()->json(['success' => true, 'message' => 'Metode pembayaran sudah diperbarui.', 'redirect_url' => $redirectUrl])
                    : redirect($redirectUrl);
            }

            // Pastikan pesanan belum benar-benar dibayar di gateway sebelum mengganti metode
            $this->syncTransactionStatus($order_id, null, true);
            $pembelian->refresh();

            if ($pembelian->status === PembelianStatus::SUCCESS) {
                return $request->expectsJson()
                    ? response()->json([
                        'success' => false,
                        'error_code' => 'ORDER_ALREADY_PAID',
                        'error' => 'Pembayaran untuk pesanan ini sudah lunas. Anda akan dialihkan ke riwayat pesanan.',
                        'redirect_url' => route('premium.riwayat'),
                    ], 409)
                    : redirect()->route('premium.riwayat')->with('success', 'Pembayaran Anda sudah terkonfirmasi lunas.');
            }

            if ($pembelian->status !== PembelianStatus::PENDING || ($pembelian->reserved_until && $pembelian->reserved_until->isPast())) {
                return $request->expectsJson()
                    ? response()->json([
                        'success' => false,
                        'error_code' => 'ORDER_EXPIRED',
                        'error' => 'Batas waktu pesanan sudah berakhir.',
                        'redirect_url' => route('premium.riwayat'),
                    ], 422)
                    : redirect()->route('premium.riwayat')->with('error', 'Batas waktu pesanan sudah berakhir.');
            }

            $oldGateway = $pembelian->payment_gateway;
            $oldRef = $pembelian->gateway_reference;
            $oldOrderId = $pembelian->order_id;
            $amount = (int) round((float) $pembelian->harga_saat_beli);

            if (in_array($oldGateway, ['pakasir', 'midtrans'], true) && !empty($oldRef)) {
                try {
                    PaymentGatewayFactory::make($oldGateway)->cancelTransaction($oldOrderId, $amount);
                } catch (\Throwable $e) {
                    Log::info('Best-effort gateway cancel during switch_metode failed', [
                        'order_id' => $oldOrderId,
                        'gateway' => $oldGateway,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Simpan riwayat order_id lama sebelum rotasi agar webhook telat dari gateway lama tetap tertangkap (anti lost payment)
            $newOrderId = (string) Str::ulid();

            \Illuminate\Support\Facades\DB::transaction(function () use ($pembelian, $oldOrderId, $oldGateway, $oldRef, $newOrderId) {
                $locked = Pembelian::where('id_pembelian', $pembelian->id_pembelian)->lockForUpdate()->first();
                if (!$locked || $locked->status !== PembelianStatus::PENDING) {
                    return;
                }

                $this->recordPaymentAttempt($locked, $oldOrderId, $oldGateway, $oldRef, 'superseded');

                $locked->update([
                    'order_id' => $newOrderId,
                    'payment_gateway' => null,
                    'gateway_reference' => null,
                ]);

                $this->recordPaymentAttempt($locked, $newOrderId, null, null, 'active');
            });

            Cache::forget('sync_status_' . $order_id);

            $redirectUrl = route('metode_pembayaran', $newOrderId);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Silakan pilih metode pembayaran yang baru.',
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return redirect($redirectUrl)->with('success', 'Silakan pilih metode pembayaran lain.');
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
        }
    }

    /**
     * Batalkan pesanan PENDING oleh pembeli dan lepaskan reservasi stok segera.
     */
    public function batalkan_pesanan(Request $request, string $order_id)
    {
        $pembelian = Pembelian::findByOrderIdOrAttempt($order_id);
        if (!$pembelian) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'error' => 'Pesanan tidak ditemukan.'], 404)
                : redirect()->route('premium.riwayat')->with('error', 'Pesanan tidak ditemukan.');
        }

        $this->authorize('view', $pembelian);

        $lock = null;
        try {
            try {
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 15);
                $lock->block(10);
            } catch (\Throwable $e) {
            }

            $this->syncTransactionStatus($pembelian->order_id, null, true);
            $pembelian->refresh();

            if ($pembelian->status === PembelianStatus::SUCCESS) {
                return $request->expectsJson()
                    ? response()->json([
                        'success' => false,
                        'error' => 'Pesanan ini sudah lunas sehingga tidak dapat dibatalkan.',
                        'redirect_url' => route('premium.riwayat'),
                    ], 409)
                    : redirect()->route('premium.riwayat')->with('success', 'Pesanan ini sudah terkonfirmasi lunas.');
            }

            if ($pembelian->status === PembelianStatus::PENDING) {
                if (!empty($pembelian->payment_gateway) && !empty($pembelian->gateway_reference)) {
                    try {
                        PaymentGatewayFactory::make($pembelian->payment_gateway)
                            ->cancelTransaction($pembelian->order_id, (int) round((float) $pembelian->harga_saat_beli));
                    } catch (\Throwable $e) {
                        // Best-effort cancel on gateway
                    }
                }

                $this->paymentProcessor->markAsFailed($pembelian, 'cancelled', $pembelian->payment_gateway ?? 'customer');
            }

            $redirectUrl = route('premium.riwayat');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pesanan berhasil dibatalkan.',
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return redirect($redirectUrl)->with('success', 'Pesanan berhasil dibatalkan.');
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
        }
    }

    public function checkoutFee(Request $request, string $order_id)
    {
        abort_unless(config('features.checkout_breakdown'), 404);
        $order = Pembelian::where('order_id', $order_id)->firstOrFail();
        $this->authorize('view', $order);
        $validated = $request->validate(['channel' => ['required', 'string', 'regex:/^[A-Za-z0-9_]{1,30}$/']]);
        $channelCode = strtoupper($validated['channel']);
        $amount = (int) round((float) $order->harga_saat_beli);

        // Cek kelayakan batas nominal channel terlebih dahulu agar user mendapat alasan spesifik (422)
        try {
            $matched = $this->channelCatalog->validateSelection('tripay', $channelCode, $amount);
        } catch (PaymentValidationException $e) {
            return response()->json($e->toResponseArray(), $e->httpStatus);
        }

        $gateway = new TriPayGateway();
        $fee = null;
        try {
            $fee = $gateway->calculateCustomerFee($channelCode, $amount);
        } catch (\Throwable $e) {
            $fee = null;
        }

        if ($fee === null && isset($matched['estimated_fee']) && is_numeric($matched['estimated_fee'])) {
            $fee = (int) $matched['estimated_fee'];
        }

        if ($fee === null) {
            return response()->json([
                'message' => 'Estimasi biaya admin gateway belum tersedia sementara.',
            ], 503);
        }

        return response()->json([
            'fee' => $fee,
            'total' => $amount + $fee,
        ]);
    }

    public function download_bukti_pembayaran(string $order_id)
    {
        $user = Auth::user();
        if (!$user && session()->has('id')) {
            $user = User::find(session('id'));
        }

        if (!$user) {
            abort(401, 'Unauthenticated.');
        }

        $pembelian = Pembelian::where('order_id', $order_id)->first();
        if ($pembelian) {
            $this->authorize('view', $pembelian);
        } else {
            $beliProduk = BeliProdukModel::where('order_id', $order_id)->first();
            if (!$beliProduk || ($beliProduk->user_id != $user->id && $user->role_id != 1)) {
                abort(403, 'Unauthorized access.');
            }
        }

        $pembayaran = PembayaranModel::where('order_id', $order_id)->first();
        if (!$pembayaran) {
            abort(404, 'Data pembayaran tidak ditemukan.');
        }

        $produk = ProdukModel::withWhereHas('produk_beli', function ($query) use ($order_id) {
            $query->where('order_id', $order_id);
        })->get();

        $invoice = 'invoice-' . $pembayaran->order_id . '.pdf';
        $pdf = Pdf::loadView('pembayaran.download_bukti_pembayaran', compact('user', 'produk', 'pembayaran'));
        return $pdf->download($invoice);
    }

    public function status(Request $request, string $order_id)
    {
        $this->syncTransactionStatus($order_id, null, $request->boolean('refresh'));

        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk', 'pembayaran'])
            ->where('order_id', $order_id)
            ->first();

        if ($pembelian) {
            $this->authorize('view', $pembelian);
            return view('customer.status_pembayaran', [
                'type' => 'premium',
                'order' => $pembelian,
                'orderId' => $order_id,
                'status' => strtolower($pembelian->status->value ?? $pembelian->status),
            ]);
        }

        $beli_produk = BeliProdukModel::with('produk')->where('order_id', $order_id)->first();
        if ($beli_produk) {
            if ($beli_produk->user_id != Auth::id()) {
                abort(403, 'Unauthorized access.');
            }
            return view('customer.status_pembayaran', [
                'type' => 'legacy',
                'order' => $beli_produk,
                'orderId' => $order_id,
                'status' => strtolower($beli_produk->status),
            ]);
        }

        abort(404, 'Transaksi tidak ditemukan.');
    }

    public function statusApi(string $order_id)
    {
        $pembelian = Pembelian::with('varianLayanan.tipeLayanan.produk')
            ->where('order_id', $order_id)
            ->first();

        if (!$pembelian) {
            $rotated = Pembelian::findByOrderIdOrAttempt($order_id);
            if ($rotated) {
                try {
                    $this->authorize('view', $rotated);
                } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
                    return response()->json(['error' => 'Unauthorized'], 403);
                }
                return response()->json([
                    'status' => 'rotated',
                    'new_order_id' => $rotated->order_id,
                    'redirect_url' => route('metode_pembayaran', $rotated->order_id),
                    'server_now_ts' => now()->timestamp,
                ]);
            }
        }

        if ($pembelian) {
            try {
                $this->authorize('view', $pembelian);
            } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            $statusVal = strtolower($pembelian->status->value ?? $pembelian->status);
            if ($statusVal === 'pending') {
                $force = $pembelian->reserved_until && $pembelian->reserved_until->isPast();
                $this->syncTransactionStatus($order_id, null, $force);
                $pembelian->refresh();
                $statusVal = strtolower($pembelian->status->value ?? $pembelian->status);
            }

            $isDigital = $pembelian->isDigitalProduct();
            $awaitingStock = $pembelian->isAwaitingStockFulfillment();
            $activeTicketId = null;
            if ($awaitingStock && \Illuminate\Support\Facades\Schema::hasTable('tbl_laporan')) {
                $activeTicketId = \App\Models\Laporan::where('id_pembelian', $pembelian->id_pembelian)
                    ->latest('id')
                    ->value('id');
            }

            return response()->json([
                'status' => $statusVal,
                'order_id' => $pembelian->order_id,
                'updated_at' => $pembelian->updated_at ? $pembelian->updated_at->toIso8601String() : null,
                'server_now_ts' => now()->timestamp,
                'expires_at_ts' => $pembelian->reserved_until ? $pembelian->reserved_until->timestamp : null,
                'payment_gateway' => $pembelian->payment_gateway,
                'has_active_transaction' => !empty($pembelian->payment_gateway) && !empty($pembelian->gateway_reference),
                'is_digital' => $isDigital,
                'awaiting_stock' => $awaitingStock,
                'kredensial_url' => ($statusVal === 'success' && !$isDigital && !$awaitingStock)
                    ? route('premium.kredensial', $pembelian->order_id)
                    : null,
                'download_url' => ($statusVal === 'success' && $isDigital)
                    ? route('premium.digital.download', $pembelian->order_id)
                    : null,
                'invoice_url' => $statusVal === 'success'
                    ? route('premium.invoice.download', $pembelian->order_id)
                    : null,
                'riwayat_url' => route('premium.riwayat'),
                'laporan_url' => $activeTicketId ? route('laporan.show', $activeTicketId) : route('customer.laporan'),
            ]);
        }

        $beli_produk = BeliProdukModel::select('id', 'order_id', 'user_id', 'status', 'tanggal_transaksi')
            ->where('order_id', $order_id)
            ->first();

        if ($beli_produk) {
            if ($beli_produk->user_id != Auth::id()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if (strtolower($beli_produk->status) !== 'success') {
                $this->syncTransactionStatus($order_id, $beli_produk);
                $beli_produk->refresh();
            }

            return response()->json([
                'status' => strtolower($beli_produk->status),
                'updated_at' => $beli_produk->tanggal_transaksi ? date('c', strtotime($beli_produk->tanggal_transaksi)) : null,
            ]);
        }

        return response()->json(['error' => 'Transaksi tidak ditemukan.'], 404);
    }

    public function checkout_status(Request $request, string $invoice_number)
    {
        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk', 'pembayaran'])
            ->where('order_id', $invoice_number)
            ->first();

        if (!$pembelian) {
            abort(404, 'Transaksi tidak ditemukan.');
        }

        $this->authorize('view', $pembelian);

        // Sinkronkan status gateway saat kembali dari halaman redirect (dilindungi cooldown 20 detik, bypass jika ?refresh=1)
        if ($pembelian->status === PembelianStatus::PENDING && (!empty($pembelian->gateway_reference) || !empty($pembelian->payment_gateway))) {
            $this->syncTransactionStatus($invoice_number, null, $request->boolean('refresh'));
            $pembelian->refresh();
        }

        return view('customer.status_pembayaran', [
            'type' => 'premium',
            'order' => $pembelian,
            'orderId' => $invoice_number,
            'status' => strtolower($pembelian->status->value ?? $pembelian->status),
            'is_db_only' => false,
        ]);
    }

    public function checkoutStatusApi(string $invoice_number)
    {
        $pembelian = Pembelian::where('order_id', $invoice_number)->first();

        if (!$pembelian) {
            return response()->json(['error' => 'Transaksi tidak ditemukan.'], 404);
        }

        try {
            $this->authorize('view', $pembelian);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($pembelian->status === PembelianStatus::PENDING && (!empty($pembelian->gateway_reference) || !empty($pembelian->payment_gateway))) {
            $force = $pembelian->reserved_until && $pembelian->reserved_until->isPast();
            $this->syncTransactionStatus($invoice_number, null, $force);
            $pembelian->refresh();
        }

        return response()->json([
            'status' => strtolower($pembelian->status->value ?? $pembelian->status),
            'updated_at' => $pembelian->updated_at ? $pembelian->updated_at->toIso8601String() : null,
        ]);
    }
}
