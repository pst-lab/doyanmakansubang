@extends('layouts.base')

@section('title', 'Doyanmakan.Sbg — Menu & Pesan Langsung (Real-Time)')

@php
    $menuCatalog = [];
    foreach ($categories as $cat) {
        foreach ($cat->menuItems as $item) {
            $menuCatalog[$item->id] = [
                'id' => $item->id,
                'category_id' => $cat->id,
                'category_name' => $cat->name,
                'category_slug' => $cat->slug,
                'name' => $item->name,
                'description' => $item->description,
                'price' => $item->price,
                'image_path' => asset(ltrim($item->image_path ?: '/images/menu/hot-spicy.jpg', '/')),
                'badge' => $item->badge,
                'supports_spice_level' => (bool) $item->supports_spice_level,
                'has_takeaway_cup_fee' => (bool) $item->has_takeaway_cup_fee,
                'variants' => $item->variants ?? [],
                'addons' => $item->addons ?? [],
                'is_available' => (bool) $item->is_available,
                'is_featured' => (bool) $item->is_featured,
            ];
        }
    }
    $featuredItem = collect($menuCatalog)->firstWhere('is_featured', true) ?? collect($menuCatalog)->first();
@endphp

@section('body')
{{-- Top Navigation Bar --}}
<header class="sticky top-0 z-40 bg-[#F9F8FF]/92 backdrop-blur-md border-b border-[#E2E4FB]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <a href="{{ route('customer.menu') }}" class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('images/icon-512.png') }}" alt="Logo Doyan Makan SBG" class="w-10 h-10 rounded-full object-cover shrink-0 shadow-md">
            <div class="min-w-0">
                <div class="font-extrabold text-base sm:text-lg tracking-tight text-[#1E1B4B] truncate">
                    Doyanmakan<span class="text-[#DB2777]">.Sbg</span>
                </div>
                <div class="text-[11px] text-slate-500 truncate hidden sm:block">
                    IG @Doyanmakan.Sbg &middot; WA 082219082533
                </div>
            </div>
        </a>

        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Real-time Kitchen Queue Pill --}}
            <div id="live-kitchen-pill"
                 class="hidden md:inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-[#E2E4FB] text-xs font-semibold text-slate-700 shadow-2xs">
                <span class="relative w-2 h-2 rounded-full bg-[#2563EB] live-dot"></span>
                <span id="kitchen-status-text">
                    Dapur Live &middot; {{ $kitchenStats['active_queue'] }} antrian (~{{ $kitchenStats['estimated_minutes'] }} mnt)
                </span>
            </div>

            <a href="{{ route('customer.track.search') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-[#E2E4FB] text-xs font-bold text-slate-700 transition">
                <svg class="w-4 h-4 text-[#DB2777]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Lacak Pesanan</span>
            </a>

            @auth
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('kasir.pos') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#1E1B4B] text-white text-xs font-bold hover:bg-slate-800 transition">
                    <span>{{ auth()->user()->isAdmin() ? 'Admin Studio' : 'Kasir POS' }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-xl bg-white hover:bg-[#DB2777] text-[#DB2777] hover:text-white border border-[#DB2777]/35 text-xs font-bold transition cursor-pointer">
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition"
                   title="Login khusus Admin & Kasir">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span class="hidden sm:inline">Staf</span>
                </a>
            @endauth

            {{-- Desktop Cart Button --}}
            <button type="button" onclick="openCartDrawer()"
                    class="relative inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white text-xs font-bold shadow-md shadow-[#DB2777]/25 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                <span class="hidden sm:inline">Pesanan</span>
                <span id="header-cart-badge" class="font-[JetBrains_Mono] px-1.5 py-0.5 rounded-md bg-white text-[#DB2777] text-[11px] font-extrabold">0</span>
            </button>
        </div>
    </div>
</header>

{{-- Compact Editorial Bistro Banner + Dining Mode Switcher --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 pt-5 pb-4">
    <div class="grid lg:grid-cols-12 gap-4 items-stretch">
        {{-- Left: Mode Selector + Dining Table Grid --}}
        <div class="lg:col-span-8 bg-white rounded-3xl border border-[#E2E4FB] p-5 sm:p-7 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="absolute right-0 top-0 w-44 h-44 bg-gradient-to-bl from-[#2563EB]/10 to-transparent rounded-bl-full pointer-events-none"></div>

            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563EB]/12 text-[#1D4ED8] text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                    Pesan Langsung Tanpa Login &middot; Terhubung Real-Time ke Kasir
                </div>

                <h1 class="mt-3 font-[Fraunces] text-2xl sm:text-4xl font-bold tracking-tight text-[#1E1B4B] leading-[1.15]">
                    Dari <span class="italic text-[#DB2777]">Hot Spicy</span> ke <span class="italic text-[#2563EB]">Squash Segar</span>, langsung diantar ke mejamu.
                </h1>
            </div>

            {{-- Order Mode & Table Selector --}}
            <div class="mt-5 pt-4 border-t border-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex p-1 rounded-2xl bg-[#EEF2FF] border border-[#E2E4FB]">
                        <button type="button" id="mode-btn-dine-in" onclick="setOrderMode('dine_in')"
                                class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">
                            Makan di Tempat (Dine-In)
                        </button>
                        <button type="button" id="mode-btn-take-away" onclick="setOrderMode('take_away')"
                                class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer">
                            Bawa Pulang (Take Away)
                        </button>
                    </div>

                    <div id="takeaway-rule-note" class="hidden text-xs font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-xl">
                        Info Menu Minuman: Take Away +Rp 3.000 / cup
                    </div>
                </div>

                <div id="table-selector-panel" class="mt-3">
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span class="font-semibold">Pilih Nomor Meja Anda:</span>
                        <span class="flex items-center gap-3 text-[11px]">
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#2563EB]"></span> Kosong</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Terisi</span>
                        </span>
                    </div>
                    <div id="table-pill-grid" class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-12 gap-1.5">
                        @foreach($tables as $table)
                            <button type="button"
                                    data-table-number="{{ $table->number }}"
                                    data-table-capacity="{{ $table->capacity }}"
                                    onclick="selectTable('{{ $table->number }}')"
                                    class="table-pill py-2 px-1 rounded-xl border text-center font-[JetBrains_Mono] text-xs font-bold transition cursor-pointer">
                                <div>{{ $table->number }}</div>
                                <div data-table-sub="{{ $table->number }}" class="text-[9px] font-sans font-semibold opacity-80"></div>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Signature Dish Spotlight --}}
        @if($featuredItem)
        <div class="lg:col-span-4 bg-[#1E1B4B] text-white rounded-3xl p-5 flex flex-col justify-between relative overflow-hidden shadow-md">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F59E0B] text-[#1E1B4B] text-[10px] font-extrabold uppercase tracking-wider">
                        Signature Terlaris
                    </span>
                    <h2 class="mt-2 font-[Fraunces] text-xl font-bold leading-snug">
                        {{ $featuredItem['name'] }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-300 line-clamp-2">{{ $featuredItem['description'] }}</p>
                </div>
                <img src="{{ $featuredItem['image_path'] }}" alt="{{ $featuredItem['name'] }}"
                     class="w-22 h-22 rounded-2xl object-cover shrink-0 sage-double-frame">
            </div>

            <div class="mt-4 pt-3 border-t border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] text-slate-400">Mulai dari</div>
                    <div class="font-[JetBrains_Mono] text-lg font-extrabold text-[#F59E0B]">
                        Rp {{ number_format($featuredItem['price'], 0, ',', '.') }}
                    </div>
                </div>
                <button type="button" onclick="openItemModal({{ $featuredItem['id'] }})"
                        class="px-4 py-2.5 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white text-xs font-bold transition cursor-pointer">
                    Pesan Sekarang &rarr;
                </button>
            </div>
        </div>
        @endif
    </div>

    {{-- Active Tracked Orders Banner (Populated dynamically from localStorage + Real-Time Sync) --}}
    <div id="active-orders-strip" class="hidden mt-4 grid sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>

    {{-- Live Kitchen Queue Board (Real-Time across all customers without login) --}}
    <div id="public-queue-board" class="mt-4 bg-white rounded-2xl border border-[#E2E4FB] px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 shrink-0">
            <span class="relative w-2 h-2 rounded-full bg-[#DB2777] live-dot"></span>
            <span class="text-xs font-extrabold uppercase tracking-wider text-[#1E1B4B]">Antrian Dapur Live</span>
        </div>
        <div id="public-queue-items" class="flex items-center gap-2 overflow-x-auto no-scrollbar flex-1"></div>
    </div>
</section>

{{-- Sticky Category Tabs & Live Search --}}
<div class="sticky top-16 z-30 bg-[#F9F8FF]/95 backdrop-blur-md border-y border-[#E2E4FB]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <button type="button" onclick="filterCategory('all')" data-cat-btn="all"
                    class="cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-[#1E1B4B] text-white">
                Semua Menu ({{ count($menuCatalog) }})
            </button>
            @foreach($categories as $category)
                <button type="button" onclick="filterCategory('{{ $category->slug }}')" data-cat-btn="{{ $category->slug }}"
                        class="cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-white border border-[#E2E4FB] text-slate-700 hover:border-[#DB2777]">
                    {{ $category->name }} ({{ $category->menuItems->count() }})
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <div class="relative flex-1 md:w-64">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="menu-search" type="search" oninput="applyMenuFilters()"
                       placeholder="Cari geprek, pizza, squash..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-white border border-[#E2E4FB] focus:border-[#DB2777] outline-none text-xs font-medium">
            </div>
            <button type="button" id="chip-mozzarella" onclick="toggleQuickTag('mozzarella')"
                    class="px-3 py-2 rounded-xl bg-white border border-[#E2E4FB] text-xs font-bold text-slate-700 hover:border-[#F59E0B] transition cursor-pointer whitespace-nowrap">
                +Mozza
            </button>
            <button type="button" id="chip-spicy" onclick="toggleQuickTag('spicy')"
                    class="px-3 py-2 rounded-xl bg-white border border-[#E2E4FB] text-xs font-bold text-slate-700 hover:border-[#DB2777] transition cursor-pointer whitespace-nowrap">
                Pedas
            </button>
        </div>
    </div>
</div>

{{-- Categorized Menu Grid --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 py-7 pb-32 space-y-10">
    @foreach($categories as $category)
        <section class="category-section" data-category-slug="{{ $category->slug }}">
            <div class="flex flex-wrap items-end justify-between gap-2 mb-4 pb-2 border-b border-[#E2E4FB]">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-6 rounded-full" style="background-color: {{ $category->accent_color }}"></span>
                        <h2 class="font-[Fraunces] text-2xl sm:text-3xl font-bold text-[#1E1B4B]">
                            <span class="italic text-[#DB2777]">Menu</span> {{ $category->name }}
                        </h2>
                    </div>
                    @if($category->subtitle)
                        <p class="mt-1 text-xs sm:text-sm text-slate-500">{{ $category->subtitle }}</p>
                    @endif
                </div>
                <span class="text-xs font-semibold text-slate-400 font-[JetBrains_Mono]">
                    {{ $category->menuItems->count() }} pilihan
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($category->menuItems as $item)
                    @php
                        $hasMozza = str_contains(strtolower($item->name . ' ' . json_encode($item->variants) . ' ' . json_encode($item->addons)), 'mozarella')
                            || str_contains(strtolower($item->name . ' ' . json_encode($item->variants) . ' ' . json_encode($item->addons)), 'mozzarella');
                    @endphp
                    <article data-menu-card="{{ $item->id }}"
                             data-category="{{ $category->slug }}"
                             data-name="{{ strtolower($item->name . ' ' . $item->description) }}"
                             data-spicy="{{ $item->supports_spice_level ? '1' : '0' }}"
                             data-mozza="{{ $hasMozza ? '1' : '0' }}"
                             class="menu-card group bg-white rounded-2xl border border-[#E2E4FB] hover:border-[#DB2777]/40 hover:shadow-lg hover:shadow-slate-900/5 transition flex flex-col overflow-hidden {{ $item->is_available ? '' : 'opacity-65' }}">
                        <div class="relative aspect-[4/3] bg-[#EEF2FF] overflow-hidden cursor-pointer" onclick="openItemModal({{ $item->id }})">
                            <img src="{{ asset(ltrim($item->image_path ?: '/images/menu/hot-spicy.jpg', '/')) }}"
                                 alt="{{ $item->name }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-500">

                            @if($item->badge)
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-[#1E1B4B]/88 backdrop-blur-xs text-white text-[10px] font-extrabold uppercase tracking-wider">
                                    {{ $item->badge }}
                                </span>
                            @endif

                            @if($item->supports_spice_level)
                                <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full bg-[#DB2777]/90 text-white text-[10px] font-bold">
                                    Pilih Level
                                </span>
                            @elseif($item->has_takeaway_cup_fee)
                                <span class="absolute top-3 right-3 px-2 py-0.5 rounded-full bg-[#2563EB]/92 text-white text-[10px] font-bold">
                                    Segar
                                </span>
                            @endif

                            <div data-soldout-overlay="{{ $item->id }}"
                                 class="{{ $item->is_available ? 'hidden' : 'flex' }} absolute inset-0 bg-slate-950/60 backdrop-blur-[1px] items-center justify-center">
                                <span class="px-4 py-1.5 rounded-full bg-white text-[#DB2777] font-extrabold text-xs uppercase tracking-widest shadow">
                                    Habis Hari Ini
                                </span>
                            </div>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <h3 class="font-bold text-base text-[#1E1B4B] leading-snug">{{ $item->name }}</h3>
                                @if($item->description)
                                    <p class="mt-1 text-xs text-slate-500 line-clamp-2 leading-relaxed">{{ $item->description }}</p>
                                @endif

                                @if(!empty($item->variants))
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach(array_slice($item->variants, 0, 3) as $variant)
                                            <span class="px-2 py-0.5 rounded-md bg-[#F9F8FF] border border-[#E2E4FB] text-[10px] font-semibold text-slate-600">
                                                {{ $variant['name'] }}
                                                @if(($variant['price_delta'] ?? 0) > 0)
                                                    +{{ number_format($variant['price_delta'] / 1000, 0) }}K
                                                @endif
                                            </span>
                                        @endforeach
                                        @if(count($item->variants) > 3)
                                            <span class="px-2 py-0.5 rounded-md bg-[#F9F8FF] text-[10px] font-semibold text-slate-400">
                                                +{{ count($item->variants) - 3 }} opsi
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                @if(!empty($item->addons))
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach($item->addons as $addon)
                                            <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-[10px] font-semibold text-amber-800">
                                                + {{ $addon['name'] }} ({{ number_format($addon['price'] / 1000, 0) }}K)
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    @if(!empty($item->variants))
                                        <div class="text-[10px] text-slate-400 font-semibold uppercase">Mulai</div>
                                    @endif
                                    <div class="font-[JetBrains_Mono] text-base font-extrabold text-[#DB2777]">
                                        Rp {{ number_format($item->price, 0, ',', '.') }}
                                    </div>
                                </div>

                                @php
                                    $hasCustomOptions = !empty($item->variants) || !empty($item->addons) || $item->supports_spice_level;
                                @endphp
                                <div class="flex items-center gap-1.5">
                                    @if($hasCustomOptions)
                                        <button type="button"
                                                data-quick-btn="{{ $item->id }}"
                                                onclick="quickAddItem({{ $item->id }})"
                                                title="Tambah cepat varian standar"
                                                {{ $item->is_available ? '' : 'disabled' }}
                                                class="px-2.5 py-2 rounded-xl text-xs font-extrabold transition {{ $item->is_available ? 'bg-[#EEF2FF] hover:bg-[#2563EB] hover:text-white text-slate-800 cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed' }}">
                                            +1
                                        </button>
                                        <button type="button"
                                                data-order-btn="{{ $item->id }}"
                                                onclick="openItemModal({{ $item->id }})"
                                                {{ $item->is_available ? '' : 'disabled' }}
                                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $item->is_available ? 'bg-[#1E1B4B] hover:bg-[#DB2777] text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                            Pilih Opsi
                                        </button>
                                    @else
                                        <button type="button"
                                                data-order-btn="{{ $item->id }}"
                                                onclick="quickAddItem({{ $item->id }})"
                                                {{ $item->is_available ? '' : 'disabled' }}
                                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $item->is_available ? 'bg-[#1E1B4B] hover:bg-[#DB2777] text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                            + Tambah
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    <div id="empty-search-state" class="hidden py-16 text-center bg-white rounded-3xl border border-[#E2E4FB]">
        <div class="font-[Fraunces] text-2xl font-bold text-slate-800">Menu tidak ditemukan</div>
        <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain atau reset filter kategori.</p>
        <button type="button" onclick="resetMenuFilters()"
                class="mt-4 px-5 py-2.5 rounded-xl bg-[#DB2777] text-white text-xs font-bold cursor-pointer">
            Tampilkan Semua Menu
        </button>
    </div>
</main>

{{-- Bistro Footer --}}
<footer class="bg-[#1E1B4B] text-slate-300 py-8 px-4 sm:px-6 border-t border-slate-800 mb-16 sm:mb-0">
    <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs">
        <div>
            <div class="font-bold text-white text-sm">Doyanmakan<span class="text-[#F59E0B]">.Sbg</span></div>
            <div class="mt-1 text-slate-400">Instagram: @Doyanmakan.Sbg &middot; WhatsApp Order: 082219082533</div>
            <a href="https://maps.app.goo.gl/brxGogTbB9h2fFST9" target="_blank" rel="noopener"
               class="mt-2 inline-flex items-center gap-1.5 font-semibold text-[#F9A8D4] hover:text-white">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.250 7 13 7 13s7-7.750 7-13a7 7 0 0 0-7-7zm0 9.500A2.500 2.500 0 1 1 12 6.500a2.500 2.500 0 0 1 0 5z"/></svg>
                Lihat lokasi di Google Maps
            </a>
        </div>
        <div class="flex flex-wrap items-center gap-4">
            <a href="{{ route('customer.track.search') }}" class="hover:text-white font-semibold">Lacak Status Pesanan</a>
            <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white font-semibold">Login Admin / Kasir</a>
        </div>
    </div>
</footer>

{{-- Mobile Bottom Floating Cart Dock --}}
<div id="mobile-cart-dock" class="fixed bottom-4 inset-x-4 z-40 sm:hidden hidden">
    <button type="button" onclick="openCartDrawer()"
            class="w-full px-5 py-3.5 rounded-2xl bg-[#DB2777] text-white shadow-2xl shadow-[#DB2777]/40 flex items-center justify-between font-bold text-sm">
        <span class="flex items-center gap-2">
            <span id="mobile-cart-count" class="px-2 py-0.5 rounded-lg bg-white text-[#DB2777] font-[JetBrains_Mono] text-xs font-extrabold">0</span>
            <span>Lihat Keranjang</span>
        </span>
        <span id="mobile-cart-total" class="font-[JetBrains_Mono]">Rp 0</span>
    </button>
</div>

{{-- Dish Customizer Modal --}}
<div id="item-modal" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4">
    <div class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl overflow-hidden shadow-2xl max-h-[92vh] flex flex-col">
        <div class="relative h-44 bg-[#EEF2FF] shrink-0">
            <img id="modal-item-img" src="" alt="" class="w-full h-full object-cover">
            <button type="button" onclick="closeItemModal()"
                    class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white/90 hover:bg-white text-slate-800 font-bold flex items-center justify-center shadow cursor-pointer">
                &times;
            </button>
        </div>

        <div class="p-5 sm:p-6 overflow-y-auto space-y-5 flex-1">
            <div>
                <div id="modal-item-cat" class="text-[11px] font-bold uppercase tracking-wider text-[#2563EB]"></div>
                <h3 id="modal-item-name" class="mt-0.5 font-[Fraunces] text-2xl font-bold text-[#1E1B4B]"></h3>
                <p id="modal-item-desc" class="mt-1 text-xs text-slate-500 leading-relaxed"></p>
            </div>

            <div id="modal-variants-box" class="hidden">
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">Pilih Varian</label>
                <div id="modal-variants-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2"></div>
            </div>

            <div id="modal-addons-box" class="hidden">
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">Tambahan Topping</label>
                <div id="modal-addons-list" class="space-y-2"></div>
            </div>

            <div id="modal-spice-box" class="hidden">
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">Level Pedas</label>
                <div id="modal-spice-list" class="grid grid-cols-3 gap-2"></div>
            </div>

            <div id="modal-cup-note" class="hidden px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-800">
                Mode Take Away aktif: minuman dikenakan biaya cup +Rp 3.000/cup.
            </div>

            <div>
                <label for="modal-item-notes" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan Khusus (Opsional)
                </label>
                <input id="modal-item-notes" type="text" placeholder="Contoh: sambal dipisah, es sedikit, tanpa timun"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-medium outline-none focus:border-[#DB2777]">
            </div>
        </div>

        <div class="p-4 sm:p-5 border-t border-slate-100 bg-[#F9F8FF] flex items-center justify-between gap-3">
            <div class="inline-flex items-center rounded-xl bg-white border border-slate-200">
                <button type="button" onclick="adjustModalQty(-1)" class="w-10 h-10 font-bold text-lg text-slate-700 hover:text-[#DB2777] cursor-pointer">&minus;</button>
                <span id="modal-qty" class="w-8 text-center font-[JetBrains_Mono] font-extrabold text-sm">1</span>
                <button type="button" onclick="adjustModalQty(1)" class="w-10 h-10 font-bold text-lg text-slate-700 hover:text-[#DB2777] cursor-pointer">+</button>
            </div>
            <button type="button" onclick="confirmAddModalItem()"
                    class="flex-1 py-3 px-4 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white font-bold text-sm shadow-lg shadow-[#DB2777]/25 transition cursor-pointer flex items-center justify-between">
                <span>Tambah ke Pesanan</span>
                <span id="modal-total-price" class="font-[JetBrains_Mono]">Rp 0</span>
            </button>
        </div>
    </div>
</div>

{{-- Slide-Over Cart & Checkout Drawer --}}
<div id="cart-drawer" class="fixed inset-0 z-50 hidden justify-end bg-slate-950/60 backdrop-blur-xs">
    <div class="w-full max-w-md bg-white h-full flex flex-col shadow-2xl">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-[#F9F8FF]">
            <div>
                <h3 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Keranjang Pesanan</h3>
                <p id="cart-mode-summary" class="text-xs text-[#2563EB] font-semibold"></p>
            </div>
            <button type="button" onclick="closeCartDrawer()"
                    class="w-9 h-9 rounded-xl bg-white border border-slate-200 font-bold text-slate-700 hover:text-[#DB2777] cursor-pointer">
                &times;
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-5">
            <div id="cart-items-container" class="space-y-3"></div>
            <div id="cart-pairing-box" class="hidden p-3.5 rounded-2xl bg-[#2563EB]/8 border border-[#2563EB]/25 space-y-2">
                <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#1D4ED8]">Lengkapi dengan Minuman Segar</div>
                <div id="cart-pairing-list" class="grid grid-cols-2 gap-2"></div>
            </div>

            <div id="cart-checkout-form" class="hidden pt-4 border-t border-slate-200 space-y-3.5">
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Detail Pemesan (Tanpa Login)</h4>

                <div class="p-3 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] space-y-2.5">
                    <div class="grid grid-cols-2 gap-1.5">
                        <button type="button" id="cart-mode-dine-in" onclick="setOrderMode('dine_in')"
                                class="py-2 px-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
                            Makan di Tempat
                        </button>
                        <button type="button" id="cart-mode-take-away" onclick="setOrderMode('take_away')"
                                class="py-2 px-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
                            Bawa Pulang
                        </button>
                    </div>
                    <div id="cart-table-wrap">
                        <label for="cart-table-select" class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Nomor Meja *</label>
                        <select id="cart-table-select" onchange="selectTable(this.value)"
                                class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold outline-none focus:border-[#DB2777]">
                        </select>
                    </div>
                </div>

                <div>
                    <label for="checkout-name" class="block text-xs font-bold text-slate-700 mb-1">Nama Anda *</label>
                    <input id="checkout-name" type="text" placeholder="Contoh: Raka"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 text-sm font-medium outline-none focus:border-[#DB2777]">
                </div>

                <div>
                    <label for="checkout-phone" class="block text-xs font-bold text-slate-700 mb-1">No. WhatsApp (Opsional)</label>
                    <input id="checkout-phone" type="tel" inputmode="numeric" maxlength="15" oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="08xxxxxxxxxx"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 text-sm font-medium outline-none focus:border-[#DB2777]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Metode Pembayaran</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="tunai" checked class="sr-only peer">
                            <div class="py-2.5 px-2 rounded-xl border border-slate-200 text-center text-xs font-bold peer-checked:border-[#DB2777] peer-checked:bg-[#DB2777]/10 peer-checked:text-[#DB2777]">
                                Bayar Kasir
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="qris" class="sr-only peer">
                            <div class="py-2.5 px-2 rounded-xl border border-slate-200 text-center text-xs font-bold peer-checked:border-[#DB2777] peer-checked:bg-[#DB2777]/10 peer-checked:text-[#DB2777]">
                                QRIS
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="transfer" class="sr-only peer">
                            <div class="py-2.5 px-2 rounded-xl border border-slate-200 text-center text-xs font-bold peer-checked:border-[#DB2777] peer-checked:bg-[#DB2777]/10 peer-checked:text-[#DB2777]">
                                Transfer
                            </div>
                        </label>
                    </div>
<div id="transfer-info" class="hidden mt-2 p-3 rounded-xl bg-[#F9F8FF] border border-[#E2E4FB] text-xs">
    <div class="text-slate-500">Transfer ke Bank {{ config('doyanmakan.transfer_bank') }}</div>
    <div class="text-base font-extrabold font-[JetBrains_Mono] text-[#1E1B4B] select-all">{{ config('doyanmakan.transfer_account_number') }}</div>
    <div class="font-semibold text-slate-700">a.n. {{ config('doyanmakan.transfer_account_holder') }}</div>
</div>
<script>
    document.addEventListener('change', function (e) {
        if (e.target.name === 'payment_method') {
            document.getElementById('transfer-info').classList.toggle('hidden', e.target.value !== 'transfer');
        }
    });
</script>
                </div>

                <div>
                    <label for="checkout-notes" class="block text-xs font-bold text-slate-700 mb-1">Catatan ke Dapur (Opsional)</label>
                    <textarea id="checkout-notes" rows="2" placeholder="Contoh: makanan keluar barengan ya kak"
                              class="w-full px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-medium outline-none focus:border-[#DB2777]"></textarea>
                </div>

                <div id="checkout-error" class="hidden p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700"></div>
            </div>
        </div>

        <div id="cart-footer" class="p-5 border-t border-slate-200 bg-[#F9F8FF] space-y-3 hidden">
            <div class="space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal Menu</span>
                    <span id="cart-subtotal" class="font-[JetBrains_Mono] font-bold">Rp 0</span>
                </div>
                <div id="cart-takeaway-row" class="hidden justify-between text-amber-800 font-semibold">
                    <span>Biaya Cup Take Away (+3K/cup)</span>
                    <span id="cart-takeaway-fee" class="font-[JetBrains_Mono]">Rp 0</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-[#1E1B4B] pt-1.5 border-t border-slate-200">
                    <span>Total Bayar</span>
                    <span id="cart-grand-total" class="font-[JetBrains_Mono] text-[#DB2777]">Rp 0</span>
                </div>
            </div>

            <button type="button" id="submit-order-btn" onclick="submitCustomerOrder()"
                    class="w-full py-3.5 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white font-bold text-sm shadow-lg shadow-[#DB2777]/25 transition cursor-pointer">
                Kirim Pesanan ke Dapur Sekarang
            </button>
        </div>
    </div>
</div>

{{-- Toast Feedback --}}
<div id="toast-box" class="fixed top-20 right-4 z-50 space-y-2 pointer-events-none"></div>
@endsection

@push('scripts')
<script>
const MENU_CATALOG = @json($menuCatalog);
const INITIAL_PUBLIC_BOARD = @json($publicBoard);
const BASE_URL = {{ Js::from(rtrim(url('/'), '/')) }};
const ALL_TABLES = {{ Js::from($tables->map(fn ($t) => ['number' => $t->number, 'label' => $t->label, 'capacity' => $t->capacity])->values()) }};
const INITIAL_OCCUPIED_TABLES = {{ Js::from($tables->where('status', 'occupied')->pluck('number')->values()) }};
const INITIAL_EVENT_ID = {{ (int) $latestEventId }};
const SPICE_LEVELS = [
    'Level 0 (Tidak Pedas)',
    'Level 1 (Mild)',
    'Level 2 (Sedang)',
    'Level 3 (Pedas)',
    'Level 4 (Ekstra Pedas)',
    'Level 5 (Mampus!)'
];

let state = {
    orderType: localStorage.getItem('dm_order_type') || 'dine_in',
    tableNumber: localStorage.getItem('dm_table_number') || '',
    occupiedTables: new Set(INITIAL_OCCUPIED_TABLES),
    cart: JSON.parse(localStorage.getItem('dm_cart') || '[]'),
    trackedCodes: JSON.parse(localStorage.getItem('dm_tracked_orders') || '[]'),
    lastTrackedStatuses: {},
    activeCategory: 'all',
    quickTag: null,
    modalItemId: null,
    modalVariantIndex: 0,
    modalAddons: new Set(),
    modalSpice: 'Level 2 (Sedang)',
    modalQty: 1,
};

let realtimeClient = null;

function ensureAvailableTable() {
    if (state.tableNumber && !state.occupiedTables.has(state.tableNumber)) {
        return;
    }
    const firstFree = ALL_TABLES.find(t => !state.occupiedTables.has(t.number));
    state.tableNumber = firstFree ? firstFree.number : '';
    if (state.tableNumber) {
        localStorage.setItem('dm_table_number', state.tableNumber);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    ensureAvailableTable();
    renderModeAndTables();
    renderPublicBoard(INITIAL_PUBLIC_BOARD);
    renderCart();
    startRealtime();
});

function startRealtime() {
    realtimeClient = new DoyanmakanRealtime({
        endpoint: '{{ route("realtime.customer") }}',
        initialEventId: INITIAL_EVENT_ID,
        intervalMs: 1400,
        buildQuery: () => {
            if (state.trackedCodes.length === 0) return '';
            return 'codes=' + encodeURIComponent(state.trackedCodes.join(','));
        },
        onSnapshot: (data) => {
            if (data.kitchen) {
                document.getElementById('kitchen-status-text').textContent =
                    `Dapur Live · ${data.kitchen.active_queue} antrian (~${data.kitchen.estimated_minutes} mnt)`;
            }
            if (data.public_board) {
                renderPublicBoard(data.public_board);
            }
            if (data.occupied_tables) {
                state.occupiedTables = new Set(data.occupied_tables);
                ensureAvailableTable();
                renderTablePills();
                renderCartModeControls();
            }
            if (data.menu_availability) {
                applyLiveMenuAvailability(data.menu_availability);
            }
            if (data.tracked_orders) {
                renderTrackedStrip(data.tracked_orders);
            }
        }
    }).start();
}

function setOrderMode(mode) {
    state.orderType = mode;
    localStorage.setItem('dm_order_type', mode);
    renderModeAndTables();
    renderCart();
}

function selectTable(num) {
    if (!num || state.occupiedTables.has(num)) {
        showToast(`Meja ${num} sedang terisi. Silakan pilih meja kosong.`);
        return;
    }
    state.tableNumber = num;
    localStorage.setItem('dm_table_number', num);
    renderTablePills();
    renderCart();
}

function renderModeAndTables() {
    const dineBtn = document.getElementById('mode-btn-dine-in');
    const takeBtn = document.getElementById('mode-btn-take-away');
    const tablePanel = document.getElementById('table-selector-panel');
    const ruleNote = document.getElementById('takeaway-rule-note');

    if (state.orderType === 'dine_in') {
        ensureAvailableTable();
        dineBtn.className = 'px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#1E1B4B] text-white shadow-xs';
        takeBtn.className = 'px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer text-slate-600 hover:text-[#1E1B4B]';
        tablePanel.classList.remove('hidden');
        ruleNote.classList.add('hidden');
    } else {
        takeBtn.className = 'px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#DB2777] text-white shadow-xs';
        dineBtn.className = 'px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer text-slate-600 hover:text-[#1E1B4B]';
        tablePanel.classList.add('hidden');
        ruleNote.classList.remove('hidden');
    }
    renderTablePills();
    renderCartModeControls();
}

function renderTablePills() {
    document.querySelectorAll('.table-pill').forEach(btn => {
        const num = btn.dataset.tableNumber;
        const isOccupied = state.occupiedTables.has(num);
        const isSelected = !isOccupied && state.tableNumber === num;
        const subEl = btn.querySelector(`[data-table-sub="${num}"]`);

        btn.disabled = isOccupied;
        if (isOccupied) {
            btn.className = 'table-pill py-2 px-1 rounded-xl border text-center font-[JetBrains_Mono] text-xs font-bold transition cursor-not-allowed bg-amber-50 text-amber-700 border-amber-200 opacity-70';
            if (subEl) subEl.textContent = 'Terisi';
        } else if (isSelected) {
            btn.className = 'table-pill py-2 px-1 rounded-xl border text-center font-[JetBrains_Mono] text-xs font-bold transition cursor-pointer bg-[#DB2777] text-white border-[#DB2777] shadow-sm';
            if (subEl) subEl.textContent = 'Dipilih';
        } else {
            btn.className = 'table-pill py-2 px-1 rounded-xl border text-center font-[JetBrains_Mono] text-xs font-bold transition cursor-pointer bg-[#F9F8FF] text-slate-700 border-[#E2E4FB] hover:border-[#2563EB]';
            if (subEl) subEl.textContent = 'Kosong';
        }
    });
}

function renderCartModeControls() {
    const dineBtn = document.getElementById('cart-mode-dine-in');
    const takeBtn = document.getElementById('cart-mode-take-away');
    const tableWrap = document.getElementById('cart-table-wrap');
    const selectEl = document.getElementById('cart-table-select');
    if (!dineBtn || !takeBtn || !tableWrap || !selectEl) return;

    if (state.orderType === 'dine_in') {
        dineBtn.className = 'py-2 px-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#1E1B4B] text-white';
        takeBtn.className = 'py-2 px-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-white border border-slate-200 text-slate-600';
        tableWrap.classList.remove('hidden');
    } else {
        takeBtn.className = 'py-2 px-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-[#DB2777] text-white';
        dineBtn.className = 'py-2 px-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer bg-white border border-slate-200 text-slate-600';
        tableWrap.classList.add('hidden');
    }

    const freeCount = ALL_TABLES.filter(t => !state.occupiedTables.has(t.number)).length;
    if (freeCount === 0) {
        selectEl.innerHTML = '<option value="">Semua meja sedang terisi (pilih Bawa Pulang)</option>';
    } else {
        selectEl.innerHTML = ALL_TABLES.map(t => {
            const occupied = state.occupiedTables.has(t.number);
            const selected = !occupied && state.tableNumber === t.number ? 'selected' : '';
            const disabled = occupied ? 'disabled' : '';
            const statusText = occupied ? 'Terisi' : `Kosong · ${t.capacity} kursi`;
            return `<option value="${t.number}" ${selected} ${disabled}>${t.label} (${statusText})</option>`;
        }).join('');
    }
}

function filterCategory(slug) {
    state.activeCategory = slug;
    document.querySelectorAll('.cat-tab').forEach(btn => {
        const active = btn.dataset.catBtn === slug;
        btn.className = active
            ? 'cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-[#1E1B4B] text-white'
            : 'cat-tab shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer bg-white border border-[#E2E4FB] text-slate-700 hover:border-[#DB2777]';
    });
    applyMenuFilters();
}

function toggleQuickTag(tag) {
    state.quickTag = state.quickTag === tag ? null : tag;
    document.getElementById('chip-mozzarella').classList.toggle('bg-[#F59E0B]', state.quickTag === 'mozzarella');
    document.getElementById('chip-mozzarella').classList.toggle('text-white', state.quickTag === 'mozzarella');
    document.getElementById('chip-spicy').classList.toggle('bg-[#DB2777]', state.quickTag === 'spicy');
    document.getElementById('chip-spicy').classList.toggle('text-white', state.quickTag === 'spicy');
    applyMenuFilters();
}

function resetMenuFilters() {
    document.getElementById('menu-search').value = '';
    state.quickTag = null;
    document.getElementById('chip-mozzarella').classList.remove('bg-[#F59E0B]', 'text-white');
    document.getElementById('chip-spicy').classList.remove('bg-[#DB2777]', 'text-white');
    filterCategory('all');
}

function applyMenuFilters() {
    const q = (document.getElementById('menu-search').value || '').trim().toLowerCase();
    let visibleCount = 0;

    document.querySelectorAll('.category-section').forEach(section => {
        const sectionSlug = section.dataset.categorySlug;
        const catMatches = state.activeCategory === 'all' || state.activeCategory === sectionSlug;
        let sectionVisible = 0;

        section.querySelectorAll('.menu-card').forEach(card => {
            const nameMatch = !q || card.dataset.name.includes(q);
            const tagMatch = !state.quickTag
                || (state.quickTag === 'mozzarella' && card.dataset.mozza === '1')
                || (state.quickTag === 'spicy' && card.dataset.spicy === '1');

            const show = catMatches && nameMatch && tagMatch;
            card.classList.toggle('hidden', !show);
            if (show) {
                sectionVisible++;
                visibleCount++;
            }
        });

        section.classList.toggle('hidden', sectionVisible === 0);
    });

    document.getElementById('empty-search-state').classList.toggle('hidden', visibleCount > 0);
}

function applyLiveMenuAvailability(availabilityMap) {
    Object.entries(availabilityMap).forEach(([idStr, isAvailable]) => {
        const id = Number(idStr);
        if (!MENU_CATALOG[id]) return;
        MENU_CATALOG[id].is_available = Boolean(isAvailable);

        const card = document.querySelector(`[data-menu-card="${id}"]`);
        const overlay = document.querySelector(`[data-soldout-overlay="${id}"]`);
        const btn = document.querySelector(`[data-order-btn="${id}"]`);

        if (card) card.classList.toggle('opacity-65', !isAvailable);
        if (overlay) {
            overlay.classList.toggle('hidden', isAvailable);
            overlay.classList.toggle('flex', !isAvailable);
        }
        if (btn) {
            btn.disabled = !isAvailable;
            btn.className = isAvailable
                ? 'px-3.5 py-2 rounded-xl text-xs font-bold transition bg-[#1E1B4B] hover:bg-[#DB2777] text-white cursor-pointer'
                : 'px-3.5 py-2 rounded-xl text-xs font-bold transition bg-slate-200 text-slate-400 cursor-not-allowed';
        }
        const quickBtn = document.querySelector(`[data-quick-btn="${id}"]`);
        if (quickBtn) {
            quickBtn.disabled = !isAvailable;
            quickBtn.className = isAvailable
                ? 'px-2.5 py-2 rounded-xl text-xs font-extrabold transition bg-[#EEF2FF] hover:bg-[#2563EB] hover:text-white text-slate-800 cursor-pointer'
                : 'px-2.5 py-2 rounded-xl text-xs font-extrabold transition bg-slate-100 text-slate-300 cursor-not-allowed';
        }
    });
}

function quickAddItem(itemId) {
    const item = MENU_CATALOG[itemId];
    if (!item || !item.is_available) return;

    const defaultVariant = (item.variants && item.variants[0]) ? item.variants[0] : null;
    const defaultSpice = item.supports_spice_level ? 'Level 2 (Sedang)' : null;
    const baseUnit = Number(item.price) + (defaultVariant ? Number(defaultVariant.price_delta || 0) : 0);
    const signature = JSON.stringify([item.id, defaultVariant?.name || '', [], defaultSpice || '', '']);

    const existing = state.cart.find(c => c.signature === signature);
    if (existing) {
        existing.quantity += 1;
    } else {
        state.cart.push({
            signature,
            menu_item_id: item.id,
            name: item.name,
            variant_name: defaultVariant ? defaultVariant.name : null,
            addons: [],
            spice_level: defaultSpice,
            notes: null,
            unit_price: baseUnit,
            has_takeaway_cup_fee: Boolean(item.has_takeaway_cup_fee),
            quantity: 1,
        });
    }

    saveCart();
    renderCart();
    showToast(`+1 ${item.name} masuk keranjang`);
}

function renderPublicBoard(board) {
    const container = document.getElementById('public-queue-items');
    if (!container) return;

    if (!board || board.length === 0) {
        container.innerHTML = `<span class="text-xs text-slate-400 font-medium">Dapur siap menerima pesanan baru Anda!</span>`;
        return;
    }

    const styles = {
        siap: 'bg-emerald-50 border-emerald-200 text-emerald-900',
        diproses: 'bg-pink-50 border-pink-200 text-pink-900',
        pending: 'bg-amber-50 border-amber-200 text-amber-900',
    };

    container.innerHTML = board.map(row => `
        <a href="${BASE_URL}/lacak/${encodeURIComponent(row.order_code)}"
           class="shrink-0 inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs transition hover:shadow-xs ${styles[row.status] || 'bg-slate-50 border-slate-200'}">
            <span class="font-[JetBrains_Mono] font-extrabold">${escapeHtml(row.order_code)}</span>
            <span class="font-semibold">${escapeHtml(row.display_name)}</span>
            <span class="text-[10px] opacity-75">(${row.order_type === 'dine_in' ? 'Meja ' + escapeHtml(row.table_number || '-') : 'Take Away'})</span>
            <span class="px-1.5 py-0.5 rounded-md bg-white/80 text-[10px] font-extrabold">${escapeHtml(row.status_label)}</span>
        </a>
    `).join('');
}

function openItemModal(itemId) {
    const item = MENU_CATALOG[itemId];
    if (!item || !item.is_available) return;

    state.modalItemId = itemId;
    state.modalVariantIndex = 0;
    state.modalAddons = new Set();
    state.modalSpice = 'Level 2 (Sedang)';
    state.modalQty = 1;

    document.getElementById('modal-item-img').src = item.image_path;
    document.getElementById('modal-item-cat').textContent = item.category_name;
    document.getElementById('modal-item-name').textContent = item.name;
    document.getElementById('modal-item-desc').textContent = item.description || '';
    document.getElementById('modal-item-notes').value = '';
    document.getElementById('modal-qty').textContent = '1';

    // Variants
    const varBox = document.getElementById('modal-variants-box');
    const varList = document.getElementById('modal-variants-list');
    if (item.variants && item.variants.length > 0) {
        varBox.classList.remove('hidden');
        varList.innerHTML = item.variants.map((v, idx) => {
            const delta = Number(v.price_delta || 0);
            return `
                <button type="button" onclick="selectModalVariant(${idx})" id="modal-var-${idx}"
                        class="p-3 rounded-xl border text-left transition cursor-pointer">
                    <div class="text-xs font-bold text-[#1E1B4B]">${escapeHtml(v.name)}</div>
                    <div class="text-[11px] font-[JetBrains_Mono] text-[#DB2777] font-bold">
                        ${delta > 0 ? '+' + formatRupiah(delta) : 'Harga standar'}
                    </div>
                </button>
            `;
        }).join('');
        renderModalVariantSelection();
    } else {
        varBox.classList.add('hidden');
        varList.innerHTML = '';
    }

    // Addons
    const addonBox = document.getElementById('modal-addons-box');
    const addonList = document.getElementById('modal-addons-list');
    if (item.addons && item.addons.length > 0) {
        addonBox.classList.remove('hidden');
        addonList.innerHTML = item.addons.map((a, idx) => `
            <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-[#F59E0B] cursor-pointer">
                <span class="flex items-center gap-2.5 text-xs font-bold text-[#1E1B4B]">
                    <input type="checkbox" onchange="toggleModalAddon('${escapeHtml(a.name)}', this.checked)" class="rounded text-[#DB2777] focus:ring-[#DB2777]">
                    <span>${escapeHtml(a.name)}</span>
                </span>
                <span class="font-[JetBrains_Mono] text-xs font-bold text-[#DB2777]">+${formatRupiah(a.price)}</span>
            </label>
        `).join('');
    } else {
        addonBox.classList.add('hidden');
        addonList.innerHTML = '';
    }

    // Spice levels
    const spiceBox = document.getElementById('modal-spice-box');
    const spiceList = document.getElementById('modal-spice-list');
    if (item.supports_spice_level) {
        spiceBox.classList.remove('hidden');
        spiceList.innerHTML = SPICE_LEVELS.map(lvl => `
            <button type="button" onclick="selectModalSpice('${escapeHtml(lvl)}')" data-spice-btn="${escapeHtml(lvl)}"
                    class="px-2.5 py-2 rounded-xl border text-[11px] font-bold text-center transition cursor-pointer">
                ${escapeHtml(lvl)}
            </button>
        `).join('');
        renderModalSpiceSelection();
    } else {
        spiceBox.classList.add('hidden');
    }

    document.getElementById('modal-cup-note').classList.toggle(
        'hidden',
        !(item.has_takeaway_cup_fee && state.orderType === 'take_away')
    );

    updateModalTotal();
    const modal = document.getElementById('item-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeItemModal() {
    const modal = document.getElementById('item-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function selectModalVariant(idx) {
    state.modalVariantIndex = idx;
    renderModalVariantSelection();
    updateModalTotal();
}

function renderModalVariantSelection() {
    const item = MENU_CATALOG[state.modalItemId];
    if (!item || !item.variants) return;
    item.variants.forEach((_, idx) => {
        const el = document.getElementById(`modal-var-${idx}`);
        if (!el) return;
        const active = idx === state.modalVariantIndex;
        el.className = active
            ? 'p-3 rounded-xl border-2 border-[#DB2777] bg-[#DB2777]/5 text-left transition cursor-pointer'
            : 'p-3 rounded-xl border border-slate-200 hover:border-slate-400 text-left transition cursor-pointer';
    });
}

function toggleModalAddon(name, checked) {
    if (checked) state.modalAddons.add(name);
    else state.modalAddons.delete(name);
    updateModalTotal();
}

function selectModalSpice(level) {
    state.modalSpice = level;
    renderModalSpiceSelection();
}

function renderModalSpiceSelection() {
    document.querySelectorAll('[data-spice-btn]').forEach(btn => {
        const active = btn.dataset.spiceBtn === state.modalSpice;
        btn.className = active
            ? 'px-2.5 py-2 rounded-xl border border-[#DB2777] bg-[#DB2777] text-white text-[11px] font-bold text-center transition cursor-pointer'
            : 'px-2.5 py-2 rounded-xl border border-slate-200 bg-[#F9F8FF] text-slate-700 text-[11px] font-bold text-center transition cursor-pointer';
    });
}

function adjustModalQty(delta) {
    state.modalQty = Math.max(1, Math.min(25, state.modalQty + delta));
    document.getElementById('modal-qty').textContent = state.modalQty;
    updateModalTotal();
}

function computeModalUnitPrice() {
    const item = MENU_CATALOG[state.modalItemId];
    if (!item) return 0;
    let unit = Number(item.price);
    if (item.variants && item.variants[state.modalVariantIndex]) {
        unit += Number(item.variants[state.modalVariantIndex].price_delta || 0);
    }
    if (item.addons) {
        item.addons.forEach(a => {
            if (state.modalAddons.has(a.name)) unit += Number(a.price || 0);
        });
    }
    if (item.has_takeaway_cup_fee && state.orderType === 'take_away') {
        unit += 3000;
    }
    return unit;
}

function updateModalTotal() {
    const total = computeModalUnitPrice() * state.modalQty;
    document.getElementById('modal-total-price').textContent = formatRupiah(total);
}

function confirmAddModalItem() {
    const item = MENU_CATALOG[state.modalItemId];
    if (!item) return;

    const variant = (item.variants && item.variants[state.modalVariantIndex])
        ? item.variants[state.modalVariantIndex]
        : null;

    const addonsList = Array.from(state.modalAddons).sort();
    const spice = item.supports_spice_level ? state.modalSpice : null;
    const notes = document.getElementById('modal-item-notes').value.trim();

    let baseUnit = Number(item.price) + (variant ? Number(variant.price_delta || 0) : 0);
    if (item.addons) {
        item.addons.forEach(a => {
            if (state.modalAddons.has(a.name)) baseUnit += Number(a.price || 0);
        });
    }

    const signature = JSON.stringify([item.id, variant?.name || '', addonsList, spice || '', notes]);
    const existing = state.cart.find(c => c.signature === signature);

    if (existing) {
        existing.quantity += state.modalQty;
    } else {
        state.cart.push({
            signature,
            menu_item_id: item.id,
            name: item.name,
            variant_name: variant ? variant.name : null,
            addons: addonsList,
            spice_level: spice,
            notes: notes || null,
            unit_price: baseUnit,
            has_takeaway_cup_fee: Boolean(item.has_takeaway_cup_fee),
            quantity: state.modalQty,
        });
    }

    saveCart();
    renderCart();
    closeItemModal();
    showToast(`Ditambahkan: ${state.modalQty}x ${item.name}`);
}

function saveCart() {
    localStorage.setItem('dm_cart', JSON.stringify(state.cart));
}

function changeCartQty(index, delta) {
    if (!state.cart[index]) return;
    state.cart[index].quantity += delta;
    if (state.cart[index].quantity <= 0) {
        state.cart.splice(index, 1);
    }
    saveCart();
    renderCart();
}

function renderCart() {
    const totalQty = state.cart.reduce((sum, i) => sum + i.quantity, 0);
    let subtotal = 0;
    let cupFeeTotal = 0;

    state.cart.forEach(i => {
        subtotal += i.unit_price * i.quantity;
        if (state.orderType === 'take_away' && i.has_takeaway_cup_fee) {
            cupFeeTotal += 3000 * i.quantity;
        }
    });

    const grandTotal = subtotal + cupFeeTotal;

    document.getElementById('header-cart-badge').textContent = totalQty;
    document.getElementById('mobile-cart-count').textContent = totalQty;
    document.getElementById('mobile-cart-total').textContent = formatRupiah(grandTotal);
    document.getElementById('mobile-cart-dock').classList.toggle('hidden', totalQty === 0);

    document.getElementById('cart-mode-summary').textContent = state.orderType === 'dine_in'
        ? (state.tableNumber ? `Makan di Tempat · Meja ${state.tableNumber}` : 'Makan di Tempat · Pilih Meja')
        : 'Bawa Pulang (Take Away)';
    renderCartModeControls();

    const container = document.getElementById('cart-items-container');
    const pairingBox = document.getElementById('cart-pairing-box');
    const pairingList = document.getElementById('cart-pairing-list');
    const checkoutForm = document.getElementById('cart-checkout-form');
    const footer = document.getElementById('cart-footer');

    if (state.cart.length === 0) {
        container.innerHTML = `
            <div class="py-12 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] flex items-center justify-center text-slate-400 mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <div class="font-bold text-sm text-slate-700">Keranjang masih kosong</div>
                <p class="mt-1 text-xs text-slate-500">Pilih menu favorit Anda untuk langsung dipesan.</p>
            </div>
        `;
        pairingBox.classList.add('hidden');
        checkoutForm.classList.add('hidden');
        footer.classList.add('hidden');
        return;
    }

    const hasDrink = state.cart.some(c => {
        const m = MENU_CATALOG[c.menu_item_id];
        return m && m.category_slug === 'drink-menu';
    });
    const drinkSuggestions = Object.values(MENU_CATALOG)
        .filter(m => m.category_slug === 'drink-menu' && m.is_available)
        .slice(0, 2);

    if (!hasDrink && drinkSuggestions.length > 0) {
        pairingBox.classList.remove('hidden');
        pairingList.innerHTML = drinkSuggestions.map(d => `
            <button type="button" onclick="quickAddItem(${d.id})"
                    class="p-2.5 rounded-xl bg-white border border-[#E2E4FB] hover:border-[#2563EB] text-left transition cursor-pointer">
                <div class="text-xs font-bold text-[#1E1B4B] truncate">${escapeHtml(d.name)}</div>
                <div class="flex items-center justify-between mt-1">
                    <span class="font-[JetBrains_Mono] text-[11px] font-bold text-[#2563EB]">${formatRupiah(d.price)}</span>
                    <span class="text-[10px] font-extrabold text-[#DB2777]">+ Tambah</span>
                </div>
            </button>
        `).join('');
    } else {
        pairingBox.classList.add('hidden');
    }

    container.innerHTML = state.cart.map((item, idx) => {
        const cupNote = (state.orderType === 'take_away' && item.has_takeaway_cup_fee)
            ? `<div class="text-[10px] font-semibold text-amber-700">+ Cup Take Away Rp 3.000/cup</div>`
            : '';
        const extras = [
            item.variant_name,
            ...(item.addons || []),
            item.spice_level,
        ].filter(Boolean).join(' · ');

        return `
            <div class="p-3.5 rounded-2xl bg-[#F9F8FF] border border-[#E2E4FB] flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-sm text-[#1E1B4B]">${escapeHtml(item.name)}</div>
                    ${extras ? `<div class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(extras)}</div>` : ''}
                    ${item.notes ? `<div class="text-[11px] text-[#DB2777] italic mt-0.5">"${escapeHtml(item.notes)}"</div>` : ''}
                    ${cupNote}
                    <div class="mt-1.5 font-[JetBrains_Mono] text-xs font-extrabold text-[#DB2777]">
                        ${formatRupiah(item.unit_price * item.quantity)}
                    </div>
                </div>
                <div class="inline-flex items-center rounded-xl bg-white border border-slate-200 shrink-0">
                    <button type="button" onclick="changeCartQty(${idx}, -1)" class="w-7 h-7 font-bold text-slate-600 hover:text-[#DB2777] cursor-pointer">&minus;</button>
                    <span class="w-6 text-center font-[JetBrains_Mono] text-xs font-extrabold">${item.quantity}</span>
                    <button type="button" onclick="changeCartQty(${idx}, 1)" class="w-7 h-7 font-bold text-slate-600 hover:text-[#DB2777] cursor-pointer">+</button>
                </div>
            </div>
        `;
    }).join('');

    checkoutForm.classList.remove('hidden');
    footer.classList.remove('hidden');
    document.getElementById('cart-subtotal').textContent = formatRupiah(subtotal);
    const takeRow = document.getElementById('cart-takeaway-row');
    if (cupFeeTotal > 0) {
        takeRow.classList.remove('hidden');
        takeRow.classList.add('flex');
        document.getElementById('cart-takeaway-fee').textContent = formatRupiah(cupFeeTotal);
    } else {
        takeRow.classList.add('hidden');
        takeRow.classList.remove('flex');
    }
    document.getElementById('cart-grand-total').textContent = formatRupiah(grandTotal);
}

function openCartDrawer() {
    const drawer = document.getElementById('cart-drawer');
    drawer.classList.remove('hidden');
    drawer.classList.add('flex');
}

function closeCartDrawer() {
    const drawer = document.getElementById('cart-drawer');
    drawer.classList.add('hidden');
    drawer.classList.remove('flex');
}

async function submitCustomerOrder() {
    const errBox = document.getElementById('checkout-error');
    errBox.classList.add('hidden');

    const name = document.getElementById('checkout-name').value.trim();
    if (!name) {
        errBox.textContent = 'Mohon isi nama Anda agar pesanan mudah dipanggil.';
        errBox.classList.remove('hidden');
        document.getElementById('checkout-name').focus();
        return;
    }

    if (state.orderType === 'dine_in' && (!state.tableNumber || state.occupiedTables.has(state.tableNumber))) {
        errBox.textContent = 'Pilih meja yang masih kosong untuk Makan di Tempat, atau ubah ke Bawa Pulang.';
        errBox.classList.remove('hidden');
        return;
    }

    const btn = document.getElementById('submit-order-btn');
    btn.disabled = true;
    btn.textContent = 'Mengirim ke Dapur...';

    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'tunai';

    try {
        const response = await fetch('{{ route("customer.orders.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                customer_name: name,
                customer_phone: document.getElementById('checkout-phone').value.trim() || null,
                order_type: state.orderType,
                table_number: state.orderType === 'dine_in' ? state.tableNumber : null,
                payment_method: paymentMethod,
                notes: document.getElementById('checkout-notes').value.trim() || null,
                items: state.cart.map(i => ({
                    menu_item_id: i.menu_item_id,
                    quantity: i.quantity,
                    variant_name: i.variant_name,
                    addons: i.addons,
                    spice_level: i.spice_level,
                    notes: i.notes,
                })),
            }),
        });

        const payload = await response.json();
        if (!response.ok) {
            const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
            throw new Error(firstErr || 'Gagal mengirim pesanan.');
        }

        const code = payload.order.order_code;
        state.trackedCodes = [code, ...state.trackedCodes.filter(c => c !== code)].slice(0, 4);
        localStorage.setItem('dm_tracked_orders', JSON.stringify(state.trackedCodes));

        state.cart = [];
        saveCart();
        renderCart();
        closeCartDrawer();

        if (realtimeClient) {
            realtimeClient.broadcastPulse('order.created');
        }

        window.location.href = payload.track_url;
    } catch (error) {
        errBox.textContent = error.message;
        errBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Kirim Pesanan ke Dapur Sekarang';
    }
}

function renderTrackedStrip(orders) {
    const strip = document.getElementById('active-orders-strip');
    const active = orders.filter(o => o.status !== 'dibatalkan');
    if (active.length === 0) {
        strip.classList.add('hidden');
        return;
    }

    active.forEach(o => {
        const prev = state.lastTrackedStatuses[o.order_code];
        if (prev && prev !== o.status && o.status === 'siap') {
            window.DoyanmakanSound.playSoftPing();
            showToast(`Pesanan ${o.order_code} SIAP DISAJIKAN!`);
        }
        state.lastTrackedStatuses[o.order_code] = o.status;
    });

    const badgeMap = {
        pending: 'bg-amber-100 text-amber-800',
        diproses: 'bg-pink-100 text-pink-800',
        siap: 'bg-emerald-100 text-emerald-800',
        selesai: 'bg-slate-100 text-slate-700',
    };

    strip.classList.remove('hidden');
    strip.innerHTML = active.map(o => `
        <a href="${BASE_URL}/lacak/${encodeURIComponent(o.order_code)}"
           class="p-3.5 rounded-2xl bg-white border border-[#E2E4FB] hover:border-[#2563EB] shadow-xs flex items-center justify-between gap-3 transition">
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-[JetBrains_Mono] text-xs font-extrabold text-[#1E1B4B]">${escapeHtml(o.order_code)}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badgeMap[o.status] || 'bg-slate-100'}">${escapeHtml(o.status_label)}</span>
                </div>
                <div class="text-xs text-slate-500 mt-0.5">${escapeHtml(o.customer_name)} &middot; ${formatRupiah(o.total_amount)}</div>
            </div>
            <span class="text-xs font-bold text-[#2563EB]">Lacak &rarr;</span>
        </a>
    `).join('');
}

function showToast(msg) {
    const box = document.getElementById('toast-box');
    const el = document.createElement('div');
    el.className = 'px-4 py-2.5 rounded-xl bg-[#1E1B4B] text-white text-xs font-bold shadow-xl border border-slate-700';
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(() => el.remove(), 3200);
}
</script>
@endpush
