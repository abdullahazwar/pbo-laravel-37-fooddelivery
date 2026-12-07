@extends('layouts.app')

@section('title', $restaurant->name . ' — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6"
     x-data="restaurantMenu({
         addUrl: @js(route('api.cart.add')),
         csrf: @js(csrf_token())
     })">

    <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-600 hover:text-[#F97316]">
        ← Kembali ke Daftar Restoran
    </a>

    {{-- Restaurant Header Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-3">
            <div class="aspect-video md:aspect-auto bg-slate-100 relative">
                <img src="{{ $restaurant->cover_image ?: 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80' }}"
                     alt="{{ $restaurant->name }}"
                     class="w-full h-full object-cover {{ $restaurant->is_open ? '' : 'grayscale opacity-75' }}">
            </div>
            <div class="md:col-span-2 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $restaurant->is_open ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                            {{ $restaurant->is_open ? '🟢 Buka' : '🔴 Tutup Sementara' }}
                        </span>
                        <span class="px-3 py-1 rounded-full bg-orange-50 text-[#F97316] text-xs font-bold">{{ $restaurant->category }}</span>
                        <span class="text-xs text-slate-500">Jam buka: {{ $restaurant->open_time }} - {{ $restaurant->close_time }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $restaurant->name }}</h1>
                    <p class="text-sm text-slate-600 mt-1.5">{{ $restaurant->description }}</p>
                    <p class="text-xs text-slate-500 mt-2">📍 {{ $restaurant->address }}</p>
                </div>

                <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap gap-5 text-sm">
                    <div>
                        <span class="text-slate-500 text-xs block">Rating</span>
                        <span class="font-bold text-slate-900">⭐ {{ number_format($restaurant->rating, 1) }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 text-xs block">Jarak</span>
                        <span class="font-bold text-slate-900">{{ $distanceKm }} km</span>
                    </div>
                    <div>
                        <span class="text-slate-500 text-xs block">Estimasi Tiba</span>
                        <span class="font-bold text-slate-900">{{ $estimateTime }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 text-xs block">Ongkos Kirim</span>
                        <span class="font-bold text-[#F97316]">Rp {{ number_format($deliveryFee, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Feedback Toast --}}
    <div x-show="toast" x-cloak class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white px-4 py-3 rounded-xl shadow-lg text-sm font-semibold" x-text="toast"></div>

    {{-- Menu Categories --}}
    @forelse($groupedMenus as $categoryName => $menus)
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900">{{ $categoryName }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($menus as $menu)
                    <div class="bg-white rounded-xl border border-slate-200 p-4 flex gap-4 {{ $menu->is_available ? '' : 'opacity-60' }}">
                        <img src="{{ $menu->image ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80' }}"
                             alt="{{ $menu->name }}"
                             class="w-24 h-24 rounded-xl object-cover shrink-0 bg-slate-100">
                        <div class="flex-1 min-w-0 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">{{ $menu->name }}</h3>
                                    @unless($menu->is_available)
                                        <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[11px] font-bold shrink-0">Habis</span>
                                    @endunless
                                </div>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $menu->description }}</p>
                            </div>
                            <div class="mt-3 flex items-center justify-between">
                                <span class="font-extrabold text-[#F97316]">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                @if($restaurant->is_open && $menu->is_available)
                                    <button type="button"
                                            @click="addToCart({{ $menu->id }})"
                                            class="px-4 py-1.5 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-xs font-bold transition">
                                        + Tambah
                                    </button>
                                @else
                                    <span class="text-xs font-semibold text-slate-400">Tidak tersedia</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">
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
                this.toast = 'Ditambahkan ke keranjang!';
                setTimeout(() => this.toast = '', 2000);
            }
        };
    }
</script>
@endpush
