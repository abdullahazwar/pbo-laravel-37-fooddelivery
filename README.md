# AntarRasa — Aplikasi Web Food Delivery

**AntarRasa** adalah aplikasi web pesan-antar makanan (_food delivery_) berbasis **Laravel** dan **Pemrograman Berorientasi Objek (PBO)** yang menghubungkan 4 peran (**Pelanggan**, **Mitra Restoran**, **Kurir**, dan **Admin**) dengan dompet _escrow_ **AntarPay**, pelacakan _real-time_ via **SSE**, peta interaktif **Leaflet**, portal **Blog & Pendaftaran Mitra**, serta keamanan _webhook_ **HMAC-SHA256**.

---

## Fitur Inti

1. **Katalog, Blog & Autentikasi Terpisah:** Pencarian _live_ restoran/menu, filter kategori, pemilih lokasi GPS/peta Leaflet, validasi status buka/verifikasi restoran, halaman **Blog AntarRasa** (`/blog`), serta autentikasi _split-panel_ terpisah untuk pelanggan (`/login`, `/register`) dan mitra (`/daftar-mitra`).
2. **Keranjang & Menu:** Keranjang berbasis sesi per restoran dengan sinkronisasi harga database, varian menu, batas kuantitas, dan promo voucher.
3. **Checkout, Escrow & Pembayaran:** Kalkulasi `subtotal + ongkir (Haversine) + biaya layanan - voucher`, mendukung **AntarPay (Escrow)**, **Payment Gateway** (QRIS, VA BCA, e-Wallet via HMAC-SHA256), dan **COD** (maks Rp 150.000).
4. **State Machine Pesanan:** Transisi status terkontrol oleh `OrderStateMachine`:
   `pending_payment -> waiting_merchant -> preparing -> driver_assigned -> on_delivery -> completed` (`cancelled` hanya pada status yang diizinkan).
5. **Dispatch Kurir & Live Tracking:** Toggle `Online`/`Offline`, tawaran prioritas, klaim order atomik (`lockForUpdate()`), pemancar GPS kurir, foto bukti jemput/antar, dan _in-app chat_.
6. **Backoffice Admin:** Grafik penjualan fleksibel SVG (Harian/Mingguan/Bulanan) & audit _double-entry ledger_, pantauan pesanan, penyelesaian keluhan & dana _escrow_, manajemen mitra/kurir/voucher/tarif (`/admin/mitra`), serta manajemen reset password & hapus akun (`/admin/passwords`).

---

## Tampilan & Alur Halaman (Desktop & Mobile)

### 1. Halaman Publik & Autentikasi

- **Beranda & Katalog (`/`):** Hero pencarian lokasi & restoran, koleksi pilihan & kategori kuliner, saldo **AntarPay** (saat login), dan daftar resto terverifikasi.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Dashboard-utama.png" alt="Beranda Desktop" width="620" /> | <img src="images/user-beranda-phone.png" alt="Beranda Mobile" width="210" /> |

- **Blog AntarRasa (`/blog`):** Portal informasi keunggulan platform, panduan cara pesan, artikel kuliner, FAQ, dan tautan pendaftaran mitra kurir/restoran.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Blog-desktop.png" alt="Blog AntarRasa Desktop" width="620" /> | <img src="images/blog-phone.png" alt="Blog AntarRasa Mobile" width="210" /> |

- **Masuk Akun (`/login`):** Halaman login _split-panel_ untuk seluruh peran (Pelanggan, Mitra Restoran, Kurir, Admin) dengan navigasi cepat pendaftaran.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Auth-login-desktop.png" alt="Login Desktop" width="620" /> | <img src="images/auth-login-phone.png" alt="Login Mobile" width="210" /> |

- **Daftar Mitra Kurir & Restoran (`/daftar-mitra`):** Formulir pendaftaran mitra terpisah untuk **Mitra Kurir** (plat kendaraan) dan **Mitra Restoran** (profil & kategori usaha).

| Desktop | Mobile |
| --- | --- |
| <img src="images/Auth-daftar-mitra-desktop.png" alt="Daftar Mitra Desktop" width="620" /> | <img src="images/auth-daftar-mitra-phone.png" alt="Daftar Mitra Mobile" width="210" /> |

---

### 2. Sesi Pelanggan (User)

- **Etalase Menu Restoran (`/restaurants/{slug}`):** Profil resto, jarak & estimasi ongkir, daftar menu per kategori, pilihan varian, dan tombol tambah ke keranjang.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Dashboard-Menu.png" alt="Menu Restoran Desktop" width="620" /> | <img src="images/user-menu-phone.png" alt="Menu Restoran Mobile" width="210" /> |

- **Laci Keranjang (_Cart Drawer_):** Ringkasan item, ubah kuantitas, estimasi ongkir & biaya layanan, serta tombol lanjut ke pembayaran.

| Desktop | Mobile |
| --- | --- |
| <img src="images/User-Keranjang-dekstop.png" alt="Keranjang Desktop" width="620" /> | <img src="images/user-kerangjang-phone.png" alt="Keranjang Mobile" width="210" /> |

- **Dashboard Pelanggan (`/customer/dashboard`):** Ringkasan mutasi saldo **AntarPay**, pintasan pesan makanan, dan status pesanan aktif.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Dasboard-tampilan-user.png" alt="Dashboard Pelanggan Desktop" width="620" /> | <img src="images/user-dasboard-phone1.png" alt="Dashboard Pelanggan Mobile" width="210" /> |

- **Riwayat Pesanan (`/orders`):** Daftar pesanan aktif vs riwayat selesai/batal beserta detail pembayaran & pelacakan.

| Desktop | Mobile |
| --- | --- |
| <img src="images/User-Riwayat-Dekstop.png" alt="Riwayat Pesanan Desktop" width="620" /> | <img src="images/user-riwayat-phone.png" alt="Riwayat Pesanan Mobile" width="210" /> |

- **Pengaturan Pelanggan (`/settings`):** Ganti password, metode pembayaran _default_ (AntarPay, QRIS, VA, GoPay, OVO, COD), hapus akun, dan keluar sesi.

| Desktop | Mobile |
| --- | --- |
| <img src="images/User-pengaturan-desktop.png" alt="Pengaturan Pelanggan Desktop" width="620" /> | <img src="images/user-setting-phone.png" alt="Pengaturan Pelanggan Mobile" width="210" /> |

---

### 3. Sesi Mitra Restoran (Merchant)

- **Dashboard Mitra (`/merchant/dashboard`):** Status buka/tutup toko cepat, total pencairan saldo, form tarik dana, riwayat penarikan, dan mutasi _settlement_.

| Desktop | Mobile  |
| --- | --- |
| <img src="images/Mitra-dashboard-desktop.png" alt="Dashboard Mitra Desktop" width="620" /> | <img src="images/mitra-dashboard-phone.png" alt="Dashboard Mitra Mobile" width="210" /> |

- **Antrean Pesanan Mitra (`/merchant/orders`):** Pemisahan pesanan baru (terima/tolak), pesanan diproses (siap diambil), dan riwayat transaksi.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Mitra-pesanan-desktop.png" alt="Pesanan Mitra Desktop" width="620" /> | <img src="images/mitra-pesanan-phone.png" alt="Pesanan Mitra Mobile" width="210" /> |

- **Manajemen Menu (`/merchant/menus`):** Form tambah/edit menu (harga, kategori, stok, varian, foto) dan toggle ketersediaan stok.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Mitra-menu-desktop.png" alt="Menu Mitra Desktop" width="620" /> | <img src="images/mitra-menu-phone.png" alt="Menu Mitra Mobile" width="210" /> |

- **Pengaturan Mitra (`/settings`):** Ganti password, rekening penarikan _default_, hapus akun, dan keluar sesi.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Mitra-pengaturan-desktop.png" alt="Pengaturan Mitra Desktop" width="620" /> | <img src="images/mitra-pengaturan-phone.png" alt="Pengaturan Mitra Mobile" width="210" /> |

---

### 4. Sesi Kurir (Courier)

- **Dashboard Kurir (`/courier/dashboard`):** Toggle `Online`/`Offline`, info kendaraan & rating, saldo yang dapat ditarik, form penarikan, dan mutasi _ledger_ pendapatan.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Kurir-dashboard-desktop.png" alt="Dashboard Kurir Desktop" width="620" /> | <img src="images/kurir-dashboard-phone.png" alt="Dashboard Kurir Mobile" width="210" /> |

- **Antrean Pesanan Kurir (`/courier/orders`):** Tawaran _dispatch_ prioritas, pengantaran aktif saya (navigasi & update progres/foto bukti), dan antrean terbuka siap diambil.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Kurir-pesanan-desktop.png" alt="Pesanan Kurir Desktop" width="620" /> | <img src="images/kurir-pesanan-phone.png" alt="Pesanan Kurir Mobile" width="210" /> |

- **Pengaturan Kurir (`/settings`):** Ganti password, rekening/e-wallet penarikan _default_, hapus akun, dan keluar sesi.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Kurir-pengaturan-desktop.png" alt="Pengaturan Kurir Desktop" width="620" /> | <img src="images/kurir-pengaturan-phone.png" alt="Pengaturan Kurir Mobile" width="210" /> |

---

### 5. Sesi Admin (Backoffice)

- **Dashboard Admin (`/admin/dashboard`):** Grafik penjualan fleksibel SVG (Per Hari/Minggu/Bulan dengan _click-to-focus_ 4 metrik: GMV, Penjualan Restoran, Ongkir & Tip Kurir, Pendapatan Platform) serta audit _double-entry ledger_ keuangan terbaru.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Admin-dashboard-desktop.png" alt="Dashboard Admin Desktop" width="620" /> | <img src="images/admin-dashboard-phone.png" alt="Dashboard Admin Mobile" width="210" /> |

- **Pantauan Seluruh Pesanan (`/admin/orders`):** Strip KPI order, filter/pencarian pesanan, dan kontrol pembatalan paksa (_dispute_).

| Desktop | Mobile |
| --- | --- |
| <img src="images/Admin-pesanan-desktop.png" alt="Pesanan Admin Desktop" width="620" /> | <img src="images/admin-pesanan-phone.png" alt="Pesanan Admin Mobile" width="210" /> |

- **Keluhan & Dana Tertahan (`/admin/complaints`):** Konfirmasi pelepasan dana _escrow_ tertahan, keputusan komplain pelanggan, dan jejak audit.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Admin-keluhan-desktop.png" alt="Keluhan Admin Desktop" width="620" /> | <img src="images/admin-keluhan-phone.png" alt="Keluhan Admin Mobile" width="210" /> |

- **Manajemen Mitra & Promo (`/admin/mitra`):** Verifikasi/suspensi/hapus mitra restoran & kurir, manajemen voucher promo & diskon, serta konfigurasi tarif ongkir, komisi platform, dan timer _dispatch_.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Admin-mitra-desktop.png" alt="Mitra & Promo Admin Desktop" width="620" /> | <img src="images/admin-mitra-phone.png" alt="Mitra & Promo Admin Mobile" width="210" /> |

- **Manajemen Password Akun (`/admin/passwords`):** Reset kata sandi (lupa password) dan penghapusan akun untuk Pelanggan, Mitra Restoran, dan Kurir.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Admin-password-desktop.png" alt="Manajemen Password Admin Desktop" width="620" /> | <img src="images/admin-password-phone.png" alt="Manajemen Password Admin Mobile" width="210" /> |

- **Pengaturan Akun Admin (`/settings`):** Pembaruan kata sandi akun admin dan keluar sesi aman.

| Desktop | Mobile |
| --- | --- |
| <img src="images/Admin-pengaturan-desktop.png" alt="Pengaturan Admin Desktop" width="620" /> | <img src="images/admin-pengaturan-phone.png" alt="Pengaturan Admin Mobile" width="210" /> |

---

## Pemetaan Pilar PBO (Pertemuan 1-14)

| Konsep PBO                           | Implementasi                                                                                                                                                              | Lokasi File                                                                                                                                      |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Class, Object, Property & Method** | Service & domain untuk order, state machine, ongkir, _escrow_, _dispatch_, analitik, dan penghapusan akun                                                                 | `app/Services/OrderService.php`, `EscrowWalletService.php`, `DispatchService.php`, `AccountDeletionService.php`, `AdminAnalyticsService.php`     |
| **Constructor (`__construct`)**      | Inisialisasi tarif ongkir, radius maksimal, biaya layanan, kode pembayaran, dan _dependency injection_ service                                                            | `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Domain/Payment/AbstractPaymentMethod.php`, `app/Services/OrderService.php`            |
| **Encapsulation**                    | Properti `private`/`protected` (`$baseFee`, `$perKmFee`, `$maxRadiusKm`, `$serviceFee`, `$code`) dengan _getter/setter_ tervalidasi                                       | `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Domain/Payment/AbstractPaymentMethod.php`, `app/Services/OrderService.php`            |
| **Inheritance & Polymorphism**       | `AbstractPaymentMethod` di-`extend` oleh 3 _child class_ (`CashOnDeliveryPayment`, `PaymentGatewayPayment`, `WalletEscrowPayment`) dengan _method overriding_             | `app/Domain/Payment/AbstractPaymentMethod.php`, `CashOnDeliveryPayment.php`, `PaymentGatewayPayment.php`, `WalletEscrowPayment.php`              |
| **Abstraction & Interface**          | Kontrak antarmuka di `app/Interfaces/` dan class `abstract` metode pembayaran                                                                                             | `app/Interfaces/PaymentMethodInterface.php`, `DeliveryFeeCalculatorInterface.php`, `WalletLedgerInterface.php`                                   |
| **Static, Final & Trait**            | Class `final`, method `static` (`OrderStateMachine`, `PaymentMethodFactory`, `RoleMenu`), serta `Trait` format Rupiah & log aktivitas pesanan                             | `app/Domain/Order/OrderStateMachine.php`, `PaymentMethodFactory.php`, `app/Traits/FormatsRupiah.php`, `app/Traits/LogsOrderActivity.php`         |
| **Custom Exception Handling**        | Exception bisnis di `app/Exceptions/` dengan penanganan `try-catch`                                                                                                       | `app/Exceptions/OrderException.php`, `InvalidOrderTransitionException.php`, `PaymentException.php`, `InsufficientBalanceException.php`, `DispatchException.php`, `RestaurantUnavailableException.php` |
| **Relasi Database (Eloquent)**       | Relasi `hasOne`, `hasMany`, `belongsTo` antar tabel domain (`users`, `restaurants`, `menus`, `orders`, `payments`, `wallets`, `wallet_ledgers`, `disputes`, `vouchers`)   | `app/Models/*.php`, `database/migrations/*`                                                                                                      |

---

## Instalasi & Pengujian Lokal

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### Akun Admin & Seeding

Kredensial admin **tidak di-hardcode** di repositori publik. Atur variabel berikut di `.env` (atau **Railway Variables**) sebelum menjalankan seeder:

```env
ADMIN_NAME="Admin Backoffice"
ADMIN_EMAIL=admin@domain-anda.com
ADMIN_PASSWORD=kata-sandi-kuat-anda
# Opsional untuk pengujian lokal (kosongkan di produksi):
DEMO_USER_PASSWORD=
```

```bash
# Seed khusus akun Admin (aman untuk produksi)
php artisan db:seed --class=AdminSeeder --force

# Seed lengkap (termasuk resto, menu, voucher & akun demo)
php artisan db:seed --force

# Jalankan test
php artisan test
```

---

## Teknologi & Database

- **PHP:** `^8.3` (runtime terpasang & Docker base image: **PHP 8.4** / `8.4.27`)
- **Framework:** **Laravel 13** (`laravel/framework: ^13.17`, terpasang **v13.45.0**)
- **Database:** **SQLite**
- **Frontend & Real-Time:** Laravel Blade, Tailwind CSS v4 (`^4.0.0`), Vite (`^8.0.0`), Leaflet, dan Server-Sent Events (SSE)

---

- **Nama:** Abdullah Azwar Anas
- **NIM:** 2025606601032
