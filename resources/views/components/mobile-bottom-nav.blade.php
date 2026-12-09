@php
    $user = auth()->user();
    $mobileItems = $user ? \App\Support\RoleMenu::mobileItems($user) : [];
    $isHome = request()->routeIs('home');
    $isDashboard = $user && request()->routeIs(\App\Support\RoleMenu::dashboardRouteName($user));
    $isOrders = request()->routeIs('orders.index');
    $isMitraOrders = request()->routeIs('merchant.orders') || request()->routeIs('courier.orders') || request()->routeIs('admin.orders');
    $isAdminComplaints = request()->routeIs('admin.complaints');
    $isAdminPartners = request()->routeIs('admin.partners');
    $isAdminPasswords = request()->routeIs('admin.passwords');
    $isMerchantMenus = request()->routeIs('merchant.menus');
    $isSettings = request()->routeIs('settings.*');

    $initialActiveTab = match (true) {
        $isHome => 'home',
        $isOrders => 'history',
        $isMitraOrders => 'pesanan',
        $isAdminComplaints => 'keluhan',
        $isAdminPartners => 'mitra',
        $isAdminPasswords => 'passwords',
        $isMerchantMenus => 'menu',
        $isSettings => 'settings',
        $isDashboard => 'dashboard',
        default => '',
    };

    $anchors = $user
        ? collect($mobileItems)->pluck('anchor')->filter()->values()->all()
        : [];

    $mobileGridCols = match (count($mobileItems)) {
        3 => 'grid-cols-3',
        5 => 'grid-cols-5',
        6 => 'grid-cols-6',
        default => 'grid-cols-4',
    };
@endphp

<nav aria-label="Navigasi Mobile"
     class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#EAEAEA] shadow-[0_-4px_20px_rgba(0,0,0,0.06)]">
    @auth
        <div x-data="{
                activeTab: @js($initialActiveTab),
                isOnDashboard: @js((bool) $isDashboard),
                anchors: @js($anchors),
                init() {
                    if (!this.isOnDashboard) return;
                    const hash = window.location.hash.replace('#', '');
                    if (this.anchors.includes(hash)) {
                        this.activeTab = hash;
                    }
                    window.addEventListener('scroll', () => this.onScrollSpy(), { passive: true });
                },
                handleTap(event, key, anchor) {
                    if (!this.isOnDashboard) return;
                    if (anchor) {
                        const target = document.getElementById(anchor);
                        if (target) {
                            event.preventDefault();
                            this.activeTab = key;
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            history.replaceState(null, '', '#' + anchor);
                        }
                    } else if (key === 'dashboard') {
                        event.preventDefault();
                        this.activeTab = 'dashboard';
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                        history.replaceState(null, '', window.location.pathname);
                    }
                },
                onScrollSpy() {
                    const offset = 180;
                    const y = window.scrollY;
                    let matched = 'dashboard';
                    let highestTop = -1;
                    for (const id of this.anchors) {
                        const el = document.getElementById(id);
                        if (el && (y + offset) >= el.offsetTop && el.offsetTop >= highestTop) {
                            highestTop = el.offsetTop;
                            matched = id;
                        }
                    }
                    this.activeTab = matched;
                }
             }"
             x-init="init()"
             class="grid {{ $mobileGridCols }} max-w-lg mx-auto">
            @foreach($mobileItems as $item)
                @if(($item['action'] ?? null) === 'open-cart')
                    <button type="button"
                            @click="$dispatch('open-cart')"
                            aria-label="Keranjang Belanja"
                            :class="cartOpen ? 'text-gofood-green' : 'text-gofood-muted hover:text-gofood-ink'"
                            class="relative flex flex-col items-center justify-center py-2.5 px-1 transition">
                        <span x-show="cartOpen"
                              x-cloak
                              class="absolute top-0 w-9 h-0.75 rounded-b-full bg-gofood-green"></span>
                        <div class="relative">
                            <x-nav-icon :name="$item['icon_key']" class="w-5 h-5" />
                            <span x-show="cart.count > 0"
                                  x-cloak
                                  x-text="cart.count"
                                  class="absolute -top-1.5 -right-2 min-w-4 h-4 px-1 rounded-full bg-gofood-green text-white text-[9px] font-extrabold flex items-center justify-center"></span>
                        </div>
                        <span :class="cartOpen ? 'font-extrabold' : 'font-semibold'"
                              class="text-[11px] mt-1 leading-none truncate max-w-full">
                            {{ $item['label'] }}
                        </span>
                    </button>
                @else
                    <a href="{{ $item['url'] }}"
                       @click="handleTap($event, @js($item['key']), @js($item['anchor']))"
                       :class="activeTab === @js($item['key']) ? 'text-gofood-green' : 'text-gofood-muted hover:text-gofood-ink'"
                       class="relative flex flex-col items-center justify-center py-2.5 px-1 transition">
                        <span x-show="activeTab === @js($item['key'])"
                              x-cloak
                              class="absolute top-0 w-9 h-0.75 rounded-b-full bg-gofood-green"></span>
                        <x-nav-icon :name="$item['icon_key']" class="w-5 h-5" />
                        <span :class="activeTab === @js($item['key']) ? 'font-extrabold' : 'font-semibold'"
                              class="text-[11px] mt-1 leading-none truncate max-w-full">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endif
            @endforeach
        </div>
    @else
        <div class="grid grid-cols-3 max-w-lg mx-auto">
            <a href="{{ route('home') }}"
               class="relative flex flex-col items-center justify-center py-2 px-1 transition {{ $isHome ? 'text-gofood-green' : 'text-gofood-muted' }}">
                @if($isHome)
                    <span class="absolute top-0 w-7 h-0.75 rounded-b-full bg-gofood-green"></span>
                @endif
                <x-nav-icon name="home" :active="$isHome" class="w-5 h-5" />
                <span class="text-[10px] mt-1 leading-none {{ $isHome ? 'font-extrabold' : 'font-semibold' }}">Beranda</span>
            </a>

            <a href="{{ route('home') }}#katalog-resto"
               class="relative flex flex-col items-center justify-center py-2 px-1 text-gofood-muted hover:text-gofood-ink transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="text-[10px] font-semibold mt-1 leading-none">Eksplor</span>
            </a>

            <a href="{{ route('login') }}"
               class="relative flex flex-col items-center justify-center py-2 px-1 transition {{ request()->routeIs('login') ? 'text-gofood-green' : 'text-gofood-muted hover:text-gofood-ink' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-semibold mt-1 leading-none">Masuk</span>
            </a>
        </div>
    @endauth
</nav>
