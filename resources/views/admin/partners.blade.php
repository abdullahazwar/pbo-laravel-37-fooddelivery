@extends('layouts.app')

@section('title', 'Mitra & Promo Diskon Admin — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6"
     x-data="{
         activeTab: 'all',
         restoSearch: '',
         courierSearch: '',
         editModalOpen: false,
         deleteUserModalOpen: false,
         deleteVoucherModalOpen: false,
         deleteUserConfirmText: '',
         deleteTargetUser: { id: null, name: '', email: '', roleLabel: '' },
         deleteTargetVoucher: { id: null, code: '', title: '', discountText: '' },
         deleteUserBaseUrl: @js(url('/admin/users')),
         deleteVoucherBaseUrl: @js(url('/admin/vouchers')),
         editForm: {
             id: null,
             code: '',
             title: '',
             discount_type: 'fixed',
             discount_value: 0,
             min_order: 0,
             max_discount: '',
             quota: 1,
             expires_at: '',
         },
         updateBaseUrl: @js(url('/admin/vouchers')),
         openDeleteUserModal(user) {
             this.deleteTargetUser = user;
             this.deleteUserConfirmText = '';
             this.deleteUserModalOpen = true;
         },
         openDeleteVoucherModal(voucher) {
             this.deleteTargetVoucher = voucher;
             this.deleteVoucherModalOpen = true;
         },
         openEditModal(voucher) {
             this.editForm = {
                 id: voucher.id,
                 code: voucher.code,
                 title: voucher.title,
                 discount_type: voucher.discount_type,
                 discount_value: voucher.discount_value,
                 min_order: voucher.min_order,
                 max_discount: voucher.max_discount ?? '',
                 quota: voucher.quota,
                 expires_at: voucher.expires_at ?? '',
             };
             this.editModalOpen = true;
         }
     }"
     @keydown.escape.window="editModalOpen = false; deleteUserModalOpen = false; deleteVoucherModalOpen = false">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Manajemen Mitra &amp; Promo Diskon</h1>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 space-y-1">
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- Section Focus Tabs --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-2 flex flex-wrap items-center gap-1.5">
        @foreach([
            'all' => 'Semua Bagian',
            'restaurants' => 'Mitra Restoran',
            'couriers' => 'Mitra Kurir',
            'promos' => 'Promo & Diskon',
            'settings' => 'Tarif & Timer',
        ] as $tabKey => $tabLabel)
            <button type="button"
                    @click="activeTab = @js($tabKey)"
                    :class="activeTab === @js($tabKey) ? 'bg-gofood-green text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="px-4 py-2 rounded-full text-xs font-extrabold transition cursor-pointer">
                {{ $tabLabel }}
            </button>
        @endforeach
    </div>

    {{-- 1 & 2. Manajemen & Verifikasi Mitra Restoran dan Kurir --}}
    <div x-show="activeTab === 'all' || activeTab === 'restaurants' || activeTab === 'couriers'"
         class="grid grid-cols-1 gap-6"
         :class="activeTab === 'all' ? 'lg:grid-cols-2' : 'lg:grid-cols-1'">

        {{-- Manajemen & Verifikasi Mitra Restoran --}}
        <section x-show="activeTab === 'all' || activeTab === 'restaurants'"
                 class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Manajemen &amp; Verifikasi Mitra Restoran</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola persetujuan verifikasi dan status penangguhan mitra restoran.</p>
                </div>
                <input type="text"
                       x-model="restoSearch"
                       placeholder="Cari restoran / pemilik..."
                       class="w-full sm:w-52 rounded-full border border-slate-300 px-3.5 py-1.5 text-xs focus:border-gofood-green focus:outline-none">
            </div>

            <div class="divide-y divide-slate-100 max-h-112 overflow-y-auto">
                @forelse($restaurants as $resto)
                    @php
                        $restoSearchHaystack = strtolower($resto->name.' '.($resto->owner?->name ?? '').' '.($resto->category ?? ''));
                    @endphp
                    <div x-show="!restoSearch.trim() || @js($restoSearchHaystack).includes(restoSearch.trim().toLowerCase())"
                         class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">{{ $resto->name }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $resto->owner?->name ?? '-' }} • {{ $resto->category }} • Saldo: <strong>Rp {{ number_format($resto->owner?->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('admin.restaurants.toggle-verify', $resto) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer {{ $resto->is_verified ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-amber-100 text-amber-800 hover:bg-amber-200' }}">
                                    {{ $resto->is_verified ? 'Approved' : 'Pending Verify' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.restaurants.toggle-suspend', $resto) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer {{ $resto->owner?->is_suspended ? 'bg-red-600 text-white hover:bg-red-700' : 'border border-red-200 text-red-600 hover:bg-red-50' }}">
                                    {{ $resto->owner?->is_suspended ? 'Suspended (Aktifkan)' : 'Suspend' }}
                                </button>
                            </form>
                            @if($resto->owner)
                                <button type="button"
                                        @click="openDeleteUserModal(@js(['id' => $resto->owner->id, 'name' => $resto->name, 'email' => $resto->owner->email, 'roleLabel' => 'Mitra Restoran']))"
                                        class="px-3 py-1 rounded-full text-xs font-bold border border-red-300 bg-white text-red-700 hover:bg-red-600 hover:text-white transition cursor-pointer">
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-4 text-center">Belum ada mitra restoran terdaftar.</p>
                @endforelse
            </div>
        </section>

        {{-- Manajemen & Verifikasi Mitra Kurir --}}
        <section x-show="activeTab === 'all' || activeTab === 'couriers'"
                 class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Manajemen &amp; Verifikasi Mitra Kurir</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola verifikasi akun, status online, dan penangguhan mitra kurir.</p>
                </div>
                <input type="text"
                       x-model="courierSearch"
                       placeholder="Cari nama / email / plat..."
                       class="w-full sm:w-52 rounded-full border border-slate-300 px-3.5 py-1.5 text-xs focus:border-gofood-green focus:outline-none">
            </div>

            <div class="divide-y divide-slate-100 max-h-112 overflow-y-auto">
                @forelse($couriers as $courier)
                    @php
                        $courierSearchHaystack = strtolower($courier->name.' '.$courier->email.' '.($courier->vehicle_plate ?? ''));
                    @endphp
                    <div x-show="!courierSearch.trim() || @js($courierSearchHaystack).includes(courierSearch.trim().toLowerCase())"
                         class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">
                                {{ $courier->name }}
                                <span class="text-xs font-semibold text-slate-600">({{ $courier->is_online ? '🟢 Online' : '⚫ Offline' }})</span>
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ $courier->email }} @if($courier->vehicle_plate) • {{ $courier->vehicle_plate }} @endif • Saldo: <strong>Rp {{ number_format($courier->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('admin.couriers.toggle-verify', $courier) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer {{ $courier->is_verified ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-amber-100 text-amber-800 hover:bg-amber-200' }}">
                                    {{ $courier->is_verified ? 'Approved' : 'Pending Verify' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.couriers.toggle-suspend', $courier) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold cursor-pointer {{ $courier->is_suspended ? 'bg-red-600 text-white hover:bg-red-700' : 'border border-red-200 text-red-600 hover:bg-red-50' }}">
                                    {{ $courier->is_suspended ? 'Suspended (Aktifkan)' : 'Suspend' }}
                                </button>
                            </form>
                            <button type="button"
                                    @click="openDeleteUserModal(@js(['id' => $courier->id, 'name' => $courier->name, 'email' => $courier->email, 'roleLabel' => 'Mitra Kurir']))"
                                    class="px-3 py-1 rounded-full text-xs font-bold border border-red-300 bg-white text-red-700 hover:bg-red-600 hover:text-white transition cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-4 text-center">Belum ada mitra kurir terdaftar.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- 3. Manajemen Promo & Diskon (Buat, Edit, Toggle Aktif, Hapus) --}}
    <section x-show="activeTab === 'all' || activeTab === 'promos'"
             id="promo-diskon"
             class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">🎟️ Manajemen Promo &amp; Diskon</h2>
            <p class="text-xs text-slate-500 mt-0.5">Buat kode promo diskon baru, ubah detail diskon yang sudah ada, aktifkan/nonaktifkan, atau hapus promo.</p>
        </div>

        {{-- Form Buat Promo Diskon Baru --}}
        <form method="POST" action="{{ route('admin.vouchers.store') }}"
              class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs p-4 rounded-2xl bg-slate-50 border border-slate-200">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kode Promo</label>
                <input type="text" name="code" value="{{ old('code') }}" required placeholder="Mis: HEMAT20"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 uppercase font-bold focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Judul Promo</label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="Diskon Makan Siang"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Tipe Diskon</label>
                <select name="discount_type" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
                    <option value="fixed" @selected(old('discount_type') === 'fixed')>Potongan Rupiah (Fixed)</option>
                    <option value="percentage" @selected(old('discount_type') === 'percentage')>Persentase (%)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nilai Diskon</label>
                <input type="number" name="discount_value" value="{{ old('discount_value') }}" min="1" required placeholder="Mis: 10000 / 20"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Min. Belanja (Rp)</label>
                <input type="number" name="min_order" value="{{ old('min_order', 25000) }}" min="0" required
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Maks. Diskon (Opsional)</label>
                <input type="number" name="max_discount" value="{{ old('max_discount') }}" min="0" placeholder="Khusus tipe %"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kuota Pemakaian</label>
                <input type="number" name="quota" value="{{ old('quota', 100) }}" min="1" required
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Berlaku Hingga (Opsional)</label>
                <input type="date" name="expires_at" value="{{ old('expires_at') }}"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex justify-end pt-1">
                <button type="submit"
                        class="rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold px-6 py-2.5 transition cursor-pointer">
                    + Terbitkan Promo Diskon
                </button>
            </div>
        </form>

        {{-- Daftar Promo Diskon --}}
        <div class="divide-y divide-slate-100 text-xs sm:text-sm">
            @forelse($vouchers as $voucher)
                @php
                    $voucherPayload = [
                        'id' => $voucher->id,
                        'code' => $voucher->code,
                        'title' => $voucher->title,
                        'discount_type' => $voucher->discount_type,
                        'discount_value' => $voucher->discount_value,
                        'min_order' => $voucher->min_order,
                        'max_discount' => $voucher->max_discount,
                        'quota' => $voucher->quota,
                        'expires_at' => $voucher->expires_at?->format('Y-m-d'),
                    ];
                @endphp
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-900 text-white font-extrabold text-xs tracking-wide">{{ $voucher->code }}</span>
                            <span class="font-extrabold text-slate-900">{{ $voucher->title }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Diskon:
                            <strong class="text-gofood-green">
                                {{ $voucher->discount_type === 'percentage' ? $voucher->discount_value.'%' : 'Rp '.number_format($voucher->discount_value, 0, ',', '.') }}
                            </strong>
                            @if($voucher->discount_type === 'percentage' && $voucher->max_discount)
                                (maks Rp {{ number_format($voucher->max_discount, 0, ',', '.') }})
                            @endif
                            • Min. belanja Rp {{ number_format($voucher->min_order, 0, ',', '.') }}
                            • Terpakai {{ $voucher->used_count }}/{{ $voucher->quota }}
                            @if($voucher->expires_at)
                                • Exp {{ $voucher->expires_at->format('d M Y') }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.vouchers.toggle', $voucher) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $voucher->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                {{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>

                        <button type="button"
                                @click="openEditModal(@js($voucherPayload))"
                                class="px-3.5 py-1.5 rounded-full border border-slate-300 bg-white hover:border-gofood-green hover:text-gofood-green text-xs font-bold text-slate-700 transition cursor-pointer">
                            Edit
                        </button>

                        <button type="button"
                                @click="openDeleteVoucherModal(@js([
                                    'id' => $voucher->id,
                                    'code' => $voucher->code,
                                    'title' => $voucher->title,
                                    'discountText' => $voucher->discount_type === 'percentage' ? $voucher->discount_value.'%' : 'Rp '.number_format($voucher->discount_value, 0, ',', '.'),
                                ]))"
                                class="px-3.5 py-1.5 rounded-full border border-red-200 bg-white hover:bg-red-600 hover:text-white hover:border-red-600 text-xs font-bold text-red-600 transition cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <p class="text-slate-500 py-4 text-center text-xs">Belum ada voucher promo diskon.</p>
            @endforelse
        </div>
    </section>

    {{-- 4. Pengaturan Tarif Ongkir, Komisi & Timer --}}
    <section x-show="activeTab === 'all' || activeTab === 'settings'"
             id="pengaturan-platform"
             class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">⚙️ Pengaturan Tarif Ongkir, Komisi &amp; Timer</h2>
            <p class="text-xs text-slate-500 mt-0.5">Atur tarif dasar ongkir, biaya layanan, komisi mitra, serta timeout dispatch.</p>
        </div>
        <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            @csrf
            <div>
                <label class="font-bold text-slate-600">Tarif Dasar Ongkir (Rp)</label>
                <input type="number" name="base_fee" value="{{ $adminSettings['base_fee'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Tarif Ongkir per Km (Rp)</label>
                <input type="number" name="per_km_fee" value="{{ $adminSettings['per_km_fee'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Radius Maksimal Layanan (Km)</label>
                <input type="number" step="0.5" name="max_radius_km" value="{{ $adminSettings['max_radius_km'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Biaya Layanan Platform (Rp)</label>
                <input type="number" name="service_fee" value="{{ $adminSettings['service_fee'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Komisi Platform dari Resto (%)</label>
                <input type="number" name="merchant_commission_percent" value="{{ $adminSettings['merchant_commission_percent'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Komisi Platform dari Kurir (%)</label>
                <input type="number" name="driver_commission_percent" value="{{ $adminSettings['driver_commission_percent'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Timeout Konfirmasi Resto (Detik)</label>
                <input type="number" name="merchant_accept_timeout_sec" value="{{ $adminSettings['merchant_accept_timeout_sec'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div>
                <label class="font-bold text-slate-600">Timeout Tawaran Kurir (Detik)</label>
                <input type="number" name="driver_offer_timeout_sec" value="{{ $adminSettings['driver_offer_timeout_sec'] }}" required
                       class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex justify-end pt-1">
                <button type="submit"
                        class="px-6 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold transition cursor-pointer">
                    Simpan Pengaturan Platform
                </button>
            </div>
        </form>
    </section>

    {{-- Modal Edit Promo Diskon --}}
    <div x-show="editModalOpen"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="edit-voucher-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div x-show="editModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black/45 backdrop-blur-xs"
             @click="editModalOpen = false"></div>
        <div x-show="editModalOpen"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-95 translate-y-3"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 id="edit-voucher-title" class="text-lg font-extrabold text-slate-900">Edit Promo Diskon</h3>
                    <p class="text-xs text-slate-500">Perbarui kode, nilai diskon, batas minimum, atau kuota promo.</p>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-500 font-bold cursor-pointer">✕</button>
            </div>

            <form method="POST" :action="`${updateBaseUrl}/${editForm.id}`" class="space-y-3 text-xs">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Promo</label>
                        <input type="text" name="code" x-model="editForm.code" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 uppercase font-bold focus:border-gofood-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Judul Promo</label>
                        <input type="text" name="title" x-model="editForm.title" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tipe Diskon</label>
                        <select name="discount_type" x-model="editForm.discount_type"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 focus:border-gofood-green focus:outline-none">
                            <option value="fixed">Potongan Rupiah (Fixed)</option>
                            <option value="percentage">Persentase (%)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nilai Diskon</label>
                        <input type="number" name="discount_value" x-model.number="editForm.discount_value" min="1" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Min. Belanja (Rp)</label>
                        <input type="number" name="min_order" x-model.number="editForm.min_order" min="0" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Maks. Diskon (Opsional)</label>
                        <input type="number" name="max_discount" x-model="editForm.max_discount" min="0"
                               :disabled="editForm.discount_type === 'fixed'"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 disabled:bg-slate-100 focus:border-gofood-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kuota</label>
                        <input type="number" name="quota" x-model.number="editForm.quota" min="1" required
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Berlaku Hingga</label>
                        <input type="date" name="expires_at" x-model="editForm.expires_at"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-gofood-green focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="editModalOpen = false"
                            class="px-4 py-2 rounded-full border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Promo Diskon (Animated) --}}
    <div x-show="deleteVoucherModalOpen"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="delete-voucher-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div x-show="deleteVoucherModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black/45 backdrop-blur-xs"
             @click="deleteVoucherModalOpen = false"></div>
        <div x-show="deleteVoucherModalOpen"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-90 translate-y-3"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-red-100 space-y-4">
            <div class="flex items-start gap-3.5">
                <span class="w-11 h-11 rounded-2xl bg-red-50 text-gofood-red flex items-center justify-center shrink-0 animate-pulse">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h3 id="delete-voucher-title" class="text-lg font-extrabold text-slate-900">Hapus Promo Diskon?</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Promo berikut akan dihapus permanen dan tidak lagi bisa digunakan pelanggan saat checkout:
                    </p>
                    <div class="mt-2.5 inline-flex flex-wrap items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                        <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white font-extrabold" x-text="deleteTargetVoucher.code"></span>
                        <span class="font-bold text-slate-800" x-text="deleteTargetVoucher.title"></span>
                        <span class="font-extrabold text-gofood-green" x-text="deleteTargetVoucher.discountText"></span>
                    </div>
                </div>
            </div>

            <form method="POST" :action="`${deleteVoucherBaseUrl}/${deleteTargetVoucher.id}`" class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-slate-100">
                @csrf
                @method('DELETE')
                <button type="button"
                        @click="deleteVoucherModalOpen = false"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-full border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-gofood-red hover:bg-red-700 active:scale-[0.98] text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                    Ya, Hapus Promo
                </button>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Akun Mitra --}}
    <div x-show="deleteUserModalOpen"
         x-cloak
         role="dialog"
         aria-modal="true"
         aria-labelledby="partners-delete-user-title"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div x-show="deleteUserModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-black/45 backdrop-blur-xs"
             @click="deleteUserModalOpen = false"></div>
        <div x-show="deleteUserModalOpen"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 scale-95 translate-y-3"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-red-100 space-y-4">
            <div>
                <h3 id="partners-delete-user-title" class="text-lg font-extrabold text-slate-900">Hapus Akun Mitra?</h3>
                <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                    Akun <strong x-text="deleteTargetUser.name"></strong> (<span x-text="deleteTargetUser.roleLabel"></span> • <span x-text="deleteTargetUser.email"></span>) akan dihapus permanen beserta seluruh data terkaitnya.
                </p>
            </div>

            <form method="POST" :action="`${deleteUserBaseUrl}/${deleteTargetUser.id}`" class="space-y-4">
                @csrf
                @method('DELETE')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Ketik <span class="font-extrabold text-red-600">HAPUS</span> untuk konfirmasi
                    </label>
                    <input type="text"
                           x-model="deleteUserConfirmText"
                           placeholder="Ketik HAPUS"
                           autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm uppercase font-bold focus:border-red-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="deleteUserModalOpen = false"
                            class="px-4 py-2 rounded-full border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="deleteUserConfirmText.trim().toUpperCase() !== 'HAPUS'"
                            class="px-5 py-2 rounded-full bg-red-600 hover:bg-red-700 disabled:opacity-45 disabled:cursor-not-allowed text-white text-xs font-extrabold cursor-pointer">
                        Ya, Hapus Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
