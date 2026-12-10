<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushController extends Controller
{
    /**
     * Daftar suffix domain resmi penyedia Web Push (anti-SSRF).
     */
    private const ALLOWED_PUSH_HOST_SUFFIXES = [
        'fcm.googleapis.com',
        'android.googleapis.com',
        'updates.push.services.mozilla.com',
        'push.services.mozilla.com',
        'web.push.apple.com',
        'push.apple.com',
        'notify.windows.com',
        'wns.windows.com',
        'push.samsungosp.com',
    ];

    public static function isTrustedPushEndpoint(string $endpoint): bool
    {
        $parsed = parse_url($endpoint);
        if (!is_array($parsed)) {
            return false;
        }

        if (strtolower((string) ($parsed['scheme'] ?? '')) !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        foreach (self::ALLOWED_PUSH_HOST_SUFFIXES as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.' . $suffix)) {
                return true;
            }
        }

        return false;
    }

    private function isAllowedPushEndpoint(string $endpoint): bool
    {
        return self::isTrustedPushEndpoint($endpoint);
    }

    /**
     * Pastikan konfigurasi OpenSSL tersedia di environment lokal Windows jika diperlukan.
     */
    private function bootstrapOpenSSL(): void
    {
        if (getenv('OPENSSL_CONF')) {
            return;
        }
        $possibleCnf = [
            'C:/laragon/bin/php/php-8.3.23-Win32-vs16-x64/extras/ssl/openssl.cnf',
            'C:/laragon/etc/ssl/openssl.cnf',
            'C:/laragon/bin/apache/httpd-2.4.54-win64-VS16/conf/openssl.cnf',
        ];
        foreach ($possibleCnf as $cnf) {
            if (file_exists($cnf)) {
                putenv("OPENSSL_CONF=$cnf");
                $_ENV['OPENSSL_CONF'] = $cnf;
                break;
            }
        }
    }

    private function getWebPushInstance(): WebPush
    {
        $this->bootstrapOpenSSL();

        $auth = [
            'VAPID' => [
                'subject' => config('webpush.vapid.subject', 'mailto:support@lapaktifikasi.com'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ];

        return new WebPush($auth);
    }

    public function getPublicKey()
    {
        return response()->json([
            'status' => 'success',
            'publicKey' => config('webpush.vapid.public_key'),
        ]);
    }

    public function subscribe(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => 'required|url:https|max:1000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
            'contentEncoding' => 'nullable|string|in:aes128gcm,aesgcm',
        ]);

        $endpoint = $validated['endpoint'];
        if (!$this->isAllowedPushEndpoint($endpoint)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Endpoint layanan push tidak valid atau tidak didukung.',
            ], 422);
        }

        $endpointHash = hash('sha256', $endpoint);

        $subscription = PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => Auth::id(),
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Berhasil mendaftarkan langganan notifikasi perangkat.',
            'id' => $subscription->id,
        ]);
    }

    public function unsubscribe(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => 'required|string|max:1000',
        ]);

        $endpointHash = hash('sha256', $validated['endpoint']);
        PushSubscription::where('endpoint_hash', $endpointHash)
            ->where('user_id', Auth::id())
            ->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Langganan notifikasi berhasil dihapus.',
        ]);
    }

    public function sendTestNotification(Request $request)
    {
        $userId = Auth::id();
        $endpoint = trim((string) $request->input('endpoint', ''));
        $subscription = null;

        if ($endpoint !== '') {
            $endpointHash = hash('sha256', $endpoint);
            $subscription = PushSubscription::where('endpoint_hash', $endpointHash)
                ->where('user_id', $userId)
                ->first();
        }

        if (!$subscription) {
            $subscription = PushSubscription::where('user_id', $userId)->latest()->first();
        }

        if (!$subscription) {
            return response()->json([
                'status' => 'error',
                'message' => 'Belum ada perangkat aktif terdaftar untuk akun Anda. Silakan aktifkan notifikasi terlebih dahulu.',
            ], 404);
        }

        if (!$this->isAllowedPushEndpoint($subscription->endpoint)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Endpoint perangkat tidak valid.',
            ], 422);
        }

        try {
            $webPush = $this->getWebPushInstance();

            $sub = Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => $subscription->content_encoding ?? 'aes128gcm',
            ]);

            $payload = json_encode([
                'title' => 'Notifikasi Lapaktifikasi Aktif',
                'body' => 'Web Push berhasil terhubung. Anda akan menerima update status pesanan langsung di perangkat ini.',
                'icon' => asset('assets/img/pwa/icon-192x192.png'),
                'badge' => asset('assets/img/pwa/icon-96x96.png'),
                'url' => url('/katalog'),
                'timestamp' => time(),
            ]);

            $report = $webPush->sendOneNotification($sub, $payload);

            if ($report->isSuccess()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Notifikasi uji coba berhasil dikirim ke perangkat Anda.',
                ]);
            }

            if ($report->isSubscriptionExpired() && $subscription->exists) {
                $subscription->delete();
            }

            Log::warning('WebPush test failed', [
                'user_id' => $userId,
                'reason' => $report->getReason(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengirim notifikasi ke perangkat. Coba aktifkan ulang notifikasi di browser Anda.',
            ], 400);
        } catch (\Throwable $e) {
            Log::error('WebPush Test Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kendala internal saat mengirim notifikasi uji coba.',
            ], 500);
        }
    }

    public function broadcast(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'body' => 'required|string|max:255',
            'url' => 'nullable|string|max:255',
            'target' => 'nullable|string|in:all,customer,seller',
        ]);

        $idempotency = app(\App\Services\IdempotencyService::class);
        $guardSig = md5(($validated['title'] ?? '') . '|' . ($validated['body'] ?? '') . '|' . ($validated['target'] ?? 'all'));
        if (!$idempotency->acquireActionGuard('webpush_broadcast', $guardSig, 60)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Broadcast identik sedang diproses atau baru saja dikirim. Mohon tunggu 60 detik.',
            ], 429);
        }

        $query = PushSubscription::query();
        $target = $validated['target'] ?? 'all';

        if ($target === 'customer') {
            $query->where(function ($q) {
                $q->whereHas('user', function ($subQ) {
                    $subQ->where('role_id', 2);
                })->orWhereNull('user_id');
            });
        } elseif ($target === 'seller') {
            $query->whereHas('user', function ($q) {
                $q->where('role_id', 3);
            });
        }

        $subscriptions = $query->get();

        if ($subscriptions->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada perangkat terdaftar yang sesuai dengan target.',
            ], 404);
        }

        try {
            $webPush = $this->getWebPushInstance();
            $payload = json_encode([
                'title' => $validated['title'],
                'body' => $validated['body'],
                'icon' => asset('assets/img/pwa/icon-192x192.png'),
                'badge' => asset('assets/img/pwa/icon-96x96.png'),
                'url' => !empty($validated['url']) ? $validated['url'] : url('/katalog'),
                'timestamp' => time(),
            ]);

            $successCount = 0;
            $failedCount = 0;

            foreach ($subscriptions as $subRecord) {
                if (!$this->isAllowedPushEndpoint((string) $subRecord->endpoint)) {
                    $failedCount++;
                    continue;
                }
                try {
                    $sub = Subscription::create([
                        'endpoint' => $subRecord->endpoint,
                        'publicKey' => $subRecord->public_key,
                        'authToken' => $subRecord->auth_token,
                        'contentEncoding' => $subRecord->content_encoding ?? 'aes128gcm',
                    ]);
                    $webPush->queueNotification($sub, $payload);
                } catch (\Throwable $e) {
                    $failedCount++;
                }
            }

            try {
                foreach ($webPush->flush() as $report) {
                    if ($report->isSuccess()) {
                        $successCount++;
                    } else {
                        $failedCount++;
                        if ($report->isSubscriptionExpired()) {
                            $expiredHash = hash('sha256', (string) $report->getRequest()->getUri());
                            PushSubscription::where('endpoint_hash', $expiredHash)->delete();
                        }
                    }
                }
            } catch (\Throwable $flushErr) {
                Log::warning('WebPush Flush warning: ' . $flushErr->getMessage());
                $failedCount++;
            }

            return response()->json([
                'status' => 'success',
                'message' => "Notifikasi berhasil disiarkan: {$successCount} sukses, {$failedCount} gagal/tidak aktif.",
                'success_count' => $successCount,
                'failed_count' => $failedCount,
            ]);
        } catch (\Throwable $e) {
            Log::error('WebPush Broadcast Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyiarkan notifikasi. Periksa konfigurasi VAPID server.',
            ], 500);
        }
    }

    public function deleteSubscription($id)
    {
        $subscription = PushSubscription::findOrFail($id);
        $subscription->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Perangkat berhasil dihapus dari daftar notifikasi.',
        ]);
    }

    public function sendTestToDevice($id)
    {
        $subscription = PushSubscription::findOrFail($id);

        if (!$this->isAllowedPushEndpoint((string) $subscription->endpoint)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Endpoint perangkat tidak valid.',
            ], 422);
        }

        try {
            $webPush = $this->getWebPushInstance();

            $sub = Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => $subscription->content_encoding ?? 'aes128gcm',
            ]);

            $payload = json_encode([
                'title' => 'Uji Notifikasi Admin Lapaktifikasi',
                'body' => 'Uji notifikasi ke perangkat ' . $subscription->device_name . ' berhasil diterima.',
                'icon' => asset('assets/img/pwa/icon-192x192.png'),
                'badge' => asset('assets/img/pwa/icon-96x96.png'),
                'url' => url('/katalog'),
                'timestamp' => time(),
            ]);

            $report = $webPush->sendOneNotification($sub, $payload);

            if ($report->isSuccess()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Notifikasi uji coba berhasil dikirim ke perangkat ' . $subscription->device_name . '.',
                ]);
            }

            if ($report->isSubscriptionExpired()) {
                $subscription->delete();
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengirim push ke perangkat (langganan mungkin sudah kedaluwarsa).',
            ], 400);
        } catch (\Throwable $e) {
            Log::error('WebPush Test Device Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kendala internal saat mengirim notifikasi ke perangkat.',
            ], 500);
        }
    }
}
