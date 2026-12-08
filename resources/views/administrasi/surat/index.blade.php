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
</style>
@endpush

@section('content')
<div x-data="suratPage()" @open-sk-modal.window="openModal($event.detail)" @open-sp3-modal.window="openSp3Modal($event.detail)" class="max-w-full mx-auto space-y-5">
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
        sp3PokPicker: false,
        sp3PokQuery: '',
        sp3PokResults: [],
        sp3PokLoading: false,
        generating: false,
        openSp3Modal(info) {
            this.sp3Modal = JSON.parse(JSON.stringify(info));
            this.sp3PokPicker = false;
            this.sp3PokQuery = '';
            this.sp3PokResults = [];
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
        }
    };
};

document.addEventListener('DOMContentLoaded', function () {
    const loadingBadge = `<span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100/90 text-slate-500 border border-slate-200/70 whitespace-nowrap" title="Fitur sedang disiapkan"><svg class="w-3 h-3 animate-spin text-slate-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>Segera</span></span>`;

    const rowMap = new Map();
    const sp3Map = new Map();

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
                        return `<div class="inline-flex items-center gap-1 whitespace-nowrap">
                            <button type="button" data-sk-sub="${sk.sub_kegiatan_id}" title="Edit SK" class="btn-open-sk inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                            <button type="button" data-sync-url="${sk.sync_url}" title="Sync isian SK dari data tahapan terbaru" class="btn-sync-sk inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs cursor-pointer">
                                <svg class="w-3.5 h-3.5 sync-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                            <a href="${sk.word_url}" title="Download SK (Word / DOCX)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-sky-50 text-sky-700 border border-sky-200/80 hover:bg-sky-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            </a>
                            <a href="${sk.pdf_url}" target="_blank" title="Preview / Download SK (PDF)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-rose-50 text-rose-700 border border-rose-200/80 hover:bg-rose-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            </a>
                        </div>`;
                    }
                    return `<button type="button" data-sk-sub="${sk.sub_kegiatan_id}" class="btn-open-sk inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-semibold shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm whitespace-nowrap cursor-pointer">+ Buat SK</button>`;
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
                        return `<div class="inline-flex items-center gap-1 whitespace-nowrap">
                            <button type="button" data-sp3-sub="${sp3.sub_kegiatan_id}" title="Edit SP3" class="btn-open-sp3 inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                            <button type="button" data-sync-url="${sp3.sync_url}" title="Sync rincian SP3 dari data tahapan terbaru" class="btn-sync-sp3 inline-flex items-center justify-center w-7 h-7 rounded-lg bg-teal-50 text-teal-700 border border-teal-200/80 hover:bg-teal-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </button>
                            <a href="${sp3.word_url}" title="Download SP3 (Word / DOCX)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-sky-50 text-sky-700 border border-sky-200/80 hover:bg-sky-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            </a>
                            <a href="${sp3.pdf_url}" target="_blank" title="Preview / Download SP3 (PDF)" class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-rose-50 text-rose-700 border border-rose-200/80 hover:bg-rose-100 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            </a>
                        </div>`;
                    }
                    return `<button type="button" data-sp3-sub="${sp3.sub_kegiatan_id}" class="btn-open-sp3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-semibold shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm whitespace-nowrap cursor-pointer">+ Buat SP3</button>`;
                }
            },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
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
});
</script>
@endpush
