<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Pembelian;
use App\Enums\PembelianStatus;
use App\Services\Gateways\PaymentGatewayFactory;
use App\Services\PaymentProcessingService;
use Illuminate\Support\Facades\Log;

class ExpirePakasirTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pakasir:expire-transactions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire pending Pakasir transactions that have passed their reserved_until time';

    protected $paymentProcessor;

    /**
     * Create a new command instance.
     */
    public function __construct(PaymentProcessingService $paymentProcessor)
    {
        parent::__construct();
        $this->paymentProcessor = $paymentProcessor;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Pakasir expiration job...');

        $expiredPurchases = Pembelian::where('payment_gateway', 'pakasir')
            ->where('status', PembelianStatus::PENDING)
            ->where('reserved_until', '<', now())
            ->get();

        if ($expiredPurchases->isEmpty()) {
            $this->info('No pending expired Pakasir transactions found.');
            return Command::SUCCESS;
        }

        $gateway = PaymentGatewayFactory::make('pakasir');

        foreach ($expiredPurchases as $pembelian) {
            $orderId = $pembelian->order_id;
            $amount = (int) round((float) $pembelian->harga_saat_beli);

            $this->info("Processing Order ID: {$orderId}");

            // 1. Verifikasi status asli ke Pakasir TERLEBIH DAHULU sebelum membatalkan
            try {
                $statusData = $gateway->verifyStatus($orderId, $amount);

                if ($statusData['status'] === PembelianStatus::SUCCESS) {
                    $this->paymentProcessor->markAsSuccess($pembelian, [
                        'payment_type' => $statusData['payment_type'] ?? 'pakasir',
                        'payment_gateway' => 'pakasir',
                        'gross_amount' => $statusData['gross_amount'] ?? $amount,
                        'transaction_id' => $statusData['transaction_id'] ?? null,
                    ]);
                    $this->info("Order ID: {$orderId} was actually SUCCESS. Processed accordingly.");
                    continue;
                }
            } catch (\Throwable $e) {
                Log::warning("Gagal verifikasi status Pakasir untuk Order {$orderId}, tunda expiry sampai cek berikutnya.", [
                    'order_id' => $orderId,
                    'error' => $e->getMessage(),
                ]);
                $this->warn("Skip Order ID: {$orderId} sementara karena gangguan verifikasi API.");
                continue;
            }

            // 2. Setelah terkonfirmasi belum lunas, batalkan di Pakasir (best-effort) lalu mark EXPIRED
            try {
                $gateway->cancelTransaction($orderId, $amount);
            } catch (\Throwable $cancelEx) {
                Log::info("Best-effort cancel Pakasir gagal untuk {$orderId}: " . $cancelEx->getMessage());
            }

            $this->paymentProcessor->markAsFailed($pembelian, 'expire', 'pakasir');
            $this->info("Order ID: {$orderId} marked as EXPIRED.");
        }

        $this->info('Pakasir expiration job completed.');
        return Command::SUCCESS;
    }
}
