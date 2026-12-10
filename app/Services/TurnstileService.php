<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileService
{
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.enabled', false)
            && !empty(config('services.turnstile.site_key'))
            && !empty(config('services.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        return config('services.turnstile.site_key') ?: null;
    }

    /**
     * Verifikasi token Cloudflare Turnstile dengan timeout ketat 3 detik.
     *
     * @return array{ok: bool, error_codes: array<int, string>, message: string}
     */
    public function verify(?string $token, Request $request): array
    {
        if (!$this->isEnabled()) {
            return [
                'ok' => true,
                'error_codes' => [],
                'message' => 'Turnstile disabled.',
            ];
        }

        $cleanToken = trim((string) $token);
        if ($cleanToken === '') {
            return [
                'ok' => false,
                'error_codes' => ['missing-input-response'],
                'message' => 'Verifikasi keamanan Cloudflare Turnstile wajib diselesaikan sebelum klaim.',
            ];
        }

        try {
            $response = Http::asForm()
                ->timeout(3)
                ->connectTimeout(2)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => (string) config('services.turnstile.secret_key'),
                    'response' => $cleanToken,
                    'remoteip' => WarDropService::resolveClientIp($request),
                ]);

            if (!$response->successful()) {
                Log::warning('Turnstile siteverify HTTP non-200', [
                    'status' => $response->status(),
                ]);

                return [
                    'ok' => false,
                    'error_codes' => ['http-' . $response->status()],
                    'message' => 'Gagal memverifikasi keamanan. Silakan coba klik lagi.',
                ];
            }

            $data = $response->json();
            if (!empty($data['success'])) {
                return [
                    'ok' => true,
                    'error_codes' => [],
                    'message' => 'Verified.',
                ];
            }

            return [
                'ok' => false,
                'error_codes' => is_array($data['error-codes'] ?? null) ? $data['error-codes'] : ['verification-failed'],
                'message' => 'Verifikasi manusia tidak valid atau sudah kedaluwarsa. Muat ulang challenge lalu klik lagi.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Turnstile siteverify exception: ' . $e->getMessage());

            return [
                'ok' => false,
                'error_codes' => ['network-exception'],
                'message' => 'Koneksi verifikasi keamanan sedang sibuk. Silakan klik sekali lagi.',
            ];
        }
    }
}
