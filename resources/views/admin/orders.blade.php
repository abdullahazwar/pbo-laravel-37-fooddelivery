@extends('layouts.app')

@section('title', 'Pesanan Admin — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-wide text-gofood-green">Backoffice Admin</p>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Manajemen & Pantauan Seluruh Pesanan</h1>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:border-gofood-green hover:text-gofood-green text-xs font-extrabold text-slate-700 transition">
            ← Kembali ke Dashboard
        </a>
    </div>

    {{-- Summary KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Total Order</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-orange-200 bg-orange-50/40 p-4">
            <p class="text-xs text-orange-800 font-semibold">Order Aktif Live</p>
            <p class="text-2xl font-extrabold text-[#F97316] mt-1">{{ $stats['active_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-800 font-semibold">Order Selesai</p>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['completed_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-red-200 bg-red-50/40 p-4">
            <p class="text-xs text-red-800 font-semibold">Dibatalkan / Refund</p>
            <p class="text-2xl font-extrabold text-red-600 mt-1">{{ $stats['cancelled_orders'] }}</p>
        </div>
    </div>

    {{-- Filter & Search Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach([
                'all' => 'Semua',
                'active' => 'Aktif Live',
                'completed' => 'Selesai',
                'disputed' => 'Sengketa',
                'cancelled' => 'Dibatalkan / Refund',
            ] as $filterKey => $filterLabel)
                <a href="{{ route('admin.orders', array_filter(['status' => $filterKey === 'all' ? null : $filterKey, 'q' => $search ?: null])) }}"
                   class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition {{ $activeFilter === $filterKey ? 'bg-gofood-green text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $filterLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.orders') }}" class="flex items-center gap-2">
            @if($activeFilter !== 'all')
                <input type="hidden" name="status" value="{{ $activeFilter }}">
            @endif
            <input type="text"
                   name="q"
                   value="{{ $search }}"
                   placeholder="Cari kode order / pelanggan / resto..."
                   class="w-full md:w-64 rounded-full border border-slate-300 px-3.5 py-1.5 text-xs focus:border-gofood-green focus:outline-none">
            <button type="submit"
                    class="px-4 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shrink-0">
                Cari
            </button>
        </form>
    </div>

    {{-- Orders Monitoring & Forced Cancellation Table --}}
    <section id="pesanan" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 overflow-x-auto">
        <h2 class="font-extrabold text-slate-900">Pantauan Seluruh Order & Eksekusi Pembatalan Paksa</h2>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">ID Pesanan</th>
                    <th class="py-2 pr-3">Pelanggan</th>
                    <th class="py-2 pr-3">Resto & Kurir</th>
                    <th class="py-2 pr-3">Total Dana</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Pembatalan Paksa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($orders as $order)
                    <tr>
                        <td class="py-2.5 pr-3 font-bold">
                            <a href="{{ route('orders.show', $order) }}" class="text-[#F97316] hover:underline">#{{ $order->order_code }}</a>
                            <span class="block text-[11px] text-slate-400">{{ $order->created_at?->format('d M Y H:i') }} • {{ $order->statusLogs->count() }} log</span>
                        </td>
                        <td class="py-2.5 pr-3">{{ $order->customer->name }}</td>
                        <td class="py-2.5 pr-3">
                            <span class="font-semibold block">{{ $order->restaurant->name }}</span>
                            <span class="text-xs text-slate-500">Kurir: {{ $order->courier?->name ?? '-' }}</span>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="font-bold block">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
                            <span class="text-[11px] uppercase font-semibold text-emerald-700">{{ $order->escrow_status }}</span>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                        </td>
                        <td class="py-2.5">
                            @if(\App\Domain\Order\OrderStateMachine::canTransition($order->status, \App\Models\Order::STATUS_CANCELLED_BY_SYSTEM))
                                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="Alasan batal paksa" class="rounded-full border border-slate-300 px-2.5 py-1 text-xs w-36">
                                    <button type="submit" class="px-3 py-1 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Batal & Refund</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-slate-500">
                            Belum ada pesanan yang sesuai dengan filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
