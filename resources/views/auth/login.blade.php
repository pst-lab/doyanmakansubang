@extends('layouts.base')

@section('title', 'Login Staf (Admin & Kasir) — Doyanmakan.Sbg')

@section('body')
<div class="min-h-[calc(100vh-6px)] flex flex-col lg:flex-row">
    {{-- Left Editorial Brand Showcase --}}
    <div class="lg:w-[46%] bg-[#1E1B4B] text-[#F9F8FF] p-8 sm:p-12 lg:p-14 flex flex-col justify-between relative overflow-hidden">
        <div class="absolute -right-24 -top-24 w-80 h-80 rounded-full bg-[#DB2777]/20 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-20 -bottom-20 w-72 h-72 rounded-full bg-[#2563EB]/20 blur-3xl pointer-events-none"></div>

        <div class="relative z-10">
            <a href="{{ route('customer.menu') }}" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-slate-300 hover:text-white transition">
                <span>&larr;</span>
                <span>Kembali ke Menu Pelanggan (Tanpa Login)</span>
            </a>

            <div class="mt-10 flex items-center gap-3.5">
                <img src="{{ asset('images/icon-512.png') }}" alt="Logo Doyan Makan SBG" class="w-12 h-12 rounded-full object-cover shrink-0 shadow-md">
                <div>
                    <div class="text-2xl font-bold tracking-tight">Doyanmakan<span class="text-[#F59E0B]">.Sbg</span></div>
                    <div class="text-xs text-slate-400">IG: @Doyanmakan.Sbg &middot; WA: 082219082533</div>
                </div>
            </div>

            <h1 class="mt-10 font-[Fraunces] text-3xl sm:text-4xl font-bold leading-tight text-white">
                Portal Operasional <span class="italic text-[#F59E0B]">Real-Time</span> Dapur, Kasir &amp; Admin.
            </h1>
            <p class="mt-4 text-sm sm:text-base text-slate-300 leading-relaxed max-w-md">
                Masuk dengan akun staf untuk menerima pesanan pelanggan secara langsung, mengatur status meja, memantau stok menu, dan melihat laporan omzet harian.
            </p>
        </div>

        <div class="relative z-10 mt-10 pt-8 border-t border-slate-800 space-y-4">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#2563EB]/20 border border-[#2563EB]/40 text-xs font-semibold text-[#93C5FD]">
                <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                Pelanggan tidak perlu login — langsung pesan dari halaman menu
            </div>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                    <div class="font-[JetBrains_Mono] text-lg font-bold text-white">7</div>
                    <div class="text-[11px] text-slate-400">Kategori Menu</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                    <div class="font-[JetBrains_Mono] text-lg font-bold text-[#F59E0B]">12</div>
                    <div class="text-[11px] text-slate-400">Meja Live</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-900/80 border border-slate-800">
                    <div class="font-[JetBrains_Mono] text-lg font-bold text-[#93C5FD]">~1s</div>
                    <div class="text-[11px] text-slate-400">Sync Dapur</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Login Form --}}
    <div class="flex-1 flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-md">
            <div class="bg-white rounded-3xl border border-[#E2E4FB] shadow-xl shadow-slate-900/5 p-7 sm:p-9">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-[#DB2777]">Akses Terproteksi</span>
                        <h2 class="mt-1 text-2xl font-extrabold text-[#1E1B4B]">Masuk Staf</h2>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] flex items-center justify-center text-[#DB2777]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                </div>

                @if(session('status'))
                    <div class="mt-5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mt-5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="login" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Username atau Email
                        </label>
                        <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                               placeholder="Masukkan username atau email"
                               class="w-full px-4 py-3 rounded-xl bg-[#F9F8FF] border border-slate-200 focus:border-[#DB2777] focus:ring-2 focus:ring-[#DB2777]/15 outline-none text-sm font-medium transition">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Password
                        </label>
                        <input id="password" name="password" type="password" required
                               placeholder="••••••••"
                               class="w-full px-4 py-3 rounded-xl bg-[#F9F8FF] border border-slate-200 focus:border-[#DB2777] focus:ring-2 focus:ring-[#DB2777]/15 outline-none text-sm font-medium transition">
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 text-slate-600 font-medium cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#DB2777] focus:ring-[#DB2777]">
                            <span>Ingat sesi saya</span>
                        </label>
                        <a href="{{ route('customer.menu') }}" class="font-semibold text-[#2563EB] hover:underline">
                            Buka Menu Pelanggan
                        </a>
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white font-bold text-sm shadow-lg shadow-[#DB2777]/25 transition cursor-pointer">
                        Masuk ke Sistem
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
