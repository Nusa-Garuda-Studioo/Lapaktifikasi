<?php

namespace App\Http\Controllers;

use App\Enums\PembelianStatus;
use App\Mail\MailProdukBeli;
use App\Models\BeliProdukModel;
use App\Models\MidtransWebhookLog;
use App\Models\PembayaranModel;
use App\Models\Pembelian;
use App\Models\ProdukModel;
use App\Models\User;
use App\Services\Gateways\PaymentGatewayFactory;
use App\Services\PaymentProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MidtransController extends Controller
{
    protected PaymentProcessingService $paymentProcessor;

    public function __construct(PaymentProcessingService $paymentProcessor)
    {
        $this->paymentProcessor = $paymentProcessor;
    }

    public function callback(Request $request)
    {
        $serverKey = trim((string) config('midtrans.server_key', ''));
        $order_id = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmountRaw = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');

        if ($serverKey === '' || $order_id === '' || $signatureKey === '') {
            Log::warning('Midtrans webhook rejected: missing server_key, order_id, or signature_key', [
                'order_id' => $order_id,
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $hashed = hash('sha512', $order_id . $statusCode . $grossAmountRaw . $serverKey);

        if (!hash_equals($hashed, $signatureKey)) {
            Log::warning('Midtrans webhook invalid signature', [
                'order_id' => $order_id,
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $tanggal_saat_ini = date('Y-m-d');
        $tipePembayaran = $request->payment_type;
        $total = $request->gross_amount;

        MidtransWebhookLog::create([
            'order_id' => $order_id,
            'status_code' => $statusCode,
            'signature_key' => $signatureKey,
            'payload' => $request->all(),
        ]);

        try {
            $gateway = PaymentGatewayFactory::make('midtrans');
            $statusData = $gateway->verifyStatus($order_id);
            $transaction_status = $statusData['raw_status'];
            $fraud_status = $statusData['fraud_status'] ?? null;
        } catch (\Throwable $e) {
            Log::error('Midtrans status check failed in webhook', ['order_id' => $order_id, 'error' => $e->getMessage()]);
            $transaction_status = $request->transaction_status;
            $fraud_status = $request->fraud_status;
        }

        $pembelian = Pembelian::findByOrderIdOrAttempt($order_id);

        if ($pembelian) {
            return $this->handlePremiumCallback($request, $pembelian, $order_id, $transaction_status, $fraud_status);
        }

        if (BeliProdukModel::where('order_id', $order_id)->exists()) {
            return $this->handleLegacyZipCallback($request, $order_id, $tipePembayaran, $total, $tanggal_saat_ini, $transaction_status, $fraud_status);
        }

        return response()->json([
            'message' => 'Pembelian dengan order_id "' . $order_id . '" tidak ditemukan.',
        ], 404);
    }

    private function handlePremiumCallback(Request $request, Pembelian $pembelian, string $order_id, $transaction_status = null, $fraud_status = null)
    {
        if ($pembelian->status === PembelianStatus::SUCCESS) {
            return response()->json(['message' => 'already processed']);
        }

        $transaction_status = $transaction_status ?? $request->transaction_status;
        $fraud_status = $fraud_status ?? $request->fraud_status;

        $isPaymentSuccess = $transaction_status === 'settlement'
            || ($transaction_status === 'capture' && $fraud_status === 'accept');

        if ($isPaymentSuccess) {
            $grossAmount = (int) round((float) $request->gross_amount);
            if ($grossAmount <= 0 || (int) round((float) $pembelian->harga_saat_beli) !== $grossAmount) {
                Log::warning('Midtrans webhook rejected: gross_amount mismatch', [
                    'order_id' => $order_id,
                    'db_amount' => $pembelian->harga_saat_beli,
                    'webhook_amount' => $grossAmount,
                ]);
                return response()->json(['message' => 'Gross amount mismatch'], 400);
            }

            $this->paymentProcessor->markAsSuccess($pembelian, [
                'payment_type' => $request->payment_type ?? 'midtrans',
                'payment_gateway' => 'midtrans',
                'gross_amount' => $grossAmount,
                'transaction_id' => $request->transaction_id,
                'matched_order_id' => $order_id,
            ]);

            return response()->json(['message' => 'payment processed']);
        }

        if (in_array($transaction_status, ['deny', 'expire', 'cancel'], true)) {
            $this->paymentProcessor->markAsFailed($pembelian, (string) $transaction_status, 'midtrans');

            return response()->json(['message' => 'payment ' . $transaction_status]);
        }

        return response()->json(['message' => 'notification received']);
    }

    private function handleLegacyZipCallback(Request $request, string $order_id, $tipePembayaran, $total, string $tanggal_saat_ini, $transaction_status = null, $fraud_status = null)
    {
        $detail = BeliProdukModel::where('order_id', $order_id)->first();
        if (!$detail) {
            return response()->json(['message' => 'Order not found'], 404);
        }
        if ($detail->status === 'success') {
            return response()->json(['message' => 'already processed']);
        }

        $transaction_status = $transaction_status ?? $request->transaction_status;
        $fraud_status = $fraud_status ?? $request->fraud_status;

        if ($transaction_status === 'settlement' || ($transaction_status === 'capture' && $fraud_status === 'accept')) {
            if (!PembayaranModel::where('order_id', $order_id)->exists()) {
                PembayaranModel::create([
                    'total' => $total,
                    'metode' => $tipePembayaran,
                    'order_id' => $order_id,
                ]);
            }

            $detail->update(['status' => 'success', 'tanggal_transaksi' => $tanggal_saat_ini]);

            $produk = ProdukModel::find($detail->produk_id);
            $user = User::find($detail->user_id);

            if ($user && $produk) {
                try {
                    Mail::to($user->email)->send(new MailProdukBeli(
                        $user->name,
                        $produk->nama_produk,
                        $produk->deskripsi,
                        $total,
                        $order_id
                    ));
                } catch (\Throwable $e) {
                    Log::error('Failed to send legacy Midtrans email: ' . $e->getMessage());
                }
            }

            return response()->json(['message' => 'payment processed']);
        }

        if (in_array($transaction_status, ['deny', 'expire', 'cancel'], true)) {
            $detail->update(['status' => 'deny']);
            return response()->json(['message' => 'payment ' . $transaction_status]);
        }

        return response()->json(['message' => 'notification received']);
    }
}
