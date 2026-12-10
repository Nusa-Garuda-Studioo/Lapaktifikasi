<?php

namespace App\Observers;

use App\Models\CustomerTier;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\EventReminder;
use App\Models\Laporan;
use App\Models\LaporanPesan;
use App\Models\MitraIndustri;
use App\Models\MutasiSaldo;
use App\Models\News;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\ProdukModel;
use App\Models\Review;
use App\Models\SettingKomisi;
use App\Models\SettingWebsite;
use App\Models\StokAkun;
use App\Models\Testimoni;
use App\Models\TipeLayanan;
use App\Models\Toko;
use App\Models\VarianLayanan;
use App\Models\Voucher;
use App\Models\VoucherKlaim;
use App\Services\AppCacheService;
use Illuminate\Database\Eloquent\Model;

/**
 * Observer invalidasi cache terpusat (O(1) Versioned Namespace INCR di Redis).
 * Menjamin seluruh halaman & API publik langsung fresh saat data berubah tanpa KEYS *.
 */
class CacheInvalidationObserver
{
    public function saved(Model $model): void
    {
        $this->invalidateFor($model);
    }

    public function deleted(Model $model): void
    {
        $this->invalidateFor($model);
    }

    public function restored(Model $model): void
    {
        $this->invalidateFor($model);
    }

    /**
     * @return array<int, string>
     */
    public static function domainsFor(Model $model): array
    {
        return match (true) {
            $model instanceof Produk,
            $model instanceof ProdukModel => [
                AppCacheService::DOMAIN_CATALOG,
                AppCacheService::DOMAIN_LANDING,
                AppCacheService::DOMAIN_SITEMAP,
                AppCacheService::DOMAIN_SHOPS,
            ],
            $model instanceof TipeLayanan,
            $model instanceof VarianLayanan => [
                AppCacheService::DOMAIN_CATALOG,
                AppCacheService::DOMAIN_LANDING,
            ],
            $model instanceof StokAkun => [
                AppCacheService::DOMAIN_CATALOG,
                AppCacheService::DOMAIN_EVENTS,
            ],
            $model instanceof Toko => [
                AppCacheService::DOMAIN_SHOPS,
                AppCacheService::DOMAIN_CATALOG,
                AppCacheService::DOMAIN_LANDING,
                AppCacheService::DOMAIN_SITEMAP,
            ],
            $model instanceof Review => [
                AppCacheService::DOMAIN_SHOPS,
                AppCacheService::DOMAIN_CATALOG,
            ],
            $model instanceof EventPromo,
            $model instanceof EventItem,
            $model instanceof EventReminder => [
                AppCacheService::DOMAIN_EVENTS,
                AppCacheService::DOMAIN_LANDING,
                AppCacheService::DOMAIN_CATALOG,
            ],
            $model instanceof Voucher,
            $model instanceof VoucherKlaim => [
                AppCacheService::DOMAIN_EVENTS,
            ],
            $model instanceof News => [
                AppCacheService::DOMAIN_NEWS,
                AppCacheService::DOMAIN_LANDING,
                AppCacheService::DOMAIN_SITEMAP,
            ],
            $model instanceof MitraIndustri,
            $model instanceof Testimoni => [
                AppCacheService::DOMAIN_LANDING,
            ],
            $model instanceof SettingWebsite,
            $model instanceof SettingKomisi,
            $model instanceof CustomerTier => [
                AppCacheService::DOMAIN_SETTINGS,
                AppCacheService::DOMAIN_LANDING,
            ],
            $model instanceof Pembelian => [
                AppCacheService::DOMAIN_DASHBOARD,
                AppCacheService::DOMAIN_CATALOG,
                AppCacheService::DOMAIN_EVENTS,
            ],
            $model instanceof Pembayaran,
            $model instanceof MutasiSaldo,
            $model instanceof Laporan,
            $model instanceof LaporanPesan => [
                AppCacheService::DOMAIN_DASHBOARD,
            ],
            default => [],
        };
    }

    private function invalidateFor(Model $model): void
    {
        $domains = self::domainsFor($model);
        if (!empty($domains)) {
            app(AppCacheService::class)->bump($domains);
        }
    }
}
