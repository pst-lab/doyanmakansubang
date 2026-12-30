@extends('layouts.base')

@section('title', 'Akses Dibatasi — Doyanmakan.Sbg')

@section('body')
<div class="min-h-[85vh] flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-xl p-8 text-center">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-[#DB2777]/10 text-[#DB2777] flex items-center justify-center mb-5 font-[Fraunces] text-3xl font-bold">
            403
        </div>
        <h1 class="text-2xl font-bold text-[#1E1B4B]">Area Khusus Admin</h1>
        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
            Anda saat ini masuk sebagai <span class="font-semibold text-[#1E1B4B]">{{ $user->name ?? 'Staf' }}</span> ({{ strtoupper($user->role ?? '') }}). Halaman ini hanya dapat diakses oleh akun <span class="font-semibold">Admin</span>.
        </p>
        <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('kasir.pos') }}" class="px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition">
                Ke Kasir Live POS
            </a>
            <a href="{{ route('customer.menu') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold transition">
                Ke Menu Pelanggan
            </a>
        </div>
    </div>
</div>
@endsection
