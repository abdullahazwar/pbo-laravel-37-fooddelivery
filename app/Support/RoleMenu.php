<?php

namespace App\Support;

use App\Models\User;
use App\Models\Wallet;

class RoleMenu
{
    public static function roleLabel(User $user): string
    {
        return match ($user->role) {
            User::ROLE_COURIER => 'Kurir',
            User::ROLE_MERCHANT => 'Restoran',
            User::ROLE_ADMIN => 'Admin',
            default => 'Pelanggan',
        };
    }

    public static function balanceFor(User $user): int
    {
        if ($user->isAdmin()) {
            return (int) (Wallet::where('system_key', Wallet::SYSTEM_REVENUE)->value('balance') ?? 0);
        }

        return (int) ($user->wallet?->balance ?? 0);
    }

    public static function dashboardRouteName(User $user): string
    {
        return match ($user->role) {
            User::ROLE_COURIER => 'courier.dashboard',
            User::ROLE_MERCHANT => 'merchant.dashboard',
            User::ROLE_ADMIN => 'admin.dashboard',
            default => 'customer.dashboard',
        };
    }

    /**
     * Build the 3 ordered navigation items for the authenticated user's role on PC:
     * 1. Dashboard (includes Total Balance & Active Orders)
     * 2. Riwayat (for Customer, merged Orders + History) / Pesanan (for other roles)
     * 3. Pengaturan (Password, Default Payment, and Logout)
     *
     * @return array<int, array{key: string, label: string, short_label: string, url: string, anchor: ?string, icon: string, badge?: string}>
     */
    public static function items(User $user): array
    {
        $dashboardRoute = self::dashboardRouteName($user);
        $dashboardUrl = route($dashboardRoute);
        $balance = self::balanceFor($user);

        $ordersItem = $user->isCustomer()
            ? [
                'key' => 'history',
                'label' => 'Riwayat',
                'short_label' => 'Riwayat',
                'url' => route('orders.index'),
                'anchor' => null,
                'icon_key' => 'history',
            ]
            : [
                'key' => 'orders',
                'label' => 'Pesanan',
                'short_label' => 'Pesanan',
                'url' => $dashboardUrl.'#pesanan',
                'anchor' => 'pesanan',
                'icon_key' => 'orders',
            ];

        return [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'short_label' => 'Dashboard',
                'url' => $dashboardUrl,
                'anchor' => null,
                'icon_key' => 'dashboard',
                'badge' => 'Rp '.number_format($balance, 0, ',', '.'),
            ],
            $ordersItem,
            [
                'key' => 'settings',
                'label' => 'Pengaturan',
                'short_label' => 'Pengaturan',
                'url' => route('settings.edit'),
                'anchor' => null,
                'icon_key' => 'settings',
            ],
        ];
    }
}
