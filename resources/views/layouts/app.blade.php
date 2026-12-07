<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Cicipin macam-macam resto paling top — AntarRasa')</title>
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
<body class="bg-white text-[#1C1C1C] font-sans antialiased min-h-screen flex flex-col"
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

    {{-- GoFood-style Clean White Sticky Navbar --}}
    <header class="sticky top-0 z-40 bg-white border-b border-[#EAEAEA]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[68px] flex items-center justify-between gap-3">
            {{-- Left: GoFood-inspired Red Emblem + Bold Wordmark --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <div class="w-9 h-9 rounded-full bg-[#EE2737] text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v7a3 3 0 006 0V3M11 10v11M17 3v18"/>
                    </svg>
                </div>
                <div class="leading-tight">
                    <span class="font-extrabold text-xl tracking-tight text-[#1C1C1C] block">
                        antar<span class="text-[#EE2737]">rasa</span>
                    </span>
                </div>
            </a>

            {{-- Center: Compact Location Selector Pill --}}
            <button type="button"
                    @click="locationModalOpen = true"
                    class="flex-1 max-w-md flex items-center gap-2.5 px-4 py-2 rounded-full bg-[#F7F7F7] hover:bg-[#EFEFEF] border border-[#E8E8E8] transition text-left min-w-0">
                <span class="text-[#EE2737] shrink-0">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                </span>
                <div class="truncate text-xs sm:text-sm">
                    <span class="text-[#727272] hidden md:inline">Lokasimu: </span>
                    <span class="font-bold text-[#1C1C1C]" x-text="location.address"></span>
                </div>
                <svg class="w-4 h-4 text-[#727272] shrink-0 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            {{-- Right: Cart Pill & Auth/User Controls --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button"
                        @click="cartOpen = true"
                        class="relative inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border border-[#E8E8E8] hover:border-[#00880D] bg-white text-[#1C1C1C] transition"
                        aria-label="Keranjang Belanja">
                    <svg class="w-5 h-5 text-[#00880D]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span class="text-xs font-bold hidden sm:inline" x-text="cart.count > 0 ? `${cart.count} item` : 'Keranjang'"></span>
                    <span x-show="cart.count > 0"
                          x-cloak
                          x-text="cart.count"
                          class="sm:hidden absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-[#00880D] text-white text-[11px] font-bold flex items-center justify-center">
                    </span>
                </button>

                @auth
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                                class="flex items-center gap-2 pl-1.5 pr-3 py-1.5 rounded-full border border-[#E8E8E8] hover:border-[#00880D] bg-white transition">
                            <span class="w-7 h-7 rounded-full bg-[#E8F5E9] text-[#00880D] font-extrabold text-xs flex items-center justify-center uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <span class="text-sm font-bold text-[#1C1C1C] hidden md:inline max-w-[110px] truncate">{{ auth()->user()->name }}</span>
                        </button>

                        <div x-show="open" x-cloak @click.outside="open = false"
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-white shadow-xl border border-[#EAEAEA] py-1.5 z-50">
                            <div class="px-4 py-2.5 border-b border-[#F2F2F2]">
                                <p class="text-sm font-bold text-[#1C1C1C] truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-[#727272] capitalize">Peran: {{ auth()->user()->role }}</p>
                            </div>
                            @if(auth()->user()->isMerchant())
                                <a href="{{ route('merchant.dashboard') }}" class="block px-4 py-2 text-sm font-medium text-[#1C1C1C] hover:bg-[#F7F7F7] hover:text-[#00880D]">Dasbor Restoran</a>
                            @elseif(auth()->user()->isCourier())
                                <a href="{{ route('courier.dashboard') }}" class="block px-4 py-2 text-sm font-medium text-[#1C1C1C] hover:bg-[#F7F7F7] hover:text-[#00880D]">Dasbor Kurir</a>
                            @elseif(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-sm font-medium text-[#1C1C1C] hover:bg-[#F7F7F7] hover:text-[#00880D]">Dasbor Admin</a>
                            @endif
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-sm font-medium text-[#1C1C1C] hover:bg-[#F7F7F7] hover:text-[#00880D]">Riwayat Pesanan</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm font-semibold text-[#EE2737] hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-5 py-2 rounded-full text-sm font-bold bg-[#00880D] hover:bg-[#006C0A] text-white transition">Masuk</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash Messages --}}
    @if(session('success') || session('error'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            @if(session('success'))
                <div class="rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] text-[#006C0A] px-4 py-3 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="rounded-2xl bg-red-50 border border-red-200 text-[#EE2737] px-4 py-3 text-sm font-semibold">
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
        <div class="absolute inset-0 bg-black/45 backdrop-blur-xs" @click="cartOpen = false"></div>
        <div class="fixed inset-y-0 right-0 max-w-md w-full bg-white shadow-2xl flex flex-col">
            <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-[#1C1C1C]">Keranjang Pesanan</h2>
                    <p class="text-xs text-[#727272]" x-show="cart.restaurant" x-text="cart.restaurant?.name"></p>
                </div>
                <button type="button" @click="cartOpen = false" class="w-8 h-8 rounded-full hover:bg-[#F7F7F7] text-[#727272] font-bold">✕</button>
            </div>

            <div class="flex-1 overflow-y-auto p-5 space-y-3">
                <template x-if="cart.items.length === 0">
                    <div class="text-center py-16">
                        <div class="text-4xl mb-3">🛍️</div>
                        <p class="font-extrabold text-[#1C1C1C]">Keranjangmu masih kosong</p>
                        <p class="text-sm text-[#727272] mt-1">Yuk cicipin resto paling top di sekitarmu!</p>
                    </div>
                </template>

                <template x-for="item in cart.items" :key="item.menu_id">
                    <div class="flex items-center gap-3 p-3.5 rounded-2xl bg-[#F7F7F7] border border-[#EAEAEA]">
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-sm text-[#1C1C1C] truncate" x-text="item.name"></p>
                            <p class="text-xs text-[#00880D] font-extrabold mt-0.5" x-text="formatRp(item.price)"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="updateQty(item.menu_id, item.quantity - 1)"
                                    class="w-7 h-7 rounded-full border border-[#00880D] bg-white text-[#00880D] font-bold hover:bg-[#E8F5E9]">-</button>
                            <span class="text-sm font-extrabold w-5 text-center" x-text="item.quantity"></span>
                            <button type="button" @click="updateQty(item.menu_id, item.quantity + 1)"
                                    class="w-7 h-7 rounded-full bg-[#00880D] text-white font-bold hover:bg-[#006C0A]">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-5 border-t border-[#EAEAEA] bg-[#FAFAFA] space-y-2.5" x-show="cart.items.length > 0">
                <div class="flex justify-between text-sm text-[#4A4A4A]">
                    <span>Subtotal</span>
                    <span class="font-semibold" x-text="formatRp(cart.subtotal)"></span>
                </div>
                <div class="flex justify-between text-sm text-[#4A4A4A]">
                    <span>Estimasi Ongkir</span>
                    <span class="font-semibold" x-text="formatRp(cart.delivery_fee)"></span>
                </div>
                <div class="flex justify-between text-sm text-[#4A4A4A]">
                    <span>Biaya Layanan</span>
                    <span class="font-semibold" x-text="formatRp(cart.service_fee)"></span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-[#1C1C1C] pt-2 border-t border-[#EAEAEA]">
                    <span>Total Pembayaran</span>
                    <span class="text-[#00880D]" x-text="formatRp(cart.total)"></span>
                </div>
                <a :href="checkoutUrl"
                   class="mt-2 w-full inline-flex justify-center items-center py-3 px-5 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white font-extrabold text-sm shadow transition">
                    Lanjut ke Pembayaran →
                </a>
            </div>
        </div>
    </div>

    {{-- Location Picker Modal --}}
    <div x-show="locationModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/45 backdrop-blur-xs" @click="locationModalOpen = false"></div>
        <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-extrabold text-[#1C1C1C]">Pilih Lokasi Pengantaran</h3>
                <button type="button" @click="locationModalOpen = false" class="text-[#727272] hover:text-[#1C1C1C] font-bold">✕</button>
            </div>

            <button type="button" @click="useGps()"
                    class="w-full py-2.5 px-4 rounded-full border border-[#00880D] bg-[#E8F5E9] hover:bg-[#D7F0DA] text-[#00880D] font-bold text-sm flex items-center justify-center gap-2 transition">
                <span>📍</span>
                <span x-text="gpsLoading ? 'Mendeteksi lokasi GPS...' : 'Gunakan Lokasi Saat Ini (GPS)'"></span>
            </button>

            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-bold text-[#4A4A4A] mb-1">Alamat Lengkap</label>
                    <input type="text" x-model="draftLocation.address"
                           class="w-full rounded-xl border border-[#DCDCDC] px-3.5 py-2.5 text-sm focus:border-[#00880D] focus:outline-none"
                           placeholder="Contoh: Jl. Ahmad Yani No. 12">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#4A4A4A] mb-1">Latitude</label>
                        <input type="number" step="0.000001" x-model="draftLocation.lat"
                               class="w-full rounded-xl border border-[#DCDCDC] px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#4A4A4A] mb-1">Longitude</label>
                        <input type="number" step="0.000001" x-model="draftLocation.lng"
                               class="w-full rounded-xl border border-[#DCDCDC] px-3 py-2 text-xs">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="locationModalOpen = false" class="px-4 py-2 rounded-full text-sm font-bold text-[#727272] hover:bg-[#F7F7F7]">Batal</button>
                <button type="button" @click="saveLocation()" class="px-6 py-2 rounded-full text-sm font-extrabold bg-[#00880D] hover:bg-[#006C0A] text-white">Simpan Lokasi</button>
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
