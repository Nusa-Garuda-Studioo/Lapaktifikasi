<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PembelianStatus;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\PaymentValidationException;
use App\Models\Pembelian;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransGateway implements PaymentGatewayInterface
{
    public function __construct()
    {
        \Midtrans\Config::$serverKey = (string) config('midtrans.server_key', '');
        \Midtrans\Config::$isProduction = (bool) config('midtrans.is_production', false);
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;
    }

    public function createTransaction(Pembelian $pembelian, string $method = 'qris'): array
    {
        $serverKey = trim((string) config('midtrans.server_key', ''));
        $clientKey = trim((string) config('midtrans.client_key', ''));

        if ($serverKey === '' || $clientKey === '') {
            throw new PaymentGatewayException(
                'GATEWAY_MISCONFIGURED',
                'Layanan Midtrans Belum Siap',
                'Konfigurasi Midtrans di server belum lengkap sehingga jendela pembayaran belum dapat dibuka.',
                'Silakan pilih metode pembayaran lain yang tersedia.',
                'Missing MIDTRANS_SERVER_KEY or MIDTRANS_CLIENT_KEY',
                [],
                503
            );
        }

        // Reuse Snap token yang sudah tersimpan jika masih aktif agar tidak bentrok "order_id has already been taken"
        if (
            $pembelian->payment_gateway === 'midtrans'
            && !empty($pembelian->gateway_reference)
            && (!$pembelian->reserved_until || $pembelian->reserved_until->isFuture())
        ) {
            return ['type' => 'snap', 'token' => $pembelian->gateway_reference];
        }

        $amount = (int) round((float) $pembelian->harga_saat_beli);
        if ($amount < 1000) {
            throw new PaymentValidationException(
                'AMOUNT_BELOW_MINIMUM',
                'Nominal di Bawah Batas Minimal',
                'Midtrans memerlukan minimal nominal transaksi Rp 1.000.',
                'Silakan periksa kembali nominal pesanan Anda.'
            );
        }

        $varian = $pembelian->varianLayanan;
        $tipe = $varian?->tipeLayanan;
        $produk = $tipe?->produk;

        $customer = $pembelian->customer;
        $user = $customer?->user;

        $rawItemName = trim(
            ($produk?->nama_produk ?? 'Akun Premium')
            . ($tipe?->nama_tipe ? ' - ' . $tipe->nama_tipe : '')
            . ($varian?->nama_varian ? ' (' . $varian->nama_varian . ')' : '')
        );
        // Midtrans membatasi panjang item_details[].name maksimal 50 karakter
        $itemName = Str::limit($rawItemName !== '' ? $rawItemName : 'Produk Lapaktifikasi', 47, '...');

        $remainingMinutes = 15;
        if ($pembelian->reserved_until) {
            $diffMinutes = (int) ceil(now()->diffInSeconds($pembelian->reserved_until, false) / 60);
            if ($diffMinutes <= 0) {
                throw new PaymentValidationException(
                    'ORDER_EXPIRED',
                    'Batas Waktu Pesanan Berakhir',
                    'Waktu reservasi untuk pesanan ini sudah habis.',
                    'Silakan buat pesanan baru dari halaman produk.'
                );
            }
            $remainingMinutes = max(5, min(60, $diffMinutes));
        }

        $params = [
            'item_details' => [
                [
                    'id' => (string) ($varian?->id_varian ?? $pembelian->id_varian ?? 'ITEM'),
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
            'transaction_details' => [
                'order_id' => $pembelian->order_id,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => Str::limit(trim((string) ($user?->name ?? 'Customer')) ?: 'Customer', 50, ''),
                'email' => trim((string) ($user?->email ?? '')) ?: 'customer@lapaktifikasi.com',
                'phone' => trim((string) ($customer?->nomor_telepon ?? '')) ?: '08123456789',
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => $remainingMinutes,
            ],
            'callbacks' => [
                'finish' => route('bukti_pembayaran.status', ['order_id' => $pembelian->order_id]),
            ],
        ];

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);

            if ($pembelian->exists && !empty($snapToken)) {
                $pembelian->update([
                    'payment_gateway' => 'midtrans',
                    'gateway_reference' => $snapToken,
                ]);
            }

            return ['type' => 'snap', 'token' => $snapToken];
        } catch (\Throwable $e) {
            $rawMsg = $e->getMessage();
            Log::error('Midtrans createTransaction failed', [
                'order_id' => $pembelian->order_id,
                'is_production' => (bool) config('midtrans.is_production', false),
                'error' => $rawMsg,
            ]);

            if (str_contains(strtolower($rawMsg), 'already been taken')) {
                throw new PaymentValidationException(
                    'DUPLICATE_ORDER_ID',
                    'Transaksi Midtrans Sudah Terbuat',
                    'Nomor transaksi ini sudah terdaftar di Midtrans. Gunakan tombol Ganti Metode untuk membuat sesi pembayaran baru.',
                    'Klik Ganti Metode Pembayaran atau pilih metode lain.'
                );
            }

            if (str_contains($rawMsg, '401') || str_contains(strtolower($rawMsg), 'unauthorized')) {
                throw new PaymentGatewayException(
                    'GATEWAY_MISCONFIGURED',
                    'Gangguan Konfigurasi Midtrans',
                    'Layanan Midtrans sedang tidak dapat terautentikasi dengan server kami.',
                    'Silakan pilih metode pembayaran lain (seperti QRIS / Virtual Account TriPay) agar transaksi tetap lancar.',
                    $rawMsg,
                    [],
                    503,
                    $e
                );
            }

            throw new PaymentGatewayException(
                'GATEWAY_UNAVAILABLE',
                'Gangguan Layanan Midtrans',
                'Server Midtrans sedang sibuk atau tidak merespons saat membuat jendela pembayaran.',
                'Anda dapat mencoba lagi beberapa detik lagi atau langsung pindah ke metode pembayaran alternatif.',
                $rawMsg,
                [],
                502,
                $e
            );
        }
    }

    public function verifyStatus(string $orderId, int $amount = 0): array
    {
        try {
            $status = \Midtrans\Transaction::status($orderId);
            $mappedStatus = PembelianStatus::PENDING;

            if ($status->transaction_status == 'settlement' || ($status->transaction_status == 'capture' && ($status->fraud_status ?? null) == 'accept')) {
                $mappedStatus = PembelianStatus::SUCCESS;
            } elseif (in_array($status->transaction_status, ['deny', 'expire', 'cancel'], true)) {
                $mappedStatus = $status->transaction_status === 'expire'
                    ? PembelianStatus::EXPIRED
                    : PembelianStatus::FAILED;
            }

            return [
                'status' => $mappedStatus,
                'raw_status' => $status->transaction_status,
                'payment_type' => $status->payment_type ?? 'midtrans',
                'transaction_id' => $status->transaction_id ?? null,
                'gross_amount' => isset($status->gross_amount) ? (int) round((float) $status->gross_amount) : $amount,
                'fraud_status' => $status->fraud_status ?? null,
            ];
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    public function cancelTransaction(string $orderId, int $amount = 0): bool
    {
        try {
            \Midtrans\Transaction::cancel($orderId);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
