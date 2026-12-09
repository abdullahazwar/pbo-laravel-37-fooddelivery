<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountDeletionService
{
    /**
     * Determine whether the user is involved in any in-flight order.
     */
    public function hasActiveOrders(User $user): bool
    {
        if ($user->isCustomer()) {
            return Order::where('customer_id', $user->id)
                ->whereIn('status', Order::ACTIVE_STATUSES)
                ->exists();
        }

        if ($user->isMerchant()) {
            $restaurantId = $user->restaurant?->id;

            return $restaurantId !== null
                && Order::where('restaurant_id', $restaurantId)
                    ->whereIn('status', Order::ACTIVE_STATUSES)
                    ->exists();
        }

        if ($user->isCourier()) {
            return Order::where('courier_id', $user->id)
                ->whereIn('status', Order::ACTIVE_STATUSES)
                ->exists();
        }

        return false;
    }

    /**
     * Permanently delete a user account after enforcing safety guards.
     *
     * @throws OrderException
     */
    public function deleteAccount(User $user): void
    {
        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            throw new OrderException('Tidak dapat menghapus akun Admin terakhir agar sistem tetap memiliki pengelola.');
        }

        if ($this->hasActiveOrders($user)) {
            throw new OrderException("Akun {$user->name} tidak dapat dihapus saat masih memiliki pesanan aktif yang sedang berjalan.");
        }

        DB::transaction(function () use ($user): void {
            $user->delete();
        });
    }
}
