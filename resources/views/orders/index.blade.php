@extends('layouts.app')

@section('title', 'Pesanan & Dompet AntarPay — AntarRasa')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold text-slate-900">Pesanan & Dompet AntarPay</h1>
        <x-back-button :href="route('home')" label="Kembali ke Beranda" />
    </div>

    {{-- AntarPay Customer Wallet & Instant Top-Up --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-6 grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold uppercase">Dompet Pelanggan (Escrow Ready)</span>
            <p class="text-xs text-slate-500 mt-2">Saldo AntarPay Tersedia</p>
            <p class="text-3xl font-extrabold text-[#00880D]">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Setiap pembatalan otomatis atau refund sengketa Admin kembali instan ke saldo ini.</p>
        </div>

        <form method="POST" action="{{ route('wallet.topup') }}" class="space-y-2.5 bg-slate-50 p-4 rounded-xl border border-slate-200">
            @csrf
            <label class="block text-xs font-bold text-slate-700">Top-Up Saldo AntarPay Instan</label>
            <div class="flex gap-2">
                <input type="number" name="amount" min="10000" step="5000" value="100000" required
                       class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#00880D] hover:bg-[#006C0A] text-white text-xs font-extrabold transition">
                    + Top-Up
                </button>
            </div>
        </form>
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Pesanan Aktif ({{ $activeOrders->count() }})</h2>
        @forelse($activeOrders as $order)
            <a href="{{ route('orders.show', $order) }}"
               class="block bg-white rounded-xl border border-orange-200 hover:border-[#F97316] p-4 transition">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-extrabold text-slate-900">{{ $order->restaurant->name }}</p>
                        <p class="text-xs text-slate-500">#{{ $order->order_code }} • {{ $order->items->sum('quantity') }} item • Escrow: <span class="uppercase font-semibold">{{ $order->escrow_status }}</span></p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                        <p class="text-sm font-extrabold text-[#F97316] mt-1">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                    </div>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center">
                Tidak ada pesanan aktif saat ini.
            </div>
        @endforelse
    </section>

    <section class="space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Riwayat Selesai / Batal / Refund ({{ $pastOrders->count() }})</h2>
        @forelse($pastOrders as $order)
            <a href="{{ route('orders.show', $order) }}"
               class="block bg-white rounded-xl border border-slate-200 hover:border-slate-300 p-4 transition">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-bold text-slate-900">{{ $order->restaurant->name }}</p>
                        <p class="text-xs text-slate-500">
                            #{{ $order->order_code }} • {{ $order->created_at->format('d M Y H:i') }}
                            @if($order->review)
                                • <span class="text-amber-600 font-bold">★ Resto {{ $order->review->restaurant_rating }}/5</span>
                            @elseif($order->status === \App\Models\Order::STATUS_COMPLETED)
                                • <span class="text-emerald-700 font-bold">Beri Rating →</span>
                            @endif
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                        <p class="text-sm font-bold text-slate-800 mt-1">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                    </div>
                </div>
            </a>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center">
                Belum ada riwayat pesanan.
            </div>
        @endforelse
    </section>

    {{-- Customer Wallet Ledger Audit --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-extrabold text-slate-900 text-base">Mutasi Ledger Dompet AntarPay</h2>
        <div class="divide-y divide-slate-100 text-xs sm:text-sm">
            @forelse($ledgers as $entry)
                <div class="py-2.5 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-slate-800">{{ $entry->description }}</p>
                        <p class="text-[11px] text-slate-500">{{ $entry->entry_type }} • Jurnal {{ $entry->journal_id }} • {{ $entry->created_at?->format('d M Y H:i:s') }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-extrabold {{ $entry->direction === 'CREDIT' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $entry->direction === 'CREDIT' ? '+' : '-' }}Rp {{ number_format($entry->amount, 0, ',', '.') }}
                        </span>
                        <span class="block text-[11px] text-slate-400">Saldo: Rp {{ number_format($entry->balance_after, 0, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada mutasi saldo.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
