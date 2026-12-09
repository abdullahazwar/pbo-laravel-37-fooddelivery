@extends('layouts.app')

@section('title', 'Antrean Pesanan Kurir')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="courierOrdersRealtime({
         streamUrl: @js(route('courier.stream')),
         gpsUrl: @js(route('courier.location')),
         csrf: @js(csrf_token()),
         initialOffersCount: {{ (int) $priorityOffers->count() }},
         lat: {{ (float) ($courier->latitude ?? -5.39714) }},
         lng: {{ (float) ($courier->longitude ?? 105.26679) }},
         isOnline: @js((bool) $courier->is_online)
     })"
     x-init="init()">

    <div x-show="dispatchAlert" x-cloak class="rounded-2xl bg-emerald-50 border-2 border-emerald-500 p-4 flex items-center justify-between gap-3">
        <p class="text-sm font-extrabold text-emerald-900">🔔 Tawaran order makanan</p>
        <button type="button" @click="window.location.reload()" class="px-4 py-1.5 rounded-full bg-emerald-600 text-white text-xs font-extrabold">
            Ambil Sekarang
        </button>
    </div>

    <div id="pesanan" class="scroll-mt-24 space-y-8">
        {{-- 1. Priority Dispatch Offers --}}
        @if($priorityOffers->isNotEmpty())
            <section class="space-y-3">
                <h2 class="text-lg font-extrabold text-emerald-800">⚡ Tawaran Dispatch Prioritas Untukmu ({{ $priorityOffers->count() }})</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($priorityOffers as $offerOrder)
                        @php
                            $offerRem = $offerOrder->offer_expires_at
                                ? max(0, (int) now()->diffInSeconds($offerOrder->offer_expires_at, false))
                                : 45;
                            $estNet = max(0, $offerOrder->delivery_fee + $offerOrder->tip_amount - $offerOrder->driver_commission);
                        @endphp
                        <div class="bg-emerald-50/70 rounded-2xl border-2 border-emerald-500 p-5 space-y-3"
                             x-data="{ sec: {{ $offerRem }} }"
                             x-init="setInterval(() => { if (sec > 0) { sec--; if (sec === 0) window.location.reload(); } }, 1000)">
                            <div class="flex items-center justify-between">
                                <span class="font-extrabold text-slate-900">#{{ $offerOrder->order_code }}</span>
                                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-extrabold"
                                      x-text="`⏱️ Timer Bid: ${sec} dtk`"></span>
                            </div>
                            <div class="text-xs space-y-1 text-slate-700">
                                <p><strong>🏪 Jemput:</strong> {{ $offerOrder->restaurant->name }} ({{ $offerOrder->restaurant->address }})</p>
                                <p><strong>📍 Antar:</strong> {{ $offerOrder->delivery_address }}</p>
                                <p><strong>💰 Pendapatan Bersih:</strong> <span class="text-emerald-700 font-extrabold">Rp {{ number_format($estNet, 0, ',', '.') }}</span>
                                    @if($offerOrder->tip_amount > 0)
                                        (termasuk Tip Rp {{ number_format($offerOrder->tip_amount, 0, ',', '.') }})
                                    @endif
                                </p>
                            </div>
                            <div class="grid grid-cols-2 gap-2 pt-2">
                                <form method="POST" action="{{ route('courier.orders.claim', $offerOrder) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold shadow">
                                        ✓ Terima Order
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('courier.orders.reject', $offerOrder) }}">
                                    @csrf
                                    <input type="hidden" name="reason" value="Kurir melewati tawaran">
                                    <button type="submit" class="w-full py-2.5 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-600 text-xs font-extrabold">
                                        ✕ Tolak / Lempar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. Active Deliveries --}}
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900">Pengantaran Aktif Saya ({{ $myActiveOrders->count() }})</h2>
            <div class="grid grid-cols-1 gap-5">
                @forelse($myActiveOrders as $order)
                    @php
                        $netIncome = max(0, $order->delivery_fee + $order->tip_amount - $order->driver_commission);
                    @endphp
                    <div class="bg-white rounded-2xl border-2 border-orange-300 p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('orders.show', $order) }}" class="text-lg font-extrabold text-slate-900 hover:underline">#{{ $order->order_code }}</a>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-700 bg-slate-50 p-4 rounded-xl border border-slate-200">
                            <div class="space-y-1">
                                <p class="font-extrabold text-slate-900">🏪 Titik Resto</p>
                                <p>{{ $order->restaurant->name }} — {{ $order->restaurant->address }}</p>
                                <p class="text-slate-500">{{ $order->items->map(fn ($i) => "{$i->quantity}x {$i->menu_name}")->implode(', ') }}</p>
                            </div>
                            <div class="space-y-1">
                                <p class="font-extrabold text-slate-900">📍 Titik Antar</p>
                                <p>{{ $order->customer->name }} ({{ $order->recipient_phone }})</p>
                                <p>{{ $order->delivery_address }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a target="_blank"
                               href="https://www.google.com/maps/dir/?api=1&origin={{ $order->restaurant->latitude }},{{ $order->restaurant->longitude }}&destination={{ $order->delivery_lat }},{{ $order->delivery_lng }}"
                               class="px-3.5 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                                🗺️ Rute Google Maps
                            </a>
                            <a href="{{ route('orders.show', $order) }}"
                               class="px-3.5 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                                💬 Buka Peta & Chat Pelanggan ({{ $order->messages->count() }})
                            </a>
                        </div>

                        @if($order->status === 'DRIVER_ASSIGNED')
                            <form method="POST" action="{{ route('courier.orders.advance', $order) }}">
                                @csrf
                                <button type="submit" class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-extrabold shadow">
                                    Konfirmasi Tiba
                                </button>
                            </form>
                        @elseif($order->status === 'ARRIVED_AT_MERCHANT')
                            @if($order->food_ready_at)
                                <form method="POST" action="{{ route('courier.orders.advance', $order) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow">
                                        ✓ Makanan Sudah Siap
                                    </button>
                                </form>
                            @else
                                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-900 text-center">
                                    ⏳ Anda sudah tiba di restoran
                                </div>
                            @endif
                        @elseif($order->status === 'READY_FOR_PICKUP')
                            <form method="POST" action="{{ route('courier.orders.advance', $order) }}" enctype="multipart/form-data" class="space-y-2.5 p-4 rounded-xl bg-orange-50 border border-orange-200">
                                @csrf
                                <label class="block text-xs font-extrabold text-slate-800">Foto Pengambilan Pesanan</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="url" name="pickup_proof_photo"
                                           value="https://images.unsplash.com/photo-1526367790999-0150786686a2?auto=format&fit=crop&w=600&q=80"
                                           placeholder="URL Foto Bukti Ambil"
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                    <input type="file" name="pickup_proof_file" accept="image/*"
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                </div>
                                <button type="submit" class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-extrabold shadow">
                                    Ambil Pesanan
                                </button>
                            </form>
                        @elseif($order->status === 'ON_DELIVERY')
                            <form method="POST" action="{{ route('courier.orders.advance', $order) }}">
                                @csrf
                                <button type="submit" class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-extrabold shadow">
                                    Konfirmasi Tiba
                                </button>
                            </form>
                        @elseif($order->status === 'ARRIVED_AT_CUSTOMER')
                            <form method="POST" action="{{ route('courier.orders.advance', $order) }}" enctype="multipart/form-data" class="space-y-2.5 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                                @csrf
                                <label class="block text-xs font-extrabold text-emerald-900">Foto Serah Pesanan Sampai</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="url" name="delivery_proof_photo"
                                           value="https://images.unsplash.com/photo-1580674285054-bed31e145f59?auto=format&fit=crop&w=600&q=80"
                                           placeholder="URL Foto Bukti Serah Terima"
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                    <input type="file" name="delivery_proof_file" accept="image/*"
                                           class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                </div>
                                <button type="submit" class="w-full py-3 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-sm font-extrabold shadow">
                                    Selesaikan Pengantaran
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center">
                        Belum ada tugas pengantaran aktif. Pastikan status Anda ONLINE untuk menerima orderan otomatis.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- 3. Open Pool Orders --}}
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900">Antrean Terbuka Siap Diambil ({{ $availableOrders->count() }})</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($availableOrders as $order)
                    @php
                        $poolNet = max(0, $order->delivery_fee + $order->tip_amount - $order->driver_commission);
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="font-extrabold text-slate-900">#{{ $order->order_code }}</p>
                            <span class="text-sm font-extrabold text-emerald-600">+Rp {{ number_format($poolNet, 0, ',', '.') }}</span>
                        </div>
                        <div class="text-xs space-y-1 text-slate-600">
                            <p><strong>Restoran:</strong> {{ $order->restaurant->name }} ({{ $order->restaurant->address }})</p>
                            <p><strong>Tujuan:</strong> {{ $order->delivery_address }}</p>
                        </div>
                        <form method="POST" action="{{ route('courier.orders.claim', $order) }}">
                            @csrf
                            <button type="submit"
                                    class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                                Ambil Tugas Pengantaran
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center">
                        Saat ini belum ada pesanan baru di pool terbuka.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function courierOrdersRealtime(config) {
        return {
            offersCount: config.initialOffersCount,
            dispatchAlert: false,
            lat: config.lat,
            lng: config.lng,
            gpsStatus: '',
            init() {
                if (typeof EventSource !== 'undefined') {
                    const es = new EventSource(config.streamUrl);
                    es.addEventListener('courier_update', (e) => {
                        try {
                            const data = JSON.parse(e.data);
                            if ((data.offers || []).length !== this.offersCount) {
                                this.dispatchAlert = true;
                                this.offersCount = (data.offers || []).length;
                            }
                        } catch {}
                    });
                }
            },
            async transmitCoordinates(lat, lng) {
                this.lat = Number(Number(lat).toFixed(6));
                this.lng = Number(Number(lng).toFixed(6));
                try {
                    const res = await fetch(config.gpsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrf,
                        },
                        body: JSON.stringify({ lat: this.lat, lng: this.lng }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.gpsStatus = `Terkirim ${data.recorded_at}`;
                    }
                } catch {}
            }
        };
    }
</script>
@endpush
