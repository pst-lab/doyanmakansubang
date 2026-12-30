@extends('layouts.base')

@section('title', "Struk {$order->order_code} — Doyanmakan.Sbg")

@section('body')
<div class="min-h-screen py-8 px-4 flex flex-col items-center">
    <div class="no-print mb-5 flex items-center gap-3">
        <button type="button" onclick="window.print()"
                class="px-5 py-2.5 rounded-xl bg-[#1E1B4B] text-white text-xs font-bold cursor-pointer">
            Cetak Struk
        </button>
        <a href="{{ route('kasir.pos') }}"
           class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700">
            Kembali ke Kasir POS
        </a>
    </div>

    <div class="w-full max-w-[340px] bg-white border border-slate-200 rounded-2xl p-6 shadow-sm font-[JetBrains_Mono] text-xs text-[#1E1B4B]">
        <div class="text-center border-b border-dashed border-slate-300 pb-4">
            <div class="font-[Fraunces] text-xl font-bold tracking-tight">Doyanmakan.Sbg</div>
            <div class="text-[11px] text-slate-500 mt-1">IG: @Doyanmakan.Sbg &middot; WA: 082219082533</div>
        </div>

        <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
            <div class="flex justify-between"><span>Kode</span><strong>{{ $order->order_code }}</strong></div>
            <div class="flex justify-between"><span>Waktu</span><span>{{ $order->created_at?->format('d/m/Y H:i') }}</span></div>
            <div class="flex justify-between"><span>Pelanggan</span><span>{{ $order->customer_name }}</span></div>
            <div class="flex justify-between">
                <span>Tipe</span>
                <span>{{ $order->order_type === 'dine_in' ? "Dine-In (Meja {$order->table_number})" : 'Take Away' }}</span>
            </div>
            @if($order->cashier)
                <div class="flex justify-between"><span>Kasir</span><span>{{ $order->cashier->name }}</span></div>
            @endif
        </div>

        <div class="py-3 border-b border-dashed border-slate-300 space-y-2">
            @foreach($order->items as $item)
                <div>
                    <div class="flex justify-between font-bold">
                        <span>{{ $item->quantity }}x {{ $item->item_name }}</span>
                        <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($item->variant_name || !empty($item->addons) || $item->spice_level)
                        <div class="text-[10px] text-slate-500 pl-3">
                            {{ collect([$item->variant_name, ...collect($item->addons)->pluck('name'), $item->spice_level])->filter()->implode(', ') }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="py-3 space-y-1 text-[11px]">
            <div class="flex justify-between"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
            @if($order->takeaway_fee > 0)
                <div class="flex justify-between"><span>Cup Take Away</span><span>Rp {{ number_format($order->takeaway_fee, 0, ',', '.') }}</span></div>
            @endif
            <div class="flex justify-between text-sm font-extrabold pt-1 border-t border-slate-200">
                <span>TOTAL</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between pt-1">
                <span>Bayar ({{ strtoupper($order->payment_method) }})</span>
                <span>{{ $order->payment_status === 'paid' ? 'LUNAS' : 'BELUM BAYAR' }}</span>
            </div>
            @if($order->cash_received)
                <div class="flex justify-between"><span>Tunai</span><span>Rp {{ number_format($order->cash_received, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span>Kembalian</span><span>Rp {{ number_format($order->change_amount ?? 0, 0, ',', '.') }}</span></div>
            @endif
        </div>

        <div class="pt-4 border-t border-dashed border-slate-300 text-center text-[10px] text-slate-500 space-y-1">
            <div>Terima kasih sudah jajan di Doyanmakan.Sbg!</div>
            <div>Lacak status pesanan di /lacak/{{ $order->order_code }}</div>
        </div>
    </div>
</div>
@endsection
