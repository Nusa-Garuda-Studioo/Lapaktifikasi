<?php

namespace App\Console\Commands;

use App\Services\AppCacheService;
use Illuminate\Console\Command;

class CacheWarmupCommand extends Command
{
    protected $signature = 'app:cache-warmup {--flush : Bersihkan cache aplikasi (DB 1) terlebih dahulu tanpa me-logout user}';

    protected $description = 'Memanaskan cache Redis untuk halaman publik terpanas (Landing, Katalog, Event, War Pool, News, Sitemap)';

    public function handle(AppCacheService $cacheService): int
    {
        if ($this->option('flush')) {
            $flush = $cacheService->flushAllPublic();
            $this->info('Cache publik dibersihkan (Session DB 2 & Queue DB 0 aman tidak tersentuh).');
            if ($flush['flushed_redis_cache_db']) {
                $this->line('  -> Redis DB 1 (cache) FLUSHDB berhasil.');
            }
        }

        $this->info('Memulai warmup cache Lapaktifikasi...');
        $result = $cacheService->warmup();

        foreach ($result['warmed'] as $section => $status) {
            $label = is_bool($status) ? ($status ? 'OK' : 'SKIP') : (string) $status;
            $this->line("  [{$section}] {$label}");
        }

        $this->info("Warmup selesai dalam {$result['elapsed_ms']} ms.");
        return self::SUCCESS;
    }
}
