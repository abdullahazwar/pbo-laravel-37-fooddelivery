# AntarRasa - Aplikasi Web Food Delivery (Laravel & PBO)

**AntarRasa** adalah aplikasi web pesan-antar makanan (*food delivery*) berbasis **Laravel** yang menghubungkan empat peran pengguna (**Pelanggan**, **Mitra Restoran**, **Kurir**, dan **Admin**) dalam satu alur transaksi terpadu dengan arsitektur **Pemrograman Berorientasi Objek (PBO)** yang bersih, *state machine* pesanan yang terkontrol, serta keamanan pembayaran berbasis **HMAC-SHA256**.

---

## Fitur Utama (Sesuai PRD)

1. **Katalog & Restoran (Merchant):** Pencarian *live* restoran dan menu, filter kategori/ongkir/rating/status buka, pembaruan lokasi pengguna, serta validasi status toko (`is_open`, `is_verified`, dan jam operasional) sebelum pemesanan.
2. **Manajemen Menu:** CRUD menu lengkap oleh Mitra Restoran (tambah, edit, toggle stok `is_available`, hapus) dengan validasi kategori dan unggah foto maupun URL aman (`http`/`https`).
3. **Keranjang & Pesanan (Order):** Keranjang berbasis sesi per satu restoran, sinkronisasi harga langsung dari database, batas kuantitas per item, serta kalkulasi total otomatis (`subtotal + ongkir jarak Haversine + biaya layanan`).
4. **Kurir & Dispatch:** Toggle status `Online`/`Offline`, klaim p![image](images/image-2026-12-09T07-13-36-769Z.png)esanan secara atomik dengan penguncian database agar bebas *race condition*, pembatasan tugas aktif kurir, dan pembaruan progres pengantaran lengkap dengan rute penjemputan/pengantaran.
5. **State Machine Pesanan:** Validasi transisi status berurutan melalui `OrderStateMachine`:
   `pending_payment -> waiting_merchant -> preparing -> driver_assigned -> on_delivery -> completed` (serta pembatalan terkontrol ke `cancelled` hanya pada status yang diizinkan).
6. **Pembayaran (COD vs Payment Gateway):** Dukungan **Bayar di Tempat (COD)** dengan batas transaksi Rp 150.000 (lunas otomatis saat pengantaran selesai) serta **Payment Gateway** (QRIS, VA BCA, GoPay, OVO/DANA/ShopeePay) dengan verifikasi *webhook* HMAC-SHA256 dan status *refund* otomatis bila pesanan dibatalkan setelah lunas.

---

## Tangkapan Layar & Penjelasan Alur Aplikasi

Berikut adalah dokumentasi visual alur utama aplikasi secara berurutan dari sisi Pelanggan hingga Admin (*End-to-End User Flow*):

### 1. Halaman Depan / Katalog Restoran

![Halaman Depan dan Katalog Restoran](docs/screenshots/01-home-catalog.png)

- **Fungsi Utama Halaman:** Pelanggan dapat menelusuri katalog restoran terverifikasi, menyaring berdasarkan kategori/rating/ongkir/status buka, mengubah alamat pengiriman (*geolocation* atau manual), serta memantau pesanan aktif langsung dari banner pelacakan.
- **Alur Logika & Keterkaitan Backend/PBO:** `HomeController@index` dan `HomeController@restaurants` hanya menampilkan restoran dengan `is_verified = true`, lalu menghitung jarak via `Restaurant::distanceKmFrom()` dan estimasi ongkir melalui `Restaurant::estimateDeliveryFee()` yang didelegasikan ke `DeliveryFeeCalculatorInterface` (`DistanceBasedFeeCalculator`) menggunakan konfigurasi terpusat pada `config/delivery.php`.

### 2. Detail Menu & Keranjang Belanja

![Detail Menu dan Keranjang Belanja](docs/screenshots/02-restaurant-menu-cart.png)

- **Fungsi Utama Halaman:** Menampilkan profil lengkap restoran (jam buka, rating, jarak, estimasi waktu, ongkir), daftar menu per kategori beserta status stok, serta laci keranjang (*cart drawer*) interaktif untuk menambah, mengubah kuantitas, atau menghapus item sebelum checkout.
- **Alur Logika & Keterkaitan Backend/PBO:** `RestaurantController@show` memuat etalase restoran terverifikasi, sementara `CartController@add` memvalidasi `Menu::is_available` dan `Restaurant::isAcceptingOrders()`. Setiap kali payload keranjang dimuat lewat `CartController@show` atau `update()`, harga dan nama item disinkronkan ulang langsung dari database dengan batas maksimal kuantitas (`config('delivery.max_item_quantity')`) dan `OrderService::getServiceFee()`.

### 3. Checkout & Pembayaran (COD / Payment Gateway)

![Checkout dan Pilihan Pembayaran](docs/screenshots/03-checkout-payment.png)

- **Fungsi Utama Halaman:** Pelanggan mengonfirmasi alamat lengkap pengantaran, nomor HP penerima, catatan restoran/kurir, meninjau ringkasan biaya, dan memilih metode pembayaran (**QRIS**, **Virtual Account BCA**, **GoPay**, **OVO/DANA/ShopeePay**, atau **COD**).
- **Alur Logika & Keterkaitan Backend/PBO:** Rute `GET /checkout` dan `POST /orders` dilindungi RBAC `role:customer` serta *rate limiter*. `OrderService::createOrderFromCart()` mengunci baris menu (`lockForUpdate()`), menghitung ulang seluruh harga dari DB, memvalidasi radius maksimal layanan (15 km) melalui `DistanceBasedFeeCalculator::calculate()`, lalu memanfaatkan polimorfisme `PaymentMethodFactory::make()` (`CashOnDeliveryPayment` vs `PaymentGatewayPayment`) untuk memvalidasi batas COD Rp 150.000 dan menentukan status awal pesanan (`waiting_merchant` atau `pending_payment`). Verifikasi pembayaran non-tunai diproses melalui *webhook* bertanda tangan HMAC-SHA256 (`OrderController@webhook`).

### 4. Dasbor Mitra Restoran (Manajemen Menu & Pesanan Masuk)

![Dasbor Mitra Restoran](docs/screenshots/04-merchant-dashboard.png)

- **Fungsi Utama Halaman:** Mitra restoran mengelola status buka/tutup toko, memperbarui profil dan jam operasional, menambah/mengedit/menghapus menu serta mengatur ketersediaan stok, dan menerima atau menolak pesanan masuk dengan alasan penolakan.
- **Alur Logika & Keterkaitan Backend/PBO:** Dilindungi middleware `role:merchant` di `Merchant\DashboardController`. Validasi form profil dan menu menggunakan `Rule::in()` terhadap daftar kategori resmi serta skema URL aman (`url:http,https`). Aksi terima/tolak pesanan memanggil `OrderService::merchantAccept()` dan `OrderService::merchantReject()` yang menjaga transisi status lewat `OrderStateMachine::assertTransition()` serta memicu *polymorphic refund* pada `PaymentGatewayPayment::onOrderCancelled()` jika pesanan non-tunai sudah lunas.

### 5. Dasbor Kurir (Klaim & Status Pengantaran)

![Dasbor Kurir](docs/screenshots/05-courier-dashboard.png)

- **Fungsi Utama Halaman:** Kurir dapat mengubah status `Online`/`Offline`, memantau daftar pesanan berstatus `preparing` yang siap dijemput, mengklaim tugas pengantaran, menavigasi rute jemput dan antar, serta menyelesaikan pengantaran dan melihat akumulasi pendapatan ongkir.
- **Alur Logika & Keterkaitan Backend/PBO:** Dilindungi middleware `role:courier` di `Courier\DashboardController`. `OrderService::courierClaim()` mewajibkan status `is_verified` dan `is_online`, membatasi jumlah pesanan aktif kurir (`lockForUpdate()`), dan menjalankan *atomic update* (`whereNull('courier_id')->where('status', Order::STATUS_PREPARING)->update(...)`) untuk mencegah dua kurir mengklaim pesanan yang sama. Saat status berlanjut ke `completed` lewat `courierAdvanceStatus()`, `CashOnDeliveryPayment::onOrderCompleted()` otomatis menandai pembayaran COD sebagai `paid`.

### 6. Dasbor Admin (Verifikasi Mitra & Monitoring Transaksi)

![Dasbor Admin](docs/screenshots/06-admin-dashboard.png)

- **Fungsi Utama Halaman:** Admin memantau KPI transaksi sistem (total pesanan, pesanan aktif, omzet selesai, jumlah mitra & kurir), memverifikasi atau menonaktifkan akun Mitra Restoran dan Kurir, serta menangani *dispute* pembatalan pesanan aktif.
- **Alur Logika & Keterkaitan Backend/PBO:** Dilindungi middleware `role:admin` di `Admin\DashboardController`. Penghentian paksa transaksi lewat `cancelDispute()` membungkus `OrderService::cancelOrder()` dengan blok `try-catch (OrderException)` dan dikawal oleh `OrderStateMachine` sehingga pesanan yang sudah `completed` tidak dapat dibatalkan atau di-*refund* secara ilegal.

---

## Pemetaan Pilar PBO (Pertemuan 1-14)

| Konsep PBO | Implementasi pada Proyek | Lokasi File |
|---|---|---|
| **Class, Object, Property & Method** | Class domain dan service fungsional untuk state machine, kalkulator ongkir, pembayaran, dan orkestrasi order | `app/Services/OrderService.php`, `app/Domain/Order/OrderStateMachine.php`, `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Domain/Payment/*` |
| **Constructor (`__construct`)** | Inisialisasi state awal tarif ongkir, radius maksimal, biaya layanan, dan kode metode pembayaran | `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Domain/Payment/AbstractPaymentMethod.php`, `app/Services/OrderService.php` |
| **Encapsulation** | Properti `private` (`$baseFee`, `$perKmFee`, `$maxRadiusKm`, `$serviceFee`) dengan validasi *getter/setter* | `app/Domain/Delivery/DistanceBasedFeeCalculator.php`, `app/Services/OrderService.php` |
| **Inheritance & Polymorphism** | `AbstractPaymentMethod` di-`extend` oleh `CashOnDeliveryPayment` dan `PaymentGatewayPayment` dengan *method overriding* (`initialOrderStatus`, `validateAmount`, `onOrderCompleted`, `onOrderCancelled`, `canBeMarkedPaidByGateway`) | `app/Domain/Payment/AbstractPaymentMethod.php`, `CashOnDeliveryPayment.php`, `PaymentGatewayPayment.php` |
| **Abstraction & Interface** | Kontrak terpisah di `app/Interfaces/` serta class `abstract` sebagai cetak biru metode pembayaran | `app/Interfaces/PaymentMethodInterface.php`, `app/Interfaces/DeliveryFeeCalculatorInterface.php`, `app/Domain/Payment/AbstractPaymentMethod.php` |
| **Static, Final & Trait** | Class `final` (`OrderStateMachine`, `PaymentMethodFactory`), method `static` (`canTransition`, `assertTransition`, `make`), dan `Trait` format mata uang Rupiah | `app/Domain/Order/OrderStateMachine.php`, `app/Domain/Payment/PaymentMethodFactory.php`, `app/Traits/FormatsRupiah.php` |
| **Custom Exception Handling** | Hierarki exception bisnis di `app/Exceptions/` yang ditangani terstruktur dengan `try-catch` di controller | `app/Exceptions/OrderException.php`, `InvalidOrderTransitionException.php`, `RestaurantUnavailableException.php`, `PaymentException.php` |
| **Relasi Database (Eloquent)** | 6 tabel domain (`users`, `restaurants`, `menus`, `orders`, `order_items`, `payments`) dengan relasi `hasOne`, `hasMany`, dan `belongsTo` | `app/Models/*.php`, `database/migrations/2026_01_01_000002_create_food_delivery_tables.php` |

---

## Panduan Instalasi & Pengujian

### Prasyarat
- PHP >= 8.2, Composer, Node.js & NPM
- Database SQLite / MySQL / PostgreSQL

### Langkah Instalasi

```bash
# 1. Pasang dependensi backend & frontend
composer install
npm install && npm run build

# 2. Salin file konfigurasi lingkungan dan generate app key
cp .env.example .env
php artisan key:generate
```

Tambahkan konfigurasi *webhook* dan layanan pengantaran pada `.env` (sesuaikan nilai rahasia *webhook*):

```env
APP_TIMEZONE=Asia/Jakarta
PAYMENT_WEBHOOK_SECRET=whsec_ganti_dengan_secret_gateway_anda
PAYMENT_SIMULATION=false
```

Jalankan migrasi dan *seeder* data demo:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### Akun Demo Bawaan Seeder

| Peran | Email | Kata Sandi |
|---|---|---|
| **Pelanggan** | `pelanggan@foodapp.test` | `password` |
| **Mitra Restoran** | `resto@foodapp.test` | `password` |
| **Kurir** | `kurir@foodapp.test` | `password` |
| **Admin** | `admin@foodapp.test` | `password` |

### Menjalankan Pengujian Otomatis

```bash
php artisan test
```

Rangkaian pengujian mencakup unit test pilar PBO & 49 pasangan transisi `OrderStateMachine` (`tests/Unit/FoodDeliveryDomainTest.php`) serta feature test *end-to-end*, RBAC, keamanan *webhook* HMAC, penguncian klaim kurir, dan validasi CRUD (`tests/Feature/FoodDeliveryTest.php`).
