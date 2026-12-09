@extends('layouts.app')

@section('title', 'Surat - Administrasi')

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
    @keyframes suratRowFade {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }
    #tbl-administrasi-surat tbody tr {
        animation: suratRowFade 0.35s cubic-bezier(0.22, 1, 0.36, 1) both;
        transition: background-color 0.2s ease;
    }
    #tbl-administrasi-surat tbody tr:hover {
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
        max-width: 220px;
        opacity: 1;
        margin-left: 5px;
        transform: translateX(0);
        transition-delay: 0.04s;
    }
</style>
@endpush

@section('content')
<div x-data="suratPage()" @open-sk-modal.window="openModal($event.detail)" @open-sp3-modal.window="openSp3Modal($event.detail)" @open-pd-modal.window="openPdModal($event.detail)" @open-disp-modal.window="openDispModal($event.detail)" class="max-w-full mx-auto space-y-5">
    {{-- Header --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 border border-sky-200/70 shrink-0">
                <i data-lucide="files" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Generator Dokumen Surat {{ $tahun }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Cetak dokumen resmi (Word &amp; PDF) per tahapan kegiatan menggunakan acuan <a href="{{ route('administrasi.landasan.index', ['tahun' => $tahun]) }}" class="text-indigo-600 font-semibold hover:underline">Landasan Hukum {{ $tahun }}</a>.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('administrasi.surat.index') }}">
                <select name="tahun" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold text-slate-700">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('administrasi.landasan.index', ['tahun' => $tahun]) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold rounded-xl border {{ $landasan ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-amber-50 text-amber-800 border-amber-200/80' }}">
                <i data-lucide="scale" class="w-3.5 h-3.5"></i>
                <span>{{ $landasan ? "Landasan {$tahun} Siap" : "Lengkapi Landasan {$tahun}" }}</span>
            </a>
        </div>
    </div>

    {{-- Tabel Yajra DataTables --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-4 sm:p-5">
        <div class="overflow-x-auto">
            <table id="tbl-administrasi-surat" class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-4">Nama Kegiatan</th>
                        <th class="py-3.5 px-4">Tahapan</th>
                        <th class="py-3.5 px-4">Periode</th>
                        <th class="py-3.5 px-4 text-center">SK</th>
                        <th class="py-3.5 px-3 text-center">SP3</th>
                        <th class="py-3.5 px-3 text-center">SPK</th>
                        <th class="py-3.5 px-3 text-center">Dispensasi</th>
                        <th class="py-3.5 px-3 text-center">Pemberitahuan Desa</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    {{-- Modal Buat / Edit SK --}}
    <div x-show="skModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-3xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col" x-if="skModal">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/90 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-indigo-100 text-indigo-700">Surat Keputusan (SK)</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-0.5" x-text="skModal.kegiatan"></h3>
                </div>
                <button type="button" @click="skModal = null" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('administrasi.surat.sk.save') }}" class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                @csrf
                <input type="hidden" name="sub_kegiatan_id" :value="skModal.sub_kegiatan_id">
                <input type="hidden" name="no_surat_id" :value="skModal.no_surat_id || ''">
                <input type="hidden" name="rows_json" :value="JSON.stringify(skModal.rows || [])">

                {{-- Nomor SK & Tanggal SK --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Nomor SK</label>
                            <button type="button" @click="generateNoSk()" :disabled="generating"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold cursor-pointer">
                                <i data-lucide="sparkles" class="w-3 h-3"></i>
                                <span x-text="generating ? 'Memproses...' : 'Generate No. SK'"></span>
                            </button>
                        </div>
                        <input type="text" name="no_sk" x-model="skModal.no_sk" required placeholder="Contoh: 12 Tahun 2026"
                               class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-mono font-semibold bg-white">
                        <p x-show="skModal.linked_st_nomor" class="text-[10px] text-slate-400 mt-1">
                            Link ST tahapan: <span class="font-mono text-slate-600" x-text="skModal.linked_st_nomor"></span>
                        </p>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Tanggal SK</label>
                            <button type="button" x-show="skModal.linked_st_tgl" @click="skModal.tgl_sk = skModal.linked_st_tgl"
                                    class="text-[10px] font-bold text-sky-700 hover:underline cursor-pointer">
                                Ikuti Tanggal ST
                            </button>
                        </div>
                        <input type="date" name="tgl_sk" x-model="skModal.tgl_sk" required
                               class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                    </div>
                </div>

                {{-- Role, Tahun, KPA --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Peran / Role</label>
                        <div class="flex gap-1.5 mb-1.5">
                            <button type="button" @click="applyRolePreset('Petugas')" :class="skModal.role === 'Petugas' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600'" class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Petugas</button>
                            <button type="button" @click="applyRolePreset('Pengajar')" :class="skModal.role === 'Pengajar' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600'" class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Pengajar</button>
                        </div>
                        <input type="text" name="role" x-model="skModal.role" @input="syncRoleInRows()" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tahun Anggaran</label>
                        <input type="number" name="tahun" x-model.number="skModal.tahun" min="2020" max="2100" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold mt-6">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Nama KPA</label>
                            @if($prevLandasan?->kpa)
                                <button type="button" @click="skModal.kpa = @js($prevLandasan->kpa)" class="text-[10px] font-bold text-violet-700 hover:underline cursor-pointer">
                                    Salin {{ $tahun - 1 }}
                                </button>
                            @endif
                        </div>
                        <input type="text" name="kpa" x-model="skModal.kpa" required placeholder="Nama Kuasa Pengguna Anggaran" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold mt-6">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kegiatan</label>
                    <input type="text" name="kegiatan" x-model="skModal.kegiatan" required placeholder="Contoh: Survei Sosial Ekonomi Nasional Tahun 2026" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                    <p class="text-[10px] text-slate-400 mt-1">Mengubah nama ini otomatis memperbarui Nama Lengkap / Detail Kegiatan pada Master Kegiatan.</p>
                </div>

                {{-- Ringkasan Landasan Hukum --}}
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px]">
                    <div><span class="text-slate-400 block">Kepka BPS RI:</span><strong class="text-slate-700">{{ $landasan?->no_kepka ?: 'Belum diisi' }}</strong></div>
                    <div><span class="text-slate-400 block">Kepka KPA:</span><strong class="text-slate-700">{{ $landasan?->no_kepka_kpa ?: 'Belum diisi' }}</strong></div>
                    <div><span class="text-slate-400 block">No DIPA:</span><strong class="text-slate-700">{{ $landasan?->no_dipa ?: 'Belum diisi' }}</strong></div>
                </div>

                {{-- Tabel Lampiran ($table_role & $table_honor) --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-700">Daftar Petugas &amp; Honor Lampiran SK</label>
                        <button type="button" @click="addSkRow()" class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-bold cursor-pointer">+ Tambah Baris</button>
                    </div>
                    <div class="border border-slate-200 rounded-2xl overflow-hidden">
                        <table class="w-full text-left text-[11px]">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                <tr>
                                    <th class="p-2">Nama</th>
                                    <th class="p-2">Bertugas Sebagai</th>
                                    <th class="p-2">Mitra/Organik</th>
                                    <th class="p-2">Volume</th>
                                    <th class="p-2">Harga Satuan</th>
                                    <th class="p-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(r, rIdx) in skModal.rows" :key="'sk-r-' + rIdx">
                                    <tr>
                                        <td class="p-1.5"><input type="text" x-model="r.nama" class="w-full border border-slate-200 rounded-lg px-2 py-1"></td>
                                        <td class="p-1.5"><input type="text" x-model="r.role" class="w-full border border-slate-200 rounded-lg px-2 py-1"></td>
                                        <td class="p-1.5">
                                            <select x-model="r.tipe" class="w-full border border-slate-200 rounded-lg px-2 py-1 bg-white">
                                                <option value="Organik">Organik</option>
                                                <option value="Mitra">Mitra</option>
                                            </select>
                                        </td>
                                        <td class="p-1.5"><input type="text" x-model="r.volume" class="w-full border border-slate-200 rounded-lg px-2 py-1"></td>
                                        <td class="p-1.5"><input type="text" x-model="r.harga_satuan" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-right"></td>
                                        <td class="p-1.5 text-center">
                                            <button type="button" @click="skModal.rows.splice(rIdx, 1)" class="text-rose-500 hover:text-rose-700 font-bold cursor-pointer">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="skModal = null" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Simpan Data SK</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Buat / Edit SP3 --}}
    <div x-show="sp3Modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-4xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col" x-if="sp3Modal">
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/90 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-emerald-100 text-emerald-800">Surat Pernyataan Penyelesaian Pekerjaan (SP3)</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-1" x-text="sp3Modal.kegiatan"></h3>
                </div>
                <button type="button" @click="sp3Modal = null" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-white cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('administrasi.surat.sp3.save') }}" class="p-6 space-y-4 overflow-y-auto text-xs">
                @csrf
                <input type="hidden" name="sub_kegiatan_id" :value="sp3Modal.sub_kegiatan_id">
                <input type="hidden" name="pok_item_id" :value="sp3Modal.pok_item_id || ''">
                <input type="hidden" name="rows_json" :value="JSON.stringify(sp3Modal.rows || [])">

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Nomor SP3</label>
                        <input type="text" name="no_sp3" x-model="sp3Modal.no_sp3" required placeholder="Contoh: 016/33072/SP3/08/2026"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal SP3</label>
                        <input type="date" name="tgl_sp3" x-model="sp3Modal.tgl_sp3" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tahun</label>
                        <input type="number" name="tahun" x-model.number="sp3Modal.tahun" min="2020" max="2100" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Nama Kegiatan</label>
                        <input type="text" name="kegiatan" x-model="sp3Modal.kegiatan" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Jadwal Pelaksanaan</label>
                            <input type="text" name="jadwal" x-model="sp3Modal.jadwal" placeholder="6-22 Juli 2026"
                                class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Satuan</label>
                            <input type="text" name="satuan" x-model="sp3Modal.satuan" placeholder="JP / O-B / O-K"
                                class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Uraian Pembayaran (berupa ...)</label>
                    <input type="text" name="uraian_pembayaran" x-model="sp3Modal.uraian_pembayaran" placeholder="Contoh: Honor pengajar pelatihan petugas..."
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                </div>

                {{-- Pembebanan POK --}}
                <div class="p-3.5 rounded-2xl bg-emerald-50/40 border border-emerald-200/70 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="font-bold text-emerald-900">Pembebanan Anggaran (POK)</label>
                        <button type="button" @click="sp3PokPicker = !sp3PokPicker; if (sp3PokPicker) searchPokForSp3()"
                            class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                            <i data-lucide="search" class="w-3 h-3"></i>
                            <span x-text="sp3PokPicker ? 'Tutup Pencarian POK' : 'Pilih dari POK'"></span>
                        </button>
                    </div>
                    <div x-show="sp3PokPicker" x-cloak class="space-y-2 p-3 rounded-xl bg-white border border-emerald-200">
                        <input type="text" x-model="sp3PokQuery" @input.debounce.250ms="searchPokForSp3()"
                            placeholder="Cari akun, RO, komponen, atau uraian POK..."
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <p x-show="sp3PokLoading" class="text-[11px] text-emerald-700 font-semibold">Mencari POK...</p>
                        <div class="max-h-40 overflow-y-auto space-y-1.5">
                            <template x-for="item in sp3PokResults" :key="'sp3-pok-' + item.id">
                                <button type="button" @click="selectPokForSp3(item)"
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
                    <textarea name="mata_anggaran" x-model="sp3Modal.mata_anggaran" rows="4"
                        placeholder="2905.BMA.004 (PUBLIKASI/LAPORAN ...),&#10;051 (Persiapan),&#10;A (Tanpa Sub Komponen),&#10;521213 (Belanja Honor Output Kegiatan)"
                        class="w-full border border-emerald-200 rounded-xl px-3 py-2 bg-white font-mono text-[11px]"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Ketua Tim</label>
                        <input type="text" name="ketuatim" x-model="sp3Modal.ketuatim" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIP Ketua Tim</label>
                        <input type="text" name="nip" x-model="sp3Modal.nip"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Jabatan Ketua Tim</label>
                        <input type="text" name="jabatan_ketua" x-model="sp3Modal.jabatan_ketua"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kepala BPS (Mengetahui)</label>
                        <input type="text" name="kepala_nama" x-model="sp3Modal.kepala_nama"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIP Kepala BPS</label>
                        <input type="text" name="kepala_nip" x-model="sp3Modal.kepala_nip"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-mono">
                    </div>
                </div>

                {{-- Rincian Petugas SP3 --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-700">Rincian Petugas &amp; Pembayaran</label>
                        <button type="button" @click="addSp3Row()"
                            class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold cursor-pointer">+ Tambah Baris</button>
                    </div>
                    <div class="border border-slate-200 rounded-2xl overflow-x-auto max-h-60 overflow-y-auto">
                        <table class="w-full text-left text-[11px]">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 sticky top-0">
                                <tr>
                                    <th class="p-2 w-8 text-center">No</th>
                                    <th class="p-2">Nama</th>
                                    <th class="p-2 w-16 text-center">Gol</th>
                                    <th class="p-2 w-20 text-center">Satuan</th>
                                    <th class="p-2 w-20 text-center">Vol</th>
                                    <th class="p-2 w-28 text-right">Harga Satuan</th>
                                    <th class="p-2 w-28 text-right">Jumlah</th>
                                    <th class="p-2 w-28">Ket</th>
                                    <th class="p-2 w-8"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(r, idx) in sp3Modal.rows" :key="'sp3-r-' + idx">
                                    <tr>
                                        <td class="p-2 text-center font-bold text-slate-400" x-text="idx + 1"></td>
                                        <td class="p-1.5"><input type="text" x-model="r.nama" class="w-full border border-slate-200 rounded-lg px-2 py-1"></td>
                                        <td class="p-1.5"><input type="text" x-model="r.gol" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-center"></td>
                                        <td class="p-1.5"><input type="text" x-model="r.satuan" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-center"></td>
                                        <td class="p-1.5"><input type="number" min="0" x-model.number="r.vol_jumlah" @input="recalcSp3Row(idx)" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-center font-bold"></td>
                                        <td class="p-1.5"><input type="number" min="0" x-model.number="r.harga_satuan" @input="recalcSp3Row(idx)" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-right"></td>
                                        <td class="p-1.5"><input type="number" min="0" x-model.number="r.total_dibayar" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-right font-bold bg-slate-50"></td>
                                        <td class="p-1.5"><input type="text" x-model="r.keterangan" class="w-full border border-slate-200 rounded-lg px-2 py-1"></td>
                                        <td class="p-1.5 text-center"><button type="button" @click="sp3Modal.rows.splice(idx, 1)" class="text-rose-500 font-bold cursor-pointer">&times;</button></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="sp3Modal = null" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Simpan SP3</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Buat / Edit Surat Pemberitahuan Desa --}}
    <div x-show="pdModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-4xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col" x-if="pdModal">
            <div class="px-6 py-4 bg-gradient-to-r from-sky-50/90 via-indigo-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-sky-100 text-sky-800">Surat Pemberitahuan Desa</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-1" x-text="pdModal.kegiatan"></h3>
                </div>
                <button type="button" @click="pdModal = null" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-white cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('administrasi.surat.pemberitahuan-desa.save') }}" class="p-6 space-y-4 overflow-y-auto text-xs">
                @csrf
                <input type="hidden" name="sub_kegiatan_id" :value="pdModal.sub_kegiatan_id">
                <input type="hidden" name="kode_arsip" :value="pdModal.kode_arsip || 'VS.220'">
                <input type="hidden" name="rows_json" :value="JSON.stringify(getSelectedDesaRows())">

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-5">
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Nomor Surat <span class="text-[10px] font-normal text-slate-400">(disimpan saat Simpan Surat)</span></label>
                            <button type="button" @click="generateNoPd()" :disabled="generatingPd"
                                class="text-[10px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 px-2 py-0.5 rounded-lg cursor-pointer transition shrink-0">
                                <span x-text="generatingPd ? 'Generating...' : 'Generate No Surat'"></span>
                            </button>
                        </div>
                        <input type="text" name="no_surat" x-model="pdModal.no_surat" required placeholder="Klik Generate atau ketik manual"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div class="sm:col-span-3 relative">
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <label class="font-semibold text-slate-700">Kode Arsip</label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="pdModal.kode_arsip = 'VS.220'; showKodeArsipList = false"
                                    :class="pdModal.kode_arsip === 'VS.220' ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-700 border border-sky-200'"
                                    class="px-1.5 py-0.5 rounded text-[9px] font-bold cursor-pointer" title="Survei">VS.220</button>
                                <button type="button" @click="pdModal.kode_arsip = 'SS.220'; showKodeArsipList = false"
                                    :class="pdModal.kode_arsip === 'SS.220' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 border border-indigo-200'"
                                    class="px-1.5 py-0.5 rounded text-[9px] font-bold cursor-pointer" title="Sensus">SS.220</button>
                            </div>
                        </div>
                        <input type="text" x-model="pdModal.kode_arsip"
                            @focus="searchKodeArsip()"
                            @input.debounce.200ms="searchKodeArsip()"
                            @click.away="showKodeArsipList = false"
                            placeholder="VS.220 / SS.220" autocomplete="off"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-mono">
                        <div x-show="showKodeArsipList && kodeArsipResults.length > 0" x-cloak
                            class="absolute left-0 right-0 top-full mt-1 z-50 bg-white border border-slate-200 rounded-xl shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="(ka, kIdx) in kodeArsipResults" :key="'ka-' + kIdx">
                                <button type="button"
                                    @mousedown.prevent="pdModal.kode_arsip = ka.kode; showKodeArsipList = false"
                                    class="w-full text-left px-2.5 py-1.5 hover:bg-sky-50 cursor-pointer">
                                    <span class="font-mono font-bold text-indigo-700" x-text="ka.kode"></span>
                                    <span class="block text-[10px] text-slate-500 truncate" x-text="ka.uraian"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Surat</label>
                        <input type="date" name="tgl_surat" x-model="pdModal.tgl_surat" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Lampiran</label>
                        <input type="text" name="lampiran" x-model="pdModal.lampiran" placeholder="1 (satu) lembar"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Perihal</label>
                        <input type="text" name="perihal" x-model="pdModal.perihal" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tahun</label>
                        <input type="number" name="tahun" x-model.number="pdModal.tahun" min="2020" max="2100" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Kegiatan (Judul Lampiran)</label>
                    <input type="text" name="kegiatan" x-model="pdModal.kegiatan" required
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Paragraf Pembuka (Deskripsi Survei/Kegiatan)</label>
                    <textarea name="paragraf_pembuka" x-model="pdModal.paragraf_pembuka" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white"></textarea>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Paragraf Pengantar Poin</label>
                    <textarea name="paragraf_pengantar" x-model="pdModal.paragraf_pengantar" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white"></textarea>
                </div>

                <div class="space-y-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Poin 1 (Jadwal Pelaksanaan)</label>
                        <textarea name="poin_1" x-model="pdModal.poin_1" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Poin 2 (Jumlah Sampel, Kecamatan &amp; Desa)</label>
                        <textarea name="poin_2" x-model="pdModal.poin_2" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white"></textarea>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Poin 3 (Moda / Standar Pelaksanaan)</label>
                        <textarea name="poin_3" x-model="pdModal.poin_3" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white"></textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Kepala BPS</label>
                        <input type="text" name="kepala_nama" x-model="pdModal.kepala_nama" readonly class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-100 text-slate-600 font-semibold cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIP Kepala BPS</label>
                        <input type="text" name="kepala_nip" x-model="pdModal.kepala_nip" readonly class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-100 text-slate-600 font-mono cursor-not-allowed">
                    </div>
                </div>

                {{-- Daftar Desa/Kelurahan Sampel (Semua Desa, Search, Check/Uncheck All, Terpilih di Atas) --}}
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="font-bold text-slate-700">
                            Daftar Desa/Kelurahan Lampiran (<span x-text="pdSelectedDesaKeys.length"></span> dari <span x-text="allDesas.length"></span> terpilih)
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="checkAllVisibleDesas()"
                                class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold cursor-pointer hover:bg-emerald-100">Check All</button>
                            <button type="button" @click="uncheckAllVisibleDesas()"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold cursor-pointer hover:bg-rose-100">Uncheck All</button>
                        </div>
                    </div>
                    <input type="text" x-model="pdDesaSearch" placeholder="Cari kecamatan, nama desa/kelurahan, atau kode..."
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50 focus:bg-white text-xs">
                    <div class="border border-slate-200 rounded-2xl overflow-x-auto max-h-60 overflow-y-auto">
                        <table class="w-full text-left text-[11px]">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 sticky top-0">
                                <tr>
                                    <th class="p-2 w-10 text-center">Pilih</th>
                                    <th class="p-2 w-16 text-center">Kode Kec</th>
                                    <th class="p-2">Kecamatan</th>
                                    <th class="p-2 w-16 text-center">Kode Desa</th>
                                    <th class="p-2">Desa/Kelurahan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="d in getSortedFilteredDesas()" :key="desaKey(d)">
                                    <tr @click="toggleDesa(d)" :class="isDesaSelected(d) ? 'bg-sky-50/60' : 'hover:bg-slate-50/70'" class="cursor-pointer transition-colors">
                                        <td class="p-2 text-center" @click.stop>
                                            <input type="checkbox" :checked="isDesaSelected(d)" @change="toggleDesa(d)" class="rounded border-slate-300 text-sky-600 cursor-pointer">
                                        </td>
                                        <td class="p-2 text-center font-mono text-slate-600" x-text="d.kode_kec"></td>
                                        <td class="p-2 font-semibold text-slate-700" x-text="d.kecamatan"></td>
                                        <td class="p-2 text-center font-mono text-slate-600" x-text="d.kode_desa"></td>
                                        <td class="p-2 font-bold text-slate-800" x-text="d.desa"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="pdModal = null" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Simpan Surat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL SURAT DISPENSASI -->
    <div x-show="dispModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-4xl w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto" x-if="dispModal">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-amber-50 text-amber-700 border border-amber-100">Surat Permohonan Dispensasi</span>
                    <h3 class="text-lg font-bold text-slate-800 tracking-tight mt-1" x-text="dispModal.kegiatan_label || 'Dispensasi Pelatihan'"></h3>
                </div>
                <button type="button" @click="dispModal = null" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('administrasi.surat.dispensasi.save') }}" @submit.prevent="saveDispAjax(true)" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="sub_kegiatan_id" :value="dispModal.sub_kegiatan_id">

                {{-- Opsi Samakan dengan Tahapan Persiapan --}}
                <template x-if="dispModal.persiapan_stages && dispModal.persiapan_stages.length > 0">
                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-indigo-900">Samakan dengan Tahapan Persiapan?</p>
                            <p class="text-[11px] text-indigo-700">Ambil tanggal pelaksanaan &amp; daftar petugas langsung dari tahapan Persiapan.</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <template x-if="dispModal.persiapan_stages.length > 1">
                                <select x-model="dispSelectedPersiapanId" class="border border-indigo-200 rounded-xl px-2.5 py-1.5 bg-white text-slate-700 font-semibold">
                                    <template x-for="st in dispModal.persiapan_stages" :key="st.id">
                                        <option :value="st.id" x-text="st.nama"></option>
                                    </template>
                                </select>
                            </template>
                            <button type="button" @click="applyPersiapanStage()" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer whitespace-nowrap">
                                Samakan Waktu &amp; Petugas
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Nomor Surat & Tanggal --}}
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-5">
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Surat</label>
                        <div class="flex gap-1.5">
                            <input type="text" name="no_surat" x-model="dispModal.no_surat" :readonly="dispModal.exists && !dispModal.edit_no_surat"
                                placeholder="B-.../33070/VS.330/2026"
                                :class="(dispModal.exists && !dispModal.edit_no_surat) ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white'"
                                class="flex-1 border border-slate-200 rounded-xl px-3 py-2 font-mono">
                            <button type="button" x-show="dispModal.exists && !dispModal.edit_no_surat" @click="dispModal.edit_no_surat = true"
                                class="px-2.5 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-bold whitespace-nowrap cursor-pointer">Edit</button>
                            <button type="button" x-show="!dispModal.exists || dispModal.edit_no_surat" @click="generateNoDisp()" :disabled="generatingDisp"
                                class="px-2.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold whitespace-nowrap cursor-pointer disabled:opacity-50"
                                x-text="generatingDisp ? '...' : 'Generate'"></button>
                        </div>
                    </div>
                    <div class="sm:col-span-3 relative">
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <label class="font-semibold text-slate-700">Kode Arsip</label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="dispModal.kode_arsip = 'VS.330'; showDispKodeList = false"
                                    :class="dispModal.kode_arsip === 'VS.330' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                    class="px-1.5 py-0.5 rounded text-[9px] font-bold cursor-pointer">VS.330</button>
                                <button type="button" @click="dispModal.kode_arsip = 'VS.220'; showDispKodeList = false"
                                    :class="dispModal.kode_arsip === 'VS.220' ? 'bg-sky-600 text-white' : 'bg-sky-50 text-sky-700 border border-sky-200'"
                                    class="px-1.5 py-0.5 rounded text-[9px] font-bold cursor-pointer">VS.220</button>
                            </div>
                        </div>
                        <input type="text" name="kode_arsip" x-model="dispModal.kode_arsip"
                            @focus="searchDispKodeArsip()"
                            @input.debounce.200ms="searchDispKodeArsip()"
                            @click.away="showDispKodeList = false"
                            placeholder="VS.330 / VS.220" autocomplete="off"
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-mono">
                        <div x-show="showDispKodeList && dispKodeResults.length > 0" x-cloak
                            class="absolute left-0 right-0 top-full mt-1 z-50 bg-white border border-slate-200 rounded-xl shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100">
                            <template x-for="(ka, kIdx) in dispKodeResults" :key="'dka-' + kIdx">
                                <button type="button"
                                    @mousedown.prevent="dispModal.kode_arsip = ka.kode; showDispKodeList = false"
                                    class="w-full text-left px-2.5 py-1.5 hover:bg-amber-50 cursor-pointer">
                                    <div class="font-mono font-bold text-[11px] text-amber-700" x-text="ka.kode"></div>
                                    <div class="text-[10px] text-slate-500 truncate" x-text="ka.uraian || ka.kategori || '-'"></div>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Surat</label>
                        <input type="date" name="tgl_surat" x-model="dispModal.tgl_surat" required
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Lampiran</label>
                        <input type="text" name="lampiran" x-model="dispModal.lampiran" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Perihal</label>
                        <input type="text" name="perihal" x-model="dispModal.perihal" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tujuan Kegiatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="tujuan_kegiatan" x-model="dispModal.tujuan_kegiatan" required
                        placeholder="Pelatihan Petugas Pendataan ... Kab. Wonosobo"
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                        <input type="date" name="tgl_mulai" x-model="dispModal.tgl_mulai" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Selesai <span class="text-rose-500">*</span></label>
                        <input type="date" name="tgl_selesai" x-model="dispModal.tgl_selesai" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tempat <span class="text-rose-500">*</span></label>
                        <input type="text" name="tempat" x-model="dispModal.tempat" required class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                        <div class="flex flex-wrap gap-1 mt-1">
                            <button type="button" @click="dispModal.tempat = 'Aula BPS Kabupaten Wonosobo'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-semibold text-slate-700 cursor-pointer">Aula BPS</button>
                            <button type="button" @click="dispModal.tempat = 'Ruang Kepala BPS Wonosobo'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-semibold text-slate-700 cursor-pointer">Ruang Kepala</button>
                        </div>
                    </div>
                </div>

                {{-- Share Link Box --}}
                <div class="p-3.5 rounded-2xl border border-emerald-200 bg-emerald-50/50 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-emerald-900">Link Pengisian Mandiri Petugas (Tanpa Login)</p>
                            <p class="text-[11px] text-emerald-700">1 link untuk semua petugas yang membutuhkan dispensasi. Syarat: Tujuan &amp; Waktu sudah terisi dan disimpan.</p>
                        </div>
                        <button type="button" @click="saveDispAjax(false)" :disabled="dispSaving"
                            class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50 whitespace-nowrap"
                            x-text="dispSaving ? 'Menyimpan...' : (dispModal.share_url ? 'Simpan Perubahan' : 'Simpan & Aktifkan Link Share')"></button>
                    </div>
                    <template x-if="dispModal.share_url">
                        <div class="flex items-center gap-2 pt-1">
                            <input type="text" :value="dispModal.share_url" readonly class="flex-1 border border-emerald-200 rounded-xl px-3 py-2 bg-white text-slate-700 font-mono text-[11px]">
                            <button type="button" data-pulse-confirm @click="copyDispShareLink()" class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 font-bold cursor-pointer whitespace-nowrap inline-flex items-center gap-1.5 transition-all">
                                <span class="optima-icon-blur-enter" x-text="dispCopied ? '✓ Tersalin!' : 'Copy Link'"></span>
                            </button>
                            <a :href="dispModal.share_url" target="_blank" class="px-3 py-2 rounded-xl bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-100 font-bold whitespace-nowrap">Buka</a>
                        </div>
                    </template>
                </div>

                {{-- Daftar Petugas & Input Manual --}}
                <div class="space-y-2.5 pt-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <label class="font-bold text-slate-700">
                                Daftar Petugas (<span class="text-emerald-700" x-text="(dispModal.rows || []).filter(r => r.is_filled).length"></span> dari <span x-text="(dispModal.rows || []).length"></span> sudah terisi)
                            </label>
                            <p class="text-[11px] text-slate-400">Klik nama petugas untuk mengisi / mengubah Unit Kerja &amp; Alamat secara manual. Petugas yang tidak butuh surat cukup dibiarkan kosong.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="syncDispOfficersFrom('current')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer">Sync Tahapan Ini</button>
                            <template x-if="dispModal.persiapan_stages && dispModal.persiapan_stages.length > 0">
                                <button type="button" @click="syncDispOfficersFrom('persiapan')" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-semibold cursor-pointer">Sync Persiapan</button>
                            </template>
                            <template x-if="dispModal.pelaksanaan_stages && dispModal.pelaksanaan_stages.length > 0">
                                <button type="button" @click="syncDispOfficersFrom('pelaksanaan')" class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-semibold cursor-pointer">Sync Pelaksanaan</button>
                            </template>
                        </div>
                    </div>

                    <input type="text" x-model="dispOfficerSearch" placeholder="Cari nama petugas atau kecamatan..."
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50/70 focus:bg-white">

                    <div class="max-h-72 overflow-y-auto border border-slate-200 rounded-2xl divide-y divide-slate-100">
                        <template x-for="(off, idx) in getFilteredDispOfficers()" :key="off.user_id">
                            <div class="p-3 transition" :class="off.is_filled ? 'bg-emerald-50/35' : 'bg-white'">
                                <div class="flex items-center justify-between gap-2 cursor-pointer" @click="toggleDispOfficerEdit(off.user_id)">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-slate-800" x-text="off.nama"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold" x-text="off.role"></span>
                                            <span class="text-[11px] text-slate-400" x-text="off.kecamatan"></span>
                                        </div>
                                        <template x-if="off.is_filled">
                                            <p class="text-[11px] text-emerald-700 font-medium mt-0.5 truncate" x-text="off.unit_kerja + ' — ' + off.alamat"></p>
                                        </template>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <template x-if="off.is_filled">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                                <span x-text="off.filled_via === 'link' ? '✓ Terisi (Link)' : '✓ Terisi (Manual)'"></span>
                                            </span>
                                        </template>
                                        <template x-if="!off.is_filled">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-semibold">Belum / Tidak Perlu</span>
                                        </template>
                                        <template x-if="off.is_filled && dispModal.id">
                                            <div class="inline-flex items-center gap-1" @click.stop>
                                                <a :href="dispModal.word_url + '?user_id=' + off.user_id" title="Download DOCX petugas ini"
                                                    class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100">W</a>
                                                <a :href="dispModal.pdf_url + '?user_id=' + off.user_id" target="_blank" title="Preview PDF petugas ini"
                                                    class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100">P</a>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Inline Form Unit Kerja & Alamat --}}
                                <div x-show="dispActiveUserId === off.user_id" x-cloak class="mt-3 pt-3 border-t border-slate-200/80 space-y-2.5">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Unit Kerja</label>
                                            <input type="text" x-model="dispEditUnit" placeholder="Contoh: MI Ma'arif Karangluhur"
                                                class="w-full border border-slate-200 rounded-xl px-3 py-1.5 bg-white">
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Alamat Unit Kerja</label>
                                            <input type="text" x-model="dispEditAlamat" placeholder="Contoh: Marong Karangluhur Kertek"
                                                class="w-full border border-slate-200 rounded-xl px-3 py-1.5 bg-white">
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" x-show="off.is_filled" @click="clearDispOfficerInline(off.user_id)"
                                            class="px-2.5 py-1 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-semibold cursor-pointer">Hapus / Tidak Perlu</button>
                                        <button type="button" @click="dispActiveUserId = null"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 font-semibold cursor-pointer">Tutup</button>
                                        <button type="button" @click="saveDispOfficerInline(off.user_id)"
                                            class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">Simpan Petugas</button>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template x-if="getFilteredDispOfficers().length === 0">
                            <div class="p-4 text-center text-slate-400">Belum ada petugas tersinkron. Klik Sync Tahapan / Persiapan / Pelaksanaan di atas.</div>
                        </template>
                    </div>
                </div>

                <div class="pt-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-slate-100">
                    <div class="flex items-center gap-2">
                        <template x-if="dispModal.id && (dispModal.rows || []).some(r => r.is_filled)">
                            <div class="flex items-center gap-2">
                                <a :href="dispModal.word_url" class="px-3 py-2 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-bold">Export Semua DOCX</a>
                                <a :href="dispModal.pdf_url" target="_blank" class="px-3 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 font-bold">Preview Semua PDF</a>
                            </div>
                        </template>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="dispModal = null" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Tutup</button>
                        <button type="submit" :disabled="dispSaving" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer disabled:opacity-50" x-text="dispSaving ? 'Menyimpan...' : 'Simpan Surat'"></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
window.suratPage = function () {
    const defaultKpa = @js($landasan?->kpa ?: ($prevLandasan?->kpa ?: ''));
    return {
        skModal: null,
        sp3Modal: null,
        pdModal: null,
        dispModal: null,
        dispSelectedPersiapanId: '',
        dispOfficerSearch: '',
        dispActiveUserId: null,
        dispEditUnit: '',
        dispEditAlamat: '',
        dispSaving: false,
        generatingDisp: false,
        dispCopied: false,
        showDispKodeList: false,
        dispKodeResults: [],
        sp3PokPicker: false,
        sp3PokQuery: '',
        sp3PokResults: [],
        sp3PokLoading: false,
        generating: false,
        generatingPd: false,
        allDesas: @json($allDesas ?? []),
        pdDesaSearch: '',
        pdSelectedDesaKeys: [],
        showKodeArsipList: false,
        kodeArsipResults: [],
        desaKey(d) {
            return String(d?.kode_kec || '-') + '|' + String(d?.kode_desa || '-') + '|' + String(d?.desa || '-');
        },
        isDesaSelected(d) {
            return this.pdSelectedDesaKeys.includes(this.desaKey(d));
        },
        toggleDesa(d) {
            const k = this.desaKey(d);
            const idx = this.pdSelectedDesaKeys.indexOf(k);
            if (idx >= 0) {
                this.pdSelectedDesaKeys.splice(idx, 1);
            } else {
                this.pdSelectedDesaKeys.push(k);
            }
        },
        getSortedFilteredDesas() {
            const q = String(this.pdDesaSearch || '').trim().toLowerCase();
            const filtered = q === ''
                ? this.allDesas
                : this.allDesas.filter(d =>
                    String(d.kecamatan || '').toLowerCase().includes(q)
                    || String(d.desa || '').toLowerCase().includes(q)
                    || String(d.kode_kec || '').toLowerCase().includes(q)
                    || String(d.kode_desa || '').toLowerCase().includes(q)
                );
            const selectedSet = new Set(this.pdSelectedDesaKeys);
            return [...filtered].sort((a, b) => {
                const aSel = selectedSet.has(this.desaKey(a)) ? 0 : 1;
                const bSel = selectedSet.has(this.desaKey(b)) ? 0 : 1;
                return aSel - bSel;
            });
        },
        checkAllVisibleDesas() {
            const visible = this.getSortedFilteredDesas();
            const set = new Set(this.pdSelectedDesaKeys);
            visible.forEach(d => set.add(this.desaKey(d)));
            this.pdSelectedDesaKeys = Array.from(set);
        },
        uncheckAllVisibleDesas() {
            const visibleKeys = new Set(this.getSortedFilteredDesas().map(d => this.desaKey(d)));
            this.pdSelectedDesaKeys = this.pdSelectedDesaKeys.filter(k => !visibleKeys.has(k));
        },
        getSelectedDesaRows() {
            const set = new Set(this.pdSelectedDesaKeys);
            return this.allDesas.filter(d => set.has(this.desaKey(d)));
        },
        async searchKodeArsip() {
            const q = String(this.pdModal?.kode_arsip || '').trim();
            try {
                const url = @json(route('administrasi.no-surat.kode-arsip')) + '?q=' + encodeURIComponent(q);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.kodeArsipResults = Array.isArray(data) ? data : (data.items || []);
                this.showKodeArsipList = true;
            } catch (e) {
                this.kodeArsipResults = [];
            }
        },
        syncModalFlatpickr() {
            this.$nextTick(() => {
                document.querySelectorAll('.flatpickr-input, input[type="date"]').forEach((el) => {
                    if (el._flatpickr && el.tagName === 'INPUT' && !el.classList.contains('optima-date-alt')) {
                        el._flatpickr.setDate(el.value || null, false);
                    }
                });
            });
        },
        openPdModal(info) {
            this.pdModal = JSON.parse(JSON.stringify(info));
            if (!this.pdModal.kode_arsip) {
                this.pdModal.kode_arsip = 'VS.220';
            }
            this.pdDesaSearch = '';
            this.showKodeArsipList = false;
            const initialRows = Array.isArray(this.pdModal.rows) ? this.pdModal.rows : [];
            this.pdSelectedDesaKeys = initialRows.map(r => this.desaKey(r));
            this.syncModalFlatpickr();
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        async generateNoPd() {
            if (!this.pdModal || this.generatingPd) return;
            this.generatingPd = true;
            try {
                const res = await fetch('{{ route('administrasi.surat.pemberitahuan-desa.generate-no') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        sub_kegiatan_id: this.pdModal.sub_kegiatan_id,
                        tanggal_surat: this.pdModal.tgl_surat || @js(now()->format('Y-m-d')),
                        perihal: this.pdModal.perihal || ('Pemberitahuan Pelaksanaan ' + (this.pdModal.kegiatan || '')),
                        kode_arsip: this.pdModal.kode_arsip || 'VS.220',
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.ok) {
                    optimaAlert(json.message || 'Gagal mengambil nomor surat.', 'Gagal Generate Nomor', 'danger');
                    return;
                }
                this.pdModal.no_surat = json.no_surat;
                this.pdModal.tgl_surat = json.tgl_surat;
            } catch (e) {
                optimaAlert('Terjadi kesalahan saat generate nomor surat.', 'Error', 'danger');
            } finally {
                this.generatingPd = false;
            }
        },
        openSp3Modal(info) {
            this.sp3Modal = JSON.parse(JSON.stringify(info));
            this.sp3PokPicker = false;
            this.sp3PokQuery = '';
            this.sp3PokResults = [];
            this.syncModalFlatpickr();
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        recalcSp3Row(idx) {
            if (!this.sp3Modal || !this.sp3Modal.rows || !this.sp3Modal.rows[idx]) return;
            const r = this.sp3Modal.rows[idx];
            r.total_dibayar = Math.round((Number(r.vol_jumlah || 0)) * (Number(r.harga_satuan || 0)));
        },
        addSp3Row() {
            if (!this.sp3Modal) return;
            this.sp3Modal.rows.push({
                nama: '',
                gol: '-',
                satuan: this.sp3Modal.satuan || 'O-B',
                vol_jumlah: 1,
                harga_satuan: 0,
                total_dibayar: 0,
                keterangan: '',
            });
        },
        async searchPokForSp3() {
            if (!this.sp3Modal) return;
            this.sp3PokLoading = true;
            try {
                const url = @json(route('administrasi.pok.search-items'))
                    + '?tahun=' + encodeURIComponent(this.sp3Modal.tahun || new Date().getFullYear())
                    + '&q=' + encodeURIComponent(this.sp3PokQuery || '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.sp3PokResults = data.items || [];
                }
            } finally {
                this.sp3PokLoading = false;
            }
        },
        selectPokForSp3(item) {
            if (!this.sp3Modal) return;
            this.sp3Modal.pok_item_id = item.id;
            const roRaw = String(item.ro_nama || item.kro_nama || '-');
            const roShort = roRaw.includes(':') ? roRaw.substring(roRaw.indexOf(':') + 1).trim() : roRaw.trim();
            this.sp3Modal.mata_anggaran = [
                (item.ro_kode || '-') + ' (' + roShort + '),',
                (item.komponen_kode || '-') + ' (' + (item.komponen_nama || '-') + '),',
                'A (Tanpa Sub Komponen),',
                (item.akun_kode || '-') + ' (' + (item.akun_nama || '-') + ')'
            ].join('\n');
            if (item.uraian && !this.sp3Modal.uraian_pembayaran) {
                this.sp3Modal.uraian_pembayaran = item.uraian;
            }
            this.sp3PokPicker = false;
        },
        openModal(info) {
            this.skModal = {
                sub_kegiatan_id: info.sub_kegiatan_id,
                no_surat_id: '',
                no_sk: info.no_sk || '',
                tgl_sk: info.tgl_sk || '',
                role: info.role || 'Petugas',
                kegiatan: info.kegiatan || '',
                tahun: info.tahun || {{ $tahun }},
                kpa: info.kpa || defaultKpa,
                linked_st_nomor: info.linked_st_nomor || '',
                linked_st_tgl: info.linked_st_tgl || '',
                rows: Array.isArray(info.rows) ? JSON.parse(JSON.stringify(info.rows)) : [],
            };
            this.syncModalFlatpickr();
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        applyRolePreset(val) {
            if (!this.skModal) return;
            this.skModal.role = val;
            this.syncRoleInRows();
        },
        syncRoleInRows() {
            if (!this.skModal || !Array.isArray(this.skModal.rows)) return;
            const upper = (this.skModal.role || '').toUpperCase();
            this.skModal.rows.forEach(r => { r.role = upper; });
        },
        addSkRow() {
            if (!this.skModal) return;
            this.skModal.rows.push({
                nama: '',
                role: (this.skModal.role || 'PETUGAS').toUpperCase(),
                tipe: 'Organik',
                volume: '1 OJP',
                harga_satuan: '0',
            });
        },
        async generateNoSk() {
            if (!this.skModal) return;
            this.generating = true;
            try {
                const res = await fetch('{{ route('administrasi.surat.sk.generate-no') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        sub_kegiatan_id: this.skModal.sub_kegiatan_id,
                        tanggal_surat: this.skModal.tgl_sk || this.skModal.linked_st_tgl || @js(now()->format('Y-m-d')),
                        perihal: `SK ${this.skModal.role} ${this.skModal.kegiatan}`,
                    }),
                });
                const json = await res.json();
                if (json.ok) {
                    this.skModal.no_surat_id = json.no_surat_id;
                    this.skModal.no_sk = json.no_sk;
                    this.skModal.tgl_sk = json.tgl_sk;
                }
            } finally {
                this.generating = false;
            }
        },
        openDispModal(info) {
            const pStages = Array.isArray(info.persiapan_stages) ? info.persiapan_stages : [];
            this.dispSelectedPersiapanId = pStages.length > 0 ? String(info.synced_sub_kegiatan_id || pStages[0].id) : '';
            this.dispOfficerSearch = '';
            this.dispActiveUserId = null;
            this.dispEditUnit = '';
            this.dispEditAlamat = '';
            this.dispCopied = false;
            this.dispModal = {
                exists: Boolean(info.exists),
                edit_no_surat: false,
                id: info.id || null,
                sub_kegiatan_id: info.sub_kegiatan_id,
                tahun: info.tahun || {{ $tahun }},
                kegiatan_label: info.kegiatan_label || '',
                no_surat: info.no_surat || '',
                kode_arsip: 'VS.330',
                tgl_surat: info.tgl_surat || @js(now()->format('Y-m-d')),
                lampiran: info.lampiran || '-',
                perihal: info.perihal || 'Permohonan Dispensasi',
                tujuan_kegiatan: info.tujuan_kegiatan || '',
                tgl_mulai: info.tgl_mulai || '',
                tgl_selesai: info.tgl_selesai || '',
                tempat: info.tempat || 'Aula BPS Kabupaten Wonosobo',
                synced_sub_kegiatan_id: info.synced_sub_kegiatan_id || null,
                rows: Array.isArray(info.rows) ? JSON.parse(JSON.stringify(info.rows)) : [],
                current_officers: Array.isArray(info.current_officers) ? info.current_officers : [],
                persiapan_stages: pStages,
                pelaksanaan_stages: Array.isArray(info.pelaksanaan_stages) ? info.pelaksanaan_stages : [],
                share_url: info.share_url || null,
                word_url: info.word_url || null,
                pdf_url: info.pdf_url || null,
            };
            this.syncModalFlatpickr();
        },
        mergeDispOfficers(sourceList) {
            if (!this.dispModal) return;
            const existingById = new Map((this.dispModal.rows || []).map(r => [Number(r.user_id), r]));
            const merged = (sourceList || []).map(src => {
                const prev = existingById.get(Number(src.user_id));
                if (prev) {
                    return Object.assign({}, src, {
                        unit_kerja: prev.unit_kerja || '',
                        alamat: prev.alamat || '',
                        is_filled: Boolean(prev.is_filled),
                        filled_via: prev.filled_via || null,
                        filled_at: prev.filled_at || null,
                    });
                }
                return Object.assign({}, src);
            });
            this.dispModal.rows = merged;
        },
        applyPersiapanStage() {
            if (!this.dispModal) return;
            const stage = (this.dispModal.persiapan_stages || []).find(s => String(s.id) === String(this.dispSelectedPersiapanId))
                || (this.dispModal.persiapan_stages || [])[0];
            if (!stage) return;
            if (stage.tgl_mulai) this.dispModal.tgl_mulai = stage.tgl_mulai;
            if (stage.tgl_selesai) this.dispModal.tgl_selesai = stage.tgl_selesai;
            this.dispModal.synced_sub_kegiatan_id = stage.id;
            this.mergeDispOfficers(stage.officers || []);
            this.syncModalFlatpickr();
        },
        syncDispOfficersFrom(sourceType) {
            if (!this.dispModal) return;
            if (sourceType === 'current') {
                this.mergeDispOfficers(this.dispModal.current_officers || []);
                return;
            }
            if (sourceType === 'persiapan') {
                const st = (this.dispModal.persiapan_stages || []).find(s => String(s.id) === String(this.dispSelectedPersiapanId))
                    || (this.dispModal.persiapan_stages || [])[0];
                if (st) {
                    this.dispModal.synced_sub_kegiatan_id = st.id;
                    this.mergeDispOfficers(st.officers || []);
                }
                return;
            }
            if (sourceType === 'pelaksanaan') {
                const combined = [];
                const seen = new Set();
                (this.dispModal.pelaksanaan_stages || []).forEach(st => {
                    (st.officers || []).forEach(o => {
                        if (!seen.has(Number(o.user_id))) {
                            seen.add(Number(o.user_id));
                            combined.push(o);
                        }
                    });
                });
                this.mergeDispOfficers(combined);
            }
        },
        getFilteredDispOfficers() {
            const rows = this.dispModal?.rows || [];
            const q = String(this.dispOfficerSearch || '').trim().toLowerCase();
            if (!q) return rows;
            return rows.filter(o =>
                String(o.nama || '').toLowerCase().includes(q)
                || String(o.kecamatan || '').toLowerCase().includes(q)
                || String(o.unit_kerja || '').toLowerCase().includes(q)
            );
        },
        toggleDispOfficerEdit(userId) {
            if (this.dispActiveUserId === userId) {
                this.dispActiveUserId = null;
                return;
            }
            const off = (this.dispModal?.rows || []).find(r => Number(r.user_id) === Number(userId));
            this.dispActiveUserId = userId;
            this.dispEditUnit = off?.unit_kerja || '';
            this.dispEditAlamat = off?.alamat || '';
        },
        saveDispOfficerInline(userId) {
            const unit = String(this.dispEditUnit || '').trim();
            const alamat = String(this.dispEditAlamat || '').trim();
            if (!unit || !alamat) {
                alert('Unit Kerja dan Alamat wajib diisi.');
                return;
            }
            const idx = (this.dispModal?.rows || []).findIndex(r => Number(r.user_id) === Number(userId));
            if (idx >= 0) {
                this.dispModal.rows[idx].unit_kerja = unit;
                this.dispModal.rows[idx].alamat = alamat;
                this.dispModal.rows[idx].is_filled = true;
                this.dispModal.rows[idx].filled_via = 'manual';
            }
            this.dispActiveUserId = null;
        },
        clearDispOfficerInline(userId) {
            const idx = (this.dispModal?.rows || []).findIndex(r => Number(r.user_id) === Number(userId));
            if (idx >= 0) {
                this.dispModal.rows[idx].unit_kerja = '';
                this.dispModal.rows[idx].alamat = '';
                this.dispModal.rows[idx].is_filled = false;
                this.dispModal.rows[idx].filled_via = null;
            }
            this.dispActiveUserId = null;
        },
        async generateNoDisp() {
            if (!this.dispModal) return;
            this.generatingDisp = true;
            try {
                const res = await fetch('{{ route('administrasi.surat.dispensasi.generate-no') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        sub_kegiatan_id: this.dispModal.sub_kegiatan_id,
                        tanggal_surat: this.dispModal.tgl_surat || @js(now()->format('Y-m-d')),
                        perihal: this.dispModal.perihal || 'Permohonan Dispensasi',
                        kode_arsip: this.dispModal.kode_arsip || 'VS.330',
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.ok) {
                    throw new Error(json.message || 'Gagal generate nomor surat.');
                }
                this.dispModal.no_surat = json.no_surat;
                this.dispModal.tgl_surat = json.tgl_surat;
                this.syncModalFlatpickr();
            } catch (e) {
                alert(e.message || 'Gagal generate nomor surat.');
            } finally {
                this.generatingDisp = false;
            }
        },
        async saveDispAjax(closeAfter = false) {
            if (!this.dispModal) return;
            if (!String(this.dispModal.tujuan_kegiatan || '').trim() || !this.dispModal.tgl_mulai || !this.dispModal.tgl_selesai) {
                alert('Tujuan Kegiatan, Tanggal Mulai, dan Tanggal Selesai wajib diisi.');
                return;
            }
            this.dispSaving = true;
            try {
                const res = await fetch('{{ route('administrasi.surat.dispensasi.save') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        sub_kegiatan_id: this.dispModal.sub_kegiatan_id,
                        no_surat: this.dispModal.no_surat,
                        kode_arsip: this.dispModal.kode_arsip,
                        tgl_surat: this.dispModal.tgl_surat,
                        lampiran: this.dispModal.lampiran,
                        perihal: this.dispModal.perihal,
                        tujuan_kegiatan: this.dispModal.tujuan_kegiatan,
                        tgl_mulai: this.dispModal.tgl_mulai,
                        tgl_selesai: this.dispModal.tgl_selesai,
                        tempat: this.dispModal.tempat,
                        synced_sub_kegiatan_id: this.dispModal.synced_sub_kegiatan_id,
                        rows_json: this.dispModal.rows || [],
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.ok) {
                    throw new Error(json.message || 'Gagal menyimpan Surat Dispensasi.');
                }
                this.dispModal.exists = true;
                this.dispModal.id = json.id;
                this.dispModal.share_url = json.share_url;
                this.dispModal.word_url = json.word_url;
                this.dispModal.pdf_url = json.pdf_url;
                if (Array.isArray(json.rows)) {
                    this.dispModal.rows = json.rows;
                }
                if (window.jQuery && $('#tbl-administrasi-surat').length) {
                    $('#tbl-administrasi-surat').DataTable().ajax.reload(null, false);
                }
                if (closeAfter) {
                    this.dispModal = null;
                }
            } catch (e) {
                alert(e.message || 'Gagal menyimpan Surat Dispensasi.');
            } finally {
                this.dispSaving = false;
            }
        },
        async searchDispKodeArsip() {
            const q = String(this.dispModal?.kode_arsip || '').trim();
            try {
                const url = @json(route('administrasi.no-surat.kode-arsip')) + '?q=' + encodeURIComponent(q);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.dispKodeResults = Array.isArray(data) ? data : (data.items || []);
                this.showDispKodeList = true;
            } catch (e) {
                this.dispKodeResults = [];
            }
        },
        copyDispShareLink() {
            if (!this.dispModal?.share_url) return;
            navigator.clipboard?.writeText(this.dispModal.share_url);
            this.dispCopied = true;
            setTimeout(() => { this.dispCopied = false; }, 2000);
        }
    };
};

document.addEventListener('DOMContentLoaded', function () {
    const loadingBadge = `<span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100/90 text-slate-500 border border-slate-200/70 whitespace-nowrap" title="Fitur sedang disiapkan"><svg class="w-3 h-3 animate-spin text-slate-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>Segera</span></span>`;

    const rowMap = new Map();
    const sp3Map = new Map();
    const pdMap = new Map();
    const dispMap = new Map();

    const renderAddPill = (btnClass, dataAttr, subId, titleText) => `
        <button type="button" ${dataAttr}="${subId}" title="${titleText}" class="${btnClass} optima-add-pill bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 text-[11px] font-semibold cursor-pointer">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
            <span class="optima-add-label">Tambah Baru</span>
        </button>`;

    const renderDocPill = ({ badgeClass, badgeTitle, editClass, editAttr, subId, editTitle, syncClass, syncUrl, syncTitle, wordUrl, wordTitle, pdfUrl, pdfTitle, deleteUrl, deleteLabel, extraHtml = '' }) => `
        <div class="optima-doc-pill">
            <span class="optima-doc-badge ${badgeClass}" title="${badgeTitle}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div class="optima-doc-actions">
                <button type="button" ${editAttr}="${subId}" title="${editTitle}" class="${editClass} inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
                ${syncUrl ? `<button type="button" data-sync-url="${syncUrl}" title="${syncTitle}" class="${syncClass} inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition cursor-pointer">
                    <svg class="w-3 h-3 sync-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </button>` : ''}
                ${wordUrl ? `<a href="${wordUrl}" title="${wordTitle}" class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-sky-50 text-sky-700 hover:bg-sky-100 transition">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </a>` : ''}
                ${pdfUrl ? `<a href="${pdfUrl}" target="_blank" title="${pdfTitle}" class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                </a>` : ''}
                ${extraHtml}
                ${deleteUrl ? `<button type="button" data-delete-url="${deleteUrl}" data-delete-label="${deleteLabel}" title="Hapus ${deleteLabel}" class="btn-delete-doc inline-flex items-center justify-center w-6 h-6 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-100 transition cursor-pointer">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0l1 14h8l1-14"/></svg>
                </button>` : ''}
            </div>
        </div>`;

    const suratTable = $('#tbl-administrasi-surat').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: @json(route('administrasi.surat.data')),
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
                        `<tr class="bg-slate-100/90 border-y border-slate-200/80"><td colspan="7" class="py-2.5 px-4 font-bold text-slate-800 text-xs tracking-tight"><span class="inline-flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-indigo-500"></span><span>${esc}</span></span></td></tr>`
                    );
                    lastGroup = group;
                }
            });
        },
        columns: [
            { data: 'nama_kegiatan', name: 'nama_kegiatan', className: 'py-3.5 px-4', render: (d) => `<span class="font-bold text-slate-800">${$('<div>').text(d).html()}</span>` },
            { data: 'nama_tahapan', name: 'sub_kegiatans.nama', className: 'py-3.5 px-4', render: (d) => `<span class="font-semibold text-slate-700">${$('<div>').text(d).html()}</span>` },
            { data: 'periode_label', orderable: false, searchable: false, className: 'py-3.5 px-4', render: (d) => `<span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-50 text-slate-600 border border-slate-200/70 text-[11px] font-medium whitespace-nowrap">${$('<div>').text(d).html()}</span>` },
            {
                data: 'sk_info',
                orderable: false,
                searchable: false,
                className: 'py-3.5 px-4 text-center',
                render: (sk) => {
                    rowMap.set(Number(sk.sub_kegiatan_id), sk);
                    if (sk.exists) {
                        return renderDocPill({
                            badgeClass: 'bg-indigo-100 text-indigo-700',
                            badgeTitle: 'SK sudah dibuat — arahkan kursor untuk aksi',
                            editClass: 'btn-open-sk',
                            editAttr: 'data-sk-sub',
                            subId: sk.sub_kegiatan_id,
                            editTitle: 'Edit SK',
                            syncClass: 'btn-sync-sk',
                            syncUrl: sk.sync_url,
                            syncTitle: 'Sync isian SK dari data tahapan terbaru',
                            wordUrl: sk.word_url,
                            wordTitle: 'Download SK (Word / DOCX)',
                            pdfUrl: sk.pdf_url,
                            pdfTitle: 'Preview / Download SK (PDF)',
                            deleteUrl: sk.delete_url,
                            deleteLabel: 'Dokumen SK',
                        });
                    }
                    return renderAddPill('btn-open-sk', 'data-sk-sub', sk.sub_kegiatan_id, 'Tambah Baru SK');
                }
            },
            {
                data: 'sp3_info',
                orderable: false,
                searchable: false,
                className: 'py-3.5 px-3 text-center',
                render: (sp3) => {
                    sp3Map.set(Number(sp3.sub_kegiatan_id), sp3);
                    if (sp3.exists) {
                        return renderDocPill({
                            badgeClass: 'bg-emerald-100 text-emerald-700',
                            badgeTitle: 'SP3 sudah dibuat — arahkan kursor untuk aksi',
                            editClass: 'btn-open-sp3',
                            editAttr: 'data-sp3-sub',
                            subId: sp3.sub_kegiatan_id,
                            editTitle: 'Edit SP3',
                            syncClass: 'btn-sync-sp3',
                            syncUrl: sp3.sync_url,
                            syncTitle: 'Sync rincian SP3 dari data tahapan terbaru',
                            wordUrl: sp3.word_url,
                            wordTitle: 'Download SP3 (Word / DOCX)',
                            pdfUrl: sp3.pdf_url,
                            pdfTitle: 'Preview / Download SP3 (PDF)',
                            deleteUrl: sp3.delete_url,
                            deleteLabel: 'Dokumen SP3',
                        });
                    }
                    return renderAddPill('btn-open-sp3', 'data-sp3-sub', sp3.sub_kegiatan_id, 'Tambah Baru SP3');
                }
            },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
            {
                data: 'dispensasi_info',
                orderable: false,
                searchable: false,
                className: 'py-3.5 px-3 text-center',
                render: (disp) => {
                    dispMap.set(Number(disp.sub_kegiatan_id), disp);
                    if (disp.exists) {
                        const hasFilled = Number(disp.filled_count || 0) > 0;
                        return renderDocPill({
                            badgeClass: 'bg-amber-100 text-amber-700',
                            badgeTitle: `Dispensasi (${disp.filled_count || 0} petugas terisi) — arahkan kursor untuk aksi`,
                            editClass: 'btn-open-disp',
                            editAttr: 'data-disp-sub',
                            subId: disp.sub_kegiatan_id,
                            editTitle: `Kelola Surat Dispensasi & Link Share (${disp.filled_count || 0} terisi)`,
                            wordUrl: hasFilled ? disp.word_url : null,
                            wordTitle: `Download Surat Dispensasi (${disp.filled_count} petugas - Word / DOCX)`,
                            pdfUrl: hasFilled ? disp.pdf_url : null,
                            pdfTitle: `Preview / Download Surat Dispensasi (${disp.filled_count} petugas - PDF)`,
                            deleteUrl: disp.delete_url,
                            deleteLabel: 'Surat Dispensasi',
                            extraHtml: !hasFilled ? `<span title="Belum ada petugas terisi" class="inline-flex items-center px-1.5 h-6 rounded-full bg-slate-100 text-slate-400 text-[10px] font-semibold">0/${(disp.rows || []).length}</span>` : '',
                        });
                    }
                    return renderAddPill('btn-open-disp', 'data-disp-sub', disp.sub_kegiatan_id, 'Tambah Baru Surat Dispensasi');
                }
            },
            {
                data: 'pemberitahuan_desa_info',
                orderable: false,
                searchable: false,
                className: 'py-3.5 px-3 text-center',
                render: (pd) => {
                    pdMap.set(Number(pd.sub_kegiatan_id), pd);
                    if (pd.exists) {
                        return renderDocPill({
                            badgeClass: 'bg-sky-100 text-sky-700',
                            badgeTitle: 'Pemberitahuan Desa sudah dibuat — arahkan kursor untuk aksi',
                            editClass: 'btn-open-pd',
                            editAttr: 'data-pd-sub',
                            subId: pd.sub_kegiatan_id,
                            editTitle: 'Edit Surat Pemberitahuan Desa',
                            syncClass: 'btn-sync-pd',
                            syncUrl: pd.sync_url,
                            syncTitle: 'Sync Daftar Desa dari penugasan terbaru',
                            wordUrl: pd.word_url,
                            wordTitle: 'Download Surat Pemberitahuan Desa (Word / DOCX)',
                            pdfUrl: pd.pdf_url,
                            pdfTitle: 'Preview / Download Surat Pemberitahuan Desa (PDF)',
                            deleteUrl: pd.delete_url,
                            deleteLabel: 'Surat Pemberitahuan Desa',
                        });
                    }
                    return renderAddPill('btn-open-pd', 'data-pd-sub', pd.sub_kegiatan_id, 'Tambah Baru Surat Pemberitahuan Desa');
                }
            },
        ],
        language: {
            processing: 'Memuat daftar surat...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ tahapan',
            zeroRecords: 'Belum ada tahapan kegiatan pada tahun ini',
        },
    });

    $('#tbl-administrasi-surat').on('click', '.btn-open-sk', function () {
        const id = Number($(this).data('sk-sub'));
        const info = rowMap.get(id);
        if (info) {
            window.dispatchEvent(new CustomEvent('open-sk-modal', { detail: info }));
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-open-pd', function () {
        const id = Number($(this).data('pd-sub'));
        const info = pdMap.get(id);
        if (info) {
            window.dispatchEvent(new CustomEvent('open-pd-modal', { detail: info }));
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-open-disp', function () {
        const id = Number($(this).data('disp-sub'));
        const info = dispMap.get(id);
        if (info) {
            window.dispatchEvent(new CustomEvent('open-disp-modal', { detail: info }));
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-sync-pd', async function () {
        const btn = $(this);
        const syncUrl = btn.data('sync-url');
        if (!syncUrl || btn.prop('disabled')) return;
        btn.prop('disabled', true);
        try {
            const res = await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal sinkronisasi Surat Pemberitahuan Desa');
            }
            suratTable.ajax.reload(null, false);
            optimaAlert(data.message || 'Daftar desa berhasil disinkronkan.', 'Sinkronisasi Berhasil', 'success');
        } catch (err) {
            optimaAlert(err.message || 'Terjadi kesalahan saat sync Surat Pemberitahuan Desa.', 'Gagal Sinkronisasi', 'danger');
        } finally {
            btn.prop('disabled', false);
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-open-sp3', function () {
        const id = Number($(this).data('sp3-sub'));
        const info = sp3Map.get(id);
        if (info) {
            window.dispatchEvent(new CustomEvent('open-sp3-modal', { detail: info }));
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-sync-sp3', async function () {
        const btn = $(this);
        const syncUrl = btn.data('sync-url');
        if (!syncUrl || btn.prop('disabled')) return;
        btn.prop('disabled', true);
        try {
            const res = await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal sinkronisasi SP3');
            }
            suratTable.ajax.reload(null, false);
            optimaAlert(data.message || 'Isian SP3 berhasil disinkronkan.', 'Sinkronisasi Berhasil', 'success');
        } catch (err) {
            optimaAlert(err.message || 'Terjadi kesalahan saat sync SP3.', 'Gagal Sinkronisasi', 'danger');
        } finally {
            btn.prop('disabled', false);
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-sync-sk', async function () {
        const btn = $(this);
        const syncUrl = btn.data('sync-url');
        if (!syncUrl || btn.prop('disabled')) return;

        btn.prop('disabled', true);
        btn.find('.sync-icon').addClass('animate-spin');

        try {
            const res = await fetch(syncUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal menyinkronkan SK.');
            }
            suratTable.ajax.reload(null, false);
            optimaAlert(data.message || 'Isian SK berhasil disinkronkan.', 'Sinkronisasi Berhasil', 'success');
        } catch (err) {
            optimaAlert(err.message || 'Terjadi kesalahan saat sync SK.', 'Gagal Sinkronisasi', 'danger');
        } finally {
            btn.prop('disabled', false);
            btn.find('.sync-icon').removeClass('animate-spin');
        }
    });

    $('#tbl-administrasi-surat').on('click', '.btn-delete-doc', function () {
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
                        suratTable.ajax.reload(null, false);
                        optimaAlert(data.message || `${label} berhasil dihapus.`, 'Berhasil Dihapus', 'success');
                    } catch (err) {
                        optimaAlert(err.message || 'Terjadi kesalahan saat menghapus dokumen.', 'Gagal Menghapus', 'danger');
                    }
                }
            }
        }));
    });
});
</script>
@endpush
