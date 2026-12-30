@extends('layouts.base')

@section('title', ($order ? "Lacak {$order->order_code}" : 'Lacak Pesanan') . ' — Doyanmakan.Sbg')

@section('body')
<header class="bg-[#F9F8FF] border-b border-[#E2E4FB]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <a href="{{ route('customer.menu') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 hover:text-[#DB2777] transition">
            <span>&larr;</span>
            <span>Kembali ke Menu</span>
        </a>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-[#E2E4FB] text-[11px] font-bold text-[#1D4ED8]">
            <span class="relative w-2 h-2 rounded-full bg-[#2563EB] live-dot"></span>
            <span id="tracker-live-label">LIVE STATUS DAPUR</span>
        </div>
    </div>
</header>

<main class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    {{-- Search by Order Code --}}
    <form method="GET" action="{{ route('customer.track.search') }}" class="bg-white rounded-2xl border border-[#E2E4FB] p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" name="kode" value="{{ $searchCode ?? '' }}" placeholder="Masukkan Kode Pesanan (contoh: DM-1003)"
               class="flex-1 px-4 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono] text-sm font-bold uppercase outline-none focus:border-[#DB2777]">
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1E1B4B] hover:bg-[#DB2777] text-white text-xs font-bold transition cursor-pointer">
            Lacak Pesanan
        </button>
    </form>

    @if($order)
        <section id="live-order-card" class="bg-white rounded-3xl border border-[#E2E4FB] shadow-sm overflow-hidden">
            {{-- Header Status Banner --}}
            <div id="tracker-hero" class="p-6 sm:p-8 bg-[#1E1B4B] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="text-xs text-slate-400 font-semibold uppercase tracking-wider">Kode Pesanan Anda</div>
                    <div class="mt-1 flex items-center gap-3">
                        <span class="font-[JetBrains_Mono] text-3xl font-extrabold text-[#F59E0B]">{{ $order->order_code }}</span>
                        <span id="tracker-status-badge" class="px-3 py-1 rounded-full text-xs font-extrabold bg-white/15 text-white">
                            {{ $order->status_label }}
                        </span>
                    </div>
                    <div class="mt-2 text-xs text-slate-300">
                        Atas nama <strong class="text-white">{{ $order->customer_name }}</strong> &middot;
                        {{ $order->order_type === 'dine_in' ? "Meja {$order->table_number}" : 'Take Away' }} &middot;
                        Masuk pukul {{ $order->created_at?->format('H:i') }}
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <div class="text-xs text-slate-400">Status Pembayaran</div>
                    <div id="tracker-payment-badge" class="mt-1 inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold {{ $order->payment_status === 'paid' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' }}">
                        {{ $order->payment_status === 'paid' ? 'LUNAS (' . strtoupper($order->payment_method) . ')' : 'MENUNGGU PEMBAYARAN (' . strtoupper($order->payment_method) . ')' }}
                    </div>
                </div>
            </div>

            {{-- Ready Callout --}}
            <div id="tracker-ready-alert" class="{{ $order->status === 'siap' ? '' : 'hidden' }} px-6 py-4 bg-emerald-50 border-b border-emerald-200 text-emerald-900 flex items-center justify-between gap-3">
                <div class="text-sm font-extrabold">
                    Pesanan Anda sudah SIAP! Silakan ambil atau tunggu pelayan mengantar ke meja Anda.
                </div>
            </div>

            <div id="tracker-cancelled-alert" class="{{ $order->status === 'dibatalkan' ? '' : 'hidden' }} px-6 py-4 bg-red-50 border-b border-red-200 text-red-900 text-sm font-bold">
                Pesanan ini telah dibatalkan oleh kasir/dapur. Silakan hubungi kasir atau WA 082219082533 jika ada pertanyaan.
            </div>

            {{-- 4-Step Real-Time Kitchen Timeline --}}
            <div class="p-6 sm:p-8 border-b border-slate-100">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4" id="tracker-steps"></div>
            </div>

            {{-- Order Items Breakdown --}}
            <div class="p-6 sm:p-8 space-y-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Rincian Pesanan</h2>
                <div class="divide-y divide-slate-100">
                    @foreach($order->items as $item)
                        <div class="py-3 flex items-start justify-between gap-4 text-sm">
                            <div>
                                <div class="font-bold text-[#1E1B4B]">
                                    <span class="font-[JetBrains_Mono] text-[#DB2777]">{{ $item->quantity }}x</span>
                                    {{ $item->item_name }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    @if($item->variant_name) {{ $item->variant_name }} @endif
                                    @if(!empty($item->addons))
                                        &middot; {{ collect($item->addons)->pluck('name')->implode(', ') }}
                                    @endif
                                    @if($item->spice_level) &middot; {{ $item->spice_level }} @endif
                                </div>
                                @if($item->notes)
                                    <div class="text-xs italic text-[#DB2777] mt-0.5">"{{ $item->notes }}"</div>
                                @endif
                            </div>
                            <div class="font-[JetBrains_Mono] font-bold text-[#1E1B4B] shrink-0">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4 border-t border-slate-200 space-y-1.5 text-sm">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Menu</span>
                        <span class="font-[JetBrains_Mono]">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($order->takeaway_fee > 0)
                        <div class="flex justify-between text-amber-800">
                            <span>Biaya Cup Take Away (+3K/cup)</span>
                            <span class="font-[JetBrains_Mono]">Rp {{ number_format($order->takeaway_fee, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-lg font-extrabold text-[#1E1B4B] pt-2 border-t border-slate-100">
                        <span>Total Tagihan</span>
                        <span class="font-[JetBrains_Mono] text-[#DB2777]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if($order->payment_status === 'unpaid')
                    <div id="tracker-payment-guide" class="mt-4 p-4 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div>
                            @if($order->payment_method === 'qris')
                                <div class="text-xs font-extrabold uppercase text-[#DB2777]">Pilihan Pembayaran Anda: QRIS</div>
                                <div class="text-xs text-slate-600 mt-1">Scan QRIS di bawah (nominal sudah terisi), lalu tunjukkan bukti bayar ke kasir atau kirim lewat WhatsApp Doyanmakan.Sbg.</div>
                            @elseif($order->payment_method === 'transfer')
                                <div class="text-xs font-extrabold uppercase text-[#DB2777]">Pilihan Pembayaran Anda: Transfer Bank</div>
                                <div class="text-xs text-slate-600 mt-1">Kirimkan bukti transfer sesuai total tagihan ke kasir atau konfirmasi via WhatsApp Doyanmakan.Sbg.</div>
<div class="mt-2 text-xs">
    <div class="text-slate-500">Transfer ke Bank {{ config('doyanmakan.transfer_bank') }}</div>
    <div class="text-base font-extrabold font-[JetBrains_Mono] text-[#1E1B4B] select-all">{{ config('doyanmakan.transfer_account_number') }}</div>
    <div class="font-semibold text-slate-700">a.n. {{ config('doyanmakan.transfer_account_holder') }}</div>
</div>
                            @else
                                <div class="text-xs font-extrabold uppercase text-[#2563EB]">Pilihan Pembayaran Anda: Tunai di Kasir</div>
                                <div class="text-xs text-slate-600 mt-1">Sebutkan kode pesanan <strong class="font-[JetBrains_Mono]">{{ $order->order_code }}</strong> saat membayar di meja kasir.</div>
                            @endif
                        </div>
                        @if($order->payment_method === 'qris')
                            <div class="text-center shrink-0 mx-auto">
                                <div id="qris-kode" class="w-56 h-56 bg-white p-2 rounded-xl border border-slate-200"
                                     data-qris="{{ \App\Services\Qris::dinamis(config('doyanmakan.qris_statis'), $order->total_amount) }}"></div>
                                <div class="mt-2 text-sm font-extrabold text-[#1E1B4B]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                <div class="text-[11px] text-slate-500">Doyan Makan Sbg</div>
                            </div>
                            <script src="{{ asset('js/qrcode.js') }}"></script>
                            <script>
                                (function () {
                                    const el = document.getElementById('qris-kode');
                                    const qr = qrcode(0, 'M');
                                    qr.addData(el.dataset.qris);
                                    qr.make();
                                    el.innerHTML = qr.createSvgTag({ scalable: true, margin: 2 });
                                })();
                            </script>
                        @endif
                        @if($order->payment_method !== 'tunai')
                            <a href="https://wa.me/6282219082533?text={{ urlencode("Halo Doyanmakan.Sbg, konfirmasi pembayaran {$order->payment_method} untuk pesanan {$order->order_code} total Rp " . number_format($order->total_amount, 0, ',', '.')) }}"
                               target="_blank"
                               class="px-4 py-2.5 rounded-xl bg-[#2563EB] text-white text-xs font-bold shrink-0">
                                Konfirmasi via WA
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </section>
    @elseif(!empty($searchCode))
        <div class="bg-white rounded-3xl border border-[#E2E4FB] p-10 text-center">
            <div class="font-[Fraunces] text-2xl font-bold text-[#1E1B4B]">Kode "{{ $searchCode }}" tidak ditemukan</div>
            <p class="mt-2 text-sm text-slate-500">Periksa kembali kode pesanan Anda (contoh: DM-1003).</p>
        </div>
    @else
        <div class="bg-white rounded-3xl border border-[#E2E4FB] p-10 text-center">
            <div class="font-[Fraunces] text-2xl font-bold text-[#1E1B4B]">Lacak Status Masakan Secara Real-Time</div>
            <p class="mt-2 text-sm text-slate-500">Masukkan kode pesanan Anda di kolom atas atau buat pesanan baru langsung dari halaman menu.</p>
            <a href="{{ route('customer.menu') }}" class="mt-5 inline-block px-6 py-3 rounded-xl bg-[#DB2777] text-white text-xs font-bold">
                Lihat Menu &amp; Pesan Sekarang
            </a>
        </div>
    @endif
</main>
@endsection

@if($order)
@push('scripts')
<script>
const TRACKED_CODE = @json($order->order_code);
let currentStatus = @json($order->status);

const STEPS = [
    { key: 'pending', title: 'Diterima', desc: 'Menunggu konfirmasi kasir' },
    { key: 'diproses', title: 'Dimasak', desc: 'Dapur menyiapkan hidangan' },
    { key: 'siap', title: 'Siap Saji', desc: 'Siap diantar / diambil' },
    { key: 'selesai', title: 'Selesai', desc: 'Pesanan tuntas dinikmati' },
];

function renderTimeline(status, paymentStatus, paymentMethod) {
    const orderIdx = { pending: 0, diproses: 1, siap: 2, selesai: 3 }[status] ?? -1;
    const container = document.getElementById('tracker-steps');

    container.innerHTML = STEPS.map((step, idx) => {
        const done = idx <= orderIdx;
        const active = idx === orderIdx;
        return `
            <div class="p-3.5 rounded-2xl border transition ${active ? 'border-[#DB2777] bg-[#DB2777]/5' : (done ? 'border-[#2563EB]/40 bg-[#2563EB]/5' : 'border-slate-200 bg-[#F9F8FF] opacity-60')}">
                <div class="flex items-center justify-between">
                    <span class="font-[JetBrains_Mono] text-xs font-extrabold ${done ? 'text-[#2563EB]' : 'text-slate-400'}">0${idx + 1}</span>
                    ${active ? '<span class="w-2.5 h-2.5 rounded-full bg-[#DB2777] animate-pulse"></span>' : ''}
                </div>
                <div class="mt-2 font-bold text-sm text-[#1E1B4B]">${step.title}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">${step.desc}</div>
            </div>
        `;
    }).join('');

    const labels = {
        pending: 'Menunggu Konfirmasi',
        diproses: 'Sedang Dimasak',
        siap: 'Siap Disajikan',
        selesai: 'Selesai',
        dibatalkan: 'Dibatalkan',
    };
    document.getElementById('tracker-status-badge').textContent = labels[status] || status;
    document.getElementById('tracker-ready-alert').classList.toggle('hidden', status !== 'siap');
    document.getElementById('tracker-cancelled-alert').classList.toggle('hidden', status !== 'dibatalkan');

    const payBadge = document.getElementById('tracker-payment-badge');
    const payGuide = document.getElementById('tracker-payment-guide');
    if (paymentStatus === 'paid') {
        payBadge.className = 'mt-1 inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-500/20 text-emerald-300';
        payBadge.textContent = `LUNAS (${paymentMethod.toUpperCase()})`;
        if (payGuide) payGuide.classList.add('hidden');
    } else {
        payBadge.className = 'mt-1 inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold bg-amber-500/20 text-amber-300';
        payBadge.textContent = `MENUNGGU PEMBAYARAN (${paymentMethod.toUpperCase()})`;
        if (payGuide) payGuide.classList.remove('hidden');
    }
}

// Hanya berlaku jika pesanan belum lunas saat halaman dibuka
let menungguBayar = @json($order->payment_status === 'unpaid');

function kembaliKeBeranda() {
    if (!menungguBayar) return;
    menungguBayar = false;

    const info = document.createElement('div');
    info.setAttribute('role', 'status');
    info.className = 'fixed inset-x-4 bottom-4 z-50 mx-auto max-w-sm p-4 rounded-2xl bg-[#2563EB] text-white text-center text-sm font-bold shadow-xl';
    document.body.appendChild(info);

    let detik = 5;
    const tampil = () => info.textContent = `Pembayaran lunas, terima kasih! Kembali ke beranda dalam ${detik} detik...`;
    tampil();
    const hitung = setInterval(() => {
        if (--detik > 0) return tampil();
        clearInterval(hitung);
        window.location.href = @json(route('customer.menu'));
    }, 1000);
}

document.addEventListener('DOMContentLoaded', () => {
    renderTimeline(currentStatus, @json($order->payment_status), @json($order->payment_method));

    new DoyanmakanRealtime({
        endpoint: '{{ route("realtime.customer") }}',
        initialEventId: {{ (int) $latestEventId }},
        intervalMs: 1300,
        buildQuery: () => 'codes=' + encodeURIComponent(TRACKED_CODE),
        onSnapshot: (data) => {
            const match = (data.tracked_orders || []).find(o => o.order_code === TRACKED_CODE);
            if (match) {
                if (match.payment_status === 'paid') kembaliKeBeranda();
                if (currentStatus !== match.status && match.status === 'siap') {
                    window.DoyanmakanSound.playSoftPing();
                }
                currentStatus = match.status;
                renderTimeline(match.status, match.payment_status, match.payment_method);
            }
            if (data.server_time) {
                document.getElementById('tracker-live-label').textContent = `LIVE · ${data.server_time}`;
            }
        }
    }).start();
});
</script>
@endpush
@endif
