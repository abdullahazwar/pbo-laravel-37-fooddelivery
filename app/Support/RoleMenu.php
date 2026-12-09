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
     * Build ordered navigation items for the authenticated user's role on PC.
     *
     * @return array<int, array{key: string, label: string, short_label: string, url: ?string, anchor: ?string, icon_key: string, badge?: string, action?: string}>
     */
    public static function items(User $user): array
    {
        $dashboardRoute = self::dashboardRouteName($user);
        $dashboardUrl = route($dashboardRoute);
        $balance = self::balanceFor($user);

        $dashboardItem = [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'short_label' => 'Dashboard',
            'url' => $dashboardUrl,
            'anchor' => null,
            'icon_key' => 'dashboard',
        ];

        $settingsItem = [
            'key' => 'settings',
            'label' => 'Pengaturan',
            'short_label' => 'Pengaturan',
            'url' => route('settings.edit'),
            'anchor' => null,
            'icon_key' => 'settings',
        ];

        if ($user->isCustomer()) {
            return [
                $dashboardItem,
                [
                    'key' => 'cart',
                    'label' => 'Keranjang',
                    'short_label' => 'Keranjang',
                    'url' => null,
                    'anchor' => null,
                    'icon_key' => 'cart',
                    'action' => 'open-cart',
                ],
                [
                    'key' => 'history',
                    'label' => 'Riwayat',
                    'short_label' => 'Riwayat',
                    'url' => route('orders.index'),
                    'anchor' => null,
                    'icon_key' => 'history',
                ],
                $settingsItem,
            ];
        }

        if ($user->isMerchant()) {
            return [
                $dashboardItem,
                [
                    'key' => 'pesanan',
                    'label' => 'Pesanan',
                    'short_label' => 'Pesanan',
                    'url' => route('merchant.orders'),
                    'anchor' => null,
                    'icon_key' => 'orders',
                ],
                [
                    'key' => 'menu',
                    'label' => 'Menu',
                    'short_label' => 'Menu',
                    'url' => route('merchant.menus'),
                    'anchor' => null,
                    'icon_key' => 'menu',
                ],
                $settingsItem,
            ];
        }

        if ($user->isCourier()) {
            return [
                $dashboardItem,
                [
                    'key' => 'pesanan',
                    'label' => 'Pesanan',
                    'short_label' => 'Pesanan',
                    'url' => route('courier.orders'),
                    'anchor' => null,
                    'icon_key' => 'orders',
                ],
                $settingsItem,
            ];
        }

        return [
            $dashboardItem,
            [
                'key' => 'pesanan',
                'label' => 'Pesanan',
                'short_label' => 'Pesanan',
                'url' => route('admin.orders'),
                'anchor' => null,
                'icon_key' => 'orders',
            ],
            [
                'key' => 'keluhan',
                'label' => 'Keluhan',
                'short_label' => 'Keluhan',
                'url' => route('admin.complaints'),
                'anchor' => null,
                'icon_key' => 'complaints',
            ],
            [
                'key' => 'mitra',
                'label' => 'Mitra & Promo',
                'short_label' => 'Mitra',
                'url' => route('admin.partners'),
                'anchor' => null,
                'icon_key' => 'partners',
            ],
            [
                'key' => 'passwords',
                'label' => 'Password Akun',
                'short_label' => 'Password',
                'url' => route('admin.passwords'),
                'anchor' => null,
                'icon_key' => 'lock',
            ],
            $settingsItem,
        ];
    }

    /**
     * Build mobile bottom navigation items tailored to each role.
     *
     * @return array<int, array{key: string, label: string, url: ?string, anchor: ?string, icon_key: string, action?: string}>
     */
    public static function mobileItems(User $user): array
    {
        if ($user->isCustomer()) {
            return [
                [
                    'key' => 'home',
                    'label' => 'Beranda',
                    'url' => route('home'),
                    'anchor' => null,
                    'icon_key' => 'home',
                ],
                [
                    'key' => 'dashboard',
                    'label' => 'Dashboard',
                    'url' => route('customer.dashboard'),
                    'anchor' => null,
                    'icon_key' => 'dashboard',
                ],
                [
                    'key' => 'cart',
                    'label' => 'Keranjang',
                    'url' => null,
                    'anchor' => null,
                    'icon_key' => 'cart',
                    'action' => 'open-cart',
                ],
                [
                    'key' => 'history',
                    'label' => 'Riwayat',
                    'url' => route('orders.index'),
                    'anchor' => null,
                    'icon_key' => 'history',
                ],
                [
                    'key' => 'settings',
                    'label' => 'Pengaturan',
                    'url' => route('settings.edit'),
                    'anchor' => null,
                    'icon_key' => 'settings',
                ],
            ];
        }

        if ($user->isMerchant()) {
            return [
                [
                    'key' => 'dashboard',
                    'label' => 'Dashboard',
                    'url' => route('merchant.dashboard'),
                    'anchor' => null,
                    'icon_key' => 'dashboard',
                ],
                [
                    'key' => 'pesanan',
                    'label' => 'Pesanan',
                    'url' => route('merchant.orders'),
                    'anchor' => null,
                    'icon_key' => 'orders',
                ],
                [
                    'key' => 'menu',
                    'label' => 'Menu',
                    'url' => route('merchant.menus'),
                    'anchor' => null,
                    'icon_key' => 'menu',
                ],
                [
                    'key' => 'settings',
                    'label' => 'Pengaturan',
                    'url' => route('settings.edit'),
                    'anchor' => null,
                    'icon_key' => 'settings',
                ],
            ];
        }

        if ($user->isCourier()) {
            return [
                [
                    'key' => 'dashboard',
                    'label' => 'Dashboard',
                    'url' => route('courier.dashboard'),
                    'anchor' => null,
                    'icon_key' => 'dashboard',
                ],
                [
                    'key' => 'pesanan',
                    'label' => 'Pesanan',
                    'url' => route('courier.orders'),
                    'anchor' => null,
                    'icon_key' => 'orders',
                ],
                [
                    'key' => 'settings',
                    'label' => 'Pengaturan',
                    'url' => route('settings.edit'),
                    'anchor' => null,
                    'icon_key' => 'settings',
                ],
            ];
        }

        return [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'url' => route('admin.dashboard'),
                'anchor' => null,
                'icon_key' => 'dashboard',
            ],
            [
                'key' => 'pesanan',
                'label' => 'Pesanan',
                'url' => route('admin.orders'),
                'anchor' => null,
                'icon_key' => 'orders',
            ],
            [
                'key' => 'keluhan',
                'label' => 'Keluhan',
                'url' => route('admin.complaints'),
                'anchor' => null,
                'icon_key' => 'complaints',
            ],
            [
                'key' => 'mitra',
                'label' => 'Mitra',
                'url' => route('admin.partners'),
                'anchor' => null,
                'icon_key' => 'partners',
            ],
            [
                'key' => 'passwords',
                'label' => 'Password',
                'url' => route('admin.passwords'),
                'anchor' => null,
                'icon_key' => 'lock',
            ],
            [
                'key' => 'settings',
                'label' => 'Pengaturan',
                'url' => route('settings.edit'),
                'anchor' => null,
                'icon_key' => 'settings',
            ],
        ];
    }
}
