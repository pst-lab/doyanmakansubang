@extends('layouts.staff')

@section('title', 'Kasir Live POS — Doyanmakan.Sbg')

@php
    $kasirMenuData = [];
    foreach ($categories as $cat) {
        foreach ($cat->menuItems as $item) {
            $kasirMenuData[] = [
                'id' => $item->id,
                'category_id' => $cat->id,
                'category_name' => $cat->name,
                'name' => $item->name,
                'price' => $item->price,
                'has_takeaway_cup_fee' => (bool) $item->has_takeaway_cup_fee,
                'supports_spice_level' => (bool) $item->supports_spice_level,
                'variants' => $item->variants ?? [],
                'addons' => $item->addons ?? [],
                'is_available' => (bool) $item->is_available,
            ];
        }
    }
@endphp

@section('content')
<div class="p-4 sm:p-6 space-y-5">
    {{-- Top Bar & Real-Time Metrics --}}
    <div class="bg-white rounded-3xl border border-[#E2E4FB] p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="font-[Fraunces] text-2xl font-bold text-[#1E1B4B]">Kasir Live Command Center</h1>
                    <span id="kasir-sync-badge" class="px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold font-[JetBrains_Mono]">
                        LIVE · {{ $snapshot['server_time'] }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Pesanan pelanggan dari web langsung masuk otomatis beserta notifikasi bel.</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" id="sound-toggle-btn" onclick="toggleSoundAlert()"
                        class="px-3.5 py-2 rounded-xl border text-xs font-bold transition cursor-pointer">
                    Bel: Aktif
                </button>
                <button type="button" onclick="window.DoyanmakanSound.playNewOrderBell()"
                        class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    Tes Bel
                </button>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="p-3.5 rounded-2xl bg-amber-50/80 border border-amber-200">
                <div class="text-[11px] font-bold uppercase text-amber-800">Baru Masuk</div>
                <div id="kpi-pending" class="mt-1 font-[JetBrains_Mono] text-2xl font-extrabold text-amber-900">{{ $snapshot['stats']['pending'] }}</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-pink-50/80 border border-pink-200">
                <div class="text-[11px] font-bold uppercase text-pink-800">Sedang Dimasak</div>
                <div id="kpi-diproses" class="mt-1 font-[JetBrains_Mono] text-2xl font-extrabold text-pink-900">{{ $snapshot['stats']['diproses'] }}</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-emerald-50/80 border border-emerald-200">
                <div class="text-[11px] font-bold uppercase text-emerald-800">Siap Saji</div>
                <div id="kpi-siap" class="mt-1 font-[JetBrains_Mono] text-2xl font-extrabold text-emerald-900">{{ $snapshot['stats']['siap'] }}</div>
            </div>
            <div class="p-3.5 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB]">
                <div class="text-[11px] font-bold uppercase text-slate-500">Order Hari Ini</div>
                <div id="kpi-today-orders" class="mt-1 font-[JetBrains_Mono] text-2xl font-extrabold text-[#1E1B4B]">{{ $snapshot['stats']['today_orders'] }}</div>
            </div>
            <div class="col-span-2 sm:col-span-1 p-3.5 rounded-2xl bg-[#1E1B4B] text-white">
                <div class="text-[11px] font-bold uppercase text-slate-400">Omzet Lunas</div>
                <div id="kpi-today-revenue" class="mt-1 font-[JetBrains_Mono] text-xl font-extrabold text-[#F59E0B]">
                    Rp {{ number_format($snapshot['stats']['today_revenue'], 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- Navigation Sub-tabs --}}
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pt-1">
            <button type="button" onclick="switchKasirTab('queue')" data-ktab="queue"
                    class="ktab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#DB2777] text-white">
                Antrian Pesanan Live
            </button>
            <button type="button" onclick="switchKasirTab('walkin')" data-ktab="walkin"
                    class="ktab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#F9F8FF] border border-[#E2E4FB] text-slate-700">
                + Kasir Walk-In (POS)
            </button>
            <button type="button" onclick="switchKasirTab('tables')" data-ktab="tables"
                    class="ktab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#F9F8FF] border border-[#E2E4FB] text-slate-700">
                Denah Meja (12)
            </button>
            <button type="button" onclick="switchKasirTab('stock')" data-ktab="stock"
                    class="ktab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#F9F8FF] border border-[#E2E4FB] text-slate-700">
                Kontrol Stok Menu (<span id="sold-out-counter">{{ $snapshot['stats']['sold_out_count'] }}</span> Habis)
            </button>
        </div>
    </div>

    {{-- TAB 1: REAL-TIME ORDER QUEUE --}}
    <section id="tab-queue" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white rounded-2xl border border-[#E2E4FB] px-4 py-3">
            <div class="text-xs font-bold text-slate-600">Filter Antrian Dapur</div>
            <input id="queue-search-input" type="search" oninput="renderSnapshot(snapshot)"
                   placeholder="Cari kode (DM-1003), nama tamu, atau nomor meja..."
                   class="sm:w-80 px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-medium outline-none focus:border-[#DB2777]">
        </div>

        <div class="grid lg:grid-cols-3 gap-4 items-start">
            {{-- Column 1: Pending --}}
            <div class="bg-white rounded-3xl border border-amber-200/80 overflow-hidden shadow-xs">
                <div class="px-4 py-3 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-amber-900">1. Baru Masuk</span>
                    <span id="col-count-pending" class="font-[JetBrains_Mono] px-2 py-0.5 rounded-full bg-amber-200 text-amber-950 text-xs font-extrabold">0</span>
                </div>
                <div id="col-pending" class="p-3.5 space-y-3 min-h-[240px]"></div>
            </div>

            {{-- Column 2: Diproses --}}
            <div class="bg-white rounded-3xl border border-pink-200/80 overflow-hidden shadow-xs">
                <div class="px-4 py-3 bg-pink-50 border-b border-pink-200 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-pink-900">2. Sedang Dimasak</span>
                    <span id="col-count-diproses" class="font-[JetBrains_Mono] px-2 py-0.5 rounded-full bg-pink-200 text-pink-950 text-xs font-extrabold">0</span>
                </div>
                <div id="col-diproses" class="p-3.5 space-y-3 min-h-[240px]"></div>
            </div>

            {{-- Column 3: Siap --}}
            <div class="bg-white rounded-3xl border border-emerald-200/80 overflow-hidden shadow-xs">
                <div class="px-4 py-3 bg-emerald-50 border-b border-emerald-200 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-900">3. Siap Disajikan</span>
                    <span id="col-count-siap" class="font-[JetBrains_Mono] px-2 py-0.5 rounded-full bg-emerald-200 text-emerald-950 text-xs font-extrabold">0</span>
                </div>
                <div id="col-siap" class="p-3.5 space-y-3 min-h-[240px]"></div>
            </div>
        </div>

        {{-- Recent Completed Today --}}
        <div class="bg-white rounded-3xl border border-[#E2E4FB] p-5 shadow-xs">
            <h2 class="font-[Fraunces] text-lg font-bold text-[#1E1B4B] mb-3">Riwayat Selesai / Dibatalkan Hari Ini</h2>
            <div id="recent-completed-list" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
        </div>
    </section>

    {{-- TAB 2: WALK-IN QUICK POS --}}
    <section id="tab-walkin" class="hidden grid lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E2E4FB] p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Pilih Menu Walk-In</h2>
                <input id="pos-menu-search" type="search" oninput="renderPosCatalog()" placeholder="Cari cepat menu..."
                       class="px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-medium outline-none focus:border-[#DB2777] sm:w-56">
            </div>
            <div id="pos-catalog-grid" class="grid sm:grid-cols-2 gap-2.5 max-h-[580px] overflow-y-auto pr-1"></div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E2E4FB] p-5 space-y-4 sticky top-4">
            <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Struk Pesanan Kasir</h2>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Nama Pelanggan *</label>
                    <input id="pos-customer-name" type="text" placeholder="Pelanggan Walk-In"
                           class="w-full px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold outline-none focus:border-[#DB2777]">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Tipe Order</label>
                    <select id="pos-order-type" onchange="togglePosTableSelect(); renderPosCart();"
                            class="w-full px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold outline-none">
                        <option value="dine_in">Dine-In (Meja)</option>
                        <option value="take_away">Take Away (Bungkus)</option>
                    </select>
                </div>
            </div>

            <div id="pos-table-wrap">
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Pilih Meja</label>
                <select id="pos-table-number" class="w-full px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold outline-none">
                    @foreach($snapshot['tables'] as $t)
                        <option value="{{ $t['number'] }}">{{ $t['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div id="pos-cart-list" class="space-y-2 max-h-60 overflow-y-auto border-y border-slate-100 py-3"></div>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between font-bold text-sm text-[#1E1B4B]">
                    <span>Total Tagihan</span>
                    <span id="pos-total-display" class="font-[JetBrains_Mono] text-[#DB2777]">Rp 0</span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <select id="pos-payment-method" class="px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold">
                        <option value="tunai">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                    </select>
                    <input id="pos-cash-received" type="number" placeholder="Uang diterima (Tunai)"
                           class="px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-[JetBrains_Mono]">
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer pt-1">
                    <input id="pos-mark-paid" type="checkbox" checked class="rounded text-[#2563EB]">
                    <span>Langsung tandai LUNAS &amp; kirim ke dapur</span>
                </label>
            </div>

            <div id="pos-error" class="hidden p-2.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700"></div>

            <button type="button" onclick="submitPosWalkIn()"
                    class="w-full py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-extrabold transition cursor-pointer">
                Simpan &amp; Proses Order Walk-In
            </button>
        </div>
    </section>

    {{-- TAB 3: LIVE TABLE MAP --}}
    <section id="tab-tables" class="hidden bg-white rounded-3xl border border-[#E2E4FB] p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Denah Meja Real-Time</h2>
                <p class="text-xs text-slate-500">Meja terisi otomatis saat pesanan masuk dan bisa dikosongkan manual setelah tamu selesai.</p>
            </div>
        </div>
        <div id="tables-grid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3.5"></div>
    </section>

    {{-- TAB 4: QUICK STOCK TOGGLE --}}
    <section id="tab-stock" class="hidden bg-white rounded-3xl border border-[#E2E4FB] p-5 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Kontrol Ketersediaan Menu (Live)</h2>
                <p class="text-xs text-slate-500">Klik tombol untuk menandai Habis/Tersedia — halaman menu pelanggan langsung berubah otomatis.</p>
            </div>
            <input id="stock-search" type="search" oninput="renderStockControl()" placeholder="Cari nama menu..."
                   class="px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-medium outline-none sm:w-64">
        </div>
        <div id="stock-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
    </section>
</div>

{{-- Payment Modal --}}
<div id="payment-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white w-full max-w-md rounded-3xl p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#2563EB]">Konfirmasi Pembayaran</span>
                <h3 id="pay-modal-code" class="font-[JetBrains_Mono] text-xl font-extrabold text-[#1E1B4B]"></h3>
            </div>
            <button type="button" onclick="closePaymentModal()" class="w-8 h-8 rounded-lg bg-slate-100 font-bold text-slate-600 cursor-pointer">&times;</button>
        </div>

        <div class="p-4 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-600">Total Tagihan</span>
                <span id="pay-modal-total" class="font-[JetBrains_Mono] text-xl font-extrabold text-[#DB2777]">Rp 0</span>
            </div>
            <div class="pt-2 border-t border-[#E2E4FB] flex items-center justify-between gap-2">
                <div>
                    <div class="text-[11px] font-bold text-slate-500">Metode Bayar (Pilihan Pelanggan)</div>
                    <div class="text-[10px] text-slate-400">Terkunci sesuai pesanan masuk</div>
                </div>
                <span id="pay-method-locked-badge" class="px-3 py-1 rounded-xl bg-[#1E1B4B] text-white font-[JetBrains_Mono] text-xs font-extrabold uppercase">
                    TUNAI
                </span>
            </div>
        </div>

        <div id="pay-noncash-panel" class="hidden p-3.5 rounded-2xl bg-blue-50 border border-blue-200 text-xs text-blue-900 font-medium leading-relaxed">
            Pelanggan memilih pembayaran <strong id="pay-noncash-label" class="uppercase">QRIS</strong>. Pastikan dana atau bukti pembayaran sudah masuk sebelum menekan Konfirmasi Lunas.
        </div>

        <div id="pay-cash-panel" class="space-y-2.5">
            <label class="block text-xs font-bold text-slate-600">Uang Tunai Diterima</label>
            <input id="pay-cash-input" type="number" oninput="updatePayChange()"
                   class="w-full px-4 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono] text-sm font-bold outline-none focus:border-[#DB2777]">
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="setCashPreset('exact')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold cursor-pointer">Uang Pas</button>
                <button type="button" onclick="setCashPreset(50000)" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold cursor-pointer">50.000</button>
                <button type="button" onclick="setCashPreset(100000)" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold cursor-pointer">100.000</button>
            </div>
            <div class="flex justify-between text-xs font-bold pt-1">
                <span class="text-slate-500">Kembalian</span>
                <span id="pay-change-display" class="font-[JetBrains_Mono] text-emerald-700 text-sm">Rp 0</span>
            </div>
        </div>

        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
            <input id="pay-complete-check" type="checkbox" checked class="rounded text-[#2563EB]">
            <span>Tandai pesanan langsung Selesai (kosongkan meja)</span>
        </label>

        <div id="pay-modal-error" class="hidden p-2.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700"></div>

        <button type="button" onclick="submitPaymentConfirm()"
                class="w-full py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-extrabold transition cursor-pointer">
            Konfirmasi Lunas
        </button>
    </div>
</div>

<div id="kasir-toast" class="fixed bottom-5 right-5 z-50 space-y-2 pointer-events-none"></div>
@endsection

@push('scripts')
<script>
const INITIAL_SNAPSHOT = @json($snapshot);
const KASIR_MENU = @json($kasirMenuData);
const BASE_URL = {{ Js::from(rtrim(url('/'), '/')) }};
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

let snapshot = INITIAL_SNAPSHOT;
let menuAvailability = {};
KASIR_MENU.forEach(m => { menuAvailability[m.id] = m.is_available; });

let knownOrderIds = new Set((INITIAL_SNAPSHOT.active_orders || []).map(o => o.id));
let posCart = [];
let payModalOrder = null;
let payMethod = 'tunai';
let rt = null;

document.addEventListener('DOMContentLoaded', () => {
    renderSoundBtn();
    renderSnapshot(snapshot);
    renderPosCatalog();
    renderPosCart();
    renderStockControl();

    rt = new DoyanmakanRealtime({
        endpoint: '{{ route("kasir.realtime") }}',
        initialEventId: snapshot.latest_event_id || 0,
        intervalMs: 1300,
        onStatusChange: (status, serverTime) => {
            const badge = document.getElementById('kasir-sync-badge');
            if (status === 'connected') {
                badge.textContent = `LIVE · ${serverTime || ''}`;
                badge.className = 'px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold font-[JetBrains_Mono]';
            } else {
                badge.textContent = 'MENGHUBUNGKAN...';
                badge.className = 'px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-bold font-[JetBrains_Mono]';
            }
        },
        onSnapshot: (data) => {
            const incomingIds = new Set((data.active_orders || []).map(o => o.id));
            let hasNewOrder = false;
            (data.active_orders || []).forEach(o => {
                if (!knownOrderIds.has(o.id) && o.status === 'pending') {
                    hasNewOrder = true;
                }
            });
            knownOrderIds = incomingIds;

            if (hasNewOrder) {
                window.DoyanmakanSound.playNewOrderBell();
                kasirToast('Pesanan baru masuk dari pelanggan!');
            }

            if (data.menu_availability) {
                Object.entries(data.menu_availability).forEach(([k, v]) => {
                    menuAvailability[Number(k)] = Boolean(v);
                });
                renderStockControl();
                renderPosCatalog();
            }

            snapshot = data;
            renderSnapshot(snapshot);
        }
    }).start();
});

function toggleSoundAlert() {
    window.DoyanmakanSound.setEnabled(!window.DoyanmakanSound.enabled);
    renderSoundBtn();
}

function renderSoundBtn() {
    const btn = document.getElementById('sound-toggle-btn');
    if (window.DoyanmakanSound.enabled) {
        btn.textContent = 'Bel: Aktif';
        btn.className = 'px-3.5 py-2 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-800 text-xs font-bold transition cursor-pointer';
    } else {
        btn.textContent = 'Bel: Mati';
        btn.className = 'px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-600 text-xs font-bold transition cursor-pointer';
    }
}

function switchKasirTab(tab) {
    ['queue', 'walkin', 'tables', 'stock'].forEach(t => {
        document.getElementById(`tab-${t}`).classList.toggle('hidden', t !== tab);
    });
    document.querySelectorAll('.ktab-btn').forEach(btn => {
        const active = btn.dataset.ktab === tab;
        btn.className = active
            ? 'ktab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#DB2777] text-white'
            : 'ktab-btn px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#F9F8FF] border border-[#E2E4FB] text-slate-700';
    });
}

function renderSnapshot(data) {
    const stats = data.stats || {};
    document.getElementById('kpi-pending').textContent = stats.pending ?? 0;
    document.getElementById('kpi-diproses').textContent = stats.diproses ?? 0;
    document.getElementById('kpi-siap').textContent = stats.siap ?? 0;
    document.getElementById('kpi-today-orders').textContent = stats.today_orders ?? 0;
    document.getElementById('kpi-today-revenue').textContent = formatRupiah(stats.today_revenue ?? 0);
    document.getElementById('sold-out-counter').textContent = stats.sold_out_count ?? 0;

    const queueQuery = (document.getElementById('queue-search-input')?.value || '').trim().toLowerCase();
    const groups = { pending: [], diproses: [], siap: [] };
    (data.active_orders || []).forEach(o => {
        if (!groups[o.status]) return;
        if (queueQuery) {
            const hay = `${o.order_code} ${o.customer_name} ${o.table_number || ''}`.toLowerCase();
            if (!hay.includes(queueQuery)) return;
        }
        groups[o.status].push(o);
    });

    ['pending', 'diproses', 'siap'].forEach(col => {
        document.getElementById(`col-count-${col}`).textContent = groups[col].length;
        const container = document.getElementById(`col-${col}`);
        if (groups[col].length === 0) {
            container.innerHTML = `<div class="py-10 text-center text-xs text-slate-400 font-medium">Tidak ada pesanan di tahap ini</div>`;
        } else {
            container.innerHTML = groups[col].map(renderOrderCard).join('');
        }
    });

    const completedEl = document.getElementById('recent-completed-list');
    const completed = data.recent_completed || [];
    if (completed.length === 0) {
        completedEl.innerHTML = `<div class="text-xs text-slate-400">Belum ada pesanan selesai hari ini.</div>`;
    } else {
        completedEl.innerHTML = completed.map(o => `
            <div class="p-3.5 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-[JetBrains_Mono] text-xs font-extrabold">${escapeHtml(o.order_code)}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${o.status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'}">
                            ${escapeHtml(o.status_label)}
                        </span>
                    </div>
                    <div class="text-xs text-slate-600 truncate mt-0.5">${escapeHtml(o.customer_name)} &middot; ${formatRupiah(o.total_amount)}</div>
                </div>
                <a href="${BASE_URL}/kasir/orders/${o.id}/receipt" target="_blank"
                   class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-slate-700 hover:border-[#1E1B4B] shrink-0">
                    Struk
                </a>
            </div>
        `).join('');
    }

    renderTablesGrid(data.tables || []);
}

function formatMinutesAgo(iso) {
    if (!iso) return '';
    const mins = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
    return mins === 0 ? 'Baru saja' : `${mins} mnt`;
}

function renderOrderCard(o) {
    const locationLabel = o.order_type === 'dine_in'
        ? `Meja ${escapeHtml(o.table_number || '-')}`
        : 'Take Away';
    const ageMins = o.created_at ? Math.max(0, Math.floor((Date.now() - new Date(o.created_at).getTime()) / 60000)) : 0;
    const ageText = formatMinutesAgo(o.created_at);
    const ageClass = ageMins >= 12 ? 'bg-red-100 text-red-700' : (ageMins >= 6 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/70 text-slate-700');

    const itemsHtml = (o.items || []).map(item => {
        const meta = [
            item.variant_name,
            ...(item.addons || []).map(a => a.name),
            item.spice_level,
        ].filter(Boolean).join(' · ');

        return `
            <div class="py-1.5 border-b border-dashed border-slate-200 last:border-b-0 text-xs">
                <div class="flex justify-between gap-2 font-bold text-[#1E1B4B]">
                    <span><span class="font-[JetBrains_Mono] text-[#DB2777]">${item.quantity}x</span> ${escapeHtml(item.item_name)}</span>
                    <span class="font-[JetBrains_Mono] text-slate-600">${formatRupiah(item.subtotal)}</span>
                </div>
                ${meta ? `<div class="text-[11px] text-slate-500">${escapeHtml(meta)}</div>` : ''}
                ${item.notes ? `<div class="text-[11px] text-[#DB2777] italic">"${escapeHtml(item.notes)}"</div>` : ''}
            </div>
        `;
    }).join('');

    let primaryBtn = '';
    if (o.status === 'pending') {
        primaryBtn = `<button type="button" onclick="updateOrderStatus(${o.id}, 'diproses')" class="flex-1 py-2 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white text-xs font-bold cursor-pointer">Terima &amp; Masak</button>`;
    } else if (o.status === 'diproses') {
        primaryBtn = `<button type="button" onclick="updateOrderStatus(${o.id}, 'siap')" class="flex-1 py-2 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-bold cursor-pointer">Tandai Siap</button>`;
    } else if (o.status === 'siap') {
        primaryBtn = `<button type="button" onclick="updateOrderStatus(${o.id}, 'selesai')" class="flex-1 py-2 rounded-xl bg-[#1E1B4B] hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Selesaikan</button>`;
    }

    const payBtn = o.payment_status === 'unpaid'
        ? `<button type="button" onclick="openPaymentModal(${o.id})" class="px-3 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-extrabold cursor-pointer">Bayar</button>`
        : `<span class="px-2.5 py-2 rounded-xl bg-emerald-100 text-emerald-800 text-[11px] font-extrabold">LUNAS</span>`;

    return `
        <div class="p-3.5 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] space-y-2.5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-[JetBrains_Mono] text-sm font-extrabold text-[#1E1B4B]">${escapeHtml(o.order_code)}</span>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[10px] font-bold text-slate-700">${locationLabel}</span>
                        <span class="px-2 py-0.5 rounded-md ${o.source === 'customer_web' ? 'bg-blue-50 text-blue-700' : 'bg-slate-200 text-slate-700'} text-[10px] font-bold">
                            ${o.source === 'customer_web' ? 'Web' : 'POS'}
                        </span>
                        ${ageText ? `<span class="px-2 py-0.5 rounded-md ${ageClass} font-[JetBrains_Mono] text-[10px] font-bold">${ageText}</span>` : ''}
                    </div>
                    <div class="text-xs font-bold text-slate-800 mt-1">${escapeHtml(o.customer_name)} &middot; <span class="font-[JetBrains_Mono] text-slate-500">${escapeHtml(o.created_time || '')}</span></div>
                </div>
                <div class="text-right">
                    <div class="font-[JetBrains_Mono] text-sm font-extrabold text-[#DB2777]">${formatRupiah(o.total_amount)}</div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">${escapeHtml(o.payment_method)}</div>
                </div>
            </div>

            <div class="bg-white rounded-xl p-2.5 border border-slate-200/70">
                ${itemsHtml}
                ${o.notes ? `<div class="mt-1.5 pt-1.5 border-t border-slate-100 text-[11px] text-[#DB2777] font-semibold">Catatan: ${escapeHtml(o.notes)}</div>` : ''}
            </div>

            <div class="flex items-center gap-1.5">
                ${primaryBtn}
                ${payBtn}
                <a href="${BASE_URL}/kasir/orders/${o.id}/receipt" target="_blank" title="Cetak Struk"
                   class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:border-slate-400">
                    Struk
                </a>
                ${o.status === 'pending' ? `<button type="button" onclick="updateOrderStatus(${o.id}, 'dibatalkan')" class="px-2.5 py-2 rounded-xl bg-white border border-red-200 text-red-600 text-xs font-bold hover:bg-red-50 cursor-pointer">&times;</button>` : ''}
            </div>
        </div>
    `;
}

function renderTablesGrid(tables) {
    const posSelect = document.getElementById('pos-table-number');
    if (posSelect && tables.length > 0) {
        const currentVal = posSelect.value;
        posSelect.innerHTML = tables.map(t => {
            const label = `${t.label} (${t.status === 'occupied' ? 'Terisi' : 'Kosong'})`;
            return `<option value="${escapeHtml(t.number)}">${escapeHtml(label)}</option>`;
        }).join('');
        if (currentVal) posSelect.value = currentVal;
    }

    const grid = document.getElementById('tables-grid');
    grid.innerHTML = tables.map(t => {
        const occupied = t.status === 'occupied';
        const orderInfo = t.current_order
            ? `<div class="mt-2 pt-2 border-t border-amber-200/70 text-xs">
                    <div class="font-[JetBrains_Mono] font-extrabold text-amber-950">${escapeHtml(t.current_order.order_code)}</div>
                    <div class="text-amber-800 truncate">${escapeHtml(t.current_order.customer_name)}</div>
                    <div class="font-[JetBrains_Mono] font-bold text-[#DB2777] mt-0.5">${formatRupiah(t.current_order.total_amount)}</div>
               </div>`
            : `<div class="mt-2 text-xs text-emerald-700 font-semibold">Siap digunakan (${t.capacity} kursi)</div>`;

        return `
            <div class="p-4 rounded-2xl border ${occupied ? 'bg-amber-50 border-amber-300' : 'bg-[#F9F8FF] border-[#E2E4FB]'} flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="font-[JetBrains_Mono] text-base font-extrabold text-[#1E1B4B]">${escapeHtml(t.label)}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ${occupied ? 'bg-amber-200 text-amber-900' : 'bg-emerald-100 text-emerald-800'}">
                            ${occupied ? 'TERISI' : 'KOSONG'}
                        </span>
                    </div>
                    ${orderInfo}
                </div>
                <button type="button" onclick="toggleTableStatus(${t.id}, '${occupied ? 'available' : 'occupied'}')"
                        class="mt-3 w-full py-2 rounded-xl text-xs font-bold border transition cursor-pointer ${occupied ? 'bg-white border-amber-300 hover:bg-emerald-600 hover:text-white hover:border-emerald-600 text-amber-900' : 'bg-white border-slate-200 hover:border-amber-400 text-slate-700'}">
                    ${occupied ? 'Kosongkan Meja' : 'Tandai Terisi'}
                </button>
            </div>
        `;
    }).join('');
}

function renderStockControl() {
    const q = (document.getElementById('stock-search').value || '').toLowerCase().trim();
    const grid = document.getElementById('stock-grid');
    const items = KASIR_MENU.filter(m => !q || m.name.toLowerCase().includes(q) || m.category_name.toLowerCase().includes(q));

    grid.innerHTML = items.map(m => {
        const avail = menuAvailability[m.id] !== false;
        return `
            <div class="p-3.5 rounded-2xl border ${avail ? 'bg-[#F9F8FF] border-[#E2E4FB]' : 'bg-red-50/70 border-red-200'} flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[10px] font-bold uppercase text-slate-400">${escapeHtml(m.category_name)}</div>
                    <div class="text-xs font-bold text-[#1E1B4B] truncate">${escapeHtml(m.name)}</div>
                    <div class="font-[JetBrains_Mono] text-xs font-bold text-[#DB2777]">${formatRupiah(m.price)}</div>
                </div>
                <button type="button" onclick="toggleMenuStock(${m.id})"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold shrink-0 cursor-pointer transition ${avail ? 'bg-emerald-600 hover:bg-red-600 text-white' : 'bg-red-600 hover:bg-emerald-600 text-white'}">
                    ${avail ? 'Tersedia' : 'Habis'}
                </button>
            </div>
        `;
    }).join('');
}

async function updateOrderStatus(orderId, status) {
    if (status === 'dibatalkan' && !confirm('Batalkan pesanan ini?')) return;
    const res = await fetch(`${BASE_URL}/kasir/orders/${orderId}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ status }),
    });
    const data = await res.json();
    if (res.ok) {
        kasirToast(data.message);
        rt.broadcastPulse('order.updated');
        rt.pullNow();
    } else {
        kasirToast(data.message || 'Gagal memperbarui status.');
    }
}

async function toggleTableStatus(tableId, status) {
    const res = await fetch(`${BASE_URL}/kasir/tables/${tableId}`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ status }),
    });
    const data = await res.json();
    if (res.ok) {
        kasirToast(data.message);
        rt.broadcastPulse('table.updated');
        rt.pullNow();
    }
}

async function toggleMenuStock(menuId) {
    const res = await fetch(`${BASE_URL}/kasir/menu/${menuId}/toggle`, {
        method: 'PATCH',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
    });
    const data = await res.json();
    if (res.ok) {
        menuAvailability[menuId] = Boolean(data.menu_item.is_available);
        renderStockControl();
        renderPosCatalog();
        kasirToast(data.message);
        rt.broadcastPulse('menu.updated');
        rt.pullNow();
    }
}

/* Payment Modal Logic */
function openPaymentModal(orderId) {
    const order = (snapshot.active_orders || []).find(o => o.id === orderId);
    if (!order) return;
    payModalOrder = order;
    payMethod = order.payment_method || 'tunai';

    const labels = { tunai: 'TUNAI (BAYAR KASIR)', qris: 'QRIS', transfer: 'TRANSFER BANK' };
    document.getElementById('pay-modal-code').textContent = order.order_code;
    document.getElementById('pay-modal-total').textContent = formatRupiah(order.total_amount);
    document.getElementById('pay-method-locked-badge').textContent = labels[payMethod] || payMethod.toUpperCase();
    document.getElementById('pay-cash-input').value = order.total_amount;
    document.getElementById('pay-modal-error').classList.add('hidden');

    const isCash = payMethod === 'tunai';
    document.getElementById('pay-cash-panel').classList.toggle('hidden', !isCash);
    document.getElementById('pay-noncash-panel').classList.toggle('hidden', isCash);
    document.getElementById('pay-noncash-label').textContent = labels[payMethod] || payMethod.toUpperCase();
    updatePayChange();

    const modal = document.getElementById('payment-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closePaymentModal() {
    const modal = document.getElementById('payment-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function setCashPreset(val) {
    if (!payModalOrder) return;
    document.getElementById('pay-cash-input').value = val === 'exact' ? payModalOrder.total_amount : val;
    updatePayChange();
}

function updatePayChange() {
    if (!payModalOrder) return;
    const cash = Number(document.getElementById('pay-cash-input').value || 0);
    const change = Math.max(0, cash - payModalOrder.total_amount);
    document.getElementById('pay-change-display').textContent = formatRupiah(change);
}

async function submitPaymentConfirm() {
    if (!payModalOrder) return;
    const errEl = document.getElementById('pay-modal-error');
    errEl.classList.add('hidden');

    const res = await fetch(`${BASE_URL}/kasir/orders/${payModalOrder.id}/payment`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({
            cash_received: payMethod === 'tunai'
                ? Number(document.getElementById('pay-cash-input').value || payModalOrder.total_amount)
                : payModalOrder.total_amount,
            complete_order: document.getElementById('pay-complete-check').checked,
        }),
    });

    const data = await res.json();
    if (!res.ok) {
        errEl.textContent = data.message || 'Gagal konfirmasi pembayaran.';
        errEl.classList.remove('hidden');
        return;
    }

    closePaymentModal();
    kasirToast(data.message);
    rt.broadcastPulse('order.paid');
    rt.pullNow();
}

/* Walk-in POS Logic */
function renderPosCatalog() {
    const q = (document.getElementById('pos-menu-search').value || '').toLowerCase().trim();
    const grid = document.getElementById('pos-catalog-grid');
    const items = KASIR_MENU.filter(m => !q || m.name.toLowerCase().includes(q) || m.category_name.toLowerCase().includes(q));

    grid.innerHTML = items.map(m => {
        const avail = menuAvailability[m.id] !== false;
        return `
            <button type="button" onclick="addPosItem(${m.id})" ${avail ? '' : 'disabled'}
                    class="p-3 rounded-2xl border text-left transition ${avail ? 'bg-[#F9F8FF] border-[#E2E4FB] hover:border-[#DB2777] cursor-pointer' : 'bg-slate-100 border-slate-200 opacity-55 cursor-not-allowed'}">
                <div class="text-[10px] font-bold uppercase text-[#2563EB]">${escapeHtml(m.category_name)}</div>
                <div class="text-xs font-bold text-[#1E1B4B] mt-0.5">${escapeHtml(m.name)}</div>
                <div class="mt-1 flex items-center justify-between">
                    <span class="font-[JetBrains_Mono] text-xs font-extrabold text-[#DB2777]">${formatRupiah(m.price)}</span>
                    <span class="text-[10px] font-bold ${avail ? 'text-slate-500' : 'text-red-600'}">${avail ? '+ Tambah' : 'Habis'}</span>
                </div>
            </button>
        `;
    }).join('');
}

function addPosItem(menuId) {
    const m = KASIR_MENU.find(x => x.id === menuId);
    if (!m || menuAvailability[menuId] === false) return;

    const existing = posCart.find(c => c.menu_item_id === menuId);
    if (existing) {
        existing.quantity++;
    } else {
        posCart.push({
            menu_item_id: m.id,
            name: m.name,
            price: m.price,
            has_takeaway_cup_fee: m.has_takeaway_cup_fee,
            variant_name: (m.variants && m.variants[0]) ? m.variants[0].name : null,
            spice_level: m.supports_spice_level ? 'Level 2 (Sedang)' : null,
            quantity: 1,
        });
    }
    renderPosCart();
}

function togglePosTableSelect() {
    const type = document.getElementById('pos-order-type').value;
    document.getElementById('pos-table-wrap').classList.toggle('hidden', type !== 'dine_in');
}

function changePosQty(idx, delta) {
    posCart[idx].quantity += delta;
    if (posCart[idx].quantity <= 0) posCart.splice(idx, 1);
    renderPosCart();
}

function renderPosCart() {
    const list = document.getElementById('pos-cart-list');
    const type = document.getElementById('pos-order-type').value;

    if (posCart.length === 0) {
        list.innerHTML = `<div class="py-6 text-center text-xs text-slate-400">Klik menu di kiri untuk menambahkan item</div>`;
        document.getElementById('pos-total-display').textContent = 'Rp 0';
        return;
    }

    let total = 0;
    list.innerHTML = posCart.map((item, idx) => {
        const cup = (type === 'take_away' && item.has_takeaway_cup_fee) ? 3000 : 0;
        const line = (item.price + cup) * item.quantity;
        total += line;
        return `
            <div class="flex items-center justify-between gap-2 text-xs bg-[#F9F8FF] p-2.5 rounded-xl">
                <div class="min-w-0">
                    <div class="font-bold text-[#1E1B4B] truncate">${escapeHtml(item.name)}</div>
                    <div class="font-[JetBrains_Mono] text-[#DB2777] font-bold">${formatRupiah(line)}</div>
                </div>
                <div class="inline-flex items-center bg-white rounded-lg border border-slate-200 shrink-0">
                    <button type="button" onclick="changePosQty(${idx}, -1)" class="w-6 h-6 font-bold cursor-pointer">&minus;</button>
                    <span class="w-5 text-center font-[JetBrains_Mono] font-bold">${item.quantity}</span>
                    <button type="button" onclick="changePosQty(${idx}, 1)" class="w-6 h-6 font-bold cursor-pointer">+</button>
                </div>
            </div>
        `;
    }).join('');

    document.getElementById('pos-total-display').textContent = formatRupiah(total);
}

async function submitPosWalkIn() {
    const errEl = document.getElementById('pos-error');
    errEl.classList.add('hidden');
    if (posCart.length === 0) {
        errEl.textContent = 'Pilih minimal satu menu terlebih dahulu.';
        errEl.classList.remove('hidden');
        return;
    }

    const name = document.getElementById('pos-customer-name').value.trim() || 'Pelanggan Walk-In';
    const orderType = document.getElementById('pos-order-type').value;
    const tableNum = orderType === 'dine_in' ? document.getElementById('pos-table-number').value : null;
    const paymentMethod = document.getElementById('pos-payment-method').value;
    const cashReceived = document.getElementById('pos-cash-received').value;
    const markPaid = document.getElementById('pos-mark-paid').checked;

    const res = await fetch('{{ route("kasir.orders.store") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({
            customer_name: name,
            order_type: orderType,
            table_number: tableNum,
            payment_method: paymentMethod,
            mark_paid: markPaid,
            start_cooking: true,
            cash_received: cashReceived ? Number(cashReceived) : null,
            items: posCart.map(i => ({
                menu_item_id: i.menu_item_id,
                quantity: i.quantity,
                variant_name: i.variant_name,
                spice_level: i.spice_level,
            })),
        }),
    });

    const data = await res.json();
    if (!res.ok) {
        errEl.textContent = data.message || 'Gagal membuat order walk-in.';
        errEl.classList.remove('hidden');
        return;
    }

    posCart = [];
    document.getElementById('pos-customer-name').value = '';
    document.getElementById('pos-cash-received').value = '';
    renderPosCart();
    switchKasirTab('queue');
    kasirToast(data.message);
    rt.broadcastPulse('order.created');
    rt.pullNow();
}

function kasirToast(msg) {
    const box = document.getElementById('kasir-toast');
    const el = document.createElement('div');
    el.className = 'px-4 py-2.5 rounded-xl bg-[#1E1B4B] text-white text-xs font-bold shadow-xl border border-slate-700';
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(() => el.remove(), 3500);
}
</script>
@endpush
