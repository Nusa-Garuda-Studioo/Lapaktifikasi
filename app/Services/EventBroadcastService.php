<?php

namespace App\Services;

use App\Http\Controllers\WebPushController;
use App\Models\EventPromo;
use App\Models\EventReminder;
use App\Models\PushSubscription;
use App\Services\Telegram\TelegramClient;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class EventBroadcastService
{
    public function __construct(
        protected ?TelegramClient $telegramClient = null
    ) {
        $this->telegramClient = $telegramClient ?? app(TelegramClient::class);
    }

    /**
     * Kirim notifikasi dimulainya Event ke pengguna yang mendaftar "Ingatkan Saya"
     * dan (opsional) seluruh subscriber Web Push aktif.
     *
     * @return array{reminders_processed: int, push_sent: int, push_failed: int, telegram_sent: int, telegram_failed: int}
     */
    public function broadcastEventStart(EventPromo $event, bool $includeAllPushSubscribers = false): array
    {
        $summary = [
            'reminders_processed' => 0,
            'push_sent' => 0,
            'push_failed' => 0,
            'telegram_sent' => 0,
            'telegram_failed' => 0,
        ];

        $eventUrl = route('event.show', ['slug' => $event->slug]);
        $title = $event->nama_event . ' Sudah Dimulai!';
        $body = $event->tagline
            ?: 'Promo Flash Sale dan Voucher Drop sudah dibuka. Cek sekarang sebelum kuota habis.';

        $reminders = EventReminder::with('user')
            ->where('id_event', $event->id_event)
            ->whereNull('notified_at')
            ->get();

        $notifiedUserIds = [];
        $pushUserIds = [];

        foreach ($reminders as $reminder) {
            $user = $reminder->user;
            if (!$user) {
                $reminder->update(['notified_at' => now()]);
                continue;
            }

            $summary['reminders_processed']++;
            $notifiedUserIds[] = (int) $user->id;

            if (in_array($reminder->channel, ['webpush', 'both'], true)) {
                $pushUserIds[] = (int) $user->id;
            }

            if (
                in_array($reminder->channel, ['telegram', 'both'], true)
                && $user->hasTelegram()
                && config('services.telegram.enabled', false)
            ) {
                try {
                    $html = "<b>" . TelegramClient::escape($title) . "</b>\n\n"
                        . TelegramClient::escape($body) . "\n\n"
                        . "Berakhir pada: <b>" . ($event->selesai_pada ? $event->selesai_pada->format('d M Y H:i') : '-') . " WIB</b>";

                    $this->telegramClient->sendMessage($user->telegram_chat_id, $html, [
                        'reply_markup' => [
                            'inline_keyboard' => [
                                [
                                    ['text' => 'Buka Halaman Event', 'url' => $eventUrl],
                                ],
                            ],
                        ],
                    ]);
                    $summary['telegram_sent']++;
                } catch (\Throwable $e) {
                    $summary['telegram_failed']++;
                    Log::warning('EventBroadcast Telegram error: ' . $e->getMessage(), [
                        'id_event' => $event->id_event,
                        'user_id' => $user->id,
                    ]);
                }
            }

            $reminder->update(['notified_at' => now()]);
        }

        // Kirim Web Push ke target reminder (dan seluruh subscriber jika diminta manual oleh Admin)
        $subQuery = PushSubscription::query();
        if (!$includeAllPushSubscribers) {
            if (empty($pushUserIds)) {
                return $summary;
            }
            $subQuery->whereIn('user_id', array_values(array_unique($pushUserIds)));
        }

        $subscriptions = $subQuery->get();
        if ($subscriptions->isEmpty()) {
            return $summary;
        }

        $pushResult = $this->sendPushBatch($subscriptions, $title, $body, $eventUrl);
        $summary['push_sent'] += $pushResult['sent'];
        $summary['push_failed'] += $pushResult['failed'];

        return $summary;
    }

    /**
     * @param \Illuminate\Support\Collection<int, PushSubscription> $subscriptions
     * @return array{sent: int, failed: int}
     */
    protected function sendPushBatch($subscriptions, string $title, string $body, string $url): array
    {
        $publicKey = (string) config('webpush.vapid.public_key', '');
        $privateKey = (string) config('webpush.vapid.private_key', '');
        $subject = (string) config('webpush.vapid.subject', 'mailto:support@lapaktifikasi.com');

        if ($publicKey === '' || $privateKey === '') {
            return ['sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);
            $webPush->setReuseVAPIDHeaders(true);

            $payload = json_encode([
                'title' => $title,
                'body' => $body,
                'icon' => asset('assets/img/pwa/icon-192x192.png'),
                'badge' => asset('assets/img/pwa/icon-96x96.png'),
                'url' => $url,
                'timestamp' => time(),
            ]);

            foreach ($subscriptions as $record) {
                if (!WebPushController::isTrustedPushEndpoint((string) $record->endpoint)) {
                    $failed++;
                    continue;
                }

                try {
                    $sub = Subscription::create([
                        'endpoint' => $record->endpoint,
                        'publicKey' => $record->public_key,
                        'authToken' => $record->auth_token,
                        'contentEncoding' => $record->content_encoding ?? 'aes128gcm',
                    ]);
                    $webPush->queueNotification($sub, $payload);
                } catch (\Throwable $e) {
                    $failed++;
                }
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;
                } else {
                    $failed++;
                    if ($report->isSubscriptionExpired()) {
                        $expiredHash = hash('sha256', (string) $report->getRequest()->getUri());
                        PushSubscription::where('endpoint_hash', $expiredHash)->delete();
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('EventBroadcast WebPush warning: ' . $e->getMessage());
            $failed++;
        }

        return ['sent' => $sent, 'failed' => $failed];
    }
}
