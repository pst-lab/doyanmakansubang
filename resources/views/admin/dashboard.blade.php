@extends('layouts.staff')

@section('title', 'Admin Live Dashboard — Doyanmakan.Sbg')

@section('content')
<div class="p-4 sm:p-6 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-[Fraunces] text-2xl sm:text-3xl font-bold text-[#1E1B4B]">Admin Live Analytics Studio</h1>
            <p class="text-sm font-bold text-[#DB2777] mt-1">
                <time datetime="{{ now()->toDateString() }}">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</time>
            </p>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Pantauan omzet, menu terlaris, dan aktivitas dapur secara real-time.</p>
        </div>
        <div class="flex items-center gap-2">
            <span id="admin-live-clock" class="px-3 py-1.5 rounded-xl bg-white border border-[#E2E4FB] font-[JetBrains_Mono] text-xs font-bold text-emerald-700">
                LIVE · {{ $snapshot['server_time'] }}
            </span>
            <a href="{{ route('admin.orders.export') }}" class="px-4 py-2 rounded-xl bg-[#1E1B4B] hover:bg-[#DB2777] text-white text-xs font-bold transition">
                Export CSV Hari Ini
            </a>
        </div>
    </div>

    {{-- Live KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-3xl bg-[#1E1B4B] text-white shadow-sm">
            <div class="text-xs font-semibold text-slate-400">Omzet Lunas Hari Ini</div>
            <div id="kpi-revenue" class="mt-2 font-[JetBrains_Mono] text-2xl sm:text-3xl font-extrabold text-[#F59E0B]">
                Rp {{ number_format($snapshot['kpis']['today_revenue'], 0, ',', '.') }}
            </div>
            <div class="mt-2 text-[11px] text-emerald-300 font-semibold">Auto-update dari transaksi Kasir</div>
        </div>

        <div class="p-5 rounded-3xl bg-white border border-[#E2E4FB] shadow-2xs">
            <div class="text-xs font-semibold text-slate-500">Total Order Hari Ini</div>
            <div id="kpi-orders" class="mt-2 font-[JetBrains_Mono] text-2xl sm:text-3xl font-extrabold text-[#1E1B4B]">
                {{ $snapshot['kpis']['today_orders'] }}
            </div>
            <div class="mt-2 text-[11px] text-slate-400">Tidak termasuk order dibatalkan</div>
        </div>

        <div class="p-5 rounded-3xl bg-white border border-[#E2E4FB] shadow-2xs">
            <div class="text-xs font-semibold text-slate-500">Rata-rata Per Order</div>
            <div id="kpi-avg" class="mt-2 font-[JetBrains_Mono] text-2xl sm:text-3xl font-extrabold text-[#2563EB]">
                Rp {{ number_format($snapshot['kpis']['avg_ticket'], 0, ',', '.') }}
            </div>
            <div class="mt-2 text-[11px] text-slate-400">Nilai transaksi lunas</div>
        </div>

        <div class="p-5 rounded-3xl bg-white border border-[#E2E4FB] shadow-2xs">
            <div class="text-xs font-semibold text-slate-500">Antrian Dapur / Stok</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="kpi-kitchen" class="font-[JetBrains_Mono] text-2xl sm:text-3xl font-extrabold text-[#DB2777]">
                    {{ $snapshot['kpis']['active_kitchen'] }}
                </span>
                <span class="text-xs text-slate-500 font-semibold">aktif</span>
            </div>
            <div id="kpi-menus" class="mt-2 text-[11px] text-slate-500 font-semibold">
                {{ $snapshot['kpis']['available_menus'] }}/{{ $snapshot['kpis']['total_menus'] }} menu tersedia
            </div>
        </div>
    </div>

    {{-- Charts & Top Items --}}
    <div class="grid lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E2E4FB] p-6 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Pendapatan per Kategori Hari Ini</h2>
                <span class="text-xs font-semibold text-slate-400">Real-Time</span>
            </div>
            <div id="category-bars" class="space-y-3.5"></div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E2E4FB] p-6 shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Menu Terlaris Hari Ini</h2>
                <a href="{{ route('admin.menu') }}" class="text-xs font-bold text-[#DB2777] hover:underline">Kelola Menu &rarr;</a>
            </div>
            <div id="top-items-list" class="space-y-2.5"></div>
        </div>
    </div>

    {{-- Live Recent Orders Stream --}}
    <div class="bg-white rounded-3xl border border-[#E2E4FB] p-6 shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Aliran Transaksi Terbaru</h2>
            <a href="{{ route('admin.orders') }}" class="text-xs font-bold text-[#2563EB] hover:underline">Lihat Semua Laporan &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 pr-4">Kode</th>
                        <th class="py-2.5 pr-4">Pelanggan</th>
                        <th class="py-2.5 pr-4">Tipe</th>
                        <th class="py-2.5 pr-4">Status Dapur</th>
                        <th class="py-2.5 pr-4">Pembayaran</th>
                        <th class="py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody id="admin-live-orders" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const INITIAL_ADMIN_SNAPSHOT = @json($snapshot);

document.addEventListener('DOMContentLoaded', () => {
    renderAdminSnapshot(INITIAL_ADMIN_SNAPSHOT);

    new DoyanmakanRealtime({
        endpoint: '{{ route("admin.realtime") }}',
        initialEventId: INITIAL_ADMIN_SNAPSHOT.latest_event_id || 0,
        intervalMs: 1500,
        onStatusChange: (status, serverTime) => {
            const clock = document.getElementById('admin-live-clock');
            clock.textContent = status === 'connected' ? `LIVE · ${serverTime || ''}` : 'RECONNECTING...';
        },
        onSnapshot: (data) => renderAdminSnapshot(data),
    }).start();
});

function renderAdminSnapshot(data) {
    const k = data.kpis || {};
    document.getElementById('kpi-revenue').textContent = formatRupiah(k.today_revenue ?? 0);
    document.getElementById('kpi-orders').textContent = k.today_orders ?? 0;
    document.getElementById('kpi-avg').textContent = formatRupiah(k.avg_ticket ?? 0);
    document.getElementById('kpi-kitchen').textContent = k.active_kitchen ?? 0;
    document.getElementById('kpi-menus').textContent = `${k.available_menus ?? 0}/${k.total_menus ?? 0} menu tersedia`;

    const catEl = document.getElementById('category-bars');
    const cats = data.category_revenue || [];
    if (cats.length === 0) {
        catEl.innerHTML = `<div class="py-8 text-center text-xs text-slate-400">Belum ada transaksi kategori hari ini.</div>`;
    } else {
        const maxRev = Math.max(...cats.map(c => Number(c.revenue || 0)), 1);
        catEl.innerHTML = cats.map(c => {
            const pct = Math.max(6, Math.round((Number(c.revenue) / maxRev) * 100));
            return `
                <div>
                    <div class="flex justify-between text-xs font-bold mb-1">
                        <span>${escapeHtml(c.category_name)} <span class="text-slate-400 font-normal">(${c.qty} porsi)</span></span>
                        <span class="font-[JetBrains_Mono] text-[#1E1B4B]">${formatRupiah(c.revenue)}</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-[#EEF2FF] overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-500" style="width:${pct}%; background-color:${escapeHtml(c.color || '#DB2777')}"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    const topEl = document.getElementById('top-items-list');
    const tops = data.top_items || [];
    if (tops.length === 0) {
        topEl.innerHTML = `<div class="py-8 text-center text-xs text-slate-400">Belum ada penjualan hari ini.</div>`;
    } else {
        topEl.innerHTML = tops.map((item, idx) => `
            <div class="p-3 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-[#1E1B4B] text-white font-[JetBrains_Mono] text-xs font-extrabold flex items-center justify-center shrink-0">${idx + 1}</span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-[#1E1B4B] truncate">${escapeHtml(item.item_name)}</div>
                        <div class="text-[11px] text-slate-500">${item.total_qty} terjual</div>
                    </div>
                </div>
                <span class="font-[JetBrains_Mono] text-xs font-extrabold text-[#DB2777] shrink-0">${formatRupiah(item.total_sales)}</span>
            </div>
        `).join('');
    }

    const tbody = document.getElementById('admin-live-orders');
    const orders = data.latest_orders || [];
    const statusTone = {
        pending: 'bg-amber-100 text-amber-800',
        diproses: 'bg-pink-100 text-pink-800',
        siap: 'bg-emerald-100 text-emerald-800',
        selesai: 'bg-slate-100 text-slate-700',
        dibatalkan: 'bg-red-100 text-red-700',
    };
    tbody.innerHTML = orders.map(o => `
        <tr>
            <td class="py-3 pr-4 font-[JetBrains_Mono] font-extrabold text-[#1E1B4B]">${escapeHtml(o.order_code)}</td>
            <td class="py-3 pr-4 font-semibold">${escapeHtml(o.customer_name)}</td>
            <td class="py-3 pr-4 text-slate-500">${o.order_type === 'dine_in' ? 'Meja ' + escapeHtml(o.table_number || '-') : 'Take Away'}</td>
            <td class="py-3 pr-4"><span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold ${statusTone[o.status] || ''}">${escapeHtml(o.status_label)}</span></td>
            <td class="py-3 pr-4">
                <span class="font-bold ${o.payment_status === 'paid' ? 'text-emerald-700' : 'text-amber-700'}">
                    ${o.payment_status === 'paid' ? 'LUNAS' : 'BELUM'}
                </span>
                <span class="text-slate-400">(${escapeHtml(o.payment_method.toUpperCase())})</span>
            </td>
            <td class="py-3 text-right font-[JetBrains_Mono] font-extrabold text-[#DB2777]">${formatRupiah(o.total_amount)}</td>
        </tr>
    `).join('');
}
</script>
@endpush
