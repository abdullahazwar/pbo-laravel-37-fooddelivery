{{-- Gojek-Style Dark Footer with Blog & Partner Portal Links --}}
<footer class="bg-[#101820] text-white mt-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
        {{-- Brand Row --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 w-fit">
                <img src="{{ asset('favicon.png') }}?v=2"
                     alt="AntarRasa"
                     class="w-10 h-10 rounded-full object-cover bg-white p-0.5 shrink-0 shadow-xs">
                <span class="font-extrabold text-2xl tracking-tight">antar<span class="text-[#FF6B1A]">rasa</span></span>
            </a>

            <a href="{{ route('blog.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-gofood-green text-xs font-extrabold text-white transition w-fit">
                <span>Kunjungi Blog &amp; Portal Mitra</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </div>

        {{-- Gojek-Style Multi-Column Navigation & Partner Invitations --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-8 text-sm">
            <div class="space-y-3">
                <h3 class="font-extrabold text-white">Perusahaan</h3>
                <ul class="space-y-2.5 text-xs sm:text-sm text-white/75">
                    <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">Tentang &amp; Blog AntarRasa</a></li>
                    <li><a href="{{ route('home') }}#katalog-resto" class="hover:text-white transition">Katalog Restoran</a></li>
                    <li><a href="{{ route('blog.index') }}#cara-pesan" class="hover:text-white transition">Cara Pesan</a></li>
                </ul>
            </div>

            <div class="space-y-3">
                <h3 class="font-extrabold text-white">Gabung Bersama Kami</h3>
                <ul class="space-y-2.5 text-xs sm:text-sm text-white/75">
                    <li>
                        <a href="{{ route('blog.index', ['daftar' => 'kurir']) }}#gabung-mitra"
                           class="hover:text-[#4ADE80] transition inline-flex items-center gap-1.5">
                            <span>Mitra Kurir</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-gofood-green/25 text-[#86EFAC] font-bold">Gabung</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('blog.index', ['daftar' => 'mitra']) }}#gabung-mitra"
                           class="hover:text-[#FCA5A5] transition inline-flex items-center gap-1.5">
                            <span>Mitra Restoran</span>
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-gofood-red/25 text-[#FCA5A5] font-bold">Daftar</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('register') }}" class="hover:text-white transition">
                            Daftar Pelanggan
                        </a>
                    </li>
                </ul>
            </div>

            <div class="space-y-3">
                <h3 class="font-extrabold text-white">Layanan</h3>
                <ul class="space-y-2.5 text-xs sm:text-sm text-white/75">
                    <li><a href="{{ route('home') }}#katalog-resto" class="hover:text-white transition">Pesan Antar Makanan</a></li>
                    <li><a href="{{ route('blog.index') }}#artikel-blog" class="hover:text-white transition">Cerita &amp; Artikel Kuliner</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white transition">Masuk Akun</a></li>
                </ul>
            </div>

            <div class="space-y-3">
                <h3 class="font-extrabold text-white">Hubungi Kami</h3>
                <ul class="space-y-2.5 text-xs sm:text-sm text-white/75">
                    <li>
                        <button type="button" @click="$dispatch('open-location-modal')" class="hover:text-white transition cursor-pointer">
                            Lokasi Layanan
                        </button>
                    </li>
                    <li><a href="{{ route('blog.index') }}#faq-mitra" class="hover:text-white transition">Pusat Bantuan &amp; FAQ</a></li>
                </ul>
            </div>

            <div class="col-span-2 sm:col-span-1 space-y-5">
                <div class="space-y-3">
                    <h3 class="font-extrabold text-white">Terhubung dengan Kami</h3>
                    <div class="flex items-center gap-3 text-white/80">
                        <a href="{{ route('blog.index') }}" aria-label="Facebook" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M13.5 9H16V6h-2.5C11.57 6 10 7.57 10 9.5V11H8v3h2v7h3v-7h2.5l.5-3H13v-1.5c0-.28.22-.5.5-.5z"/></svg>
                        </a>
                        <a href="{{ route('blog.index') }}" aria-label="Instagram" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>
                        </a>
                        <a href="{{ route('blog.index') }}" aria-label="YouTube" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M21.58 7.19a2.75 2.75 0 00-1.94-1.95C17.93 4.75 12 4.75 12 4.75s-5.93 0-7.64.49a2.75 2.75 0 00-1.94 1.95A28.7 28.7 0 002 12a28.7 28.7 0 00.42 4.81 2.75 2.75 0 001.94 1.95c1.71.49 7.64.49 7.64.49s5.93 0 7.64-.49a2.75 2.75 0 001.94-1.95A28.7 28.7 0 0022 12a28.7 28.7 0 00-.42-4.81zM10 15.25v-6.5L15.5 12 10 15.25z"/></svg>
                        </a>
                    </div>
                </div>

                <div class="space-y-2">
                    <h3 class="font-extrabold text-white">Pembayaran Didukung</h3>
                    <p class="text-xs text-white/65 leading-relaxed">QRIS • Virtual Account • AntarPay • COD</p>
                </div>
            </div>
        </div>

        {{-- Bottom Legal & Locale Row --}}
        <div class="pt-8 border-t border-white/15 space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="grid grid-cols-2 gap-x-10 gap-y-2 text-xs text-white/75 underline underline-offset-4">
                    <a href="{{ route('blog.index') }}#faq-mitra" class="hover:text-white transition">Pemberitahuan Privasi</a>
                    <a href="{{ route('blog.index') }}#faq-mitra" class="hover:text-white transition">Syarat &amp; Ketentuan</a>
                    <a href="{{ route('blog.index') }}#keunggulan" class="hover:text-white transition">Atribusi Data</a>
                    <button type="button" @click="$dispatch('open-location-modal')" class="text-left hover:text-white transition underline underline-offset-4 cursor-pointer">
                        Pengaturan Lokasi
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button"
                            @click="$dispatch('open-location-modal')"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-white/25 bg-white/5 hover:bg-white/10 text-xs font-semibold text-white transition cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-white/80" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/></svg>
                        <span>Indonesia</span>
                        <svg class="w-3.5 h-3.5 text-white/70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-white/25 bg-white/5 text-xs font-semibold text-white">
                        <span>Bahasa Indonesia</span>
                    </div>
                </div>
            </div>

            <p class="text-xs text-white/55">
                © {{ date('Y') }} AntarRasa | Layanan Pesan-Antar Makanan untuk Pelanggan, Mitra Restoran, dan Kurir.
            </p>
        </div>
    </div>
</footer>
