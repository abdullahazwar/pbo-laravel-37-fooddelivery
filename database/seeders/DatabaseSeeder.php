<?php

namespace Database\Seeders;

use App\Interfaces\WalletLedgerInterface;
use App\Models\Menu;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Wallet;
use App\Services\PlatformConfigService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');
        /** @var WalletLedgerInterface $walletService */
        $walletService = app(WalletLedgerInterface::class);
        /** @var PlatformConfigService $configService */
        $configService = app(PlatformConfigService::class);

        // Initialize System Escrow & Revenue Wallets + Platform Settings
        $walletService->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);
        $walletService->getOrCreateSystemWallet(Wallet::SYSTEM_REVENUE);

        $configService->updateSettings([
            'base_fee' => 4000,
            'per_km_fee' => 2500,
            'max_radius_km' => 15.0,
            'service_fee' => 2000,
            'merchant_commission_percent' => 15,
            'driver_commission_percent' => 10,
            'merchant_accept_timeout_sec' => 180,
            'driver_offer_timeout_sec' => 45,
        ]);

        // 1. 1 Admin Account
        $admin = User::updateOrCreate(
            ['email' => 'admin@foodapp.test'],
            [
                'name' => 'Admin Backoffice',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'phone' => '081200000001',
                'address' => 'Jl. Ahmad Yani No. 1, Pusat Kota',
                'latitude' => -5.3971400,
                'longitude' => 105.2667900,
                'is_online' => true,
                'is_verified' => true,
                'is_suspended' => false,
            ]
        );
        $walletService->getOrCreateUserWallet($admin);

        // 2. 2 User (Customer) Accounts with initial AntarPay Top-Up
        $customersData = [
            [
                'email' => 'pelanggan@foodapp.test',
                'name' => 'Raka Pratama',
                'phone' => '081234567890',
                'address' => 'Jl. Ahmad Yani No. 12, Pringsewu',
                'latitude' => -5.3971400,
                'longitude' => 105.2667900,
                'initial_balance' => 250000,
            ],
            [
                'email' => 'pelanggan2@foodapp.test',
                'name' => 'Sinta Maharani',
                'phone' => '081234567891',
                'address' => 'Jl. Sudirman No. 19, Pringsewu',
                'latitude' => -5.3945000,
                'longitude' => 105.2682000,
                'initial_balance' => 250000,
            ],
        ];

        foreach ($customersData as $cData) {
            $cust = User::updateOrCreate(
                ['email' => $cData['email']],
                [
                    'name' => $cData['name'],
                    'password' => $password,
                    'role' => User::ROLE_CUSTOMER,
                    'phone' => $cData['phone'],
                    'address' => $cData['address'],
                    'latitude' => $cData['latitude'],
                    'longitude' => $cData['longitude'],
                    'is_online' => false,
                    'is_verified' => true,
                    'is_suspended' => false,
                ]
            );
            $wallet = $walletService->getOrCreateUserWallet($cust);
            if ($wallet->balance === 0 && $wallet->ledgers()->count() === 0) {
                $walletService->topUp($cust, $cData['initial_balance'], 'Saldo awal demo AntarPay Pelanggan');
            }
        }

        // 3. 3 Courier (Driver) Accounts at graduated distances for dispatch & re-dispatch testing
        $couriersData = [
            [
                'email' => 'kurir@foodapp.test',
                'name' => 'Budi Santoso',
                'phone' => '081298765431',
                'address' => 'Pos Kurir Ahmad Yani',
                'latitude' => -5.3895000, // Closest to Warung Geprek Mantap
                'longitude' => 105.2638000,
                'vehicle_plate' => 'BE 4521 AR',
                'is_online' => true,
            ],
            [
                'email' => 'kurir2@foodapp.test',
                'name' => 'Andi Saputra',
                'phone' => '081298765432',
                'address' => 'Pos Kurir Sudirman',
                'latitude' => -5.3940000, // Second nearest online courier for automatic re-dispatch
                'longitude' => 105.2675000,
                'vehicle_plate' => 'BE 7782 XY',
                'is_online' => true,
            ],
            [
                'email' => 'kurir3@foodapp.test',
                'name' => 'Eko Prasetyo',
                'phone' => '081298765433',
                'address' => 'Pos Kurir Kartini',
                'latitude' => -5.4012000, // Third courier
                'longitude' => 105.2705000,
                'vehicle_plate' => 'BE 9012 ZZ',
                'is_online' => false,
            ],
        ];

        foreach ($couriersData as $dData) {
            $courier = User::updateOrCreate(
                ['email' => $dData['email']],
                [
                    'name' => $dData['name'],
                    'password' => $password,
                    'role' => User::ROLE_COURIER,
                    'phone' => $dData['phone'],
                    'address' => $dData['address'],
                    'latitude' => $dData['latitude'],
                    'longitude' => $dData['longitude'],
                    'vehicle_plate' => $dData['vehicle_plate'],
                    'rating' => 4.90,
                    'is_online' => $dData['is_online'],
                    'is_verified' => true,
                    'is_suspended' => false,
                    'last_gps_at' => $dData['is_online'] ? now() : null,
                ]
            );
            $walletService->getOrCreateUserWallet($courier);
        }

        // 4. 2 Merchant Owners & 2 Verified Restaurants with Menus, Stock & Variants
        $restaurantsData = [
            [
                'owner_email' => 'resto@foodapp.test',
                'owner_name' => 'Ibu Sari (Warung Geprek)',
                'name' => 'Warung Geprek Mantap',
                'category' => 'Ayam & Bebek',
                'description' => 'Ayam geprek renyah dengan sambal bawang ulek dadakan, kuah kaldu gurih, dan level pedas pilihan.',
                'address' => 'Jl. Ahmad Yani No. 88',
                'phone' => '081311223344',
                'latitude' => -5.3885000,
                'longitude' => 105.2632000,
                'cover_image' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.85,
                'open_time' => '08:00',
                'close_time' => '22:00',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Paket Ayam Geprek Original',
                        'description' => 'Nasi hangat + ayam geprek krispi + sambal bawang + lalapan segar.',
                        'price' => 22000,
                        'stock' => 40,
                        'category' => 'Paket Hemat',
                        'image' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=600&q=80',
                        'options' => [
                            'Level Pedas' => ['Level 1', 'Level 3', 'Level 5 (+Rp2.000)'],
                            'Bagian Ayam' => ['Dada', 'Paha Atas'],
                        ],
                    ],
                    [
                        'name' => 'Ayam Geprek Mozzarella',
                        'description' => 'Ayam geprek leleh dengan keju mozzarella premium panggang.',
                        'price' => 28000,
                        'stock' => 25,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=600&q=80',
                        'options' => ['Level Pedas' => ['Sedang', 'Pedas (+Rp2.000)']],
                    ],
                    [
                        'name' => 'Bebek Goreng Sambal Ijo',
                        'description' => 'Bebek ungkep bumbu rempah goreng garing dengan sambal cabai hijau.',
                        'price' => 35000,
                        'stock' => 15,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Es Teh Manis Jumbo',
                        'description' => 'Teh melati segar dingin ukuran jumbo.',
                        'price' => 6000,
                        'stock' => 60,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
            [
                'owner_email' => 'kopisenja@foodapp.test',
                'owner_name' => 'Dimas Barista (Kopi Senja)',
                'name' => 'Kedai Kopi Senja',
                'category' => 'Minuman & Kopi',
                'description' => 'Kopi susu gula aren khas Nusantara, matcha latte, dan dimsum ayam hangat.',
                'address' => 'Jl. Sudirman No. 21',
                'phone' => '081322334455',
                'latitude' => -5.3921000,
                'longitude' => 105.2695000,
                'cover_image' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.90,
                'open_time' => '07:30',
                'close_time' => '23:00',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Es Kopi Susu Gula Aren',
                        'description' => 'Espresso arabika pilihan, susu segar, dan gula aren organik.',
                        'price' => 18000,
                        'stock' => 50,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=600&q=80',
                        'options' => [
                            'Takaran Gula' => ['Normal', 'Less Sugar'],
                            'Ukuran Cup' => ['Reguler', 'Large (+Rp4.000)'],
                        ],
                    ],
                    [
                        'name' => 'Matcha Oat Latte',
                        'description' => 'Matcha Uji Jepang autentik berpadu dengan susu oat creamy.',
                        'price' => 24000,
                        'stock' => 30,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Croissant Ayam Keju Hangat',
                        'description' => 'Pastry renyah berlapis mentega dengan isian daging ayam asap & keju.',
                        'price' => 22000,
                        'stock' => 20,
                        'category' => 'Camilan',
                        'image' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
        ];

        foreach ($restaurantsData as $data) {
            $owner = User::updateOrCreate(
                ['email' => $data['owner_email']],
                [
                    'name' => $data['owner_name'],
                    'password' => $password,
                    'role' => User::ROLE_MERCHANT,
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'is_online' => true,
                    'is_verified' => true,
                    'is_suspended' => false,
                ]
            );
            $walletService->getOrCreateUserWallet($owner);

            $restaurant = Restaurant::updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'user_id' => $owner->id,
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'address' => $data['address'],
                    'phone' => $data['phone'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'cover_image' => $data['cover_image'],
                    'rating' => $data['rating'],
                    'open_time' => $data['open_time'],
                    'close_time' => $data['close_time'],
                    'is_open' => $data['is_open'],
                    'is_verified' => true,
                ]
            );

            foreach ($data['menus'] as $menuData) {
                Menu::updateOrCreate(
                    ['restaurant_id' => $restaurant->id, 'name' => $menuData['name']],
                    [
                        'description' => $menuData['description'],
                        'price' => $menuData['price'],
                        'stock' => $menuData['stock'],
                        'category' => $menuData['category'],
                        'image' => $menuData['image'],
                        'is_available' => $menuData['stock'] > 0,
                        'options' => $menuData['options'] ?? null,
                    ]
                );
            }
        }

        // 5. Promo Vouchers
        Voucher::updateOrCreate(
            ['code' => 'HEMAT10'],
            [
                'title' => 'Diskon Kuliner 10% s/d Rp15.000',
                'discount_type' => Voucher::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'max_discount' => 15000,
                'min_order' => 25000,
                'quota' => 200,
                'is_active' => true,
            ]
        );

        Voucher::updateOrCreate(
            ['code' => 'POTONG5K'],
            [
                'title' => 'Potongan Langsung Rp5.000',
                'discount_type' => Voucher::TYPE_FIXED,
                'discount_value' => 5000,
                'max_discount' => null,
                'min_order' => 20000,
                'quota' => 100,
                'is_active' => true,
            ]
        );
    }
}
