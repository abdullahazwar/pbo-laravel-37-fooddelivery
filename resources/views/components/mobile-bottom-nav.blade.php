@php
    $user = auth()->user();
    $roleItems = $user ? \App\Support\RoleMenu::items($user) : [];
    $isHome = request()->routeIs('home');
    $isDashboard = $user && request()->routeIs(\App\Support\RoleMenu::dashboardRouteName($user));
    $isOrders = request()->routeIs('orders.index');
    $isSettings = request()->routeIs('settings.*');
@endphp

<nav aria-label="Navigasi Mobile"
     class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-[#EAEAEA] shadow-[0_-4px_20px_rgba(0,0,0,0.06)]">
    @auth
        <div class="grid grid-cols-4 max-w-lg mx-auto">
            {{-- Beranda --}}
            <a href="{{ route('home') }}"
               class="relative flex flex-col items-center justify-center py-2.5 px-1 transition {{ $isHome ? 'text-[#00880D]' : 'text-[#727272] hover:text-[#1C1C1C]' }}">
                @if($isHome)
                    <span class="absolute top-0 w-9 h-[3px] rounded-b-full bg-[#00880D]"></span>
                @endif
                <x-nav-icon name="home" :active="$isHome" class="w-5 h-5" />
                <span class="text-[11px] mt-1 leading-none {{ $isHome ? 'font-extrabold' : 'font-semibold' }}">Beranda</span>
            </a>

            @foreach($roleItems as $item)
                @php
                    $isActive = match ($item['key']) {
                        'dashboard' => $isDashboard,
                        'history' => $isOrders,
                        'settings' => $isSettings,
                        default => false,
                    };
                @endphp
                <a href="{{ $item['url'] }}"
                   class="relative flex flex-col items-center justify-center py-2.5 px-1 transition {{ $isActive ? 'text-[#00880D]' : 'text-[#727272] hover:text-[#1C1C1C]' }}">
                    @if($isActive)
                        <span class="absolute top-0 w-9 h-[3px] rounded-b-full bg-[#00880D]"></span>
                    @endif
                    <x-nav-icon :name="$item['icon_key']" class="w-5 h-5" />
                    <span class="text-[11px] mt-1 leading-none truncate max-w-full {{ $isActive ? 'font-extrabold' : 'font-semibold' }}">{{ $item['short_label'] }}</span>
                </a>
            @endforeach
        </div>
    @else
        <div class="grid grid-cols-4 max-w-lg mx-auto">
            <a href="{{ route('home') }}"
               class="relative flex flex-col items-center justify-center py-2 px-1 transition {{ $isHome ? 'text-[#00880D]' : 'text-[#727272]' }}">
                @if($isHome)
                    <span class="absolute top-0 w-7 h-[3px] rounded-b-full bg-[#00880D]"></span>
                @endif
                <svg class="w-5 h-5" fill="{{ $isHome ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="{{ $isHome ? '0' : '2' }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6.5h-5V21H4a1 1 0 01-1-1v-9.5z"/></svg>
                <span class="text-[10px] mt-1 leading-none {{ $isHome ? 'font-extrabold' : 'font-semibold' }}">Beranda</span>
            </a>

            <a href="{{ route('home') }}#katalog-resto"
               class="relative flex flex-col items-center justify-center py-2 px-1 text-[#727272] hover:text-[#1C1C1C] transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="text-[10px] font-semibold mt-1 leading-none">Eksplor</span>
            </a>

            <button type="button"
                    @click="$dispatch('open-cart')"
                    class="relative flex flex-col items-center justify-center py-2 px-1 text-[#727272] hover:text-[#1C1C1C] transition">
                <div class="relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span x-show="cart.count > 0"
                          x-cloak
                          x-text="cart.count"
                          class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-[#EE2737] text-white text-[9px] font-extrabold flex items-center justify-center"></span>
                </div>
                <span class="text-[10px] font-semibold mt-1 leading-none">Keranjang</span>
            </button>

            <a href="{{ route('login') }}"
               class="relative flex flex-col items-center justify-center py-2 px-1 transition {{ request()->routeIs('login') ? 'text-[#00880D]' : 'text-[#727272] hover:text-[#1C1C1C]' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-semibold mt-1 leading-none">Masuk</span>
            </a>
        </div>
    @endauth
</nav>
