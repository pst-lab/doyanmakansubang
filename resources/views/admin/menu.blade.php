@extends('layouts.staff')

@section('title', 'Kelola Menu — Admin Doyanmakan.Sbg')

@section('content')
<div class="p-4 sm:p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-[Fraunces] text-2xl sm:text-3xl font-bold text-[#1E1B4B]">Studio Katalog Menu</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Tambah, edit harga/varian, atau tandai menu habis — perubahan langsung sinkron ke halaman pelanggan.</p>
        </div>
        <button type="button" onclick="openCreateMenuModal()"
                class="px-5 py-2.5 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white text-xs font-extrabold shadow-md shadow-[#DB2777]/25 cursor-pointer transition">
            + Tambah Menu Baru
        </button>
    </div>

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('admin.menu') }}" class="bg-white rounded-2xl border border-[#E2E4FB] p-4 flex flex-wrap items-center gap-3">
        <select name="category_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-bold">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected($selectedCategoryId == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama menu..."
               class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 text-xs font-medium outline-none">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#1E1B4B] text-white text-xs font-bold cursor-pointer">Filter</button>
        @if($selectedCategoryId || $search !== '')
            <a href="{{ route('admin.menu') }}" class="text-xs font-bold text-slate-500 hover:text-[#DB2777]">Reset</a>
        @endif
    </form>

    {{-- Menu Table --}}
    <div class="bg-white rounded-3xl border border-[#E2E4FB] overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F9F8FF] border-b border-[#E2E4FB] text-[11px] uppercase text-slate-500">
                    <tr>
                        <th class="py-3 px-4">Menu</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Harga Dasar</th>
                        <th class="py-3 px-4">Opsi / Pedas</th>
                        <th class="py-3 px-4">Status Live</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($menuItems as $item)
                        @php
                            $variantsText = collect($item->variants ?? [])->map(fn ($v) => ($v['name'] ?? '') . '|' . ($v['price_delta'] ?? 0))->implode("\n");
                            $addonsText = collect($item->addons ?? [])->map(fn ($a) => ($a['name'] ?? '') . '|' . ($a['price'] ?? 0))->implode("\n");
                            $itemPayload = [
                                'id' => $item->id,
                                'category_id' => $item->category_id,
                                'name' => $item->name,
                                'price' => $item->price,
                                'description' => $item->description,
                                'badge' => $item->badge,
                                'image_path' => $item->image_path,
                                'supports_spice_level' => (bool) $item->supports_spice_level,
                                'has_takeaway_cup_fee' => (bool) $item->has_takeaway_cup_fee,
                                'is_available' => (bool) $item->is_available,
                                'is_featured' => (bool) $item->is_featured,
                                'variants_text' => $variantsText,
                                'addons_text' => $addonsText,
                            ];
                        @endphp
                        <tr class="hover:bg-[#F9F8FF]/60">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ asset(ltrim($item->image_path ?: '/images/menu/hot-spicy.jpg', '/')) }}" alt="{{ $item->name }}" class="w-11 h-11 rounded-xl object-cover shrink-0 border border-slate-200">
                                    <div>
                                        <div class="font-bold text-sm text-[#1E1B4B]">{{ $item->name }}</div>
                                        @if($item->badge)
                                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">{{ $item->badge }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-600">{{ $item->category->name }}</td>
                            <td class="py-3 px-4 font-[JetBrains_Mono] font-extrabold text-[#DB2777]">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                            <td class="py-3 px-4 text-slate-500">
                                @if($item->supports_spice_level)<span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-semibold mr-1">Level Pedas</span>@endif
                                @if(!empty($item->variants))<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold mr-1">{{ count($item->variants) }} Varian</span>@endif
                                @if(!empty($item->addons))<span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-semibold">{{ count($item->addons) }} Add-on</span>@endif
                                @if($item->has_takeaway_cup_fee)<span class="px-2 py-0.5 rounded bg-blue-50 text-blue-800 font-semibold">Cup +3K</span>@endif
                            </td>
                            <td class="py-3 px-4">
                                <form method="POST" action="{{ route('admin.menu.toggle', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1 rounded-full text-[11px] font-extrabold cursor-pointer transition {{ $item->is_available ? 'bg-emerald-100 text-emerald-800 hover:bg-red-100 hover:text-red-700' : 'bg-red-100 text-red-700 hover:bg-emerald-100 hover:text-emerald-800' }}">
                                        {{ $item->is_available ? 'Tersedia' : 'Habis' }}
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" data-item='@json($itemPayload)' onclick="openEditMenuModal(JSON.parse(this.dataset.item))"
                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#1E1B4B] hover:text-white font-bold transition cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.menu.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus menu {{ addslashes($item->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Create / Edit Menu Modal --}}
<div id="menu-crud-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 bg-[#F9F8FF] border-b border-[#E2E4FB] flex items-center justify-between">
            <h3 id="menu-modal-title" class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Tambah Menu Baru</h3>
            <button type="button" onclick="closeMenuModal()" class="w-8 h-8 rounded-lg bg-white border border-slate-200 font-bold text-slate-600 cursor-pointer">&times;</button>
        </div>

        <form id="menu-crud-form" method="POST" action="{{ route('admin.menu.store') }}" enctype="multipart/form-data" class="p-6 overflow-y-auto space-y-4 text-xs">
            @csrf
            <input type="hidden" id="menu-method-input" name="_method" value="POST" disabled>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Menu *</label>
                    <input id="f-name" name="name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori *</label>
                    <select id="f-category" name="category_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-semibold">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Harga Dasar (Rupiah) *</label>
                    <input id="f-price" name="price" type="number" min="1000" step="500" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono] font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Badge (Opsional)</label>
                    <input id="f-badge" name="badge" type="text" placeholder="Contoh: Best Seller / Signature" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                <textarea id="f-description" name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200"></textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Varian (Format per baris: Nama|TambahanHarga)</label>
                    <textarea id="f-variants" name="variants_text" rows="3" placeholder="Original|0&#10;+ Mozzarella|5000" class="w-full px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono] text-[11px]"></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Add-on Topping (Nama|Harga)</label>
                    <textarea id="f-addons" name="addons_text" rows="3" placeholder="Extra Beef|10000&#10;Extra Mozzarella|10000" class="w-full px-3.5 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono] text-[11px]"></textarea>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Upload Foto Baru (Opsional)</label>
                    <input name="image" type="file" accept="image/*" class="w-full px-3 py-2 rounded-xl bg-[#F9F8FF] border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Atau Pilih Foto Kategori</label>
                    <select id="f-preset-image" name="preset_image" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200">
                        <option value="">Otomatis sesuai kategori</option>
                        <option value="/images/menu/hot-spicy.jpg">Hot Spicy Chicken</option>
                        <option value="/images/menu/ayam-geprek.jpg">Ayam Geprek</option>
                        <option value="/images/menu/mie-iga.jpg">Mie Geprek &amp; Iga Bakar</option>
                        <option value="/images/menu/pizza.jpg">Pizza</option>
                        <option value="/images/menu/snacks.jpg">Makanan Ringan / Corn Dog</option>
                        <option value="/images/menu/drinks.jpg">Drink Menu (Squash / Tea)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                <label class="flex items-center gap-2 font-semibold cursor-pointer">
                    <input type="hidden" name="supports_spice_level" value="0">
                    <input id="f-spice" name="supports_spice_level" type="checkbox" value="1" class="rounded text-[#DB2777]">
                    <span>Pilih Level Pedas</span>
                </label>
                <label class="flex items-center gap-2 font-semibold cursor-pointer">
                    <input type="hidden" name="has_takeaway_cup_fee" value="0">
                    <input id="f-cup" name="has_takeaway_cup_fee" type="checkbox" value="1" class="rounded text-[#2563EB]">
                    <span>Cup Take Away +3K</span>
                </label>
                <label class="flex items-center gap-2 font-semibold cursor-pointer">
                    <input type="hidden" name="is_available" value="0">
                    <input id="f-available" name="is_available" type="checkbox" value="1" checked class="rounded text-emerald-600">
                    <span>Menu Tersedia</span>
                </label>
                <label class="flex items-center gap-2 font-semibold cursor-pointer">
                    <input type="hidden" name="is_featured" value="0">
                    <input id="f-featured" name="is_featured" type="checkbox" value="1" class="rounded text-[#F59E0B]">
                    <span>Spotlight Hero</span>
                </label>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeMenuModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 font-bold text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white font-extrabold cursor-pointer">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openCreateMenuModal() {
    document.getElementById('menu-modal-title').textContent = 'Tambah Menu Baru';
    const form = document.getElementById('menu-crud-form');
    form.action = '{{ route("admin.menu.store") }}';
    const m = document.getElementById('menu-method-input');
    m.disabled = true;

    document.getElementById('f-name').value = '';
    document.getElementById('f-price').value = 25000;
    document.getElementById('f-badge').value = '';
    document.getElementById('f-description').value = '';
    document.getElementById('f-variants').value = '';
    document.getElementById('f-addons').value = '';
    document.getElementById('f-preset-image').value = '';
    document.getElementById('f-spice').checked = false;
    document.getElementById('f-cup').checked = false;
    document.getElementById('f-available').checked = true;
    document.getElementById('f-featured').checked = false;

    const modal = document.getElementById('menu-crud-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function openEditMenuModal(item) {
    document.getElementById('menu-modal-title').textContent = 'Edit Menu: ' + item.name;
    const form = document.getElementById('menu-crud-form');
    form.action = {{ Js::from(rtrim(url('/admin/menu'), '/')) }} + '/' + item.id;
    const m = document.getElementById('menu-method-input');
    m.disabled = false;
    m.value = 'PUT';

    document.getElementById('f-name').value = item.name;
    document.getElementById('f-category').value = item.category_id;
    document.getElementById('f-price').value = item.price;
    document.getElementById('f-badge').value = item.badge || '';
    document.getElementById('f-description').value = item.description || '';
    document.getElementById('f-variants').value = item.variants_text || '';
    document.getElementById('f-addons').value = item.addons_text || '';
    document.getElementById('f-preset-image').value = item.image_path || '';
    document.getElementById('f-spice').checked = Boolean(item.supports_spice_level);
    document.getElementById('f-cup').checked = Boolean(item.has_takeaway_cup_fee);
    document.getElementById('f-available').checked = Boolean(item.is_available);
    document.getElementById('f-featured').checked = Boolean(item.is_featured);

    const modal = document.getElementById('menu-crud-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeMenuModal() {
    const modal = document.getElementById('menu-crud-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
