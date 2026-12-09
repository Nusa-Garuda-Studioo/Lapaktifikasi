<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PembelianStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Pembelian;
use App\Models\StokAkun;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PakasirGateway implements PaymentGatewayInterface
{
    protected string $projectSlug;
    protected string $apiKey;
    protected string $baseUrl;
    protected bool $sandboxMode;

    public function __construct()
    {
        $this->projectSlug = trim((string) config('pakasir.project_slug', ''));
        $this->apiKey = trim((string) config('pakasir.api_key', ''));
        $this->baseUrl = rtrim((string) config('pakasir.base_url', 'https://app.pakasir.com'), '/');
        $this->sandboxMode = (bool) config('pakasir.sandbox_mode', false);
    }

    public function isConfigured(): bool
    {
        return $this->projectSlug !== '' && $this->apiKey !== '';
    }

    public function buildRedirectUrl(Pembelian $pembelian): string
    {
        if ($this->projectSlug === '') {
            throw new PaymentGatewayException(
                'GATEWAY_MISCONFIGURED',
                'Layanan Pakasir Belum Siap',
                'Konfigurasi proyek Pakasir di server belum lengkap.',
                'Silakan pilih metode pembayaran lain yang tersedia.',
                'Missing PAKASIR_PROJECT_SLUG',
                [],
                503
            );
        }

        $amount = (int) round((float) $pembelian->harga_saat_beli);
        $returnUrl = urlencode(route('checkout.status', ['invoice_number' => $pembelian->order_id]));

        return "{$this->baseUrl}/pay/{$this->projectSlug}/{$amount}?order_id={$pembelian->order_id}&redirect={$returnUrl}";
    }

    public function createTransaction(Pembelian $pembelian, string $method = 'qris'): array
    {
        if (!$this->isConfigured()) {
            throw new PaymentGatewayException(
                'GATEWAY_MISCONFIGURED',
                'Layanan Pakasir Belum Siap',
                'Konfigurasi Pakasir di server belum lengkap sehingga transaksi tidak dapat dibuat.',
                'Silakan pilih metode pembayaran alternatif.',
                'Missing PAKASIR_PROJECT_SLUG or PAKASIR_API_KEY',
                [],
                503
            );
        }

        try {
            $url = "{$this->baseUrl}/api/transactioncreate/{$method}";

            $response = Http::timeout(6)->connectTimeout(3)->post($url, [
                'project' => $this->projectSlug,
                'order_id' => $pembelian->order_id,
                'amount' => (int) round((float) $pembelian->harga_saat_beli),
                'api_key' => $this->apiKey,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $paymentData = $data['payment'] ?? [];

                $paymentNumber = $paymentData['payment_number'] ?? null;
                $expiredAt = $paymentData['expired_at'] ?? null;

                if ($expiredAt && $pembelian->exists) {
                    try {
                        $parsedExpiredAt = \Carbon\Carbon::parse($expiredAt)->setTimezone(config('app.timezone'));
                        $pembelian->update(['reserved_until' => $parsedExpiredAt]);

                        if ($pembelian->id_stok) {
                            StokAkun::where('id_stok', $pembelian->id_stok)
                                ->where('id_pembelian', $pembelian->id_pembelian)
                                ->update(['reserved_expired_at' => $parsedExpiredAt]);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Failed to parse Pakasir expired_at', ['error' => $e->getMessage()]);
                    }
                }

                return [
                    'type' => $method === 'qris' ? 'qr_string' : 'va_number',
                    'payment_number' => $paymentNumber,
                    'expired_at' => $expiredAt,
                    'total_payment' => $paymentData['total_payment'] ?? null,
                    'fee' => $paymentData['fee'] ?? null,
                    'raw_response' => $data,
                ];
            }

            Log::error('Pakasir createTransaction failed', [
                'order_id' => $pembelian->order_id,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            throw new PaymentGatewayException(
                'GATEWAY_UNAVAILABLE',
                'Gangguan Layanan Pakasir',
                'Server Pakasir gagal membuat tagihan pembayaran saat ini.',
                'Silakan pilih metode pembayaran alternatif (QRIS / Virtual Account lainnya).',
                'HTTP Status: ' . $response->status(),
                [],
                502
            );
        } catch (PaymentGatewayException $e) {
            throw $e;
        } catch (ConnectionException $e) {
            Log::error('Pakasir createTransaction timeout', [
                'order_id' => $pembelian->order_id,
                'error' => $e->getMessage(),
            ]);

            throw new PaymentGatewayException(
                'GATEWAY_TIMEOUT',
                'Koneksi ke Pakasir Terputus',
                'Layanan Pakasir tidak merespons dalam batas waktu.',
                'Silakan coba lagi atau gunakan metode pembayaran alternatif.',
                $e->getMessage(),
                [],
                504,
                $e
            );
        } catch (\Throwable $e) {
            Log::error('Pakasir createTransaction Exception', [
                'order_id' => $pembelian->order_id,
                'error' => $e->getMessage(),
            ]);

            throw new PaymentGatewayException(
                'GATEWAY_UNAVAILABLE',
                'Gangguan Layanan Pakasir',
                'Terjadi kendala teknis pada layanan pembayaran Pakasir.',
                'Silakan pilih metode pembayaran alternatif.',
                $e->getMessage(),
                [],
                502,
                $e
            );
        }
    }

    public function verifyStatus(string $orderId, int $amount = 0): array
    {
        try {
            $url = "{$this->baseUrl}/api/transactiondetail";

            $response = Http::timeout(6)->connectTimeout(3)->get($url, [
                'project' => $this->projectSlug,
                'amount' => $amount,
                'order_id' => $orderId,
                'api_key' => $this->apiKey,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $transactionData = $data['transaction'] ?? [];
                $rawStatus = strtolower((string) ($transactionData['status'] ?? 'unknown'));

                $mappedStatus = PembelianStatus::PENDING;
                if ($rawStatus === 'completed' || $rawStatus === 'paid') {
                    $mappedStatus = PembelianStatus::SUCCESS;
                } elseif ($rawStatus === 'expired') {
                    $mappedStatus = PembelianStatus::EXPIRED;
                } elseif (in_array($rawStatus, ['canceled', 'cancelled', 'failed', 'deny'], true)) {
                    $mappedStatus = PembelianStatus::FAILED;
                } else {
                    Log::info('Pakasir verifyStatus non-completed status', [
                        'order_id' => $orderId,
                        'status' => $rawStatus,
                        'response' => $data,
                    ]);
                }

                return [
                    'status' => $mappedStatus,
                    'raw_status' => $rawStatus,
                    'payment_type' => $transactionData['payment_method'] ?? 'pakasir',
                    'transaction_id' => $transactionData['transaction_id'] ?? null,
                    'gross_amount' => $amount,
                    'fraud_status' => null,
                ];
            }

            Log::error('Pakasir verifyStatus failed', [
                'order_id' => $orderId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            throw new \Exception('Gagal memverifikasi status Pakasir. HTTP Status: ' . $response->status());
        } catch (\Throwable $e) {
            Log::error('Pakasir verifyStatus Exception', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function cancelTransaction(string $orderId, int $amount = 0): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        try {
            $url = "{$this->baseUrl}/api/transactioncancel";

            $response = Http::timeout(6)->connectTimeout(3)->post($url, [
                'project' => $this->projectSlug,
                'order_id' => $orderId,
                'amount' => $amount,
                'api_key' => $this->apiKey,
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('Pakasir cancelTransaction failed', [
                'order_id' => $orderId,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::error('Pakasir cancelTransaction Exception', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
