<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;

use App\Models\BeliProdukModel;
use App\Models\Pembelian;
use App\Models\Review;
use App\Models\News;
use App\Models\SettingWebsite;
use App\Observers\BeliProdukObserver;
use App\Observers\PembelianObserver;
use App\Observers\ReviewObserver;
use App\Policies\PembelianPolicy;
use App\Policies\NewsPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $webPushAutoload = app_path('Packages/WebPush/autoload.php');
        if (file_exists($webPushAutoload)) {
            require_once $webPushAutoload;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Model Observers
        if (class_exists(BeliProdukModel::class) && class_exists(BeliProdukObserver::class)) {
            BeliProdukModel::observe(BeliProdukObserver::class);
        }
        if (class_exists(Pembelian::class) && class_exists(PembelianObserver::class)) {
            Pembelian::observe(PembelianObserver::class);
        }
        if (class_exists(Review::class) && class_exists(ReviewObserver::class)) {
            Review::observe(ReviewObserver::class);
        }

        // Centralized Redis Versioned Cache Invalidation Observer
        $cacheObserver = \App\Observers\CacheInvalidationObserver::class;
        $observedModels = [
            \App\Models\Produk::class,
            \App\Models\ProdukModel::class,
            \App\Models\TipeLayanan::class,
            \App\Models\VarianLayanan::class,
            \App\Models\StokAkun::class,
            \App\Models\Toko::class,
            \App\Models\Review::class,
            \App\Models\EventPromo::class,
            \App\Models\EventItem::class,
            \App\Models\EventReminder::class,
            \App\Models\Voucher::class,
            \App\Models\VoucherKlaim::class,
            \App\Models\News::class,
            \App\Models\MitraIndustri::class,
            \App\Models\Testimoni::class,
            \App\Models\SettingWebsite::class,
            \App\Models\SettingKomisi::class,
            \App\Models\CustomerTier::class,
            \App\Models\Pembelian::class,
            \App\Models\Pembayaran::class,
            \App\Models\MutasiSaldo::class,
            \App\Models\Laporan::class,
            \App\Models\LaporanPesan::class,
        ];
        foreach ($observedModels as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::observe($cacheObserver);
            }
        }

        // Model Policies
        if (class_exists(Pembelian::class) && class_exists(PembelianPolicy::class)) {
            Gate::policy(Pembelian::class, PembelianPolicy::class);
        }
        Gate::policy(Review::class, \App\Policies\ReviewPolicy::class);
        if (class_exists(News::class) && class_exists(NewsPolicy::class)) {
            Gate::policy(News::class, NewsPolicy::class);
        }

        // Event Listeners
        Event::listen(Registered::class, SendEmailVerificationNotification::class);

        // Rate Limiters
        $this->configureRateLimiting();

        // Global Site Settings (Cached via Redis / Cache Store to eliminate per-request DB queries)
        try {
            if (!app()->runningInConsole()) {
                $websiteSettings = SettingWebsite::getCached();
                if ($websiteSettings) {
                    View::share('websiteSettings', $websiteSettings);
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback during migration, testing or console commands
        }
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        $clientIp = static fn (Request $request): string => \App\Services\WarDropService::resolveClientIp($request);

        RateLimiter::for('api', function (Request $request) use ($clientIp) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $clientIp($request));
        });

        RateLimiter::for('auth_rate_limit', function (Request $request) use ($clientIp) {
            // Kombinasi IP + email/username agar ramah pendaftar baru di jaringan WiFi/CGNAT saat H-0 event
            $identity = strtolower(trim((string) ($request->input('email') ?: $request->input('username') ?: '')));
            $key = $identity !== '' ? ($clientIp($request) . '|' . $identity) : $clientIp($request);
            return Limit::perMinute(10)->by($key)->response(function () {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Terlalu banyak percobaan autentikasi. Silakan tunggu 1 menit.',
                    'errors' => []
                ], 429);
            });
        });

        RateLimiter::for('checkout_rate_limit', function (Request $request) use ($clientIp) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $clientIp($request))->response(function () use ($request) {
                $msg = 'Terlalu banyak permintaan transaksi dalam waktu singkat. Silakan tunggu sebentar lalu coba lagi.';
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $msg,
                        'errors' => []
                    ], 429);
                }

                return redirect()->back()->with('error', $msg);
            });
        });

        RateLimiter::for('war_claim', function (Request $request) use ($clientIp) {
            $ip = $clientIp($request);
            $userId = $request->user()?->id;
            $responseCallback = static function () {
                return response()->json([
                    'ok' => false,
                    'status' => 'rate_limited',
                    'message' => 'Permintaan terlalu cepat. Tunggu beberapa detik sebelum mencoba lagi.',
                ], 429);
            };

            $limits = [
                Limit::perMinutes(1, 30)->by('war_ip_min:' . $ip)->response($responseCallback),
                Limit::perSecond(25, 10)->by('war_ip_10s:' . $ip)->response($responseCallback),
            ];
            if ($userId) {
                $limits[] = Limit::perSecond(2, 10)->by('war_user_10s:' . $userId)->response($responseCallback);
            }

            return $limits;
        });

        RateLimiter::for('war_token', function (Request $request) use ($clientIp) {
            $key = $request->user()?->id ? ('war_tok_u:' . $request->user()->id) : ('war_tok_ip:' . $clientIp($request));
            return Limit::perSecond(4, 10)->by($key)->response(function () {
                return response()->json([
                    'ok' => false,
                    'status' => 'rate_limited',
                    'message' => 'Terlalu banyak permintaan token drop. Tunggu beberapa detik.',
                ], 429);
            });
        });

        RateLimiter::for('war_status', function (Request $request) use ($clientIp) {
            return Limit::perMinute(45)->by('war_stat:' . $clientIp($request));
        });

        RateLimiter::for('webhook_rate_limit', function (Request $request) use ($clientIp) {
            return Limit::perMinute(120)->by($clientIp($request));
        });

        RateLimiter::for('limit_login', function (Request $request) use ($clientIp) {
            $identity = strtolower(trim((string) ($request->input('email') ?: $request->input('username') ?: '')));
            $key = $identity !== '' ? ('login:' . $clientIp($request) . '|' . $identity) : ('login:' . $clientIp($request));
            return Limit::perMinute(8)->by($key);
        });
    }
}
