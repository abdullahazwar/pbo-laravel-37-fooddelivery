# AntarRasa — Aplikasi Web Food Delivery

**AntarRasa** adalah aplikasi web pesan-antar makanan (_food delivery_) berbasis **Laravel** dan **Pemrograman Berorientasi Objek (PBO)** yang menghubungkan 4 peran (**Pelanggan**, **Mitra Restoran**, **Kurir**, dan **Admin**) dengan dompet _escrow_ **AntarPay**, pelacakan _real-time_ via **SSE**, peta interaktif **Leaflet**, dan keamanan _webhook_ **HMAC-SHA256**.

---

## Fitur Inti

1. **Katalog & Restoran:** Pencarian _live_ restoran/menu, filter kategori, pemilih lokasi GPS/peta Leaflet, serta validasi status buka dan verifikasi restoran.
2. **Keranjang & Menu:** Keranjang berbasis sesi per restoran dengan sinkronisasi harga database, varian menu, batas kuantitas, dan promo voucher.
3. **Checkout, Escrow & Pembayaran:** Kalkulasi `subtotal + ongkir (Haversine) + biaya layanan - voucher`, mendukung **AntarPay (Escrow)**, **Payment Gateway** (QRIS, VA BCA, e-Wallet via HMAC-SHA256), dan **COD** (maks Rp 150.000).
4. **State Machine Pesanan:** Transisi status terkontrol oleh `OrderStateMachine`:
   `pending_payment -> waiting_merchant -> preparing -> driver_assigned -> on_delivery -> completed` (`cancelled` hanya pada status yang diizinkan).
5. **Dispatch Kurir & Live Tracking:** Toggle `Online`/`Offline`, tawaran prioritas, klaim order atomik (`lockForUpdate()`), pemancar GPS kurir, foto bukti jemput/antar, dan _in-app chat_.
6. **Backoffice Admin:** Grafik penjualan fleksibel (Harian/Mingguan/Bulanan), verifikasi/suspensi mitra & kurir, manajemen voucher, tarif/komisi, konfirmasi _escrow_, dan penyelesaian komplain.

---

## Tampilan & Alur Halaman (Desktop & Mobile)

### 1. Sesi Pelanggan (User)

- **Beranda & Katalog (`/`):** Hero pencarian lokasi & restoran, filter kategori, saldo **AntarPay**, dan daftar resto terverifikasi.
    - Desktop: `images/Dashboard-utama.png` | Mobile: `images/user-beranda-phone.png`
      ![Beranda Desktop](images/Dashboard-utama.png)
      ![Beranda Mobile](images/user-beranda-phone.png)

- **Etalase Menu Restoran (`/restaurants/{slug}`):** Profil resto, daftar menu per kategori, varian, dan tombol tambah ke keranjang.
    - Desktop: `images/Dashboard-Menu.png`
      ![Menu Restoran Desktop](images/Dashboard-Menu.png)

- **Dashboard Pelanggan (`/customer/dashboard`):** Ringkasan saldo **AntarPay**, _top-up_, mutasi saldo, dan pesanan aktif.
    - Desktop: `images/Dasboard-tampilan-user.png` | Mobile: `images/user-dasboard-phone1.png`
      ![Dashboard Pelanggan Desktop](images/Dasboard-tampilan-user.png)

- **Laci Keranjang (_Cart Drawer_):** Ringkasan item, ubah kuantitas, dan tombol lanjut ke checkout.
    - Desktop: `images/User-Keranjang-dekstop.png` | Mobile: `images/user-kerangjang-phone.png`
      ![Keranjang Desktop](images/User-Keranjang-dekstop.png)

- **Riwayat Pesanan (`/orders`):** Daftar pesanan aktif vs riwayat selesai/batal serta mutasi dompet.
    - Desktop: `images/User-Riwayat-Dekstop.png` | Mobile: `images/user-riwayat-phone.png`
      ![Riwayat Pesanan Desktop](images/User-Riwayat-Dekstop.png)

- **Pengaturan Pelanggan (`/settings`):** Ubah password dan metode pembayaran _default_.
    - Desktop: `images/User-pengaturan-desktop.png` | Mobile: `images/user-setting-phone.png`
      ![Pengaturan Pelanggan Desktop](images/User-pengaturan-desktop.png)

---

### 2. Sesi Mitra Restoran (Merchant)

- **Dashboard Mitra (`/merchant/dashboard`):** Status buka/tutup toko cepat, total pencairan saldo, form tarik dana, riwayat penarikan, dan mutasi _settlement_.
    - Desktop: `images/Mitra-dashboard-desktop.png` | Mobile: `images/mitra-dashboard-phone.png`
      ![Dashboard Mitra Desktop](images/Mitra-dashboard-desktop.png)

- **Antrean Pesanan Mitra (`/merchant/orders`):** Pemisahan pesanan baru (terima/tolak), pesanan diproses (siap diambil), dan riwayat transaksi.
    - Desktop: `images/Mitra-pesanan-desktop.png` | Mobile: `images/mitra-pesanan-phone.png`
      ![Pesanan Mitra Desktop](images/Mitra-pesanan-desktop.png)

- **Manajemen Menu (`/merchant/menus`):** Form tambah/edit menu (harga, kategori, stok, varian, foto) dan toggle ketersediaan stok.
    - Desktop: `images/Mitra-menu-desktop.png` | Mobile: `images/mitra-menu-phone.png`
      ![Menu Mitra Desktop](images/Mitra-menu-desktop.png)

- **Pengaturan Mitra (`/settings`):** Ubah password dan rekening penarikan _default_.
    - Desktop: `images/Mitra-pengaturan-desktop.png` | Mobile: `images/mitra-pengaturan-phone.png`
      ![Pengaturan Mitra Desktop](images/Mitra-pengaturan-desktop.png)

---

### 3. Sesi Kurir (Courier)

- **Dashboard Kurir (`/courier/dashboard`):** Toggle `Online`/`Offline`, info kendaraan & rating, saldo yang dapat ditarik, form penarikan, dan mutasi _ledger_ pendapatan.
    - Desktop: `images/Kurir-dashboard-desktop.png` | Mobile: `images/kurir-dashboard-phone.png`
      ![Dashboard Kurir Desktop](images/Kurir-dashboard-desktop.png)

- **Antrean Pesanan Kurir (`/courier/orders`):** Tawaran _dispatch_ prioritas, pengantaran aktif saya (navigasi & update progres/foto bukti), dan antrean terbuka siap diambil.
    - Desktop: `images/Kurir-pesanan-desktop.png` | Mobile: `images/kurir-pesanan-phone.png`
      ![Pesanan Kurir Desktop](images/Kurir-pesanan-desktop.png)

- **Pengaturan Kurir (`/settings`):** Ubah password dan rekening/e-wallet penarikan _default_.
    - Desktop: `images/Kurir-pengaturan-desktop.png` | Mobile: `images/kurir-pengaturan-phone.png`
      ![Pengaturan Kurir Desktop](images/Kurir-pengaturan-desktop.png)

---

### 4. Sesi Admin (Backoffice)

- **Dashboard Admin (`/admin/dashboard`):** Grafik penjualan fleksibel SVG (Per Hari/Minggu/Bulan dengan _click-to-focus_ 4 metrik), verifikasi/suspensi mitra & kurir, serta manajemen voucher.
    - Desktop: `images/Admin-dashboard-desktop.png` | Mobile: `images/admin-dashboard-phone.png`
      ![Dashboard Admin Desktop](images/Admin-dashboard-desktop.png)

- **Pantauan Seluruh Pesanan (`/admin/orders`):** Strip KPI order, filter/pencarian pesanan, dan kontrol pembatalan paksa (_dispute_).
    - Desktop: `images/Admin-pesanan-desktop.png` | Mobile: `images/admin-pesanan-phone.png`
      ![Pesanan Admin Desktop](images/Admin-pesanan-desktop.png)

- **Keluhan & Dana Tertahan (`/admin/complaints`):** Konfirmasi pelepasan dana _escrow_ tertahan, keputusan komplain pelanggan, dan jejak audit.
    - Desktop: `images/Admin-keluhan-desktop.png` | Mobile: `images/admin-keluhan-phone.png`
      ![Keluhan Admin Desktop](images/Admin-keluhan-desktop.png)

- **Pengaturan Platform Admin (`/settings`):** Ubah password serta konfigurasi tarif ongkir, komisi platform, dan timer _dispatch_.
    - Desktop: `images/Admin-pengaturan-desktop.png` | Mobile: `images/admin-pengaturan-phone.png`
      ![Pengaturan Admin Desktop](images/Admin-pengaturan-desktop.png)

---

## Pemetaan Pilar PBO (Pertemuan 1-14)

| Konsep PBO                           | Implementasi                                                                                                                                          | Lokasi File                                                                                                                     |
| ------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| **Class, Object, Property & Method** | Service & domain untuk state machine, kalkulator ongkir, pembayaran, dan order                                                                        | `app/Services/OrderService.php`, `app/Domain/Order/OrderStateMachine.php`, `app/Domain/Delivery/DistanceBasedFeeCalculator.php` |
| **Constructor (`__construct`)**      | Inisialisasi tarif ongkir, radius maksimal, biaya layanan, dan kode pembayaran                                                                        | `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Domain/Payment/AbstractPaymentMethod.php`                            |
| **Encapsulation**                    | Properti `private` (`$baseFee`, `$perKmFee`, `$maxRadiusKm`, `$serviceFee`) dengan _getter/setter_                                                    | `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Services/OrderService.php`                                           |
| **Inheritance & Polymorphism**       | `AbstractPaymentMethod` di-`extend` oleh `CashOnDeliveryPayment` & `PaymentGatewayPayment`                                                            | `app/Domain/Payment/AbstractPaymentMethod.php`, `CashOnDeliveryPayment.php`, `PaymentGatewayPayment.php`                        |
| **Abstraction & Interface**          | Kontrak di `app/Interfaces/` dan class `abstract` metode pembayaran                                                                                   | `app/Interfaces/PaymentMethodInterface.php`, `app/Interfaces/DeliveryFeeCalculatorInterface.php`                                |
| **Static, Final & Trait**            | Class `final`, method `static` (`OrderStateMachine`, `PaymentMethodFactory`), dan `Trait` format Rupiah                                               | `app/Domain/Order/OrderStateMachine.php`, `app/Domain/Payment/PaymentMethodFactory.php`, `app/Traits/FormatsRupiah.php`         |
| **Custom Exception Handling**        | Exception bisnis di `app/Exceptions/` dengan penanganan `try-catch`                                                                                   | `app/Exceptions/OrderException.php`, `InvalidOrderTransitionException.php`, `PaymentException.php`                              |
| **Relasi Database (Eloquent)**       | Relasi `hasOne`, `hasMany`, `belongsTo` antar tabel domain (`users`, `restaurants`, `menus`, `orders`, `payments`, `wallets`, `disputes`, `vouchers`) | `app/Models/*.php`, `database/migrations/*`                                                                                     |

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

### Akun Demo Seeder

| Peran              | Email                    | Kata Sandi |
| ------------------ | ------------------------ | ---------- |
| **Pelanggan**      | `pelanggan@foodapp.test` | `password` |
| **Mitra Restoran** | `resto@foodapp.test`     | `password` |
| **Kurir**          | `kurir@foodapp.test`     | `password` |
| **Admin**          | `admin@foodapp.test`     | `password` |

```bash
php artisan test
```
