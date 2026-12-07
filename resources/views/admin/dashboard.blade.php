@extends('layouts.app')

@section('title', 'Dasbor Admin — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div>
        <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Administrator</span>
        <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Dasbor Pemantauan & Verifikasi</h1>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Total Pesanan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Pesanan Aktif</p>
            <p class="text-2xl font-extrabold text-[#F97316] mt-1">{{ $stats['active_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Omzet Selesai</p>
            <p class="text-xl font-extrabold text-emerald-600 mt-1">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Mitra Restoran</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['restaurants_count'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Kurir Terdaftar</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['couriers_count'] }}</p>
        </div>
    </div>

    {{-- Verification Tables --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-extrabold text-slate-900">Verifikasi Mitra Restoran</h2>
            <div class="divide-y divide-slate-100">
                @foreach($restaurants as $resto)
                    <div class="py-3 flex items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">{{ $resto->name }}</p>
                            <p class="text-xs text-slate-500">{{ $resto->owner->name }} • {{ $resto->category }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.restaurants.toggle-verify', $resto) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1 rounded-full text-xs font-bold {{ $resto->is_verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $resto->is_verified ? 'Terverifikasi' : 'Belum Verifikasi' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-extrabold text-slate-900">Verifikasi Kurir</h2>
            <div class="divide-y divide-slate-100">
                @foreach($couriers as $courier)
                    <div class="py-3 flex items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">{{ $courier->name }}</p>
                            <p class="text-xs text-slate-500">{{ $courier->email }} • {{ $courier->is_online ? 'Online' : 'Offline' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.couriers.toggle-verify', $courier) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1 rounded-full text-xs font-bold {{ $courier->is_verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $courier->is_verified ? 'Terverifikasi' : 'Belum Verifikasi' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- All Transactions & Dispute Handling --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 overflow-x-auto">
        <h2 class="font-extrabold text-slate-900">Pantauan Seluruh Transaksi</h2>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Kode</th>
                    <th class="py-2 pr-3">Pelanggan</th>
                    <th class="py-2 pr-3">Restoran</th>
                    <th class="py-2 pr-3">Total</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Aksi Dispute</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($orders as $order)
                    <tr>
                        <td class="py-2.5 pr-3 font-bold"><a href="{{ route('orders.show', $order) }}" class="text-[#F97316] hover:underline">#{{ $order->order_code }}</a></td>
                        <td class="py-2.5 pr-3">{{ $order->customer->name }}</td>
                        <td class="py-2.5 pr-3">{{ $order->restaurant->name }}</td>
                        <td class="py-2.5 pr-3 font-semibold">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                        <td class="py-2.5 pr-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                        </td>
                        <td class="py-2.5">
                            @if(\App\Domain\Order\OrderStateMachine::canTransition($order->status, \App\Models\Order::STATUS_CANCELLED))
                                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="Alasan dispute" class="rounded-full border border-slate-300 px-2.5 py-1 text-xs w-36">
                                    <button type="submit" class="px-3 py-1 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Batal & Refund</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</div>
@endsection
