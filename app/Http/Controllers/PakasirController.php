<?php

namespace App\Http\Controllers;

use App\Enums\PembelianStatus;
use App\Models\Pembelian;
use App\Services\Gateways\PaymentGatewayFactory;
use App\Services\PaymentProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PakasirController extends Controller
{
    protected PaymentProcessingService $paymentProcessor;

    public function __construct(PaymentProcessingService $paymentProcessor)
    {
        $this->paymentProcessor = $paymentProcessor;
    }

    public function callback(Request $request)
    {
        $payload = $request->all();
        $orderId = trim((string) $request->input('order_id', ''));
        $amount = (int) round((float) $request->input('amount', 0));
        $rawStatus = (string) $request->input('status', '');

        if ($orderId === '') {
            Log::warning('Pakasir webhook rejected: empty order_id', ['ip' => $request->ip()]);
            return response()->json(['message' => 'Invalid payload'], 200);
        }

        try {
            // Validasi keberadaan Pembelian terlebih dahulu sebelum menulis log DB (mendukung order_id lama dari ganti metode)
            $pembelian = Pembelian::findByOrderIdOrAttempt($orderId);

            if (!$pembelian) {
                Log::warning('Pakasir webhook suspicious: order_id not found', ['order_id' => $orderId]);
                return response()->json(['message' => 'Order not found'], 200);
            }

            $logId = DB::table('pakasir_webhook_logs')->insertGetId([
                'order_id' => $orderId,
                'amount' => $amount,
                'status' => $rawStatus,
                'payload' => json_encode($payload),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($amount <= 0 || (int) round((float) $pembelian->harga_saat_beli) !== $amount) {
                Log::warning('Pakasir webhook suspicious: amount mismatch', [
                    'order_id' => $orderId,
                    'webhook_amount' => $amount,
                    'db_amount' => $pembelian->harga_saat_beli,
                ]);
                return response()->json(['message' => 'Amount mismatch'], 200);
            }

            if ($pembelian->status === PembelianStatus::SUCCESS) {
                return response()->json(['message' => 'already processed'], 200);
            }

            // Verifikasi status asli ke Pakasir API
            $gateway = PaymentGatewayFactory::make('pakasir');
            $verificationResult = $gateway->verifyStatus($orderId, $amount);

            DB::table('pakasir_webhook_logs')
                ->where('id', $logId)
                ->update(['verified_at' => now()]);

            if ($verificationResult['status'] === PembelianStatus::SUCCESS) {
                $this->paymentProcessor->markAsSuccess($pembelian, [
                    'payment_type' => $verificationResult['payment_type'] ?? 'pakasir',
                    'payment_gateway' => 'pakasir',
                    'gross_amount' => $verificationResult['gross_amount'] ?? $pembelian->harga_saat_beli,
                    'transaction_id' => $verificationResult['transaction_id'] ?? null,
                    'matched_order_id' => $orderId,
                ]);
            } elseif (in_array($verificationResult['status'], [PembelianStatus::EXPIRED, PembelianStatus::FAILED], true)) {
                $this->paymentProcessor->markAsFailed($pembelian, $verificationResult['status']->value ?? 'failed', 'pakasir');
            }

            return response()->json(['message' => 'processed'], 200);
        } catch (\Throwable $e) {
            Log::error('Pakasir webhook error', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'temporary error'], 500);
        }
    }
}
