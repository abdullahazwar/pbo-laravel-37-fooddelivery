@extends('layouts.app')

@section('title', 'Checkout — AntarRasa')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <h1 class="text-2xl font-extrabold text-slate-900 mb-6">Checkout Pesanan</h1>

    <form method="POST" action="{{ route('orders.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf

        <div class="lg:col-span-2 space-y-5">
            {{-- Delivery Address --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <h2 class="font-bold text-slate-900">1. Alamat & Penerima</h2>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Pengiriman Lengkap</label>
                    <textarea name="delivery_address" rows="2" required
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">{{ old('delivery_address', $location['address']) }}</textarea>
                    <input type="hidden" name="delivery_lat" value="{{ $location['lat'] }}">
                    <input type="hidden" name="delivery_lng" value="{{ $location['lng'] }}">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP Penerima</label>
                        <input type="text" name="recipient_phone" required value="{{ old('recipient_phone', auth()->user()->phone) }}"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Restoran / Kurir (Opsional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Sambal dipisah, pagar hitam"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#F97316] focus:outline-none">
                    </div>
                </div>
            </div>

            {{-- Payment Method --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h2 class="font-bold text-slate-900">2. Metode Pembayaran</h2>
                <div class="space-y-2">
                    @foreach($paymentMethods as $code => $label)
                        @php $codDisabled = $code === 'cod' && $total > $codMaxAmount; @endphp
                        <label class="flex items-center justify-between p-3.5 rounded-xl border {{ $codDisabled ? 'bg-slate-50 border-slate-200 opacity-50 cursor-not-allowed' : 'border-slate-200 hover:border-[#F97316] cursor-pointer' }}">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment_method" value="{{ $code }}"
                                       {{ $loop->first ? 'checked' : '' }}
                                       {{ $codDisabled ? 'disabled' : '' }}
                                       class="accent-[#F97316] w-4 h-4">
                                <div>
                                    <span class="text-sm font-bold text-slate-800">{{ $label }}</span>
                                    @if($code === 'cod')
                                        <span class="block text-xs text-slate-500">Maksimal transaksi Rp {{ number_format($codMaxAmount, 0, ',', '.') }}</span>
                                    @else
                                        <span class="block text-xs text-slate-500">Verifikasi otomatis via Payment Gateway</span>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Order Summary --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit space-y-4">
            <div>
                <p class="text-xs font-semibold text-slate-500">Ringkasan Pesanan</p>
                <h2 class="font-extrabold text-slate-900 text-lg">{{ $restaurant->name }}</h2>
                <p class="text-xs text-slate-500">Jarak {{ $distanceKm }} km</p>
            </div>

            <div class="divide-y divide-slate-100 text-sm">
                @foreach($items as $item)
                    <div class="py-2.5 flex justify-between gap-2">
                        <span class="text-slate-700">{{ $item['quantity'] }}x {{ $item['name'] }}</span>
                        <span class="font-semibold text-slate-900 shrink-0">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div class="pt-3 border-t border-slate-200 space-y-2 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ongkos Kirim</span>
                    <span>Rp {{ number_format($deliveryFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Biaya Layanan</span>
                    <span>Rp {{ number_format($serviceFee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Total Bayar</span>
                    <span class="text-[#F97316]">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-full bg-[#F97316] hover:bg-orange-600 text-white font-bold text-sm shadow transition">
                Buat Pesanan Sekarang
            </button>
        </div>
    </form>
</div>
@endsection
