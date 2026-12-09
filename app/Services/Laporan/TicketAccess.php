<?php

namespace App\Services\Laporan;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TicketAccess
{
    public function scope(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        return $query->whereHas('pembelian', function (Builder $order) use ($user) {
            $order->whereHas('customer', fn (Builder $customer) => $customer->whereColumn('tbl_customer.user_id', 'tbl_laporan.user_id'));
            if ($user->isSeller()) {
                $order->whereHas('varianLayanan.tipeLayanan.produk.toko', fn (Builder $toko) => $toko->where('user_id', $user->id));
            } else {
                $order->where('tbl_laporan.user_id', $user->id);
            }
        });
    }

    public function canView(User $user, Laporan $ticket): bool
    {
        return $this->scope(Laporan::query(), $user)->whereKey($ticket->getKey())->exists();
    }

    public function canChangeStatus(User $user, Laporan $ticket, string $status): bool
    {
        return $this->canView($user, $ticket) && ($user->isAdmin() || ($user->isSeller() && $status === 'proses' && $ticket->status === 'pending'));
    }
}
