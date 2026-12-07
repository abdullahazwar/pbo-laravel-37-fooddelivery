@extends('layouts.app')

@section('title', 'Dashboard-Pelanggan')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    {{-- 1. Header Dasbor Pelanggan --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wide text-gofood-green">Selamat Datang</span>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $user->name }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('home') }}"
               class="px-5 py-2.5 rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white text-xs sm:text-sm font-extrabold shadow transition">
                🍽️ Pesan Makanan
            </a>
            <a href="{{ route('settings.edit') }}"
               class="px-4 py-2.5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs sm:text-sm font-bold transition">
                ⚙️ Pengaturan
            </a>
        </div>
    </div>

    {{-- 2. Total Saldo & Top-Up Dompet AntarPay --}}
    <section id="saldo" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold uppercase">Saldo</span>
                <p class="text-3xl font-extrabold text-gofood-green mt-2">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500 mt-1">Saldo siap dipakai untuk checkout instan dan menerima refund otomatis.</p>
            </div>

            <form method="POST" action="{{ route('wallet.topup') }}" class="space-y-2.5 bg-slate-50 p-4 rounded-xl border border-slate-200">
                @csrf
                <label class="block text-xs font-bold text-slate-700">Top-Up Saldo Instan</label>
                <div class="flex gap-2">
                    <input type="number" name="amount" min="10000" step="5000" value="100000" required
                           class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gofood-green hover:bg-gofood-green-dark text-white text-xs font-extrabold transition">
                        + Top-Up
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <h2 class="font-extrabold text-slate-900 text-base">Mutasi Saldo Terbaru</h2>
            <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto text-xs sm:text-sm">
                @forelse($ledgers as $entry)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-slate-800">{{ $entry->description }}</p>
                            <p class="text-[11px] text-slate-500">{{ $entry->entry_type }} • {{ $entry->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-extrabold {{ $entry->direction === 'CREDIT' ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $entry->direction === 'CREDIT' ? '+' : '-' }}Rp {{ number_format($entry->amount, 0, ',', '.') }}
                            </span>
                            <span class="block text-[11px] text-slate-400">Saldo: Rp {{ number_format($entry->balance_after, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-4">Belum ada mutasi saldo.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 3. Pesanan Saya (Aktif) & Akses ke Riwayat Pesanan --}}
    <section id="pesanan" class="scroll-mt-24 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Pesanan Saya ({{ $activeOrders->count() }} Aktif)</h2>
                <p class="text-xs text-slate-500">Pantau status pesanan yang sedang diproses atau diantar kurir secara real-time.</p>
            </div>
            <a href="{{ route('orders.index') }}"
               class="px-4 py-2 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-xs font-extrabold text-slate-800 transition">
                🧾 Lihat Riwayat Pesanan ({{ $pastOrdersCount }}) →
            </a>
        </div>

        <div class="space-y-3">
            @forelse($activeOrders as $order)
                <a href="{{ route('orders.show', $order) }}"
                   class="block bg-white rounded-xl border border-orange-200 hover:border-[#F97316] p-4 transition">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-slate-900">{{ $order->restaurant->name }}</p>
                            <p class="text-xs text-slate-500">#{{ $order->order_code }} • {{ $order->items->sum('quantity') }} item • {{ $order->payment?->methodLabel() }}</p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                            <p class="text-sm font-extrabold text-[#F97316] mt-1">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </a>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500 text-center space-y-2">
                    <p>Tidak ada pesanan aktif saat ini.</p>
                    <a href="{{ route('home') }}" class="inline-block text-xs font-extrabold text-gofood-green hover:underline">
                        Mulai pesan makanan sekarang →
                    </a>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
