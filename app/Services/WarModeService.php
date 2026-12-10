<?php

namespace App\Services;

use App\Models\EventPromo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class WarModeService
{
    private static ?bool $hasColumn = null;

    public static function resetSchemaCache(): void
    {
        self::$hasColumn = null;
    }

    public function isActive(): bool
    {
        $resolver = function (): bool {
            if (!Schema::hasTable('tbl_event_promo')) {
                return false;
            }

            if (app()->runningUnitTests()) {
                $hasCol = Schema::hasColumn('tbl_event_promo', 'war_mode_enabled');
            } else {
                if (self::$hasColumn === null) {
                    self::$hasColumn = Schema::hasColumn('tbl_event_promo', 'war_mode_enabled');
                }
                $hasCol = self::$hasColumn;
            }

            if (!$hasCol) {
                return false;
            }

            $now = now();
            $candidates = EventPromo::where('is_active', true)
                ->where(function ($q) use ($now) {
                    $q->where('war_mode_enabled', true)
                        ->orWhere(function ($wq) use ($now) {
                            $wq->where('mulai_pada', '>=', $now->copy()->subHours(2))
                                ->where('mulai_pada', '<=', $now->copy()->addHours(2));
                        });
                })
                ->get();

            foreach ($candidates as $event) {
                if ($event->isInWarWindow()) {
                    return true;
                }
            }

            return false;
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return (bool) Cache::remember('war_mode_active_flag', 5, $resolver);
    }
}
