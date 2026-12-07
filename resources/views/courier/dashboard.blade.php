@extends('layouts.app')

@section('title', 'Dasbor Kurir — AntarRasa')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    {{-- Header & Online Toggle --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Dasbor Kurir</span>
                @if(!$courier->is_verified)
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Menunggu Verifikasi Admin</span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $courier->name }}</h1>
            <p class="text-sm text-slate-600 mt-1">
                Total Pendapatan Ongkir: <strong class="text-emerald-600">Rp {{ number_format($totalEarnings, 0, ',', '.') }}</strong>
                ({{ $completedOrders->count() }} pengantaran selesai)
            </p>
        </div>
        <form method="POST" action="{{ route('courier.toggle-online') }}">
            @csrf
            <button type="submit"
                    class="px-5 py-2.5 rounded-full font-bold text-sm shadow transition {{ $courier->is_online ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-700 hover:bg-slate-800 text-white' }}">
                {{ $courier->is_online ? '🟢 Status: ONLINE (Siap Antar)' : '⚫ Status: OFFLINE' }}
            </button>
        </form>
    </div>

    {{-- My Active Deliveries --}}
    <section class="space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">Pengantaran Aktif Saya ({{ $myActiveOrders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($myActiveOrders as $order)
                <div class="bg-white rounded-xl border-2 border-orange-300 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="font-extrabold text-slate-900">#{{ $order->order_code }}</p>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                    </div>

                    <div class="text-xs space-y-1.5 text-slate-700">
                        <p><strong>🏪 Jemput:</strong> {{ $order->restaurant->name }} — {{ $order->restaurant->address }}</p>
                        <p><strong>📍 Antar:</strong> {{ $order->customer->name }} — {{ $order->delivery_address }}</p>
                        <p><strong>💵 Ongkir:</strong> Rp {{ number_format($order->delivery_fee, 0, ',', '.') }} • Metode: {{ $order->payment?->methodLabel() }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-2">
                        <a target="_blank"
                           href="https://www.google.com/maps/dir/?api=1&origin={{ $order->restaurant->latitude }},{{ $order->restaurant->longitude }}&destination={{ $order->delivery_lat }},{{ $order->delivery_lng }}"
                           class="px-3.5 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold">
                            🗺️ Buka Google Maps
                        </a>
                        <a href="tel:{{ $order->recipient_phone }}"
                           class="px-3.5 py-2 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold">
                            📞 Hubungi Pelanggan
                        </a>
                    </div>

                    <form method="POST" action="{{ route('courier.orders.advance', $order) }}" class="pt-2">
                        @csrf
                        <button type="submit" class="w-full py-2.5 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-sm font-bold shadow">
                            {{ $order->status === 'driver_assigned' ? '🛵 Sudah Ambil Makanan (Mulai Antar)' : '✓ Selesaikan Pengantaran' }}
                        </button>
                    </form>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center">
                    Belum ada tugas pengantaran aktif.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Available Orders to Claim --}}
    <section class="space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">Order Tersedia untuk Diambil ({{ $availableOrders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($availableOrders as $order)
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="font-extrabold text-slate-900">#{{ $order->order_code }}</p>
                        <span class="text-sm font-extrabold text-emerald-600">+Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span>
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
                    Saat ini belum ada pesanan baru yang siap dijemput.
                </div>
            @endforelse
        </div>
    </section>

    {{-- History --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">Riwayat Pengantaran Selesai</h2>
        @forelse($completedOrders as $order)
            <div class="py-2.5 border-b border-slate-100 last:border-0 flex items-center justify-between text-sm">
                <div>
                    <p class="font-bold text-slate-800">#{{ $order->order_code }} • {{ $order->restaurant->name }}</p>
                    <p class="text-xs text-slate-500">{{ $order->updated_at->format('d M Y, H:i') }}</p>
                </div>
                <span class="font-extrabold text-emerald-600">+Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada riwayat pengantaran selesai.</p>
        @endforelse
    </section>
</div>
@endsection
