@extends('layouts.app')

@section('title', 'Pengaturan — AntarRasa')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Pengaturan</h1>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-2xl bg-red-50 border border-red-200 p-4 text-xs sm:text-sm text-gofood-red space-y-1">
            <p class="font-extrabold">Periksa kembali input Anda:</p>
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 {{ $user->isAdmin() ? '' : 'lg:grid-cols-2' }} gap-6">
        {{-- 1. Ganti Password --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">🔒 Ganti Password</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbarui password akun {{ $user->email }} untuk menjaga keamanan akun.</p>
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

        @if($user->isCustomer())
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
                                            Pembayaran instan dari saldo dompet AntarPay dengan proteksi Escrow.
                                        @elseif($code === 'cod')
                                            Bayar tunai langsung ke kurir saat makanan tiba (maks Rp {{ number_format(\App\Models\Payment::COD_MAX_AMOUNT, 0, ',', '.') }}).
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
                    <h2 class="text-lg font-extrabold text-slate-900">🏦 Penarikan Default</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Simpan rekening bank atau e-wallet utama agar otomatis terisi saat melakukan penarikan saldo (withdraw).
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.withdrawal.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Pilih Bank / E-Wallet Cepat</label>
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
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening / Nomor Akun</label>
                        <input type="text" name="default_account_number" value="{{ old('default_account_number', $user->default_account_number) }}" required placeholder="Contoh: 1234567890"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik Rekening (Atas Nama)</label>
                        <input type="text" name="default_account_holder" value="{{ old('default_account_holder', $user->default_account_holder ?? $user->name) }}" required placeholder="Nama sesuai rekening"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-3 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-extrabold transition">
                        Simpan Penarikan Default
                    </button>
                </form>
            </section>
        @endif
    </div>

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
