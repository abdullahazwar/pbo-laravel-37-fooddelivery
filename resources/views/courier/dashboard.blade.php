@extends('layouts.app')

@section('title', 'Dasbor Kurir — AntarRasa')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="courierRealtime({
         streamUrl: @js(route('courier.stream')),
         gpsUrl: @js(route('courier.location')),
         csrf: @js(csrf_token()),
         initialBalance: {{ (int) $wallet->balance }},
         initialOffersCount: {{ (int) $priorityOffers->count() }},
         lat: {{ (float) ($courier->latitude ?? -5.39714) }},
         lng: {{ (float) ($courier->longitude ?? 105.26679) }},
         isOnline: @js((bool) $courier->is_online)
     })"
     x-init="init()">

    {{-- Header, Online Toggle & Periodic GPS Transmitter --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Dasbor Mitra Kurir</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                      :class="sseConnected ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                      x-text="sseConnected ? '● SSE Dispatch Live' : '● Sinkronisasi...'"></span>
                @if(!$courier->is_verified)
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Menunggu Verifikasi Admin</span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $courier->name }}</h1>
            <p class="text-xs text-slate-600 mt-1">
                Plat: <strong>{{ $courier->vehicle_plate ?? 'BE 4521 AR' }}</strong>
                • Rating: <strong class="text-amber-600">★ {{ number_format($courier->rating, 1) }}</strong>
                • GPS: <span class="font-mono" x-text="`${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`"></span>
                <span class="text-emerald-700 font-bold" x-show="gpsStatus" x-text="`(${gpsStatus})`"></span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="sendBrowserGps()"
                    class="px-4 py-2 rounded-full border border-[#00880D] bg-[#E8F5E9] hover:bg-[#D7F0DA] text-[#00880D] text-xs font-extrabold transition">
                📡 Pancarkan GPS Sekarang
            </button>
            <form method="POST" action="{{ route('courier.toggle-online') }}">
                @csrf
                <button type="submit"
                        class="px-5 py-2.5 rounded-full font-bold text-xs sm:text-sm shadow transition {{ $courier->is_online ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-700 hover:bg-slate-800 text-white' }}">
                    {{ $courier->is_online ? '🟢 Status: ONLINE (Siap Dispatch)' : '⚫ Status: OFFLINE' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Live Dispatch Alert Banner --}}
    <div x-show="dispatchAlert" x-cloak class="rounded-2xl bg-emerald-50 border-2 border-emerald-500 p-4 flex items-center justify-between gap-3">
        <p class="text-sm font-extrabold text-emerald-900">🔔 Tawaran order baru atau pembaruan status makanan siap diambil terdeteksi!</p>
        <button type="button" @click="window.location.reload()" class="px-4 py-1.5 rounded-full bg-emerald-600 text-white text-xs font-extrabold">
            Muat Sekarang
        </button>
    </div>

    {{-- 1. Courier Earnings Wallet, Withdrawals & Ledger --}}
    <section id="saldo" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold uppercase">Total Saldo Pendapatan Kurir</span>
            <p class="text-3xl font-extrabold text-[#00880D]" x-text="formatRp(walletBalance)">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500">{{ $completedOrders->count() }} pengantaran selesai (`Ongkir + Tip - Komisi Driver`).</p>

            <form method="POST" action="{{ route('courier.withdraw') }}" class="space-y-2 pt-3 border-t border-slate-100">
                @csrf
                <p class="text-xs font-extrabold text-slate-700">Tarik Pendapatan (Withdraw)</p>
                <input type="number" name="amount" min="10000" placeholder="Nominal penarikan (min 10000)" required class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="bank_name" placeholder="Bank / E-Wallet" required class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="text" name="account_number" placeholder="No. Rekening" required class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                </div>
                <input type="text" name="account_holder" value="{{ $courier->name }}" required class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <button type="submit" class="w-full py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold">
                    Tarik Pendapatan
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <h2 class="font-extrabold text-slate-900 text-base">Mutasi Ledger Pendapatan & Riwayat Penarikan</h2>
            <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto text-xs">
                @forelse($ledgers as $entry)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-800">{{ $entry->description }}</p>
                            <p class="text-[11px] text-slate-400">{{ $entry->entry_type }} • {{ $entry->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="font-extrabold {{ $entry->direction === 'CREDIT' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $entry->direction === 'CREDIT' ? '+' : '-' }}Rp {{ number_format($entry->amount, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="text-slate-500 py-4">Belum ada mutasi pendapatan.</p>
                @endforelse
            </div>
        </div>
    </section>

    <div id="pesanan" class="scroll-mt-24 space-y-8">
    {{-- 2. Priority Dispatch Offers with Countdown Timer --}}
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
                                <button type="submit" class="w-full py-2.5 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white text-xs font-extrabold shadow">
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

    {{-- 2. Active Deliveries (Step-by-Step Navigation + Proof Photos + GPS Simulator + Chat) --}}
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
                            <p class="text-xs text-slate-500">Pendapatan Bersih: <strong class="text-emerald-700">Rp {{ number_format($netIncome, 0, ',', '.') }}</strong> • Metode: {{ $order->payment?->methodLabel() }}</p>
                        </div>
                        <span class="px-3.5 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-700 bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <div class="space-y-1">
                            <p class="font-extrabold text-slate-900">🏪 Titik Penjemputan (Resto)</p>
                            <p>{{ $order->restaurant->name }} — {{ $order->restaurant->address }}</p>
                            <p class="text-slate-500">Item: {{ $order->items->map(fn ($i) => "{$i->quantity}x {$i->menu_name}")->implode(', ') }}</p>
                        </div>
                        <div class="space-y-1">
                            <p class="font-extrabold text-slate-900">📍 Titik Pengantaran (User)</p>
                            <p>{{ $order->customer->name }} ({{ $order->recipient_phone }})</p>
                            <p>{{ $order->delivery_address }}</p>
                        </div>
                    </div>

                    {{-- Quick GPS Streaming Controls & Navigation Links --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <a target="_blank"
                           href="https://www.google.com/maps/dir/?api=1&origin={{ $order->restaurant->latitude }},{{ $order->restaurant->longitude }}&destination={{ $order->delivery_lat }},{{ $order->delivery_lng }}"
                           class="px-3.5 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                            🗺️ Rute Google Maps
                        </a>
                        <button type="button"
                                @click="simulateMoveTo({{ (float) $order->restaurant->latitude }}, {{ (float) $order->restaurant->longitude }})"
                                class="px-3.5 py-1.5 rounded-full border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold">
                            📡 Update GPS di Titik Resto
                        </button>
                        <button type="button"
                                @click="simulateMoveTo({{ (float) (($order->restaurant->latitude + $order->delivery_lat) / 2) }}, {{ (float) (($order->restaurant->longitude + $order->delivery_lng) / 2) }})"
                                class="px-3.5 py-1.5 rounded-full border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold">
                            📡 Update GPS Tengah Perjalanan
                        </button>
                        <button type="button"
                                @click="simulateMoveTo({{ (float) $order->delivery_lat }}, {{ (float) $order->delivery_lng }})"
                                class="px-3.5 py-1.5 rounded-full border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold">
                            📡 Update GPS di Titik User
                        </button>
                        <a href="{{ route('orders.show', $order) }}"
                           class="px-3.5 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                            💬 Buka Peta & Chat Pelanggan ({{ $order->messages->count() }})
                        </a>
                    </div>

                    {{-- Step-by-Step Status Progression Form --}}
                    @if($order->status === 'DRIVER_ASSIGNED')
                        <form method="POST" action="{{ route('courier.orders.advance', $order) }}">
                            @csrf
                            <button type="submit" class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-extrabold shadow">
                                1️⃣ Konfirmasi Tiba di Restoran (ARRIVED_AT_MERCHANT)
                            </button>
                        </form>
                    @elseif($order->status === 'ARRIVED_AT_MERCHANT')
                        @if($order->food_ready_at)
                            <form method="POST" action="{{ route('courier.orders.advance', $order) }}">
                                @csrf
                                <button type="submit" class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow">
                                    ✓ Makanan Sudah Siap — Lanjut ke Pengambilan
                                </button>
                            </form>
                        @else
                            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-900 text-center">
                                ⏳ Anda sudah tiba di restoran. Menunggu restoran menekan tombol "Tandai Siap Diambil" (otomatis ter-update real-time).
                            </div>
                        @endif
                    @elseif($order->status === 'READY_FOR_PICKUP')
                        <form method="POST" action="{{ route('courier.orders.advance', $order) }}" enctype="multipart/form-data" class="space-y-2.5 p-4 rounded-xl bg-orange-50 border border-orange-200">
                            @csrf
                            <label class="block text-xs font-extrabold text-slate-800">📸 Bukti Foto Pengambilan Pesanan di Resto</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="url" name="pickup_proof_photo"
                                       value="https://images.unsplash.com/photo-1526367790999-0150786686a2?auto=format&fit=crop&w=600&q=80"
                                       placeholder="URL Foto Bukti Ambil"
                                       class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                <input type="file" name="pickup_proof_file" accept="image/*"
                                       class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            </div>
                            <button type="submit" class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-extrabold shadow">
                                2️⃣ Ambil Pesanan + Simpan Bukti Foto → Menuju Pelanggan (ON_DELIVERY)
                            </button>
                        </form>
                    @elseif($order->status === 'ON_DELIVERY')
                        <form method="POST" action="{{ route('courier.orders.advance', $order) }}">
                            @csrf
                            <button type="submit" class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-extrabold shadow">
                                3️⃣ Konfirmasi Tiba di Lokasi Pelanggan (ARRIVED_AT_CUSTOMER)
                            </button>
                        </form>
                    @elseif($order->status === 'ARRIVED_AT_CUSTOMER')
                        <form method="POST" action="{{ route('courier.orders.advance', $order) }}" enctype="multipart/form-data" class="space-y-2.5 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                            @csrf
                            <label class="block text-xs font-extrabold text-emerald-900">📸 Bukti Foto Serah Terima ke Pelanggan</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="url" name="delivery_proof_photo"
                                       value="https://images.unsplash.com/photo-1580674285054-bed31e145f59?auto=format&fit=crop&w=600&q=80"
                                       placeholder="URL Foto Bukti Serah Terima"
                                       class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                                <input type="file" name="delivery_proof_file" accept="image/*"
                                       class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            </div>
                            <button type="submit" class="w-full py-3 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white text-sm font-extrabold shadow">
                                4️⃣ Selesaikan Pengantaran + Split Settlement Otomatis (COMPLETED)
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center">
                    Belum ada tugas pengantaran aktif. Pastikan status Anda ONLINE untuk menerima dispatch otomatis.
                </div>
            @endforelse
        </div>
    </section>

    {{-- 3. Open Pool Orders Available to Claim --}}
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
    function courierRealtime(config) {
        return {
            sseConnected: false,
            walletBalance: config.initialBalance,
            offersCount: config.initialOffersCount,
            dispatchAlert: false,
            lat: config.lat,
            lng: config.lng,
            gpsStatus: '',
            pendingCoords: null,
            formatRp(v) {
                return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
            },
            init() {
                if (typeof EventSource !== 'undefined') {
                    const es = new EventSource(config.streamUrl);
                    es.addEventListener('courier_update', (e) => {
                        this.sseConnected = true;
                        try {
                            const data = JSON.parse(e.data);
                            this.walletBalance = data.wallet_balance;
                            if ((data.offers || []).length !== this.offersCount) {
                                this.dispatchAlert = true;
                                this.offersCount = (data.offers || []).length;
                            }
                        } catch {}
                    });
                    es.onerror = () => { this.sseConnected = false; };
                }

                // Automatic GPS heartbeat every 20s while online, with offline retry queue
                if (config.isOnline) {
                    setInterval(() => {
                        if (this.pendingCoords) {
                            this.transmitCoordinates(this.pendingCoords.lat, this.pendingCoords.lng);
                        } else {
                            this.transmitCoordinates(this.lat, this.lng);
                        }
                    }, 20000);
                }
            },
            async simulateMoveTo(targetLat, targetLng) {
                await this.transmitCoordinates(targetLat, targetLng);
            },
            sendBrowserGps() {
                if (!navigator.geolocation) {
                    this.transmitCoordinates(this.lat, this.lng);
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => this.transmitCoordinates(pos.coords.latitude, pos.coords.longitude),
                    () => this.transmitCoordinates(this.lat, this.lng)
                );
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
                        this.pendingCoords = null;
                        this.gpsStatus = `Terkirim ${data.recorded_at}`;
                    } else {
                        this.pendingCoords = { lat: this.lat, lng: this.lng };
                        this.gpsStatus = 'Gagal kirim — antre retry';
                    }
                } catch {
                    // Edge case: network offline while sending location -> queue for automatic retry
                    this.pendingCoords = { lat: this.lat, lng: this.lng };
                    this.gpsStatus = 'Koneksi putus — antre retry otomatis';
                }
            }
        };
    }
</script>
@endpush
