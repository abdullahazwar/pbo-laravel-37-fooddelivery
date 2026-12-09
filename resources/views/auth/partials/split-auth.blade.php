@php
    $initialMode = $initialMode ?? 'login';
    $registerType = $registerType ?? 'customer';
    $defaultRole = $defaultRole ?? ($registerType === 'partner' ? 'courier' : 'customer');
    $categories = $categories ?? \App\Models\Restaurant::CATEGORIES;
@endphp

<div class="auth-stage {{ $initialMode === 'register' ? 'is-register' : 'is-login' }} relative w-full min-h-screen lg:h-screen lg:overflow-hidden bg-[#F7F7F7] flex flex-col lg:block"
     :class="{ 'is-register': mode === 'register', 'is-login': mode === 'login' }"
     x-data="{
         mode: @js($initialMode),
         registerType: @js($registerType),
         email: @js(old('email', '')),
         password: '',
         showLoginPassword: false,
         forgotHint: false,
         role: @js(old('role', $defaultRole === 'customer' ? 'courier' : $defaultRole)),
         showRegPassword: false,
         showRegPasswordConfirm: false,
         loginUrl: @js(route('login')),
         registerUrl: @js(route('register')),
         partnerRegisterUrl: @js(route('partner.register', ['role' => 'courier'])),
         switchMode(target, event = null, targetRegisterType = null) {
             if (event) {
                 if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                 event.preventDefault();
             }
             if (targetRegisterType) {
                 this.registerType = targetRegisterType;
                 if (targetRegisterType === 'partner' && !['courier', 'merchant'].includes(this.role)) {
                     this.role = 'courier';
                 }
             }
             if (this.mode === target && !targetRegisterType) return;
             this.mode = target;
             this.forgotHint = false;
             const nextUrl = target === 'register'
                 ? (this.registerType === 'partner' ? this.partnerRegisterUrl : this.registerUrl)
                 : this.loginUrl;
             const nextTitle = target === 'register'
                 ? (this.registerType === 'partner' ? 'Daftar Mitra Kurir & Restoran — AntarRasa' : 'Daftar Akun — AntarRasa')
                 : 'Masuk — AntarRasa';
             document.title = nextTitle;
             const currentFull = window.location.pathname + window.location.search;
             const nextParsed = new URL(nextUrl, window.location.origin);
             const nextFull = nextParsed.pathname + nextParsed.search;
             if (currentFull !== nextFull) {
                 history.pushState({ authMode: target, registerType: this.registerType }, '', nextUrl);
             }
         },
         syncFromUrl() {
             const path = window.location.pathname;
             const regPath = new URL(this.registerUrl, window.location.origin).pathname;
             const partnerPath = new URL(this.partnerRegisterUrl, window.location.origin).pathname;
             if (path === partnerPath) {
                 this.mode = 'register';
                 this.registerType = 'partner';
                 document.title = 'Daftar Mitra Kurir & Restoran — AntarRasa';
             } else if (path === regPath) {
                 this.mode = 'register';
                 this.registerType = 'customer';
                 document.title = 'Daftar Akun — AntarRasa';
             } else {
                 this.mode = 'login';
                 document.title = 'Masuk — AntarRasa';
             }
         }
     }"
     @popstate.window="syncFromUrl()">

    {{-- Sliding Dark Hero Panel (Left on Login, Right on Register) --}}
    <section class="auth-hero auth-glide-panel order-1 lg:order-none relative lg:absolute lg:inset-y-0 lg:left-0 lg:w-1/2 z-20 overflow-hidden bg-linear-to-b from-[#101820] via-[#132028] to-[#0B1218] text-white flex flex-col justify-between min-h-60 sm:min-h-68 lg:min-h-full">
        {{-- Subtle GoFood Green Ambient Glow --}}
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_38%,rgba(0,136,13,0.24),transparent_62%)]"></div>

        {{-- Top Bar: Back to Home & Welcome Hexagon Emblem --}}
        <div class="relative z-10 px-6 pt-5 sm:px-10 sm:pt-8">
            <div class="flex items-center justify-between"
                 :class="mode === 'register' ? 'lg:justify-end' : 'lg:justify-start'">
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-semibold text-white/90 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>Beranda</span>
                </a>
            </div>

            <div class="mt-5 sm:mt-8 lg:mt-10 flex items-center justify-center gap-3.5">
                <div class="text-left">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Welcome</h2>
                    <p class="text-xs text-[#B9E4C9] font-medium tracking-wide"
                       x-text="mode === 'register' ? 'Gabung di AntarRasa' : 'AntarRasa Food Delivery'">
                        {{ $initialMode === 'register' ? 'Gabung di AntarRasa' : 'AntarRasa Food Delivery' }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Center Illustration: Tilted Steaming Food Cloche with Motion Lines --}}
        <div class="relative z-10 flex-1 flex flex-col items-center justify-center px-6 py-5 sm:py-8">
            <div class="-rotate-12 transition-transform duration-500 hover:-rotate-6">
                <svg viewBox="0 0 180 120" class="w-34 sm:w-44 lg:w-48 h-auto drop-shadow-[0_10px_18px_rgba(0,0,0,0.4)]" fill="none" aria-hidden="true">
                    <line x1="16" y1="54" x2="42" y2="54" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round"/>
                    <line x1="8" y1="68" x2="36" y2="68" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round"/>
                    <line x1="22" y1="82" x2="44" y2="82" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round"/>

                    <path d="M88 22 C84 16, 92 12, 88 6" stroke="#B9E4C9" stroke-width="3" stroke-linecap="round"/>
                    <path d="M106 20 C102 14, 110 10, 106 4" stroke="#B9E4C9" stroke-width="3" stroke-linecap="round"/>
                    <path d="M124 23 C120 17, 128 13, 124 7" stroke="#B9E4C9" stroke-width="3" stroke-linecap="round"/>

                    <circle cx="106" cy="33" r="5.5" fill="#FFFFFF" stroke="#101820" stroke-width="2.5"/>
                    <path d="M58 80 C58 50, 154 50, 154 80 Z" fill="#FFFFFF" stroke="#101820" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M72 72 C76 58, 92 52, 104 52" stroke="#00880D" stroke-width="2.5" stroke-linecap="round"/>
                    <rect x="48" y="80" width="116" height="11" rx="5.5" fill="#FFFFFF" stroke="#101820" stroke-width="3"/>
                    <path d="M62 91 L150 91 L142 98 L70 98 Z" fill="#00880D" stroke="#101820" stroke-width="2.5" stroke-linejoin="round"/>
                </svg>
            </div>
            <p class="hidden lg:block mt-4 text-xs sm:text-sm text-white/80 text-center max-w-xs font-medium leading-relaxed"
               x-text="mode === 'register' ? 'Daftar akun pelanggan dalam hitungan detik untuk mulai memesan kuliner favorit di sekitarmu.' : 'Cicipin macam-macam resto paling top, pesan cepat dan lacak kurir secara langsung.'">
                {{ $initialMode === 'register' ? 'Daftar akun pelanggan dalam hitungan detik untuk mulai memesan kuliner favorit di sekitarmu.' : 'Cicipin macam-macam resto paling top, pesan cepat dan lacak kurir secara langsung.' }}
            </p>
        </div>

        {{-- Bottom Layered Paper-Cut Waves --}}
        <div class="relative z-10 w-full leading-none -mb-px select-none">
            <svg viewBox="0 0 800 170" preserveAspectRatio="none" class="w-full h-16 sm:h-24 lg:h-32 block" aria-hidden="true">
                <path d="M0,92 C48,60 112,72 145,104 C188,68 258,76 292,110 C342,74 415,82 454,116 C504,76 578,80 618,110 C665,58 748,54 800,88 L800,170 L0,170 Z"
                      fill="#CFEAD3"/>
                <path d="M0,110 C55,80 120,90 156,122 C202,88 272,94 310,126 C362,92 436,100 478,128 C532,94 606,96 650,122 C698,74 762,76 800,104 L800,170 L0,170 Z"
                      fill="#E8F5E9"/>
                <path d="M0,128 C62,102 128,112 168,140 C216,106 286,112 326,142 C382,110 456,118 498,144 C554,112 628,114 674,138 C718,92 770,96 800,120 L800,170 L0,170 Z"
                      fill="#F7F7F7"/>
            </svg>
        </div>
    </section>

    {{-- Sliding Form Panel (Right on Login, Left on Register) --}}
    <section class="auth-form auth-glide-panel order-2 lg:order-none relative lg:absolute lg:inset-y-0 lg:left-0 lg:w-1/2 z-10 flex flex-col justify-between bg-[#F7F7F7] px-6 py-8 sm:px-10 lg:px-12 lg:overflow-y-auto">
        <div class="flex-1 flex items-center justify-center py-2">
            <div class="w-full max-w-md grid grid-cols-1 items-center">

            {{-- LOGIN FORM --}}
            <div :inert="mode !== 'login'"
                 :class="mode === 'login' ? 'opacity-100 delay-150 pointer-events-auto z-10' : 'max-lg:hidden opacity-0 pointer-events-none select-none z-0'"
                 class="col-start-1 row-start-1 w-full max-w-sm mx-auto space-y-6 transition-opacity duration-250 ease-in-out">

                <div class="flex flex-col items-center space-y-4">
                    <div class="w-20 h-20 rounded-full bg-gofood-green shadow-[0_8px_20px_rgba(238,39,55,0.22)] flex items-center justify-center ring-4 ring-red-100">
                        <svg viewBox="0 0 64 64" class="w-11 h-11" fill="none" aria-hidden="true">
                            <path d="M12 31 L32 15 L52 31 Z" fill="#FFFFFF" stroke="#1C1C1C" stroke-width="2.4" stroke-linejoin="round"/>
                            <rect x="16" y="31" width="32" height="20" fill="#FFFFFF" stroke="#1C1C1C" stroke-width="2.4" stroke-linejoin="round"/>
                            <path d="M27 51 V39 C27 36.2 29.2 34 32 34 C34.8 34 37 36.2 37 39 V51 Z" fill="#FFF3C4" stroke="#1C1C1C" stroke-width="2.2"/>
                        </svg>
                    </div>

                    <div class="w-full flex items-center gap-3">
                        <span class="h-0.5 flex-1 bg-linear-to-r from-transparent via-[#727272]/50 to-[#1C1C1C]"></span>
                        <h1 class="text-lg font-extrabold tracking-tight text-gofood-ink whitespace-nowrap">User Login</h1>
                        <span class="h-0.5 flex-1 bg-linear-to-l from-transparent via-[#727272]/50 to-[#1C1C1C]"></span>
                    </div>
                </div>

                @if($errors->any() && $initialMode === 'login')
                    <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-gofood-red text-center">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                    @csrf

                    <div class="relative flex items-center h-12 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-5">
                        <label for="login-email" class="sr-only">Email</label>
                        <input type="email"
                               id="login-email"
                               name="email"
                               x-model="email"
                               placeholder="Email"
                               autocomplete="username"
                               spellcheck="false"
                               required
                               class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-3">
                        <svg class="w-5 h-5 text-white shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 12a4.5 4.5 0 100-9 4.5 4.5 0 000 9zm0 2c-4.42 0-8 2.24-8 5v1.5a.5.5 0 00.5.5h15a.5.5 0 00.5-.5V19c0-2.76-3.58-5-8-5z"/>
                        </svg>
                    </div>

                    <div class="relative flex items-center h-12 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-5">
                        <label for="login-password" class="sr-only">Kata Sandi</label>
                        <input :type="showLoginPassword ? 'text' : 'password'"
                               id="login-password"
                               name="password"
                               x-model="password"
                               placeholder="Kata Sandi"
                               autocomplete="current-password"
                               required
                               class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-3">
                        <button type="button"
                                @click="showLoginPassword = !showLoginPassword"
                                :aria-label="showLoginPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                class="text-white/95 hover:text-white shrink-0 focus:outline-none cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3.75 3.75 0 11-5.303 5.303L4.5 16.5V19.5h3l1.5-1.5v-1.5h1.5l1.947-1.947a3.75 3.75 0 013.303-9.303z"/>
                                <circle cx="15.5" cy="8.5" r="1" fill="currentColor"/>
                            </svg>
                        </button>
                    </div>

                    <div class="flex items-center justify-between px-2 pt-0.5 text-xs">
                        <label class="inline-flex items-center gap-2 font-medium text-[#4A4A4A] cursor-pointer select-none">
                            <input type="checkbox"
                                   name="remember"
                                   class="w-4 h-4 rounded border-[#DCDCDC] text-gofood-green accent-gofood-green focus:ring-gofood-green">
                            <span>Ingat saya</span>
                        </label>
                        <button type="button"
                                @click="forgotHint = !forgotHint"
                                class="font-medium text-gofood-muted hover:text-gofood-ink hover:underline transition cursor-pointer">
                            Lupa kata sandi?
                        </button>
                    </div>

                    <div x-show="forgotHint" x-cloak
                         class="rounded-xl bg-[#E8F5E9] border border-[#B9E4C9] px-3.5 py-2.5 text-[11px] text-gofood-green-dark leading-relaxed">
                        Silakan hubungi Admin AntarRasa untuk bantuan pengaturan ulang kata sandi akun Anda.
                    </div>

                    <div class="pt-2 flex flex-col items-center gap-3">
                        <button type="submit"
                                class="w-52 py-3 rounded-full bg-[#101820] hover:bg-gofood-green-dark active:scale-[0.99] text-white font-extrabold text-xs tracking-[0.16em] uppercase shadow-[0_6px_16px_rgba(16,24,32,0.2)] transition cursor-pointer">
                            MASUK
                        </button>
                        <div class="text-center space-y-1.5">
                            <p class="text-[11px] font-medium text-gofood-muted">Belum punya akun?</p>
                            <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs font-bold">
                                <a href="{{ route('register') }}"
                                   @click="switchMode('register', $event, 'customer')"
                                   class="text-gofood-green hover:text-gofood-green-dark hover:underline underline-offset-2 transition">
                                    Daftar Pelanggan
                                </a>
                                <span class="text-[#DCDCDC]"></span>
                                <a href="{{ route('partner.register', ['role' => 'courier']) }}"
                                   @click="switchMode('register', $event, 'partner')"
                                   class="text-gofood-green hover:text-gofood-green-dark hover:underline underline-offset-2 transition">
                                    Daftar Kurir / Mitra
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- REGISTER FORM --}}
            <div :inert="mode !== 'register'"
                 :class="mode === 'register' ? 'opacity-100 delay-150 pointer-events-auto z-10' : 'max-lg:hidden opacity-0 pointer-events-none select-none z-0'"
                 class="col-start-1 row-start-1 w-full max-w-md mx-auto space-y-5 transition-opacity duration-250 ease-in-out">

                <div class="flex flex-col items-center space-y-3.5">
                    <div class="w-20 h-20 rounded-full bg-gofood-red shadow-[0_8px_20px_rgba(238,39,55,0.22)] flex items-center justify-center ring-4 ring-red-100">
                        <svg viewBox="0 0 64 64" class="w-11 h-11" fill="none" aria-hidden="true">
                            <path d="M12 31 L32 15 L52 31 Z" fill="#FFFFFF" stroke="#1C1C1C" stroke-width="2.4" stroke-linejoin="round"/>
                            <rect x="16" y="31" width="32" height="20" fill="#FFFFFF" stroke="#1C1C1C" stroke-width="2.4" stroke-linejoin="round"/>
                            <path d="M27 51 V39 C27 36.2 29.2 34 32 34 C34.8 34 37 36.2 37 39 V51 Z" fill="#FFF3C4" stroke="#1C1C1C" stroke-width="2.2"/>
                        </svg>
                    </div>

                    <div class="w-full flex items-center gap-3">
                        <span class="h-0.5 flex-1 bg-linear-to-r from-transparent via-[#727272]/50 to-[#1C1C1C]"></span>
                        <h1 class="text-lg font-extrabold tracking-tight text-gofood-ink whitespace-nowrap">Create Account</h1>
                        <span class="h-0.5 flex-1 bg-linear-to-l from-transparent via-[#727272]/50 to-[#1C1C1C]"></span>
                    </div>
                </div>

                @if($errors->any() && $initialMode === 'register')
                    <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-gofood-red space-y-1">
                        @foreach($errors->all() as $err)
                            <p>• {{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form x-show="registerType === 'customer'" method="POST" action="{{ route('register.post') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="role" value="customer">

                    <div class="rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] px-4 py-2.5 flex items-center justify-center gap-2 text-xs">
                        <span class="font-bold text-gofood-green-dark item-center justify-center">Pendaftaran Akun</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="register-name" class="sr-only">Nama Lengkap</label>
                            <input type="text"
                                   id="register-name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   placeholder="Nama Lengkap"
                                   autocomplete="name"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <svg class="w-4 h-4 text-white shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 12a4.5 4.5 0 100-9 4.5 4.5 0 000 9zm0 2c-4.42 0-8 2.24-8 5v1.5a.5.5 0 00.5.5h15a.5.5 0 00.5-.5V19c0-2.76-3.58-5-8-5z"/>
                            </svg>
                        </div>

                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="register-phone" class="sr-only">Nomor HP / WhatsApp</label>
                            <input type="tel"
                                   id="register-phone"
                                   name="phone"
                                   value="{{ old('phone') }}"
                                   placeholder="No. HP (0812...)"
                                   autocomplete="tel"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102A1.125 1.125 0 005.872 2.25H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                            </svg>
                        </div>
                    </div>

                    <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-5">
                        <label for="register-email" class="sr-only">Email</label>
                        <input type="email"
                               id="register-email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="Email"
                               autocomplete="username"
                               spellcheck="false"
                               required
                               class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-3">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                        </svg>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="register-password" class="sr-only">Kata Sandi</label>
                            <input :type="showRegPassword ? 'text' : 'password'"
                                   id="register-password"
                                   name="password"
                                   placeholder="Kata Sandi"
                                   autocomplete="new-password"
                                   required
                                   minlength="8"
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <button type="button"
                                    @click="showRegPassword = !showRegPassword"
                                    :aria-label="showRegPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                    class="text-white/95 hover:text-white shrink-0 focus:outline-none cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3.75 3.75 0 11-5.303 5.303L4.5 16.5V19.5h3l1.5-1.5v-1.5h1.5l1.947-1.947a3.75 3.75 0 013.303-9.303z"/>
                                    <circle cx="15.5" cy="8.5" r="1" fill="currentColor"/>
                                </svg>
                            </button>
                        </div>

                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="register-password-confirmation" class="sr-only">Konfirmasi Sandi</label>
                            <input :type="showRegPasswordConfirm ? 'text' : 'password'"
                                   id="register-password-confirmation"
                                   name="password_confirmation"
                                   placeholder="Ulangi Sandi"
                                   autocomplete="new-password"
                                   required
                                   minlength="8"
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <button type="button"
                                    @click="showRegPasswordConfirm = !showRegPasswordConfirm"
                                    :aria-label="showRegPasswordConfirm ? 'Sembunyikan konfirmasi sandi' : 'Lihat konfirmasi sandi'"
                                    class="text-white/95 hover:text-white shrink-0 focus:outline-none cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 flex flex-col items-center gap-3">
                        <button type="submit"
                                class="w-56 py-3 rounded-full bg-[#101820] hover:bg-gofood-green-dark active:scale-[0.99] text-white font-extrabold text-xs tracking-[0.16em] uppercase shadow-[0_6px_16px_rgba(16,24,32,0.2)] transition cursor-pointer">
                            CREATE ACCOUNT
                        </button>
                        <a href="{{ route('login') }}"
                           @click="switchMode('login', $event)"
                           class="text-xs font-bold text-gofood-green hover:text-gofood-green-dark hover:underline underline-offset-2 transition">
                            Sudah punya akun? Masuk di sini
                        </a>
                        <a href="{{ route('partner.register', ['role' => 'courier']) }}"
                           @click="switchMode('register', $event, 'partner')"
                           class="text-xs font-bold text-gofood-green hover:text-gofood-green-dark hover:underline underline-offset-2 transition">
                            Daftar Kurir / Mitra
                        </a>
                    </div>
                </form>

                {{-- PARTNER REGISTER FORM (Mitra Kurir / Mitra Restoran) --}}
                <form x-show="registerType === 'partner'" x-cloak method="POST" action="{{ route('register.post') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="role" :value="role">

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gofood-muted text-center mb-2">Daftar Mitra Sebagai</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="role = 'courier'"
                                    :class="role === 'courier' ? 'bg-[#101820] text-white border-[#101820] shadow-xs' : 'bg-white text-gofood-ink border-[#E2E2E2] hover:border-gofood-green'"
                                    class="py-2 rounded-full border text-xs font-bold transition cursor-pointer">
                                Mitra Kurir
                            </button>
                            <button type="button" @click="role = 'merchant'"
                                    :class="role === 'merchant' ? 'bg-[#101820] text-white border-[#101820] shadow-xs' : 'bg-white text-gofood-ink border-[#E2E2E2] hover:border-gofood-green'"
                                    class="py-2 rounded-full border text-xs font-bold transition cursor-pointer">
                                Mitra Restoran
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="partner-register-name" class="sr-only">Nama Lengkap</label>
                            <input type="text"
                                   id="partner-register-name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   placeholder="Nama Lengkap"
                                   autocomplete="name"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <svg class="w-4 h-4 text-white shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 12a4.5 4.5 0 100-9 4.5 4.5 0 000 9zm0 2c-4.42 0-8 2.24-8 5v1.5a.5.5 0 00.5.5h15a.5.5 0 00.5-.5V19c0-2.76-3.58-5-8-5z"/>
                            </svg>
                        </div>

                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="partner-register-phone" class="sr-only">Nomor HP / WhatsApp</label>
                            <input type="tel"
                                   id="partner-register-phone"
                                   name="phone"
                                   value="{{ old('phone') }}"
                                   placeholder="No. HP (0812...)"
                                   autocomplete="tel"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102A1.125 1.125 0 005.872 2.25H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                            </svg>
                        </div>
                    </div>

                    <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-5">
                        <label for="partner-register-email" class="sr-only">Email</label>
                        <input type="email"
                               id="partner-register-email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="Email"
                               autocomplete="username"
                               spellcheck="false"
                               required
                               class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-3">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                        </svg>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="partner-register-password" class="sr-only">Kata Sandi</label>
                            <input :type="showRegPassword ? 'text' : 'password'"
                                   id="partner-register-password"
                                   name="password"
                                   placeholder="Kata Sandi"
                                   autocomplete="new-password"
                                   required
                                   minlength="8"
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <button type="button"
                                    @click="showRegPassword = !showRegPassword"
                                    :aria-label="showRegPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                    class="text-white/95 hover:text-white shrink-0 focus:outline-none cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3.75 3.75 0 11-5.303 5.303L4.5 16.5V19.5h3l1.5-1.5v-1.5h1.5l1.947-1.947a3.75 3.75 0 013.303-9.303z"/>
                                    <circle cx="15.5" cy="8.5" r="1" fill="currentColor"/>
                                </svg>
                            </button>
                        </div>

                        <div class="relative flex items-center h-11 rounded-full bg-gofood-green hover:bg-[#007B0C] focus-within:bg-gofood-green-dark focus-within:ring-4 focus-within:ring-gofood-green/20 shadow-sm transition px-4">
                            <label for="partner-register-password-confirmation" class="sr-only">Konfirmasi Sandi</label>
                            <input :type="showRegPasswordConfirm ? 'text' : 'password'"
                                   id="partner-register-password-confirmation"
                                   name="password_confirmation"
                                   placeholder="Ulangi Sandi"
                                   autocomplete="new-password"
                                   required
                                   minlength="8"
                                   class="w-full bg-transparent text-sm font-semibold text-white placeholder:text-white/85 focus:outline-none pr-2">
                            <button type="button"
                                    @click="showRegPasswordConfirm = !showRegPasswordConfirm"
                                    :aria-label="showRegPasswordConfirm ? 'Sembunyikan konfirmasi sandi' : 'Lihat konfirmasi sandi'"
                                    class="text-white/95 hover:text-white shrink-0 focus:outline-none cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div x-show="role === 'courier'"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-cloak
                         class="p-3.5 rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] space-y-2">
                        <label for="partner-register-vehicle-plate" class="block text-xs font-bold text-gofood-green-dark">Plat Kendaraan Kurir</label>
                        <input type="text"
                               id="partner-register-vehicle-plate"
                               name="vehicle_plate"
                               value="{{ old('vehicle_plate') }}"
                               placeholder="Contoh: BE 1234 AR"
                               class="w-full rounded-xl border border-[#B9E4C9] bg-white px-3.5 py-2 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                    </div>

                    <div x-show="role === 'merchant'"
                         x-transition:enter="transition ease-out duration-250"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-cloak
                         class="p-3.5 rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] space-y-2.5">
                        <p class="text-xs font-extrabold text-gofood-green-dark">Data Restoran</p>
                        <div>
                            <label for="partner-register-restaurant-name" class="block text-[11px] font-semibold text-gofood-ink mb-1">Nama Restoran</label>
                            <input type="text"
                                   id="partner-register-restaurant-name"
                                   name="restaurant_name"
                                   value="{{ old('restaurant_name') }}"
                                   :required="registerType === 'partner' && role === 'merchant'"
                                   placeholder="Nama Rumah Makan / Resto"
                                   class="w-full rounded-xl border border-[#B9E4C9] bg-white px-3.5 py-2 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label for="partner-register-restaurant-category" class="block text-[11px] font-semibold text-gofood-ink mb-1">Kategori Masakan</label>
                                <select id="partner-register-restaurant-category"
                                        name="restaurant_category"
                                        class="w-full rounded-xl border border-[#B9E4C9] bg-white px-3 py-2 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}" @selected(old('restaurant_category') === $cat)>{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="partner-register-restaurant-address" class="block text-[11px] font-semibold text-gofood-ink mb-1">Alamat Restoran</label>
                                <input type="text"
                                       id="partner-register-restaurant-address"
                                       name="restaurant_address"
                                       value="{{ old('restaurant_address') }}"
                                       :required="registerType === 'partner' && role === 'merchant'"
                                       placeholder="Jl. Ahmad Yani..."
                                       class="w-full rounded-xl border border-[#B9E4C9] bg-white px-3.5 py-2 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 flex flex-col items-center gap-3">
                        <button type="submit"
                                class="w-56 py-3 rounded-full bg-[#101820] hover:bg-gofood-green-dark active:scale-[0.99] text-white font-extrabold text-xs tracking-[0.16em] uppercase shadow-[0_6px_16px_rgba(16,24,32,0.2)] transition cursor-pointer">
                            CREATE ACCOUNT
                        </button>
                        <a href="{{ route('login') }}"
                           @click="switchMode('login', $event)"
                           class="text-xs font-bold text-gofood-green hover:text-gofood-green-dark hover:underline underline-offset-2 transition">
                            Sudah punya akun? Masuk di sini
                        </a>
                        <a href="{{ route('register') }}"
                           @click="switchMode('register', $event, 'customer')"
                           class="text-xs font-bold text-gofood-green hover:text-gofood-green-dark hover:underline underline-offset-2 transition">
                            Daftar Pelanggan
                        </a>
                    </div>
                </form>
            </div>
            </div>
        </div>

        <p class="pt-5 text-center text-[11px] font-medium text-gofood-muted">
            Syarat &amp; Ketentuan
        </p>
    </section>
</div>
