@extends('layouts.app')

@section('title', 'Masuk — AntarRasa')

@section('content')
<div class="max-w-md mx-auto px-4 py-12 space-y-4" x-data="{ email: @js(old('email', '')), password: '' }">
    <div>
        <x-back-button :href="route('home')" label="Kembali ke Beranda" />
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="text-center space-y-2">
            <img src="{{ asset('images/antarrasa-logo.png') }}" alt="AntarRasa" class="h-16 w-auto mx-auto object-contain">
            <h1 class="text-2xl font-extrabold text-slate-900">Masuk ke AntarRasa</h1>
            <p class="text-sm text-slate-500 mt-1">Pelanggan, Mitra Restoran, Kurir, dan Admin</p>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                <input type="email" name="email" x-model="email" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" x-model="password" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="accent-[#F97316]">
                <span>Ingat saya</span>
            </label>
            <button type="submit"
                    class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white font-bold text-sm shadow transition">
                Masuk
            </button>
        </form>

        {{-- Quick Demo Accounts --}}
        <div class="pt-4 border-t border-slate-100 space-y-2">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-wide">Akun Demo (Klik untuk isi otomatis)</p>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <button type="button" @click="email='pelanggan@foodapp.test'; password='password'"
                        class="p-2 rounded-xl border border-slate-200 hover:border-[#F97316] text-left">
                    <span class="font-bold block text-slate-800">Pelanggan</span>
                    <span class="text-slate-500 text-[11px]">pelanggan@foodapp.test</span>
                </button>
                <button type="button" @click="email='resto@foodapp.test'; password='password'"
                        class="p-2 rounded-xl border border-slate-200 hover:border-[#F97316] text-left">
                    <span class="font-bold block text-slate-800">Mitra Resto</span>
                    <span class="text-slate-500 text-[11px]">resto@foodapp.test</span>
                </button>
                <button type="button" @click="email='kurir@foodapp.test'; password='password'"
                        class="p-2 rounded-xl border border-slate-200 hover:border-[#F97316] text-left">
                    <span class="font-bold block text-slate-800">Kurir</span>
                    <span class="text-slate-500 text-[11px]">kurir@foodapp.test</span>
                </button>
                <button type="button" @click="email='admin@foodapp.test'; password='password'"
                        class="p-2 rounded-xl border border-slate-200 hover:border-[#F97316] text-left">
                    <span class="font-bold block text-slate-800">Admin</span>
                    <span class="text-slate-500 text-[11px]">admin@foodapp.test</span>
                </button>
            </div>
        </div>

        <p class="text-center text-xs text-slate-600">
            Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-[#F97316] hover:underline">Daftar sekarang</a>
        </p>
    </div>
</div>
@endsection
