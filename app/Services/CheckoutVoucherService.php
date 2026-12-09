<?php

namespace App\Services;

use App\Models\Voucher;
use Illuminate\Support\Collection;

class CheckoutVoucherService
{
    public function available(?int $storeId): Collection
    {
        return Voucher::query()
            ->select(['id_voucher', 'kode', 'minimal_transaksi', 'scope', 'id_toko'])
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('berlaku_dari')->orWhere('berlaku_dari', '<=', now()))
            ->where(fn ($query) => $query->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', now()))
            ->where(fn ($query) => $query->whereNull('kuota_total')->orWhereColumn('kuota_terpakai', '<', 'kuota_total'))
            ->where(function ($query) use ($storeId) {
                $query->where('scope', 'global');
                if ($storeId !== null) {
                    $query->orWhere(fn ($query) => $query->where('scope', 'toko_spesifik')->where('id_toko', $storeId));
                }
            })
            ->orderBy('minimal_transaksi')->orderBy('id_voucher')->limit(10)->get();
    }
}
