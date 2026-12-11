@extends('layouts.app')

@section('title', 'Tambah Petugas — ' . $sub->nama)
@section('breadcrumb', ($periode->masterKegiatan->nama ?? 'Kegiatan') . ' / Tambah Petugas')

@section('content')
<div class="max-w-7xl mx-auto space-y-5" x-data="persiapanWizard()" x-init="init()">
    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="{{ route('kegiatan.periode.show', $periode) }}"
                       class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-600 transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>Kembali</span>
                    </a>
                    <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[11px] font-bold">
                        Tahapan {{ $sub->jenis_tahapan }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-medium">
                        Tanpa Penugasan Wilayah
                    </span>
                </div>
                <h1 class="text-xl font-bold text-slate-900">{{ $sub->nama }}</h1>
                <p class="text-xs text-slate-500">
                    {{ $periode->masterKegiatan?->nama ?? '-' }} &middot; {{ $periode->nama_periode }}
                    &middot; Pilih petugas, salin dari tahapan lain, dan tentukan lokasi pelatihan/rapat (opsional).
                </p>
            </div>
        </div>
    </div>

    <form action="{{ route('penugasan.wizard.store_persiapan', $sub) }}" method="POST" @submit="prepareSubmit($event)" class="space-y-5">
        @csrf
        <input type="hidden" name="items_json" :value="JSON.stringify(items)">

        {{-- Lokasi Pelatihan & Pengaturan Translok --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4">
            <div class="flex items-center gap-2">
                <i data-lucide="map-pin" class="w-4 h-4 text-indigo-600"></i>
                <h2 class="text-sm font-bold text-slate-900">Lokasi Tempat Pelatihan / Rapat &amp; Translok (Opsional)</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Lokasi Tempat Pelatihan / Rapat</label>
                    <select name="lokasi_kecamatan_id" x-model="lokasiKecId"
                            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        <option value="">-- Tidak Ada Lokasi / Tanpa Translok --</option>
                        @foreach($kecamatans as $kec)
                            <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Jika dipilih, tarif translok dihitung otomatis dari kecamatan asal petugas ke lokasi ini.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Apakah Pegawai Organik Dapat Translok?</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center justify-center gap-1.5 h-10 px-3 rounded-xl border text-xs font-semibold cursor-pointer transition"
                               :class="!organikDapatTranslok ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="organik_dapat_translok" value="0" x-model="organikDapatTranslokStr" class="hidden">
                            <span>Tidak (Rp 0)</span>
                        </label>
                        <label class="flex items-center justify-center gap-1.5 h-10 px-3 rounded-xl border text-xs font-semibold cursor-pointer transition"
                               :class="organikDapatTranslok ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                            <input type="radio" name="organik_dapat_translok" value="1" x-model="organikDapatTranslokStr" class="hidden">
                            <span>Ya</span>
                        </label>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Jika Tidak, pegawai organik otomatis bernilai Rp 0.</p>
                </div>

                <div x-show="lokasiKecId !== ''" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Pelatihan / Translok</label>
                    <input type="text" id="tgl_pelatihan_picker" name="tgl_pelatihan" x-model="tglPelatihan"
                           placeholder="Pilih tanggal pelatihan..."
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                    <p class="text-[11px] text-slate-400 mt-1">Bisa pilih lebih dari 1 tanggal pada kalender.</p>
                </div>
            </div>
        </div>

        {{-- Salin dari Tahapan Lain & Tambah Pegawai/Mitra --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {{-- Salin dari tahapan lain --}}
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5">
                    <label class="block text-xs font-bold text-slate-800">Salin Daftar Petugas dari Tahapan Lain</label>
                    <div class="flex items-center gap-2">
                        <select x-model="copySourceId"
                                class="flex-1 h-10 px-3 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                            <option value="">-- Pilih Tahapan Sumber --</option>
                            @foreach($otherStages as $st)
                                <option value="{{ $st->id }}">
                                    {{ $st->nama }} ({{ $st->jenis_tahapan }} &middot; {{ $st->penugasans_count }} petugas)
                                </option>
                            @endforeach
                        </select>
                        <button type="button" @click="copyFromStage()" :disabled="!copySourceId || copying"
                                class="h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition cursor-pointer disabled:opacity-50 shrink-0">
                            <span x-text="copying ? 'Menyalin...' : 'Salin Petugas'"></span>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500">Jabatan otomatis terisi <strong>PPL</strong> / <strong>PML</strong> sesuai peran di tahapan tersebut (masih bisa diubah).</p>
                </div>

                {{-- Tambah Pegawai / Mitra Lain --}}
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5 relative">
                    <label class="block text-xs font-bold text-slate-800">Tambah Pegawai / Mitra Lain</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div class="sm:col-span-2 relative">
                            <input type="text" x-model="userSearch"
                                   @focus="showUserList = true"
                                   @input="showUserList = true"
                                   @click.away="showUserList = false"
                                   placeholder="Cari nama pegawai atau mitra..."
                                   class="w-full h-10 px-3.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400">

                            <div x-show="showUserList && filteredUsers.length > 0" x-cloak
                                 class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100">
                                <template x-for="u in filteredUsers" :key="u.id">
                                    <button type="button" @mousedown.prevent="addUser(u)"
                                            class="w-full text-left px-3.5 py-2.5 hover:bg-indigo-50 transition flex items-center justify-between gap-2 cursor-pointer">
                                        <div>
                                            <div class="text-xs font-semibold text-slate-800" x-text="u.name"></div>
                                            <div class="text-[10px] text-slate-400" x-text="`${u.role_label} · Asal: ${u.kecamatan_nama}`"></div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold"
                                              :class="u.tipe === 'organik' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700'"
                                              x-text="u.tipe === 'organik' ? 'Organik' : 'Mitra'"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <select x-model="defaultJabatan"
                                class="h-10 px-3 rounded-xl border border-slate-200 text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                            <option value="PPL">PPL</option>
                            <option value="PML">PML</option>
                            <option value="Panitia">Panitia</option>
                            <option value="Instruktur Daerah">Instruktur Daerah</option>
                            <option value="Subject Matter">Subject Matter</option>
                            <option value="Kepala">Kepala</option>
                            <option value="Peserta">Peserta</option>
                        </select>
                    </div>
                    <p class="text-[11px] text-slate-500">Bisa menambahkan Panitia, Instruktur Daerah, Subject Matter, Kepala, atau petugas tambahan lainnya.</p>
                </div>
            </div>
        </div>

        {{-- Daftar Petugas Terpilih --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Petugas Terpilih (<span x-text="items.length"></span>)</h2>
                    <p class="text-[11px] text-slate-400">Seret ikon <span class="font-mono font-bold">⋮⋮</span> untuk mengubah urutan petugas (urutan ini digunakan di Daftar Hadir).</p>
                </div>
                <div class="text-xs font-semibold text-slate-700" x-show="lokasiKecId !== ''" x-cloak>
                    Total Estimasi Translok / Hari:
                    <span class="text-indigo-700 font-bold" x-text="formatRp(totalTranslokPerDay)"></span>
                </div>
            </div>

            <datalist id="jabatan-presets">
                <option value="PPL">
                <option value="PML">
                <option value="Panitia">
                <option value="Instruktur Daerah">
                <option value="Subject Matter">
                <option value="Kepala">
                <option value="Peserta">
            </datalist>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-2 w-10 text-center">Urut</th>
                            <th class="py-3 px-3 w-10 text-center">#</th>
                            <th class="py-3 px-4 min-w-[220px]">Nama Petugas</th>
                            <th class="py-3 px-4 min-w-[190px]">Jabatan / Peran</th>
                            <th class="py-3 px-3 w-24">Target</th>
                            <th class="py-3 px-3 w-28">Satuan</th>
                            <th class="py-3 px-4 min-w-[170px]">Translok / Hari</th>
                            <th class="py-3 px-4 w-16 text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-if="items.length === 0">
                            <tr>
                                <td colspan="8" class="py-12 px-6 text-center text-xs text-slate-400">
                                    Belum ada petugas dipilih. Salin dari tahapan lain atau cari pegawai/mitra di atas.
                                </td>
                            </tr>
                        </template>
                        <template x-for="(item, idx) in items" :key="item.user_id">
                            <tr draggable="true"
                                @dragstart="dragIdx = idx"
                                @dragover.prevent="dragOverIdx = idx"
                                @dragleave="if (dragOverIdx === idx) dragOverIdx = null"
                                @drop.prevent="dropRow(idx)"
                                @dragend="dragIdx = null; dragOverIdx = null"
                                :class="dragOverIdx === idx ? 'bg-indigo-50/80 ring-2 ring-inset ring-indigo-300' : (dragIdx === idx ? 'opacity-50' : 'hover:bg-slate-50/60')"
                                class="transition-colors">
                                <td class="py-3 px-2 text-center cursor-grab active:cursor-grabbing text-slate-400 hover:text-slate-700 select-none" title="Seret untuk mengubah urutan">
                                    <span class="font-mono text-sm leading-none">⋮⋮</span>
                                </td>
                                <td class="py-3 px-3 text-center text-slate-400 font-mono text-[11px]" x-text="idx + 1"></td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-800" x-text="item.name"></span>
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                              :class="item.tipe === 'organik' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700'"
                                              x-text="item.tipe === 'organik' ? 'Organik' : 'Mitra'"></span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 mt-0.5" x-text="`Asal: ${item.kecamatan_nama}`"></div>
                                </td>
                                <td class="py-3 px-4">
                                    <input type="text" list="jabatan-presets" x-model="item.jabatan"
                                           placeholder="PPL / PML / Instruktur..."
                                           class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                </td>
                                <td class="py-3 px-3">
                                    <input type="number" min="1" x-model.number="item.target_volume"
                                           class="w-full h-9 px-2.5 rounded-lg border border-slate-200 text-xs text-slate-800 text-right focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                </td>
                                <td class="py-3 px-3">
                                    <input type="text" maxlength="50" x-model="item.satuan_volume"
                                           class="w-full h-9 px-2.5 rounded-lg border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                </td>
                                <td class="py-3 px-4">
                                    <template x-if="lokasiKecId === ''">
                                        <span class="text-[11px] text-slate-400">-</span>
                                    </template>
                                    <template x-if="lokasiKecId !== ''">
                                        <div>
                                            <span class="font-bold"
                                                  :class="calcTranslok(item) > 0 ? 'text-emerald-700' : 'text-slate-400'"
                                                  x-text="formatRp(calcTranslok(item))"></span>
                                            <template x-if="item.tipe === 'organik' && !organikDapatTranslok">
                                                <div class="text-[10px] text-amber-600">Organik tidak dapat translok</div>
                                            </template>
                                        </div>
                                    </template>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button type="button" @click="removeItem(idx)"
                                            class="w-8 h-8 rounded-lg text-rose-500 hover:bg-rose-50 inline-flex items-center justify-center cursor-pointer transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('kegiatan.periode.show', $periode) }}"
                   class="h-9 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 inline-flex items-center">
                    Batal
                </a>
                <button type="submit" :disabled="items.length === 0"
                        class="h-9 px-5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-sm transition cursor-pointer disabled:opacity-50">
                    Simpan Penugasan (<span x-text="items.length"></span> Petugas)
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function persiapanWizard() {
    const allUsers = @json($allUsers);
    const existingIds = new Set(@json($existingUserIds).map(Number));
    const transportMatrix = @json($transportMatrix);
    const defaultStartDate = @json($sub->tgl_mulai_tahapan?->format('Y-m-d') ?? $sub->deadline_tahapan?->format('Y-m-d') ?? '');
    const copyBaseUrl = @json(url('/sub/' . $sub->id . '/wizard/copy-tahapan'));

    return {
        lokasiKecId: '',
        organikDapatTranslokStr: '0',
        tglPelatihan: defaultStartDate,
        copySourceId: '',
        copying: false,
        userSearch: '',
        showUserList: false,
        defaultJabatan: 'PPL',
        dragIdx: null,
        dragOverIdx: null,
        items: [],

        init() {
            if (window.flatpickr) {
                flatpickr('#tgl_pelatihan_picker', {
                    mode: 'multiple',
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd M Y',
                    conjunction: ', ',
                    defaultDate: defaultStartDate ? [defaultStartDate] : [],
                    onChange: (selectedDates, dateStr) => {
                        this.tglPelatihan = dateStr;
                    },
                });
            }
        },

        get organikDapatTranslok() {
            return this.organikDapatTranslokStr === '1';
        },

        get filteredUsers() {
            const q = String(this.userSearch || '').trim().toLowerCase();
            const chosen = new Set(this.items.map(i => Number(i.user_id)));
            return allUsers
                .filter(u => !chosen.has(Number(u.id)) && !existingIds.has(Number(u.id)))
                .filter(u => {
                    if (!q) return true;
                    return u.name.toLowerCase().includes(q)
                        || (u.nip_sobat && u.nip_sobat.toLowerCase().includes(q))
                        || (u.kecamatan_nama && u.kecamatan_nama.toLowerCase().includes(q));
                })
                .slice(0, 25);
        },

        get totalTranslokPerDay() {
            return this.items.reduce((sum, item) => sum + this.calcTranslok(item), 0);
        },

        calcTranslok(item) {
            if (!this.lokasiKecId) return 0;
            if (item.tipe === 'organik' && !this.organikDapatTranslok) return 0;
            const asal = String(item.kecamatan_id || '');
            const tujuan = String(this.lokasiKecId);
            if (!asal || !tujuan) return 0;
            let val = Number((transportMatrix[asal] && transportMatrix[asal][tujuan]) || 0);
            if (val <= 0 && asal !== tujuan) {
                val = Number((transportMatrix[tujuan] && transportMatrix[tujuan][asal]) || 0);
            }
            return val;
        },

        formatRp(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        },

        addUser(u, customJabatan = null) {
            const uid = Number(u.id);
            if (this.items.some(i => Number(i.user_id) === uid) || existingIds.has(uid)) return;
            this.items.push({
                user_id: uid,
                name: u.name,
                tipe: u.tipe,
                kecamatan_id: u.kecamatan_id,
                kecamatan_nama: u.kecamatan_nama,
                jabatan: customJabatan !== null ? customJabatan : this.defaultJabatan,
                target_volume: 1,
                satuan_volume: 'OK',
            });
            this.userSearch = '';
            this.showUserList = false;
        },

        removeItem(idx) {
            this.items.splice(idx, 1);
        },

        dropRow(targetIdx) {
            if (this.dragIdx === null || this.dragIdx === targetIdx) {
                this.dragOverIdx = null;
                return;
            }
            const moved = this.items.splice(this.dragIdx, 1)[0];
            this.items.splice(targetIdx, 0, moved);
            this.dragIdx = null;
            this.dragOverIdx = null;
        },

        async copyFromStage() {
            if (!this.copySourceId) return;
            this.copying = true;
            try {
                const res = await fetch(`${copyBaseUrl}/${this.copySourceId}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const list = await res.json();
                if (Array.isArray(list)) {
                    for (const u of list) {
                        this.addUser(u, u.jabatan || 'PPL');
                    }
                }
            } finally {
                this.copying = false;
            }
        },

        prepareSubmit(e) {
            if (this.items.length === 0) {
                e.preventDefault();
            }
        },
    };
}
</script>
@endpush
@endsection
