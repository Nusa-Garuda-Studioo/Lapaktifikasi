<?php

namespace App\Console\Commands;

use App\Models\EventPromo;
use App\Services\EventBroadcastService;
use App\Services\EventPromoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessEventNotificationsCommand extends Command
{
    protected $signature = 'event:process-notifications';

    protected $description = 'Kirim notifikasi otomatis (Web Push & Telegram) untuk Event Promo yang baru dimulai';

    public function handle(EventPromoService $eventService, EventBroadcastService $broadcastService): int
    {
        if (!$eventService->hasEventTables()) {
            return self::SUCCESS;
        }

        $liveEvents = EventPromo::live()
            ->where(function ($q) {
                $q->whereNull('auto_broadcast_sent_at')
                    ->orWhereHas('reminders', fn ($rq) => $rq->whereNull('notified_at'));
            })
            ->get();

        $totalEvents = 0;

        foreach ($liveEvents as $event) {
            try {
                $isFirstBroadcast = $event->auto_broadcast_sent_at === null;
                $result = $broadcastService->broadcastEventStart($event, false);

                if ($isFirstBroadcast) {
                    $event->update(['auto_broadcast_sent_at' => now()]);
                }

                $totalEvents++;
                $this->info("Event #{$event->id_event} ({$event->nama_event}): {$result['reminders_processed']} reminder diproses.");
            } catch (\Throwable $e) {
                Log::error('event:process-notifications error: ' . $e->getMessage(), [
                    'id_event' => $event->id_event,
                ]);
            }
        }

        if ($totalEvents === 0) {
            $this->info('Tidak ada notifikasi event yang perlu dikirim saat ini.');
        }

        return self::SUCCESS;
    }
}
