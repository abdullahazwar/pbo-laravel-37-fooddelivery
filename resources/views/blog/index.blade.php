@extends('layouts.app')

@section('title', 'Blog & Portal Mitra Kurir / Restoran — AntarRasa')

@section('customHeader')
<header class="sticky top-0 z-40 bg-[#101820] text-white border-b border-white/10 shadow-sm"
        x-data="{ mobileNavOpen: false }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-17 flex items-center justify-between gap-4">
        {{-- Left: AntarRasa Brand --}}
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 group">
            <img src="{{ asset('favicon.png') }}?v=2"
                 alt="AntarRasa"
                 class="w-9 h-9 rounded-full object-cover bg-white p-0.5 shrink-0 shadow-xs">
            <span class="font-extrabold text-xl tracking-tight text-white">antar<span class="text-[#FF6B1A]">rasa</span></span>
        </a>

        {{-- Desktop Gojek-Style Hover Navbar (No Masuk Button) --}}
        <nav aria-label="Navigasi Blog AntarRasa" class="hidden lg:flex items-center gap-1 text-[13px] font-bold">
            <a href="{{ route('home') }}"
               class="px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition">
                Beranda
            </a>

            {{-- Hover Dropdown: Gabung Mitra --}}
            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition cursor-pointer">
                    <span>Gabung Mitra</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="absolute left-0 top-full pt-2 w-60 z-50">
                    <div class="rounded-2xl bg-[#18222C] border border-white/10 shadow-2xl p-2 space-y-1">
                        <a href="#gabung-mitra"
                           @click="open = false; $dispatch('select-partner-role', 'courier')"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl hover:bg-white/10 transition group">
                            <span class="w-8 h-8 rounded-xl bg-gofood-green/20 text-[#86EFAC] flex items-center justify-center text-sm shrink-0">🛵</span>
                            <div>
                                <p class="text-xs font-extrabold text-white group-hover:text-[#86EFAC]">Mitra Kurir</p>
                                <p class="text-[11px] text-white/60">Daftar jadi pengantar</p>
                            </div>
                        </a>
                        <a href="#gabung-mitra"
                           @click="open = false; $dispatch('select-partner-role', 'merchant')"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl hover:bg-white/10 transition group">
                            <span class="w-8 h-8 rounded-xl bg-gofood-red/20 text-[#FCA5A5] flex items-center justify-center text-sm shrink-0">🏪</span>
                            <div>
                                <p class="text-xs font-extrabold text-white group-hover:text-[#FCA5A5]">Mitra Restoran</p>
                                <p class="text-[11px] text-white/60">Daftarkan usaha kuliner</p>
                            </div>
                        </a>
                        <a href="{{ route('register') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl hover:bg-white/10 transition">
                            <span class="w-8 h-8 rounded-xl bg-white/10 text-white flex items-center justify-center text-sm shrink-0">👤</span>
                            <div>
                                <p class="text-xs font-extrabold text-white">Pelanggan</p>
                                <p class="text-[11px] text-white/60">Buat akun pemesan</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <a href="#keunggulan"
               class="px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition">
                Keunggulan
            </a>

            <a href="#cara-pesan"
               class="px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition">
                Cara Pesan
            </a>

            {{-- Hover Dropdown: Perusahaan --}}
            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition cursor-pointer">
                    <span>Perusahaan</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="absolute left-0 top-full pt-2 w-52 z-50">
                    <div class="rounded-2xl bg-[#18222C] border border-white/10 shadow-2xl p-2 space-y-1 text-xs">
                        <a href="#keunggulan" @click="open = false" class="block px-3.5 py-2 rounded-xl text-white/85 hover:text-white hover:bg-white/10 font-bold transition">Tentang AntarRasa</a>
                        <a href="#artikel-blog" @click="open = false" class="block px-3.5 py-2 rounded-xl text-white/85 hover:text-white hover:bg-white/10 font-bold transition">Cerita &amp; Artikel</a>
                        <a href="#faq-mitra" @click="open = false" class="block px-3.5 py-2 rounded-xl text-white/85 hover:text-white hover:bg-white/10 font-bold transition">Pusat Bantuan</a>
                    </div>
                </div>
            </div>

            <a href="{{ route('home') }}#katalog-resto"
               class="px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition">
                Katalog
            </a>

            <a href="#artikel-blog"
               class="px-3.5 py-2 rounded-full text-white bg-white/10 hover:bg-gofood-green transition">
                Blog
            </a>

            <a href="#faq-mitra"
               class="px-3.5 py-2 rounded-full text-white/85 hover:text-white hover:bg-white/10 transition">
                Bantuan
            </a>

            {{-- Hover Dropdown: Locale / Lokasi (like EN v) --}}
            <div class="relative pl-1" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-white/20 text-white/90 hover:text-white hover:border-white/40 transition cursor-pointer">
                    <span>ID</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="absolute right-0 top-full pt-2 w-48 z-50">
                    <div class="rounded-2xl bg-[#18222C] border border-white/10 shadow-2xl p-2 space-y-1 text-xs">
                        <div class="px-3 py-2 rounded-xl bg-white/10 text-white font-extrabold flex items-center justify-between">
                            <span>Bahasa Indonesia</span>
                            <span class="text-[#86EFAC]">✓</span>
                        </div>
                        <button type="button"
                                @click="open = false; $dispatch('open-location-modal')"
                                class="w-full text-left px-3 py-2 rounded-xl text-white/80 hover:text-white hover:bg-white/10 font-bold transition cursor-pointer">
                            📍 Atur Lokasi Layanan
                        </button>
                    </div>
                </div>
            </div>
        </nav>

        {{-- Mobile Hamburger Toggle --}}
        <button type="button"
                @click="mobileNavOpen = !mobileNavOpen"
                aria-label="Menu Navigasi Blog"
                class="lg:hidden p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition cursor-pointer">
            <svg x-show="!mobileNavOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg x-show="mobileNavOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Mobile Dropdown Drawer --}}
    <div x-show="mobileNavOpen" x-cloak x-transition class="lg:hidden border-t border-white/10 bg-[#101820] px-4 py-4 space-y-2 text-sm font-bold">
        <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl text-white/85 hover:bg-white/10">Beranda</a>
        <a href="#gabung-mitra" @click="mobileNavOpen = false; $dispatch('select-partner-role', 'courier')" class="block px-3 py-2 rounded-xl text-[#86EFAC] hover:bg-white/10">Gabung Mitra Kurir</a>
        <a href="#gabung-mitra" @click="mobileNavOpen = false; $dispatch('select-partner-role', 'merchant')" class="block px-3 py-2 rounded-xl text-[#FCA5A5] hover:bg-white/10">Gabung Mitra Restoran</a>
        <a href="#keunggulan" @click="mobileNavOpen = false" class="block px-3 py-2 rounded-xl text-white/85 hover:bg-white/10">Keunggulan</a>
        <a href="#cara-pesan" @click="mobileNavOpen = false" class="block px-3 py-2 rounded-xl text-white/85 hover:bg-white/10">Cara Pesan</a>
        <a href="#artikel-blog" @click="mobileNavOpen = false" class="block px-3 py-2 rounded-xl text-white bg-white/10">Blog</a>
        <a href="#faq-mitra" @click="mobileNavOpen = false" class="block px-3 py-2 rounded-xl text-white/85 hover:bg-white/10">Bantuan</a>
    </div>
</header>
@endsection

@section('content')
<div @select-partner-role.window="selectPartnerRole($event.detail)"
     x-data="{
        activeStep: 1,
        partnerRole: @js($defaultPartnerRole),
        showPassword: false,
        showPasswordConfirm: false,
        activeArticle: null,
        openFaq: 1,
        articles: @js($articles),
        steps: [
            {
                num: 1,
                title: 'Tentukan Lokasi Pengantaran',
                desc: 'Aktifkan deteksi GPS otomatis atau geser pin di peta interaktif agar ongkir dan estimasi waktu tiba dihitung akurat.',
                tag: 'Akurat berbasis GPS',
                image: 'https://images.unsplash.com/photo-1524661135-423995f22d0b?auto=format&fit=crop&w=900&q=80'
            },
            {
                num: 2,
                title: 'Eksplor Kategori & Resto Favorit',
                desc: 'Pilih koleksi Terdekat, Terlaris, Ongkir Hemat, atau langsung telusuri kategori kuliner yang sesuai dengan mood-mu.',
                tag: 'Kurasi resto terverifikasi',
                image: 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=900&q=80'
            },
            {
                num: 3,
                title: 'Pilih Menu & Varian Selera',
                desc: 'Tambahkan menu favorit lengkap dengan pilihan level pedas atau topping tambahan langsung ke keranjang pesanan.',
                tag: 'Stok real-time dari resto',
                image: 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80'
            },
            {
                num: 4,
                title: 'Bayar Praktis & Aman',
                desc: 'Pasang voucher promo lalu selesaikan pembayaran lewat Saldo AntarPay, QRIS, Virtual Account, atau bayar di tempat (COD).',
                tag: 'Perlindungan Escrow otomatis',
                image: 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=900&q=80'
            },
            {
                num: 5,
                title: 'Kurir AntarRasa Segera Meluncur',
                desc: 'Duduk santai dan pantau pergerakan kurir secara real-time di peta serta kirim pesan langsung lewat fitur chat dalam aplikasi.',
                tag: 'Live tracking & in-app chat',
                image: 'https://images.unsplash.com/photo-1526367790999-0150786686a2?auto=format&fit=crop&w=900&q=80'
            }
        ],
        selectPartnerRole(role) {
            this.partnerRole = role;
            document.getElementById('form-pendaftaran-mitra')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        openArticle(id) {
            this.activeArticle = this.articles.find(a => a.id === id) || null;
        }
     }">

    {{-- 1. GoFood-Style Editorial Hero Section --}}
    <section class="relative bg-[#101820] text-white overflow-hidden">
        <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=1800&q=80"
             alt="Ekosistem Kuliner AntarRasa"
             class="absolute inset-0 w-full h-full object-cover opacity-35">
        <div class="absolute inset-0 bg-linear-to-r from-[#101820] via-[#101820]/85 to-[#101820]/50"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-24 w-96 h-96 rounded-full bg-gofood-green/20 blur-3xl"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-24 sm:pt-14 sm:pb-28">
            {{-- Breadcrumb Badge --}}
            <div class="mb-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-bold text-white/90">
                    <span class="w-2 h-2 rounded-full bg-gofood-red"></span>
                    <span>AntarRasa Blog &amp; Ekosistem Mitra</span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <h1 class="text-3xl sm:text-5xl lg:text-[52px] font-extrabold tracking-tight leading-[1.1]">
                        Solusi kuliner harian &amp; peluang tumbuh untuk
                        <span class="text-[#86EFAC]">Mitra Kurir</span> dan
                        <span class="text-[#FCA5A5]">Mitra Restoran</span>.
                    </h1>
                    <p class="text-sm sm:text-base text-white/80 max-w-2xl leading-relaxed font-medium">
                        Layaknya ekosistem pesan-antar modern, AntarRasa menghubungkan pelanggan lapar dengan ratusan menu pilihan lokal, dukungan pembayaran digital hingga COD, serta sistem pengantaran transparan bagi mitra.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="#gabung-mitra"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold text-sm shadow-lg transition">
                            <span>Daftar Kurir / Mitra Sekarang</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                        <a href="{{ route('home') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-extrabold text-sm transition">
                            <span>Jelajahi Katalog Resto</span>
                        </a>
                    </div>
                </div>

                {{-- Right Visual Highlight Card (GoFood App Preview Vibe) --}}
                <div class="lg:col-span-5 hidden lg:block">
                    <div class="relative rounded-3xl overflow-hidden border border-white/15 bg-white/5 backdrop-blur-xs p-5 shadow-2xl space-y-4">
                        <div class="relative aspect-16/10 rounded-2xl overflow-hidden">
                            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=900&q=80"
                                 alt="Suasana Mitra Kuliner AntarRasa"
                                 class="w-full h-full object-cover">
                            <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-gofood-red text-white text-[11px] font-extrabold shadow-sm">
                                Ongkir Hemat Mulai Rp4.000
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-white/10 border border-white/10 p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-[#86EFAC]">Mitra Kurir</p>
                                <p class="text-sm font-extrabold text-white mt-1">Jam Kerja Fleksibel</p>
                                <p class="text-[11px] text-white/70 mt-0.5">Terima order terdekat &amp; cairkan saldo kapan saja.</p>
                            </div>
                            <div class="rounded-2xl bg-white/10 border border-white/10 p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-[#FCA5A5]">Mitra Restoran</p>
                                <p class="text-sm font-extrabold text-white mt-1">Kelola Menu Mudah</p>
                                <p class="text-[11px] text-white/70 mt-0.5">Atur stok, varian, dan jam buka secara real-time.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. GoFood Signature Overlapping Stats Strip --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 relative z-20">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-3xl border border-[#EAEAEA] shadow-lg p-5 sm:p-6">
                <span class="w-10 h-10 rounded-2xl bg-red-50 text-gofood-red flex items-center justify-center text-lg font-extrabold">🍽️</span>
                <p class="mt-3 text-2xl sm:text-3xl font-extrabold text-gofood-ink">{{ $stats['restaurants'] }}+</p>
                <p class="text-xs sm:text-sm font-bold text-gofood-ink mt-0.5">Restoran Terverifikasi</p>
                <p class="text-[11px] text-gofood-muted mt-1">Mitra kuliner lokal siap melayani pesanan harian.</p>
            </div>
            <div class="bg-white rounded-3xl border border-[#EAEAEA] shadow-lg p-5 sm:p-6">
                <span class="w-10 h-10 rounded-2xl bg-[#E8F5E9] text-gofood-green flex items-center justify-center text-lg font-extrabold">🔥</span>
                <p class="mt-3 text-2xl sm:text-3xl font-extrabold text-gofood-ink">{{ $stats['menus'] }}+</p>
                <p class="text-xs sm:text-sm font-bold text-gofood-ink mt-0.5">Pilihan Menu Tersedia</p>
                <p class="text-[11px] text-gofood-muted mt-1">Tersebar di {{ $stats['categories'] }} kategori masakan favorit.</p>
            </div>
            <div class="bg-white rounded-3xl border border-[#EAEAEA] shadow-lg p-5 sm:p-6">
                <span class="w-10 h-10 rounded-2xl bg-[#E8F5E9] text-gofood-green flex items-center justify-center text-lg font-extrabold">🛵</span>
                <p class="mt-3 text-2xl sm:text-3xl font-extrabold text-gofood-ink">{{ $stats['couriers'] }}+</p>
                <p class="text-xs sm:text-sm font-bold text-gofood-ink mt-0.5">Mitra Kurir Aktif</p>
                <p class="text-[11px] text-gofood-muted mt-1">Dilengkapi pemetaan rute &amp; pelacakan GPS langsung.</p>
            </div>
            <div class="bg-white rounded-3xl border border-[#EAEAEA] shadow-lg p-5 sm:p-6">
                <span class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg font-extrabold">🛡️</span>
                <p class="mt-3 text-2xl sm:text-3xl font-extrabold text-gofood-ink">100%</p>
                <p class="text-xs sm:text-sm font-bold text-gofood-ink mt-0.5">Transaksi Terlindungi</p>
                <p class="text-[11px] text-gofood-muted mt-1">Mendukung AntarPay, QRIS, Virtual Account, &amp; COD.</p>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-20">

        {{-- 3. GoFood Value Proposition Section ("Kenapa AntarRasa?") --}}
        <section id="keunggulan" class="scroll-mt-24 space-y-8">
            <div class="max-w-2xl">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#E8F5E9] text-gofood-green-dark text-xs font-extrabold">
                    Kenapa AntarRasa?
                </span>
                <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold text-gofood-ink tracking-tight">
                    Dirancang untuk kenyamanan pelanggan sekaligus pertumbuhan mitra.
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="rounded-3xl bg-[#F7F7F7] border border-[#EAEAEA] p-6 sm:p-7 space-y-4 hover:shadow-md transition">
                    <div class="w-12 h-12 rounded-2xl bg-gofood-green text-white flex items-center justify-center text-xl shadow-xs">🏷️</div>
                    <h3 class="text-lg font-extrabold text-gofood-ink">Ongkir Hemat &amp; Transparan</h3>
                    <p class="text-sm text-gofood-muted leading-relaxed">
                        Tarif ongkir dihitung otomatis berdasarkan jarak peta aktual dari restoran ke lokasimu. Tambah voucher promo langsung di keranjang tanpa biaya tersembunyi.
                    </p>
                </div>

                <div class="rounded-3xl bg-[#F7F7F7] border border-[#EAEAEA] p-6 sm:p-7 space-y-4 hover:shadow-md transition">
                    <div class="w-12 h-12 rounded-2xl bg-gofood-red text-white flex items-center justify-center text-xl shadow-xs">🍜</div>
                    <h3 class="text-lg font-extrabold text-gofood-ink">Aneka Kuliner &amp; Stok Real-Time</h3>
                    <p class="text-sm text-gofood-muted leading-relaxed">
                        Mulai dari ayam geprek, mie bakso, kopi susu, hingga makanan sehat. Status buka-tutup resto dan stok menu diperbarui langsung oleh mitra.
                    </p>
                </div>

                <div class="rounded-3xl bg-[#F7F7F7] border border-[#EAEAEA] p-6 sm:p-7 space-y-4 hover:shadow-md transition">
                    <div class="w-12 h-12 rounded-2xl bg-[#101820] text-white flex items-center justify-center text-xl shadow-xs">📍</div>
                    <h3 class="text-lg font-extrabold text-gofood-ink">Pelacakan Kurir &amp; Chat Langsung</h3>
                    <p class="text-sm text-gofood-muted leading-relaxed">
                        Pantau setiap status pesanan dari dapur restoran hingga depan pintu, lengkap dengan peta posisi kurir dan obrolan dalam aplikasi.
                    </p>
                </div>
            </div>
        </section>

        {{-- 4. GoFood Signature Step-by-Step Guide ("Cara Pesan di AntarRasa") --}}
        <section id="cara-pesan" class="scroll-mt-24 rounded-4xl bg-[#F7F7F7] border border-[#EAEAEA] p-6 sm:p-10 lg:p-12">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white border border-[#E2E2E2] text-gofood-green-dark text-xs font-extrabold">
                        Panduan Singkat
                    </span>
                    <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold text-gofood-ink tracking-tight">
                        Cara pesan makanan di AntarRasa
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-gofood-muted max-w-md">
                    Klik setiap langkah di bawah untuk melihat alur pemesanan dari memilih restoran hingga makanan tiba di rumahmu.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                {{-- Left Interactive Stepper --}}
                <div class="lg:col-span-6 space-y-3">
                    <template x-for="step in steps" :key="step.num">
                        <button type="button"
                                @click="activeStep = step.num"
                                :class="activeStep === step.num
                                    ? 'bg-white border-gofood-green shadow-md ring-1 ring-gofood-green/30'
                                    : 'bg-white/60 border-[#E8E8E8] hover:bg-white'"
                                class="w-full text-left rounded-2xl border p-4 transition flex items-start gap-4 cursor-pointer">
                            <span :class="activeStep === step.num ? 'bg-gofood-green text-white' : 'bg-[#EAEAEA] text-gofood-ink'"
                                  class="w-9 h-9 rounded-full font-extrabold text-sm flex items-center justify-center shrink-0 transition"
                                  x-text="step.num"></span>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-extrabold text-sm sm:text-base text-gofood-ink" x-text="step.title"></h3>
                                <p x-show="activeStep === step.num"
                                   x-transition
                                   class="text-xs sm:text-sm text-gofood-muted mt-1 leading-relaxed"
                                   x-text="step.desc"></p>
                            </div>
                        </button>
                    </template>
                </div>

                {{-- Right Visual Showcase Card --}}
                <div class="lg:col-span-6">
                    <template x-for="step in steps" :key="`preview-${step.num}`">
                        <div x-show="activeStep === step.num"
                             x-transition:enter="transition ease-out duration-250"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="bg-white rounded-3xl border border-[#EAEAEA] shadow-xl overflow-hidden">
                            <div class="relative aspect-16/10 bg-[#101820] overflow-hidden">
                                <img :src="step.image" :alt="step.title" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-linear-to-t from-black/75 via-black/20 to-transparent"></div>
                                <span class="absolute top-4 left-4 px-3 py-1 rounded-full bg-gofood-green text-white text-xs font-extrabold shadow-sm"
                                      x-text="`Langkah ${step.num} dari 5`"></span>
                                <div class="absolute bottom-4 left-4 right-4 text-white">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-xs text-[11px] font-bold mb-1.5"
                                          x-text="step.tag"></span>
                                    <h4 class="text-lg sm:text-xl font-extrabold" x-text="step.title"></h4>
                                </div>
                            </div>
                            <div class="p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <p class="text-sm text-gofood-muted leading-relaxed" x-text="step.desc"></p>
                                <a href="{{ route('home') }}#katalog-resto"
                                   class="shrink-0 inline-flex items-center justify-center px-5 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold transition">
                                    Coba Pesan →
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- 5. DEDICATED PARTNER PORTAL: GABUNG MITRA KURIR & MITRA RESTORAN --}}
        <section id="gabung-mitra" class="scroll-mt-24 space-y-10">
            <div class="text-center max-w-3xl mx-auto space-y-3">
                <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-[#E8F5E9] text-gofood-green-dark text-xs font-extrabold">
                    Gabung Bersama Kami
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-gofood-ink tracking-tight">
                    Pendaftaran Mitra Kurir &amp; Mitra Restoran
                </h2>
                <p class="text-sm sm:text-base text-gofood-muted leading-relaxed">
                    Seluruh pendaftaran Mitra Kurir dan Mitra Restoran AntarRasa kini terpusat di halaman ini. Pilih peran kemitraan yang sesuai dengan tujuanmu dan mulai dalam hitungan menit.
                </p>
            </div>

            {{-- Gojek-Style Dual Partner Invitation Cards --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Card 1: Mitra Kurir --}}
                <div id="daftar-kurir"
                     :class="partnerRole === 'courier' ? 'ring-2 ring-gofood-green border-gofood-green' : 'border-[#EAEAEA]'"
                     class="rounded-3xl bg-white border shadow-sm hover:shadow-lg transition p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="w-13 h-13 rounded-2xl bg-[#E8F5E9] text-gofood-green text-2xl flex items-center justify-center">🛵</span>
                            <span class="px-3 py-1 rounded-full bg-[#E8F5E9] text-gofood-green-dark text-xs font-extrabold">Mitra Kurir</span>
                        </div>
                        <div>
                            <h3 class="text-2xl font-extrabold text-gofood-ink">Gabung jadi Mitra Kurir AntarRasa</h3>
                            <p class="text-sm text-gofood-muted mt-1.5 leading-relaxed">
                                Dapatkan penghasilan fleksibel dari setiap pengantaran pesanan kuliner dengan rute otomatis, pembagian ongkir transparan, dan 100% tip pelanggan langsung ke dompetmu.
                            </p>
                        </div>
                        <ul class="space-y-2 text-xs sm:text-sm text-gofood-ink font-medium">
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#E8F5E9] text-gofood-green flex items-center justify-center text-xs font-extrabold">✓</span>
                                <span>Bebas atur status Online / Offline kapan pun Anda siap.</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#E8F5E9] text-gofood-green flex items-center justify-center text-xs font-extrabold">✓</span>
                                <span>Penugasan otomatis order terdekat dengan peta navigasi.</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#E8F5E9] text-gofood-green flex items-center justify-center text-xs font-extrabold">✓</span>
                                <span>Tarik saldo penghasilan langsung ke rekening bank pilihan.</span>
                            </li>
                        </ul>
                    </div>
                    <button type="button"
                            @click="selectPartnerRole('courier')"
                            class="w-full py-3.5 px-6 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold text-sm shadow-xs transition cursor-pointer">
                        Daftar Sebagai Mitra Kurir
                    </button>
                </div>

                {{-- Card 2: Mitra Restoran --}}
                <div id="daftar-mitra"
                     :class="partnerRole === 'merchant' ? 'ring-2 ring-gofood-red border-gofood-red' : 'border-[#EAEAEA]'"
                     class="rounded-3xl bg-white border shadow-sm hover:shadow-lg transition p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="w-13 h-13 rounded-2xl bg-red-50 text-gofood-red text-2xl flex items-center justify-center">🏪</span>
                            <span class="px-3 py-1 rounded-full bg-red-50 text-gofood-red text-xs font-extrabold">Mitra Restoran</span>
                        </div>
                        <div>
                            <h3 class="text-2xl font-extrabold text-gofood-ink">Daftarkan Restoran Anda</h3>
                            <p class="text-sm text-gofood-muted mt-1.5 leading-relaxed">
                                Perluas jangkauan pelanggan kuliner di sekitarmu. Kelola katalog menu, varian harga, stok harian, dan pantau penjualan dari satu dasbor terpadu.
                            </p>
                        </div>
                        <ul class="space-y-2 text-xs sm:text-sm text-gofood-ink font-medium">
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-red-50 text-gofood-red flex items-center justify-center text-xs font-extrabold">✓</span>
                                <span>Kendali penuh status buka-tutup resto &amp; ketersediaan stok menu.</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-red-50 text-gofood-red flex items-center justify-center text-xs font-extrabold">✓</span>
                                <span>Notifikasi pesanan real-time dan kurir otomatis menjemput.</span>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-red-50 text-gofood-red flex items-center justify-center text-xs font-extrabold">✓</span>
                                <span>Settlement penjualan otomatis ke dompet mitra setelah pesanan selesai.</span>
                            </li>
                        </ul>
                    </div>
                    <button type="button"
                            @click="selectPartnerRole('merchant')"
                            class="w-full py-3.5 px-6 rounded-full bg-gofood-red hover:bg-[#D11D2C] text-white font-extrabold text-sm shadow-xs transition cursor-pointer">
                        Daftar Sebagai Mitra Restoran
                    </button>
                </div>
            </div>

            {{-- Embedded Partner Registration Form Box --}}
            <div id="form-pendaftaran-mitra" class="scroll-mt-24 rounded-4xl bg-[#101820] text-white p-6 sm:p-10 lg:p-12 shadow-2xl">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                    {{-- Left Info Column --}}
                    <div class="lg:col-span-5 space-y-5">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-bold text-[#86EFAC]">
                            <span>Formulir Resmi Kemitraan</span>
                        </span>
                        <h3 class="text-2xl sm:text-3xl font-extrabold leading-tight"
                            x-text="partnerRole === 'courier' ? 'Formulir Pendaftaran Mitra Kurir' : 'Formulir Pendaftaran Mitra Restoran'">
                        </h3>
                        <p class="text-sm text-white/75 leading-relaxed"
                           x-text="partnerRole === 'courier'
                                ? 'Lengkapi data diri dan plat kendaraan Anda. Setelah mendaftar, Anda langsung masuk ke Dasbor Kurir dan akun akan diverifikasi oleh Admin.'
                                : 'Lengkapi data pemilik serta profil restoran Anda. Setelah mendaftar, Anda langsung bisa menambahkan menu di Dasbor Mitra Restoran.'">
                        </p>

                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4 space-y-2.5 text-xs text-white/80">
                            <p class="font-extrabold text-white">Alur Aktivasi Mitra:</p>
                            <div class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-gofood-green text-white font-extrabold flex items-center justify-center text-[11px] shrink-0">1</span>
                                <span>Isi formulir pendaftaran di samping sesuai peran Anda.</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-gofood-green text-white font-extrabold flex items-center justify-center text-[11px] shrink-0">2</span>
                                <span>Akun &amp; dompet digital mitra dibuat otomatis secara instan.</span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-gofood-green text-white font-extrabold flex items-center justify-center text-[11px] shrink-0">3</span>
                                <span>Mulai atur profil/menu sambil menunggu verifikasi Admin.</span>
                            </div>
                        </div>

                        <p class="text-xs text-white/60">
                            Ingin mendaftar sebagai pelanggan biasa untuk memesan makanan?
                            <a href="{{ route('register') }}" class="text-[#86EFAC] font-bold hover:underline">Daftar Akun Pelanggan →</a>
                        </p>
                    </div>

                    {{-- Right Form Column --}}
                    <div class="lg:col-span-7 bg-white text-gofood-ink rounded-3xl p-6 sm:p-8 shadow-xl">
                        @auth
                            @php
                                $loggedUser = auth()->user();
                                $loggedRoleLabel = \App\Support\RoleMenu::roleLabel($loggedUser);
                                $loggedDashboard = \App\Support\RoleMenu::dashboardRouteName($loggedUser);
                            @endphp
                            <div class="text-center py-6 space-y-4">
                                <div class="w-14 h-14 rounded-full bg-[#E8F5E9] text-gofood-green mx-auto flex items-center justify-center text-2xl">
                                    ✓
                                </div>
                                <div class="space-y-1">
                                    <h4 class="text-lg font-extrabold text-gofood-ink">Anda sedang masuk sebagai {{ $loggedUser->name }}</h4>
                                    <p class="text-sm text-gofood-muted">
                                        Peran aktif Anda saat ini adalah <span class="font-bold text-gofood-green">{{ $loggedRoleLabel }}</span>. Untuk mendaftarkan akun Mitra Kurir atau Mitra Restoran baru, silakan keluar dari akun saat ini terlebih dahulu.
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                                    <a href="{{ route($loggedDashboard) }}"
                                       class="px-5 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold transition">
                                        Buka Dashboard Saya
                                    </a>
                                    <a href="{{ route('settings.edit') }}"
                                       class="px-5 py-2.5 rounded-full border border-[#DCDCDC] hover:border-gofood-ink text-gofood-ink text-xs font-extrabold transition">
                                        Pengaturan &amp; Keluar Akun
                                    </a>
                                </div>
                            </div>
                        @else
                            {{-- Role Switcher Tabs --}}
                            <div class="grid grid-cols-2 gap-2 p-1.5 rounded-2xl bg-[#F4F4F5] mb-6">
                                <button type="button"
                                        @click="partnerRole = 'courier'"
                                        :class="partnerRole === 'courier' ? 'bg-gofood-green text-white shadow-xs' : 'text-gofood-muted hover:text-gofood-ink'"
                                        class="py-2.5 px-4 rounded-xl text-xs sm:text-sm font-extrabold transition cursor-pointer">
                                    🛵 Mitra Kurir
                                </button>
                                <button type="button"
                                        @click="partnerRole = 'merchant'"
                                        :class="partnerRole === 'merchant' ? 'bg-gofood-red text-white shadow-xs' : 'text-gofood-muted hover:text-gofood-ink'"
                                        class="py-2.5 px-4 rounded-xl text-xs sm:text-sm font-extrabold transition cursor-pointer">
                                    🏪 Mitra Restoran
                                </button>
                            </div>

                            @if($errors->any())
                                <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs font-semibold text-gofood-red space-y-1">
                                    @foreach($errors->all() as $err)
                                        <p>• {{ $err }}</p>
                                    @endforeach
                                </div>
                            @endif

                            <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
                                @csrf
                                <input type="hidden" name="role" :value="partnerRole">

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="partner-name" class="block text-xs font-bold text-gofood-ink mb-1.5">Nama Lengkap</label>
                                        <input type="text"
                                               id="partner-name"
                                               name="name"
                                               value="{{ old('name') }}"
                                               required
                                               placeholder="Nama lengkap Anda"
                                               class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                    </div>
                                    <div>
                                        <label for="partner-phone" class="block text-xs font-bold text-gofood-ink mb-1.5">Nomor HP / WhatsApp</label>
                                        <input type="tel"
                                               id="partner-phone"
                                               name="phone"
                                               value="{{ old('phone') }}"
                                               required
                                               placeholder="0812xxxxxxxx"
                                               class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                    </div>
                                </div>

                                <div>
                                    <label for="partner-email" class="block text-xs font-bold text-gofood-ink mb-1.5">Email Aktif</label>
                                    <input type="email"
                                           id="partner-email"
                                           name="email"
                                           value="{{ old('email') }}"
                                           required
                                           placeholder="nama@email.com"
                                           class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] focus:bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="partner-password" class="block text-xs font-bold text-gofood-ink mb-1.5">Kata Sandi</label>
                                        <div class="relative">
                                            <input :type="showPassword ? 'text' : 'password'"
                                                   id="partner-password"
                                                   name="password"
                                                   required
                                                   minlength="8"
                                                   placeholder="Minimal 8 karakter"
                                                   class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] focus:bg-white pl-3.5 pr-10 py-2.5 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                            <button type="button"
                                                    @click="showPassword = !showPassword"
                                                    class="absolute inset-y-0 right-3 text-xs font-bold text-gofood-muted hover:text-gofood-ink cursor-pointer"
                                                    x-text="showPassword ? 'Tutup' : 'Lihat'"></button>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="partner-password-confirmation" class="block text-xs font-bold text-gofood-ink mb-1.5">Konfirmasi Sandi</label>
                                        <div class="relative">
                                            <input :type="showPasswordConfirm ? 'text' : 'password'"
                                                   id="partner-password-confirmation"
                                                   name="password_confirmation"
                                                   required
                                                   minlength="8"
                                                   placeholder="Ulangi kata sandi"
                                                   class="w-full rounded-xl border border-[#DCDCDC] bg-[#FAFAFA] focus:bg-white pl-3.5 pr-10 py-2.5 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                            <button type="button"
                                                    @click="showPasswordConfirm = !showPasswordConfirm"
                                                    class="absolute inset-y-0 right-3 text-xs font-bold text-gofood-muted hover:text-gofood-ink cursor-pointer"
                                                    x-text="showPasswordConfirm ? 'Tutup' : 'Lihat'"></button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Courier-Specific Fields --}}
                                <div x-show="partnerRole === 'courier'"
                                     x-transition
                                     class="p-4 rounded-2xl bg-[#E8F5E9] border border-[#B9E4C9] space-y-2">
                                    <label for="partner-vehicle-plate" class="block text-xs font-extrabold text-gofood-green-dark">Plat Nomor Kendaraan Kurir</label>
                                    <input type="text"
                                           id="partner-vehicle-plate"
                                           name="vehicle_plate"
                                           value="{{ old('vehicle_plate') }}"
                                           placeholder="Contoh: BE 1234 AR"
                                           class="w-full rounded-xl border border-[#B9E4C9] bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-green focus:outline-none">
                                    <p class="text-[11px] text-gofood-green-dark/80">Plat kendaraan ditampilkan kepada pelanggan saat kurir mengantar pesanan.</p>
                                </div>

                                {{-- Merchant-Specific Fields --}}
                                <div x-show="partnerRole === 'merchant'"
                                     x-cloak
                                     x-transition
                                     class="p-4 rounded-2xl bg-red-50 border border-red-200 space-y-3">
                                    <p class="text-xs font-extrabold text-gofood-red">Detail Profil Restoran</p>
                                    <div>
                                        <label for="partner-restaurant-name" class="block text-xs font-bold text-gofood-ink mb-1">Nama Restoran / Usaha Kuliner</label>
                                        <input type="text"
                                               id="partner-restaurant-name"
                                               name="restaurant_name"
                                               value="{{ old('restaurant_name') }}"
                                               :required="partnerRole === 'merchant'"
                                               placeholder="Contoh: Warung Sambal Nusantara"
                                               class="w-full rounded-xl border border-red-200 bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-red focus:outline-none">
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label for="partner-restaurant-category" class="block text-xs font-bold text-gofood-ink mb-1">Kategori Masakan</label>
                                            <select id="partner-restaurant-category"
                                                    name="restaurant_category"
                                                    class="w-full rounded-xl border border-red-200 bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-red focus:outline-none">
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat }}" @selected(old('restaurant_category') === $cat)>{{ $cat }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="partner-restaurant-address" class="block text-xs font-bold text-gofood-ink mb-1">Alamat Restoran</label>
                                            <input type="text"
                                                   id="partner-restaurant-address"
                                                   name="restaurant_address"
                                                   value="{{ old('restaurant_address') }}"
                                                   :required="partnerRole === 'merchant'"
                                                   placeholder="Jl. Ahmad Yani No. 12..."
                                                   class="w-full rounded-xl border border-red-200 bg-white px-3.5 py-2.5 text-sm text-gofood-ink focus:border-gofood-red focus:outline-none">
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <button type="submit"
                                            :class="partnerRole === 'courier' ? 'bg-gofood-green hover:bg-gofood-green-dark' : 'bg-gofood-red hover:bg-[#D11D2C]'"
                                            class="w-full sm:w-auto px-7 py-3.5 rounded-full text-white font-extrabold text-sm shadow-sm transition cursor-pointer"
                                            x-text="partnerRole === 'courier' ? 'Kirim Pendaftaran Mitra Kurir' : 'Kirim Pendaftaran Mitra Restoran'">
                                    </button>
                                    <a href="{{ route('login') }}" class="text-xs font-bold text-gofood-muted hover:text-gofood-green text-center">
                                        Sudah punya akun mitra? Masuk
                                    </a>
                                </div>
                            </form>
                        @endauth
                    </div>
                </div>
            </div>
        </section>

        {{-- 6. Editorial Blog & Stories Grid ("Cerita & Artikel Terbaru") --}}
        <section id="artikel-blog" class="scroll-mt-24 space-y-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#E8F5E9] text-gofood-green-dark text-xs font-extrabold">
                        Blog AntarRasa
                    </span>
                    <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold text-gofood-ink tracking-tight">
                        Cerita, tips kuliner, dan kabar mitra
                    </h2>
                </div>
                <p class="text-xs sm:text-sm text-gofood-muted max-w-md">
                    Inspirasi bagi pelaku usaha kuliner, panduan mitra kurir, hingga tips bertransaksi hemat di AntarRasa.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($articles as $article)
                    <article class="group bg-white rounded-3xl border border-[#EAEAEA] hover:border-[#D0D0D0] hover:shadow-lg transition overflow-hidden flex flex-col">
                        <div class="relative aspect-16/10 bg-[#F7F7F7] overflow-hidden">
                            <img src="{{ $article['image'] }}"
                                 alt="{{ $article['title'] }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-[11px] font-extrabold {{ $article['badge_class'] }} shadow-xs">
                                {{ $article['category'] }}
                            </span>
                        </div>
                        <div class="p-6 flex-1 flex flex-col">
                            <p class="text-[11px] font-bold text-gofood-muted">{{ $article['date'] }} • {{ $article['read_time'] }}</p>
                            <h3 class="mt-2 text-lg font-extrabold text-gofood-ink group-hover:text-gofood-green transition leading-snug">
                                {{ $article['title'] }}
                            </h3>
                            <p class="mt-2 text-sm text-gofood-muted leading-relaxed flex-1">
                                {{ $article['excerpt'] }}
                            </p>
                            <div class="mt-5 pt-4 border-t border-[#F2F2F2]">
                                <button type="button"
                                        @click="openArticle(@js($article['id']))"
                                        class="inline-flex items-center gap-1.5 text-sm font-extrabold text-gofood-green hover:text-gofood-green-dark transition cursor-pointer">
                                    <span>Baca selengkapnya</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- 7. GoFood-Style FAQ Accordion --}}
        <section id="faq-mitra" class="scroll-mt-24 rounded-4xl bg-[#F7F7F7] border border-[#EAEAEA] p-6 sm:p-10">
            <div class="max-w-3xl mx-auto space-y-6">
                <div class="text-center space-y-2">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gofood-ink">Pertanyaan yang sering diajukan</h2>
                    <p class="text-xs sm:text-sm text-gofood-muted">Informasi singkat seputar pendaftaran mitra, verifikasi, dan layanan AntarRasa.</p>
                </div>

                <div class="space-y-3">
                    <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
                        <button type="button" @click="openFaq = openFaq === 1 ? null : 1"
                                class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 font-extrabold text-sm sm:text-base text-gofood-ink cursor-pointer">
                            <span>Bagaimana cara mendaftar sebagai Mitra Restoran atau Mitra Kurir?</span>
                            <span class="text-gofood-green text-lg" x-text="openFaq === 1 ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === 1" x-cloak class="px-5 pb-4 text-sm text-gofood-muted leading-relaxed">
                            Cukup pilih tab <strong>Mitra Kurir</strong> atau <strong>Mitra Restoran</strong> pada bagian <em>Gabung Bersama Kami</em> di halaman ini, lengkapi data yang diminta, lalu klik kirim. Akun dan dompet mitra langsung aktif secara otomatis.
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
                        <button type="button" @click="openFaq = openFaq === 2 ? null : 2"
                                class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 font-extrabold text-sm sm:text-base text-gofood-ink cursor-pointer">
                            <span>Kapan restoran baru mulai tampil di katalog pelanggan?</span>
                            <span class="text-gofood-green text-lg" x-text="openFaq === 2 ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === 2" x-cloak class="px-5 pb-4 text-sm text-gofood-muted leading-relaxed">
                            Setelah mendaftar, Mitra Restoran dapat langsung menambahkan menu di Dasbor Mitra. Begitu Admin memverifikasi restoran, seluruh menu yang tersedia otomatis tampil di beranda dan rekomendasi pelanggan.
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
                        <button type="button" @click="openFaq = openFaq === 3 ? null : 3"
                                class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 font-extrabold text-sm sm:text-base text-gofood-ink cursor-pointer">
                            <span>Bagaimana mekanisme pencairan saldo bagi Mitra Kurir dan Restoran?</span>
                            <span class="text-gofood-green text-lg" x-text="openFaq === 3 ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === 3" x-cloak class="px-5 pb-4 text-sm text-gofood-muted leading-relaxed">
                            Setiap pesanan selesai otomatis membagi pendapatan bersih ke dompet Mitra Restoran dan Mitra Kurir. Anda dapat mengatur rekening bank default di menu Pengaturan lalu menarik saldo kapan saja dari Dasbor.
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- Article Reader Modal --}}
    <div x-show="activeArticle" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/55 backdrop-blur-xs" @click="activeArticle = null"></div>
        <div class="relative bg-white rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-[#EAEAEA]">
            <template x-if="activeArticle">
                <div>
                    <div class="relative aspect-16/9 bg-[#101820]">
                        <img :src="activeArticle.image" :alt="activeArticle.title" class="w-full h-full object-cover">
                        <button type="button"
                                @click="activeArticle = null"
                                aria-label="Tutup artikel"
                                class="absolute top-4 right-4 w-9 h-9 rounded-full bg-black/65 hover:bg-black text-white font-bold flex items-center justify-center cursor-pointer">
                            ✕
                        </button>
                    </div>
                    <div class="p-6 sm:p-8 space-y-4">
                        <div class="flex items-center gap-2 text-xs font-bold text-gofood-muted">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#E8F5E9] text-gofood-green-dark font-extrabold" x-text="activeArticle.category"></span>
                            <span x-text="`${activeArticle.date} • ${activeArticle.read_time}`"></span>
                        </div>
                        <h3 class="text-xl sm:text-2xl font-extrabold text-gofood-ink leading-snug" x-text="activeArticle.title"></h3>
                        <div class="space-y-3 text-sm text-[#4A4A4A] leading-relaxed">
                            <template x-for="(paragraph, idx) in activeArticle.body" :key="idx">
                                <p x-text="paragraph"></p>
                            </template>
                        </div>
                        <div class="pt-4 border-t border-[#F2F2F2] flex flex-wrap items-center justify-between gap-3">
                            <button type="button"
                                    @click="activeArticle = null; selectPartnerRole(activeArticle.category === 'Mitra Restoran' ? 'merchant' : 'courier')"
                                    class="px-5 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold transition cursor-pointer">
                                Gabung Bersama AntarRasa →
                            </button>
                            <button type="button" @click="activeArticle = null" class="px-4 py-2 rounded-full text-xs font-bold text-gofood-muted hover:bg-[#F7F7F7] cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Shared Gojek-Style Dark Footer --}}
    <x-site-footer />
</div>
@endsection
