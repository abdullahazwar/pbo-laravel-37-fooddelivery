@props(['active' => 'dashboard'])

@php
    $user = auth()->user();
    $menuItems = $user ? \App\Support\RoleMenu::items($user) : [];
    $isOnOwnDashboard = $user && request()->routeIs(\App\Support\RoleMenu::dashboardRouteName($user));
@endphp

@if($user && !empty($menuItems))
    <div x-data="{
            currentKey: @js($active),
            isOnDashboard: @js((bool) $isOnOwnDashboard),
            init() {
                if (this.isOnDashboard) {
                    const hash = window.location.hash.replace('#', '');
                    if (hash === 'pesanan') this.currentKey = 'orders';
                    window.addEventListener('scroll', () => this.onScrollSpy(), { passive: true });
                }
            },
            handleNavClick(event, key, anchor) {
                if (this.isOnDashboard && anchor) {
                    const target = document.getElementById(anchor);
                    if (target) {
                        event.preventDefault();
                        this.currentKey = key;
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        history.replaceState(null, '', '#' + anchor);
                    }
                } else if (this.isOnDashboard && key === 'dashboard') {
                    event.preventDefault();
                    this.currentKey = 'dashboard';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    history.replaceState(null, '', window.location.pathname);
                }
            },
            onScrollSpy() {
                const pesananEl = document.getElementById('pesanan');
                const offset = 180;
                const y = window.scrollY;
                if (pesananEl && (y + offset) >= pesananEl.offsetTop && this.hasOrdersTab()) {
                    this.currentKey = 'orders';
                } else {
                    this.currentKey = 'dashboard';
                }
            },
            hasOrdersTab() {
                return @js(collect($menuItems)->contains('key', 'orders'));
            }
         }"
         x-init="init()"
         class="hidden md:block sticky top-18.5 z-30 bg-white/95 backdrop-blur-xs rounded-2xl border border-[#EAEAEA] shadow-xs overflow-hidden">
        <nav aria-label="Navigasi Dasbor" class="grid grid-cols-4 max-w-3xl mx-auto">
            {{-- Beranda --}}
            <a href="{{ route('home') }}"
               class="relative flex flex-col items-center justify-center py-2.5 px-3 text-gofood-muted hover:text-gofood-ink transition">
                <x-nav-icon name="home" class="w-5 h-5" />
                <span class="text-xs font-semibold mt-1 leading-none">Beranda</span>
            </a>

            @foreach($menuItems as $item)
                <a href="{{ $item['url'] }}"
                   @click="handleNavClick($event, @js($item['key']), @js($item['anchor']))"
                   :class="currentKey === @js($item['key'])
                       ? 'text-gofood-green'
                       : 'text-gofood-muted hover:text-gofood-ink'"
                   class="relative flex flex-col items-center justify-center py-2.5 px-3 transition">
                    <span x-show="currentKey === @js($item['key'])"
                          x-cloak
                          class="absolute top-0 w-10 h-0.75 rounded-b-full bg-gofood-green"></span>
                    <x-nav-icon :name="$item['icon_key']" class="w-5 h-5" />
                    <span :class="currentKey === @js($item['key']) ? 'font-extrabold' : 'font-semibold'"
                          class="text-xs mt-1 leading-none">
                        {{ $item['label'] }}
                    </span>
                </a>
            @endforeach
        </nav>
    </div>
@endif
