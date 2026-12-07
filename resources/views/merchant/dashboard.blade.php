@extends('layouts.app')

@section('title', 'Dasbor Mitra Restoran — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="merchantRealtime({
         streamUrl: @js(route('merchant.stream')),
         initialBalance: {{ (int) $wallet->balance }},
         initialIncomingCount: {{ (int) $incomingOrders->count() }}
     })"
     x-init="init()">

    {{-- Header, Live Status & Open/Close + Emergency Close Controls --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Dasbor Mitra Restoran</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                      :class="sseConnected ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                      x-text="sseConnected ? '● SSE Real-Time Aktif' : '● Menghubungkan Stream...'"></span>
                @if(!$restaurant->is_verified)
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Menunggu Verifikasi Admin</span>
                @endif
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">{{ $restaurant->name }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $restaurant->address }} • Jam {{ $restaurant->open_time }} - {{ $restaurant->close_time }} • ★ {{ number_format($restaurant->rating, 1) }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('restaurants.show', $restaurant->slug) }}" target="_blank"
               class="px-4 py-2 rounded-full border border-[#00880D] text-[#00880D] hover:bg-[#E8F5E9] font-bold text-xs sm:text-sm transition">
                Lihat Toko ↗
            </a>
            <form method="POST" action="{{ route('merchant.toggle-open') }}">
                @csrf
                <button type="submit"
                        class="px-5 py-2 rounded-full font-bold text-xs sm:text-sm shadow transition {{ $restaurant->is_open ? 'bg-[#00880D] hover:bg-[#006C0A] text-white' : 'bg-[#EE2737] hover:bg-red-700 text-white' }}">
                    {{ $restaurant->is_open ? '🟢 Status: BUKA (Klik Tutup)' : '🔴 Status: TUTUP (Klik Buka)' }}
                </button>
            </form>
            @if($restaurant->is_open && $incomingOrders->isNotEmpty())
                <form method="POST" action="{{ route('merchant.toggle-open') }}"
                      onsubmit="return confirm('Tutup darurat akan otomatis menolak & me-refund antrean pesanan yang belum dikonfirmasi. Lanjutkan?');">
                    @csrf
                    <input type="hidden" name="emergency_close" value="1">
                    <button type="submit" class="px-4 py-2 rounded-full bg-red-100 hover:bg-red-200 text-red-700 font-extrabold text-xs transition">
                        ⚠️ Tutup Mendadak & Refund Antrean
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Live Notification Banner when new order arrives via SSE --}}
    <div x-show="newOrderAlert" x-cloak class="rounded-2xl bg-amber-50 border-2 border-amber-400 p-4 flex items-center justify-between gap-3">
        <p class="text-sm font-extrabold text-amber-900">🔔 Pesanan baru atau pembaruan status kurir masuk secara real-time!</p>
        <button type="button" @click="window.location.reload()" class="px-4 py-1.5 rounded-full bg-amber-600 text-white text-xs font-extrabold">
            Segarkan Antrean Sekarang
        </button>
    </div>

    {{-- Wallet Balance & Withdraw Card --}}
    <section id="saldo" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold uppercase">Dompet Saldo Restoran</span>
            <p class="text-3xl font-extrabold text-[#00880D]" x-text="formatRp(walletBalance)">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500">Menerima pencairan split settlement otomatis (`Subtotal - Komisi Platform`) saat kurir menyelesaikan pengantaran.</p>

            <form method="POST" action="{{ route('merchant.withdraw') }}" class="space-y-2 pt-3 border-t border-slate-100">
                @csrf
                <p class="text-xs font-extrabold text-slate-700">Tarik Saldo (Withdraw)</p>
                <input type="number" name="amount" min="10000" placeholder="Nominal penarikan (min 10000)" required class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="bank_name" placeholder="Bank (BCA/BRI)" required class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                    <input type="text" name="account_number" placeholder="No. Rekening" required class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                </div>
                <input type="text" name="account_holder" value="{{ auth()->user()->name }}" placeholder="Atas Nama" required class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <button type="submit" class="w-full py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold">
                    Tarik Dana Sekarang
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <h2 class="font-extrabold text-slate-900 text-base">Riwayat Settlement & Penarikan Dana</h2>
            <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto text-xs">
                @forelse($ledgers as $entry)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-slate-800">{{ $entry->description }}</p>
                            <p class="text-[11px] text-slate-400">{{ $entry->entry_type }} • {{ $entry->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="font-extrabold {{ $entry->direction === 'CREDIT' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $entry->direction === 'CREDIT' ? '+' : '-' }}Rp {{ number_format($entry->amount, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="text-slate-500 py-4">Belum ada riwayat settlement masuk.</p>
                @endforelse
            </div>
        </div>
    </section>

    <div id="pesanan" class="scroll-mt-24 space-y-8">
    {{-- 1. Real-Time Incoming Orders Queue with Auto-Reject Countdown --}}
    <section class="space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">1. Antrean Pesanan Baru — Perlu Konfirmasi ({{ $incomingOrders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($incomingOrders as $order)
                @php
                    $remainingSec = $order->merchant_deadline_at
                        ? max(0, (int) now()->diffInSeconds($order->merchant_deadline_at, false))
                        : 180;
                @endphp
                <div class="bg-white rounded-xl border-2 border-amber-300 p-5 space-y-3"
                     x-data="{ sec: {{ $remainingSec }} }"
                     x-init="setInterval(() => { if (sec > 0) { sec--; if (sec === 0) window.location.reload(); } }, 1000)">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-extrabold text-slate-900 hover:underline">#{{ $order->order_code }}</a>
                            <p class="text-xs text-slate-500">{{ $order->customer->name }} • {{ $order->recipient_phone }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold"
                              x-text="`⏱️ Auto-Reject: ${sec}s`"></span>
                    </div>

                    <ul class="text-sm text-slate-700 space-y-1 border-y border-slate-100 py-2.5">
                        @foreach($order->items as $item)
                            <li class="flex justify-between">
                                <span>{{ $item->quantity }}x {{ $item->menu_name }}</span>
                                <span class="font-semibold">Rp {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if($order->notes)
                        <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">Catatan: {{ $order->notes }}</p>
                    @endif

                    <div class="flex items-center justify-between text-xs text-slate-600">
                        <span>Escrow: <strong class="uppercase text-emerald-700">{{ $order->escrow_status }}</strong></span>
                        <span class="text-sm font-extrabold text-[#00880D]">Bersih Resto: Rp {{ number_format(max(0, $order->subtotal - $order->merchant_commission), 0, ',', '.') }}</span>
                    </div>

                    <div class="pt-2 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('merchant.orders.accept', $order) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                ✓ Terima & Cari Kurir
                            </button>
                        </form>
                        <form method="POST" action="{{ route('merchant.orders.reject', $order) }}" class="flex-1 flex gap-1.5">
                            @csrf
                            <input type="text" name="reject_reason" required placeholder="Alasan tolak (mis: bahan habis)"
                                   class="flex-1 rounded-full border border-slate-300 px-3 py-1.5 text-xs">
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                    Tidak ada pesanan yang menunggu konfirmasi saat ini.
                </div>
            @endforelse
        </div>
    </section>

    {{-- 2. Active Kitchen & Pickup Queue ("Tandai Siap Diambil") --}}
    <section class="space-y-3">
        <h2 class="text-lg font-extrabold text-slate-900">2. Pesanan Sedang Diproses & Penjemputan Kurir ({{ $processingOrders->count() }})</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($processingOrders as $order)
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-extrabold text-slate-900 hover:underline">#{{ $order->order_code }}</a>
                            <p class="text-xs text-slate-500">
                                Kurir: <strong>{{ $order->courier?->name ?? ($order->offeredCourier ? 'Menawarkan ke '.$order->offeredCourier->name : 'Mencari kurir...') }}</strong>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                    </div>

                    <p class="text-xs text-slate-600">
                        {{ $order->items->map(fn ($i) => "{$i->quantity}x {$i->menu_name}")->implode(', ') }}
                    </p>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        @if(in_array($order->status, ['PREPARING', 'SEARCHING_DRIVER', 'DRIVER_ASSIGNED', 'ARRIVED_AT_MERCHANT'], true))
                            @if($order->food_ready_at && $order->status !== 'ARRIVED_AT_MERCHANT')
                                <span class="px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-extrabold">
                                    ✓ Makanan Sudah Ditandai Siap (Menunggu Kurir Tiba)
                                </span>
                            @else
                                <form method="POST" action="{{ route('merchant.orders.ready', $order) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-full bg-[#F97316] hover:bg-orange-600 text-white text-xs font-extrabold shadow-xs">
                                        🍱 Tandai Siap Diambil Kurir
                                    </button>
                                </form>
                            @endif
                        @else
                            <span class="text-xs font-bold text-emerald-700">✓ Sudah dibawa kurir menuju pelanggan</span>
                        @endif

                        <a href="{{ route('orders.show', $order) }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">Detail & Audit →</a>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 text-center text-sm text-slate-500">
                    Belum ada pesanan yang sedang dimasak / diantar.
                </div>
            @endforelse
        </div>
    </section>
    </div>

    {{-- 3. Menu Management (CRUD + Real-Time Stock + Variants) & Profile --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
            <h2 class="text-lg font-extrabold text-slate-900">Manajemen Menu, Varian & Stok ({{ $menus->count() }})</h2>

            @if($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs text-red-700 space-y-1">
                    <p class="font-bold">Gagal menyimpan data:</p>
                    @foreach($errors->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('merchant.menus.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                @csrf
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama Menu" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="text" name="price" value="{{ old('price') }}" required inputmode="numeric" placeholder="Harga (contoh: 24000)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <select name="category" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach($menuCategories as $cat)
                        <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <input type="number" name="stock" value="{{ old('stock', 30) }}" min="0" placeholder="Stok Porsi" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <input type="text" name="options_text" value="{{ old('options_text') }}" placeholder="Varian (opsional): Level Pedas: Level 1, Level 5 (+Rp2.000)" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                <input type="url" name="image" value="{{ old('image') }}" placeholder="URL Foto (opsional, http/https)" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Atau Upload Foto Menu (opsional, maks 2MB)</label>
                    <input type="file" name="image_file" accept="image/*" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                </div>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Deskripsi singkat menu" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <button type="submit" class="sm:col-span-2 py-2.5 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white text-sm font-bold transition">
                    + Tambah Menu Baru
                </button>
            </form>

            <div class="divide-y divide-slate-100">
                @foreach($menus as $menu)
                    @php
                        $optionsStr = '';
                        if (is_array($menu->options)) {
                            $chunks = [];
                            foreach ($menu->options as $g => $c) {
                                if (is_array($c)) $chunks[] = $g . ': ' . implode(', ', $c);
                            }
                            $optionsStr = implode(' | ', $chunks);
                        }
                    @endphp
                    <div class="py-3 space-y-2" x-data="{ editing: false }">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 text-sm">{{ $menu->name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $menu->category }} • <span class="text-[#F97316] font-bold">Rp {{ number_format($menu->price, 0, ',', '.') }}</span>
                                    • Stok: <strong>{{ $menu->stock }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="editing = !editing"
                                        class="px-3 py-1 rounded-full text-xs font-bold border border-slate-200 text-slate-700 hover:bg-slate-50">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('merchant.menus.toggle-stock', $menu) }}">
                                    @csrf
                                    <button type="submit"
                                            class="px-3 py-1 rounded-full text-xs font-bold {{ $menu->is_available && $menu->stock > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                        {{ $menu->is_available && $menu->stock > 0 ? 'Tersedia' : 'Habis' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('merchant.menus.destroy', $menu) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-bold text-red-600 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <form x-show="editing" x-cloak method="POST" action="{{ route('merchant.menus.update', $menu) }}" enctype="multipart/form-data"
                              class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $menu->name }}" required placeholder="Nama Menu" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="text" name="price" value="{{ $menu->price }}" required inputmode="numeric" placeholder="Harga" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <select name="category" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                                @foreach($menuCategories as $cat)
                                    <option value="{{ $cat }}" {{ $menu->category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                            <input type="number" name="stock" value="{{ $menu->stock }}" min="0" placeholder="Stok" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="text" name="options_text" value="{{ $optionsStr }}" placeholder="Varian" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="url" name="image" value="{{ $menu->image }}" placeholder="URL Foto (http/https)" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <input type="file" name="image_file" accept="image/*" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1 text-xs">
                            <input type="text" name="description" value="{{ $menu->description }}" placeholder="Deskripsi singkat" class="sm:col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <div class="sm:col-span-2 flex justify-end gap-2">
                                <button type="button" @click="editing = false" class="px-3.5 py-1.5 rounded-full border border-slate-300 text-slate-600 text-xs font-bold">Batal</button>
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Profile Edit & Recent Transaction History --}}
        <div class="space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 h-fit">
                <h2 class="text-lg font-extrabold text-slate-900">Profil Restoran</h2>
                <form method="POST" action="{{ route('merchant.profile.update') }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Nama Restoran</label>
                        <input type="text" name="name" value="{{ $restaurant->name }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Kategori</label>
                        <select name="category" class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @foreach($restaurantCategories as $cat)
                                <option value="{{ $cat }}" {{ $restaurant->category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Alamat</label>
                        <input type="text" name="address" value="{{ $restaurant->address }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-xs font-semibold text-slate-600">Jam Buka</label>
                            <input type="text" name="open_time" value="{{ $restaurant->open_time }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-600">Jam Tutup</label>
                            <input type="text" name="close_time" value="{{ $restaurant->close_time }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Deskripsi</label>
                        <textarea name="description" rows="2" class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $restaurant->description }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">
                        Simpan Profil
                    </button>
                </form>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-extrabold text-slate-900 text-sm">Riwayat Transaksi Selesai/Batal ({{ $historyOrders->count() }})</h3>
                <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto text-xs">
                    @forelse($historyOrders->take(15) as $hOrder)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('orders.show', $hOrder) }}" class="font-bold text-slate-800 hover:underline">#{{ $hOrder->order_code }}</a>
                                <span class="block text-[11px] text-slate-500">{{ $hOrder->statusLabel() }}</span>
                            </div>
                            <span class="font-bold text-slate-800">Rp {{ number_format($hOrder->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-slate-500">Belum ada riwayat transaksi.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function merchantRealtime(config) {
        return {
            sseConnected: false,
            walletBalance: config.initialBalance,
            incomingCount: config.initialIncomingCount,
            newOrderAlert: false,
            formatRp(v) {
                return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
            },
            init() {
                if (typeof EventSource === 'undefined') return;
                const es = new EventSource(config.streamUrl);
                es.addEventListener('merchant_update', (e) => {
                    this.sseConnected = true;
                    try {
                        const data = JSON.parse(e.data);
                        this.walletBalance = data.wallet_balance;
                        if (Number(data.incoming_count) !== Number(this.incomingCount)) {
                            this.newOrderAlert = true;
                            this.incomingCount = data.incoming_count;
                        }
                    } catch {}
                });
                es.onerror = () => { this.sseConnected = false; };
            }
        };
    }
</script>
@endpush
