@extends('layouts.app')

@section('title', 'Lacak Pesanan #' . $order->order_code . ' — AntarRasa')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6"
     x-data="orderTracker({
         streamUrl: @js(route('orders.stream', $order)),
         statusUrl: @js(route('orders.status', $order)),
         chatPostUrl: @js(route('orders.messages.store', $order)),
         csrf: @js(csrf_token()),
         currentUserId: @js(auth()->id()),
         initial: @js($livePayload)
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
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Pesanan #{{ $order->order_code }}</h1>
                <p class="text-xs text-slate-500">
                    Escrow: <span class="font-extrabold uppercase text-emerald-700" x-text="escrowStatus"></span>
                    • Stream: <span class="font-semibold" :class="sseConnected ? 'text-emerald-600' : 'text-amber-600'" x-text="sseConnected ? 'SSE Live Aktif' : 'Sinkronisasi Polling'"></span>
                </p>
            </div>
        </div>
        <span class="px-4 py-1.5 rounded-full text-xs font-bold"
              :class="status === 'COMPLETED' ? 'bg-emerald-100 text-emerald-700' : (isCancelled ? 'bg-red-100 text-red-700' : (status === 'DISPUTED' ? 'bg-purple-100 text-purple-800' : 'bg-orange-100 text-[#F97316]'))"
              x-text="statusLabel"></span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left 2 Columns: Live Map, Stepper, Proof Photos, Rating & Dispute --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Live GPS Map (Resto, Customer & Streaming Courier GPS) --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">Peta Pelacakan Kurir Real-Time</h2>
                        <p class="text-xs text-slate-500">🏪 Restoran • 📍 Titik Antar • 🛵 Posisi GPS Kurir Live</p>
                    </div>
                    <template x-if="courier && courier.last_gps_at">
                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full"
                              :class="courier.gps_stale ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700'"
                              x-text="courier.gps_stale ? `⚠️ Sinyal GPS kurir terputus sementara (terakhir ${courier.last_gps_at})` : `📡 GPS Kurir Live (${courier.last_gps_at})`">
                        </span>
                    </template>
                </div>
                <div id="order-live-map" class="w-full h-64 rounded-xl border border-slate-200 bg-slate-50 z-0"></div>
            </div>

            {{-- Real-Time 11-Phase State Machine Stepper --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900">Progres State Machine Pesanan</h2>
                    <template x-if="status === 'WAITING_MERCHANT' && merchantDeadlineSeconds !== null">
                        <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold"
                              x-text="`⏱️ Auto-reject resto dalam ${merchantDeadlineSeconds} dtk`"></span>
                    </template>
                </div>

                <template x-if="isCancelled">
                    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-800 space-y-1">
                        <p class="font-extrabold" x-text="statusLabel"></p>
                        <p x-text="rejectReason || 'Pesanan dibatalkan.'"></p>
                        <p class="text-xs font-bold text-emerald-700" x-show="escrowStatus === 'refunded' || paymentStatus === 'refunded'">
                            ✓ Dana Escrow telah dikembalikan secara atomik ke Saldo AntarPay Pelanggan.
                        </p>
                    </div>
                </template>

                <template x-if="status === 'DISPUTED'">
                    <div class="p-4 rounded-xl bg-purple-50 border border-purple-200 text-sm text-purple-900">
                        <p class="font-extrabold">⚖️ Pesanan Sedang Ditinjau Admin (Dispute)</p>
                        <p class="text-xs mt-1">Pencairan dana ditahan sementara hingga Admin memberikan keputusan Refund atau Release Settlement.</p>
                    </div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" x-show="!isCancelled">
                    @foreach($steps as $key => $label)
                        <div class="flex items-center gap-2.5 p-2 rounded-xl border"
                             :class="stepIndex(@js($key)) <= currentIndex() ? 'border-orange-200 bg-orange-50/50' : 'border-slate-100 bg-slate-50/40'">
                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-extrabold shrink-0"
                                 :class="stepIndex(@js($key)) < currentIndex()
                                    ? 'bg-emerald-600 text-white'
                                    : (stepIndex(@js($key)) === currentIndex() ? 'bg-[#F97316] text-white' : 'bg-slate-200 text-slate-500')">
                                {{ $loop->iteration }}
                            </div>
                            <p class="text-xs font-bold"
                               :class="stepIndex(@js($key)) <= currentIndex() ? 'text-slate-900' : 'text-slate-400'">
                                {{ $label }}
                            </p>
                        </div>
                    @endforeach
                </div>

                {{-- Customer Action Buttons (Pay / Cancel before processing) --}}
                @if(auth()->user()->isCustomer())
                    <div class="flex flex-wrap gap-2 pt-3 border-t border-slate-100"
                         x-show="['PENDING_PAYMENT', 'PAID', 'WAITING_MERCHANT'].includes(status)">
                        <a x-show="status === 'PENDING_PAYMENT'" href="{{ route('orders.pay', $order) }}"
                           class="px-5 py-2 rounded-full bg-[#F97316] text-white text-xs font-extrabold hover:bg-orange-600">
                            Lanjutkan Pembayaran →
                        </a>
                        <form method="POST" action="{{ route('orders.cancel', $order) }}"
                              onsubmit="return confirm('Batalkan pesanan ini? Dana Escrow (jika sudah dibayar) akan kembali otomatis ke Saldo AntarPay.');">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-xs font-bold">
                                Batalkan Pesanan
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Proof Photos (Pickup & Delivery Handover) --}}
            <div x-show="pickupProof || deliveryProof" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h2 class="font-extrabold text-slate-900 text-sm">Bukti Foto Pengambilan & Serah Terima Kurir</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <template x-if="pickupProof">
                        <div class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">📦 Bukti Ambil di Restoran</span>
                            <img :src="pickupProof" alt="Bukti Pickup" class="w-full h-36 object-cover rounded-xl border border-slate-200">
                        </div>
                    </template>
                    <template x-if="deliveryProof">
                        <div class="space-y-1.5">
                            <span class="text-xs font-bold text-slate-600">🤝 Bukti Serah Terima ke Pelanggan</span>
                            <img :src="deliveryProof" alt="Bukti Serah Terima" class="w-full h-36 object-cover rounded-xl border border-slate-200">
                        </div>
                    </template>
                </div>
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
                            <div>
                                <span>{{ $item->quantity }}x {{ $item->menu_name }}</span>
                                @if(!empty($item->selected_options) && is_array($item->selected_options))
                                    <span class="block text-[11px] text-slate-500">
                                        @foreach($item->selected_options as $g => $c)
                                            {{ $g }}: {{ $c }}{{ !$loop->last ? ', ' : '' }}
                                        @endforeach
                                    </span>
                                @endif
                            </div>
                            <span class="font-semibold">Rp {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-slate-200 text-sm space-y-1.5">
                    <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Ongkos Kirim</span><span>Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Biaya Layanan</span><span>Rp {{ number_format($order->service_fee, 0, ',', '.') }}</span></div>
                    @if($order->tip_amount > 0)
                        <div class="flex justify-between text-slate-600"><span>Tip Kurir</span><span>Rp {{ number_format($order->tip_amount, 0, ',', '.') }}</span></div>
                    @endif
                    @if($order->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700 font-semibold"><span>Diskon Voucher ({{ $order->voucher_code }})</span><span>-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span></div>
                    @endif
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

            {{-- Separate Rating for Restaurant & Courier (Customer Only, Once Completed) --}}
            @if(auth()->user()->isCustomer())
                @if($order->review)
                    <div class="bg-emerald-50 rounded-2xl border border-emerald-200 p-5 space-y-1.5 text-sm">
                        <p class="font-extrabold text-emerald-900">★ Ulasan Anda Telah Tersimpan</p>
                        <p class="text-xs text-emerald-800">Rating Resto: <strong>{{ $order->review->restaurant_rating }}/5</strong> {{ $order->review->restaurant_comment ? '— "'.$order->review->restaurant_comment.'"' : '' }}</p>
                        @if($order->review->courier_rating)
                            <p class="text-xs text-emerald-800">Rating Kurir: <strong>{{ $order->review->courier_rating }}/5</strong> {{ $order->review->courier_comment ? '— "'.$order->review->courier_comment.'"' : '' }}</p>
                        @endif
                    </div>
                @else
                    <div x-show="status === 'COMPLETED'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                        <h2 class="font-extrabold text-slate-900">Beri Rating Terpisah (Restoran & Kurir)</h2>
                        <form method="POST" action="{{ route('orders.review', $order) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @csrf
                            <div class="space-y-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                                <label class="block text-xs font-extrabold text-slate-800">🍽️ Rating Restoran ({{ $order->restaurant->name }})</label>
                                <select name="restaurant_rating" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold">
                                    <option value="5">★★★★★ (5 - Sangat Puas)</option>
                                    <option value="4">★★★★☆ (4 - Enak)</option>
                                    <option value="3">★★★☆☆ (3 - Cukup)</option>
                                    <option value="2">★★☆☆☆ (2 - Kurang)</option>
                                    <option value="1">★☆☆☆☆ (1 - Kecewa)</option>
                                </select>
                                <input type="text" name="restaurant_comment" placeholder="Komentar rasa / kemasan..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                            </div>

                            <div class="space-y-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                                <label class="block text-xs font-extrabold text-slate-800">🛵 Rating Kurir Pengantar</label>
                                <select name="courier_rating" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold">
                                    <option value="5">★★★★★ (5 - Ramah & Cepat)</option>
                                    <option value="4">★★★★☆ (4 - Baik)</option>
                                    <option value="3">★★★☆☆ (3 - Cukup)</option>
                                    <option value="2">★★☆☆☆ (2 - Lambat)</option>
                                    <option value="1">★☆☆☆☆ (1 - Buruk)</option>
                                </select>
                                <input type="text" name="courier_comment" placeholder="Komentar pelayanan kurir..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs">
                            </div>

                            <button type="submit" class="sm:col-span-2 py-2.5 rounded-full bg-[#00880D] hover:bg-[#006C0A] text-white text-xs font-extrabold">
                                Kirim Penilaian
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Tombol Lapor Masalah (Dispute) --}}
                @if(!$order->dispute || $order->dispute->status !== 'OPEN')
                    <div x-show="['DRIVER_ASSIGNED','ARRIVED_AT_MERCHANT','READY_FOR_PICKUP','ON_DELIVERY','ARRIVED_AT_CUSTOMER','COMPLETED'].includes(status)"
                         x-cloak
                         x-data="{ openReport: false }"
                         class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-sm text-slate-900">Ada kendala dengan pesananmu?</p>
                                <p class="text-xs text-slate-500">Laporkan masalah ke Admin Backoffice untuk audit & pengajuan refund dana.</p>
                            </div>
                            <button type="button" @click="openReport = !openReport"
                                    class="px-4 py-2 rounded-full border border-red-300 text-red-600 hover:bg-red-50 text-xs font-extrabold">
                                🚨 Lapor Masalah
                            </button>
                        </div>

                        <form x-show="openReport" x-cloak method="POST" action="{{ route('orders.dispute', $order) }}" class="space-y-3 pt-3 border-t border-slate-100">
                            @csrf
                            <select name="category" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold">
                                <option value="Makanan Tidak Sesuai / Kurang">Makanan Tidak Sesuai / Item Kurang</option>
                                <option value="Pesanan Tidak Sampai">Pesanan Tidak Sampai</option>
                                <option value="Kemasan Rusak / Tumpah">Kemasan Rusak / Tumpah Parah</option>
                                <option value="Kendala Kurir">Kendala Sikap / Pengantaran Kurir</option>
                            </select>
                            <textarea name="description" rows="2" required placeholder="Jelaskan kronologi masalah secara singkat..."
                                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
                            <input type="url" name="evidence_photo" placeholder="URL Foto Bukti (opsional, http/https)"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <button type="submit" class="px-5 py-2 rounded-full bg-red-600 hover:bg-red-700 text-white text-xs font-extrabold">
                                Kirim Laporan Sengketa
                            </button>
                        </form>
                    </div>
                @endif
            @endif
        </div>

        {{-- Right Column: Courier Card, Real-Time In-App Chat, & Audit Status Logs --}}
        <div class="space-y-6">
            {{-- Courier Card --}}
            <div x-show="courier" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase text-slate-500">Mitra Kurir</p>
                        <p class="font-extrabold text-slate-900 text-base" x-text="courier?.name"></p>
                        <p class="text-xs text-slate-600">
                            <span x-text="courier?.vehicle_plate || 'Motor'"></span>
                            • ★ <span x-text="Number(courier?.rating || 5).toFixed(1)"></span>
                        </p>
                    </div>
                    <a :href="`tel:${courier?.phone}`" class="px-3.5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                        📞 Telepon
                    </a>
                </div>
            </div>

            {{-- Real-Time In-App Chat (Customer <-> Courier) --}}
            <div class="bg-white rounded-2xl border border-slate-200 flex flex-col h-[400px]">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-sm text-slate-900">💬 Chat Pelanggan & Kurir</h3>
                        <p class="text-[11px] text-slate-500" x-text="chatOpen ? 'Aktif real-time selama pengantaran' : '🔒 Chat otomatis terkunci'"></p>
                    </div>
                    <span class="w-2.5 h-2.5 rounded-full" :class="chatOpen ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                </div>

                <div id="order-chat-box" class="flex-1 overflow-y-auto p-4 space-y-2.5 bg-slate-50/50">
                    <template x-if="messages.length === 0">
                        <p class="text-xs text-slate-400 text-center py-10">
                            Belum ada percakapan. Chat aktif segera setelah kurir ditugaskan dan terkunci otomatis saat pesanan selesai/batal.
                        </p>
                    </template>
                    <template x-for="msg in messages" :key="msg.id">
                        <div class="flex flex-col" :class="Number(msg.sender_id) === Number(currentUserId) ? 'items-end' : 'items-start'">
                            <div class="max-w-[82%] rounded-2xl px-3.5 py-2 text-xs shadow-2xs"
                                 :class="Number(msg.sender_id) === Number(currentUserId) ? 'bg-[#00880D] text-white' : 'bg-white border border-slate-200 text-slate-800'">
                                <p class="font-extrabold text-[10px] opacity-80" x-text="`${msg.sender_name} (${msg.sender_role})`"></p>
                                <p class="mt-0.5 leading-relaxed" x-text="msg.message"></p>
                            </div>
                            <span class="text-[10px] text-slate-400 mt-0.5 px-1" x-text="msg.time"></span>
                        </div>
                    </template>
                </div>

                <form @submit.prevent="sendChat()" class="p-3 border-t border-slate-200 bg-white flex gap-2">
                    <input type="text" x-model="chatDraft" :disabled="!chatOpen"
                           :placeholder="chatOpen ? 'Ketik pesan ke kurir/pelanggan...' : 'Sesi chat terkunci'"
                           class="flex-1 rounded-full border border-slate-300 px-3.5 py-2 text-xs disabled:bg-slate-100 disabled:text-slate-400 focus:border-[#00880D] focus:outline-none">
                    <button type="submit" :disabled="!chatOpen || chatSending"
                            class="px-4 py-2 rounded-full bg-[#00880D] hover:bg-[#006C0A] disabled:bg-slate-300 text-white text-xs font-extrabold transition">
                        Kirim
                    </button>
                </form>
            </div>

            {{-- Audit Trail Status Logs --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-extrabold text-sm text-slate-900">📋 Audit Log Transisi Status</h3>
                <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    <template x-for="log in statusLogs" :key="log.id">
                        <div class="text-xs border-l-2 border-[#00880D] pl-3 py-0.5">
                            <p class="font-bold text-slate-800" x-text="`${log.old_status ? log.old_status + ' → ' : ''}${log.new_status}`"></p>
                            <p class="text-slate-600" x-show="log.note" x-text="log.note"></p>
                            <p class="text-[10px] text-slate-400" x-text="`${log.actor_role} • ${log.time}`"></p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function orderTracker(config) {
        const orderSteps = [
            'PENDING_PAYMENT',
            'PAID',
            'WAITING_MERCHANT',
            'PREPARING',
            'SEARCHING_DRIVER',
            'DRIVER_ASSIGNED',
            'ARRIVED_AT_MERCHANT',
            'READY_FOR_PICKUP',
            'ON_DELIVERY',
            'ARRIVED_AT_CUSTOMER',
            'COMPLETED'
        ];

        return {
            currentUserId: config.currentUserId,
            sseConnected: false,
            eventSource: null,
            status: config.initial.status,
            statusLabel: config.initial.status_label,
            isCancelled: config.initial.is_cancelled,
            escrowStatus: config.initial.escrow_status,
            paymentStatus: config.initial.payment_status,
            rejectReason: config.initial.reject_reason,
            merchantDeadlineSeconds: config.initial.merchant_deadline_seconds,
            pickupProof: config.initial.pickup_proof_photo,
            deliveryProof: config.initial.delivery_proof_photo,
            chatOpen: config.initial.chat_open,
            courier: config.initial.courier,
            messages: config.initial.messages || [],
            statusLogs: config.initial.status_logs || [],
            restaurantPoint: config.initial.restaurant_point,
            customerPoint: config.initial.customer_point,
            chatDraft: '',
            chatSending: false,
            map: null,
            courierMarker: null,

            stepIndex(key) {
                return orderSteps.indexOf(key);
            },
            currentIndex() {
                return orderSteps.indexOf(this.status);
            },
            init() {
                this.$nextTick(() => {
                    this.initMap();
                    this.scrollChatBottom();
                });

                this.connectSse();

                // Local 1-second countdown ticker for smooth UX
                setInterval(() => {
                    if (this.merchantDeadlineSeconds !== null && this.merchantDeadlineSeconds > 0) {
                        this.merchantDeadlineSeconds--;
                        if (this.merchantDeadlineSeconds === 0) {
                            this.pollFallback();
                        }
                    }
                }, 1000);
            },
            connectSse() {
                if (typeof EventSource === 'undefined') {
                    setInterval(() => this.pollFallback(), 4000);
                    return;
                }

                this.eventSource = new EventSource(config.streamUrl);
                this.eventSource.addEventListener('order_update', (e) => {
                    this.sseConnected = true;
                    try {
                        this.applyLiveState(JSON.parse(e.data));
                    } catch {}
                });
                this.eventSource.onerror = () => {
                    this.sseConnected = false;
                };
            },
            async pollFallback() {
                const res = await fetch(config.statusUrl, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    this.applyLiveState(await res.json());
                }
            },
            applyLiveState(data) {
                const prevMsgCount = this.messages.length;
                this.status = data.status;
                this.statusLabel = data.status_label;
                this.isCancelled = data.is_cancelled;
                this.escrowStatus = data.escrow_status;
                this.paymentStatus = data.payment_status;
                this.rejectReason = data.reject_reason;
                this.merchantDeadlineSeconds = data.merchant_deadline_seconds;
                this.pickupProof = data.pickup_proof_photo;
                this.deliveryProof = data.delivery_proof_photo;
                this.chatOpen = data.chat_open;
                this.courier = data.courier;
                this.messages = data.messages || [];
                this.statusLogs = data.status_logs || [];

                if (this.messages.length > prevMsgCount) {
                    this.$nextTick(() => this.scrollChatBottom());
                }
                this.updateCourierPin();
            },
            initMap() {
                if (typeof L === 'undefined') return;
                const el = document.getElementById('order-live-map');
                if (!el) return;

                const rLat = Number(this.restaurantPoint?.lat) || -5.39714;
                const rLng = Number(this.restaurantPoint?.lng) || 105.26679;
                const cLat = Number(this.customerPoint?.lat) || rLat;
                const cLng = Number(this.customerPoint?.lng) || rLng;

                this.map = L.map(el).setView([cLat, cLng], 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap',
                    maxZoom: 19,
                }).addTo(this.map);

                L.marker([rLat, rLng]).addTo(this.map).bindPopup(`🏪 Resto: ${this.restaurantPoint?.name || ''}`);
                L.marker([cLat, cLng]).addTo(this.map).bindPopup(`📍 Tujuan: ${this.customerPoint?.address || ''}`);

                const bounds = L.latLngBounds([[rLat, rLng], [cLat, cLng]]);
                this.updateCourierPin(bounds);
                this.map.fitBounds(bounds.pad(0.25));
            },
            updateCourierPin(bounds = null) {
                if (!this.map || !this.courier || !this.courier.lat || !this.courier.lng) return;
                const pos = [Number(this.courier.lat), Number(this.courier.lng)];
                if (!this.courierMarker) {
                    const icon = L.divIcon({
                        html: '<div style="font-size:22px;line-height:1;filter:drop-shadow(0 2px 3px rgba(0,0,0,.35))">🛵</div>',
                        className: '',
                        iconSize: [26, 26],
                        iconAnchor: [13, 13],
                    });
                    this.courierMarker = L.marker(pos, { icon }).addTo(this.map).bindPopup(`🛵 Kurir: ${this.courier.name}`);
                } else {
                    this.courierMarker.setLatLng(pos);
                }
                if (bounds) bounds.extend(pos);
            },
            async sendChat() {
                const text = this.chatDraft.trim();
                if (!text || !this.chatOpen) return;
                this.chatSending = true;
                const res = await fetch(config.chatPostUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrf,
                    },
                    body: JSON.stringify({ message: text }),
                });
                this.chatSending = false;
                const data = await res.json();
                if (!res.ok) {
                    alert(data.message || 'Gagal mengirim pesan.');
                    return;
                }
                this.chatDraft = '';
                this.messages.push(data.message);
                this.$nextTick(() => this.scrollChatBottom());
            },
            scrollChatBottom() {
                const box = document.getElementById('order-chat-box');
                if (box) box.scrollTop = box.scrollHeight;
            }
        };
    }
</script>
@endpush
