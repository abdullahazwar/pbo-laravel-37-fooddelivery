@extends('layouts.app')

@section('title', 'Dasbor Mitra Restoran — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    {{-- Header & Open/Close Toggle --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Dasbor Mitra Restoran</span>
                @if(!$restaurant->is_verified)
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Menunggu Verifikasi Admin</span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $restaurant->name }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $restaurant->address }} • Jam {{ $restaurant->open_time }} - {{ $restaurant->close_time }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('restaurants.show', $restaurant->slug) }}" target="_blank"
               class="px-4 py-2.5 rounded-full border border-[#00880D] text-[#00880D] hover:bg-[#E8F5E9] font-bold text-sm transition">
                Lihat Halaman Toko ↗
            </a>
            <form method="POST" action="{{ route('merchant.toggle-open') }}">
                @csrf
                <button type="submit"
                        class="px-5 py-2.5 rounded-full font-bold text-sm shadow transition {{ $restaurant->is_open ? 'bg-[#00880D] hover:bg-[#006C0A] text-white' : 'bg-[#EE2737] hover:bg-red-700 text-white' }}">
                    {{ $restaurant->is_open ? '🟢 Status: BUKA (Klik untuk Tutup)' : '🔴 Status: TUTUP (Klik untuk Buka)' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Incoming & Active Orders --}}
    <section class="space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">Pesanan Masuk ({{ $orders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($orders as $order)
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-slate-900">#{{ $order->order_code }}</p>
                            <p class="text-xs text-slate-500">{{ $order->customer->name }} • {{ $order->recipient_phone }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                    </div>

                    <ul class="text-sm text-slate-700 space-y-1 border-y border-slate-100 py-2.5">
                        @foreach($order->items as $item)
                            <li class="flex justify-between">
                                <span>{{ $item->quantity }}x {{ $item->menu_name }}</span>
                                <span class="font-semibold">Rp {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if($order->notes)
                        <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">Catatan: {{ $order->notes }}</p>
                    @endif

                    <div class="flex items-center justify-between text-xs text-slate-600">
                        <span>Metode: <strong>{{ $order->payment?->methodLabel() }}</strong> ({{ $order->payment?->status }})</span>
                        <span class="text-sm font-extrabold text-[#F97316]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
                    </div>

                    @if($order->status === 'waiting_merchant')
                        <div class="pt-2 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('merchant.orders.accept', $order) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                    ✓ Terima & Siapkan
                                </button>
                            </form>
                            <form method="POST" action="{{ route('merchant.orders.reject', $order) }}" class="flex-1 flex gap-1.5">
                                @csrf
                                <input type="text" name="reject_reason" required placeholder="Alasan tolak (mis: bahan habis)"
                                       class="flex-1 rounded-full border border-slate-300 px-3 py-1.5 text-xs">
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Tolak</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada pesanan masuk.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Menu Management & Profile --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Menu List + Add Form --}}
        <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            <h2 class="text-lg font-extrabold text-slate-900">Manajemen Menu ({{ $menus->count() }})</h2>

            @if($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs text-red-700 space-y-1">
                    <p class="font-bold">Gagal menyimpan data:</p>
                    @foreach($errors->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('merchant.menus.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                @csrf
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama Menu" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="text" name="price" value="{{ old('price') }}" required inputmode="numeric" placeholder="Harga (contoh: 24000)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <select name="category" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach($menuCategories as $cat)
                        <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <input type="url" name="image" value="{{ old('image') }}" placeholder="URL Foto (opsional)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Atau Upload Foto Menu (opsional, maks 2MB)</label>
                    <input type="file" name="image_file" accept="image/*" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                </div>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Deskripsi singkat menu" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <button type="submit" class="sm:col-span-2 py-2.5 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white text-sm font-bold transition">
                    + Tambah Menu Baru
                </button>
            </form>

            <div class="divide-y divide-slate-100">
                @foreach($menus as $menu)
                    <div class="py-3 space-y-2" x-data="{ editing: false }">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm">{{ $menu->name }}</p>
                                <p class="text-xs text-slate-500">{{ $menu->category }} • <span class="text-[#F97316] font-bold">Rp {{ number_format($menu->price, 0, ',', '.') }}</span></p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="editing = !editing"
                                        class="px-3 py-1 rounded-full text-xs font-bold border border-slate-200 text-slate-700 hover:bg-slate-50">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('merchant.menus.toggle-stock', $menu) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $menu->is_available ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                        {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('merchant.menus.destroy', $menu) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-bold text-red-600 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editing" x-cloak method="POST" action="{{ route('merchant.menus.update', $menu) }}" enctype="multipart/form-data"
                              class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $menu->name }}" required placeholder="Nama Menu" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="text" name="price" value="{{ $menu->price }}" required inputmode="numeric" placeholder="Harga" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <select name="category" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                @foreach($menuCategories as $cat)
                                    <option value="{{ $cat }}" {{ $menu->category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                            <input type="url" name="image" value="{{ $menu->image }}" placeholder="URL Foto (http/https)" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="file" name="image_file" accept="image/*" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1 text-xs">
                            <input type="text" name="description" value="{{ $menu->description }}" placeholder="Deskripsi singkat" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <div class="sm:col-span-2 flex justify-end gap-2">
                                <button type="button" @click="editing = false" class="px-3.5 py-1.5 rounded-full border border-slate-300 text-slate-600 text-xs font-bold">Batal</button>
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Profile Edit --}}
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 h-fit">
            <h2 class="text-lg font-extrabold text-slate-900">Profil Restoran</h2>
            <form method="POST" action="{{ route('merchant.profile.update') }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nama Restoran</label>
                    <input type="text" name="name" value="{{ $restaurant->name }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Kategori</label>
                    <select name="category" class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @foreach($restaurantCategories as $cat)
                            <option value="{{ $cat }}" {{ $restaurant->category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Alamat</label>
                    <input type="text" name="address" value="{{ $restaurant->address }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Jam Buka</label>
                        <input type="text" name="open_time" value="{{ $restaurant->open_time }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Jam Tutup</label>
                        <input type="text" name="close_time" value="{{ $restaurant->close_time }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $restaurant->description }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">
                    Simpan Profil
                </button>
            </form>
        </section>
    </div>
</div>
@endsection
