@extends('layouts.app')

@section('title', 'Manajemen Menu Restoran — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wide text-gofood-green">Manajemen Menu & Toko</span>
            <h1 class="text-2xl font-extrabold text-slate-900">{{ $restaurant->name }}</h1>
        </div>
        <a href="{{ route('restaurants.show', $restaurant->slug) }}" target="_blank"
           class="px-4 py-2 rounded-full border border-gofood-green text-gofood-green hover:bg-[#E8F5E9] font-bold text-xs sm:text-sm transition">
            Lihat Toko ↗
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section id="menu" class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            <h2 class="text-lg font-extrabold text-slate-900">Manajemen Menu, Varian & Stok ({{ $menus->count() }})</h2>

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
                <input type="number" name="stock" value="{{ old('stock', 30) }}" min="0" placeholder="Stok Porsi" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="text" name="options_text" value="{{ old('options_text') }}" placeholder="Varian (opsional): Level Pedas: Level 1, Level 5 (+Rp2.000)" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                <input type="url" name="image" value="{{ old('image') }}" placeholder="URL Foto (opsional, http/https)" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Atau Upload Foto Menu (opsional, maks 2MB)</label>
                    <input type="file" name="image_file" accept="image/*" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                </div>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Deskripsi singkat menu" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <button type="submit" class="sm:col-span-2 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-bold transition">
                    + Tambah Menu Baru
                </button>
            </form>

            <div class="divide-y divide-slate-100">
                @foreach($menus as $menu)
                    @php
                        $optionsStr = '';
                        if (is_array($menu->options)) {
                            $chunks = [];
                            foreach ($menu->options as $g => $c) {
                                if (is_array($c)) $chunks[] = $g . ': ' . implode(', ', $c);
                            }
                            $optionsStr = implode(' | ', $chunks);
                        }
                    @endphp
                    <div class="py-3 space-y-2" x-data="{ editing: false }">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm">{{ $menu->name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $menu->category }} • <span class="text-[#F97316] font-bold">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                    • Stok: <strong>{{ $menu->stock }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="editing = !editing"
                                        class="px-3 py-1 rounded-full text-xs font-bold border border-slate-200 text-slate-700 hover:bg-slate-50">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('merchant.menus.toggle-stock', $menu) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $menu->is_available && $menu->stock > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                        {{ $menu->is_available && $menu->stock > 0 ? 'Tersedia' : 'Habis' }}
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
                            <input type="number" name="stock" value="{{ $menu->stock }}" min="0" placeholder="Stok" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="text" name="options_text" value="{{ $optionsStr }}" placeholder="Varian" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="url" name="image" value="{{ $menu->image }}" placeholder="URL Foto (http/https)" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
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
