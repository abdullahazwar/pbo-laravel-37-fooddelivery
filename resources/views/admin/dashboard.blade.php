@extends('layouts.app')

@section('title', 'Backoffice Admin — AntarRasa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
     x-data="adminDashboard()"
     x-init="init()">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-0.5">Selamat Datang {{ Auth::user()->name }}</h1>
        </div>
    </div>

    {{-- 2. Flexible Sales Analytics Chart (Daily / Weekly / Monthly + Click-to-Focus / Double-Click-All) --}}
    <section id="grafik-penjualan" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-extrabold text-slate-900">Grafik Penjualan Fleksibel</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold"
                          :class="focusedSection ? 'bg-slate-900 text-white' : 'bg-[#E8F5E9] text-gofood-green'"
                          x-text="focusedSection ? 'Fokus: ' + activeSectionMeta().label : 'Semua Grafik (4 Section)'">
                        Semua Grafik (4 Section)
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Klik salah satu section di bawah untuk fokus pada grafiknya. Klik lagi (atau 2x klik) untuk menampilkan semua grafik sekaligus.
                </p>
            </div>

            {{-- Flexible Period & Window Controls --}}
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-full bg-slate-100 p-1 border border-slate-200" role="group" aria-label="Rentang Grafik Penjualan">
                    <button type="button"
                            @click="selectPeriod('daily')"
                            :class="period === 'daily' ? 'bg-gofood-green text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer">
                        Per Hari
                    </button>
                    <button type="button"
                            @click="selectPeriod('weekly')"
                            :class="period === 'weekly' ? 'bg-gofood-green text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer">
                        Per Minggu
                    </button>
                    <button type="button"
                            @click="selectPeriod('monthly')"
                            :class="period === 'monthly' ? 'bg-gofood-green text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-extrabold transition cursor-pointer">
                        Per Bulan
                    </button>
                </div>

                {{-- Flexible Window Selector --}}
                <select x-model.number="selectedWindow"
                        @change="loadWindow()"
                        aria-label="Jumlah Periode Grafik"
                        class="rounded-full border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 focus:border-gofood-green focus:outline-none">
                    <template x-for="opt in windowOptions()" :key="opt.value">
                        <option :value="opt.value" x-text="opt.label"></option>
                    </template>
                </select>

                <button type="button"
                        x-show="focusedSection !== null"
                        x-cloak
                        @click="resetFocus()"
                        class="px-3.5 py-1.5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-xs font-extrabold text-slate-700 transition cursor-pointer">
                    ↺ Tampilkan Semua
                </button>
            </div>
        </div>

        {{-- Clickable Section Cards (Hover = glowing border + hint, Single click = Focus section, 2nd click / double-click = Show all) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <template x-for="section in sections" :key="section.key">
                <button type="button"
                        @click="toggleSection(section.key)"
                        @mouseenter="hoveredSection = section.key"
                        @mouseleave="hoveredSection = null"
                        :aria-pressed="focusedSection === section.key"
                        :class="{
                            'opacity-55 hover:opacity-100': focusedSection !== null && focusedSection !== section.key
                        }"
                        :style="(focusedSection === section.key || hoveredSection === section.key)
                            ? `border-color: ${section.color}; background-color: ${focusedSection === section.key ? section.softBg : '#FFFFFF'}; box-shadow: 0 0 0 3px ${section.color}28, 0 8px 20px -6px ${section.color}38;`
                            : ''"
                        class="group text-left rounded-xl border-2 border-slate-200 bg-white p-4 transition-[border-color,box-shadow,background-color,opacity] duration-200 cursor-pointer relative">
                    <div class="flex items-center justify-between gap-2 min-h-6">
                        <span class="flex items-center gap-2 text-xs font-bold text-slate-600 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="`background-color: ${section.color}`"></span>
                            <span class="truncate" x-text="section.label"></span>
                        </span>
                        <span x-show="focusedSection === section.key"
                              x-cloak
                              class="px-2 py-0.5 rounded-full text-[10px] leading-4 font-extrabold text-white shrink-0"
                              :style="`background-color: ${section.color}`"
                              x-text="hoveredSection === section.key ? 'Klik: Lihat Semua' : 'Fokus'">
                        </span>
                        <span x-show="focusedSection !== section.key && hoveredSection === section.key"
                              x-cloak
                              class="px-2 py-0.5 rounded-full text-[10px] leading-4 font-extrabold shrink-0"
                              :style="`background-color: ${section.softBg}; color: ${section.color}; border: 1px solid ${section.color}40;`">
                            Klik untuk fokus
                        </span>
                    </div>
                    <p class="text-lg font-extrabold text-slate-900 mt-1.5"
                       x-text="formatRp(currentDataset().summary?.[section.key]?.total ?? 0)"></p>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Rata-rata: <span class="font-bold text-slate-700" x-text="formatRp(currentDataset().summary?.[section.key]?.average ?? 0)"></span>
                    </p>
                </button>
            </template>
        </div>

        {{-- Focused Section Detail Banner (Visible only when a single section is focused) --}}
        <div x-show="focusedSection !== null"
             x-cloak
             class="rounded-xl border p-4 flex flex-wrap items-center justify-between gap-4"
             :style="`border-color: ${activeSectionMeta().color}40; background-color: ${activeSectionMeta().softBg}`">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide" :style="`color: ${activeSectionMeta().color}`">
                    Tampilan Fokus Section
                </p>
                <p class="text-sm font-extrabold text-slate-900 mt-0.5" x-text="`${activeSectionMeta().label} — ${currentDataset().period_label}`"></p>
                <p class="text-xs text-slate-600 mt-0.5" x-text="activeSectionMeta().description"></p>
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <div>
                    <span class="block text-slate-500">Total Periode</span>
                    <span class="font-extrabold text-slate-900" x-text="formatRp(currentDataset().summary?.[focusedSection]?.total ?? 0)"></span>
                </div>
                <div>
                    <span class="block text-slate-500">Tertinggi</span>
                    <span class="font-extrabold text-slate-900" x-text="formatRp(currentDataset().summary?.[focusedSection]?.peak ?? 0)"></span>
                </div>
                <div>
                    <span class="block text-slate-500">Order Selesai</span>
                    <span class="font-extrabold text-slate-900" x-text="`${currentDataset().total_completed_orders ?? 0} order`"></span>
                </div>
            </div>
        </div>

        {{-- Interactive Responsive SVG Chart Container (Rendered in proper SVG namespace via x-html) --}}
        <div class="relative rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3 sm:p-4"
             @dblclick="resetFocus()"
             @mouseleave="hoveredIndex = null">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-xs">
                <span class="font-bold text-slate-700" x-text="currentDataset().period_label"></span>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                    <span x-show="loadingChart" x-cloak class="font-bold text-gofood-green">Memuat data...</span>
                    <span>Order Selesai: <strong class="text-slate-800" x-text="currentDataset().total_completed_orders ?? 0"></strong></span>
                    <span class="hidden sm:inline text-slate-400">• 2x klik grafik untuk lihat semua</span>
                </div>
            </div>

            <div class="relative w-full overflow-x-auto">
                <div class="w-full min-w-140"
                    @mousemove="onChartPointer($event)"
                    @click="onChartPointer($event)"
                    x-html="renderChartSvg()"></div>

                {{-- Hover / Tap Tooltip Card --}}
                <div x-show="hoveredIndex !== null && chartPoints()[hoveredIndex]"
                    x-cloak
                    class="mt-2 sm:mt-0 sm:absolute sm:top-2 sm:right-3 rounded-xl bg-slate-900/95 text-white px-3.5 py-2.5 text-xs shadow-lg min-w-56 space-y-1.5 pointer-events-none">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-700 pb-1">
                        <span class="font-extrabold" x-text="chartPoints()[hoveredIndex]?.full_label"></span>
                        <span class="text-[11px] text-emerald-300 font-bold"
                            x-text="`${chartPoints()[hoveredIndex]?.orders_count ?? 0} selesai`"></span>
                    </div>
                    <template x-for="section in visibleSections()" :key="'tip-' + section.key">
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex items-center gap-1.5 text-slate-300">
                                <span class="w-2 h-2 rounded-full" :style="`background-color: ${section.color}`"></span>
                                <span x-text="section.label"></span>
                            </span>
                            <span class="font-extrabold" x-text="formatRp(chartPoints()[hoveredIndex]?.[section.key] ?? 0)"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Empty Period Info Notice --}}
            <div x-show="(currentDataset().total_completed_orders ?? 0) === 0"
                 x-cloak
                 class="mt-2 rounded-xl bg-white/90 border border-slate-200 px-3 py-2 text-[11px] text-slate-600 flex items-center justify-between gap-2">
                <span>Belum ada pesanan berstatus <strong>Selesai</strong> pada rentang ini. Grafik otomatis terisi saat pesanan selesai.</span>
            </div>

            {{-- Interactive Legend Strip --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 mt-3 border-t border-slate-200/80 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <template x-for="section in sections" :key="'leg-' + section.key">
                        <button type="button"
                                @click="toggleSection(section.key)"
                                :class="focusedSection === null || focusedSection === section.key ? 'bg-white border-slate-200 text-slate-800 shadow-2xs' : 'bg-slate-100 border-transparent text-slate-400'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-bold transition cursor-pointer">
                            <span class="w-2.5 h-2.5 rounded-full" :style="`background-color: ${section.color}`"></span>
                            <span x-text="section.label"></span>
                        </button>
                    </template>
                </div>
                <span class="text-[11px] text-slate-500">
                    Data diambil dari pesanan berstatus <strong>Selesai (COMPLETED)</strong>.
                </span>
            </div>
        </div>
    </section>

    {{-- 3. Double-Entry Ledger Audit Log (Retained on Dashboard) --}}
    <section id="ledger-keuangan" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-extrabold text-slate-900">📒 Audit Ledger Keuangan Double-Entry Terbaru</h2>
                <p class="text-xs text-slate-500">Catatan mutasi Escrow, Settlement Mitra, Komisi Platform, dan Refund secara kronologis.</p>
            </div>
        </div>
        <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto text-xs">
            @forelse($platformLedgers as $ledger)
                <div class="py-2.5 flex items-center justify-between gap-3">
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
                <p class="text-slate-500 py-4 text-center">Belum ada catatan jurnal ledger.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection

@push('scripts')
@php
    $adminDashboardConfig = [
        'streamUrl' => route('admin.stream'),
        'analyticsUrl' => route('admin.analytics'),
        'stats' => $stats,
        'salesAnalytics' => $salesAnalytics,
    ];
@endphp
<script>
    window.__ADMIN_DASHBOARD_CONFIG__ = @json($adminDashboardConfig);

    function adminDashboard() {
        const config = window.__ADMIN_DASHBOARD_CONFIG__ || {};
        const initialStats = config.stats || {};

        return {
            sseConnected: false,
            totalOrders: initialStats.total_orders ?? 0,
            activeOrdersCount: initialStats.active_orders ?? 0,
            openDisputesCount: initialStats.open_disputes ?? 0,
            escrowBalance: initialStats.escrow_balance ?? 0,
            platformRevenue: initialStats.platform_revenue ?? 0,

            // Flexible Sales Chart State
            period: 'daily',
            selectedWindow: 7,
            focusedSection: null,
            hoveredSection: null,
            hoveredIndex: null,
            loadingChart: false,
            datasets: config.salesAnalytics || {},
            plotLeft: 82,
            plotRight: 812,
            plotTop: 26,
            plotBottom: 260,

            sections: [
                {
                    key: 'total_sales',
                    label: 'Total Penjualan (GMV)',
                    description: 'Total nilai transaksi pesanan selesai termasuk menu, ongkir, biaya layanan, tip, dikurangi promo.',
                    color: '#00880D',
                    softBg: '#F2FBF3',
                },
                {
                    key: 'merchant_sales',
                    label: 'Penjualan Restoran',
                    description: 'Total subtotal menu yang terjual di seluruh mitra restoran.',
                    color: '#F97316',
                    softBg: '#FFF7ED',
                },
                {
                    key: 'delivery_sales',
                    label: 'Ongkir & Tip Kurir',
                    description: 'Akumulasi biaya pengiriman dan tip pelanggan untuk mitra kurir.',
                    color: '#7C3AED',
                    softBg: '#F5F3FF',
                },
                {
                    key: 'platform_revenue',
                    label: 'Pendapatan Platform',
                    description: 'Komisi restoran + komisi kurir + biaya layanan dikurangi subsidi voucher promo.',
                    color: '#2563EB',
                    softBg: '#EFF6FF',
                },
            ],

            init() {
                if (typeof EventSource === 'undefined' || !config.streamUrl) return;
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
            },

            escapeXml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            },

            formatRp(v) {
                return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
            },

            formatShortRp(v) {
                const n = Number(v || 0);
                if (n >= 1000000) return 'Rp ' + (n / 1000000).toFixed(1).replace('.0', '') + 'jt';
                if (n >= 1000) return 'Rp ' + Math.round(n / 1000) + 'rb';
                return 'Rp ' + n;
            },

            windowOptions() {
                if (this.period === 'weekly') {
                    return [
                        { value: 4, label: '4 Minggu Terakhir' },
                        { value: 8, label: '8 Minggu Terakhir' },
                        { value: 12, label: '12 Minggu Terakhir' },
                    ];
                }
                if (this.period === 'monthly') {
                    return [
                        { value: 6, label: '6 Bulan Terakhir' },
                        { value: 12, label: '12 Bulan Terakhir' },
                    ];
                }
                return [
                    { value: 7, label: '7 Hari Terakhir' },
                    { value: 14, label: '14 Hari Terakhir' },
                    { value: 30, label: '30 Hari Terakhir' },
                ];
            },

            selectPeriod(nextPeriod) {
                this.period = nextPeriod;
                this.hoveredIndex = null;
                const defaultWin = nextPeriod === 'weekly' ? 8 : (nextPeriod === 'monthly' ? 6 : 7);
                this.selectedWindow = this.datasets[nextPeriod]?.window || defaultWin;
            },

            async loadWindow() {
                this.loadingChart = true;
                this.hoveredIndex = null;
                try {
                    const url = `${config.analyticsUrl}?period=${encodeURIComponent(this.period)}&window=${encodeURIComponent(this.selectedWindow)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        this.datasets[this.period] = await res.json();
                    }
                } catch {}
                this.loadingChart = false;
            },

            toggleSection(sectionKey) {
                this.focusedSection = this.focusedSection === sectionKey ? null : sectionKey;
            },

            resetFocus() {
                this.focusedSection = null;
            },

            onChartPointer(event) {
                const hit = event.target?.closest?.('[data-chart-idx]');
                if (!hit) return;
                const idx = Number(hit.getAttribute('data-chart-idx'));
                if (Number.isInteger(idx) && idx >= 0 && idx < this.chartPoints().length && this.hoveredIndex !== idx) {
                    this.hoveredIndex = idx;
                }
            },

            currentDataset() {
                return this.datasets[this.period] || { points: [], summary: {}, period_label: '', total_completed_orders: 0 };
            },

            chartPoints() {
                return this.currentDataset().points || [];
            },

            visibleSections() {
                if (!this.focusedSection) return this.sections;
                return this.sections.filter((s) => s.key === this.focusedSection);
            },

            activeSectionMeta() {
                return this.sections.find((s) => s.key === this.focusedSection) || this.sections[0];
            },

            maxChartValue() {
                const pts = this.chartPoints();
                const visible = this.visibleSections();
                let maxVal = 0;
                for (const pt of pts) {
                    for (const sec of visible) {
                        const val = Number(pt[sec.key] || 0);
                        if (val > maxVal) maxVal = val;
                    }
                }
                if (maxVal <= 0) return 100000;
                const magnitude = Math.pow(10, Math.floor(Math.log10(maxVal)));
                return Math.ceil((maxVal * 1.15) / magnitude) * magnitude;
            },

            yTicks() {
                const max = this.maxChartValue();
                const steps = 4;
                const ticks = [];
                for (let i = 0; i <= steps; i++) {
                    const val = Math.round((max / steps) * i);
                    ticks.push({ value: val, y: this.yFor(val) });
                }
                return ticks;
            },

            xFor(index) {
                const count = this.chartPoints().length;
                if (count <= 1) return (this.plotLeft + this.plotRight) / 2;
                const span = this.plotRight - this.plotLeft;
                return this.plotLeft + (span * index) / (count - 1);
            },

            yFor(value) {
                const max = this.maxChartValue();
                const ratio = Math.max(0, Math.min(1, Number(value || 0) / max));
                return this.plotBottom - ratio * (this.plotBottom - this.plotTop);
            },

            shouldShowXLabel(idx) {
                const count = this.chartPoints().length;
                if (count <= 10) return true;
                if (count <= 15) return idx % 2 === 0 || idx === count - 1;
                return idx % 5 === 0 || idx === count - 1;
            },

            renderChartSvg() {
                const pts = this.chartPoints();
                const visible = this.visibleSections();
                const ticks = this.yTicks();
                const count = pts.length;
                const span = this.plotRight - this.plotLeft;

                const defs = this.sections.map((s) => `
                    <linearGradient id="admin-grad-${s.key}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="${s.color}" stop-opacity="${this.focusedSection ? '0.28' : '0.16'}"></stop>
                        <stop offset="100%" stop-color="${s.color}" stop-opacity="0.01"></stop>
                    </linearGradient>
                `).join('');

                const gridLines = ticks.map((tick, idx) => `
                    <line x1="${this.plotLeft}" x2="${this.plotRight}" y1="${tick.y.toFixed(1)}" y2="${tick.y.toFixed(1)}"
                          stroke="${idx === 0 ? '#CBD5E1' : '#E2E8F0'}"
                          ${idx === 0 ? '' : 'stroke-dasharray="4 4"'}
                          stroke-width="${idx === 0 ? '1.3' : '1'}"></line>
                    <text x="${this.plotLeft - 10}" y="${(tick.y + 4).toFixed(1)}"
                          text-anchor="end" fill="#64748B" font-size="11" font-weight="600">${this.escapeXml(this.formatShortRp(tick.value))}</text>
                `).join('');

                let barsMarkup = '';
                if (count > 0) {
                    if (this.focusedSection) {
                        const sec = this.activeSectionMeta();
                        const barW = Math.min(38, Math.max(10, (span / Math.max(1, count)) * 0.44));
                        barsMarkup = pts.map((pt, idx) => {
                            const val = Number(pt[sec.key] || 0);
                            const y = this.yFor(val);
                            const h = Math.max(val > 0 ? 4 : 2, this.plotBottom - y);
                            const opacity = this.hoveredIndex === idx ? '0.32' : '0.16';
                            return `<rect x="${(this.xFor(idx) - barW / 2).toFixed(1)}" y="${(this.plotBottom - h).toFixed(1)}" width="${barW.toFixed(1)}" height="${h.toFixed(1)}" rx="6" fill="${sec.color}" fill-opacity="${opacity}"></rect>`;
                        }).join('');
                    } else if (count <= 14) {
                        const groupW = Math.min(44, Math.max(16, (span / Math.max(1, count)) * 0.48));
                        const subW = Math.max(3, (groupW - 6) / visible.length);
                        barsMarkup = pts.map((pt, idx) => {
                            const centerX = this.xFor(idx);
                            const startX = centerX - groupW / 2;
                            return visible.map((sec, sIdx) => {
                                const val = Number(pt[sec.key] || 0);
                                if (val <= 0) return '';
                                const y = this.yFor(val);
                                const h = Math.max(3, this.plotBottom - y);
                                const x = startX + sIdx * (subW + 2);
                                const opacity = this.hoveredIndex === idx ? '0.28' : '0.14';
                                return `<rect x="${x.toFixed(1)}" y="${(this.plotBottom - h).toFixed(1)}" width="${subW.toFixed(1)}" height="${h.toFixed(1)}" rx="3" fill="${sec.color}" fill-opacity="${opacity}"></rect>`;
                            }).join('');
                        }).join('');
                    }
                }

                const seriesMarkup = count === 0 ? '' : visible.map((sec) => {
                    const isHoverDimmed = this.focusedSection === null && this.hoveredSection !== null && this.hoveredSection !== sec.key;
                    const isHoverHighlighted = this.focusedSection === null && this.hoveredSection === sec.key;
                    const lineCmds = pts.map((pt, idx) => `${idx === 0 ? 'M' : 'L'} ${this.xFor(idx).toFixed(1)} ${this.yFor(pt[sec.key]).toFixed(1)}`).join(' ');
                    const firstX = this.xFor(0).toFixed(1);
                    const lastX = this.xFor(count - 1).toFixed(1);
                    const areaCmds = `${lineCmds} L ${lastX} ${this.plotBottom} L ${firstX} ${this.plotBottom} Z`;
                    const strokeW = (this.focusedSection || isHoverHighlighted) ? '3.2' : '2.4';
                    const groupOpacity = isHoverDimmed ? '0.22' : '1';

                    const dots = pts.map((pt, idx) => {
                        const cx = this.xFor(idx).toFixed(1);
                        const cy = this.yFor(pt[sec.key]).toFixed(1);
                        const r = this.hoveredIndex === idx ? '6' : ((this.focusedSection || isHoverHighlighted) ? '4.8' : '3.6');
                        let label = '';
                        if ((this.focusedSection === sec.key || isHoverHighlighted) && Number(pt[sec.key] || 0) > 0 && count <= 14) {
                            const ly = Math.max(16, this.yFor(pt[sec.key]) - 11).toFixed(1);
                            label = `<text x="${cx}" y="${ly}" text-anchor="middle" fill="${sec.color}" font-size="10.5" font-weight="700">${this.escapeXml(this.formatShortRp(pt[sec.key]))}</text>`;
                        }
                        return `<circle cx="${cx}" cy="${cy}" r="${r}" fill="#FFFFFF" stroke="${sec.color}" stroke-width="2.5"></circle>${label}`;
                    }).join('');

                    return `
                        <g opacity="${groupOpacity}">
                            <path d="${areaCmds}" fill="url(#admin-grad-${sec.key})"></path>
                            <path d="${lineCmds}" fill="none" stroke="${sec.color}" stroke-width="${strokeW}" stroke-linecap="round" stroke-linejoin="round"></path>
                            ${dots}
                        </g>
                    `;
                }).join('');

                let hoverGuide = '';
                if (this.hoveredIndex !== null && pts[this.hoveredIndex]) {
                    const hx = this.xFor(this.hoveredIndex).toFixed(1);
                    hoverGuide = `<line x1="${hx}" x2="${hx}" y1="${this.plotTop}" y2="${this.plotBottom}" stroke="#94A3B8" stroke-dasharray="3 3" stroke-width="1.2"></line>`;
                }

                const xLabels = pts.map((pt, idx) => {
                    if (!this.shouldShowXLabel(idx)) return '';
                    const isHover = this.hoveredIndex === idx;
                    return `<text x="${this.xFor(idx).toFixed(1)}" y="290" text-anchor="middle" fill="${isHover ? '#0F172A' : '#64748B'}" font-weight="${isHover ? '800' : '600'}" font-size="11">${this.escapeXml(pt.label)}</text>`;
                }).join('');

                const hitW = count > 1 ? span / (count - 1) : span;
                const hitZones = pts.map((pt, idx) => {
                    const hx = Math.max(this.plotLeft - hitW / 2, this.xFor(idx) - hitW / 2);
                    return `<rect data-chart-idx="${idx}" x="${hx.toFixed(1)}" y="${this.plotTop}" width="${hitW.toFixed(1)}" height="${this.plotBottom - this.plotTop}" fill="transparent" style="cursor: pointer;"></rect>`;
                }).join('');

                return `
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 840 306" class="w-full h-72 select-none" role="img" aria-label="Grafik Penjualan Admin">
                        <defs>${defs}</defs>
                        ${gridLines}
                        ${hoverGuide}
                        ${barsMarkup}
                        ${seriesMarkup}
                        ${xLabels}
                        ${hitZones}
                    </svg>
                `;
            }
        };
    }
</script>
@endpush
