@extends('layouts.staff')

@section('title', 'Laporan Penjualan — Admin Doyanmakan.Sbg')

@section('content')
<div class="p-4 sm:p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-[Fraunces] text-2xl sm:text-3xl font-bold text-[#1E1B4B]">Riwayat &amp; Laporan Penjualan</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Filter transaksi berdasarkan tanggal, status dapur, atau status pembayaran.</p>
        </div>
        <a href="{{ route('admin.orders.export', request()->query()) }}"
           class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-extrabold transition">
            Download Laporan CSV
        </a>
    </div>

    {{-- Summary & Filter Bar --}}
    <div class="grid md:grid-cols-12 gap-4 items-stretch">
        <form method="GET" action="{{ route('admin.orders') }}" class="md:col-span-8 bg-white rounded-2xl border border-[#E2E4FB] p-4 flex flex-wrap items-center gap-2.5">
            <input type="date" name="date" value="{{ $filters['date'] }}" class="px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold">
            <select name="status" class="px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold">
                <option value="">Semua Status</option>
                <option value="pending" @selected($filters['status'] === 'pending')>Menunggu</option>
                <option value="diproses" @selected($filters['status'] === 'diproses')>Dimasak</option>
                <option value="siap" @selected($filters['status'] === 'siap')>Siap Saji</option>
                <option value="selesai" @selected($filters['status'] === 'selesai')>Selesai</option>
                <option value="dibatalkan" @selected($filters['status'] === 'dibatalkan')>Dibatalkan</option>
            </select>
            <select name="payment_status" class="px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-semibold">
                <option value="">Semua Pembayaran</option>
                <option value="paid" @selected($filters['payment_status'] === 'paid')>Lunas</option>
                <option value="unpaid" @selected($filters['payment_status'] === 'unpaid')>Belum Bayar</option>
            </select>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Kode / Nama..." class="flex-1 min-w-[140px] px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#1E1B4B] text-white text-xs font-bold cursor-pointer">Terapkan</button>
            <a href="{{ route('admin.orders') }}" class="text-xs font-bold text-slate-500 hover:text-[#DB2777]">Reset</a>
        </form>

        <div class="md:col-span-4 bg-[#1E1B4B] text-white rounded-2xl p-4 flex items-center justify-between gap-4">
            <div>
                <div class="text-[11px] text-slate-400 font-semibold">Total Omzet Lunas (Filter)</div>
                <div class="font-[JetBrains_Mono] text-xl font-extrabold text-[#F59E0B] mt-0.5">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="text-right">
                <div class="text-[11px] text-slate-400 font-semibold">Order</div>
                <div class="font-[JetBrains_Mono] text-xl font-extrabold">{{ $totalOrders }}</div>
            </div>
        </div>
    </div>

    {{-- Orders Table --}}
    <div class="bg-white rounded-3xl border border-[#E2E4FB] overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F9F8FF] border-b border-[#E2E4FB] text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="py-3 px-4">Kode &amp; Waktu</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Menu Dipesan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Pembayaran</th>
                        <th class="py-3 px-4 text-right">Total</th>
                        <th class="py-3 px-4 text-right">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="hover:bg-[#F9F8FF]/50">
                            <td class="py-3 px-4">
                                <div class="font-[JetBrains_Mono] font-extrabold text-[#1E1B4B]">{{ $order->order_code }}</div>
                                <div class="text-[11px] text-slate-400">{{ $order->created_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-[#1E1B4B]">{{ $order->customer_name }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $order->order_type === 'dine_in' ? "Meja {$order->table_number}" : 'Take Away' }}
                                    &middot; {{ $order->cashier?->name ?? 'Mandiri Web' }}
                                </div>
                            </td>
                            <td class="py-3 px-4 max-w-xs">
                                <div class="text-slate-700 space-y-0.5">
                                    @foreach($order->items as $item)
                                        <div>
                                            <span class="font-[JetBrains_Mono] font-bold text-[#DB2777]">{{ $item->quantity }}x</span>
                                            {{ $item->item_name }}
                                            @if($item->variant_name)<span class="text-slate-400">({{ $item->variant_name }})</span>@endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                    {{ $order->status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $order->payment_status === 'paid' ? 'LUNAS' : 'BELUM' }}
                                </span>
                                <span class="text-slate-500 ml-1">{{ strtoupper($order->payment_method) }}</span>
                            </td>
                            <td class="py-3 px-4 text-right font-[JetBrains_Mono] font-extrabold text-[#DB2777]">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('kasir.orders.receipt', $order) }}" target="_blank"
                                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#1E1B4B] hover:text-white font-bold transition">
                                    Struk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">Belum ada transaksi yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
