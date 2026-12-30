@extends('layouts.base')

@section('body')
<div class="min-h-screen flex flex-col lg:flex-row">
    {{-- Staff Sidebar --}}
    <aside class="no-print w-full lg:w-68 shrink-0 bg-[#1E1B4B] text-[#F9F8FF] flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-slate-800 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
        <div>
            <div class="px-5 py-5 border-b border-slate-800/90 flex items-center justify-between lg:block">
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('kasir.pos') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/icon-512.png') }}" alt="Logo Doyan Makan SBG" class="w-10 h-10 rounded-full object-cover shrink-0 shadow-md">
                    <div>
                        <div class="font-bold tracking-tight text-white flex items-center gap-1.5">
                            Doyanmakan<span class="text-[#F59E0B]">.Sbg</span>
                        </div>
                        <div class="text-[11px] uppercase tracking-widest text-slate-400 font-semibold">
                            {{ auth()->user()->isAdmin() ? 'Admin Studio' : 'Kasir Live POS' }}
                        </div>
                    </div>
                </a>

                <span id="staff-live-pill" class="lg:mt-3 inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                    <span class="relative w-2 h-2 rounded-full bg-emerald-400 live-dot"></span>
                    <span>LIVE SYNC</span>
                </span>
            </div>

            <nav class="p-3 flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#DB2777] text-white shadow-md shadow-[#DB2777]/25' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard Live</span>
                    </a>
                    <a href="{{ route('admin.menu') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('admin.menu*') ? 'bg-[#DB2777] text-white shadow-md shadow-[#DB2777]/25' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span>Kelola Menu</span>
                    </a>
                    <a href="{{ route('admin.orders') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('admin.orders*') ? 'bg-[#DB2777] text-white shadow-md shadow-[#DB2777]/25' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Laporan Penjualan</span>
                    </a>
                    <a href="{{ route('admin.users') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('admin.users*') ? 'bg-[#DB2777] text-white shadow-md shadow-[#DB2777]/25' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Akun Admin & Kasir</span>
                    </a>
                @endif

                <a href="{{ route('kasir.pos') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('kasir.*') ? 'bg-[#2563EB] text-white shadow-md shadow-[#2563EB]/25' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    <span>Kasir Live POS</span>
                </a>

                <a href="{{ route('customer.menu') }}" target="_blank"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium whitespace-nowrap text-slate-400 hover:bg-slate-800 hover:text-white transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Lihat Menu Pelanggan</span>
                </a>
            </nav>
        </div>

        <div class="hidden lg:flex p-4 border-t border-slate-800 items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                <div class="text-xs text-slate-400 uppercase tracking-wider">{{ auth()->user()->role }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-600/90 hover:bg-red-600 text-xs font-bold text-white transition cursor-pointer shadow-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <main class="flex-1 min-w-0">
        {{-- Sticky Top Staff Bar with Always-Visible Logout --}}
        <header class="no-print sticky top-0 z-30 bg-[#F9F8FF]/92 backdrop-blur-md border-b border-[#E2E4FB] px-4 sm:px-6 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="px-2.5 py-1 rounded-lg text-[11px] font-extrabold uppercase tracking-wider {{ auth()->user()->isAdmin() ? 'bg-[#DB2777]/12 text-[#DB2777]' : 'bg-[#2563EB]/15 text-[#1D4ED8]' }}">
                    {{ auth()->user()->role }}
                </span>
                <span class="text-xs sm:text-sm font-bold text-[#1E1B4B] truncate">
                    {{ auth()->user()->name }}
                </span>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('customer.menu') }}" target="_blank"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-[#E2E4FB] hover:border-slate-400 text-xs font-bold text-slate-700 transition">
                    <span>Menu Pelanggan</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white hover:bg-[#DB2777] text-[#DB2777] hover:text-white border border-[#DB2777]/35 text-xs font-extrabold transition cursor-pointer shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>
        @if(session('success'))
            <div class="mx-4 sm:mx-6 mt-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold ml-4">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="mx-4 sm:mx-6 mt-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
@endsection
