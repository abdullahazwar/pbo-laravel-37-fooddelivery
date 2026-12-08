@extends('layouts.app')

@section('title', 'Cicipin macam-macam resto paling top — AntarRasa')

@section('content')
<div x-data="homepageCatalog({
        apiUrl: @js(route('api.restaurants')),
        location: @js($location),
        canOrder: @js(auth()->check() && auth()->user()->isCustomer()),
        activeOrderId: @js($activeOrder?->id),
        activeOrderStatusUrl: @js($activeOrder ? route('orders.status', $activeOrder) : null),
        initialActiveStatus: @js($activeOrder?->statusLabel())
     })"
     x-init="init()"
     @location-updated.window="onLocationUpdated($event.detail)">

    {{-- 1. GoFood-Style Hero Banner with Culinary Photography & Floating Location/Search Card --}}
    <section class="relative">
        <div class="relative min-h-85 sm:min-h-97.5 flex items-center bg-[#101820] overflow-hidden">
            <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=1600&q=80"
                 alt="Kuliner favorit"
                 class="absolute inset-0 w-full h-full object-cover opacity-50">
            <div class="absolute inset-0 bg-linear-to-t from-black/80 via-black/45 to-black/30"></div>

            <div class="relative max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-10 pb-24 sm:pb-28">
                <div class="max-w-2xl space-y-3">
                    <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight leading-[1.12]">
                        Cicipin macam-macam resto paling top
                    </h1>
                    <p class="text-white/90 text-sm sm:text-base font-medium max-w-xl">
                        Dari ayam geprek, kopi susu, hingga nasi padang favorit—pesan cepat, bayar QRIS atau COD, dan lacak kurir secara langsung.
                    </p>
                </div>
            </div>
        </div>

        {{-- Floating Elevated White Location & Search Card (GoFood Signature) --}}
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-14 relative z-20">
            <div class="bg-white rounded-3xl shadow-xl border border-[#EAEAEA] p-4 sm:p-5">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    {{-- Location Trigger --}}
                    <button type="button"
                            @click="$dispatch('open-location-modal')"
                            class="md:col-span-5 flex items-center gap-3 px-4 py-3 rounded-2xl bg-[#F7F7F7] hover:bg-[#EFEFEF] border border-[#E8E8E8] text-left transition min-w-0">
                        <span class="w-9 h-9 rounded-full bg-red-50 text-gofood-red flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wide text-gofood-muted">Lokasimu</span>
                            <span class="block text-sm font-bold text-gofood-ink truncate" x-text="locationAddress"></span>
                        </div>
                    </button>

                    {{-- Search Input --}}
                    <div class="md:col-span-5 flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-[#F7F7F7] border border-[#E8E8E8] focus-within:border-gofood-green focus-within:bg-white transition">
                        <svg class="w-5 h-5 text-gofood-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text"
                               x-model="search"
                               @input.debounce.300ms="onSearchInput()"
                               @keydown.enter.prevent="scrollToCatalog()"
                               placeholder="Lagi mau makan apa?"
                               class="w-full text-sm font-medium text-gofood-ink placeholder-[#8C8C8C] bg-transparent focus:outline-none">
                        <button type="button" x-show="search" x-cloak @click="search=''; fetchRestaurants()" class="text-xs text-gofood-muted hover:text-gofood-ink">✕</button>
                    </div>

                    {{-- Green CTA Button --}}
                    <div class="md:col-span-2">
                        <button type="button" @click="scrollToCatalog()"
                                class="w-full py-3.5 px-5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold text-sm shadow-sm transition">
                            Eksplor
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12 space-y-10 min-w-0">

        {{-- 2. Gojek-Style Balance Card --}}
        @auth
            @php
                $homeUser = auth()->user();
                $homeBalance = \App\Support\RoleMenu::balanceFor($homeUser);
            @endphp
            <section class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xs p-3.5 sm:p-4 flex items-center justify-between gap-3">
                <a href="{{ route(\App\Support\RoleMenu::dashboardRouteName($homeUser)) }}#saldo"
                   class="flex items-center gap-3 shrink-0 group">
                    <span class="w-10 h-10 rounded-xl bg-[#E8F5E9] text-gofood-green flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm13 5h5m-3 0h.01"/></svg>
                    </span>
                    <div>
                        <span class="block text-[11px] font-bold text-gofood-muted group-hover:text-gofood-green">Total Saldo {{ \App\Support\RoleMenu::roleLabel($homeUser) }}</span>
                        <span class="block text-base sm:text-lg font-extrabold text-gofood-ink">Rp {{ number_format($homeBalance, 0, ',', '.') }}</span>
                    </div>
                </a>
            </section>
        @endauth

        {{-- 2.5 Conditional Active Order Banner --}}
        @if($activeOrder)
            <div class="rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <span class="w-11 h-11 rounded-full bg-gofood-green text-white flex items-center justify-center text-lg shrink-0 shadow-xs">🛵</span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-gofood-green-dark">Pesanan Aktif • {{ $activeOrder->restaurant->name }}</p>
                        <p class="text-sm sm:text-base font-extrabold text-gofood-ink">
                            #{{ $activeOrder->order_code }}
                            <span class="text-gofood-green">— <span x-text="activeOrderStatus">{{ $activeOrder->statusLabel() }}</span></span>
                        </p>
                    </div>
                </div>
                <a href="{{ route('orders.show', $activeOrder) }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-extrabold transition shrink-0">
                    Lacak Pesanan →
                </a>
            </div>
        @endif

        {{-- 3. GoFood Signature Curated Quick-Collection Cards ("Pilihan buat kamu") --}}
        <section class="space-y-4 min-w-0" x-data="{ scrollStrip(dir) { $refs.presetTrack.scrollBy({ left: dir * 280, behavior: 'smooth' }); } }">
            <div class="flex items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-gofood-ink">Pilihan buat kamu</h2>
                    <p class="text-xs sm:text-sm text-gofood-muted mt-0.5">Langsung pilih koleksi resto yang paling cocok sama mood-mu</p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="scrollStrip(-1)" aria-label="Gulir pilihan ke kiri"
                            class="w-8 h-8 rounded-full border border-[#E8E8E8] bg-white hover:border-gofood-green text-gofood-ink flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" @click="scrollStrip(1)" aria-label="Gulir pilihan ke kanan"
                            class="w-8 h-8 rounded-full border border-[#E8E8E8] bg-white hover:border-gofood-green text-gofood-ink flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <div x-ref="presetTrack"
                 class="flex lg:grid lg:grid-cols-6 gap-3 overflow-x-auto no-scrollbar touch-pan-x overscroll-x-contain p-1.5 -m-1.5">
                <button type="button" @click="applyPreset('nearest')"
                        :class="activePreset === 'nearest' ? 'ring-2 ring-gofood-green bg-[#F2FBF3]' : 'bg-white hover:shadow-md'"
                        class="w-36 sm:w-40 lg:w-auto shrink-0 snap-start rounded-2xl border border-[#EAEAEA] p-4 text-left transition flex flex-col justify-between gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-red-50 text-2xl flex items-center justify-center">📍</span>
                    <div>
                        <p class="font-extrabold text-sm text-gofood-ink">Terdekat</p>
                        <p class="text-[11px] text-gofood-muted mt-0.5">Cepat sampai</p>
                    </div>
                </button>

                <button type="button" @click="applyPreset('rating')"
                        :class="activePreset === 'rating' ? 'ring-2 ring-gofood-green bg-[#F2FBF3]' : 'bg-white hover:shadow-md'"
                        class="w-36 sm:w-40 lg:w-auto shrink-0 snap-start rounded-2xl border border-[#EAEAEA] p-4 text-left transition flex flex-col justify-between gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-amber-50 text-2xl flex items-center justify-center">⭐</span>
                    <div>
                        <p class="font-extrabold text-sm text-gofood-ink">Terlaris</p>
                        <p class="text-[11px] text-gofood-muted mt-0.5">Rating 4.8+</p>
                    </div>
                </button>

                <button type="button" @click="applyPreset('cheapest')"
                        :class="activePreset === 'cheapest' ? 'ring-2 ring-gofood-green bg-[#F2FBF3]' : 'bg-white hover:shadow-md'"
                        class="w-36 sm:w-40 lg:w-auto shrink-0 snap-start rounded-2xl border border-[#EAEAEA] p-4 text-left transition flex flex-col justify-between gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-emerald-50 text-2xl flex items-center justify-center">🏷️</span>
                    <div>
                        <p class="font-extrabold text-sm text-gofood-ink">Ongkir Hemat</p>
                        <p class="text-[11px] text-gofood-muted mt-0.5">Mulai Rp4.000</p>
                    </div>
                </button>

                <button type="button" @click="applyPreset('open')"
                        :class="activePreset === 'open' ? 'ring-2 ring-gofood-green bg-[#F2FBF3]' : 'bg-white hover:shadow-md'"
                        class="w-36 sm:w-40 lg:w-auto shrink-0 snap-start rounded-2xl border border-[#EAEAEA] p-4 text-left transition flex flex-col justify-between gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-green-50 text-2xl flex items-center justify-center">⚡</span>
                    <div>
                        <p class="font-extrabold text-sm text-gofood-ink">Buka Sekarang</p>
                        <p class="text-[11px] text-gofood-muted mt-0.5">Siap langsung masak</p>
                    </div>
                </button>

                <button type="button" @click="selectCategory('Minuman & Kopi')"
                        :class="category === 'Minuman & Kopi' ? 'ring-2 ring-gofood-green bg-[#F2FBF3]' : 'bg-white hover:shadow-md'"
                        class="w-36 sm:w-40 lg:w-auto shrink-0 snap-start rounded-2xl border border-[#EAEAEA] p-4 text-left transition flex flex-col justify-between gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-orange-50 text-2xl flex items-center justify-center">🧋</span>
                    <div>
                        <p class="font-extrabold text-sm text-gofood-ink">Ngopi & Segar</p>
                        <p class="text-[11px] text-gofood-muted mt-0.5">Kopi & minuman</p>
                    </div>
                </button>

                <button type="button" @click="selectCategory('Makanan Sehat')"
                        :class="category === 'Makanan Sehat' ? 'ring-2 ring-gofood-green bg-[#F2FBF3]' : 'bg-white hover:shadow-md'"
                        class="w-36 sm:w-40 lg:w-auto shrink-0 snap-start rounded-2xl border border-[#EAEAEA] p-4 text-left transition flex flex-col justify-between gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-lime-50 text-2xl flex items-center justify-center">🥗</span>
                    <div>
                        <p class="font-extrabold text-sm text-gofood-ink">Menu Sehat</p>
                        <p class="text-[11px] text-gofood-muted mt-0.5">Salad & bowl</p>
                    </div>
                </button>
            </div>
        </section>

        {{-- 4. GoFood Signature Circular Food Photo Category Strip ("Aneka kuliner menarik") --}}
        <section class="space-y-4 min-w-0" x-data="{ scrollCats(dir) { $refs.catTrack.scrollBy({ left: dir * 260, behavior: 'smooth' }); } }">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl sm:text-2xl font-extrabold text-gofood-ink">Aneka kuliner menarik</h2>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="scrollCats(-1)" aria-label="Gulir kategori ke kiri"
                            class="w-8 h-8 rounded-full border border-[#E8E8E8] bg-white hover:border-gofood-green text-gofood-ink flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" @click="scrollCats(1)" aria-label="Gulir kategori ke kanan"
                            class="w-8 h-8 rounded-full border border-[#E8E8E8] bg-white hover:border-gofood-green text-gofood-ink flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            @php
                $categoryPhotos = [
                    'Semua' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=240&q=80',
                    'Nasi & Lauk' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=240&q=80',
                    'Ayam & Bebek' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?auto=format&fit=crop&w=240&q=80',
                    'Mie & Bakso' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=240&q=80',
                    'Minuman & Kopi' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=240&q=80',
                    'Camilan' => 'https://images.unsplash.com/photo-1563245372-f21724e3856d?auto=format&fit=crop&w=240&q=80',
                    'Makanan Sehat' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=240&q=80',
                ];
            @endphp

            <div x-ref="catTrack" class="flex items-start gap-5 overflow-x-auto no-scrollbar touch-pan-x overscroll-x-contain px-2 pt-2 pb-2 -mx-2">
                @foreach(array_merge(['Semua'], $categories) as $cat)
                    <button type="button"
                            @click="selectCategory(@js($cat))"
                            class="group shrink-0 flex flex-col items-center gap-2.5 w-20 sm:w-24 focus:outline-none">
                        <div :class="category === @js($cat)
                                ? 'ring-[3px] ring-gofood-green ring-offset-2'
                                : 'ring-1 ring-[#E8E8E8] group-hover:ring-gofood-green/60'"
                             class="w-16 h-16 sm:w-20 sm:h-20 rounded-full overflow-hidden bg-[#F7F7F7] transition">
                            <img src="{{ $categoryPhotos[$cat] ?? $categoryPhotos['Semua'] }}"
                                 alt="{{ $cat }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <span :class="category === @js($cat) ? 'text-gofood-green font-extrabold' : 'text-gofood-ink font-semibold'"
                              class="text-xs text-center leading-snug">
                            {{ $cat }}
                        </span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- 4.5 Menu Terbaru dari Mitra (Langsung Tampil di Beranda Pelanggan) --}}
        @if(isset($latestMenus) && $latestMenus->isNotEmpty())
            <section class="space-y-4" x-data="{ scrollLatest(dir) { $refs.latestTrack.scrollBy({ left: dir * 320, behavior: 'smooth' }); } }">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-gofood-ink">Menu terbaru dari mitra</h2>
                        <p class="text-xs sm:text-sm text-gofood-muted mt-0.5">Menu yang baru ditambahkan mitra restoran langsung tampil di sini</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" @click="scrollLatest(-1)" aria-label="Gulir menu terbaru ke kiri"
                                class="w-8 h-8 rounded-full border border-[#E8E8E8] bg-white hover:border-gofood-green text-gofood-ink flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" @click="scrollLatest(1)" aria-label="Gulir menu terbaru ke kanan"
                                class="w-8 h-8 rounded-full border border-[#E8E8E8] bg-white hover:border-gofood-green text-gofood-ink flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                <div x-ref="latestTrack" class="flex gap-4 overflow-x-auto no-scrollbar touch-pan-x overscroll-x-contain px-1.5 py-2 -mx-1.5">
                    @foreach($latestMenus as $menu)
                        <div class="w-72 sm:w-80 shrink-0 snap-start bg-white rounded-2xl border border-[#EAEAEA] hover:border-[#D0D0D0] hover:shadow-md transition p-3.5 flex flex-col justify-between gap-3">
                            <div class="flex gap-3">
                                <a href="{{ route('restaurants.show', $menu->restaurant->slug) }}" class="shrink-0">
                                    <img src="{{ $menu->image ?: ($menu->restaurant->cover_image ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80') }}"
                                         alt="{{ $menu->name }}"
                                         class="w-20 h-20 rounded-xl object-cover bg-[#F7F7F7]">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('restaurants.show', $menu->restaurant->slug) }}"
                                       class="font-extrabold text-sm text-gofood-ink hover:text-gofood-green line-clamp-1">
                                        {{ $menu->name }}
                                    </a>
                                    <a href="{{ route('restaurants.show', $menu->restaurant->slug) }}"
                                       class="block text-[11px] font-semibold text-gofood-muted hover:text-gofood-green truncate mt-0.5">
                                        {{ $menu->restaurant->name }}
                                    </a>
                                    @if($menu->description)
                                        <p class="text-[11px] text-gofood-muted line-clamp-2 mt-1">{{ $menu->description }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-2.5 border-t border-[#F2F2F2]">
                                <span class="font-extrabold text-sm text-gofood-ink">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                @if($menu->restaurant->is_open)
                                    @if(auth()->check() && auth()->user()->isCustomer())
                                        <button type="button"
                                                @click="quickAddToCart({{ $menu->id }})"
                                                class="px-4 py-1.5 rounded-full border-2 border-gofood-green text-gofood-green hover:bg-gofood-green hover:text-white text-xs font-extrabold transition">
                                            Tambah
                                        </button>
                                    @endif
                                @else
                                    <span class="text-[11px] font-bold text-gofood-red">Resto Tutup</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Toast Feedback for Quick Add --}}
        <div x-show="toast" x-cloak class="fixed bottom-20 md:bottom-5 right-5 z-50 bg-[#101820] text-white px-5 py-3 rounded-full shadow-xl text-sm font-bold" x-text="toast"></div>

        {{-- 5. GoFood Restaurant Listing Grid --}}
        <section id="katalog-resto" class="space-y-5 scroll-mt-24">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-gofood-ink">Rekomendasi resto buat kamu</h2>
                    <p class="text-xs sm:text-sm text-gofood-muted mt-0.5" x-show="!loading"
                       x-text="search.trim() !== ''
                            ? `Ditemukan ${menus.length} menu dan ${restaurants.length} restoran untuk &quot;${search.trim()}&quot;`
                            : (category !== 'Semua'
                                ? `Menampilkan ${restaurants.length} restoran untuk kategori &quot;${category}&quot;`
                                : `Menampilkan ${restaurants.length} restoran terbaik di sekitarmu`)"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#F7F7F7] hover:bg-[#EFEFEF] border border-[#E8E8E8] text-xs sm:text-sm font-bold text-gofood-ink cursor-pointer select-none transition">
                        <input type="checkbox" x-model="openOnly" @change="fetchRestaurants()" class="accent-gofood-green w-4 h-4 rounded">
                        <span>Buka Sekarang</span>
                    </label>

                    <select x-model="sort" @change="fetchRestaurants()"
                            class="px-4 py-2 rounded-full bg-[#F7F7F7] border border-[#E8E8E8] text-xs sm:text-sm font-bold text-gofood-ink focus:border-gofood-green focus:outline-none">
                        <option value="nearest">Terdekat</option>
                        <option value="rating">Rating Tertinggi</option>
                        <option value="cheapest">Ongkir Termurah</option>
                    </select>
                </div>
            </div>

            {{-- Skeleton Loading --}}
            <div x-show="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <template x-for="i in 4" :key="i">
                    <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden animate-pulse">
                        <div class="aspect-16/10 bg-[#EFEFEF]"></div>
                        <div class="p-4 space-y-2.5">
                            <div class="h-4 bg-[#EFEFEF] rounded w-3/4"></div>
                            <div class="h-3 bg-[#EFEFEF] rounded w-1/2"></div>
                            <div class="h-3 bg-[#EFEFEF] rounded w-2/3"></div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Empty State --}}
            <div x-show="!loading && restaurants.length === 0" x-cloak
                 class="bg-[#FAFAFA] rounded-3xl border border-[#EAEAEA] p-12 text-center">
                <div class="text-5xl mb-3">🍽️</div>
                <h3 class="text-lg font-extrabold text-gofood-ink">Resto atau menu belum ketemu</h3>
                <p class="text-sm text-gofood-muted mt-1">Coba kata kunci lain atau tampilkan semua kategori lagi.</p>
                <button type="button" @click="resetFilters()"
                        class="mt-5 px-6 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-extrabold transition">
                    Reset Filter
                </button>
            </div>

            {{-- Matching Menus on Live Search --}}
            <div x-show="!loading && search.trim() !== '' && menus.length > 0" x-cloak class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base sm:text-lg font-extrabold text-gofood-ink"
                        x-text="`Menu cocok dengan &quot;${search.trim()}&quot; (${menus.length})`"></h3>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <template x-for="menu in menus" :key="menu.id">
                        <div class="bg-white rounded-2xl border border-[#EAEAEA] hover:border-[#D0D0D0] hover:shadow-md transition p-3.5 flex flex-col justify-between gap-3">
                            <div class="flex gap-3">
                                <a :href="menu.restaurant_url" class="shrink-0">
                                    <img :src="menu.image" :alt="menu.name" class="w-20 h-20 rounded-xl object-cover bg-[#F7F7F7]">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a :href="menu.restaurant_url"
                                       class="font-extrabold text-sm text-gofood-ink hover:text-gofood-green line-clamp-1"
                                       x-text="menu.name"></a>
                                    <a :href="menu.restaurant_url"
                                       class="block text-[11px] font-semibold text-gofood-muted hover:text-gofood-green truncate mt-0.5"
                                       x-text="`${menu.restaurant_name} • ${menu.category}`"></a>
                                    <p x-show="menu.description" class="text-[11px] text-gofood-muted line-clamp-2 mt-1" x-text="menu.description"></p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-2.5 border-t border-[#F2F2F2]">
                                <span class="font-extrabold text-sm text-gofood-ink" x-text="`Rp ${Number(menu.price).toLocaleString('id-ID')}`"></span>
                                <template x-if="menu.restaurant_is_open && canOrder">
                                    <button type="button"
                                            @click="quickAddToCart(menu.id)"
                                            class="px-4 py-1.5 rounded-full border-2 border-gofood-green text-gofood-green hover:bg-gofood-green hover:text-white text-xs font-extrabold transition">
                                        Tambah
                                    </button>
                                </template>
                                <template x-if="!menu.restaurant_is_open">
                                    <span class="text-[11px] font-bold text-gofood-red">Resto Tutup</span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- GoFood Restaurant Cards --}}
            <div x-show="!loading && restaurants.length > 0" x-cloak
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <template x-for="resto in restaurants" :key="resto.id">
                    <a :href="resto.url"
                       class="group bg-white rounded-2xl border border-[#EAEAEA] hover:border-[#D0D0D0] hover:shadow-lg transition duration-200 overflow-hidden flex flex-col">
                        {{-- Card Image --}}
                        <div class="relative aspect-16/10 bg-[#F7F7F7] overflow-hidden">
                            <img :src="resto.cover_image || 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=800&q=80'"
                                 :alt="resto.name"
                                 :class="resto.is_open ? 'group-hover:scale-105' : 'grayscale opacity-75'"
                                 class="w-full h-full object-cover transition duration-300">

                            {{-- Top-left GoFood Promo / Closed Badge --}}
                            <span x-show="!resto.is_open"
                                  class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-gofood-ink/85 text-white text-[11px] font-extrabold">
                                Tutup
                            </span>
                            <span x-show="resto.is_open && Number(resto.rating) >= 4.8"
                                  class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-gofood-red text-white text-[11px] font-extrabold shadow-xs">
                                Resto Top
                            </span>

                            {{-- Bottom-left Frosted ETA & Distance Pill --}}
                            <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-black/70 backdrop-blur-xs text-white text-[11px] font-bold"
                                  x-text="`${resto.estimate_time} • ${resto.distance_km} km`">
                            </span>
                        </div>

                        {{-- Card Body --}}
                        <div class="p-4 flex-1 flex flex-col">
                            <h3 class="font-extrabold text-[15px] text-gofood-ink truncate group-hover:text-gofood-green transition"
                                x-text="resto.name"></h3>
                            <p class="text-xs text-gofood-muted mt-0.5 truncate" x-text="`${resto.category} • ${resto.address}`"></p>

                            {{-- Matched Menu Pills on Live Search --}}
                            <div x-show="resto.matched_menus && resto.matched_menus.length > 0" class="mt-2.5 flex flex-wrap gap-1">
                                <template x-for="m in resto.matched_menus" :key="m.name">
                                    <span class="px-2 py-0.5 rounded-full bg-[#E8F5E9] text-gofood-green-dark text-[11px] font-bold truncate max-w-full" x-text="m.name"></span>
                                </template>
                            </div>

                            {{-- GoFood Bottom Rating + Delivery Fee Row --}}
                            <div class="mt-auto pt-3 flex items-center justify-between text-xs border-t border-[#F2F2F2]">
                                <div class="flex items-center gap-1 font-extrabold text-gofood-ink">
                                    <span class="text-[#F59E0B] text-sm">★</span>
                                    <span x-text="Number(resto.rating).toFixed(1)"></span>
                                    <span class="text-[#C4C4C4] mx-1">•</span>
                                    <span :class="resto.is_open ? 'text-gofood-green' : 'text-gofood-red'"
                                          x-text="resto.is_open ? 'Buka' : 'Tutup'"></span>
                                </div>
                                <span class="font-bold text-[#4A4A4A]" x-text="`Ongkir Rp ${Number(resto.delivery_fee).toLocaleString('id-ID')}`"></span>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </section>

        {{-- 6. Partner CTA Banner (Merchant & Courier) --}}
        <section class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
            <div class="rounded-3xl bg-[#FFF5F5] border border-red-100 p-6 flex items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wide text-gofood-red">Mitra Usaha</span>
                    <h3 class="font-extrabold text-gofood-ink text-lg mt-0.5">Punya usaha kuliner?</h3>
                    <p class="text-xs sm:text-sm text-[#4A4A4A] mt-1">Gabung jadi mitra restoran & jangkau pelanggan baru tiap hari.</p>
                </div>
                <a href="{{ route('register', ['role' => 'merchant']) }}"
                   class="shrink-0 px-5 py-2.5 rounded-full bg-gofood-red hover:bg-red-700 text-white text-xs sm:text-sm font-extrabold transition">
                    Daftar Resto
                </a>
            </div>

            <div class="rounded-3xl bg-[#F2FBF3] border border-[#CBEBD0] p-6 flex items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wide text-gofood-green">Mitra Kurir</span>
                    <h3 class="font-extrabold text-gofood-ink text-lg mt-0.5">Ingin penghasilan fleksibel?</h3>
                    <p class="text-xs sm:text-sm text-[#4A4A4A] mt-1">Atur jadwal online-mu sendiri dan nikmati pendapatan ongkir transparan.</p>
                </div>
                <a href="{{ route('register', ['role' => 'courier']) }}"
                   class="shrink-0 px-5 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs sm:text-sm font-extrabold transition">
                    Gabung Kurir
                </a>
            </div>
        </section>
    </div>

    {{-- 7. GoFood-Style Dark Charcoal Footer --}}
    <footer class="bg-[#101820] text-white mt-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-8 border-b border-white/10">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('favicon.png') }}"
                         alt="AntarRasa"
                         class="w-11 h-11 rounded-full object-cover bg-white p-0.5 shrink-0 shadow-xs">
                    <div>
                        <span class="font-extrabold text-xl tracking-tight">antar<span class="text-[#FF6B1A]">rasa</span></span>
                        <p class="text-xs text-white/60">Cicipin macam-macam resto paling top di sekitarmu</p>
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-white/50">
                <p>© {{ date('Y') }} AntarRasa — Web Aplikasi Layanan Pesan-Antar Makanan.</p><br>
                <p>Pembayaran QRIS • Virtual Account • E-Wallet • COD</p>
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
            menus: [],
            loading: true,
            canOrder: Boolean(config.canOrder),
            search: '',
            category: 'Semua',
            openOnly: false,
            sort: 'nearest',
            activePreset: 'nearest',
            locationAddress: config.location.address,
            lat: config.location.lat,
            lng: config.location.lng,
            activeOrderStatus: config.initialActiveStatus,
            toast: '',
            async quickAddToCart(menuId, replaceCart = false) {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch(@js(route('api.cart.add')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({ menu_id: menuId, quantity: 1, replace_cart: replaceCart })
                });
                const data = await res.json();
                if (res.status === 409 && data.conflict) {
                    if (confirm(data.message)) {
                        return this.quickAddToCart(menuId, true);
                    }
                    return;
                }
                if (!res.ok) {
                    alert(data.message || 'Gagal menambahkan ke keranjang.');
                    return;
                }
                window.dispatchEvent(new CustomEvent('cart-updated', { detail: data }));
                this.toast = '✓ Menu ditambahkan ke keranjang';
                setTimeout(() => this.toast = '', 2000);
            },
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
                    this.menus = data.menus || [];
                }
                this.loading = false;
            },
            applyPreset(preset) {
                this.activePreset = preset;
                this.category = 'Semua';
                if (preset === 'open') {
                    this.openOnly = true;
                    this.sort = 'nearest';
                } else {
                    this.openOnly = false;
                    this.sort = preset;
                }
                this.fetchRestaurants();
                this.scrollToCatalog(false);
            },
            selectCategory(cat) {
                this.category = cat;
                this.activePreset = '';
                this.fetchRestaurants();
                this.scrollToCatalog(false);
            },
            onSearchInput() {
                if (this.search.trim() !== '') {
                    this.category = 'Semua';
                    this.activePreset = '';
                }
                this.fetchRestaurants();
            },
            scrollToCatalog(shouldFetch = true) {
                if (shouldFetch) {
                    this.fetchRestaurants();
                }
                document.getElementById('katalog-resto')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },
            resetFilters() {
                this.search = '';
                this.category = 'Semua';
                this.openOnly = false;
                this.sort = 'nearest';
                this.activePreset = 'nearest';
                this.fetchRestaurants();
            },
            onLocationUpdated(loc) {
                this.locationAddress = loc.address;
                this.lat = loc.lat;
                this.lng = loc.lng;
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
