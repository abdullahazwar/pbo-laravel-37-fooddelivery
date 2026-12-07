<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::updateOrCreate(
            ['email' => 'admin@foodapp.test'],
            [
                'name' => 'Admin Sistem',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'phone' => '081200000001',
                'address' => 'Jl. Ahmad Yani No. 1, Pusat Kota',
                'latitude' => -5.3971400,
                'longitude' => 105.2667900,
                'is_online' => true,
                'is_verified' => true,
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'pelanggan@foodapp.test'],
            [
                'name' => 'Raka Pratama',
                'password' => $password,
                'role' => User::ROLE_CUSTOMER,
                'phone' => '081234567890',
                'address' => 'Jl. Ahmad Yani No. 12, Pringsewu',
                'latitude' => -5.3971400,
                'longitude' => 105.2667900,
                'is_online' => false,
                'is_verified' => true,
            ]
        );

        $courier = User::updateOrCreate(
            ['email' => 'kurir@foodapp.test'],
            [
                'name' => 'Budi Santoso',
                'password' => $password,
                'role' => User::ROLE_COURIER,
                'phone' => '081298765432',
                'address' => 'Jl. Sudirman No. 45',
                'latitude' => -5.3991000,
                'longitude' => 105.2681000,
                'is_online' => true,
                'is_verified' => true,
            ]
        );

        $merchantPrimary = User::updateOrCreate(
            ['email' => 'resto@foodapp.test'],
            [
                'name' => 'Ibu Sari (Warung Geprek)',
                'password' => $password,
                'role' => User::ROLE_MERCHANT,
                'phone' => '081311223344',
                'address' => 'Jl. Ahmad Yani No. 88',
                'latitude' => -5.3885000,
                'longitude' => 105.2632000,
                'is_online' => true,
                'is_verified' => true,
            ]
        );

        $restaurantsData = [
            [
                'owner' => $merchantPrimary,
                'name' => 'Warung Geprek Mantap',
                'category' => 'Ayam & Bebek',
                'description' => 'Ayam geprek renyah dengan sambal bawang ulek dadakan dan level pedas pilihan.',
                'address' => 'Jl. Ahmad Yani No. 88',
                'phone' => '081311223344',
                'latitude' => -5.3885000,
                'longitude' => 105.2632000,
                'cover_image' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.8,
                'open_time' => '09:00',
                'close_time' => '22:00',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Paket Ayam Geprek Original',
                        'description' => 'Nasi hangat + ayam geprek krispi + sambal bawang + lalapan segar.',
                        'price' => 22000,
                        'category' => 'Paket Hemat',
                        'image' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=600&q=80',
                        'options' => ['Level Pedas' => ['Level 1', 'Level 3', 'Level 5 (+Rp2.000)']],
                    ],
                    [
                        'name' => 'Ayam Geprek Mozzarella',
                        'description' => 'Ayam geprek leleh dengan keju mozzarella premium panggang.',
                        'price' => 28000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1562967914-608f82629710?auto=format&fit=crop&w=600&q=80',
                        'options' => ['Level Pedas' => ['Sedang', 'Pedas']],
                    ],
                    [
                        'name' => 'Bebek Goreng Sambal Ijo',
                        'description' => 'Bebek ungkep bumbu rempah goreng garing dengan sambal cabai hijau.',
                        'price' => 35000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Es Teh Manis Jumbo',
                        'description' => 'Teh melati segar dingin ukuran jumbo.',
                        'price' => 6000,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
            [
                'owner_email' => 'kopisenja@foodapp.test',
                'owner_name' => 'Dimas Barista',
                'name' => 'Kedai Kopi Senja',
                'category' => 'Minuman & Kopi',
                'description' => 'Kopi susu gula aren khas Nusantara, matcha latte, dan pastry hangat.',
                'address' => 'Jl. Sudirman No. 21',
                'phone' => '081322334455',
                'latitude' => -5.3921000,
                'longitude' => 105.2695000,
                'cover_image' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.9,
                'open_time' => '07:30',
                'close_time' => '23:00',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Es Kopi Susu Gula Aren',
                        'description' => 'Espresso arabika pilihan, susu segar, dan gula aren organik.',
                        'price' => 18000,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=600&q=80',
                        'options' => ['Gula' => ['Normal', 'Less Sugar']],
                    ],
                    [
                        'name' => 'Matcha Oat Latte',
                        'description' => 'Matcha Uji Jepang autentik berpadu dengan susu oat creamy.',
                        'price' => 24000,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Croissant Butter Hangat',
                        'description' => 'Pastry renyah berlapis mentega Prancis, dipanggang setiap pagi.',
                        'price' => 19000,
                        'category' => 'Camilan',
                        'image' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
            [
                'owner_email' => 'baksosolo@foodapp.test',
                'owner_name' => 'Pak Kumis',
                'name' => 'Bakso Solo Pak Kumis',
                'category' => 'Mie & Bakso',
                'description' => 'Bakso urat daging sapi asli dengan kuah kaldu gurih dan mie ayam jamur.',
                'address' => 'Jl. Kartini No. 54',
                'phone' => '081333445566',
                'latitude' => -5.4102000,
                'longitude' => 105.2740000,
                'cover_image' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.6,
                'open_time' => '10:00',
                'close_time' => '21:00',
                'is_open' => false,
                'menus' => [
                    [
                        'name' => 'Bakso Urat Komplit',
                        'description' => 'Bakso urat besar + 3 bakso halus + tahu bakso + mie kuning & bihun.',
                        'price' => 25000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Mie Ayam Jamur Pangsit',
                        'description' => 'Mie kenyal buatan sendiri dengan topping ayam jamur manis gurih.',
                        'price' => 20000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1555126634-323283e090fa?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
            [
                'owner_email' => 'padang@foodapp.test',
                'owner_name' => 'Uda Rahman',
                'name' => 'RM Padang Minang Raya',
                'category' => 'Nasi & Lauk',
                'description' => 'Masakan Padang otentik: rendang empuk, ayam pop, dan gulai tunjang.',
                'address' => 'Jl. Diponegoro No. 17',
                'phone' => '081344556677',
                'latitude' => -5.3940000,
                'longitude' => 105.2580000,
                'cover_image' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.9,
                'open_time' => '08:00',
                'close_time' => '22:00',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Nasi Rendang Sapi Komplit',
                        'description' => 'Nasi putih pulen + rendang daging sapi + daun singkong + sambal ijo.',
                        'price' => 30000,
                        'category' => 'Paket Hemat',
                        'image' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Nasi Ayam Bakar Padang',
                        'description' => 'Ayam bakar bumbu santan rempah khas Minang lengkap dengan kuah gulai.',
                        'price' => 27000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Es Jeruk Peras Murni',
                        'description' => 'Perasan jeruk manis segar tanpa pemanis buatan.',
                        'price' => 9000,
                        'category' => 'Minuman',
                        'image' => 'https://images.unsplash.com/photo-1613478223719-2ab802602423?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
            [
                'owner_email' => 'martabak@foodapp.test',
                'owner_name' => 'Kang Asep',
                'name' => 'Martabak & Dimsum 99',
                'category' => 'Camilan',
                'description' => 'Camilan sore & malam favorit: martabak manis wisman dan dimsum ayam udang.',
                'address' => 'Jl. Merdeka No. 99',
                'phone' => '081355667788',
                'latitude' => -5.4025000,
                'longitude' => 105.2610000,
                'cover_image' => 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.7,
                'open_time' => '14:00',
                'close_time' => '23:30',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Dimsum Ayam Udang (Isi 6)',
                        'description' => 'Dimsum kukus lembut dengan saus mentai & chili oil.',
                        'price' => 24000,
                        'category' => 'Camilan',
                        'image' => 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Martabak Coklat Keju Kacang',
                        'description' => 'Adonan lembut bersarang, mentega harum, topping melimpah.',
                        'price' => 38000,
                        'category' => 'Camilan',
                        'image' => 'https://images.unsplash.com/photo-1565299543923-37dd37887442?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
            [
                'owner_email' => 'salad@foodapp.test',
                'owner_name' => 'Nadia Kitchen',
                'name' => 'GreenBowl Healthy Kitchen',
                'category' => 'Makanan Sehat',
                'description' => 'Salad segar, poke bowl rendah kalori, dan cold-pressed juice harian.',
                'address' => 'Jl. Teuku Umar No. 30',
                'phone' => '081366778899',
                'latitude' => -5.3905000,
                'longitude' => 105.2720000,
                'cover_image' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=80',
                'rating' => 4.8,
                'open_time' => '08:00',
                'close_time' => '20:00',
                'is_open' => true,
                'menus' => [
                    [
                        'name' => 'Grilled Chicken Caesar Bowl',
                        'description' => 'Dada ayam panggang herb, romaine organik, telur rebus, dressing caesar ringan.',
                        'price' => 34000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=600&q=80',
                    ],
                    [
                        'name' => 'Berry Smoothie Bowl',
                        'description' => 'Smoothie stroberi pisang dengan granola panggang & chia seeds.',
                        'price' => 29000,
                        'category' => 'Makanan Utama',
                        'image' => 'https://images.unsplash.com/photo-1511690743698-d9d85f2fbf38?auto=format&fit=crop&w=600&q=80',
                    ],
                ],
            ],
        ];

        $firstRestaurant = null;
        $firstMenu = null;

        foreach ($restaurantsData as $data) {
            $owner = $data['owner'] ?? User::updateOrCreate(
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
                ]
            );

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

            if (! $firstRestaurant) {
                $firstRestaurant = $restaurant;
            }

            foreach ($data['menus'] as $menuData) {
                $menu = Menu::updateOrCreate(
                    ['restaurant_id' => $restaurant->id, 'name' => $menuData['name']],
                    [
                        'description' => $menuData['description'],
                        'price' => $menuData['price'],
                        'category' => $menuData['category'],
                        'image' => $menuData['image'],
                        'is_available' => true,
                        'options' => $menuData['options'] ?? null,
                    ]
                );

                if (! $firstMenu) {
                    $firstMenu = $menu;
                }
            }
        }

        // Sample active order for demo customer so Active Order Banner is immediately visible
        if ($firstRestaurant && $firstMenu && ! Order::where('order_code', 'ORD-9021')->exists()) {
            $order = Order::create([
                'order_code' => 'ORD-9021',
                'customer_id' => $customer->id,
                'restaurant_id' => $firstRestaurant->id,
                'courier_id' => null,
                'subtotal' => 44000,
                'delivery_fee' => 5000,
                'service_fee' => 2000,
                'total_price' => 51000,
                'delivery_address' => 'Jl. Ahmad Yani No. 12, Pringsewu',
                'delivery_lat' => -5.3971400,
                'delivery_lng' => 105.2667900,
                'recipient_phone' => '081234567890',
                'notes' => 'Sambal dipisah, tidak pakai kol.',
                'status' => Order::STATUS_PREPARING,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'menu_id' => $firstMenu->id,
                'menu_name' => $firstMenu->name,
                'quantity' => 2,
                'unit_price' => $firstMenu->price,
                'notes' => 'Level 3',
            ]);

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => 'qris',
                'amount' => 51000,
                'status' => Payment::STATUS_PAID,
                'gateway_reference' => 'GW-DEMO-9021',
                'paid_at' => now()->subMinutes(8),
            ]);
        }
    }
}
