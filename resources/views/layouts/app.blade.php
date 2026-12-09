<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>@yield('title', 'Cicipin macam-macam resto paling top — AntarRasa')</title>
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
</head>
@php
    $sessionLocation = session('delivery_location', [
        'address' => auth()->user()?->address ?? 'Jl. Ahmad Yani No. 12, Pringsewu',
        'lat' => (float) (auth()->user()?->latitude ?? -5.3971400),
        'lng' => (float) (auth()->user()?->longitude ?? 105.2667900),
    ]);
    $showCart = auth()->check() && auth()->user()->isCustomer();
    $showLocationTools = ! auth()->check() || auth()->user()->isCustomer();
    $showHeaderLocation = $showLocationTools && request()->routeIs('home');
@endphp
<body class="bg-white text-gofood-ink font-sans antialiased min-h-screen flex flex-col"
      x-data="appShell({
          location: @js($sessionLocation),
          csrf: @js(csrf_token()),
          cartEnabled: @js($showCart),
          cartUrl: @js(route('api.cart.show')),
          cartUpdateBase: @js(url('/api/cart')),
          locationUrl: @js(route('api.location')),
          checkoutUrl: @js(route('checkout'))
      })"
      x-init="init()"
      @cart-updated.window="cart = $event.detail"
      @open-cart.window="cartOpen = true"
      @open-location-modal.window="locationModalOpen = true">

    @unless(View::hasSection('hideChrome'))
    @hasSection('customHeader')
        @yield('customHeader')
    @else
    {{-- GoFood-style Clean White Sticky Navbar --}}
    <header class="sticky top-0 z-40 bg-white border-b border-[#EAEAEA]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-17 flex items-center justify-between gap-3">
            {{-- Left: AntarRasa Brand Logo --}}
            <a href="{{ route('home') }}" class="flex items-center shrink-0">
                <img src="{{ asset('images/antarrasa-logo.png') }}"
                     alt="AntarRasa Food Delivery"
                     class="h-11 sm:h-12 w-auto object-contain">
            </a>

            @if($showHeaderLocation)
                {{-- Center: Compact Location Selector Pill --}}
                <button type="button"
                        @click="locationModalOpen = true"
                        class="flex-1 max-w-md flex items-center gap-2.5 px-4 py-2 rounded-full bg-[#F7F7F7] hover:bg-[#EFEFEF] border border-[#E8E8E8] transition text-left min-w-0">
                    <span class="text-gofood-red shrink-0">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                    </span>
                    <div class="truncate text-xs sm:text-sm">
                        <span class="text-gofood-muted hidden md:inline">Lokasimu: </span>
                        <span class="font-bold text-gofood-ink" x-text="location.address"></span>
                    </div>
                    <svg class="w-4 h-4 text-gofood-muted shrink-0 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
            @endif

            {{-- Right: Auth/User Controls --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @auth
                    @php
                        $currentUser = auth()->user();
                        $dropdownRoleLabel = \App\Support\RoleMenu::roleLabel($currentUser);
                        $dropdownMenuItems = \App\Support\RoleMenu::items($currentUser);
                        $ownDashboardRoute = \App\Support\RoleMenu::dashboardRouteName($currentUser);
                    @endphp
                    <div class="relative hidden md:block" x-data="{ open: false }">
                        <button type="button" @click="open = !open"
                                title="{{ $currentUser->name }} ({{ $dropdownRoleLabel }})"
                                aria-label="Menu Navigasi Profil {{ $currentUser->name }}"
                                :aria-expanded="open"
                                class="flex items-center gap-2 pl-1.5 pr-2.5 py-1.5 rounded-full border border-[#E8E8E8] hover:border-gofood-green bg-white transition cursor-pointer">
                            <span class="w-7 h-7 rounded-full bg-[#E8F5E9] text-gofood-green flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 12a4.25 4.25 0 100-8.5 4.25 4.25 0 000 8.5zm0 2c-4.14 0-7.5 2.01-7.5 4.5V20a.5.5 0 00.5.5h14a.5.5 0 00.5-.5v-1.5c0-2.49-3.36-4.5-7.5-4.5z"/>
                                </svg>
                            </span>
                            <svg class="w-4 h-4 text-gofood-ink shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        <div x-show="open" x-cloak @click.outside="open = false"
                             class="absolute right-0 mt-2 w-64 rounded-2xl bg-white shadow-xl border border-[#EAEAEA] overflow-hidden z-50">
                            <div class="px-4 py-2.5 border-b border-[#F2F2F2] bg-[#FAFAFA] flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-gofood-ink truncate">{{ $currentUser->name }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-[#E8F5E9] text-gofood-green text-[10px] font-extrabold shrink-0">{{ $dropdownRoleLabel }}</span>
                            </div>
                            <nav aria-label="Navigasi Profil" class="p-2 space-y-1">
                                @foreach($dropdownMenuItems as $menuItem)
                                    @if(($menuItem['action'] ?? null) === 'open-cart')
                                        <button type="button"
                                                @click="open = false; $dispatch('open-cart')"
                                                aria-label="Keranjang Belanja"
                                                :class="cartOpen ? 'bg-gofood-green text-white font-bold shadow-2xs' : 'text-gofood-ink font-medium hover:bg-[#F3F4F6] hover:text-gofood-green'"
                                                class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm transition">
                                            <span class="flex items-center gap-2.5">
                                                <x-nav-icon :name="$menuItem['icon_key']" class="w-4 h-4" ::class="cartOpen ? 'text-white' : 'text-gofood-muted'" />
                                                <span>{{ $menuItem['label'] }}</span>
                                            </span>
                                            <span x-show="cart.count > 0"
                                                  x-cloak
                                                  x-text="`${cart.count} item`"
                                                  :class="cartOpen ? 'bg-white/20 text-white' : 'bg-[#E8F5E9] text-gofood-green'"
                                                  class="text-[11px] font-extrabold px-2 py-0.5 rounded-full"></span>
                                        </button>
                                    @else
                                        @php
                                            $isDropdownActive = match ($menuItem['key']) {
                                                'dashboard' => request()->routeIs($ownDashboardRoute),
                                                'pesanan' => request()->routeIs('merchant.orders') || request()->routeIs('courier.orders') || request()->routeIs('admin.orders'),
                                                'keluhan' => request()->routeIs('admin.complaints'),
                                                'mitra' => request()->routeIs('admin.partners'),
                                                'passwords' => request()->routeIs('admin.passwords'),
                                                'menu' => request()->routeIs('merchant.menus'),
                                                'history' => request()->routeIs('orders.index'),
                                                'settings' => request()->routeIs('settings.*'),
                                                default => false,
                                            };
                                        @endphp
                                        <a href="{{ $menuItem['url'] }}"
                                           @click="open = false"
                                           class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm transition {{ $isDropdownActive ? 'bg-gofood-green text-white font-bold shadow-2xs' : 'text-gofood-ink font-medium hover:bg-[#F3F4F6] hover:text-gofood-green' }}">
                                            <span class="flex items-center gap-2.5">
                                                <x-nav-icon :name="$menuItem['icon_key']" class="w-4 h-4 {{ $isDropdownActive ? 'text-white' : 'text-gofood-muted' }}" />
                                                <span>{{ $menuItem['label'] }}</span>
                                            </span>
                                            @if(isset($menuItem['badge']))
                                                <span class="text-[11px] font-extrabold px-2 py-0.5 rounded-full {{ $isDropdownActive ? 'bg-white/20 text-white' : 'bg-[#E8F5E9] text-gofood-green' }}">
                                                    {{ $menuItem['badge'] }}
                                                </span>
                                            @endif
                                        </a>
                                    @endif
                                @endforeach
                            </nav>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden md:inline-flex px-5 py-2 rounded-full text-sm font-bold bg-gofood-green hover:bg-gofood-green-dark text-white transition">Masuk</a>
                @endauth
            </div>
        </div>
    </header>
    @endif
    @endunless

    {{-- Flash Messages (Auto-dismiss across all roles) --}}
    @if(session('success') || session('error'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4 space-y-2">
            @if(session('success'))
                <div x-data="{ visible: true, timer: null, start() { this.timer = setTimeout(() => this.visible = false, 4000); }, pause() { clearTimeout(this.timer); } }"
                     x-init="start()"
                     x-show="visible"
                     x-transition:leave="transition ease-in duration-300"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-2"
                     @mouseenter="pause()"
                     @mouseleave="start()"
                     role="status"
                     class="rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] text-gofood-green-dark px-4 py-3 text-sm font-semibold flex items-center justify-between gap-3 shadow-2xs">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-gofood-green" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </span>
                    <button type="button" @click="visible = false" aria-label="Tutup notifikasi"
                            class="w-6 h-6 rounded-full hover:bg-[#D7F0DA] flex items-center justify-center text-xs font-bold shrink-0 cursor-pointer">
                        ✕
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div x-data="{ visible: true, timer: null, start() { this.timer = setTimeout(() => this.visible = false, 5000); }, pause() { clearTimeout(this.timer); } }"
                     x-init="start()"
                     x-show="visible"
                     x-transition:leave="transition ease-in duration-300"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-2"
                     @mouseenter="pause()"
                     @mouseleave="start()"
                     role="alert"
                     class="rounded-2xl bg-red-50 border border-red-200 text-gofood-red px-4 py-3 text-sm font-semibold flex items-center justify-between gap-3 shadow-2xs">
                    <span>{{ session('error') }}</span>
                    <button type="button" @click="visible = false" aria-label="Tutup notifikasi"
                            class="w-6 h-6 rounded-full hover:bg-red-100 flex items-center justify-center text-xs font-bold shrink-0 cursor-pointer">
                        ✕
                    </button>
                </div>
            @endif
        </div>
    @endif

    {{-- Main Content --}}
    <main class="{{ View::hasSection('hideChrome') ? 'flex-1 min-w-0 w-full' : 'flex-1 min-w-0 w-full pb-20 md:pb-0' }}">
        @yield('content')
    </main>

    @unless(View::hasSection('hideChrome'))
    {{-- Gojek-style Mobile Sticky Bottom Navigation Panel --}}
    <x-mobile-bottom-nav />
    @endunless

    @if($showCart)
        {{-- Slide-Over Cart Drawer --}}
        <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 overflow-hidden">
            <div class="absolute inset-0 bg-black/45 backdrop-blur-xs" @click="cartOpen = false"></div>
            <div class="fixed inset-y-0 right-0 max-w-md w-full bg-white shadow-2xl flex flex-col">
                <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold text-gofood-ink">Keranjang Pesanan</h2>
                        <p class="text-xs text-gofood-muted" x-show="cart.restaurant" x-text="cart.restaurant?.name"></p>
                    </div>
                    <button type="button" @click="cartOpen = false" class="w-8 h-8 rounded-full hover:bg-[#F7F7F7] text-gofood-muted font-bold">✕</button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-3">
                    <template x-if="cart.items.length === 0">
                        <div class="text-center py-16">
                            <div class="text-4xl mb-3">🛍️</div>
                            <p class="font-extrabold text-gofood-ink">Keranjangmu masih kosong</p>
                            <p class="text-sm text-gofood-muted mt-1">Yuk cicipin resto paling top di sekitarmu!</p>
                        </div>
                    </template>

                    <template x-for="item in cart.items" :key="item.menu_id">
                        <div class="flex items-center gap-3 p-3.5 rounded-2xl bg-[#F7F7F7] border border-[#EAEAEA]">
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-sm text-gofood-ink truncate" x-text="item.name"></p>
                                <p class="text-xs text-gofood-green font-extrabold mt-0.5" x-text="formatRp(item.price)"></p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="updateQty(item.menu_id, item.quantity - 1)"
                                        class="w-7 h-7 rounded-full border border-gofood-green bg-white text-gofood-green font-bold hover:bg-[#E8F5E9]">-</button>
                                <span class="text-sm font-extrabold w-5 text-center" x-text="item.quantity"></span>
                                <button type="button" @click="updateQty(item.menu_id, item.quantity + 1)"
                                        class="w-7 h-7 rounded-full bg-gofood-green text-white font-bold hover:bg-gofood-green-dark">+</button>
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
                    <div class="flex justify-between text-base font-extrabold text-gofood-ink pt-2 border-t border-[#EAEAEA]">
                        <span>Total Pembayaran</span>
                        <span class="text-gofood-green" x-text="formatRp(cart.total)"></span>
                    </div>
                    <a :href="checkoutUrl"
                       class="mt-2 w-full inline-flex justify-center items-center py-3 px-5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold text-sm shadow transition">
                        Lanjut ke Pembayaran →
                    </a>
                </div>
            </div>
        </div>
    @endif

    @if($showLocationTools)
        {{-- Location Picker Modal --}}
        <div x-show="locationModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/45 backdrop-blur-xs" @click="locationModalOpen = false"></div>
        <div class="relative bg-white rounded-3xl max-w-xl w-full p-5 sm:p-6 shadow-2xl space-y-4 max-h-[92vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-extrabold text-gofood-ink">Pilih Lokasi Pengantaran</h3>
                    <p class="text-xs text-gofood-muted">Gunakan GPS saat ini, ketik alamat untuk deteksi otomatis, atau geser pin di peta</p>
                </div>
                <button type="button" @click="locationModalOpen = false" class="w-8 h-8 rounded-full hover:bg-[#F7F7F7] text-gofood-muted hover:text-gofood-ink font-bold">✕</button>
            </div>

            {{-- Mode Selector: GPS Saat Ini vs Cari Manual --}}
            <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-[#F4F4F5]">
                <button type="button"
                        @click="selectLocationMode('gps')"
                        :class="locationMode === 'gps' ? 'bg-white text-gofood-green shadow-xs' : 'text-[#4A4A4A] hover:text-gofood-ink'"
                        class="py-2 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center gap-1.5 transition">
                    <span>📍</span>
                    <span>Lokasi Saat Ini</span>
                </button>
                <button type="button"
                        @click="selectLocationMode('manual')"
                        :class="locationMode === 'manual' ? 'bg-white text-gofood-green shadow-xs' : 'text-[#4A4A4A] hover:text-gofood-ink'"
                        class="py-2 px-3 rounded-xl text-xs sm:text-sm font-extrabold flex items-center justify-center gap-1.5 transition">
                    <span>🗺️</span>
                    <span>Cari Manual / Peta</span>
                </button>
            </div>

            {{-- GPS Trigger Banner --}}
            <div x-show="locationMode === 'gps'" class="space-y-2">
                <button type="button" @click="useGps()"
                        class="w-full py-2.5 px-4 rounded-full border border-gofood-green bg-[#E8F5E9] hover:bg-[#D7F0DA] text-gofood-green font-bold text-sm flex items-center justify-center gap-2 transition">
                    <span>📡</span>
                    <span x-text="gpsLoading ? 'Mendeteksi lokasi GPS...' : 'Deteksi Lokasi GPS Sekarang'"></span>
                </button>
                <p x-show="geoNotice" x-text="geoNotice" class="text-[11px] font-semibold text-gofood-green-dark text-center"></p>
            </div>

            {{-- Address Input with Auto-Detect Geocoding --}}
            <div class="space-y-2 relative">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold text-[#4A4A4A]">Alamat Lengkap (otomatis mendeteksi titik peta saat diketik)</label>
                    <span x-show="geoLoading" x-cloak class="text-[11px] font-bold text-gofood-green">Mencari titik...</span>
                </div>
                <div class="flex gap-2">
                    <input type="text"
                           x-model="draftLocation.address"
                           @input.debounce.650ms="autoDetectAddress(true)"
                           @keydown.enter.prevent="autoDetectAddress(false)"
                           class="flex-1 rounded-xl border border-[#DCDCDC] px-3.5 py-2.5 text-sm focus:border-gofood-green focus:outline-none"
                           placeholder="Ketik jalan, kelurahan, atau kota (mis: Jl. Ahmad Yani, Pringsewu)">
                    <button type="button" @click="autoDetectAddress(false)"
                            class="px-4 py-2 rounded-xl bg-[#F7F7F7] hover:bg-[#EFEFEF] border border-[#DCDCDC] text-xs font-bold text-gofood-ink shrink-0 transition">
                        Cari
                    </button>
                </div>

                {{-- Autocomplete Suggestions --}}
                <div x-show="geoSuggestions.length > 0" x-cloak
                     class="rounded-2xl border border-[#EAEAEA] bg-white shadow-lg divide-y divide-[#F2F2F2] max-h-40 overflow-y-auto">
                    <template x-for="item in geoSuggestions" :key="item.place_id">
                        <button type="button"
                                @click="applyGeoSuggestion(item)"
                                class="w-full text-left px-3.5 py-2 text-xs hover:bg-[#F2FBF3] transition flex items-start gap-2">
                            <span class="text-gofood-red shrink-0">📍</span>
                            <span class="text-gofood-ink font-medium line-clamp-2" x-text="item.display_name"></span>
                        </button>
                    </template>
                </div>
                <p x-show="geoError" x-cloak x-text="geoError" class="text-[11px] font-semibold text-gofood-red"></p>
            </div>

            {{-- Interactive Leaflet Map --}}
            <div class="space-y-1.5">
                <div id="location-picker-map" class="w-full h-56 sm:h-64 rounded-2xl border border-[#EAEAEA] bg-[#F7F7F7] z-0"></div>
                <p class="text-[11px] text-gofood-muted">Klik peta atau geser pin merah untuk menyesuaikan titik pengantaran secara tepat.</p>
            </div>

            {{-- Coordinates Readout --}}
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-gofood-muted mb-1">Latitude</label>
                    <input type="number" step="0.000001" x-model.number="draftLocation.lat"
                           @change="syncMapToDraft()"
                           class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] px-3 py-1.5 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gofood-muted mb-1">Longitude</label>
                    <input type="number" step="0.000001" x-model.number="draftLocation.lng"
                           @change="syncMapToDraft()"
                           class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] px-3 py-1.5 text-xs font-mono">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-[#F2F2F2]">
                <button type="button" @click="locationModalOpen = false" class="px-4 py-2 rounded-full text-sm font-bold text-gofood-muted hover:bg-[#F7F7F7]">Batal</button>
                <button type="button" @click="saveLocation()" class="px-6 py-2 rounded-full text-sm font-extrabold bg-gofood-green hover:bg-gofood-green-dark text-white shadow-xs">Simpan Lokasi</button>
            </div>
        </div>
        </div>
    @endif

    <script>
        window.AntarRasaGeo = {
            async searchAddress(query) {
                const q = String(query || '').trim();
                if (q.length < 3) return [];
                try {
                    const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&limit=5&countrycodes=id&q=${encodeURIComponent(q)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return [];
                    return await res.json();
                } catch {
                    return [];
                }
            },
            async reverseGeocode(lat, lng) {
                try {
                    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return null;
                    const data = await res.json();
                    return data?.display_name || null;
                } catch {
                    return null;
                }
            }
        };

        function appShell(config) {
            return {
                location: config.location,
                draftLocation: { ...config.location },
                locationModalOpen: false,
                locationMode: 'manual',
                gpsLoading: false,
                geoLoading: false,
                geoSuggestions: [],
                geoError: '',
                geoNotice: '',
                map: null,
                marker: null,
                cartOpen: false,
                checkoutUrl: config.checkoutUrl,
                cart: { restaurant: null, items: [], count: 0, subtotal: 0, delivery_fee: 0, service_fee: 0, total: 0 },
                async init() {
                    await this.refreshCart();
                    this.$watch('locationModalOpen', (open) => {
                        if (open) {
                            this.draftLocation = { ...this.location };
                            this.geoSuggestions = [];
                            this.geoError = '';
                            this.geoNotice = '';
                            this.$nextTick(() => this.initOrRefreshMap());
                        }
                    });
                },
                async refreshCart() {
                    if (!config.cartEnabled) return;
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
                selectLocationMode(mode) {
                    this.locationMode = mode;
                    this.geoError = '';
                    if (mode === 'gps') {
                        this.useGps();
                    }
                },
                initOrRefreshMap() {
                    if (typeof L === 'undefined') return;
                    const el = document.getElementById('location-picker-map');
                    if (!el) return;

                    const lat = Number(this.draftLocation.lat) || -5.39714;
                    const lng = Number(this.draftLocation.lng) || 105.26679;

                    if (!this.map) {
                        this.map = L.map(el).setView([lat, lng], 15);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap',
                            maxZoom: 19,
                        }).addTo(this.map);

                        this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);

                        this.marker.on('dragend', async () => {
                            const pos = this.marker.getLatLng();
                            await this.setPointFromMap(pos.lat, pos.lng);
                        });

                        this.map.on('click', async (e) => {
                            await this.setPointFromMap(e.latlng.lat, e.latlng.lng);
                        });
                    } else {
                        this.syncMapToDraft();
                    }

                    setTimeout(() => this.map?.invalidateSize(), 150);
                },
                syncMapToDraft() {
                    if (!this.map || !this.marker) return;
                    const lat = Number(this.draftLocation.lat);
                    const lng = Number(this.draftLocation.lng);
                    if (Number.isFinite(lat) && Number.isFinite(lng)) {
                        this.marker.setLatLng([lat, lng]);
                        this.map.setView([lat, lng], Math.max(this.map.getZoom(), 15), { animate: true });
                    }
                },
                async setPointFromMap(lat, lng) {
                    this.draftLocation.lat = Number(lat.toFixed(6));
                    this.draftLocation.lng = Number(lng.toFixed(6));
                    this.syncMapToDraft();
                    this.geoSuggestions = [];
                    const resolved = await window.AntarRasaGeo.reverseGeocode(this.draftLocation.lat, this.draftLocation.lng);
                    if (resolved) {
                        this.draftLocation.address = resolved;
                    }
                },
                async autoDetectAddress(isTyping = true) {
                    const q = String(this.draftLocation.address || '').trim();
                    this.geoError = '';
                    if (q.length < 4) {
                        this.geoSuggestions = [];
                        return;
                    }

                    this.geoLoading = true;
                    const results = await window.AntarRasaGeo.searchAddress(q);
                    this.geoLoading = false;

                    if (!results.length) {
                        this.geoSuggestions = [];
                        if (!isTyping) {
                            this.geoError = 'Alamat tidak ditemukan di peta. Coba sertakan nama kota atau geser pin secara manual.';
                        }
                        return;
                    }

                    this.geoSuggestions = results;
                    const best = results[0];
                    this.draftLocation.lat = Number(parseFloat(best.lat).toFixed(6));
                    this.draftLocation.lng = Number(parseFloat(best.lon).toFixed(6));
                    this.syncMapToDraft();
                },
                applyGeoSuggestion(item) {
                    this.draftLocation.address = item.display_name;
                    this.draftLocation.lat = Number(parseFloat(item.lat).toFixed(6));
                    this.draftLocation.lng = Number(parseFloat(item.lon).toFixed(6));
                    this.geoSuggestions = [];
                    this.geoError = '';
                    this.syncMapToDraft();
                },
                useGps() {
                    if (!navigator.geolocation) {
                        this.geoError = 'Browser tidak mendukung deteksi GPS.';
                        return;
                    }
                    this.gpsLoading = true;
                    this.geoError = '';
                    this.geoNotice = '';
                    navigator.geolocation.getCurrentPosition(
                        async (pos) => {
                            this.draftLocation.lat = Number(pos.coords.latitude.toFixed(6));
                            this.draftLocation.lng = Number(pos.coords.longitude.toFixed(6));
                            this.syncMapToDraft();
                            const resolved = await window.AntarRasaGeo.reverseGeocode(this.draftLocation.lat, this.draftLocation.lng);
                            this.draftLocation.address = resolved || `Lokasi GPS (${this.draftLocation.lat}, ${this.draftLocation.lng})`;
                            this.gpsLoading = false;
                            this.geoNotice = '✓ Lokasi saat ini berhasil dideteksi dan dipasangkan ke peta.';
                        },
                        () => {
                            this.gpsLoading = false;
                            this.locationMode = 'manual';
                            this.geoError = 'Izin lokasi ditolak atau tidak tersedia. Silakan ketik alamat atau pilih titik di peta.';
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
                        await this.refreshCart();
                        window.dispatchEvent(new CustomEvent('location-updated', { detail: data.location }));
                    }
                }
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
