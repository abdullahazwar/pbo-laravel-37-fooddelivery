<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AntarRasa — Pesan-Antar Makanan Lokal')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
@php
    $sessionLocation = session('delivery_location', [
        'address' => auth()->user()?->address ?? 'Jl. Ahmad Yani No. 12, Pringsewu',
        'lat' => (float) (auth()->user()?->latitude ?? -5.3971400),
        'lng' => (float) (auth()->user()?->longitude ?? 105.2667900),
    ]);
@endphp
<body class="bg-[#F8FAFC] text-slate-800 font-sans antialiased min-h-screen flex flex-col"
      x-data="appShell({
          location: @js($sessionLocation),
          csrf: @js(csrf_token()),
          cartUrl: @js(route('api.cart.show')),
          cartUpdateBase: @js(url('/api/cart')),
          locationUrl: @js(route('api.location')),
          checkoutUrl: @js(route('checkout'))
      })"
      x-init="init()"
      @cart-updated.window="cart = $event.detail"
      @open-cart.window="cartOpen = true"
      @open-location-modal.window="locationModalOpen = true">

    {{-- 1. Sticky Top Navbar --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            {{-- Left: Logo --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                <div class="w-9 h-9 rounded-xl bg-[#F97316] text-white flex items-center justify-center font-extrabold text-lg shadow-sm">
                    AR
                </div>
                <span class="font-extrabold text-lg tracking-tight text-slate-900 hidden sm:inline">
                    Antar<span class="text-[#F97316]">Rasa</span>
                </span>
            </a>

            {{-- Center: Location Picker --}}
            <button type="button"
                    @click="locationModalOpen = true"
                    class="flex-1 max-w-md flex items-center gap-2 px-3.5 py-2 rounded-full bg-slate-100 hover:bg-orange-50 border border-slate-200 hover:border-orange-200 transition text-left min-w-0">
                <span class="text-[#F97316] shrink-0">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                </span>
                <div class="truncate text-xs sm:text-sm">
                    <span class="text-slate-500 hidden md:inline">Antar ke: </span>
                    <span class="font-semibold text-slate-800" x-text="location.address"></span>
                </div>
                <svg class="w-4 h-4 text-slate-400 shrink-0 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            {{-- Right: Cart Badge & User Menu --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button"
                        @click="cartOpen = true"
                        class="relative p-2.5 rounded-full bg-slate-100 hover:bg-orange-50 text-slate-700 hover:text-[#F97316] transition"
                        aria-label="Keranjang Belanja">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span x-show="cart.count > 0"
                          x-cloak
                          x-text="cart.count"
                          class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full bg-[#F97316] text-white text-[11px] font-bold flex items-center justify-center shadow">
                    </span>
                </button>

                @auth
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                                class="flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-full border border-slate-200 hover:border-orange-300 bg-white transition">
                            <span class="w-7 h-7 rounded-full bg-orange-100 text-[#F97316] font-bold text-xs flex items-center justify-center uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <span class="text-sm font-semibold text-slate-700 hidden md:inline max-w-[110px] truncate">{{ auth()->user()->name }}</span>
                        </button>

                        <div x-show="open" x-cloak @click.outside="open = false"
                             class="absolute right-0 mt-2 w-56 rounded-xl bg-white shadow-lg border border-slate-200 py-1.5 z-50">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-slate-500 capitalize">Peran: {{ auth()->user()->role }}</p>
                            </div>
                            @if(auth()->user()->isMerchant())
                                <a href="{{ route('merchant.dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-orange-50 hover:text-[#F97316]">Dasbor Restoran</a>
                            @elseif(auth()->user()->isCourier())
                                <a href="{{ route('courier.dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-orange-50 hover:text-[#F97316]">Dasbor Kurir</a>
                            @elseif(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-orange-50 hover:text-[#F97316]">Dasbor Admin</a>
                            @endif
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-orange-50 hover:text-[#F97316]">Riwayat Pesanan</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-full text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-full text-sm font-semibold bg-[#F97316] hover:bg-orange-600 text-white shadow-sm transition hidden sm:inline-flex">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash Messages --}}
    @if(session('success') || session('error'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            @if(session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Slide-Over Cart Drawer --}}
    <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 overflow-hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs" @click="cartOpen = false"></div>
        <div class="fixed inset-y-0 right-0 max-w-md w-full bg-white shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Keranjang Belanja</h2>
                    <p class="text-xs text-slate-500" x-show="cart.restaurant" x-text="cart.restaurant?.name"></p>
                </div>
                <button type="button" @click="cartOpen = false" class="p-2 rounded-full hover:bg-slate-100 text-slate-500">✕</button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                <template x-if="cart.items.length === 0">
                    <div class="text-center py-14">
                        <div class="text-4xl mb-3">🛒</div>
                        <p class="font-semibold text-slate-700">Keranjang masih kosong</p>
                        <p class="text-sm text-slate-500 mt-1">Pilih restoran dan menu favoritmu dulu ya!</p>
                    </div>
                </template>

                <template x-for="item in cart.items" :key="item.menu_id">
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-sm text-slate-900 truncate" x-text="item.name"></p>
                            <p class="text-xs text-[#F97316] font-bold mt-0.5" x-text="formatRp(item.price)"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="updateQty(item.menu_id, item.quantity - 1)"
                                    class="w-7 h-7 rounded-full border border-slate-300 bg-white text-slate-700 font-bold hover:border-[#F97316]">-</button>
                            <span class="text-sm font-bold w-5 text-center" x-text="item.quantity"></span>
                            <button type="button" @click="updateQty(item.menu_id, item.quantity + 1)"
                                    class="w-7 h-7 rounded-full bg-[#F97316] text-white font-bold hover:bg-orange-600">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-5 border-t border-slate-200 bg-slate-50 space-y-2.5" x-show="cart.items.length > 0">
                <div class="flex justify-between text-sm text-slate-600">
                    <span>Subtotal</span>
                    <span class="font-semibold" x-text="formatRp(cart.subtotal)"></span>
                </div>
                <div class="flex justify-between text-sm text-slate-600">
                    <span>Estimasi Ongkir</span>
                    <span class="font-semibold" x-text="formatRp(cart.delivery_fee)"></span>
                </div>
                <div class="flex justify-between text-sm text-slate-600">
                    <span>Biaya Layanan</span>
                    <span class="font-semibold" x-text="formatRp(cart.service_fee)"></span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Total</span>
                    <span class="text-[#F97316]" x-text="formatRp(cart.total)"></span>
                </div>
                <a :href="checkoutUrl"
                   class="mt-2 w-full inline-flex justify-center items-center py-3 px-4 rounded-full bg-[#F97316] hover:bg-orange-600 text-white font-bold text-sm shadow transition">
                    Lanjut ke Checkout →
                </a>
            </div>
        </div>
    </div>

    {{-- Location Picker Modal --}}
    <div x-show="locationModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs" @click="locationModalOpen = false"></div>
        <div class="relative bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">Alamat Pengiriman</h3>
                <button type="button" @click="locationModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>

            <button type="button" @click="useGps()"
                    class="w-full py-2.5 px-4 rounded-full border border-orange-200 bg-orange-50 hover:bg-orange-100 text-[#F97316] font-semibold text-sm flex items-center justify-center gap-2 transition">
                <span>📍</span>
                <span x-text="gpsLoading ? 'Mendeteksi lokasi GPS...' : 'Gunakan Lokasi Saat Ini (GPS)'"></span>
            </button>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Alamat Lengkap</label>
                    <input type="text" x-model="draftLocation.address"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none"
                           placeholder="Contoh: Jl. Ahmad Yani No. 12">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Latitude</label>
                        <input type="number" step="0.000001" x-model="draftLocation.lat"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Longitude</label>
                        <input type="number" step="0.000001" x-model="draftLocation.lng"
                               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="locationModalOpen = false" class="px-4 py-2 rounded-full text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                <button type="button" @click="saveLocation()" class="px-5 py-2 rounded-full text-sm font-bold bg-[#F97316] hover:bg-orange-600 text-white">Simpan Lokasi</button>
            </div>
        </div>
    </div>

    <script>
        function appShell(config) {
            return {
                location: config.location,
                draftLocation: { ...config.location },
                locationModalOpen: false,
                gpsLoading: false,
                cartOpen: false,
                checkoutUrl: config.checkoutUrl,
                cart: { restaurant: null, items: [], count: 0, subtotal: 0, delivery_fee: 0, service_fee: 0, total: 0 },
                async init() {
                    const res = await fetch(config.cartUrl, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) this.cart = await res.json();
                },
                formatRp(val) {
                    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                },
                async updateQty(menuId, qty) {
                    const res = await fetch(`${config.cartUpdateBase}/${menuId}`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf
                        },
                        body: JSON.stringify({ quantity: qty })
                    });
                    if (res.ok) this.cart = await res.json();
                },
                useGps() {
                    if (!navigator.geolocation) {
                        alert('Browser tidak mendukung GPS.');
                        return;
                    }
                    this.gpsLoading = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.draftLocation.lat = Number(pos.coords.latitude.toFixed(6));
                            this.draftLocation.lng = Number(pos.coords.longitude.toFixed(6));
                            this.draftLocation.address = `Lokasi GPS (${this.draftLocation.lat}, ${this.draftLocation.lng})`;
                            this.gpsLoading = false;
                        },
                        () => {
                            this.gpsLoading = false;
                            alert('Izin lokasi ditolak. Silakan isi alamat secara manual.');
                        }
                    );
                },
                async saveLocation() {
                    const res = await fetch(config.locationUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf
                        },
                        body: JSON.stringify(this.draftLocation)
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.location = data.location;
                        this.locationModalOpen = false;
                        window.dispatchEvent(new CustomEvent('location-updated', { detail: data.location }));
                    }
                }
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
