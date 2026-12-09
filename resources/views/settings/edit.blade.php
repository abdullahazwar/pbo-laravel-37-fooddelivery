@extends('layouts.app')

@section('title', 'Pengaturan — AntarRasa')

@section('content')
<div class="{{ $user->isAdmin() ? 'max-w-7xl' : 'max-w-5xl' }} mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Pengaturan</h1>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-2xl bg-red-50 border border-red-200 p-4 text-xs sm:text-sm text-gofood-red space-y-1">
            <p class="font-extrabold">Periksa kembali Sandi Anda:</p>
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- 1. Ganti Password --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Ganti Password</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui password untuk menjaga keamanan akun Anda</p>
            </div>

            <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru (minimal 8 karakter)</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-extrabold transition">
                    Simpan Password Baru
                </button>
            </form>
        </section>

        @if($user->isAdmin())
            {{-- 2C. Pengaturan Tarif Ongkir, Komisi & Timer (Khusus Admin) --}}
            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">⚙️ Pengaturan Tarif Ongkir, Komisi & Timer</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Atur tarif dasar ongkir, biaya layanan, komisi mitra, serta timeout dispatch.</p>
                </div>
                <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @csrf
                    <div>
                        <label class="font-bold text-slate-600">Tarif Dasar Ongkir (Rp)</label>
                        <input type="number" name="base_fee" value="{{ $adminSettings['base_fee'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Tarif Ongkir per Km (Rp)</label>
                        <input type="number" name="per_km_fee" value="{{ $adminSettings['per_km_fee'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Radius Maksimal Layanan (Km)</label>
                        <input type="number" step="0.5" name="max_radius_km" value="{{ $adminSettings['max_radius_km'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Biaya Layanan Platform (Rp)</label>
                        <input type="number" name="service_fee" value="{{ $adminSettings['service_fee'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Komisi Platform dari Resto (%)</label>
                        <input type="number" name="merchant_commission_percent" value="{{ $adminSettings['merchant_commission_percent'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Komisi Platform dari Kurir (%)</label>
                        <input type="number" name="driver_commission_percent" value="{{ $adminSettings['driver_commission_percent'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Timeout Konfirmasi Resto (Detik)</label>
                        <input type="number" name="merchant_accept_timeout_sec" value="{{ $adminSettings['merchant_accept_timeout_sec'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="font-bold text-slate-600">Timeout Tawaran Kurir (Detik)</label>
                        <input type="number" name="driver_offer_timeout_sec" value="{{ $adminSettings['driver_offer_timeout_sec'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                    </div>
                    <button type="submit" class="sm:col-span-2 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold transition">
                        Simpan Pengaturan Platform
                    </button>
                </form>
            </section>
        @elseif($user->isCustomer())
            {{-- 2A. Metode Pembayaran Default (Khusus Pelanggan) --}}
            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">💳 Metode Pembayaran Default</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pilih metode pembayaran utama yang otomatis terpilih saat checkout pesanan.
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.payment.update') }}" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="space-y-2">
                        @foreach($paymentMethods as $code => $label)
                            <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ old('default_payment_method', $currentDefault) === $code ? 'border-gofood-green bg-[#F2FBF3]' : 'border-slate-200 hover:border-slate-300' }}">
                                <input type="radio" name="default_payment_method" value="{{ $code }}"
                                       {{ old('default_payment_method', $currentDefault) === $code ? 'checked' : '' }}
                                       class="mt-0.5 accent-gofood-green w-4 h-4">
                                <div>
                                    <span class="block text-sm font-bold text-slate-900">{{ $label }}</span>
                                    <span class="block text-[11px] text-slate-500">
                                        @if($code === 'antarpay')
                                        @elseif($code === 'cod')
                                            Bayar tunai langsung ke kurir saat makanan tiba
                                        @else
                                            Pembayaran non-tunai terverifikasi melalui gateway resmi.
                                        @endif
                                    </span>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit"
                            class="w-full py-3 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-extrabold transition">
                        Simpan Metode Pembayaran Default
                    </button>
                </form>
            </section>
        @elseif($user->isMerchant() || $user->isCourier())
            {{-- 2B. Penarikan Default (Khusus Mitra Restoran & Kurir) --}}
            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4"
                     x-data="{ bankName: @js(old('default_bank_name', $user->default_bank_name ?? 'BCA')) }">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Penarikan Default</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Rekening bank atau e-wallet utama agar otomatis terisi saat melakukan penarikan saldo .
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.withdrawal.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Metode Penarikan</label>
                        <div class="flex flex-wrap gap-1.5 mb-2">
                            @foreach(['BCA', 'BRI', 'BNI', 'Mandiri', 'GoPay', 'OVO', 'DANA'] as $presetBank)
                                <button type="button"
                                        @click="bankName = @js($presetBank)"
                                        :class="bankName === @js($presetBank) ? 'bg-gofood-green text-white border-gofood-green' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                        class="px-3 py-1 rounded-full border text-xs font-bold transition">
                                    {{ $presetBank }}
                                </button>
                            @endforeach
                        </div>
                        <input type="text" name="default_bank_name" x-model="bankName" required placeholder="Nama Bank / E-Wallet (mis: BCA, BRI, GoPay)"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening / E-Wallet</label>
                        <input type="text" name="default_account_number" value="{{ old('default_account_number', $user->default_account_number) }}" required placeholder="Contoh: 1234567890"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik</label>
                        <input type="text" name="default_account_holder" value="{{ old('default_account_holder', $user->default_account_holder ?? $user->name) }}" required placeholder="Nama sesuai rekening"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-3 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-extrabold transition">
                        Simpan
                    </button>
                </form>
            </section>
        @endif
    </div>

    @if($user->isAdmin())
        {{-- 2D. Manajemen & Verifikasi Mitra Restoran & Kurir (Khusus Admin) --}}
        <div id="manajemen-mitra" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Manajemen & Verifikasi Mitra Restoran</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola persetujuan verifikasi dan status penangguhan mitra restoran.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($restaurants as $resto)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div>
                                <p class="font-bold text-slate-900">{{ $resto->name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $resto->owner->name }} • Saldo: <strong>Rp {{ number_format($resto->owner->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <form method="POST" action="{{ route('admin.restaurants.toggle-verify', $resto) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $resto->is_verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $resto->is_verified ? 'Approved' : 'Pending Verify' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.restaurants.toggle-suspend', $resto) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $resto->owner->is_suspended ? 'bg-red-600 text-white' : 'border border-red-200 text-red-600 hover:bg-red-50' }}">
                                        {{ $resto->owner->is_suspended ? 'Suspended (Aktifkan)' : 'Suspend' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-3">Belum ada mitra restoran terdaftar.</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Manajemen & Verifikasi Mitra Kurir</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola verifikasi akun, status online, dan penangguhan mitra kurir.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($couriers as $courier)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div>
                                <p class="font-bold text-slate-900">{{ $courier->name }} ({{ $courier->is_online ? '🟢 Online' : '⚫ Offline' }})</p>
                                <p class="text-xs text-slate-500">
                                    {{ $courier->email }} • Saldo: <strong>Rp {{ number_format($courier->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <form method="POST" action="{{ route('admin.couriers.toggle-verify', $courier) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $courier->is_verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $courier->is_verified ? 'Approved' : 'Pending Verify' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.couriers.toggle-suspend', $courier) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $courier->is_suspended ? 'bg-red-600 text-white' : 'border border-red-200 text-red-600 hover:bg-red-50' }}">
                                        {{ $courier->is_suspended ? 'Suspended (Aktifkan)' : 'Suspend' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-3">Belum ada mitra kurir terdaftar.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- 2E. Manajemen Voucher & Promo (Khusus Admin) --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">🎟️ Manajemen Voucher & Promo</h2>
            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                @csrf
                <input type="text" name="code" required placeholder="Kode (mis: GOFOOD50)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 uppercase font-bold">
                <input type="text" name="title" required placeholder="Judul Promo" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <select name="discount_type" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                    <option value="fixed">Potongan Rupiah (Fixed)</option>
                    <option value="percentage">Persentase (%)</option>
                </select>
                <input type="number" name="discount_value" required placeholder="Nilai (mis: 10000 / 20)" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="min_order" value="25000" required placeholder="Min. Belanja" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="max_discount" placeholder="Maks. Diskon (opsional)" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="quota" value="100" required placeholder="Kuota" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <button type="submit" class="rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold px-4 py-2">
                    + Buat Voucher
                </button>
            </form>

            <div class="divide-y divide-slate-100 max-h-56 overflow-y-auto text-xs">
                @forelse($vouchers as $voucher)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-slate-900">{{ $voucher->code }} — {{ $voucher->title }}</p>
                            <p class="text-slate-500">
                                {{ $voucher->discount_type === 'percentage' ? $voucher->discount_value.'%' : 'Rp '.number_format($voucher->discount_value, 0, ',', '.') }}
                                • Min Rp {{ number_format($voucher->min_order, 0, ',', '.') }}
                                • Terpakai {{ $voucher->used_count }}/{{ $voucher->quota }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.vouchers.toggle', $voucher) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-full font-bold {{ $voucher->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500 py-3">Belum ada voucher promo.</p>
                @endforelse
            </div>
        </section>
    @endif

    {{-- 3. Keluar dari Akun (Logout untuk Semua Role dengan Konfirmasi) --}}
    <section x-data="{ logoutModalOpen: false }"
             @keydown.escape.window="logoutModalOpen = false"
             class="bg-white rounded-2xl border border-red-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">🚪 Sesi Akun ({{ \App\Support\RoleMenu::roleLabel($user) }})</h2>
            <p class="text-xs text-slate-500 mt-0.5">Sedang login sebagai <strong>{{ $user->name }}</strong> ({{ $user->email }}). Keluar dari akun Anda dengan aman di sini.</p>
        </div>
        <button type="button"
                @click="logoutModalOpen = true"
                class="shrink-0 w-full sm:w-auto px-6 py-2.5 rounded-full bg-gofood-red hover:bg-red-700 text-white text-sm font-extrabold transition">
            Keluar dari Akun
        </button>

        {{-- Modal Peringatan Konfirmasi Logout --}}
        <div x-show="logoutModalOpen"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="logout-confirm-title"
             class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/45 backdrop-blur-xs" @click="logoutModalOpen = false"></div>
            <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
                <div class="flex items-start gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-red-50 text-gofood-red flex items-center justify-center shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </span>
                    <div>
                        <h3 id="logout-confirm-title" class="text-lg font-extrabold text-slate-900">Yakin ingin keluar dari akun?</h3>
                        <p class="text-xs text-slate-600 mt-1">
                            Sesi <strong>{{ \App\Support\RoleMenu::roleLabel($user) }}</strong> untuk akun <strong>{{ $user->name }}</strong> ({{ $user->email }}) akan diakhiri dan Anda perlu masuk kembali untuk mengakses akun ini.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button"
                            @click="logoutModalOpen = false"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition">
                        Batal
                    </button>
                    <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                class="w-full px-6 py-2.5 rounded-full bg-gofood-red hover:bg-red-700 text-white text-sm font-extrabold shadow-xs transition">
                            Ya, Keluar Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
