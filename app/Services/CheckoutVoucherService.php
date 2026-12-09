<?php

namespace App\Services;

use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CheckoutVoucherService
{
    public function available(?int $storeId, ?int $customerId = null): Collection
    {
        $query = Voucher::query()
            ->select('*')
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('berlaku_dari')->orWhere('berlaku_dari', '<=', now()))
            ->where(fn ($query) => $query->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', now()->startOfDay()))
            ->where(fn ($query) => $query->whereNull('kuota_total')->orWhereColumn('kuota_terpakai', '<', 'kuota_total'))
            ->where(function ($query) use ($storeId) {
                $query->where('scope', 'global');
                if ($storeId !== null) {
                    $query->orWhere(fn ($query) => $query->where('scope', 'toko_spesifik')->where('id_toko', $storeId));
                }
            });

        if ($customerId !== null) {
            $query->whereNotExists(function ($sub) use ($customerId) {
                $sub->select(DB::raw(1))
                    ->from('tbl_voucher_klaim')
                    ->whereColumn('tbl_voucher_klaim.id_voucher', 'tbl_voucher.id_voucher')
                    ->where('tbl_voucher_klaim.id_customer', $customerId)
                    ->whereNotNull('tbl_voucher_klaim.id_pembelian');
            });
        }

        return $query->orderBy('minimal_transaksi')->orderBy('id_voucher')->limit(10)->get();
    }
}
