@extends('layouts.app')

@section('title', 'Master Tim Kerja')

@section('content')
<div x-data="{
    openAdd: false,
    editTim: null,
    addKetua: '',
    organiks: @js($organikUsers),
    filterOrganiks(q) {
        const kw = (q || '').trim().toLowerCase();
        if (!kw) return this.organiks;
        return this.organiks.filter(u =>
            (u.name || '').toLowerCase().includes(kw) ||
            (u.nip || '').toLowerCase().includes(kw) ||
            (u.jabatan || '').toLowerCase().includes(kw)
        );
    }
}">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Master Tim Kerja BPS Wonosobo</h1>
            <p class="text-xs text-slate-500">Daftar tim kerja teknis dan subbagian.</p>
        </div>
        @if(auth()->user()->isAdmin())
        <button @click="openAdd = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Tambah Tim</span>
        </button>
        @endif
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase">
                    <th class="py-3 px-4">Nama Tim Kerja &amp; Inisial</th>
                    <th class="py-3 px-4">Ketua Tim</th>
                    <th class="py-3 px-4">Anggota / Kegiatan</th>
                    @if(auth()->user()->isAdmin())
                    <th class="py-3 px-4 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($timKerjas as $tim)
                <tr class="hover:bg-slate-50/50">
                    <td class="py-3 px-4 font-semibold text-slate-800">
                        <span>{{ $tim->nama }}</span>
                        <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">{{ $tim->kode }}</span>
                    </td>
                    <td class="py-3 px-4 text-slate-600">
                        @if($tim->ketua_tim)
                            <span class="font-medium text-slate-700">{{ $tim->ketua_tim }}</span>
                        @else
                            <span class="text-slate-400" title="Belum ada Ketua Tim aktif, silakan alokasi ulang">-</span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-slate-500">{{ max($tim->users_count, $tim->anggota_users_count ?? 0) }} personil &middot; {{ $tim->master_kegiatans_count }} kegiatan</td>
                    @if(auth()->user()->isAdmin())
                    <td class="py-3 px-4 text-right space-x-1">
                        <button @click="editTim = {{ $tim->toJson() }}" class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 text-slate-700 rounded-lg cursor-pointer">Edit</button>
                        <form method="POST" action="{{ route('tim.destroy', $tim) }}" class="inline" onsubmit="return optimaConfirm(event, 'Apakah Anda yakin ingin menghapus Tim Kerja {{ addslashes($tim->nama) }}?', 'Hapus Tim Kerja', 'danger', 'Ya, Hapus')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold bg-rose-50 text-rose-700 rounded-lg cursor-pointer">Hapus</button>
                        </form>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modal Add -->
    <div x-show="openAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-800">Tambah Tim Kerja</h3>
            <form method="POST" action="{{ route('tim.store') }}" class="space-y-3 text-xs">
                @csrf
                <div><label class="block font-semibold mb-1">Kode</label><input type="text" name="kode" required class="w-full border border-slate-200 rounded-xl px-3 py-2"></div>
                <div><label class="block font-semibold mb-1">Nama Tim Kerja</label><input type="text" name="nama" required class="w-full border border-slate-200 rounded-xl px-3 py-2"></div>
                <div>
                    <label class="block font-semibold mb-1">Ketua Tim (Pegawai Organik)</label>
                    <input type="hidden" name="ketua_tim" :value="addKetua">
                    <div x-data="{ openDrop: false, searchQ: '' }" class="relative">
                        <button type="button" @click="openDrop = !openDrop; if (openDrop) $nextTick(() => $refs.addKetuaSearch?.focus())"
                            class="w-full flex items-center justify-between gap-2 px-3.5 py-2 text-xs rounded-xl border transition cursor-pointer"
                            :class="addKetua ? 'bg-indigo-50/80 text-indigo-800 border-indigo-200/90 font-semibold' : 'bg-slate-50/80 text-slate-600 border-slate-200/80'">
                            <span class="truncate" x-text="addKetua || '-- Pilih Pegawai Organik --'"></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="openDrop ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openDrop" x-cloak
                            class="absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-slate-200 shadow-xl p-2 z-50 space-y-1.5">
                            <input type="text" x-ref="addKetuaSearch" x-model="searchQ" placeholder="Ketik nama / NIP pegawai organik..."
                                class="w-full border border-slate-200 rounded-xl px-3 py-1.5 text-xs bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <div class="max-h-48 overflow-y-auto space-y-0.5">
                                <button type="button" @click="addKetua = ''; openDrop = false; searchQ = ''"
                                    class="w-full text-left px-3 py-1.5 rounded-xl text-xs text-slate-400 hover:bg-slate-50 cursor-pointer">
                                    -- Kosongkan --
                                </button>
                                <template x-for="u in filterOrganiks(searchQ)" :key="'add-org-' + u.id">
                                    <button type="button" @click="addKetua = u.name; openDrop = false; searchQ = ''"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition cursor-pointer text-left"
                                        :class="addKetua === u.name ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <div class="truncate">
                                            <span class="block truncate font-semibold" x-text="u.name"></span>
                                            <span class="text-[10px] text-slate-400" x-text="(u.jabatan || 'Organik') + (u.nip ? ' • ' + u.nip : '')"></span>
                                        </div>
                                        <i x-show="addKetua === u.name" data-lucide="check" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
                                    </button>
                                </template>
                                <p x-show="filterOrganiks(searchQ).length === 0" class="px-3 py-2 text-[11px] text-slate-400 text-center">Pegawai organik tidak ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openAdd = false" class="px-4 py-2 rounded-xl border border-slate-200">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div x-show="editTim" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4" x-if="editTim">
            <h3 class="text-sm font-bold text-slate-800">Edit Tim Kerja</h3>
            <form method="POST" :action="'{{ url('/master/tim') }}/' + editTim.id" class="space-y-3 text-xs">
                @csrf @method('PUT')
                <div><label class="block font-semibold mb-1">Kode</label><input type="text" name="kode" x-model="editTim.kode" required class="w-full border border-slate-200 rounded-xl px-3 py-2"></div>
                <div><label class="block font-semibold mb-1">Nama Tim Kerja</label><input type="text" name="nama" x-model="editTim.nama" required class="w-full border border-slate-200 rounded-xl px-3 py-2"></div>
                <div>
                    <label class="block font-semibold mb-1">Ketua Tim (Pegawai Organik)</label>
                    <input type="hidden" name="ketua_tim" :value="editTim.ketua_tim || ''">
                    <div x-data="{ openDrop: false, searchQ: '' }" class="relative">
                        <button type="button" @click="openDrop = !openDrop; if (openDrop) $nextTick(() => $refs.editKetuaSearch?.focus())"
                            class="w-full flex items-center justify-between gap-2 px-3.5 py-2 text-xs rounded-xl border transition cursor-pointer"
                            :class="editTim.ketua_tim ? 'bg-indigo-50/80 text-indigo-800 border-indigo-200/90 font-semibold' : 'bg-slate-50/80 text-slate-600 border-slate-200/80'">
                            <span class="truncate" x-text="editTim.ketua_tim || '-- Pilih Pegawai Organik --'"></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="openDrop ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openDrop" x-cloak
                            class="absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-slate-200 shadow-xl p-2 z-50 space-y-1.5">
                            <input type="text" x-ref="editKetuaSearch" x-model="searchQ" placeholder="Ketik nama / NIP pegawai organik..."
                                class="w-full border border-slate-200 rounded-xl px-3 py-1.5 text-xs bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <div class="max-h-48 overflow-y-auto space-y-0.5">
                                <button type="button" @click="editTim.ketua_tim = ''; openDrop = false; searchQ = ''"
                                    class="w-full text-left px-3 py-1.5 rounded-xl text-xs text-slate-400 hover:bg-slate-50 cursor-pointer">
                                    -- Kosongkan --
                                </button>
                                <template x-for="u in filterOrganiks(searchQ)" :key="'edit-org-' + u.id">
                                    <button type="button" @click="editTim.ketua_tim = u.name; openDrop = false; searchQ = ''"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs transition cursor-pointer text-left"
                                        :class="editTim.ketua_tim === u.name ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-700 hover:bg-slate-50'">
                                        <div class="truncate">
                                            <span class="block truncate font-semibold" x-text="u.name"></span>
                                            <span class="text-[10px] text-slate-400" x-text="(u.jabatan || 'Organik') + (u.nip ? ' • ' + u.nip : '')"></span>
                                        </div>
                                        <i x-show="editTim.ketua_tim === u.name" data-lucide="check" class="w-3.5 h-3.5 text-indigo-600 shrink-0"></i>
                                    </button>
                                </template>
                                <p x-show="filterOrganiks(searchQ).length === 0" class="px-3 py-2 text-[11px] text-slate-400 text-center">Pegawai organik tidak ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editTim = null" class="px-4 py-2 rounded-xl border border-slate-200">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-semibold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
