@extends('layouts.app')

@section('title', 'Manajemen Password Akun — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6"
     x-data="{
         resetModalOpen: false,
         deleteModalOpen: false,
         deleteConfirmText: '',
         showPassword: false,
         targetUser: { id: null, name: '', email: '', roleLabel: '' },
         resetBaseUrl: @js(url('/admin/passwords')),
         deleteBaseUrl: @js(url('/admin/users')),
         openResetModal(user) {
             this.targetUser = user;
             this.showPassword = false;
             this.resetModalOpen = true;
         },
         openDeleteModal(user) {
             this.targetUser = user;
             this.deleteConfirmText = '';
             this.deleteModalOpen = true;
         }
     }"
     @keydown.escape.window="resetModalOpen = false; deleteModalOpen = false">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Manajemen Password Akun (Lupa Password)</h1>
            <p class="text-xs text-slate-500 mt-0.5">Atur ulang password akun Pelanggan, Mitra Restoran, dan Mitra Kurir yang lupa kata sandi.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:border-gofood-green hover:text-gofood-green text-xs font-extrabold text-slate-700 transition">
            ← Kembali ke Dashboard
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 space-y-1">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- Filter & Search Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach([
                'all' => 'Semua Akun',
                'customer' => 'Pelanggan',
                'merchant' => 'Mitra Restoran',
                'courier' => 'Kurir',
            ] as $roleKey => $roleLabel)
                <a href="{{ route('admin.passwords', array_filter(['role' => $roleKey === 'all' ? null : $roleKey, 'q' => $search ?: null])) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition {{ $activeRole === $roleKey ? 'bg-gofood-green text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $roleLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.passwords') }}" class="flex items-center gap-2">
            @if($activeRole !== 'all')
                <input type="hidden" name="role" value="{{ $activeRole }}">
            @endif
            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari nama, email, no HP, resto..."
                   class="w-full md:w-64 rounded-full border border-slate-300 px-3.5 py-1.5 text-xs focus:border-gofood-green focus:outline-none">
            <button type="submit"
                    class="px-4 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shrink-0 cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    {{-- Users Table --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 overflow-x-auto">
        <h2 class="font-extrabold text-slate-900">Daftar Akun Pelanggan, Mitra Restoran &amp; Kurir</h2>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Nama Akun</th>
                    <th class="py-2 pr-3">Email &amp; No. HP</th>
                    <th class="py-2 pr-3">Tipe Akun</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $account)
                    @php
                        $roleBadge = match ($account->role) {
                            'merchant' => ['label' => 'Mitra Restoran', 'class' => 'bg-amber-100 text-amber-800'],
                            'courier' => ['label' => 'Mitra Kurir', 'class' => 'bg-sky-100 text-sky-800'],
                            default => ['label' => 'Pelanggan', 'class' => 'bg-emerald-100 text-emerald-700'],
                        };
                        $userPayload = [
                            'id' => $account->id,
                            'name' => $account->name,
                            'email' => $account->email,
                            'roleLabel' => $roleBadge['label'],
                        ];
                    @endphp
                    <tr>
                        <td class="py-3 pr-3">
                            <p class="font-bold text-slate-900">{{ $account->name }}</p>
                            @if($account->isMerchant() && $account->restaurant)
                                <p class="text-[11px] text-slate-500">Resto: {{ $account->restaurant->name }}</p>
                            @elseif($account->isCourier() && $account->vehicle_plate)
                                <p class="text-[11px] text-slate-500">Plat: {{ $account->vehicle_plate }}</p>
                            @endif
                        </td>
                        <td class="py-3 pr-3">
                            <span class="block font-medium text-slate-800">{{ $account->email }}</span>
                            <span class="block text-[11px] text-slate-500">{{ $account->phone ?? '-' }}</span>
                        </td>
                        <td class="py-3 pr-3">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $roleBadge['class'] }}">
                                {{ $roleBadge['label'] }}
                            </span>
                        </td>
                        <td class="py-3 pr-3">
                            @if($account->is_suspended)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-700">Suspended</span>
                            @elseif($account->is_verified)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Belum Verifikasi</span>
                            @endif
                        </td>
                        <td class="py-3 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <button type="button"
                                        @click="openResetModal(@js($userPayload))"
                                        class="px-3.5 py-1.5 rounded-full bg-slate-900 hover:bg-gofood-green text-white text-xs font-extrabold transition cursor-pointer">
                                    Reset Password
                                </button>
                                <button type="button"
                                        @click="openDeleteModal(@js($userPayload))"
                                        class="px-3.5 py-1.5 rounded-full border border-red-200 bg-white hover:bg-red-600 hover:text-white hover:border-red-600 text-red-600 text-xs font-extrabold transition cursor-pointer">
                                    Hapus Akun
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-xs text-slate-500">Tidak ada akun yang cocok dengan filter pencarian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- Modal Reset Password --}}
    <div x-show="resetModalOpen"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="reset-password-modal-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/45 backdrop-blur-xs" @click="resetModalOpen = false"></div>
        <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 id="reset-password-modal-title" class="text-lg font-extrabold text-slate-900">Atur Ulang Password</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <span class="font-bold text-slate-800" x-text="targetUser.name"></span>
                        (<span x-text="targetUser.roleLabel"></span>) •
                        <span x-text="targetUser.email"></span>
                    </p>
                </div>
                <button type="button" @click="resetModalOpen = false" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-500 font-bold cursor-pointer">✕</button>
            </div>

            <form method="POST" :action="`${resetBaseUrl}/${targetUser.id}`" class="space-y-3 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Password Baru (minimal 8 karakter)</label>
                    <input :type="showPassword ? 'text' : 'password'"
                           name="new_password"
                           required
                           minlength="8"
                           autocomplete="new-password"
                           placeholder="Masukkan password baru"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                    <input :type="showPassword ? 'text' : 'password'"
                           name="new_password_confirmation"
                           required
                           minlength="8"
                           autocomplete="new-password"
                           placeholder="Ulangi password baru"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none">
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                    <input type="checkbox" x-model="showPassword" class="accent-gofood-green">
                    <span>Tampilkan password</span>
                </label>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="resetModalOpen = false"
                            class="px-4 py-2 rounded-full border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold cursor-pointer">
                        Simpan Password Baru
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Akun oleh Admin --}}
    <div x-show="deleteModalOpen"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="admin-delete-user-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/45 backdrop-blur-xs" @click="deleteModalOpen = false"></div>
        <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-red-100 space-y-4">
            <div>
                <h3 id="admin-delete-user-title" class="text-lg font-extrabold text-slate-900">Hapus Akun Ini?</h3>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Akun <strong x-text="targetUser.name"></strong> (<span x-text="targetUser.roleLabel"></span> • <span x-text="targetUser.email"></span>) akan dihapus permanen beserta seluruh data terkaitnya.
                </p>
            </div>

            <form method="POST" :action="`${deleteBaseUrl}/${targetUser.id}`" class="space-y-4">
                @csrf
                @method('DELETE')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Ketik <span class="font-extrabold text-red-600">HAPUS</span> untuk konfirmasi
                    </label>
                    <input type="text"
                           x-model="deleteConfirmText"
                           placeholder="Ketik HAPUS"
                           autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm uppercase font-bold focus:border-red-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="deleteModalOpen = false"
                            class="px-4 py-2 rounded-full border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="deleteConfirmText.trim().toUpperCase() !== 'HAPUS'"
                            class="px-5 py-2 rounded-full bg-red-600 hover:bg-red-700 disabled:opacity-45 disabled:cursor-not-allowed text-white text-xs font-extrabold cursor-pointer">
                        Ya, Hapus Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
