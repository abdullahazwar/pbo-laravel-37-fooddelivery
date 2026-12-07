@extends('layouts.app')

@section('title', 'Pembayaran #' . $order->order_code . ' — AntarRasa')

@section('content')
<div class="max-w-lg mx-auto px-4 py-10 space-y-4">
    <div>
        <x-back-button :href="route('orders.show', $order)" label="Kembali ke Detail Pesanan" />
    </div>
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

        <p class="text-xs text-slate-500 leading-relaxed">
            Selesaikan pembayaran sesuai nominal tepat di atas melalui kanal <strong>{{ $order->payment->methodLabel() }}</strong>.
            Status pesanan akan otomatis diteruskan ke restoran setelah callback resmi Payment Gateway terverifikasi.
        </p>

        <div class="space-y-2.5">
            @if(!empty($simulationEnabled))
                <form method="POST" action="{{ route('orders.pay.simulate', $order) }}">
                    @csrf
                    <button type="submit"
                            class="w-full py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow transition">
                        ✓ Konfirmasi Pembayaran Berhasil (Mode Simulasi Lokal)
                    </button>
                </form>
            @endif

            <a href="{{ route('orders.show', $order) }}"
               class="block w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">
                Lihat Status Pesanan
            </a>

            <form method="POST" action="{{ route('orders.cancel', $order) }}">
                @csrf
                <button type="submit" class="w-full py-2.5 rounded-full border border-slate-200 text-slate-600 hover:bg-red-50 hover:text-red-600 text-xs font-bold transition">
                    Batalkan Pesanan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
