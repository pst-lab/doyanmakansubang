@extends('layouts.staff')

@section('title', 'Kelola Staf — Admin Doyanmakan.Sbg')

@section('content')
<div class="p-4 sm:p-6 space-y-6">
    <div>
        <h1 class="font-[Fraunces] text-2xl sm:text-3xl font-bold text-[#1E1B4B]">Manajemen Akun Admin &amp; Kasir</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Hanya Admin dan Kasir yang memerlukan login. Pelanggan langsung diarahkan ke menu tanpa akun.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        {{-- Create Staff Form --}}
        <form method="POST" action="{{ route('admin.users.store') }}" class="lg:col-span-4 bg-white rounded-3xl border border-[#E2E4FB] p-6 space-y-3.5 shadow-2xs text-xs">
            @csrf
            <h2 class="font-[Fraunces] text-lg font-bold text-[#1E1B4B]">Tambah Akun Staf Baru</h2>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                <input name="name" type="text" required placeholder="Contoh: Dewi (Kasir Malam)"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-semibold">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Username *</label>
                <input name="username" type="text" required placeholder="kasir3"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono]">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Email *</label>
                <input name="email" type="email" required placeholder="dewi@doyanmakan.test"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Peran (Role) *</label>
                <select name="role" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-bold">
                    <option value="kasir">Kasir (POS &amp; Dapur)</option>
                    <option value="admin">Admin (Akses Penuh)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Password Awal *</label>
                <input name="password" type="password" required minlength="6" placeholder="Min. 6 karakter"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200">
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-[#DB2777] hover:bg-[#BE185D] text-white font-extrabold cursor-pointer transition">
                Buat Akun Staf
            </button>
        </form>

        {{-- Staff Table --}}
        <div class="lg:col-span-8 bg-white rounded-3xl border border-[#E2E4FB] overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F9F8FF] border-b border-[#E2E4FB] text-[11px] uppercase text-slate-500">
                        <tr>
                            <th class="py-3 px-4">Nama Staf</th>
                            <th class="py-3 px-4">Username / Email</th>
                            <th class="py-3 px-4">Role</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $staff)
                            <tr>
                                <td class="py-3.5 px-4 font-bold text-[#1E1B4B]">
                                    {{ $staff->name }}
                                    @if($staff->id === auth()->id())
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-slate-100 text-[10px] font-semibold text-slate-500">Anda</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-[JetBrains_Mono] font-bold text-slate-700">{{ $staff->username }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $staff->email }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase {{ $staff->isAdmin() ? 'bg-[#DB2777]/15 text-[#DB2777]' : 'bg-[#2563EB]/15 text-[#1D4ED8]' }}">
                                        {{ $staff->role }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $staff->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                        {{ $staff->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-1.5">
                                    @php
                                        $staffPayload = [
                                            'id' => $staff->id,
                                            'name' => $staff->name,
                                            'username' => $staff->username,
                                            'email' => $staff->email,
                                            'role' => $staff->role,
                                        ];
                                    @endphp
                                    <button type="button" data-user='@json($staffPayload)' onclick="openEditUserModal(JSON.parse(this.dataset.user))"
                                            class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#1E1B4B] hover:text-white font-bold cursor-pointer transition">
                                        Edit
                                    </button>
                                    @if($staff->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle', $staff) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg {{ $staff->is_active ? 'bg-red-50 text-red-600 hover:bg-red-600 hover:text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white' }} font-bold cursor-pointer transition">
                                                {{ $staff->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Edit User Modal --}}
<div id="edit-user-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white w-full max-w-md rounded-3xl p-6 shadow-2xl space-y-4 text-xs">
        <div class="flex items-center justify-between">
            <h3 class="font-[Fraunces] text-xl font-bold text-[#1E1B4B]">Edit Akun Staf</h3>
            <button type="button" onclick="closeEditUserModal()" class="w-8 h-8 rounded-lg bg-slate-100 font-bold text-slate-600 cursor-pointer">&times;</button>
        </div>

        <form id="edit-user-form" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama</label>
                <input id="eu-name" name="name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-semibold">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Username</label>
                <input id="eu-username" name="username" type="text" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-[JetBrains_Mono]">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Email</label>
                <input id="eu-email" name="email" type="email" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Role</label>
                <select id="eu-role" name="role" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200 font-bold">
                    <option value="kasir">Kasir</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Password Baru (Kosongkan jika tidak diganti)</label>
                <input name="password" type="password" minlength="6" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F9F8FF] border border-slate-200">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeEditUserModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1E1B4B] text-white font-extrabold cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditUserModal(user) {
    document.getElementById('edit-user-form').action = {{ Js::from(rtrim(url('/admin/users'), '/')) }} + '/' + user.id;
    document.getElementById('eu-name').value = user.name;
    document.getElementById('eu-username').value = user.username;
    document.getElementById('eu-email').value = user.email;
    document.getElementById('eu-role').value = user.role;

    const modal = document.getElementById('edit-user-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditUserModal() {
    const modal = document.getElementById('edit-user-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
