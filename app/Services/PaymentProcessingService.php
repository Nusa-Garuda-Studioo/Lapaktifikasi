<?php

namespace App\Services;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Jobs\SendAccountInvoiceWhatsapp;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PembelianPaymentAttempt;
use App\Models\StokAkun;
use App\Models\User;
use App\Observers\PembelianObserver;
use App\Services\Laporan\LaporanService;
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
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 15);
                $lock->block(8);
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

                $wasPending = $lockedPembelian->status === PembelianStatus::PENDING;
                $gateway = $paymentDetails['payment_gateway'] ?? 'unknown';
                $isDigital = $lockedPembelian->varianLayanan?->tipeLayanan?->produk?->tipe_produk === 'digital';

                // 1. Selesaikan alokasi stok TERLEBIH DAHULU sebelum mengubah status ke SUCCESS
                // agar PembelianObserver tahu apakah saldo seller boleh dicairkan atau harus ditahan.
                $assignedStokId = null;
                $stokTerpenuhiAt = null;

                if ($isDigital) {
                    $stokTerpenuhiAt = now();
                } else {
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
                        $assignedStokId = $stok->id_stok;
                        $stokTerpenuhiAt = now();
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
                            $assignedStokId = $newStok->id_stok;
                            $stokTerpenuhiAt = now();
                        } else {
                            // CRITICAL: Kosongkan id_stok agar tidak pernah menunjuk stok milik pembeli lain
                            $assignedStokId = null;
                            $stokTerpenuhiAt = null;
                            $outOfStockOrderId = $lockedPembelian->order_id;
                        }
                    }
                }

                // 2. Transisi status ke SUCCESS (memicu PembelianObserver secara aman)
                Pembelian::$sumberPerubahan = "webhook_{$gateway}";
                try {
                    $updatePayload = [
                        'id_stok' => $assignedStokId,
                        'status' => PembelianStatus::SUCCESS,
                        'payment_gateway' => $paymentDetails['payment_gateway'] ?? $lockedPembelian->payment_gateway,
                        'reserved_until' => null,
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('tbl_pembelian', 'stok_terpenuhi_at')) {
                        $updatePayload['stok_terpenuhi_at'] = $stokTerpenuhiAt;
                    }
                    $lockedPembelian->update($updatePayload);
                } finally {
                    Pembelian::$sumberPerubahan = null;
                }

                $transitioned = true;

                // 3. Tandai attempt pembayaran aktif/cocok sebagai paid
                if (\Illuminate\Support\Facades\Schema::hasTable('tbl_pembelian_payment_attempts')) {
                    try {
                        $attemptOrderId = $paymentDetails['matched_order_id'] ?? $lockedPembelian->order_id;
                        PembelianPaymentAttempt::where('id_pembelian', $lockedPembelian->id_pembelian)
                            ->where('order_id', $attemptOrderId)
                            ->update(['status' => 'paid']);
                    } catch (\Throwable $e) {
                        // non-blocking
                    }
                }

                // 4. Konfirmasi pemakaian kuota Flash Sale Event (hanya kurangi reservasi bila sebelumnya PENDING)
                app(EventPromoService::class)->commitQuota($lockedPembelian, $wasPending);

                // 5. Catat Pembayaran (idempoten)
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
            });

            if (!$transitioned) {
                return;
            }

            $pembelian->refresh();

            if ($outOfStockOrderId !== null) {
                // Otomatis buatkan tiket laporan prioritas agar Admin & Seller segera memenuhi stok
                try {
                    app(LaporanService::class)->createSystemOutOfStockTicket($pembelian);
                } catch (\Throwable $ticketEx) {
                    Log::error('Gagal membuat tiket otomatis stok habis: ' . $ticketEx->getMessage(), [
                        'order_id' => $outOfStockOrderId,
                    ]);
                }

                try {
                    Mail::raw(
                        "Peringatan: Transaksi dengan Order ID {$outOfStockOrderId} berhasil dibayar (telat bayar), tetapi stok untuk varian tersebut telah habis. Saldo seller ditahan otomatis hingga stok dipenuhi melalui tombol Penuhi Stok Otomatis di Histori Penjualan.",
                        function ($message) use ($outOfStockOrderId) {
                            $message->to(config('mail.from.address', 'g4lihanggoro@gmail.com'))
                                ->subject("Peringatan: Stok Akun Premium Habis (Order ID: {$outOfStockOrderId})");
                        }
                    );
                } catch (\Throwable $mailEx) {
                    Log::error('Failed to send admin out-of-stock notification: ' . $mailEx->getMessage());
                }

                return;
            }

            SendAccountInvoiceWhatsapp::dispatch($pembelian->id_pembelian);

            try {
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
     * Penuhi stok untuk pesanan premium SUCCESS yang sebelumnya kehabisan stok (id_stok = null),
     * lalu cairkan saldo seller secara idempoten dan kirim notifikasi ke pembeli.
     *
     * @return array{success: bool, message: string, saldo_credited: bool, stok_id: int|null}
     */
    public function fulfillOutOfStockOrder(Pembelian $pembelian, User $actor): array
    {
        $lock = null;
        try {
            try {
                $lock = Cache::lock("process_payment_{$pembelian->id_pembelian}", 15);
                $lock->block(8);
            } catch (\Throwable $e) {
            }

            $assignedStokId = null;
            $saldoCredited = false;

            DB::transaction(function () use ($pembelian, &$assignedStokId, &$saldoCredited) {
                $lockedPembelian = Pembelian::where('id_pembelian', $pembelian->id_pembelian)
                    ->lockForUpdate()
                    ->first();

                if (!$lockedPembelian || $lockedPembelian->status !== PembelianStatus::SUCCESS) {
                    throw new \RuntimeException('Pesanan ini tidak berstatus lunas.');
                }

                if ($lockedPembelian->isDigitalProduct()) {
                    throw new \RuntimeException('Produk digital tidak membutuhkan alokasi stok akun.');
                }

                if ($lockedPembelian->id_stok !== null) {
                    throw new \RuntimeException('Pesanan ini sudah memiliki stok akun yang terpenuhi.');
                }

                $stok = StokAkun::where('id_varian', $lockedPembelian->id_varian)
                    ->where('status', StokStatus::TERSEDIA)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->first();

                if (!$stok) {
                    throw new \RuntimeException('Stok tersedia untuk varian ini masih 0. Tambahkan stok di Inventaris terlebih dahulu.');
                }

                $stok->update([
                    'status' => StokStatus::TERJUAL,
                    'id_pembelian' => $lockedPembelian->id_pembelian,
                    'tanggal_terjual' => now(),
                ]);

                $fulfillUpdate = ['id_stok' => $stok->id_stok];
                if (\Illuminate\Support\Facades\Schema::hasColumn('tbl_pembelian', 'stok_terpenuhi_at')) {
                    $fulfillUpdate['stok_terpenuhi_at'] = now();
                }
                $lockedPembelian->update($fulfillUpdate);

                $assignedStokId = $stok->id_stok;
                $saldoCredited = PembelianObserver::creditSellerBalanceIfEligible($lockedPembelian);
            });

            // Kirim WA kredensial ke pembeli & beri kabar di tiket laporan terkait jika ada
            SendAccountInvoiceWhatsapp::dispatch($pembelian->id_pembelian);

            try {
                app(LaporanService::class)->notifyStockFulfilledOnTicket($pembelian->fresh(), $actor);
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim update pemenuhan stok ke tiket laporan: ' . $e->getMessage());
            }

            return [
                'success' => true,
                'message' => $saldoCredited
                    ? 'Stok berhasil dialokasikan ke pembeli, notifikasi dikirim, dan saldo toko telah dicairkan.'
                    : 'Stok berhasil dialokasikan ke pembeli dan notifikasi telah dikirim.',
                'saldo_credited' => $saldoCredited,
                'stok_id' => $assignedStokId,
            ];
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

                $releasedStokId = $lockedPembelian->id_stok;

                Pembelian::$sumberPerubahan = "webhook_{$gateway}";
                try {
                    // Kosongkan id_stok saat gagal/expired agar tidak bisa bocor pada telat bayar
                    $lockedPembelian->update([
                        'status' => $statusPembelian,
                        'id_stok' => null,
                    ]);
                } finally {
                    Pembelian::$sumberPerubahan = null;
                }

                // Kembalikan kuota Flash Sale Event yang sempat direservasi
                app(EventPromoService::class)->releaseQuota($lockedPembelian);

                if ($releasedStokId) {
                    $stok = StokAkun::where('id_stok', $releasedStokId)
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
