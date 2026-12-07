@extends('layouts.app')

@section('title', $restaurant->name . ' — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8"
     x-data="restaurantMenu({
         addUrl: @js(route('api.cart.add')),
         csrf: @js(csrf_token())
     })">

    {{-- GoFood Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs font-semibold text-[#727272]">
        <a href="{{ route('home') }}" class="hover:text-[#00880D]">Beranda</a>
        <span>/</span>
        <span>{{ $restaurant->category }}</span>
        <span>/</span>
        <span class="text-[#1C1C1C] font-bold truncate">{{ $restaurant->name }}</span>
    </nav>

    {{-- GoFood Restaurant Info Header --}}
    <div class="bg-white rounded-3xl border border-[#EAEAEA] p-5 sm:p-6 shadow-xs flex flex-col md:flex-row gap-6">
        <div class="w-full md:w-52 h-44 md:h-40 rounded-2xl overflow-hidden bg-[#F7F7F7] shrink-0 relative">
            <img src="{{ $restaurant->cover_image ?: 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80' }}"
                 alt="{{ $restaurant->name }}"
                 class="w-full h-full object-cover {{ $restaurant->is_open ? '' : 'grayscale opacity-75' }}">
            @if($restaurant->rating >= 4.8)
                <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-lg bg-[#EE2737] text-white text-[11px] font-extrabold">Resto Top</span>
            @endif
        </div>

        <div class="flex-1 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $restaurant->is_open ? 'bg-[#E8F5E9] text-[#00880D]' : 'bg-red-50 text-[#EE2737]' }}">
                        {{ $restaurant->is_open ? 'Buka • ' . $restaurant->open_time . ' - ' . $restaurant->close_time : 'Tutup Sementara' }}
                    </span>
                    <span class="px-3 py-1 rounded-full bg-[#F7F7F7] text-[#4A4A4A] text-xs font-bold">{{ $restaurant->category }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#1C1C1C]">{{ $restaurant->name }}</h1>
                <p class="text-sm text-[#727272] mt-1">{{ $restaurant->description }}</p>
                <p class="text-xs text-[#727272] mt-1.5">📍 {{ $restaurant->address }}</p>
            </div>

            <div class="mt-4 pt-4 border-t border-[#F2F2F2] flex flex-wrap gap-6 text-sm">
                <div>
                    <span class="text-[#727272] text-xs block">Rating</span>
                    <span class="font-extrabold text-[#1C1C1C]"><span class="text-[#F59E0B]">★</span> {{ number_format($restaurant->rating, 1) }}</span>
                </div>
                <div>
                    <span class="text-[#727272] text-xs block">Jarak</span>
                    <span class="font-extrabold text-[#1C1C1C]">{{ $distanceKm }} km</span>
                </div>
                <div>
                    <span class="text-[#727272] text-xs block">Estimasi</span>
                    <span class="font-extrabold text-[#1C1C1C]">{{ $estimateTime }}</span>
                </div>
                <div>
                    <span class="text-[#727272] text-xs block">Ongkir</span>
                    <span class="font-extrabold text-[#00880D]">Rp {{ number_format($deliveryFee, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Feedback Toast --}}
    <div x-show="toast" x-cloak class="fixed bottom-5 right-5 z-50 bg-[#101820] text-white px-5 py-3 rounded-full shadow-xl text-sm font-bold" x-text="toast"></div>

    {{-- GoFood Categorized Menu Grid --}}
    @forelse($groupedMenus as $categoryName => $menus)
        <section class="space-y-4">
            <h2 class="text-xl font-extrabold text-[#1C1C1C]">{{ $categoryName }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($menus as $menu)
                    <div class="bg-white rounded-2xl border border-[#EAEAEA] hover:border-[#D0D0D0] p-4 flex gap-4 transition {{ $menu->is_available ? '' : 'opacity-60' }}">
                        <div class="flex-1 min-w-0 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-extrabold text-[#1C1C1C] text-base">{{ $menu->name }}</h3>
                                    @unless($menu->is_available)
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-[#EE2737] text-[11px] font-bold shrink-0">Habis</span>
                                    @endunless
                                </div>
                                <p class="text-xs text-[#727272] mt-1 line-clamp-2">{{ $menu->description }}</p>
                            </div>
                            <div class="mt-4 flex items-center justify-between gap-2">
                                <span class="font-extrabold text-[#1C1C1C] text-base">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                @if($restaurant->is_open && $menu->is_available)
                                    <button type="button"
                                            @click="addToCart({{ $menu->id }})"
                                            class="px-5 py-1.5 rounded-full border-2 border-[#00880D] text-[#00880D] hover:bg-[#00880D] hover:text-white text-xs font-extrabold transition">
                                        Tambah
                                    </button>
                                @else
                                    <span class="text-xs font-semibold text-[#9A9A9A]">Tidak tersedia</span>
                                @endif
                            </div>
                        </div>

                        <img src="{{ $menu->image ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80' }}"
                             alt="{{ $menu->name }}"
                             class="w-28 h-28 rounded-2xl object-cover shrink-0 bg-[#F7F7F7]">
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="bg-[#FAFAFA] rounded-2xl border border-[#EAEAEA] p-8 text-center text-[#727272]">
            Belum ada menu yang ditambahkan oleh restoran ini.
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
    function restaurantMenu(config) {
        return {
            toast: '',
            async addToCart(menuId, replaceCart = false) {
                const res = await fetch(config.addUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrf
                    },
                    body: JSON.stringify({ menu_id: menuId, quantity: 1, replace_cart: replaceCart })
                });

                const data = await res.json();
                if (res.status === 409 && data.conflict) {
                    if (confirm(data.message)) {
                        return this.addToCart(menuId, true);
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
            }
        };
    }
</script>
@endpush
