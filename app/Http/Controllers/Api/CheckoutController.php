<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\Pembelian;
use App\Models\CustomerModel;
use App\Models\StokAkun;
use App\Models\VarianLayanan;
use App\Models\Voucher;
use App\Models\VoucherKlaim;
use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Str;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentValidationException;
use App\Services\PaymentChannelCatalogService;
use App\Services\PaymentProcessingService;
use App\Services\Gateways\PakasirGateway;
use App\Services\Gateways\PaymentGatewayFactory;

class CheckoutController extends ApiController
{
    protected PaymentProcessingService $paymentProcessor;
    protected PaymentChannelCatalogService $catalogService;

    public function __construct(
        PaymentProcessingService $paymentProcessor,
        ?PaymentChannelCatalogService $catalogService = null
    ) {
        $this->paymentProcessor = $paymentProcessor;
        $this->catalogService = $catalogService ?? app(PaymentChannelCatalogService::class);
    }

    /**
     * Proses Checkout (Pilih Varian & Voucher)
     */
    public function checkout(Request $request)
    {
        $request->validate([
            'id_varian' => 'required|exists:tbl_varian_layanan,id_varian',
            'kode_voucher' => 'nullable|string'
        ]);

        $id_varian = $request->id_varian;
        $kode_voucher = strtoupper(trim((string) $request->kode_voucher));
        $idCustomerUser = $request->user()->id;

        $customer = CustomerModel::where('user_id', $idCustomerUser)->first();
        if (!$customer) {
            return $this->sendError('Customer profile not found.', [], 404);
        }

        if (empty($customer->nomor_telepon) || empty($customer->user?->name)) {
            return $this->sendError('Silakan lengkapi nama dan nomor telepon WhatsApp Anda di profil terlebih dahulu sebelum melakukan pembelian.', [], 400);
        }

        $id_customer = $customer->id;

        // Tutup celah bypass bot: item War (baik sebelum mulai maupun sedang aktif) WAJIB melalui halaman web resmi + Turnstile
        $warService = app(\App\Services\WarDropService::class);
        $lockedPreStart = $warService->getPreStartLockedItemForVarian((int) $id_varian);
        if ($lockedPreStart) {
            $startText = $lockedPreStart->event?->mulai_pada?->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
            return $this->sendError("Produk ini termasuk sesi War Event dan baru dibuka pada {$startText} melalui halaman web resmi.", [], 403);
        }

        $activeWarItem = $warService->getActiveWarItemForVarian((int) $id_varian);
        if ($activeWarItem) {
            return $this->sendError('Item War Event hanya dapat diklaim melalui halaman web resmi dengan verifikasi keamanan.', [], 403);
        }

        // Anti-hoarding & double-order guard (konsisten dengan web checkout)
        $activePendingCount = Pembelian::where('id_customer', $id_customer)
            ->where('status', PembelianStatus::PENDING)
            ->where(fn ($q) => $q->whereNull('reserved_until')->orWhere('reserved_until', '>', now()))
            ->count();
        if ($activePendingCount >= 3) {
            return $this->sendError('Anda masih memiliki 3 pesanan menunggu pembayaran. Selesaikan atau batalkan terlebih dahulu.', [], 422);
        }

        $lock = null;

        try {
            // Non-blocking per-customer lock (hapus block(5) per-varian agar tidak menghabiskan PHP-FPM worker saat war)
            try {
                $lock = Cache::lock("checkout_api_customer_{$id_customer}", 10);
                if (!$lock->get()) {
                    return $this->sendError('Permintaan checkout Anda sebelumnya sedang diproses. Mohon tunggu sebentar.', [], 429);
                }
            } catch (\Throwable $e) {
                // fallback if lock is not supported by driver
            }

            $pembelian = DB::transaction(function () use ($id_varian, $id_customer, $kode_voucher) {
                $varian = VarianLayanan::with('tipeLayanan.produk.toko')->findOrFail($id_varian);
                $tipe = $varian->tipeLayanan;
                $produk = $tipe?->produk;
                $toko = $produk?->toko;

                $isActiveStatus = static fn ($s) => in_array(strtolower((string) $s), ['aktif', 'active'], true);
                if (
                    !$isActiveStatus($varian->status) ||
                    !$tipe || !$isActiveStatus($tipe->status) ||
                    !$produk || !$isActiveStatus($produk->status) ||
                    ($toko && (!$isActiveStatus($toko->status) || $toko->is_banned))
                ) {
                    throw new \RuntimeException('Produk, varian, atau toko sedang tidak aktif dan tidak dapat dibeli saat ini.');
                }

                $isDigital = ($produk->tipe_produk === 'digital');

                $stok = null;
                if (!$isDigital) {
                    $stok = StokAkun::where('id_varian', $id_varian)
                        ->where('status', StokStatus::TERSEDIA)
                        ->orderBy('created_at', 'asc')
                        ->lockForUpdate()
                        ->first();

                    if (!$stok) {
                        throw new \RuntimeException('Stok Akun Habis');
                    }
                }

                $harga_varian = (float) $varian->harga;
                $harga_saat_beli = $harga_varian;
                $nominal_diskon = 0;
                $voucher_dipakai = null;
                $id_event_item = null;
                $harga_normal_sebelum_promo = null;
                $potongan_event = 0.0;
                $activeEvent = null;

                $eventService = app(\App\Services\EventPromoService::class);
                $activeEventItem = $eventService->resolveActiveEventItemForVarian((int) $id_varian);
                if ($activeEventItem) {
                    $reservedEventItem = $eventService->reserveQuota($activeEventItem->id_event_item, (int) $id_customer);
                    $harga_normal_sebelum_promo = $harga_varian;
                    $harga_varian = (float) $reservedEventItem->harga_promo;
                    $harga_saat_beli = $harga_varian;
                    $potongan_event = max(0.0, $harga_normal_sebelum_promo - $harga_varian);
                    $id_event_item = $reservedEventItem->id_event_item;
                    $activeEvent = $reservedEventItem->event;
                }

                if (!empty($kode_voucher)) {
                    if ($activeEvent && !$activeEvent->allow_voucher_stacking) {
                        throw new \RuntimeException("Produk ini sudah menggunakan harga promo Event '{$activeEvent->nama_event}' dan tidak dapat digabung dengan kode voucher tambahan.");
                    }

                    $voucher = Voucher::where('kode', $kode_voucher)->lockForUpdate()->first();

                    if (!$voucher || !$voucher->is_active) {
                        throw new \RuntimeException("Kode voucher '{$kode_voucher}' tidak valid atau tidak aktif.");
                    }

                    $now = now();
                    if ($voucher->berlaku_dari && $now->lt($voucher->berlaku_dari)) {
                        throw new \RuntimeException('Voucher belum berlaku.');
                    }
                    if ($voucher->berlaku_sampai && $now->gt(\Illuminate\Support\Carbon::parse($voucher->berlaku_sampai)->endOfDay())) {
                        throw new \RuntimeException('Voucher sudah kedaluwarsa.');
                    }
                    if ($voucher->kuota_total !== null && $voucher->kuota_terpakai >= $voucher->kuota_total) {
                        throw new \RuntimeException('Kuota voucher telah habis.');
                    }

                    $idTokoProduk = $produk->id_toko;
                    if ($voucher->scope === 'toko_spesifik' && $voucher->id_toko != $idTokoProduk) {
                        throw new \RuntimeException('Voucher tidak berlaku untuk toko produk ini.');
                    }

                    if ($harga_varian < (float) $voucher->minimal_transaksi) {
                        throw new \RuntimeException('Minimal transaksi tidak terpenuhi.');
                    }

                    $existingKlaim = VoucherKlaim::where('id_voucher', $voucher->id_voucher)
                        ->where('id_customer', $id_customer)
                        ->lockForUpdate()
                        ->first();

                    if ($existingKlaim && $existingKlaim->id_pembelian !== null) {
                        throw new \RuntimeException('Anda sudah pernah menggunakan voucher ini pada transaksi sebelumnya.');
                    }

                    if (!$existingKlaim) {
                        VoucherKlaim::create([
                            'id_voucher' => $voucher->id_voucher,
                            'id_customer' => $id_customer,
                            'id_pembelian' => null,
                            'created_at' => now(),
                        ]);
                    }

                    if (in_array(strtolower((string) $voucher->tipe_diskon), ['persen', 'persentase'], true)) {
                        $potongan = ($harga_varian * (float) $voucher->nilai_diskon) / 100.0;
                        if ($voucher->maksimal_potongan !== null) {
                            $potongan = min($potongan, (float) $voucher->maksimal_potongan);
                        }
                    } else {
                        $potongan = (float) $voucher->nilai_diskon;
                    }

                    $nominal_diskon = min($harga_varian, max(0.0, $potongan));
                    $harga_saat_beli = max(0.0, round($harga_varian - $nominal_diskon));
                    $voucher_dipakai = $voucher->id_voucher;
                }

                // Tolak transaksi sub-minimum (Rp 1 .. Rp 999) yang tidak didukung gateway manapun
                $minSupportedAmount = $this->catalogService->getMinimumSupportedAmount();
                if ($harga_saat_beli > 0 && $minSupportedAmount > 0 && $harga_saat_beli < $minSupportedAmount) {
                    $formattedMin = 'Rp ' . number_format($minSupportedAmount, 0, ',', '.');
                    throw new \RuntimeException("Total tagihan Rp " . number_format($harga_saat_beli, 0, ',', '.') . " terlalu kecil untuk diproses gateway pembayaran (minimal {$formattedMin}). Gunakan voucher potongan 100% atau pilih varian lain.");
                }

                $reserved_expired_at = now()->addMinutes(15);

                if ($stok) {
                    $stok->update([
                        'status' => StokStatus::RESERVED,
                        'reserved_at' => now(),
                        'reserved_expired_at' => $reserved_expired_at,
                    ]);
                }

                $pembelianData = [
                    'order_id' => (string) Str::ulid(),
                    'id_customer' => $id_customer,
                    'id_varian' => $id_varian,
                    'id_stok' => $stok?->id_stok,
                    'harga_saat_beli' => $harga_saat_beli,
                    'id_voucher_dipakai' => $voucher_dipakai,
                    'nominal_diskon' => $nominal_diskon,
                    'status' => PembelianStatus::PENDING,
                    'reserved_until' => $reserved_expired_at,
                ];

                if ($id_event_item !== null) {
                    $pembelianData['id_event_item'] = $id_event_item;
                    $pembelianData['harga_normal_sebelum_promo'] = $harga_normal_sebelum_promo;
                    $pembelianData['potongan_event'] = $potongan_event;
                }

                $pembelian = Pembelian::create($pembelianData);

                if ($stok) {
                    $stok->update(['id_pembelian' => $pembelian->id_pembelian]);
                }

                return $pembelian;
            });

            // Auto-complete pesanan gratis Rp 0 (voucher 100%) tanpa melewati gateway
            if ((int) round((float) $pembelian->harga_saat_beli) <= 0) {
                $this->paymentProcessor->markAsSuccess($pembelian, [
                    'payment_type' => 'voucher_100',
                    'payment_gateway' => 'voucher',
                    'gross_amount' => 0,
                    'transaction_id' => 'VOUCHER-' . $pembelian->order_id,
                ]);
                $pembelian->refresh();

                return $this->sendResponse([
                    'pembelian' => $pembelian,
                    'order_id' => $pembelian->order_id,
                    'status' => $pembelian->status->value ?? 'success',
                    'payment_required' => false,
                    'auto_completed' => true,
                ], 'Pesanan gratis berhasil diselesaikan secara otomatis dengan voucher.', 201);
            }

            return $this->sendResponse($pembelian, 'Checkout berhasil, silakan lanjutkan pembayaran', 201);

        } catch (LockTimeoutException $e) {
            return $this->sendError('Sistem sedang sibuk memproses pesanan varian ini, silakan coba beberapa detik lagi.', [], 429);
        } catch (\Exception $e) {
            return $this->sendError($e->getMessage(), [], 422);
        } finally {
            if ($lock) {
                optional($lock)->release();
            }
        }
    }

    /**
     * Generate Instruksi Transaksi (Midtrans / TriPay / Pakasir)
     */
    public function generateTransaction(Request $request, $order_id)
    {
        $pembelian = Pembelian::where('order_id', $order_id)->first();
        if (!$pembelian) return $this->sendError('Pesanan tidak ditemukan', [], 404);

        $customer = CustomerModel::where('user_id', $request->user()->id)->first();
        if (!$customer || $pembelian->id_customer != $customer->id) {
            return $this->sendError('Unauthorized', [], 403);
        }

        if ($pembelian->status === PembelianStatus::SUCCESS) {
            return $this->sendError('Pesanan ini sudah berhasil dibayar.', ['code' => 'ORDER_ALREADY_PAID'], 409);
        }

        if ($pembelian->status !== PembelianStatus::PENDING) {
            return $this->sendError('Pesanan ini sudah berakhir atau dibatalkan.', ['code' => 'ORDER_NOT_PENDING'], 409);
        }

        if ($pembelian->reserved_until && $pembelian->reserved_until <= now()) {
            $this->paymentProcessor->markAsFailed($pembelian, 'expire', $pembelian->payment_gateway ?? 'system');
            return $this->sendError('Waktu reservasi pesanan telah habis. Silakan buat pesanan baru.', ['code' => 'ORDER_EXPIRED'], 410);
        }

        $gateway_name = strtolower(trim((string) $request->input('gateway', 'midtrans')));
        $channel = trim((string) $request->input('channel', ''));
        $amount = (int) round((float) $pembelian->harga_saat_beli);

        if ($gateway_name === 'tripay' && $channel === '') {
            $channel = 'QRIS';
        }

        try {
            $this->catalogService->validateSelection($gateway_name, $channel ?: null, $amount);
        } catch (PaymentValidationException $e) {
            return response()->json($e->toResponseArray(), $e->httpStatus);
        }

        if ($gateway_name === 'pakasir' && $pembelian->payment_gateway === 'pakasir' && $pembelian->gateway_reference && $pembelian->reserved_until > now()) {
            try {
                $pakasirGateway = new PakasirGateway();
                $redirectUrl = $pakasirGateway->buildRedirectUrl($pembelian);
                return $this->sendResponse(['redirect_url' => $redirectUrl, 'gateway' => 'pakasir'], 'Transaksi sudah aktif');
            } catch (PaymentGatewayException $e) {
                $alternative = $this->catalogService->findAlternativeOption($gateway_name, $channel ?: null, $amount);
                if ($alternative) {
                    $e->meta['recommended_option'] = $alternative;
                }
                return response()->json($e->toResponseArray(), $e->httpStatus);
            }
        }

        if ($gateway_name === 'tripay' && $pembelian->payment_gateway === 'tripay' && $pembelian->gateway_reference && $pembelian->reserved_until > now()) {
            return $this->sendResponse(['reference' => $pembelian->gateway_reference, 'gateway' => 'tripay'], 'Transaksi TriPay sudah aktif');
        }

        try {
            if ($gateway_name === 'pakasir') {
                $pakasirGateway = new PakasirGateway();
                $redirectUrl = $pakasirGateway->buildRedirectUrl($pembelian);

                $pembelian->payment_gateway = 'pakasir';
                $pembelian->gateway_reference = 'redirect';
                $pembelian->save();

                return $this->sendResponse(['redirect_url' => $redirectUrl, 'gateway' => 'pakasir'], 'Generate Pakasir url success');
            } elseif ($gateway_name === 'tripay') {
                $gateway = PaymentGatewayFactory::make('tripay');
                $transactionData = $gateway->createTransaction($pembelian, $channel);

                $pembelian->payment_gateway = 'tripay';
                $pembelian->save();

                return $this->sendResponse(['data' => $transactionData, 'gateway' => 'tripay'], 'Generate TriPay transaction success');
            } else {
                $gateway = PaymentGatewayFactory::make($gateway_name);
                $transactionData = $gateway->createTransaction($pembelian, 'qris');

                $pembelian->payment_gateway = $gateway_name;
                $pembelian->save();

                return $this->sendResponse(['snapToken' => $transactionData['token'] ?? null, 'gateway' => 'midtrans'], 'Generate Midtrans token success');
            }
        } catch (PaymentValidationException $e) {
            return response()->json($e->toResponseArray(), $e->httpStatus);
        } catch (PaymentGatewayException $e) {
            \Illuminate\Support\Facades\Log::error('Api generateTransaction gateway error', [
                'order_id' => $order_id,
                'gateway' => $gateway_name,
                'code' => $e->errorCode,
                'error' => $e->getMessage(),
            ]);
            $alternative = $this->catalogService->findAlternativeOption($gateway_name, $channel ?: null, $amount);
            if ($alternative) {
                $e->meta['recommended_option'] = $alternative;
            }
            return response()->json($e->toResponseArray(), $e->httpStatus);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Api generateTransaction error', [
                'order_id' => $order_id,
                'gateway' => $gateway_name,
                'error' => $e->getMessage(),
            ]);
            $alternative = $this->catalogService->findAlternativeOption($gateway_name, $channel ?: null, $amount);
            return response()->json([
                'success' => false,
                'error_category' => 'system_gateway',
                'error_code' => 'GATEWAY_UNEXPECTED_ERROR',
                'title' => 'Gangguan Sistem Pembayaran',
                'error' => 'Terjadi gangguan pada sistem gateway pembayaran. Silakan coba beberapa saat lagi atau pilih metode lain.',
                'message' => 'Terjadi gangguan pada sistem gateway pembayaran. Silakan coba beberapa saat lagi atau pilih metode lain.',
                'suggestion' => $alternative
                    ? "Gunakan {$alternative['name']} sebagai alternatif."
                    : 'Silakan coba metode pembayaran alternatif yang tersedia.',
                'recommended_option' => $alternative,
            ], 502);
        }
    }

    /**
     * Check status pembayaran & sync gateway
     */
    public function status(Request $request, $order_id)
    {
        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'pembayaran'])
            ->where('order_id', $order_id)
            ->first();
            
        if (!$pembelian) return $this->sendError('Pesanan tidak ditemukan', [], 404);

        $customer = CustomerModel::where('user_id', $request->user()->id)->first();
        if (!$customer || $pembelian->id_customer != $customer->id) {
            return $this->sendError('Unauthorized', [], 403);
        }

        // Sync logic dengan cooldown 20 detik agar tidak spam gateway API
        if ($pembelian->status == PembelianStatus::PENDING) {
            $isExpired = $pembelian->reserved_until && $pembelian->reserved_until < now();
            $cooldownKey = "api_status_sync_{$order_id}";

            if (!empty($pembelian->gateway_reference) && ($isExpired || Cache::add($cooldownKey, true, 20))) {
                try {
                    $gatewayName = $pembelian->payment_gateway ?? 'midtrans';
                    $gateway = PaymentGatewayFactory::make($gatewayName);
                    $statusData = $gateway->verifyStatus($order_id, (int) $pembelian->harga_saat_beli);

                    if ($statusData['status'] === PembelianStatus::SUCCESS) {
                        $this->paymentProcessor->markAsSuccess($pembelian, [
                            'payment_type' => $statusData['payment_type'] ?? 'unknown',
                            'payment_gateway' => $gatewayName,
                            'gross_amount' => $statusData['gross_amount'] ?? $pembelian->harga_saat_beli,
                            'transaction_id' => $statusData['transaction_id'] ?? null,
                        ]);
                    } elseif (in_array($statusData['status'], [PembelianStatus::FAILED, PembelianStatus::EXPIRED], true)) {
                        $this->paymentProcessor->markAsFailed($pembelian, $statusData['status']->value, $gatewayName);
                    } elseif ($isExpired) {
                        $this->paymentProcessor->markAsFailed($pembelian, 'expire', $gatewayName);
                    }

                    $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'pembayaran'])
                        ->where('order_id', $order_id)
                        ->first();
                } catch (\Exception $e) {
                    if ($isExpired) {
                        $this->paymentProcessor->markAsFailed($pembelian, 'expire', $pembelian->payment_gateway ?? 'unknown');
                        $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'pembayaran'])
                            ->where('order_id', $order_id)
                            ->first();
                    }
                }
            } elseif (empty($pembelian->gateway_reference) && $isExpired) {
                $this->paymentProcessor->markAsFailed($pembelian, 'expire', $pembelian->payment_gateway ?? 'system');
                $pembelian = Pembelian::with(['varianLayanan.tipeLayanan.produk.toko', 'pembayaran'])
                    ->where('order_id', $order_id)
                    ->first();
            }
        }

        return $this->sendResponse([
            'order_id' => $pembelian->order_id,
            'status' => strtolower($pembelian->status->value ?? $pembelian->status),
            'harga' => $pembelian->harga_saat_beli,
            'nominal_diskon' => $pembelian->nominal_diskon,
            'payment_gateway' => $pembelian->payment_gateway,
            'produk' => $pembelian->varianLayanan?->tipeLayanan?->produk?->nama_produk,
            'tipe' => $pembelian->varianLayanan?->tipeLayanan?->nama_tipe,
            'varian' => $pembelian->varianLayanan?->nama_varian,
            'tipe_produk' => $pembelian->varianLayanan?->tipeLayanan?->produk?->tipe_produk,
            'updated_at' => $pembelian->updated_at,
        ], 'Status pembayaran');
    }
}
