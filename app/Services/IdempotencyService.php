<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class IdempotencyService
{
    /**
     * Ambil idempotency key yang dikirim via form (_idempotency_key) atau header (X-Idempotency-Key).
     */
    public function extractKey(Request $request): ?string
    {
        $raw = $request->input('_idempotency_key') ?? $request->header('X-Idempotency-Key');
        if (!is_string($raw)) {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9\-_]/', '', trim($raw));
        if (strlen($clean) < 8 || strlen($clean) > 80) {
            return null;
        }

        return $clean;
    }

    /**
     * Jalankan callback sekali saja per (scope, key) dengan proteksi Cache::lock.
     *
     * @template T
     * @param callable(): T $callback
     * @return array{replayed: bool, result: T}
     */
    public function execute(string $scope, ?string $key, callable $callback, int $ttlSeconds = 300, int $lockSeconds = 15): array
    {
        if ($key === null || $key === '') {
            return [
                'replayed' => false,
                'result' => $callback(),
            ];
        }

        $cacheKey = "idem:{$scope}:{$key}";
        $lockKey = "idem_lock:{$scope}:{$key}";

        $existing = Cache::get($cacheKey);
        if (is_array($existing) && array_key_exists('payload', $existing)) {
            return [
                'replayed' => true,
                'result' => $existing['payload'],
            ];
        }

        $lock = null;
        try {
            try {
                $lock = Cache::lock($lockKey, $lockSeconds);
                $lock->block(min(10, $lockSeconds));
            } catch (\Throwable $e) {
                Log::debug("Idempotency lock fallback for {$lockKey}: " . $e->getMessage());
            }

            $existingAfterLock = Cache::get($cacheKey);
            if (is_array($existingAfterLock) && array_key_exists('payload', $existingAfterLock)) {
                return [
                    'replayed' => true,
                    'result' => $existingAfterLock['payload'],
                ];
            }

            $result = $callback();

            Cache::put($cacheKey, ['payload' => $result], now()->addSeconds($ttlSeconds));

            return [
                'replayed' => false,
                'result' => $result,
            ];
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                }
            }
        }
    }

    /**
     * Kunci eksklusif sederhana untuk aksi non-idempotent (mis. toggle/broadcast/retry)
     * agar klik ganda dalam jendela singkat ditolak dengan aman.
     */
    public function acquireActionGuard(string $scope, string $identifier, int $seconds = 5): bool
    {
        return Cache::add("action_guard:{$scope}:{$identifier}", 1, now()->addSeconds($seconds));
    }
}
