@extends('layouts.app')

@section('title', 'Pendukung - Administrasi')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<style>
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.35rem 0.65rem;
        font-size: 0.75rem;
        background-color: #f8fafc;
        color: #334155;
        outline: none;
    }
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 0.5rem;
        margin-bottom: 0.5rem;
    }
    table.dataTable.no-footer { border-bottom: 1px solid #f1f5f9; }
    table.dataTable thead th { border-bottom: 1px solid #e2e8f0 !important; }
    table.dataTable thead th.text-center { text-align: center !important; }
    @keyframes pendukungRowFade {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }
    #tbl-administrasi-pendukung tbody tr {
        animation: pendukungRowFade 0.35s cubic-bezier(0.22, 1, 0.36, 1) both;
        transition: background-color 0.2s ease;
    }
    #tbl-administrasi-pendukung tbody tr:hover {
        background-color: #f8fafc !important;
    }
    .optima-add-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 30px;
        min-width: 30px;
        padding: 0 7px;
        border-radius: 9999px;
        transition: padding 0.45s cubic-bezier(0.25, 1, 0.5, 1), background-color 0.35s ease, border-color 0.35s ease, box-shadow 0.45s cubic-bezier(0.25, 1, 0.5, 1);
        overflow: hidden;
        white-space: nowrap;
    }
    .optima-add-pill .optima-add-label {
        max-width: 0;
        opacity: 0;
        margin-left: 0;
        transform: translateX(-4px);
        overflow: hidden;
        transition: max-width 0.45s cubic-bezier(0.25, 1, 0.5, 1), opacity 0.38s ease, transform 0.42s cubic-bezier(0.25, 1, 0.5, 1), margin-left 0.45s cubic-bezier(0.25, 1, 0.5, 1);
    }
    .optima-add-pill:hover {
        padding: 0 12px;
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.14);
    }
    .optima-add-pill:hover .optima-add-label {
        max-width: 96px;
        opacity: 1;
        margin-left: 5px;
        transform: translateX(0);
        transition-delay: 0.04s;
    }
    .optima-doc-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 32px;
        padding: 0 4px;
        border-radius: 9999px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        transition: padding 0.48s cubic-bezier(0.25, 1, 0.5, 1), border-color 0.38s ease, box-shadow 0.48s cubic-bezier(0.25, 1, 0.5, 1);
        overflow: hidden;
        white-space: nowrap;
    }
    .optima-doc-pill .optima-doc-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 9999px;
        flex-shrink: 0;
    }
    .optima-doc-pill .optima-doc-actions {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        max-width: 0;
        opacity: 0;
        margin-left: 0;
        transform: translateX(-5px);
        overflow: hidden;
        transition: max-width 0.5s cubic-bezier(0.25, 1, 0.5, 1), opacity 0.38s ease, transform 0.45s cubic-bezier(0.25, 1, 0.5, 1), margin-left 0.48s cubic-bezier(0.25, 1, 0.5, 1);
    }
    .optima-doc-pill:hover {
        padding: 0 6px;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        border-color: #cbd5e1;
    }
    .optima-doc-pill:hover .optima-doc-actions {
        max-width: 200px;
        opacity: 1;
        margin-left: 5px;
        transform: translateX(0);
        transition-delay: 0.04s;
    }
</style>
@endpush

@section('content')
<div x-data="pendukungPage()" @open-nd-modal.window="openNdModal($event.detail)" class="max-w-full mx-auto space-y-5">
    {{-- Header --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-violet-50 text-violet-600 border border-violet-200/70 shrink-0">
                <i data-lucide="folder-plus" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Dokumen Pendukung Kegiatan {{ $tahun }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Daftar dokumen pendukung per tahapan kegiatan (KAK, Template Fasih, Nota Dinas, dan Daftar Hadir).
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('administrasi.pendukung.index') }}">
            <select name="tahun" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold text-slate-700">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Tabel Yajra DataTables --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-4 sm:p-5">
        <div class="overflow-x-auto">
            <table id="tbl-administrasi-pendukung" class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-4">Nama Kegiatan</th>
                        <th class="py-3.5 px-4">Tahapan</th>
                        <th class="py-3.5 px-4">Periode</th>
                        <th class="py-3.5 px-3 text-center">KAK</th>
                        <th class="py-3.5 px-3 text-center">Template Fasih</th>
                        <th class="py-3.5 px-3 text-center">Nota Dinas</th>
                        <th class="py-3.5 px-3 text-center">Daftar Hadir</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Modal Buat / Edit Nota Dinas --}}
    <div x-show="ndModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <template x-if="ndModal">
        <div class="bg-white rounded-3xl max-w-4xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 bg-gradient-to-r from-violet-50/90 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-violet-100 text-violet-800">Nota Dinas</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-0.5" x-text="ndModal.kegiatan"></h3>
                </div>
                <button type="button" @click="ndModal = null" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('administrasi.pendukung.nota-dinas.save') }}" class="p-6 space-y-5 text-xs overflow-y-auto flex-1">
                @csrf
                <input type="hidden" name="sub_kegiatan_id" :value="ndModal.sub_kegiatan_id">
                <input type="hidden" name="pok_item_id" :value="ndModal.pok_item_id || ''">
                <input type="hidden" name="rekap_peserta_json" :value="JSON.stringify(ndModal.rekap_peserta || [])">
                <input type="hidden" name="peserta_json" :value="JSON.stringify(ndModal.peserta || [])">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Surat</label>
                        <input type="date" name="tgl_surat" x-model="ndModal.tgl_surat" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kegiatan</label>
                        <input type="text" name="kegiatan" x-model="ndModal.kegiatan" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tahun</label>
                        <input type="number" name="tahun" x-model.number="ndModal.tahun" min="2020" max="2100" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Acara</label>
                        <input type="date" name="tgl" x-model="ndModal.tgl" @change="updateHariFromTgl()" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Hari</label>
                        <input type="text" name="hari" x-model="ndModal.hari" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50 font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jam Mulai</label>
                        <input type="text" name="jam_mulai" x-model="ndModal.jam_mulai" required placeholder="08.30" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jam Selesai</label>
                        <input type="text" name="jam_selesai" x-model="ndModal.jam_selesai" required placeholder="16.00" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tujuan</label>
                        <input type="text" name="tujuan" x-model="ndModal.tujuan" required placeholder="Contoh: peminjaman ruangan untuk briefing petugas"
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-medium">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Tempat</label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="ndModal.tempat = 'Aula'" class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold cursor-pointer hover:bg-sky-100">Aula</button>
                                <button type="button" @click="ndModal.tempat = 'Ruang Kepala'" class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold cursor-pointer hover:bg-sky-100">Ruang Kepala</button>
                                <button type="button" @click="ndModal.tempat = 'Ruang PST'" class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold cursor-pointer hover:bg-sky-100">Ruang PST</button>
                            </div>
                        </div>
                        <input type="text" name="tempat" x-model="ndModal.tempat" required placeholder="Aula / Ruang Kepala / Ruang PST"
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                    </div>
                </div>

                {{-- Mata Anggaran dari POK --}}
                <div class="p-4 rounded-2xl bg-emerald-50/40 border border-emerald-200/70 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="font-bold text-emerald-900">Mata Anggaran POK</label>
                        <button type="button" @click="showPokPicker = !showPokPicker; if (showPokPicker) searchPokForNd()"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                            <i data-lucide="search" class="w-3 h-3"></i>
                            <span x-text="showPokPicker ? 'Tutup Pencarian POK' : 'Pilih dari POK'"></span>
                        </button>
                    </div>
                    <div x-show="showPokPicker" x-cloak class="space-y-2 p-3 rounded-xl bg-white border border-emerald-200">
                        <input type="text" x-model="pokQuery" @input.debounce.250ms="searchPokForNd()"
                            placeholder="Cari akun (misal 521211 Belanja Bahan), RO, atau uraian POK..."
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <p x-show="pokLoading" class="text-[11px] text-emerald-700 font-semibold">Mencari POK...</p>
                        <div class="max-h-44 overflow-y-auto space-y-1.5">
                            <template x-for="item in pokResults" :key="'nd-pok-' + item.id">
                                <button type="button" @click="selectPokForNd(item)"
                                    class="w-full text-left p-2.5 rounded-xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/50 transition cursor-pointer">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900" x-text="item.uraian"></span>
                                        <span class="font-bold text-emerald-700 shrink-0" x-text="item.akun"></span>
                                    </div>
                                    <p class="text-[10px] text-slate-500" x-text="item.kegiatan + ' • ' + item.output"></p>
                                </button>
                            </template>
                        </div>
                    </div>
                    <textarea name="mata_anggaran" x-model="ndModal.mata_anggaran" rows="4" required
                        placeholder="2896 : Analisis Statistik, Tata Kelola Data Statistik Pembangunan, dan Neraca Satelit&#10;BMA : Data dan Informasi Bidang Perekonomian&#10;004 : Publikasi/Laporan Analisis Statistik Dan Neraca Satelit&#10;524113 : Belanja Perjalanan Dinas Dalam Kota"
                        class="w-full border border-emerald-200 rounded-xl px-3.5 py-2.5 bg-white font-mono text-[11px]"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Ketua Tim</label>
                        <input type="text" name="ketuatim" x-model="ndModal.ketuatim" readonly required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-100 text-slate-600 font-semibold cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIP Ketua Tim</label>
                        <input type="text" name="nip" x-model="ndModal.nip" readonly class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-100 text-slate-600 font-mono cursor-not-allowed">
                    </div>
                </div>

                {{-- Rekap Peserta ($table_rekap_peserta) --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-700">Rekap Jumlah Peserta</label>
                        <button type="button" @click="ndModal.rekap_peserta.push({ role: '', jumlah: 1 })"
                            class="px-2.5 py-1 rounded-lg bg-violet-50 text-violet-700 border border-violet-200 text-[11px] font-bold cursor-pointer">+ Tambah Role</button>
                    </div>
                    <div class="border border-slate-200 rounded-2xl overflow-hidden">
                        <table class="w-full text-left text-[11px]">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th class="p-2 w-10 text-center">No</th>
                                    <th class="p-2">Role (Kepala / Inda / Supervisor / PML / PPL / Custom)</th>
                                    <th class="p-2 w-32 text-center">Jumlah (Orang)</th>
                                    <th class="p-2 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(rk, rkIdx) in ndModal.rekap_peserta" :key="'rk-' + rkIdx">
                                    <tr>
                                        <td class="p-2 text-center font-bold text-slate-400" x-text="(rkIdx + 1) + '.'"></td>
                                        <td class="p-1.5"><input type="text" x-model="rk.role" placeholder="Misal: Kepala / PML / PPL / Panitya" class="w-full border border-slate-200 rounded-lg px-2.5 py-1"></td>
                                        <td class="p-1.5"><input type="number" min="0" x-model.number="rk.jumlah" class="w-full border border-slate-200 rounded-lg px-2.5 py-1 text-center font-bold"></td>
                                        <td class="p-1.5 text-center"><button type="button" @click="ndModal.rekap_peserta.splice(rkIdx, 1)" class="text-rose-500 font-bold cursor-pointer">&times;</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Daftar Nama Peserta ($table_peserta) --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-700">Daftar Nama Peserta Lampiran</label>
                        <button type="button" @click="ndModal.peserta.push({ nama: '', kecamatan: '', keterangan: '' })"
                            class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold cursor-pointer">+ Tambah Peserta</button>
                    </div>
                    <div class="border border-slate-200 rounded-2xl overflow-visible">
                        <table class="w-full text-left text-[11px]">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th class="p-2 w-10 text-center rounded-tl-2xl">No</th>
                                    <th class="p-2">Nama</th>
                                    <th class="p-2 w-36">Kecamatan</th>
                                    <th class="p-2">Keterangan</th>
                                    <th class="p-2 w-10 rounded-tr-2xl"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(ps, psIdx) in ndModal.peserta" :key="'ps-' + psIdx">
                                    <tr>
                                        <td class="p-2 text-center font-bold text-slate-400" x-text="psIdx + 1"></td>
                                        <td class="p-1.5 relative">
                                            <input type="text"
                                                x-model="ps.nama"
                                                @focus="activePesertaIdx = psIdx"
                                                @input="activePesertaIdx = psIdx"
                                                @keydown.escape="activePesertaIdx = null"
                                                @click.away="if (activePesertaIdx === psIdx) activePesertaIdx = null"
                                                placeholder="Ketik nama petugas..."
                                                autocomplete="off"
                                                class="w-full border border-slate-200 rounded-lg px-2 py-1 bg-white">
                                            <div x-show="activePesertaIdx === psIdx && filterPesertaCandidates(ps.nama).length > 0"
                                                x-cloak
                                                class="absolute left-1.5 right-1.5 top-full mt-0.5 z-50 bg-white border border-slate-200 rounded-xl shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100">
                                                <template x-for="(cand, cIdx) in filterPesertaCandidates(ps.nama)" :key="'cand-' + psIdx + '-' + cIdx">
                                                    <button type="button"
                                                        @mousedown.prevent="selectPesertaCandidate(psIdx, cand)"
                                                        class="w-full text-left px-2.5 py-1.5 hover:bg-sky-50 flex items-center justify-between gap-2 cursor-pointer">
                                                        <span class="font-semibold text-slate-800 truncate" x-text="cand.nama"></span>
                                                        <span class="text-[10px] text-slate-500 shrink-0" x-text="'Kec. ' + cand.kecamatan"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="p-1.5"><input type="text" x-model="ps.kecamatan" readonly class="w-full border border-slate-200 rounded-lg px-2 py-1 bg-slate-100 text-slate-600 cursor-not-allowed"></td>
                                        <td class="p-1.5"><input type="text" x-model="ps.keterangan" class="w-full border border-slate-200 rounded-lg px-2 py-1 bg-white"></td>
                                        <td class="p-1.5 text-center"><button type="button" @click="ndModal.peserta.splice(psIdx, 1)" class="text-rose-500 font-bold cursor-pointer">&times;</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="ndModal = null" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Simpan Nota Dinas</button>
                </div>
            </form>
        </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
window.pendukungPage = function () {
    return {
        ndModal: null,
        showPokPicker: false,
        pokQuery: '',
        pokResults: [],
        pokLoading: false,
        pesertaCandidates: @json($pesertaCandidates ?? []),
        activePesertaIdx: null,

        openNdModal(info) {
            this.ndModal = JSON.parse(JSON.stringify(info));
            this.showPokPicker = false;
            this.pokQuery = '';
            this.pokResults = [];
            this.activePesertaIdx = null;
            if (!this.ndModal.hari && this.ndModal.tgl) {
                this.updateHariFromTgl();
            }
            this.$nextTick(() => { lucide.createIcons(); });
        },

        filterPesertaCandidates(query) {
            const q = String(query || '').trim().toLowerCase();
            if (!q) {
                return this.pesertaCandidates.slice(0, 10);
            }
            return this.pesertaCandidates
                .filter(c => String(c.nama || '').toLowerCase().includes(q))
                .slice(0, 10);
        },

        selectPesertaCandidate(idx, cand) {
            if (!this.ndModal || !this.ndModal.peserta || !this.ndModal.peserta[idx]) return;
            this.ndModal.peserta[idx].nama = cand.nama;
            this.ndModal.peserta[idx].kecamatan = cand.kecamatan || 'Wonosobo';
            this.activePesertaIdx = null;
        },

        updateHariFromTgl() {
            if (!this.ndModal || !this.ndModal.tgl) return;
            const d = new Date(this.ndModal.tgl + 'T00:00:00');
            if (isNaN(d)) return;
            const hariNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            this.ndModal.hari = hariNames[d.getDay()] || 'Senin';
        },

        async searchPokForNd() {
            if (!this.ndModal) return;
            this.pokLoading = true;
            try {
                const url = @json(route('administrasi.pok.search-items'))
                    + '?tahun=' + encodeURIComponent(this.ndModal.tahun || new Date().getFullYear())
                    + '&q=' + encodeURIComponent(this.pokQuery || '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.pokResults = data.items || [];
                }
            } catch (e) {
                console.error('Gagal mencari POK:', e);
            } finally {
                this.pokLoading = false;
            }
        },

        selectPokForNd(item) {
            if (!this.ndModal) return;
            this.ndModal.pok_item_id = item.id;
            const kroKode = String(item.kro_kode || '-');
            const kroSuffix = kroKode.includes('.') ? kroKode.substring(kroKode.indexOf('.') + 1) : kroKode;
            const roKode = String(item.ro_kode || '-');
            const roSuffix = roKode.includes('.') ? roKode.substring(roKode.lastIndexOf('.') + 1) : roKode;
            const roRaw = String(item.ro_nama || '');
            let bmaPart = String(item.kro_nama || '-');
            let roTitle = roRaw || '-';
            if (roRaw.includes(':')) {
                const idx = roRaw.indexOf(':');
                bmaPart = roRaw.substring(0, idx).trim();
                roTitle = roRaw.substring(idx + 1).trim();
            }
            roTitle = roTitle.toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
            this.ndModal.mata_anggaran = [
                (item.kegiatan_kode || '-') + ' : ' + (item.kegiatan_nama || '-'),
                kroSuffix + ' : ' + bmaPart,
                roSuffix + ' : ' + roTitle,
                (item.akun_kode || '-') + ' : ' + (item.akun_nama || '-')
            ].join('\n');
            this.showPokPicker = false;
        }
    };
};

document.addEventListener('DOMContentLoaded', function () {
    const loadingBadge = `<span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100/90 text-slate-500 border border-slate-200/70 whitespace-nowrap" title="Fitur sedang disiapkan"><svg class="w-3 h-3 animate-spin text-slate-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>Segera</span></span>`;

    const ndMap = new Map();

    const pendukungTable = $('#tbl-administrasi-pendukung').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: @json(route('administrasi.pendukung.data')),
            data: (d) => Object.assign(d, { tahun: @json($tahun) }),
        },
        pageLength: 25,
        order: [[0, 'asc']],
        columnDefs: [
            { targets: 0, visible: false },
        ],
        drawCallback: function () {
            const api = this.api();
            const rows = api.rows({ page: 'current' }).nodes();
            let lastGroup = null;
            api.column(0, { page: 'current' }).data().each(function (group, i) {
                if (lastGroup !== group) {
                    const esc = $('<div>').text(group || '-').html();
                    $(rows).eq(i).before(
                        `<tr class="bg-slate-100/90 border-y border-slate-200/80"><td colspan="6" class="py-2.5 px-4 font-bold text-slate-800 text-xs tracking-tight"><span class="inline-flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-sky-500"></span><span>${esc}</span></span></td></tr>`
                    );
                    lastGroup = group;
                }
            });
        },
        columns: [
            { data: 'nama_kegiatan', name: 'nama_kegiatan', className: 'py-3.5 px-4', render: (d) => `<span class="font-bold text-slate-800">${$('<div>').text(d).html()}</span>` },
            { data: 'nama_tahapan', name: 'sub_kegiatans.nama', className: 'py-3.5 px-4', render: (d) => `<span class="font-semibold text-slate-700">${$('<div>').text(d).html()}</span>` },
            { data: 'periode_label', orderable: false, searchable: false, className: 'py-3.5 px-4', render: (d) => `<span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-50 text-slate-600 border border-slate-200/70 text-[11px] font-medium whitespace-nowrap">${$('<div>').text(d).html()}</span>` },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
            {
                data: 'fasih_info',
                orderable: false,
                searchable: false,
                className: 'py-3.5 px-3 text-center',
                render: (info) => {
                    if (info && info.ready && info.export_url) {
                        return `<a href="${info.export_url}" title="Download Template Fasih (Excel)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        </a>`;
                    }
                    const wizardUrl = $('<div>').text(info?.wizard_url || '').html();
                    const tahapanNama = $('<div>').text(info?.tahapan_nama || 'ini').html();
                    return `<button type="button" data-wizard-url="${wizardUrl}" data-tahapan="${tahapanNama}" class="btn-fasih-incomplete inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 transition cursor-pointer whitespace-nowrap" title="Klik untuk melengkapi penugasan petugas di tahapan ini">Belum Lengkap</button>`;
                }
            },
            {
                data: 'nota_dinas_info',
                orderable: false,
                searchable: false,
                className: 'py-3.5 px-3 text-center',
                render: (nd) => {
                    ndMap.set(Number(nd.sub_kegiatan_id), nd);
                    if (nd.exists) {
                        return `<div class="optima-doc-pill">
                            <span class="optima-doc-badge bg-violet-100 text-violet-700" title="Nota Dinas sudah dibuat — arahkan kursor untuk aksi">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <div class="optima-doc-actions">
                                <button type="button" data-nd-sub="${nd.sub_kegiatan_id}" title="Edit Nota Dinas" class="btn-open-nd inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                <a href="${nd.word_url}" title="Download Nota Dinas (Word / DOCX)" class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-sky-50 text-sky-700 hover:bg-sky-100 transition">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                                </a>
                                <a href="${nd.pdf_url}" target="_blank" title="Preview / Download Nota Dinas (PDF)" class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                </a>
                                ${nd.delete_url ? `<button type="button" data-delete-url="${nd.delete_url}" data-delete-label="Nota Dinas" title="Hapus Nota Dinas" class="btn-delete-doc inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-100 transition cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0l1 14h8l1-14"/></svg>
                                </button>` : ''}
                            </div>
                        </div>`;
                    }
                    return `<button type="button" data-nd-sub="${nd.sub_kegiatan_id}" title="Tambah Baru Nota Dinas" class="btn-open-nd optima-add-pill bg-violet-50 hover:bg-violet-100 text-violet-700 border border-violet-200/80 text-[11px] font-semibold cursor-pointer">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
                        <span class="optima-add-label">Tambah Baru</span>
                    </button>`;
                }
            },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
        ],
        language: {
            processing: 'Memuat daftar dokumen pendukung...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ tahapan',
            zeroRecords: 'Belum ada tahapan kegiatan pada tahun ini',
        },
    });

    $('#tbl-administrasi-pendukung').on('click', '.btn-fasih-incomplete', function () {
        const wizardUrl = $(this).data('wizard-url');
        const tahapan = $(this).data('tahapan') || 'ini';
        window.dispatchEvent(new CustomEvent('open-confirm', {
            detail: {
                alertOnly: false,
                title: 'Penugasan Belum Lengkap',
                message: `Tahapan "${tahapan}" belum memiliki penugasan petugas atau wilayah tugas belum terisi sehingga Template Fasih belum dapat diunduh.\n\nApakah Anda ingin melengkapi / menambah petugas di tahapan tersebut?`,
                type: 'warning',
                confirmText: 'Ya, Tambah Petugas',
                cancelText: 'Batal',
                onConfirm: () => {
                    if (wizardUrl) window.location.href = wizardUrl;
                }
            }
        }));
    });

    $('#tbl-administrasi-pendukung').on('click', '.btn-open-nd', function () {
        const id = Number($(this).data('nd-sub'));
        const info = ndMap.get(id);
        if (info) {
            window.dispatchEvent(new CustomEvent('open-nd-modal', { detail: info }));
        }
    });

    $('#tbl-administrasi-pendukung').on('click', '.btn-delete-doc', function () {
        const deleteUrl = $(this).data('delete-url');
        const label = $(this).data('delete-label') || 'dokumen ini';
        if (!deleteUrl) return;
        window.dispatchEvent(new CustomEvent('open-confirm', {
            detail: {
                alertOnly: false,
                title: 'Konfirmasi Hapus',
                message: `Apakah Anda yakin ingin menghapus ${label}? Data yang sudah dibuat akan dihapus permanen.`,
                type: 'danger',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                onConfirm: async () => {
                    try {
                        const res = await fetch(deleteUrl, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                'Accept': 'application/json',
                            },
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            throw new Error(data.message || 'Gagal menghapus dokumen.');
                        }
                        pendukungTable.ajax.reload(null, false);
                        window.dispatchEvent(new CustomEvent('open-confirm', {
                            detail: { alertOnly: true, title: 'Berhasil Dihapus', message: data.message || `${label} berhasil dihapus.`, type: 'success' }
                        }));
                    } catch (err) {
                        window.dispatchEvent(new CustomEvent('open-confirm', {
                            detail: { alertOnly: true, title: 'Gagal Menghapus', message: err.message || 'Terjadi kesalahan saat menghapus dokumen.', type: 'danger' }
                        }));
                    }
                }
            }
        }));
    });
});
</script>
@endpush
