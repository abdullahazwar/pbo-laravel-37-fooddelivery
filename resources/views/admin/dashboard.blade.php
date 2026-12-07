@extends('layouts.app')

@section('title', 'Backoffice Admin — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="adminRealtime({
         streamUrl: @js(route('admin.stream')),
         stats: @js($stats)
     })"
     x-init="init()">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wide text-[#F97316]">Administrator Backoffice</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                      :class="sseConnected ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                      x-text="sseConnected ? '● SSE Live Telemetry' : '● Menghubungkan...'"></span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Pusat Kontrol Order, Escrow, Tarif & Resolusi Sengketa</h1>
        </div>
    </div>

    {{-- 1. Live Operational & Escrow Financial KPI Cards --}}
    <div id="saldo" class="scroll-mt-24 grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Total Order</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1" x-text="totalOrders">{{ $stats['total_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Order Aktif Live</p>
            <p class="text-2xl font-extrabold text-[#F97316] mt-1" x-text="activeOrdersCount">{{ $stats['active_orders'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Dispute Terbuka</p>
            <p class="text-2xl font-extrabold text-purple-700 mt-1" x-text="openDisputesCount">{{ $stats['open_disputes'] }}</p>
        </div>
        <div class="bg-white rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-800 font-semibold">Dana Escrow Tertahan</p>
            <p class="text-lg font-extrabold text-emerald-700 mt-1" x-text="formatRp(escrowBalance)">Rp {{ number_format($stats['escrow_balance'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-xl border border-blue-200 bg-blue-50/40 p-4">
            <p class="text-xs text-blue-800 font-semibold">Saldo Komisi Platform</p>
            <p class="text-lg font-extrabold text-blue-700 mt-1" x-text="formatRp(platformRevenue)">Rp {{ number_format($stats['platform_revenue'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500">Mitra & Kurir</p>
            <p class="text-lg font-extrabold text-slate-900 mt-1">{{ $stats['restaurants_count'] }} Resto • {{ $stats['couriers_count'] }} Kurir</p>
        </div>
    </div>

    {{-- 2. Live Orders Monitoring & Forced Cancellation --}}
    <section id="pesanan" class="scroll-mt-24 bg-white rounded-2xl border border-slate-200 p-5 space-y-3 overflow-x-auto">
        <h2 class="font-extrabold text-slate-900">Pantauan Seluruh Order & Eksekusi Pembatalan Paksa</h2>
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3">Kode</th>
                    <th class="py-2 pr-3">Pelanggan</th>
                    <th class="py-2 pr-3">Resto & Kurir</th>
                    <th class="py-2 pr-3">Total & Escrow</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2">Pembatalan Paksa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($orders as $order)
                    <tr>
                        <td class="py-2.5 pr-3 font-bold">
                            <a href="{{ route('orders.show', $order) }}" class="text-[#F97316] hover:underline">#{{ $order->order_code }}</a>
                            <span class="block text-[11px] text-slate-400">{{ $order->statusLogs->count() }} log audit</span>
                        </td>
                        <td class="py-2.5 pr-3">{{ $order->customer->name }}</td>
                        <td class="py-2.5 pr-3">
                            <span class="font-semibold block">{{ $order->restaurant->name }}</span>
                            <span class="text-xs text-slate-500">Kurir: {{ $order->courier?->name ?? '-' }}</span>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="font-bold block">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
                            <span class="text-[11px] uppercase font-semibold text-emerald-700">{{ $order->escrow_status }}</span>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                        </td>
                        <td class="py-2.5">
                            @if(\App\Domain\Order\OrderStateMachine::canTransition($order->status, \App\Models\Order::STATUS_CANCELLED_BY_SYSTEM))
                                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="Alasan batal paksa" class="rounded-full border border-slate-300 px-2.5 py-1 text-xs w-36">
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

    {{-- 3. Dispute & Complaint Resolution Module (with Audit Log & Atomic Refund / Release) --}}
    <section class="bg-white rounded-2xl border-2 border-purple-200 p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">⚖️ Modul Resolusi Komplain & Sengketa (Dispute Center)</h2>
                <p class="text-xs text-slate-500">Tinjau log audit transisi status, riwayat chat, dan eksekusi Refund ke User atau Release Settlement ke Mitra.</p>
            </div>
        </div>

        <div class="space-y-4">
            @forelse($disputes as $dispute)
                <div class="rounded-xl border {{ $dispute->status === 'OPEN' ? 'border-purple-300 bg-purple-50/30' : 'border-slate-200 bg-slate-50' }} p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('orders.show', $dispute->order) }}" class="font-extrabold text-slate-900 hover:underline">
                                #{{ $dispute->order->order_code }} — {{ $dispute->category }}
                            </a>
                            <p class="text-xs text-slate-600">
                                Pelapor: <strong>{{ $dispute->reporter->name }}</strong>
                                • Resto: <strong>{{ $dispute->order->restaurant->name }}</strong>
                                • Kurir: <strong>{{ $dispute->order->courier?->name ?? '-' }}</strong>
                                • Nilai Order: <strong>Rp {{ number_format($dispute->order->total_price, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $dispute->status === 'OPEN' ? 'bg-purple-200 text-purple-900' : 'bg-slate-200 text-slate-700' }}">
                            {{ $dispute->status }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-800 bg-white p-3 rounded-lg border border-slate-200">
                        <strong>Kronologi Pelapor:</strong> {{ $dispute->description }}
                        @if($dispute->evidence_photo)
                            — <a href="{{ $dispute->evidence_photo }}" target="_blank" class="text-gofood-green font-bold underline">Lihat Foto Bukti ↗</a>
                        @endif
                    </p>

                    {{-- Inline Audit Trail for Admin Inspection --}}
                    <details class="text-xs bg-white rounded-lg border border-slate-200 p-3">
                        <summary class="font-extrabold text-slate-700 cursor-pointer">
                            Lihat Audit Log Status ({{ $dispute->order->statusLogs->count() }}) & Transkrip Chat ({{ $dispute->order->messages->count() }})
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
                        <p class="text-xs text-slate-600"><strong>Keputusan Admin ({{ $dispute->admin?->name }}):</strong> {{ $dispute->admin_note }}</p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-500 text-center py-4">Tidak ada komplain/sengketa pesanan.</p>
            @endforelse
        </div>
    </section>

    {{-- 3. Tariff, Commission & Timeout Configuration + Promo Voucher Management --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="font-extrabold text-slate-900">⚙️ Pengaturan Tarif Ongkir, Komisi & Timer</h2>
            <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                @csrf
                <div>
                    <label class="font-bold text-slate-600">Tarif Dasar Ongkir (Rp)</label>
                    <input type="number" name="base_fee" value="{{ $settings['base_fee'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Tarif Ongkir per Km (Rp)</label>
                    <input type="number" name="per_km_fee" value="{{ $settings['per_km_fee'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Radius Maksimal Layanan (Km)</label>
                    <input type="number" step="0.5" name="max_radius_km" value="{{ $settings['max_radius_km'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Biaya Layanan Platform (Rp)</label>
                    <input type="number" name="service_fee" value="{{ $settings['service_fee'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Komisi Platform dari Resto (%)</label>
                    <input type="number" name="merchant_commission_percent" value="{{ $settings['merchant_commission_percent'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Komisi Platform dari Kurir (%)</label>
                    <input type="number" name="driver_commission_percent" value="{{ $settings['driver_commission_percent'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Timeout Konfirmasi Resto (Detik)</label>
                    <input type="number" name="merchant_accept_timeout_sec" value="{{ $settings['merchant_accept_timeout_sec'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="font-bold text-slate-600">Timeout Tawaran Kurir (Detik)</label>
                    <input type="number" name="driver_offer_timeout_sec" value="{{ $settings['driver_offer_timeout_sec'] }}" required class="w-full mt-1 rounded-xl border border-slate-300 px-3 py-2">
                </div>
                <button type="submit" class="sm:col-span-2 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white font-extrabold">
                    Simpan Pengaturan Platform
                </button>
            </form>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="font-extrabold text-slate-900">🎟️ Manajemen Voucher & Promo</h2>
            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="grid grid-cols-2 gap-2.5 text-xs p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                @csrf
                <input type="text" name="code" required placeholder="Kode (mis: GOFOOD50)" class="rounded-xl border border-slate-300 bg-white px-3 py-2 uppercase font-bold">
                <input type="text" name="title" required placeholder="Judul Promo" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <select name="discount_type" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                    <option value="fixed">Potongan Rupiah (Fixed)</option>
                    <option value="percentage">Persentase (%)</option>
                </select>
                <input type="number" name="discount_value" required placeholder="Nilai (mis: 10000 / 20)" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="min_order" value="25000" required placeholder="Min. Belanja" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="max_discount" placeholder="Maks. Diskon (opsional)" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <input type="number" name="quota" value="100" required placeholder="Kuota" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                <button type="submit" class="rounded-full bg-gofood-green hover:bg-gofood-green-dark text-white font-extrabold px-4 py-2">
                    + Buat Voucher
                </button>
            </form>

            <div class="divide-y divide-slate-100 max-h-52 overflow-y-auto text-xs">
                @forelse($vouchers as $voucher)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-extrabold text-slate-900">{{ $voucher->code }} — {{ $voucher->title }}</p>
                            <p class="text-slate-500">
                                {{ $voucher->discount_type === 'percentage' ? $voucher->discount_value.'%' : 'Rp '.number_format($voucher->discount_value, 0, ',', '.') }}
                                • Min Rp {{ number_format($voucher->min_order, 0, ',', '.') }}
                                • Terpakai {{ $voucher->used_count }}/{{ $voucher->quota }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.vouchers.toggle', $voucher) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-full font-bold {{ $voucher->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="text-slate-500 py-3">Belum ada voucher promo.</p>
                @endforelse
            </div>
        </section>
    </div>

    {{-- 4. Partner Verification (Approve / Suspend) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-extrabold text-slate-900">Manajemen & Verifikasi Mitra Restoran</h2>
            <div class="divide-y divide-slate-100">
                @foreach($restaurants as $resto)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">{{ $resto->name }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $resto->owner->name }} • Saldo: <strong>Rp {{ number_format($resto->owner->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('admin.restaurants.toggle-verify', $resto) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold {{ $resto->is_verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $resto->is_verified ? 'Approved' : 'Pending Verify' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.restaurants.toggle-suspend', $resto) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold {{ $resto->owner->is_suspended ? 'bg-red-600 text-white' : 'border border-red-200 text-red-600 hover:bg-red-50' }}">
                                    {{ $resto->owner->is_suspended ? 'Suspended (Aktifkan)' : 'Suspend' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-extrabold text-slate-900">Manajemen & Verifikasi Mitra Kurir</h2>
            <div class="divide-y divide-slate-100">
                @foreach($couriers as $courier)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">{{ $courier->name }} ({{ $courier->is_online ? '🟢 Online' : '⚫ Offline' }})</p>
                            <p class="text-xs text-slate-500">
                                {{ $courier->email }} • Saldo: <strong>Rp {{ number_format($courier->wallet?->balance ?? 0, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <form method="POST" action="{{ route('admin.couriers.toggle-verify', $courier) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold {{ $courier->is_verified ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $courier->is_verified ? 'Approved' : 'Pending Verify' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.couriers.toggle-suspend', $courier) }}">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-bold {{ $courier->is_suspended ? 'bg-red-600 text-white' : 'border border-red-200 text-red-600 hover:bg-red-50' }}">
                                    {{ $courier->is_suspended ? 'Suspended (Aktifkan)' : 'Suspend' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- 6. Double-Entry Ledger Audit Log --}}
    <section class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 overflow-x-auto">
        <h2 class="font-extrabold text-slate-900">📒 Audit Ledger Keuangan Double-Entry Terbaru</h2>
        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto text-xs">
            @forelse($platformLedgers as $ledger)
                <div class="py-2 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-slate-800">
                            [{{ $ledger->wallet->system_key ?? ($ledger->wallet->user?->name . ' - ' . $ledger->wallet->user?->role) }}]
                            {{ $ledger->description }}
                        </p>
                        <p class="text-[11px] text-slate-400">{{ $ledger->journal_id }} • {{ $ledger->entry_type }} • {{ $ledger->created_at?->format('d M Y H:i:s') }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-extrabold {{ $ledger->direction === 'CREDIT' ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ $ledger->direction === 'CREDIT' ? '+' : '-' }}Rp {{ number_format($ledger->amount, 0, ',', '.') }}
                        </span>
                        <span class="block text-[11px] text-slate-400">Saldo Akhir: Rp {{ number_format($ledger->balance_after, 0, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <p class="text-slate-500">Belum ada catatan jurnal ledger.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    function adminRealtime(config) {
        return {
            sseConnected: false,
            totalOrders: config.stats.total_orders,
            activeOrdersCount: config.stats.active_orders,
            openDisputesCount: config.stats.open_disputes,
            escrowBalance: config.stats.escrow_balance,
            platformRevenue: config.stats.platform_revenue,
            formatRp(v) {
                return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
            },
            init() {
                if (typeof EventSource === 'undefined') return;
                const es = new EventSource(config.streamUrl);
                es.addEventListener('admin_update', (e) => {
                    this.sseConnected = true;
                    try {
                        const d = JSON.parse(e.data);
                        this.totalOrders = d.total_orders;
                        this.activeOrdersCount = d.active_orders_count;
                        this.openDisputesCount = d.open_disputes_count;
                        this.escrowBalance = d.escrow_balance;
                        this.platformRevenue = d.platform_revenue;
                    } catch {}
                });
                es.onerror = () => { this.sseConnected = false; };
            }
        };
    }
</script>
@endpush
