@extends('layouts.app')

@section('title', 'Daftar Akun — AntarRasa')

@section('content')
<div class="max-w-lg mx-auto px-4 py-10 space-y-4" x-data="{ role: @js(old('role', $defaultRole)) }">
    <div>
        <x-back-button :href="route('home')" label="Kembali ke Beranda" />
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5">
        <div class="text-center space-y-2">
            <img src="{{ asset('images/antarrasa-logo.png') }}" alt="AntarRasa" class="h-16 w-auto mx-auto object-contain">
            <h1 class="text-2xl font-extrabold text-slate-900">Daftar di AntarRasa</h1>
            <p class="text-sm text-slate-500 mt-1">Pilih peranmu dan mulai dalam hitungan detik</p>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-700 space-y-1">
                @foreach($errors->all() as $err)
                    <p>• {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Daftar Sebagai</label>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" @click="role='customer'"
                            :class="role==='customer' ? 'bg-[#F97316] text-white border-[#F97316]' : 'bg-white text-slate-700 border-slate-200'"
                            class="py-2 rounded-full border text-xs font-bold transition">Pelanggan</button>
                    <button type="button" @click="role='merchant'"
                            :class="role==='merchant' ? 'bg-[#F97316] text-white border-[#F97316]' : 'bg-white text-slate-700 border-slate-200'"
                            class="py-2 rounded-full border text-xs font-bold transition">Mitra Resto</button>
                    <button type="button" @click="role='courier'"
                            :class="role==='courier' ? 'bg-[#F97316] text-white border-[#F97316]' : 'bg-white text-slate-700 border-slate-200'"
                            class="py-2 rounded-full border text-xs font-bold transition">Kurir</button>
                </div>
                <input type="hidden" name="role" :value="role">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP / WhatsApp</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="0812..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Sandi</label>
                    <input type="password" name="password_confirmation" required minlength="8"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                </div>
            </div>

            {{-- Merchant Extra Fields --}}
            <div x-show="role === 'merchant'" x-cloak class="p-4 rounded-xl bg-orange-50 border border-orange-100 space-y-3">
                <p class="text-xs font-bold text-[#F97316]">Data Restoran</p>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Restoran</label>
                    <input type="text" name="restaurant_name" value="{{ old('restaurant_name') }}"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Masakan</label>
                    <select name="restaurant_category" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Restoran</label>
                    <input type="text" name="restaurant_address" value="{{ old('restaurant_address') }}"
                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white font-bold text-sm shadow transition">
                Buat Akun
            </button>
        </form>

        <p class="text-center text-xs text-slate-600">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-[#F97316] hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
