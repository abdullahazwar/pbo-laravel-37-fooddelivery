@extends('layouts.app')

@section('title', $restaurant->name . ' — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8"
     x-data="restaurantMenu({
         addUrl: @js(route('api.cart.add')),
         csrf: @js(csrf_token())
     })">

    <div>
        <x-back-button :href="route('home')" label="Kembali ke Beranda" />
    </div>

    {{-- GoFood Restaurant Info Header --}}
    <div class="bg-white rounded-3xl border border-[#EAEAEA] p-5 sm:p-6 shadow-xs flex flex-col md:flex-row gap-6">
        <div class="w-full md:w-52 h-44 md:h-40 rounded-2xl overflow-hidden bg-[#F7F7F7] shrink-0 relative">
            <img src="{{ $restaurant->cover_image ?: 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80' }}"
                 alt="{{ $restaurant->name }}"
                 class="w-full h-full object-cover {{ $restaurant->is_open ? '' : 'grayscale opacity-75' }}">
            @if($restaurant->rating >= 4.8)
                <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-lg bg-gofood-red text-white text-[11px] font-extrabold">Resto Top</span>
            @endif
        </div>

        <div class="flex-1 flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $restaurant->is_open ? 'bg-[#E8F5E9] text-gofood-green' : 'bg-red-50 text-gofood-red' }}">
                        {{ $restaurant->is_open ? 'Buka • ' . $restaurant->open_time . ' - ' . $restaurant->close_time : 'Tutup Sementara' }}
                    </span>
                    <span class="px-3 py-1 rounded-full bg-[#F7F7F7] text-[#4A4A4A] text-xs font-bold">{{ $restaurant->category }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gofood-ink">{{ $restaurant->name }}</h1>
                <p class="text-sm text-gofood-muted mt-1">{{ $restaurant->description }}</p>
                <p class="text-xs text-gofood-muted mt-1.5">📍 {{ $restaurant->address }}</p>
            </div>

            <div class="mt-4 pt-4 border-t border-[#F2F2F2] flex flex-wrap gap-6 text-sm">
                <div>
                    <span class="text-gofood-muted text-xs block">Rating</span>
                    <span class="font-extrabold text-gofood-ink"><span class="text-[#F59E0B]">★</span> {{ number_format($restaurant->rating, 1) }}</span>
                </div>
                <div>
                    <span class="text-gofood-muted text-xs block">Jarak</span>
                    <span class="font-extrabold text-gofood-ink">{{ $distanceKm }} km</span>
                </div>
                <div>
                    <span class="text-gofood-muted text-xs block">Estimasi</span>
                    <span class="font-extrabold text-gofood-ink">{{ $estimateTime }}</span>
                </div>
                <div>
                    <span class="text-gofood-muted text-xs block">Ongkir</span>
                    <span class="font-extrabold text-gofood-green">Rp {{ number_format($deliveryFee, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Feedback Toast --}}
    <div x-show="toast" x-cloak class="fixed bottom-20 md:bottom-5 right-5 z-50 bg-[#101820] text-white px-5 py-3 rounded-full shadow-xl text-sm font-bold" x-text="toast"></div>

    {{-- Categorized Menu Grid with Real-Time Stock & Variants --}}
    @forelse($groupedMenus as $categoryName => $menus)
        <section class="space-y-4">
            <h2 class="text-xl font-extrabold text-gofood-ink">{{ $categoryName }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($menus as $menu)
                    @php
                        $inStock = $menu->is_available && $menu->stock > 0;
                        $defaultChoices = [];
                        if (is_array($menu->options)) {
                            foreach ($menu->options as $gName => $choices) {
                                if (is_array($choices) && count($choices) > 0) {
                                    $defaultChoices[$gName] = $choices[0];
                                }
                            }
                        }
                    @endphp
                    <div class="bg-white rounded-2xl border border-[#EAEAEA] hover:border-[#D0D0D0] p-4 flex gap-4 transition {{ $inStock ? '' : 'opacity-60' }}"
                         x-data="{ selectedOptions: @js($defaultChoices) }">
                        <div class="flex-1 min-w-0 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-extrabold text-gofood-ink text-base">{{ $menu->name }}</h3>
                                    @if($inStock)
                                        <span class="px-2 py-0.5 rounded-full bg-[#E8F5E9] text-gofood-green text-[11px] font-bold shrink-0">Stok: {{ $menu->stock }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-red-50 text-gofood-red text-[11px] font-bold shrink-0">Habis</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gofood-muted mt-1 line-clamp-2">{{ $menu->description }}</p>

                                {{-- Menu Variants Selector --}}
                                @if($inStock && is_array($menu->options) && count($menu->options) > 0)
                                    <div class="mt-2.5 space-y-1.5">
                                        @foreach($menu->options as $groupName => $choices)
                                            @if(is_array($choices) && count($choices) > 0)
                                                <div>
                                                    <label class="block text-[11px] font-bold text-[#4A4A4A]">{{ $groupName }}:</label>
                                                    <select x-model="selectedOptions[@js($groupName)]"
                                                            class="mt-0.5 w-full rounded-xl border border-[#E0E0E0] bg-[#FAFAFA] px-2.5 py-1 text-xs font-medium text-gofood-ink focus:border-gofood-green focus:outline-none">
                                                        @foreach($choices as $choice)
                                                            <option value="{{ $choice }}">{{ $choice }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="mt-4 flex items-center justify-between gap-2">
                                <span class="font-extrabold text-gofood-ink text-base">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                @if($restaurant->is_open && $inStock)
                                    @if(auth()->check() && auth()->user()->isCustomer())
                                        <button type="button"
                                                @click="addToCart({{ $menu->id }}, false, selectedOptions)"
                                                class="px-5 py-1.5 rounded-full border-2 border-gofood-green text-gofood-green hover:bg-gofood-green hover:text-white text-xs font-extrabold transition">
                                            + Tambah
                                        </button>
                                    @elseif(! auth()->check())
                                        <a href="{{ route('login') }}"
                                           class="px-4 py-1.5 rounded-full border border-[#E8E8E8] hover:border-gofood-green text-gofood-ink hover:text-gofood-green text-xs font-bold transition">
                                            Masuk untuk Pesan
                                        </a>
                                    @endif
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
        <div class="bg-[#FAFAFA] rounded-2xl border border-[#EAEAEA] p-8 text-center text-gofood-muted">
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
            async addToCart(menuId, replaceCart = false, selectedOptions = null) {
                const res = await fetch(config.addUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrf
                    },
                    body: JSON.stringify({
                        menu_id: menuId,
                        quantity: 1,
                        replace_cart: replaceCart,
                        selected_options: selectedOptions
                    })
                });

                const data = await res.json();
                if (res.status === 409 && data.conflict) {
                    if (confirm(data.message)) {
                        return this.addToCart(menuId, true, selectedOptions);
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
