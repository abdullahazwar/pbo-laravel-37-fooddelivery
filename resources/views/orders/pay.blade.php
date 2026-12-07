@extends('layouts.app')

@section('title', 'Pembayaran #' . $order->order_code . ' — AntarRasa')

@section('content')
<div class="max-w-lg mx-auto px-4 py-10">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs space-y-5 text-center">
        <span class="inline-flex px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">
            Menunggu Pembayaran
        </span>
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">#{{ $order->order_code }}</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ $order->restaurant->name }}</p>
        </div>

        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
            <p class="text-xs text-slate-500 uppercase font-semibold">Total Pembayaran</p>
            <p class="text-3xl font-extrabold text-[#F97316]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-600 font-semibold">Metode: {{ $order->payment->methodLabel() }}</p>
            <p class="text-[11px] text-slate-400">Ref: {{ $order->payment->gateway_reference }}</p>
        </div>

        <div class="space-y-2.5">
            <form method="POST" action="{{ route('orders.pay.simulate', $order) }}">
                @csrf
                <button type="submit"
                        class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow transition">
                    ✓ Konfirmasi Pembayaran Berhasil (Simulasi Gateway)
                </button>
            </form>

            <form method="POST" action="{{ route('orders.cancel', $order) }}">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-full border border-slate-200 text-slate-600 hover:bg-red-50 hover:text-red-600 text-xs font-bold transition">
                    Batalkan Pesanan
                </button>
            </form>
        </div>

        <div class="text-left p-3 rounded-xl bg-slate-900 text-slate-200 text-[11px] font-mono overflow-x-auto">
            <p class="text-slate-400 mb-1"># Webhook Endpoint (HMAC-SHA256 Verified):</p>
            <p>POST {{ route('api.payments.webhook') }}</p>
            <p>{"order_code":"{{ $order->order_code }}","status":"paid","signature":"{{ $webhookSignature }}"}</p>
        </div>
    </div>
</div>
@endsection
