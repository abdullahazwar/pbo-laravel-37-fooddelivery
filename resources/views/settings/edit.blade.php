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
        <div class="rounded-2xl bg-red-50 border border-red-200 p-4 text-xs sm:text-sm text-[#EE2737] space-y-1">
            <p class="font-extrabold">Periksa kembali input Anda:</p>
            @foreach($errors->all() as $error)
                <p>• {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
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
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#00880D] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru (minimal 8 karakter)</label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#00880D] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#00880D] focus:outline-none">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-extrabold transition">
                    Simpan Password Baru
                </button>
            </form>
        </section>

        {{-- 2. Metode Pembayaran Default --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">💳 Metode Pembayaran Default</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih metode pembayaran utama yang otomatis terpilih saat checkout pesanan.
                    @if(!$user->isCustomer())
                        <span class="text-amber-700 font-semibold">(Berlaku saat akun digunakan sebagai pembeli/checkout.)</span>
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('settings.payment.update') }}" class="space-y-3">
                @csrf
                @method('PUT')

                <div class="space-y-2">
                    @foreach($paymentMethods as $code => $label)
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition {{ old('default_payment_method', $currentDefault) === $code ? 'border-[#00880D] bg-[#F2FBF3]' : 'border-slate-200 hover:border-slate-300' }}">
                            <input type="radio" name="default_payment_method" value="{{ $code }}"
                                   {{ old('default_payment_method', $currentDefault) === $code ? 'checked' : '' }}
                                   class="mt-0.5 accent-[#00880D] w-4 h-4">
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
                        class="w-full py-3 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white text-sm font-extrabold transition">
                    Simpan Metode Pembayaran Default
                </button>
            </form>
        </section>
    </div>

    {{-- 3. Keluar dari Akun (Logout untuk Semua Role) --}}
    <section class="bg-white rounded-2xl border border-red-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">🚪 Sesi Akun ({{ \App\Support\RoleMenu::roleLabel($user) }})</h2>
            <p class="text-xs text-slate-500 mt-0.5">Sedang login sebagai <strong>{{ $user->name }}</strong> ({{ $user->email }}). Keluar dari akun Anda dengan aman di sini.</p>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button type="submit"
                    class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-[#EE2737] hover:bg-red-700 text-white text-sm font-extrabold transition">
                Keluar dari Akun
            </button>
        </form>
    </section>
</div>
@endsection
