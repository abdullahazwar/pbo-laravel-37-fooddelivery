@extends('layouts.app')

@section('title', 'Antrean Pesanan Restoran — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="merchantOrdersRealtime({
         streamUrl: @js(route('merchant.stream')),
         initialIncomingCount: {{ (int) $incomingOrders->count() }}
     })"
     x-init="init()">

    {{-- Header & Emergency Close --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Antrean Pesanan Mitra</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                      :class="sseConnected ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                      x-text="sseConnected ? '● SSE Real-Time Aktif' : '● Menghubungkan Stream...'"></span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $restaurant->name }}</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola antrean konfirmasi pesanan baru dan serah terima kurir secara real-time.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('merchant.toggle-open') }}">
                @csrf
                <button type="submit"
                        class="px-5 py-2 rounded-full font-bold text-xs sm:text-sm shadow transition {{ $restaurant->is_open ? 'bg-gofood-green hover:bg-gofood-green-dark text-white' : 'bg-gofood-red hover:bg-red-700 text-white' }}">
                    {{ $restaurant->is_open ? '🟢 Status: BUKA (Klik Tutup)' : '🔴 Status: TUTUP (Klik Buka)' }}
                </button>
            </form>
            @if($restaurant->is_open && $incomingOrders->isNotEmpty())
                <form method="POST" action="{{ route('merchant.toggle-open') }}"
                      onsubmit="return confirm('Tutup darurat akan otomatis menolak & me-refund antrean pesanan yang belum dikonfirmasi. Lanjutkan?');">
                    @csrf
                    <input type="hidden" name="emergency_close" value="1">
                    <button type="submit" class="px-4 py-2 rounded-full bg-red-100 hover:bg-red-200 text-red-700 font-extrabold text-xs transition">
                        ⚠️ Tutup Mendadak & Refund Antrean
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Live Notification Banner --}}
    <div x-show="newOrderAlert" x-cloak class="rounded-2xl bg-amber-50 border-2 border-amber-400 p-4 flex items-center justify-between gap-3">
        <p class="text-sm font-extrabold text-amber-900">🔔 Pesanan baru atau pembaruan status kurir masuk secara real-time!</p>
        <button type="button" @click="window.location.reload()" class="px-4 py-1.5 rounded-full bg-amber-600 text-white text-xs font-extrabold">
            Segarkan Antrean Sekarang
        </button>
    </div>

    {{-- 1. Real-Time Incoming Orders Queue --}}
    <section id="pesanan" class="scroll-mt-24 space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">1. Antrean Pesanan Baru — Perlu Konfirmasi ({{ $incomingOrders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($incomingOrders as $order)
                @php
                    $remainingSec = $order->merchant_deadline_at
                        ? max(0, (int) now()->diffInSeconds($order->merchant_deadline_at, false))
                        : 180;
                @endphp
                <div class="bg-white rounded-xl border-2 border-amber-300 p-5 space-y-3"
                     x-data="{ sec: {{ $remainingSec }} }"
                     x-init="setInterval(() => { if (sec > 0) { sec--; if (sec === 0) window.location.reload(); } }, 1000)">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-extrabold text-slate-900 hover:underline">#{{ $order->order_code }}</a>
                            <p class="text-xs text-slate-500">{{ $order->customer->name }} • {{ $order->recipient_phone }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold"
                              x-text="`⏱️ Auto-Reject: ${sec}s`"></span>
                    </div>

                    <ul class="text-sm text-slate-700 space-y-1 border-y border-slate-100 py-2.5">
                        @foreach($order->items as $item)
                            <li class="flex justify-between">
                                <span>{{ $item->quantity }}x {{ $item->menu_name }}</span>
                                <span class="font-semibold">Rp {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if($order->notes)
                        <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">Catatan: {{ $order->notes }}</p>
                    @endif

                    <div class="flex items-center justify-between text-xs text-slate-600">
                        <span>Escrow: <strong class="uppercase text-emerald-700">{{ $order->escrow_status }}</strong></span>
                        <span class="text-sm font-extrabold text-gofood-green">Bersih Resto: Rp {{ number_format(max(0, $order->subtotal - $order->merchant_commission), 0, ',', '.') }}</span>
                    </div>

                    <div class="pt-2 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('merchant.orders.accept', $order) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                ✓ Terima & Cari Kurir
                            </button>
                        </form>
                        <form method="POST" action="{{ route('merchant.orders.reject', $order) }}" class="flex-1 flex gap-1.5">
                            @csrf
                            <input type="text" name="reject_reason" required placeholder="Alasan tolak (mis: bahan habis)"
                                   class="flex-1 rounded-full border border-slate-300 px-3 py-1.5 text-xs">
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                    Tidak ada pesanan yang menunggu konfirmasi saat ini.
                </div>
            @endforelse
        </div>
    </section>

    {{-- 2. Active Kitchen & Pickup Queue --}}
    <section class="space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">2. Pesanan Sedang Diproses & Penjemputan Kurir ({{ $processingOrders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($processingOrders as $order)
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-extrabold text-slate-900 hover:underline">#{{ $order->order_code }}</a>
                            <p class="text-xs text-slate-500">
                                Kurir: <strong>{{ $order->courier?->name ?? ($order->offeredCourier ? 'Menawarkan ke '.$order->offeredCourier->name : 'Mencari kurir...') }}</strong>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                    </div>

                    <p class="text-xs text-slate-600">
                        {{ $order->items->map(fn ($i) => "{$i->quantity}x {$i->menu_name}")->implode(', ') }}
                    </p>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        @if(in_array($order->status, ['PREPARING', 'SEARCHING_DRIVER', 'DRIVER_ASSIGNED', 'ARRIVED_AT_MERCHANT'], true))
                            @if($order->food_ready_at && $order->status !== 'ARRIVED_AT_MERCHANT')
                                <span class="px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-extrabold">
                                    ✓ Makanan Sudah Ditandai Siap (Menunggu Kurir Tiba)
                                </span>
                            @else
                                <form method="POST" action="{{ route('merchant.orders.ready', $order) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-xs font-extrabold shadow-xs">
                                        🍱 Tandai Siap Diambil Kurir
                                    </button>
                                </form>
                            @endif
                        @else
                            <span class="text-xs font-bold text-emerald-700">✓ Sudah dibawa kurir menuju pelanggan</span>
                        @endif

                        <a href="{{ route('orders.show', $order) }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">Detail & Audit →</a>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                    Belum ada pesanan yang sedang dimasak / diantar.
                </div>
            @endforelse
        </div>
    </section>

    {{-- 3. Recent Transaction History --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
        <h2 class="font-extrabold text-slate-900 text-base">3. Riwayat Transaksi Toko Selesai/Batal ({{ $historyOrders->count() }})</h2>
        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-xs sm:text-sm">
            @forelse($historyOrders->take(20) as $hOrder)
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <div>
                        <a href="{{ route('orders.show', $hOrder) }}" class="font-bold text-slate-800 hover:underline">#{{ $hOrder->order_code }}</a>
                        <span class="block text-[11px] text-slate-500">{{ $hOrder->statusLabel() }} • {{ $hOrder->created_at?->format('d M Y H:i') }}</span>
                    </div>
                    <span class="font-bold text-slate-800">Rp {{ number_format($hOrder->subtotal, 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-slate-500 py-3">Belum ada riwayat transaksi.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    function merchantOrdersRealtime(config) {
        return {
            sseConnected: false,
            incomingCount: config.initialIncomingCount,
            newOrderAlert: false,
            init() {
                if (typeof EventSource === 'undefined') return;
                const es = new EventSource(config.streamUrl);
                es.addEventListener('merchant_update', (e) => {
                    this.sseConnected = true;
                    try {
                        const data = JSON.parse(e.data);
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
