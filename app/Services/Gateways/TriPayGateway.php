<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PembelianStatus;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentValidationException;
use App\Models\Pembelian;
use App\Models\StokAkun;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TriPayGateway implements PaymentGatewayInterface
{
    protected string $mode;
    protected bool $isProduction;
    protected string $apiKey;
    protected string $privateKey;
    protected string $merchantCode;
    protected string $baseUrl;
    protected int $channelCacheTtl;

    public function __construct()
    {
        $this->mode = (string) config('tripay.mode', 'sandbox');
        $this->isProduction = (bool) config('tripay.is_production', false);
        $this->apiKey = (string) config('tripay.api_key', '');
        $this->privateKey = (string) config('tripay.private_key', '');
        $this->merchantCode = (string) config('tripay.merchant_code', '');
        $this->baseUrl = rtrim((string) config('tripay.base_url', 'https://tripay.co.id/api-sandbox/'), '/') . '/';
        $this->channelCacheTtl = (int) config('tripay.channel_cache_ttl', 3600 * 6);
    }

    /**
     * Generate HMAC-SHA256 signature for TriPay requests.
     */
    public function generateSignature(string $merchantRef, int $amount): string
    {
        return hash_hmac('sha256', $this->merchantCode . $merchantRef . $amount, $this->privateKey);
    }

    public function calculateCustomerFee(string $channel, int $amount): ?int
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $response = Http::withToken($this->apiKey)->timeout(6)->connectTimeout(3)
            ->get($this->baseUrl . 'merchant/fee-calculator', ['code' => $channel, 'amount' => $amount]);
        if (!$response->successful() || !$response->json('success')) {
            return null;
        }
        $items = $response->json('data');
        if (!is_array($items)) {
            return null;
        }
        foreach ($items as $item) {
            if (($item['code'] ?? null) === $channel && isset($item['total_fee']['customer']) && is_numeric($item['total_fee']['customer']) && $item['total_fee']['customer'] >= 0) {
                return (int) $item['total_fee']['customer'];
            }
        }
        return null;
    }

    /**
     * Fetch active payment channels from TriPay with caching.
     */
    public function getPaymentChannels(bool $fresh = false): array
    {
        $cacheKey = 'tripay_payment_channels_' . $this->mode;

        if (!$fresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey, []);
        }

        if (empty($this->apiKey)) {
            return Cache::get($cacheKey, []);
        }

        try {
            $url = "{$this->baseUrl}merchant/payment-channel";
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->timeout(8)->connectTimeout(4)->get($url);

            if ($response->successful() && ($response->json('success') !== false)) {
                $json = $response->json();
                $channels = $json['data'] ?? [];

                if (is_array($channels) && !empty($channels)) {
                    Cache::put($cacheKey, $channels, $this->channelCacheTtl);
                    return $channels;
                }
            }

            Log::warning('TriPay getPaymentChannels non-successful response', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return Cache::get($cacheKey, []);
        } catch (\Throwable $e) {
            Log::error('TriPay getPaymentChannels exception', [
                'error' => $e->getMessage(),
            ]);
            return Cache::get($cacheKey, []);
        }
    }

    /**
     * Create Closed Payment Transaction on TriPay.
     */
    public function createTransaction(Pembelian $pembelian, string $method = 'QRIS'): array
    {
        if (empty($this->apiKey) || empty($this->privateKey) || empty($this->merchantCode)) {
            throw new PaymentGatewayException(
                'GATEWAY_MISCONFIGURED',
                'Layanan TriPay Belum Siap',
                'Konfigurasi TriPay di server belum lengkap sehingga transaksi tidak dapat diproses saat ini.',
                'Silakan pilih metode pembayaran alternatif yang tersedia.',
                'Kredensial TriPay belum dikonfigurasi lengkap.',
                [],
                503
            );
        }

        $method = strtoupper(trim($method)) ?: 'QRIS';
        $amount = (int) round((float) $pembelian->harga_saat_beli);
        $merchantRef = $pembelian->order_id;
        $signature = $this->generateSignature($merchantRef, $amount);

        $customer = $pembelian->customer;
        $user = $customer?->user;
        $customerName = trim((string) ($user?->name ?? '')) ?: 'Customer';
        $customerEmail = trim((string) ($user?->email ?? '')) ?: 'customer@lapaktifikasi.com';
        $customerPhone = preg_replace('/[^0-9+]/', '', (string) ($customer?->nomor_telepon ?? '')) ?: '08123456789';

        $varian = $pembelian->varianLayanan;
        $tipe = $varian?->tipeLayanan;
        $produk = $tipe?->produk;
        $rawItemName = trim(
            ($produk?->nama_produk ?? 'Akun Premium')
            . ($tipe?->nama_tipe ? ' - ' . $tipe->nama_tipe : '')
            . ($varian?->nama_varian ? ' (' . $varian->nama_varian . ')' : '')
        );
        $itemName = Str::limit($rawItemName !== '' ? $rawItemName : 'Produk Lapaktifikasi', 100, '...');
        $sku = (string) ($varian?->id_varian ?? $pembelian->id_varian ?? 'ITEM');

        $orderItems = [
            [
                'sku' => $sku,
                'name' => $itemName,
                'price' => $amount,
                'quantity' => 1,
                'subtotal' => $amount,
            ],
        ];

        $expiredTime = $pembelian->reserved_until
            ? $pembelian->reserved_until->timestamp
            : (time() + (15 * 60));

        if ($expiredTime <= time() + 30) {
            throw new PaymentValidationException(
                'ORDER_EXPIRED',
                'Batas Waktu Pesanan Berakhir',
                'Waktu reservasi untuk pesanan ini sudah habis atau tersisa kurang dari 30 detik.',
                'Silakan buat pesanan baru dari halaman produk.'
            );
        }

        $payload = [
            'method' => $method,
            'merchant_ref' => $merchantRef,
            'amount' => $amount,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone,
            'order_items' => $orderItems,
            'return_url' => route('checkout.status', ['invoice_number' => $merchantRef]),
            'expired_time' => $expiredTime,
            'signature' => $signature,
        ];

        try {
            $url = "{$this->baseUrl}transaction/create";
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
            ])->timeout(10)->connectTimeout(5)->post($url, $payload);

            $json = $response->json();
            $isApiSuccess = $response->successful() && is_array($json) && (($json['success'] ?? false) === true);

            if ($isApiSuccess) {
                $data = $json['data'] ?? [];
                $reference = $data['reference'] ?? null;

                if (empty($reference)) {
                    throw new PaymentGatewayException(
                        'GATEWAY_INVALID_RESPONSE',
                        'Respons Gateway Tidak Lengkap',
                        'Layanan TriPay tidak mengembalikan kode referensi transaksi.',
                        'Silakan coba lagi atau pilih metode pembayaran alternatif.',
                        'TriPay response missing data.reference',
                        [],
                        502
                    );
                }

                $expiredTimestamp = $data['expired_time'] ?? null;
                $updateData = [
                    'payment_gateway' => 'tripay',
                    'gateway_reference' => $reference,
                ];

                $parsedExpired = null;
                if ($expiredTimestamp) {
                    try {
                        $parsedExpired = Carbon::createFromTimestamp((int) $expiredTimestamp)
                            ->setTimezone(config('app.timezone'));
                        $updateData['reserved_until'] = $parsedExpired;
                    } catch (\Throwable $e) {
                        Log::warning('Failed to parse TriPay expired_time', ['error' => $e->getMessage()]);
                    }
                }

                if ($pembelian->exists) {
                    $pembelian->update($updateData);

                    // Sinkronkan masa reservasi stok akun agar scheduler tidak melepas stok sebelum invoice gateway berakhir
                    if ($parsedExpired && $pembelian->id_stok) {
                        StokAkun::where('id_stok', $pembelian->id_stok)
                            ->where('id_pembelian', $pembelian->id_pembelian)
                            ->update(['reserved_expired_at' => $parsedExpired]);
                    }
                }

                return [
                    'type' => 'tripay',
                    'reference' => $reference,
                    'merchant_ref' => $data['merchant_ref'] ?? $merchantRef,
                    'payment_method' => $data['payment_method'] ?? $method,
                    'payment_name' => $data['payment_name'] ?? null,
                    'pay_code' => $data['pay_code'] ?? null,
                    'pay_url' => $data['pay_url'] ?? null,
                    'checkout_url' => $data['checkout_url'] ?? null,
                    'qr_string' => $data['qr_string'] ?? null,
                    'qr_url' => $data['qr_url'] ?? null,
                    'total_amount' => $data['amount'] ?? $amount,
                    'fee_customer' => $data['fee_customer'] ?? 0,
                    'total_fee' => $data['total_fee'] ?? 0,
                    'expired_at' => isset($data['expired_time']) ? date('Y-m-d H:i:s', (int) $data['expired_time']) : null,
                    'instructions' => $data['instructions'] ?? [],
                    'raw_response' => $data,
                ];
            }

            Log::error('TriPay createTransaction failed', [
                'order_id' => $merchantRef,
                'method' => $method,
                'amount' => $amount,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            $rawErrorMsg = (string) ($response->json('message') ?? ('HTTP Status: ' . $response->status()));
            $this->throwClassifiedTripayError($rawErrorMsg, $method, $amount, $response->status());
        } catch (PaymentValidationException|PaymentGatewayException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            Log::error('TriPay createTransaction timeout/connection error', [
                'order_id' => $merchantRef,
                'error' => $e->getMessage(),
            ]);

            throw new PaymentGatewayException(
                'GATEWAY_TIMEOUT',
                'Koneksi ke Layanan Pembayaran Terputus',
                'Server TriPay sedang lambat atau tidak merespons dalam batas waktu.',
                'Coba tekan tombol bayar lagi atau pilih metode pembayaran alternatif.',
                $e->getMessage(),
                [],
                504,
                $e
            );
        } catch (\Throwable $e) {
            Log::error('TriPay createTransaction Exception', [
                'order_id' => $merchantRef,
                'error' => $e->getMessage(),
            ]);

            throw new PaymentGatewayException(
                'GATEWAY_UNAVAILABLE',
                'Gangguan Layanan TriPay',
                'Terjadi kendala pada layanan pembayaran TriPay saat memproses transaksi Anda.',
                'Silakan coba lagi atau gunakan metode pembayaran alternatif.',
                $e->getMessage(),
                [],
                502,
                $e
            );
        }
    }

    /**
     * Petakan pesan error dari TriPay ke PaymentValidationException (aturan bayar) atau PaymentGatewayException (gangguan sistem).
     */
    private function throwClassifiedTripayError(string $rawErrorMsg, string $method, int $amount, int $httpStatus): never
    {
        $lower = strtolower($rawErrorMsg);
        $orderRp = 'Rp ' . number_format($amount, 0, ',', '.');

        if (str_contains($lower, 'minimum') || str_contains($lower, 'minimal') || str_contains($lower, 'at least')) {
            throw new PaymentValidationException(
                'AMOUNT_BELOW_MINIMUM',
                'Nominal di Bawah Batas Minimal Metode',
                "Metode {$method} menolak nominal {$orderRp} karena berada di bawah batas minimal transaksi channel ini.",
                'Silakan pilih QRIS atau metode pembayaran lain yang mendukung nominal kecil.',
                ['channel' => $method, 'order_amount' => $amount, 'gateway_detail' => $rawErrorMsg]
            );
        }

        if (str_contains($lower, 'maximum') || str_contains($lower, 'maksimal') || str_contains($lower, 'exceed')) {
            throw new PaymentValidationException(
                'AMOUNT_ABOVE_MAXIMUM',
                'Nominal Melebihi Batas Maksimal Metode',
                "Metode {$method} tidak dapat memproses nominal {$orderRp} karena melampaui batas maksimal channel ini.",
                'Silakan gunakan Transfer Bank / Virtual Account yang memiliki limit lebih besar.',
                ['channel' => $method, 'order_amount' => $amount, 'gateway_detail' => $rawErrorMsg]
            );
        }

        if (str_contains($lower, 'channel') && (str_contains($lower, 'unavailable') || str_contains($lower, 'inactive') || str_contains($lower, 'not available') || str_contains($lower, 'disabled'))) {
            throw new PaymentGatewayException(
                'CHANNEL_UNAVAILABLE',
                'Channel Pembayaran Sedang Gangguan',
                "Channel pembayaran {$method} sedang tidak tersedia atau dalam pemeliharaan dari pihak penyedia.",
                'Silakan pilih channel atau metode pembayaran lain yang aktif.',
                $rawErrorMsg,
                ['channel' => $method],
                503
            );
        }

        if ($httpStatus === 401 || $httpStatus === 403 || str_contains($lower, 'signature') || str_contains($lower, 'invalid api key') || str_contains($lower, 'unauthorized')) {
            throw new PaymentGatewayException(
                'GATEWAY_MISCONFIGURED',
                'Gangguan Konfigurasi Layanan Pembayaran',
                'Koneksi sistem ke server TriPay sedang mengalami kendala autentikasi.',
                'Silakan pilih metode pembayaran alternatif atau hubungi admin.',
                $rawErrorMsg,
                [],
                503
            );
        }

        throw new PaymentGatewayException(
            'GATEWAY_REJECTED',
            'Layanan Pembayaran Tidak Dapat Memproses Transaksi',
            'Sistem pembayaran TriPay menolak pembuatan tagihan saat ini. Ini merupakan kendala dari layanan pembayaran, bukan kesalahan saldo Anda.',
            'Silakan coba lagi atau pilih metode pembayaran alternatif.',
            $rawErrorMsg,
            ['channel' => $method],
            $httpStatus >= 500 ? 503 : 502
        );
    }

    /**
     * Verify transaction status with TriPay.
     */
    public function verifyStatus(string $orderId, int $amount = 0): array
    {
        try {
            $pembelian = null;
            try {
                $pembelian = Pembelian::where('order_id', $orderId)->first();
            } catch (\Throwable $e) {
                // Ignore DB error during unit testing
            }
            $reference = $pembelian?->gateway_reference ?? (str_starts_with($orderId, 'DEV-T') || str_starts_with($orderId, 'T') ? $orderId : null);
            $transactionData = null;

            // 1. If we have gateway_reference (TriPay reference code), query transaction/detail
            if (!empty($reference)) {
                $url = "{$this->baseUrl}transaction/detail";
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])->timeout(8)->connectTimeout(4)->get($url, [
                    'reference' => $reference,
                ]);

                if ($response->successful() && ($response->json('success') !== false)) {
                    $json = $response->json();
                    $transactionData = $json['data'] ?? null;
                }
            }

            // 2. If reference was not available or detail call failed, lookup by merchant_ref
            if (empty($transactionData)) {
                $listUrl = "{$this->baseUrl}merchant/transactions";
                $listResponse = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])->timeout(8)->connectTimeout(4)->get($listUrl, [
                    'merchant_ref' => $orderId,
                    'per_page' => 1,
                ]);

                if ($listResponse->successful() && ($listResponse->json('success') !== false)) {
                    $listJson = $listResponse->json();
                    $items = $listJson['data'] ?? [];
                    if (!empty($items)) {
                        $transactionData = $items[0];
                    }
                }
            }

            if (!$transactionData) {
                Log::warning('TriPay verifyStatus: transaction not found on TriPay server', [
                    'order_id' => $orderId,
                    'reference' => $reference,
                ]);

                return [
                    'status' => PembelianStatus::PENDING,
                    'raw_status' => 'UNPAID',
                    'payment_type' => 'tripay',
                    'transaction_id' => $reference,
                    'gross_amount' => $amount,
                    'fraud_status' => null,
                    'raw_response' => null,
                ];
            }

            $rawStatus = strtoupper((string) ($transactionData['status'] ?? 'UNPAID'));
            $mappedStatus = PembelianStatus::PENDING;

            if ($rawStatus === 'PAID') {
                $mappedStatus = PembelianStatus::SUCCESS;
            } elseif ($rawStatus === 'EXPIRED') {
                $mappedStatus = PembelianStatus::EXPIRED;
            } elseif (in_array($rawStatus, ['FAILED', 'REFUND'], true)) {
                $mappedStatus = PembelianStatus::FAILED;
            }

            return [
                'status' => $mappedStatus,
                'raw_status' => $rawStatus,
                'payment_type' => $transactionData['payment_method'] ?? 'tripay',
                'transaction_id' => $transactionData['reference'] ?? $reference,
                'gross_amount' => (int) ($transactionData['amount'] ?? $transactionData['total_amount'] ?? $amount),
                'fraud_status' => null,
                'raw_response' => $transactionData,
            ];
        } catch (\Throwable $e) {
            Log::error('TriPay verifyStatus Exception', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Cancel a transaction.
     * Note: TriPay closed transactions auto-expire on server when expired_time is reached.
     */
    public function cancelTransaction(string $orderId, int $amount = 0): bool
    {
        return true;
    }
}
