<?php

namespace App\Console\Commands;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\Pembelian;
use App\Models\StokAkun;
use App\Services\Gateways\PaymentGatewayFactory;
use App\Services\PaymentProcessingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReleaseExpiredReservationsCommand extends Command
{
    protected $signature = 'app:release-expired-reservations';

    protected $description = 'Batch release expired stock reservations and expire overdue pending purchases safely';

    protected PaymentProcessingService $paymentProcessor;

    public function __construct(PaymentProcessingService $paymentProcessor)
    {
        parent::__construct();
        $this->paymentProcessor = $paymentProcessor;
    }

    public function handle(): int
    {
        $now = now();
        $releasedPurchasesCount = 0;
        $recoveredPaidCount = 0;

        $expiredPurchases = Pembelian::where('status', PembelianStatus::PENDING)
            ->whereNotNull('reserved_until')
            ->where('reserved_until', '<', $now)
            ->get();

        foreach ($expiredPurchases as $pembelian) {
            // Jika order sudah memiliki transaksi aktif di gateway, verifikasi status ke gateway sebelum membatalkan
            if (!empty($pembelian->payment_gateway) && !empty($pembelian->gateway_reference)) {
                try {
                    $gateway = PaymentGatewayFactory::make($pembelian->payment_gateway);
                    $statusData = $gateway->verifyStatus($pembelian->order_id, (int) round((float) $pembelian->harga_saat_beli));

                    if ($statusData['status'] === PembelianStatus::SUCCESS) {
                        $this->paymentProcessor->markAsSuccess($pembelian, [
                            'payment_type' => $statusData['payment_type'] ?? $pembelian->payment_gateway,
                            'payment_gateway' => $pembelian->payment_gateway,
                            'gross_amount' => $statusData['gross_amount'] ?? $pembelian->harga_saat_beli,
                            'transaction_id' => $statusData['transaction_id'] ?? $pembelian->gateway_reference,
                        ]);
                        $recoveredPaidCount++;
                        continue;
                    }

                    // Untuk Pakasir, usahakan cancel di sisi Pakasir agar link lama tidak tetap dibayar
                    if ($pembelian->payment_gateway === 'pakasir') {
                        $gateway->cancelTransaction($pembelian->order_id, (int) round((float) $pembelian->harga_saat_beli));
                    }
                } catch (\Throwable $e) {
                    Log::warning('ReleaseExpiredReservationsCommand: gagal cek gateway sebelum expire', [
                        'order_id' => $pembelian->order_id,
                        'gateway' => $pembelian->payment_gateway,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $this->paymentProcessor->markAsFailed($pembelian, 'expire', 'scheduler_batch_release');
            $releasedPurchasesCount++;
        }

        // Bersihkan orphan reserved stock yang tidak lagi terikat ke pesanan PENDING aktif
        $orphanUpdated = DB::transaction(function () use ($now) {
            $orphans = StokAkun::where('status', StokStatus::RESERVED)
                ->whereNotNull('reserved_expired_at')
                ->where('reserved_expired_at', '<', $now)
                ->lockForUpdate()
                ->get();

            $count = 0;
            foreach ($orphans as $stok) {
                $stillActivePending = $stok->id_pembelian
                    ? Pembelian::where('id_pembelian', $stok->id_pembelian)
                        ->where('status', PembelianStatus::PENDING)
                        ->where('reserved_until', '>=', $now)
                        ->exists()
                    : false;

                if ($stillActivePending) {
                    continue;
                }

                $stok->update([
                    'status' => StokStatus::TERSEDIA,
                    'reserved_at' => null,
                    'reserved_expired_at' => null,
                    'id_pembelian' => null,
                ]);
                $count++;
            }

            return $count;
        });

        if ($releasedPurchasesCount > 0 || $orphanUpdated > 0 || $recoveredPaidCount > 0) {
            $msg = "Auto-released: {$releasedPurchasesCount} expired purchases, {$recoveredPaidCount} recovered PAID, {$orphanUpdated} orphan stock restored.";
            $this->info($msg);
            Log::info("ReleaseExpiredReservationsCommand: {$msg}");
        } else {
            $this->line('No expired reservations found.');
        }

        return Command::SUCCESS;
    }
}
