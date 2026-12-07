@extends('layouts.app')

@section('title', 'Checkout — AntarRasa')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8"
     x-data="{
         subtotal: {{ (int) $subtotal }},
         deliveryFee: {{ (int) $deliveryFee }},
         serviceFee: {{ (int) $serviceFee }},
         discount: {{ (int) ($discountAmount ?? 0) }},
         tip: {{ (int) old('tip_amount', 0) }},
         voucherCode: @js(old('voucher_code', $appliedVoucherCode ?? '')),
         voucherMsg: '',
         paymentMethod: @js(old('payment_method', $defaultPaymentMethod ?? ($wallet->balance >= $total ? 'antarpay' : 'qris'))),
         get grandTotal() {
             return Math.max(0, this.subtotal + this.deliveryFee + this.serviceFee + Number(this.tip || 0) - this.discount);
         },
         formatRp(v) {
             return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
         },
         async applyPromo(codeOverride = null) {
             if (codeOverride !== null) this.voucherCode = codeOverride;
             const res = await fetch(@js(route('api.cart.voucher')), {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/json',
                     'Accept': 'application/json',
                     'X-CSRF-TOKEN': @js(csrf_token())
                 },
                 body: JSON.stringify({ voucher_code: this.voucherCode })
             });
             const data = await res.json();
             if (!res.ok) {
                 this.voucherMsg = data.message || 'Voucher tidak valid';
                 this.discount = 0;
                 return;
             }
             this.discount = Number(data.discount_amount || 0);
             this.voucherMsg = this.discount > 0 ? `✓ Hemat ${this.formatRp(this.discount)} diterapkan!` : 'Voucher dihapus.';
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-extrabold text-slate-900">Checkout Pesanan</h1>
        <x-back-button :href="route('restaurants.show', $restaurant->slug)" label="Kembali ke Menu Restoran" />
    </div>

    <form method="POST" action="{{ route('orders.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf

        <div class="lg:col-span-2 space-y-5">
            {{-- 1. Delivery Address --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4"
                 x-data="checkoutLocation({
                     address: @js(old('delivery_address', $location['address'])),
                     lat: @js((float) old('delivery_lat', $location['lat'])),
                     lng: @js((float) old('delivery_lng', $location['lng'])),
                     locationUrl: @js(route('api.location')),
                     csrf: @js(csrf_token())
                 })"
                 x-init="init()"
                 @location-updated.window="onModalLocationUpdated($event.detail)">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold text-slate-900">1. Alamat & Penerima</h2>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="useCurrentGps()"
                                class="px-3.5 py-1.5 rounded-full border border-gofood-green bg-[#E8F5E9] hover:bg-[#D7F0DA] text-gofood-green text-xs font-bold transition">
                            <span x-text="gpsLoading ? 'Mendeteksi GPS...' : '📍 Lokasi Saat Ini'"></span>
                        </button>
                        <button type="button" @click="$dispatch('open-location-modal')"
                                class="px-3.5 py-1.5 rounded-full border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-800 text-xs font-bold transition">
                            🗺️ Pilih Manual di Peta
                        </button>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-semibold text-slate-700">Alamat Pengiriman Lengkap</label>
                        <span x-show="detecting" x-cloak class="text-[11px] font-bold text-gofood-green">Mendeteksi titik peta...</span>
                    </div>
                    <textarea name="delivery_address" rows="2" required
                              x-model="address"
                              @input.debounce.700ms="autoDetectFromAddress()"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none"></textarea>
                    <input type="hidden" name="delivery_lat" :value="lat">
                    <input type="hidden" name="delivery_lng" :value="lng">
                    <p class="text-[11px] text-slate-500 mt-1">
                        Titik koordinat peta: <span class="font-mono font-semibold text-slate-700" x-text="`${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`"></span>
                    </p>
                </div>
                <div id="checkout-preview-map" class="w-full h-44 rounded-xl border border-slate-200 bg-slate-50 z-0"></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP Penerima</label>
                        <input type="text" name="recipient_phone" required value="{{ old('recipient_phone', auth()->user()->phone) }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Restoran / Kurir (Opsional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Sambal dipisah, pagar hitam"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                    </div>
                </div>
            </div>

            {{-- 2. Promo Voucher & Driver Tip --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <h2 class="font-bold text-slate-900">2. Promo Voucher & Tip Kurir</h2>

                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Kode Promo / Voucher</label>
                    <div class="flex gap-2">
                        <input type="text" name="voucher_code" x-model="voucherCode" placeholder="Masukkan kode promo (misal: HEMAT10)"
                               class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm uppercase font-semibold">
                        <button type="button" @click="applyPromo()"
                                class="px-4 py-2 rounded-xl bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold transition">
                            Pakai
                        </button>
                    </div>
                    <p x-show="voucherMsg" x-text="voucherMsg" class="text-xs font-bold text-gofood-green"></p>

                    @if(isset($activeVouchers) && $activeVouchers->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @foreach($activeVouchers as $v)
                                <button type="button" @click="applyPromo(@js($v->code))"
                                        class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold hover:bg-emerald-100">
                                    🎟️ {{ $v->code }} ({{ $v->title }})
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <label class="block text-xs font-semibold text-slate-700">Tip untuk Kurir (100% diterima kurir tanpa potongan komisi)</label>
                    <input type="hidden" name="tip_amount" :value="tip">
                    <div class="flex flex-wrap gap-2">
                        @foreach([0, 2000, 5000, 10000, 15000] as $presetTip)
                            <button type="button" @click="tip = {{ $presetTip }}"
                                    :class="Number(tip) === {{ $presetTip }} ? 'bg-gofood-green text-white border-gofood-green' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                    class="px-3.5 py-1.5 rounded-full border text-xs font-bold transition">
                                {{ $presetTip === 0 ? 'Tanpa Tip' : '+Rp ' . number_format($presetTip, 0, ',', '.') }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 3. Payment Method (Escrow Wallet, Gateway, COD) --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900">3. Metode Pembayaran (Escrow Proteksi)</h2>
                    <span class="text-xs font-extrabold text-gofood-green">Saldo AntarPay: Rp {{ number_format($wallet->balance, 0, ',', '.') }}</span>
                </div>
                <div class="space-y-2">
                    @foreach($paymentMethods as $code => $label)
                        @php $codDisabled = $code === 'cod' && $total > $codMaxAmount; @endphp
                        <label class="flex items-center justify-between p-3.5 rounded-xl border {{ $codDisabled ? 'bg-slate-50 border-slate-200 opacity-50 cursor-not-allowed' : 'border-slate-200 hover:border-[#F97316] cursor-pointer' }}">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="{{ $code }}"
                                       x-model="paymentMethod"
                                       {{ $codDisabled ? 'disabled' : '' }}
                                       class="accent-[#F97316] w-4 h-4">
                                <div>
                                    <span class="text-sm font-bold text-slate-800">{{ $label }}</span>
                                    @if($code === 'antarpay')
                                        <span class="block text-xs text-emerald-700 font-semibold">
                                            Saldo tersedia: Rp {{ number_format($wallet->balance, 0, ',', '.') }} — Dana ditahan otomatis di Escrow hingga pesanan selesai
                                        </span>
                                    @elseif($code === 'cod')
                                        <span class="block text-xs text-slate-500">Maksimal transaksi Rp {{ number_format($codMaxAmount, 0, ',', '.') }}</span>
                                    @else
                                        <span class="block text-xs text-slate-500">Verifikasi via Payment Gateway (dana masuk ke rekening Escrow Platform)</span>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Order Summary --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit space-y-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Ringkasan Pesanan (1 Resto/Checkout)</p>
                <h2 class="font-extrabold text-slate-900 text-lg">{{ $restaurant->name }}</h2>
                <p class="text-xs text-slate-500">Jarak {{ $distanceKm }} km</p>
            </div>

            <div class="divide-y divide-slate-100 text-sm">
                @foreach($items as $item)
                    <div class="py-2.5">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-700">{{ $item['quantity'] }}x {{ $item['name'] }}</span>
                            <span class="font-semibold text-slate-900 shrink-0">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</span>
                        </div>
                        @if(!empty($item['selected_options']) && is_array($item['selected_options']))
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                @foreach($item['selected_options'] as $k => $v)
                                    {{ $k }}: {{ $v }}{{ !$loop->last ? ' • ' : '' }}
                                @endforeach
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-slate-200 space-y-2 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ongkos Kirim</span>
                    <span>Rp {{ number_format($deliveryFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Biaya Layanan</span>
                    <span>Rp {{ number_format($serviceFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600" x-show="tip > 0">
                    <span>Tip Kurir</span>
                    <span x-text="formatRp(tip)"></span>
                </div>
                <div class="flex justify-between text-emerald-700 font-semibold" x-show="discount > 0">
                    <span>Diskon Promo</span>
                    <span x-text="'- ' + formatRp(discount)"></span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Total Bayar</span>
                    <span class="text-[#F97316]" x-text="formatRp(grandTotal)"></span>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white font-bold text-sm shadow transition">
                Buat Pesanan Sekarang
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function checkoutLocation(config) {
        return {
            address: config.address,
            lat: config.lat,
            lng: config.lng,
            gpsLoading: false,
            detecting: false,
            map: null,
            marker: null,
            init() {
                this.$nextTick(() => this.initMap());
            },
            initMap() {
                if (typeof L === 'undefined') return;
                const el = document.getElementById('checkout-preview-map');
                if (!el) return;

                this.map = L.map(el).setView([this.lat, this.lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19,
                }).addTo(this.map);

                this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);

                this.marker.on('dragend', async () => {
                    const pos = this.marker.getLatLng();
                    await this.updatePoint(pos.lat, pos.lng, true);
                });

                this.map.on('click', async (e) => {
                    await this.updatePoint(e.latlng.lat, e.latlng.lng, true);
                });
            },
            syncMap() {
                if (this.map && this.marker) {
                    this.marker.setLatLng([this.lat, this.lng]);
                    this.map.setView([this.lat, this.lng], Math.max(this.map.getZoom(), 15), { animate: true });
                }
            },
            async updatePoint(lat, lng, resolveAddress = false) {
                this.lat = Number(lat.toFixed(6));
                this.lng = Number(lng.toFixed(6));
                this.syncMap();
                if (resolveAddress && window.AntarRasaGeo) {
                    const resolved = await window.AntarRasaGeo.reverseGeocode(this.lat, this.lng);
                    if (resolved) this.address = resolved;
                }
                await this.persistSessionLocation();
            },
            async autoDetectFromAddress() {
                const q = String(this.address || '').trim();
                if (q.length < 4 || !window.AntarRasaGeo) return;
                this.detecting = true;
                const results = await window.AntarRasaGeo.searchAddress(q);
                this.detecting = false;
                if (results.length > 0) {
                    this.lat = Number(parseFloat(results[0].lat).toFixed(6));
                    this.lng = Number(parseFloat(results[0].lon).toFixed(6));
                    this.syncMap();
                    await this.persistSessionLocation();
                }
            },
            useCurrentGps() {
                if (!navigator.geolocation) {
                    alert('Browser tidak mendukung GPS.');
                    return;
                }
                this.gpsLoading = true;
                navigator.geolocation.getCurrentPosition(
                    async (pos) => {
                        await this.updatePoint(pos.coords.latitude, pos.coords.longitude, true);
                        this.gpsLoading = false;
                        window.location.reload();
                    },
                    () => {
                        this.gpsLoading = false;
                        alert('Izin lokasi ditolak. Silakan ketik alamat atau geser pin di peta.');
                    }
                );
            },
            async persistSessionLocation() {
                await fetch(config.locationUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrf,
                    },
                    body: JSON.stringify({
                        address: this.address,
                        lat: this.lat,
                        lng: this.lng,
                    }),
                });
            },
            onModalLocationUpdated(loc) {
                this.address = loc.address;
                this.lat = Number(loc.lat);
                this.lng = Number(loc.lng);
                this.syncMap();
                window.location.reload();
            }
        };
    }
</script>
@endpush
