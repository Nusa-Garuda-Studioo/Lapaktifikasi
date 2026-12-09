<?php
namespace App\Policies;
use App\Enums\PembelianStatus;
use App\Models\Pembelian;
use App\Models\Review;
use App\Models\User;
class ReviewPolicy
{
    public function createFor(User $user, Pembelian $order): bool
    {
        return $order->status === PembelianStatus::SUCCESS && (int) $order->customer?->user_id === (int) $user->id;
    }
    public function reply(User $user, Review $review): bool
    {
        return $user->isSeller() && $review->toko()->where('user_id', $user->id)->exists();
    }
    public function hide(User $user, Review $review): bool
    {
        return $user->isAdmin();
    }
}
