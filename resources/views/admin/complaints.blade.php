@extends('layouts.app')

@section('title', 'Keluhan & Konfirmasi Dana Tertahan — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-wide text-purple-700">Pusat Resolusi Admin</p>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Keluhan & Konfirmasi Dana Tertahan</h1>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:border-gofood-green hover:text-gofood-green text-xs font-extrabold text-slate-700 transition">
            ← Kembali ke Dashboard
        </a>
    </div>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-800 font-semibold">Total Dana Escrow Tertahan</p>
            <p class="text-xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($stats['escrow_balance'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-xl border border-amber-200 bg-amber-50/40 p-4">
            <p class="text-xs text-amber-800 font-semibold">Order Menahan Dana</p>
            <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['held_orders_count'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-purple-200 bg-purple-50/40 p-4">
            <p class="text-xs text-purple-800 font-semibold">Komplain Terbuka</p>
            <p class="text-2xl font-extrabold text-purple-700 mt-1">{{ $stats['open_disputes'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Komplain Terselesaikan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['resolved_disputes'] }}</p>
        </div>
    </div>

    {{-- 1. Konfirmasi Dana Tertahan (Escrow Held Funds) --}}
    <section id="dana-tertahan" class="scroll-mt-24 bg-white rounded-2xl border-2 border-emerald-200 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Konfirmasi Dana Tertahan (Escrow)</h2>
                <p class="text-xs text-slate-500">
                    Daftar pesanan yang dananya sedang ditahan pada rekening Escrow platform. Konfirmasi pencairan (Settlement) ke mitra atau kembalikan (Refund) ke saldo pelanggan.
                </p>
            </div>
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                {{ $heldOrders->count() }} Order Tertahan
            </span>
        </div>

        <div class="space-y-4">
            @forelse($heldOrders as $order)
                @php
                    $canRelease = \App\Domain\Order\OrderStateMachine::canTransition($order->status, \App\Models\Order::STATUS_COMPLETED);
                    $canRefund = $order->status === \App\Models\Order::STATUS_DISPUTED
                        || \App\Domain\Order\OrderStateMachine::canTransition($order->status, \App\Models\Order::STATUS_CANCELLED_BY_SYSTEM);
                @endphp
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/20 p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('orders.show', $order) }}" class="font-extrabold text-slate-900 hover:underline">
                                    #{{ $order->order_code }}
                                </a>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $order->statusBadgeClass() }}">
                                    {{ $order->statusLabel() }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase">
                                    Escrow Held
                                </span>
                            </div>
                            <p class="text-xs text-slate-600">
                                Pelanggan: <strong>{{ $order->customer->name }}</strong>
                                • Resto: <strong>{{ $order->restaurant->name }}</strong>
                                • Kurir: <strong>{{ $order->courier?->name ?? 'Belum ditugaskan' }}</strong>
                                • Metode: <strong class="uppercase">{{ $order->payment?->payment_method ?? '-' }}</strong>
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-[11px] text-slate-500">Dana Tertahan</p>
                            <p class="text-base font-extrabold text-emerald-700">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    @if($canRelease || $canRefund)
                        <form method="POST" action="{{ route('admin.escrow.confirm', $order) }}" class="flex flex-col sm:flex-row gap-2 pt-1">
                            @csrf
                            <input type="text"
                                   name="admin_note"
                                   required
                                   placeholder="Catatan konfirmasi dana tertahan Admin..."
                                   class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                            @if($canRelease)
                                <button type="submit"
                                        name="decision"
                                        value="release"
                                        class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                    ✓ Konfirmasi & Cairkan ke Mitra
                                </button>
                            @endif
                            @if($canRefund)
                                <button type="submit"
                                        name="decision"
                                        value="refund"
                                        class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold">
                                    ↩ Kembalikan Dana ke Pelanggan
                                </button>
                            @endif
                        </form>
                        @if(!$canRelease)
                            <p class="text-[11px] text-slate-500">
                                Info: Pencairan settlement ke mitra otomatis tersedia saat kurir sudah tiba di lokasi pelanggan atau pesanan dalam sengketa.
                            </p>
                        @endif
                    @endif
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center text-xs text-slate-500">
                    Saat ini tidak ada dana Escrow yang sedang tertahan.
                </div>
            @endforelse
        </div>
    </section>

    {{-- 2. Dispute & Complaint Resolution Module --}}
    <section id="komplain" class="scroll-mt-24 bg-white rounded-2xl border-2 border-purple-200 p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Keputusan Komplain</h2>
                <p class="text-xs text-slate-500">Tinjau log audit transisi status, riwayat chat, dan eksekusi Refund ke User atau Release Settlement ke Mitra.</p>
            </div>
            <span class="px-3 py-1 rounded-full bg-purple-100 text-purple-800 text-xs font-extrabold">
                {{ $stats['open_disputes'] }} Komplain Terbuka
            </span>
        </div>

        <div class="space-y-4">
            @forelse($disputes as $dispute)
                <div class="rounded-xl border {{ $dispute->status === 'OPEN' ? 'border-red-300 bg-purple-50/30' : 'border-slate-200 bg-slate-50' }} p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $dispute->order) }}" class="font-extrabold text-slate-900 hover:underline">
                                #{{ $dispute->order->order_code }} : {{ $dispute->category }}
                            </a>
                            <p class="text-xs text-slate-600">
                                Pelanggan: <strong>{{ $dispute->reporter->name }}</strong>
                                <br>Resto: <strong>{{ $dispute->order->restaurant->name }}</strong>
                                <br>Kurir: <strong>{{ $dispute->order->courier?->name ?? '-' }}</strong>
                                <br>Jumlah: <strong>Rp {{ number_format($dispute->order->total_price, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $dispute->status === 'OPEN' ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $dispute->status }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-800 bg-white p-3 rounded-lg border border-slate-200">
                        <strong>Alasan:</strong> {{ $dispute->description }}
                        @if($dispute->evidence_photo)
                            — <a href="{{ $dispute->evidence_photo }}" target="_blank" class="text-gofood-green font-bold underline">Lihat Foto Bukti ↗</a>
                        @endif
                    </p>

                    {{-- Inline Audit Trail for Admin Inspection --}}
                    <details class="text-xs bg-white rounded-lg border border-slate-200 p-3">
                        <summary class="font-extrabold text-slate-700 cursor-pointer">
                            Log Status ({{ $dispute->order->statusLogs->count() }}) & Transkrip Chat ({{ $dispute->order->messages->count() }})
                        </summary>
                        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                            <div class="space-y-1">
                                <p class="font-bold text-slate-900">Log Status (`order_status_logs`):</p>
                                @foreach($dispute->order->statusLogs as $log)
                                    <p class="text-[11px] text-slate-600">
                                        [{{ $log->timestamp?->format('H:i:s') }}] <strong>{{ $log->old_status ?? 'INIT' }} → {{ $log->new_status }}</strong> ({{ $log->actor_role }}): {{ $log->note }}
                                    </p>
                                @endforeach
                            </div>
                            <div class="space-y-1">
                                <p class="font-bold text-slate-900">Transkrip Chat User–Kurir:</p>
                                @forelse($dispute->order->messages as $m)
                                    <p class="text-[11px] text-slate-600">[{{ $m->created_at?->format('H:i') }}] <strong>{{ $m->sender?->name }} ({{ $m->sender_role }}):</strong> {{ $m->message }}</p>
                                @empty
                                    <p class="text-[11px] text-slate-400">Tidak ada riwayat chat.</p>
                                @endforelse
                            </div>
                        </div>
                    </details>

                    @if($dispute->status === 'OPEN')
                        <form method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}" class="flex flex-col sm:flex-row gap-2 pt-1">
                            @csrf
                            <input type="text" name="admin_note" required placeholder="Catatan keputusan audit Admin..."
                                   class="flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                            <button type="submit" name="decision" value="refund"
                                    class="px-4 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold">
                                ↩ Setujui Refund Penuh ke User
                            </button>
                            <button type="submit" name="decision" value="release"
                                    class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                ✓ Tolak Komplain & Cairkan ke Mitra
                            </button>
                        </form>
                    @else
                        <p class="text-xs text-slate-600"><strong>Keputusan:</strong> {{ $dispute->admin_note }}</p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-500 text-center py-4">Tidak ada komplain/sengketa pesanan.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
