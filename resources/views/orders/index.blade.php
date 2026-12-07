@extends('layouts.app')

@section('title', 'Riwayat Pesanan — AntarRasa')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold text-slate-900">Pesanan Saya</h1>
        <x-back-button :href="route('home')" label="Kembali ke Beranda" />
    </div>

    <section class="space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Pesanan Aktif ({{ $activeOrders->count() }})</h2>
        @forelse($activeOrders as $order)
            <a href="{{ route('orders.show', $order) }}"
               class="block bg-white rounded-xl border border-orange-200 hover:border-[#F97316] p-4 transition">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-extrabold text-slate-900">{{ $order->restaurant->name }}</p>
                        <p class="text-xs text-slate-500">#{{ $order->order_code }} • {{ $order->items->sum('quantity') }} item</p>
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
        <h2 class="text-sm font-bold uppercase tracking-wide text-slate-500">Riwayat Selesai / Batal ({{ $pastOrders->count() }})</h2>
        @forelse($pastOrders as $order)
            <a href="{{ route('orders.show', $order) }}"
               class="block bg-white rounded-xl border border-slate-200 hover:border-slate-300 p-4 transition">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-bold text-slate-900">{{ $order->restaurant->name }}</p>
                        <p class="text-xs text-slate-500">#{{ $order->order_code }} • {{ $order->created_at->format('d M Y H:i') }}</p>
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
</div>
@endsection
