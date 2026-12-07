@extends('layouts.app')

@section('title', 'Lacak Pesanan #' . $order->order_code . ' — AntarRasa')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6"
     x-data="orderTracker({
         statusUrl: @js(route('orders.status', $order)),
         status: @js($order->status),
         statusLabel: @js($order->statusLabel()),
         paymentStatus: @js($order->payment?->status),
         rejectReason: @js($order->reject_reason),
         courier: @js($order->courier ? ['name' => $order->courier->name, 'phone' => $order->courier->phone] : null)
     })"
     x-init="init()">

    @php
        $backRoute = match (true) {
            auth()->user()->isMerchant() => route('merchant.dashboard'),
            auth()->user()->isCourier() => route('courier.dashboard'),
            auth()->user()->isAdmin() => route('admin.dashboard'),
            default => route('orders.index'),
        };
        $backLabel = match (true) {
            auth()->user()->isMerchant() => 'Kembali ke Dasbor Restoran',
            auth()->user()->isCourier() => 'Kembali ke Dasbor Kurir',
            auth()->user()->isAdmin() => 'Kembali ke Dasbor Admin',
            default => 'Kembali ke Riwayat Pesanan',
        };
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <x-back-button :href="$backRoute" :label="$backLabel" />
            <h1 class="text-2xl font-extrabold text-slate-900">Pesanan #{{ $order->order_code }}</h1>
        </div>
        <span class="px-4 py-1.5 rounded-full text-xs font-bold"
              :class="status === 'completed' ? 'bg-emerald-100 text-emerald-700' : (status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-[#F97316]')"
              x-text="statusLabel"></span>
    </div>

    {{-- Real-Time Stepper --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-slate-900">Pelacakan Status Real-Time</h2>
            <span class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1" x-show="status !== 'completed' && status !== 'cancelled'">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span> Sinkron otomatis tiap 5 dtk
            </span>
        </div>

        <template x-if="status === 'cancelled'">
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-800">
                <p class="font-bold">Pesanan Dibatalkan</p>
                <p class="mt-1" x-text="rejectReason || 'Pesanan dibatalkan.'"></p>
                <p class="mt-1 text-xs font-semibold" x-show="paymentStatus === 'refunded'">✓ Dana non-tunai telah ditandai Refunded.</p>
            </div>
        </template>

        <div class="space-y-3" x-show="status !== 'cancelled'">
            @php $stepKeys = array_keys($steps); @endphp
            @foreach($steps as $key => $label)
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                         :class="stepIndex(@js($key)) <= currentIndex()
                            ? 'bg-[#F97316] text-white'
                            : 'bg-slate-100 text-slate-400'">
                        {{ $loop->iteration }}
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-bold"
                           :class="stepIndex(@js($key)) <= currentIndex() ? 'text-slate-900' : 'text-slate-400'">
                            {{ $label }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>

        @if(auth()->user()->isCustomer())
            <div x-show="status === 'pending_payment'" class="pt-3 border-t border-slate-100">
                <a href="{{ route('orders.pay', $order) }}" class="inline-flex px-5 py-2.5 rounded-full bg-[#F97316] text-white text-sm font-bold hover:bg-orange-600">
                    Lanjutkan Pembayaran →
                </a>
            </div>
        @endif
    </div>

    {{-- Courier Card (when assigned) --}}
    <div x-show="courier" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-slate-500">Kurir Pengantar</p>
            <p class="font-extrabold text-slate-900 text-base" x-text="courier?.name"></p>
            <p class="text-xs text-slate-600" x-text="courier?.phone"></p>
        </div>
        <a :href="`tel:${courier?.phone}`" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
            📞 Hubungi Kurir
        </a>
    </div>

    {{-- Digital Receipt --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="font-extrabold text-slate-900">{{ $order->restaurant->name }}</h2>
                <p class="text-xs text-slate-500">{{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>
            <div class="text-right text-xs">
                <span class="font-bold text-slate-700 block">{{ $order->payment?->methodLabel() }}</span>
                <span class="uppercase font-bold text-[#F97316]" x-text="paymentStatus"></span>
            </div>
        </div>

        <div class="divide-y divide-slate-100 text-sm">
            @foreach($order->items as $item)
                <div class="py-2 flex justify-between">
                    <span>{{ $item->quantity }}x {{ $item->menu_name }}</span>
                    <span class="font-semibold">Rp {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        <div class="pt-3 border-t border-slate-200 text-sm space-y-1.5">
            <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
            <div class="flex justify-between text-slate-600"><span>Ongkos Kirim</span><span>Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span></div>
            <div class="flex justify-between text-slate-600"><span>Biaya Layanan</span><span>Rp {{ number_format($order->service_fee, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-extrabold text-base text-slate-900 pt-2 border-t border-slate-200">
                <span>Total</span><span class="text-[#F97316]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 text-xs text-slate-600 space-y-1">
            <p><strong>Alamat Antar:</strong> {{ $order->delivery_address }}</p>
            <p><strong>Penerima:</strong> {{ $order->recipient_phone }}</p>
            @if($order->notes)
                <p><strong>Catatan:</strong> {{ $order->notes }}</p>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function orderTracker(config) {
        const orderSteps = ['pending_payment', 'waiting_merchant', 'preparing', 'driver_assigned', 'on_delivery', 'completed'];
        return {
            status: config.status,
            statusLabel: config.statusLabel,
            paymentStatus: config.paymentStatus,
            rejectReason: config.rejectReason,
            courier: config.courier,
            stepIndex(key) {
                return orderSteps.indexOf(key);
            },
            currentIndex() {
                return orderSteps.indexOf(this.status);
            },
            init() {
                if (this.status !== 'completed' && this.status !== 'cancelled') {
                    setInterval(() => this.poll(), 5000);
                }
            },
            async poll() {
                if (this.status === 'completed' || this.status === 'cancelled') return;
                const res = await fetch(config.statusUrl, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const data = await res.json();
                    this.status = data.status;
                    this.statusLabel = data.status_label;
                    this.paymentStatus = data.payment_status;
                    this.rejectReason = data.reject_reason;
                    this.courier = data.courier;
                }
            }
        };
    }
</script>
@endpush
