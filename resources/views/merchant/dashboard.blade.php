@extends('layouts.app')

@section('title', 'Dashboard Mitra Restoran — AntarRasa')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="merchantRealtime({
         streamUrl: @js(route('merchant.stream')),
         initialBalance: {{ (int) $wallet->balance }},
         initialIncomingCount: {{ (int) $incomingOrdersCount }}
     })"
     x-init="init()">

    {{-- Header, Live Status & Open/Close --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Dashboard Mitra Restoran</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                      :class="sseConnected ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                      x-text="sseConnected ? '● SSE Real-Time Aktif' : '● Menghubungkan Stream...'"></span>
                @if(!$restaurant->is_verified)
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Menunggu Verifikasi Admin</span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $restaurant->name }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $restaurant->address }} • Jam {{ $restaurant->open_time }} - {{ $restaurant->close_time }} • ★ {{ number_format($restaurant->rating, 1) }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('restaurants.show', $restaurant->slug) }}" target="_blank"
               class="px-4 py-2 rounded-full border border-gofood-green text-gofood-green hover:bg-[#E8F5E9] font-bold text-xs sm:text-sm transition">
                Lihat Toko ↗
            </a>
            <form method="POST" action="{{ route('merchant.toggle-open') }}">
                @csrf
                <button type="submit"
                        class="px-5 py-2 rounded-full font-bold text-xs sm:text-sm shadow transition {{ $restaurant->is_open ? 'bg-gofood-green hover:bg-gofood-green-dark text-white' : 'bg-gofood-red hover:bg-red-700 text-white' }}">
                    {{ $restaurant->is_open ? '🟢 Status: BUKA (Klik Tutup)' : '🔴 Status: TUTUP (Klik Buka)' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Live Notification Banner when new order arrives via SSE --}}
    <div x-show="newOrderAlert" x-cloak class="rounded-2xl bg-amber-50 border-2 border-amber-400 p-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm font-extrabold text-amber-900">🔔 Pesanan baru atau pembaruan status kurir masuk secara real-time!</p>
        <a href="{{ route('merchant.orders') }}" class="px-4 py-1.5 rounded-full bg-amber-600 text-white text-xs font-extrabold">
            Lihat Antrean Pesanan →
        </a>
    </div>

    {{-- 1. Saldo (Align Items Center Fill) & Tarik Dana --}}
    <section id="saldo" class="scroll-mt-24 bg-white rounded-2xl border border-slate-200 p-6 space-y-6">
        <div class="w-full rounded-2xl bg-gofood-green text-white p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-2 shadow-xs">
            <span class="px-3 py-1 rounded-full bg-white/20 text-white text-[11px] font-extrabold uppercase tracking-wide">Total Saldo Restoran</span>
            <p class="text-3xl sm:text-4xl font-extrabold" x-text="formatRp(walletBalance)">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
            <p class="text-xs text-white/90 max-w-md">Pencairan split settlement otomatis (Subtotal - Komisi Platform) masuk ke saldo ini saat pengantaran selesai.</p>
        </div>

        <form method="POST" action="{{ route('merchant.withdraw') }}" class="max-w-xl mx-auto w-full space-y-3 pt-2">
            @csrf
            <div class="flex items-center justify-between">
                <p class="text-sm font-extrabold text-slate-800">Tarik Saldo (Withdraw)</p>
                <a href="{{ route('settings.edit') }}" class="text-xs font-bold text-gofood-green hover:underline">Atur Penarikan Default</a>
            </div>
            <input type="number" name="amount" min="10000" placeholder="Nominal penarikan (min Rp 10.000)" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <input type="text" name="bank_name" value="{{ old('bank_name', auth()->user()->default_bank_name) }}" placeholder="Bank (BCA/BRI)" required class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                <input type="text" name="account_number" value="{{ old('account_number', auth()->user()->default_account_number) }}" placeholder="No. Rekening" required class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
            <input type="text" name="account_holder" value="{{ old('account_holder', auth()->user()->default_account_holder ?? auth()->user()->name) }}" placeholder="Atas Nama" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            <button type="submit" class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-extrabold transition">
                Tarik Dana Sekarang
            </button>
        </form>
    </section>

    {{-- 2. Riwayat Penarikan Dana & Mutasi Settlement --}}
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
            <h2 class="font-extrabold text-slate-900 text-base">Mutasi Settlement & Saldo</h2>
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
                    <p class="text-slate-500 py-4 text-center">Belum ada mutasi settlement masuk.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function merchantRealtime(config) {
        return {
            sseConnected: false,
            walletBalance: config.initialBalance,
            incomingCount: config.initialIncomingCount,
            newOrderAlert: false,
            formatRp(v) {
                return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
            },
            init() {
                if (typeof EventSource === 'undefined') return;
                const es = new EventSource(config.streamUrl);
                es.addEventListener('merchant_update', (e) => {
                    this.sseConnected = true;
                    try {
                        const data = JSON.parse(e.data);
                        this.walletBalance = data.wallet_balance;
                        if (Number(data.incoming_count) !== Number(this.incomingCount)) {
                            this.newOrderAlert = true;
                            this.incomingCount = data.incoming_count;
                        }
                    } catch {}
                });
                es.onerror = () => { this.sseConnected = false; };
            }
        };
    }
</script>
@endpush
