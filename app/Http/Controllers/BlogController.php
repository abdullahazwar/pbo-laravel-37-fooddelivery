<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $daftarQuery = $request->query('daftar');
        $defaultPartnerRole = match ($daftarQuery) {
            'mitra', 'merchant' => 'merchant',
            'kurir', 'courier' => 'courier',
            default => old('role') === 'merchant' ? 'merchant' : 'courier',
        };

        $stats = [
            'restaurants' => Restaurant::where('is_verified', true)->count(),
            'menus' => Menu::where('is_available', true)->count(),
            'couriers' => User::where('role', User::ROLE_COURIER)->where('is_suspended', false)->count(),
            'categories' => count(Restaurant::CATEGORIES),
        ];

        $articles = [
            [
                'id' => 'umkm-kuliner',
                'category' => 'Mitra Restoran',
                'badge_class' => 'bg-red-50 text-gofood-red',
                'date' => '10 Desember 2026',
                'read_time' => '4 menit baca',
                'title' => 'Cara Mitra Restoran Naikkan Pesanan Harian Lewat Pengaturan Menu & Jam Buka',
                'excerpt' => 'Foto menu yang jelas, stok yang selalu diperbarui, dan respons pesanan cepat membuat resto lebih sering muncul di rekomendasi pelanggan.',
                'image' => 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=900&q=80',
                'body' => [
                    'Di ekosistem AntarRasa, pelanggan memilih restoran dalam hitungan detik berdasarkan foto menu, rating, dan kepastian status buka-tutup toko.',
                    'Mitra restoran yang rutin memperbarui ketersediaan stok harian dan menambahkan varian rasa atau level pedas cenderung mendapatkan nilai keranjang (average order value) lebih tinggi.',
                    'Melalui Dasbor Mitra Restoran, Anda dapat mengatur jam operasional, menerima pesanan masuk, memantau status penjemputan kurir, hingga mencairkan saldo pendapatan langsung ke rekening bank.',
                ],
            ],
            [
                'id' => 'kisah-kurir',
                'category' => 'Mitra Kurir',
                'badge_class' => 'bg-[#E8F5E9] text-gofood-green-dark',
                'date' => '8 Desember 2026',
                'read_time' => '3 menit baca',
                'title' => 'Fleksibel & Transparan: Alur Kerja Mitra Kurir AntarRasa dengan Pelacakan GPS',
                'excerpt' => 'Aktifkan status Online kapan saja, terima penawaran order terdekat secara otomatis, dan pantau ongkir plus tip pelanggan secara real-time.',
                'image' => 'https://images.unsplash.com/photo-1526367790999-0150786686a2?auto=format&fit=crop&w=900&q=80',
                'body' => [
                    'Sistem dispatch otomatis AntarRasa mencocokkan pesanan yang siap dijemput dengan Mitra Kurir aktif terdekat dari lokasi restoran.',
                    'Setiap tahapan pengantaran—mulai dari tiba di resto, ambil pesanan, hingga serah terima ke pelanggan—tercatat rapi dengan estimasi rute yang jelas.',
                    'Pendapatan ongkir dan tip dari pelanggan langsung masuk ke saldo dompet kurir setelah pengantaran selesai, lengkap dengan riwayat penarikan dana yang transparan.',
                ],
            ],
            [
                'id' => 'pembayaran-aman',
                'category' => 'Panduan Pelanggan',
                'badge_class' => 'bg-amber-50 text-amber-800',
                'date' => '5 Desember 2026',
                'read_time' => '3 menit baca',
                'title' => 'Bayar Makin Praktis: Memilih AntarPay, QRIS, atau COD Sesuai Kebutuhanmu',
                'excerpt' => 'Semua transaksi digital dilindungi sistem escrow agar dana tetap aman hingga makanan tiba di tanganmu dalam kondisi terbaik.',
                'image' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80',
                'body' => [
                    'AntarRasa mendukung berbagai metode pembayaran populer mulai dari Saldo AntarPay, QRIS, Virtual Account, hingga bayar di tempat (COD).',
                    'Untuk pembayaran non-tunai, dana ditahan sementara di sistem escrow hingga pesanan selesai diantar. Jika pesanan dibatalkan resto atau melewati batas waktu, dana otomatis kembali ke dompet pelanggan.',
                    'Anda juga bisa memasang voucher promo di keranjang serta memberikan rating terpisah untuk kualitas makanan restoran dan keramahan kurir.',
                ],
            ],
        ];

        return view('blog.index', [
            'stats' => $stats,
            'articles' => $articles,
            'categories' => Restaurant::CATEGORIES,
            'defaultPartnerRole' => $defaultPartnerRole,
        ]);
    }
}
