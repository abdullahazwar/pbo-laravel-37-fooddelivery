@extends('layouts.app')

@section('title', 'AntarRasa — Pesan Makanan Favoritmu Sekarang!')

@section('content')
<div x-data="homepageCatalog({
        apiUrl: @js(route('api.restaurants')),
        location: @js($location),
        activeOrderId: @js($activeOrder?->id),
        activeOrderStatusUrl: @js($activeOrder ? route('orders.status', $activeOrder) : null),
        initialActiveStatus: @js($activeOrder?->statusLabel())
     })"
     x-init="init()"
     @location-updated.window="onLocationUpdated($event.detail)">

    {{-- Location Permission Prompt Banner (Dismissible) --}}
    <div x-show="showLocationPrompt" x-cloak class="bg-orange-50 border-b border-orange-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
            <span class="text-slate-700">📍 Aktifkan lokasi GPS agar jarak restoran dan estimasi ongkir terhitung otomatis.</span>
            <div class="flex items-center gap-2">
                <button type="button" @click="$dispatch('open-location-modal'); showLocationPrompt = false"
                        class="px-3 py-1 rounded-full bg-[#F97316] text-white font-semibold hover:bg-orange-600">Atur Lokasi</button>
                <button type="button" @click="showLocationPrompt = false" class="text-slate-500 hover:text-slate-700 px-2">Nanti</button>
            </div>
        </div>
    </div>

    {{-- 2. Hero & Live Search Bar --}}
    <section class="bg-gradient-to-br from-orange-500 via-[#F97316] to-amber-500 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-xs font-semibold backdrop-blur-xs mb-3">
                    🔥 Pesan-Antar Cepat • Ongkir Transparan
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                    Makanan hangat dari dapur lokal, langsung ke pintu rumahmu
                </h1>
                <p class="text-orange-50 mt-2 text-sm sm:text-base">
                    Temukan restoran terdekat, pilih menu favorit, bayar QRIS atau COD, dan lacak kurir secara real-time.
                </p>

                {{-- Search Input --}}
                <div class="mt-6 flex items-center bg-white rounded-full p-1.5 shadow-lg max-w-xl">
                    <span class="pl-3.5 text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           @input.debounce.300ms="fetchRestaurants()"
                           placeholder="Cari nama restoran, ayam geprek, kopi, bakso..."
                           class="flex-1 px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:outline-none bg-transparent">
                    <button type="button" @click="fetchRestaurants()"
                            class="px-5 py-2 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-bold transition">
                        Cari
                    </button>
                </div>

                {{-- Slim Promo Strip --}}
                <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-orange-50">
                    <span class="px-3 py-1 rounded-full bg-black/15">🎉 Gratis Biaya Layanan untuk Mitra Baru</span>
                    <span class="px-3 py-1 rounded-full bg-black/15">💳 Mendukung QRIS, VA, E-Wallet & COD</span>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- 3. Active Order Banner (Kondisional) --}}
        @if($activeOrder)
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-lg shrink-0">⚡</span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Pesanan Aktif • {{ $activeOrder->restaurant->name }}</p>
                        <p class="text-sm sm:text-base font-bold text-slate-900">
                            #{{ $activeOrder->order_code }}
                            <span class="text-[#F97316]">(<span x-text="activeOrderStatus">{{ $activeOrder->statusLabel() }}</span>)</span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('orders.show', $activeOrder) }}"
                   class="inline-flex items-center justify-center px-5 py-2 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-bold transition shrink-0">
                    Lacak Pesanan →
                </a>
            </div>
        @endif

        {{-- 4. Horizontal Category Strip --}}
        <section>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                @php
                    $categoryIcons = [
                        'Semua' => '🍽️',
                        'Nasi & Lauk' => '🍚',
                        'Ayam & Bebek' => '🍗',
                        'Mie & Bakso' => '🍜',
                        'Minuman & Kopi' => '🧋',
                        'Camilan' => '🥟',
                        'Makanan Sehat' => '🥗',
                    ];
                @endphp
                @foreach(array_merge(['Semua'], $categories) as $cat)
                    <button type="button"
                            @click="selectCategory(@js($cat))"
                            :class="category === @js($cat)
                                ? 'bg-[#F97316] text-white border-[#F97316] shadow-sm'
                                : 'bg-white text-slate-700 border-slate-200 hover:border-orange-300'"
                            class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-full border text-sm font-semibold transition">
                        <span>{{ $categoryIcons[$cat] ?? '🍴' }}</span>
                        <span>{{ $cat }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- 5. Restaurant Listing Grid + Sort & Filter Bar --}}
        <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">🔥 Restoran Terdekat & Populer</h2>
                    <p class="text-xs text-slate-500" x-show="!loading" x-text="`Menampilkan ${restaurants.length} restoran di sekitarmu`"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    {{-- Toggle Buka Sekarang --}}
                    <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white border border-slate-200 text-sm font-semibold text-slate-700 cursor-pointer select-none">
                        <input type="checkbox" x-model="openOnly" @change="fetchRestaurants()" class="accent-[#F97316] w-4 h-4 rounded">
                        <span>Buka Sekarang</span>
                    </label>

                    {{-- Dropdown Urutkan --}}
                    <select x-model="sort" @change="fetchRestaurants()"
                            class="px-4 py-2 rounded-full bg-white border border-slate-200 text-sm font-semibold text-slate-700 focus:border-[#F97316] focus:outline-none">
                        <option value="nearest">Urutkan: Terdekat</option>
                        <option value="rating">Urutkan: Rating Tertinggi</option>
                        <option value="cheapest">Urutkan: Ongkir Termurah</option>
                    </select>
                </div>
            </div>

            {{-- Loading State (Skeleton Screen) --}}
            <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <template x-for="i in 4" :key="i">
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden animate-pulse">
                        <div class="aspect-video bg-slate-200"></div>
                        <div class="p-4 space-y-3">
                            <div class="h-4 bg-slate-200 rounded w-3/4"></div>
                            <div class="h-3 bg-slate-200 rounded w-1/2"></div>
                            <div class="h-3 bg-slate-200 rounded w-2/3"></div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Empty State --}}
            <div x-show="!loading && restaurants.length === 0" x-cloak
                 class="bg-white rounded-xl border border-slate-200 p-10 text-center">
                <div class="text-5xl mb-3">🍽️</div>
                <h3 class="text-lg font-bold text-slate-900">Restoran atau menu tidak ditemukan</h3>
                <p class="text-sm text-slate-500 mt-1">Coba ubah kata kunci pencarian atau reset filter yang aktif.</p>
                <button type="button" @click="resetFilters()"
                        class="mt-4 px-5 py-2.5 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-bold transition">
                    Reset Filter
                </button>
            </div>

            {{-- Restaurant Cards Grid --}}
            <div x-show="!loading && restaurants.length > 0" x-cloak
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <template x-for="resto in restaurants" :key="resto.id">
                    <a :href="resto.url"
                       class="group bg-white rounded-xl border border-slate-200/90 hover:border-orange-300 hover:shadow-md transition overflow-hidden flex flex-col">
                        <div class="relative aspect-video bg-slate-100 overflow-hidden">
                            <img :src="resto.cover_image || 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=800&q=80'"
                                 :alt="resto.name"
                                 :class="resto.is_open ? 'group-hover:scale-105' : 'grayscale opacity-75'"
                                 class="w-full h-full object-cover transition duration-300">
                            <span x-show="!resto.is_open"
                                  class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-red-600 text-white text-xs font-bold shadow">
                                Tutup
                            </span>
                            <span class="absolute bottom-2.5 right-2.5 px-2.5 py-1 rounded-full bg-white/95 text-slate-800 text-xs font-bold shadow-xs"
                                  x-text="resto.estimate_time">
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-slate-900 text-base truncate group-hover:text-[#F97316] transition" x-text="resto.name"></h3>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="resto.category"></p>

                            <div class="mt-2.5 flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <span class="text-amber-500">★ <span class="text-slate-800" x-text="Number(resto.rating).toFixed(1)"></span></span>
                                <span class="text-slate-300">•</span>
                                <span x-text="`${resto.distance_km} km`"></span>
                            </div>

                            {{-- Matched Menu Preview when searching --}}
                            <div x-show="resto.matched_menus && resto.matched_menus.length > 0" class="mt-2.5 flex flex-wrap gap-1">
                                <template x-for="m in resto.matched_menus" :key="m.name">
                                    <span class="px-2 py-0.5 rounded-full bg-orange-50 text-[#F97316] text-[11px] font-medium truncate max-w-full" x-text="m.name"></span>
                                </template>
                            </div>

                            <div class="mt-auto pt-3 flex items-center justify-between text-xs border-t border-slate-100">
                                <span :class="resto.is_open ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'"
                                      class="px-2.5 py-0.5 rounded-full font-bold"
                                      x-text="resto.is_open ? 'Buka' : 'Tutup'"></span>
                                <span class="font-semibold text-slate-700" x-text="`Ongkir Rp ${Number(resto.delivery_fee).toLocaleString('id-ID')}`"></span>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </section>
    </div>

    {{-- 6. Footer & CTA Mitra --}}
    <footer class="mt-14 bg-white border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-xl bg-orange-50 border border-orange-100 p-5 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900">Punya Usaha Kuliner?</h3>
                        <p class="text-sm text-slate-600 mt-0.5">Jangkau lebih banyak pelanggan lokal di sekitarmu.</p>
                    </div>
                    <a href="{{ route('register', ['role' => 'merchant']) }}"
                       class="shrink-0 px-4 py-2.5 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-xs sm:text-sm font-bold transition">
                        Daftar Mitra Restoran
                    </a>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-5 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="font-extrabold text-slate-900">Ingin Penghasilan Tambahan?</h3>
                        <p class="text-sm text-slate-600 mt-0.5">Waktu fleksibel, ongkir langsung masuk catatan pendapatan.</p>
                    </div>
                    <a href="{{ route('register', ['role' => 'courier']) }}"
                       class="shrink-0 px-4 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold transition">
                        Gabung Jadi Kurir
                    </a>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <p>© {{ date('Y') }} AntarRasa — Web Aplikasi Layanan Pesan-Antar Makanan.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" class="hover:text-[#F97316]">Beranda</a>
                    <a href="{{ route('register', ['role' => 'merchant']) }}" class="hover:text-[#F97316]">Mitra Restoran</a>
                    <a href="{{ route('register', ['role' => 'courier']) }}" class="hover:text-[#F97316]">Kurir</a>
                    <a href="{{ route('login') }}" class="hover:text-[#F97316]">Masuk</a>
                </div>
            </div>
        </div>
    </footer>
</div>
@endsection

@push('scripts')
<script>
    function homepageCatalog(config) {
        return {
            restaurants: [],
            loading: true,
            search: '',
            category: 'Semua',
            openOnly: false,
            sort: 'nearest',
            lat: config.location.lat,
            lng: config.location.lng,
            showLocationPrompt: true,
            activeOrderStatus: config.initialActiveStatus,
            init() {
                this.fetchRestaurants();
                if (config.activeOrderStatusUrl) {
                    setInterval(() => this.pollActiveOrder(), 5000);
                }
            },
            async fetchRestaurants() {
                this.loading = true;
                const params = new URLSearchParams({
                    q: this.search,
                    category: this.category,
                    open_only: this.openOnly ? '1' : '0',
                    sort: this.sort,
                    lat: this.lat,
                    lng: this.lng,
                });
                const res = await fetch(`${config.apiUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    this.restaurants = data.restaurants;
                }
                this.loading = false;
            },
            selectCategory(cat) {
                this.category = cat;
                this.fetchRestaurants();
            },
            resetFilters() {
                this.search = '';
                this.category = 'Semua';
                this.openOnly = false;
                this.sort = 'nearest';
                this.fetchRestaurants();
            },
            onLocationUpdated(loc) {
                this.lat = loc.lat;
                this.lng = loc.lng;
                this.showLocationPrompt = false;
                this.fetchRestaurants();
            },
            async pollActiveOrder() {
                const res = await fetch(config.activeOrderStatusUrl, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.activeOrderStatus = data.status_label;
                }
            }
        };
    }
</script>
@endpush
