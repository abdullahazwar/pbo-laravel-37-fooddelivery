@extends('layouts.app')

@section('title', 'Dashboard Kurir — AntarRasa')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="courierRealtime({
         streamUrl: @js(route('courier.stream')),
         gpsUrl: @js(route('courier.location')),
         csrf: @js(csrf_token()),
         initialBalance: {{ (int) $wallet->balance }},
         initialOffersCount: {{ (int) $priorityOffersCount }},
         lat: {{ (float) ($courier->latitude ?? -5.39714) }},
         lng: {{ (float) ($courier->longitude ?? 105.26679) }},
         isOnline: @js((bool) $courier->is_online)
     })"
     x-init="init()">

    {{-- Header, Online Toggle & GPS Transmitter --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Dashboard Mitra Kurir</span>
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
                    class="px-4 py-2 rounded-full border border-gofood-green bg-[#E8F5E9] hover:bg-[#D7F0DA] text-gofood-green text-xs font-extrabold transition">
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
    <div x-show="dispatchAlert" x-cloak class="rounded-2xl bg-emerald-50 border-2 border-emerald-500 p-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm font-extrabold text-emerald-900">🔔 Tawaran order baru atau pembaruan status makanan siap diambil terdeteksi!</p>
        <a href="{{ route('courier.orders') }}" class="px-4 py-1.5 rounded-full bg-emerald-600 text-white text-xs font-extrabold">
            Buka Antrean Pesanan →
        </a>
    </div>

    {{-- 1. Saldo (Align Items Center Fill) & Withdraw --}}
    <section id="saldo" class="scroll-mt-24 bg-white rounded-2xl border border-slate-200 p-6 space-y-6">
        <div class="w-full rounded-2xl bg-gofood-green text-white p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-2 shadow-xs">
            <span class="px-3 py-1 rounded-full bg-white/20 text-white text-[11px] font-extrabold uppercase tracking-wide">Total Saldo Pendapatan Kurir</span>
            <p class="text-3xl sm:text-4xl font-extrabold" x-text="formatRp(walletBalance)">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
            <p class="text-xs text-white/90">{{ $completedOrdersCount }} pengantaran selesai (Ongkir + Tip - Komisi Driver).</p>
        </div>

        <form method="POST" action="{{ route('courier.withdraw') }}" class="max-w-xl mx-auto w-full space-y-3 pt-2">
            @csrf
            <div class="flex items-center justify-between">
                <p class="text-sm font-extrabold text-slate-800">Tarik Pendapatan (Withdraw)</p>
                <a href="{{ route('settings.edit') }}" class="text-xs font-bold text-gofood-green hover:underline">Atur Penarikan Default</a>
            </div>
            <input type="number" name="amount" min="10000" placeholder="Nominal penarikan (min Rp 10.000)" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <input type="text" name="bank_name" value="{{ old('bank_name', $courier->default_bank_name) }}" placeholder="Bank / E-Wallet" required class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                <input type="text" name="account_number" value="{{ old('account_number', $courier->default_account_number) }}" placeholder="No. Rekening" required class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <input type="text" name="account_holder" value="{{ old('account_holder', $courier->default_account_holder ?? $courier->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-extrabold transition">
                Tarik Pendapatan
            </button>
        </form>
    </section>

    {{-- 2. Riwayat Penarikan Dana & Mutasi Ledger --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <h2 class="font-extrabold text-slate-900 text-base">Riwayat Penarikan Dana</h2>
            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-xs">
                @forelse($withdrawals as $wd)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-800">{{ $wd->bank_name }} • {{ $wd->account_number }}</p>
                            <p class="text-[11px] text-slate-500">{{ $wd->account_holder }} • {{ $wd->reference_code }} • {{ $wd->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-extrabold text-red-600">-Rp {{ number_format($wd->amount, 0, ',', '.') }}</span>
                            <span class="block text-[10px] font-bold text-emerald-700 uppercase">{{ $wd->status }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-slate-500 py-4 text-center">Belum ada riwayat penarikan dana.</p>
                @endforelse
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <h2 class="font-extrabold text-slate-900 text-base">Mutasi Ledger Pendapatan</h2>
            <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-xs">
                @forelse($ledgers as $entry)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-800">{{ $entry->description }}</p>
                            <p class="text-[11px] text-slate-400">{{ $entry->entry_type }} • {{ $entry->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="font-extrabold shrink-0 {{ $entry->direction === 'CREDIT' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $entry->direction === 'CREDIT' ? '+' : '-' }}Rp {{ number_format($entry->amount, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="text-slate-500 py-4 text-center">Belum ada mutasi pendapatan.</p>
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
                    this.pendingCoords = { lat: this.lat, lng: this.lng };
                    this.gpsStatus = 'Koneksi putus — antre retry otomatis';
                }
            }
        };
    }
</script>
@endpush
