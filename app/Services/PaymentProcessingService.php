<?php

namespace App\Services;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Jobs\SendAccountInvoiceWhatsapp;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\StokAkun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentProcessingService
{
    /**
     * Mark transaction as SUCCESS and process side effects atomically.
     */
    public function markAsSuccess(Pembelian $pembelian, array $paymentDetails): void
    {
        if ($pembelian->status === PembelianStatus::SUCCESS) {
            return;
        }

        $lock = null;
        $transitioned = false;

        try {
            try {
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 10);
                $lock->block(5);
            } catch (\Throwable $e) {
                // fallback if lock not supported by driver
            }

            $outOfStockOrderId = null;

            DB::transaction(function () use ($pembelian, $paymentDetails, &$transitioned, &$outOfStockOrderId) {
                $lockedPembelian = Pembelian::where('id_pembelian', $pembelian->id_pembelian)
                    ->lockForUpdate()
                    ->first();

                if (!$lockedPembelian || $lockedPembelian->status === PembelianStatus::SUCCESS) {
                    return;
                }

                $gateway = $paymentDetails['payment_gateway'] ?? 'unknown';
                Pembelian::$sumberPerubahan = "webhook_{$gateway}";

                $lockedPembelian->update([
                    'status' => PembelianStatus::SUCCESS,
                    'payment_gateway' => $paymentDetails['payment_gateway'] ?? $lockedPembelian->payment_gateway,
                    'reserved_until' => null,
                ]);

                Pembelian::$sumberPerubahan = null;
                $transitioned = true;

                // Konfirmasi pemakaian kuota Flash Sale Event (direservasi -> terpakai)
                app(EventPromoService::class)->commitQuota($lockedPembelian);

                $pembayaranExists = Pembayaran::where('id_pembelian', $lockedPembelian->id_pembelian)->exists();
                if (!$pembayaranExists) {
                    Pembayaran::create([
                        'id_pembelian' => $lockedPembelian->id_pembelian,
                        'metode_pembayaran' => $paymentDetails['payment_type'] ?? 'unknown',
                        'payment_gateway' => $gateway,
                        'jumlah_dibayar' => $paymentDetails['gross_amount'] ?? $lockedPembelian->harga_saat_beli,
                        'midtrans_transaction_id' => $paymentDetails['transaction_id'] ?? null,
                        'tanggal_bayar' => now(),
                    ]);
                }

                // Produk digital tidak memakai tabel stok akun (id_stok selalu null)
                $isDigital = $lockedPembelian->varianLayanan?->tipeLayanan?->produk?->tipe_produk === 'digital';
                if ($isDigital) {
                    return;
                }

                $stok = $lockedPembelian->id_stok
                    ? StokAkun::where('id_stok', $lockedPembelian->id_stok)->lockForUpdate()->first()
                    : null;

                $canUseOldStok = $stok && (
                    ($stok->status === StokStatus::RESERVED && (int) $stok->id_pembelian === (int) $lockedPembelian->id_pembelian) ||
                    ($stok->status === StokStatus::TERSEDIA)
                );

                if ($canUseOldStok) {
                    $stok->update([
                        'status' => StokStatus::TERJUAL,
                        'id_pembelian' => $lockedPembelian->id_pembelian,
                        'tanggal_terjual' => now(),
                    ]);
                } else {
                    $newStok = StokAkun::where('id_varian', $lockedPembelian->id_varian)
                        ->where('status', StokStatus::TERSEDIA)
                        ->orderBy('created_at', 'asc')
                        ->lockForUpdate()
                        ->first();

                    if ($newStok) {
                        $newStok->update([
                            'status' => StokStatus::TERJUAL,
                            'id_pembelian' => $lockedPembelian->id_pembelian,
                            'tanggal_terjual' => now(),
                        ]);

                        $lockedPembelian->update([
                            'id_stok' => $newStok->id_stok,
                        ]);
                    } else {
                        $outOfStockOrderId = $lockedPembelian->order_id;
                    }
                }
            });

            if (!$transitioned) {
                return;
            }

            if ($outOfStockOrderId !== null) {
                try {
                    Mail::raw(
                        "Peringatan: Transaksi dengan Order ID {$outOfStockOrderId} berhasil dibayar, tetapi stok untuk varian tersebut telah habis. Silakan lakukan pengisian stok secara manual untuk pengguna.",
                        function ($message) use ($outOfStockOrderId) {
                            $message->to('g4lihanggoro@gmail.com')
                                ->subject("Peringatan: Stok Akun Premium Habis (Order ID: {$outOfStockOrderId})");
                        }
                    );
                } catch (\Throwable $mailEx) {
                    Log::error('Failed to send admin out-of-stock notification: ' . $mailEx->getMessage());
                }
            }

            SendAccountInvoiceWhatsapp::dispatch($pembelian->id_pembelian);

            try {
                $pembelian->refresh();
                $customerUser = $pembelian->customer?->user;
                $varian = $pembelian->varianLayanan;
                if ($customerUser && $varian) {
                    $namaProdukVarian = ($varian->tipeLayanan?->produk?->nama_produk ?? 'Produk')
                        . ' - ' . ($varian->tipeLayanan?->nama_tipe ?? '')
                        . ' (' . ($varian->nama_varian ?? '') . ')';

                    Mail::to($customerUser->email)->send(new \App\Mail\MailPremiumBeli(
                        $customerUser->name ?? $customerUser->email,
                        $namaProdukVarian,
                        $pembelian->harga_saat_beli,
                        $pembelian->order_id
                    ));
                }
            } catch (\Throwable $mailEx) {
                $gateway = $paymentDetails['payment_gateway'] ?? 'unknown';
                Log::error("Failed to send premium purchase email in {$gateway} callback: " . $mailEx->getMessage());
            }
        } finally {
            if ($lock) {
                optional($lock)->release();
            }
        }
    }

    /**
     * Mark PENDING transaction as FAILED/EXPIRED/CANCELLED and safely release its own reserved stock.
     */
    public function markAsFailed(Pembelian $pembelian, string $reason, string $gateway = 'midtrans'): void
    {
        $normalizedReason = strtolower(trim($reason));
        $statusPembelian = match ($normalizedReason) {
            'expire', 'expired' => PembelianStatus::EXPIRED,
            'cancel', 'cancelled', 'canceled' => PembelianStatus::CANCELLED,
            default => PembelianStatus::FAILED,
        };

        $lock = null;
        try {
            try {
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 10);
                $lock->block(5);
            } catch (\Throwable $e) {
                // fallback if lock not supported by driver
            }

            DB::transaction(function () use ($pembelian, $statusPembelian, $gateway) {
                $lockedPembelian = Pembelian::where('id_pembelian', $pembelian->id_pembelian)
                    ->lockForUpdate()
                    ->first();

                // State guard: jangan pernah menimpa transaksi yang sudah SUCCESS atau sudah tidak PENDING
                if (!$lockedPembelian || $lockedPembelian->status !== PembelianStatus::PENDING) {
                    return;
                }

                Pembelian::$sumberPerubahan = "webhook_{$gateway}";
                $lockedPembelian->update(['status' => $statusPembelian]);
                Pembelian::$sumberPerubahan = null;

                // Kembalikan kuota Flash Sale Event yang sempat direservasi
                app(EventPromoService::class)->releaseQuota($lockedPembelian);

                if ($lockedPembelian->id_stok) {
                    $stok = StokAkun::where('id_stok', $lockedPembelian->id_stok)
                        ->lockForUpdate()
                        ->first();

                    // Ownership guard: hanya lepas stok jika benar-benar masih milik pesanan ini
                    if (
                        $stok
                        && $stok->status === StokStatus::RESERVED
                        && (int) $stok->id_pembelian === (int) $lockedPembelian->id_pembelian
                    ) {
                        $stok->update([
                            'status' => StokStatus::TERSEDIA,
                            'reserved_at' => null,
                            'reserved_expired_at' => null,
                            'id_pembelian' => null,
                        ]);
                    }
                }
            });
        } finally {
            if ($lock) {
                optional($lock)->release();
            }
        }
    }
}
