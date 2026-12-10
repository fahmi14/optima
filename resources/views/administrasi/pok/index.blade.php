@extends('layouts.app')

@section('title', 'POK - Administrasi')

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
</style>
@endpush

@section('content')
<div x-data="{ openUpload: false }" class="max-w-full mx-auto space-y-5">
    {{-- Header --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200/70 shrink-0">
                <i data-lucide="wallet-cards" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Petunjuk Operasional Kegiatan (POK) {{ $tahun }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Sumber pagu honor &amp; transport kegiatan per versi tanggal revisi (data versi lama tetap tersimpan).
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Filter Tahun & Versi Tanggal --}}
            <form method="GET" action="{{ route('administrasi.pok.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="tahun" onchange="this.form.submit()" class="w-auto text-xs font-semibold">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>

                @if($versions->isNotEmpty())
                    <select name="version_id" onchange="this.form.submit()" class="w-auto text-xs font-semibold">
                        @foreach($versions as $v)
                            <option value="{{ $v->id }}" {{ (int) ($selectedVersion?->id ?? 0) === (int) $v->id ? 'selected' : '' }}>
                                Versi {{ $v->tanggal_revisi->format('d M Y') }} {{ $v->keterangan ? "({$v->keterangan})" : '' }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </form>

            @if($selectedVersion)
                <form method="POST" action="{{ route('administrasi.pok.version.destroy', $selectedVersion) }}"
                    onsubmit="return optimaConfirm(event, 'Hapus POK versi {{ $selectedVersion->tanggal_revisi->format('d M Y') }}{{ $selectedVersion->keterangan ? ' (' . addslashes($selectedVersion->keterangan) . ')' : '' }}? Semua item rincian pada versi ini akan dihapus.', 'Hapus Versi POK', 'danger', 'Ya, Hapus')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/80 rounded-xl shadow-2xs transition cursor-pointer">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        <span>Hapus Versi</span>
                    </button>
                </form>
            @endif

            <button type="button" @click="openUpload = true"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white rounded-xl shadow-2xs transition cursor-pointer">
                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                <span>Upload / Update POK Excel</span>
            </button>
        </div>
    </div>

    {{-- Ringkasan Versi Terpilih --}}
    @if($selectedVersion)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Versi Tanggal Revisi</span>
                <p class="text-sm font-extrabold text-slate-800 mt-1">{{ $selectedVersion->tanggal_revisi->format('d M Y') }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $selectedVersion->keterangan ?: '-' }}</p>
            </div>
            <div class="bg-gradient-to-br from-emerald-50/60 to-white rounded-2xl border border-emerald-200/70 p-4 shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Total Pagu Rincian</span>
                <p class="text-lg font-extrabold text-emerald-900 mt-1">Rp {{ number_format((float) $selectedVersion->total_pagu, 0, ',', '.') }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $selectedVersion->total_items }} item rincian</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">File Sumber</span>
                <p class="text-xs font-bold text-slate-700 mt-1 truncate" title="{{ $selectedVersion->nama_file }}">{{ $selectedVersion->nama_file ?: '-' }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">Oleh {{ $selectedVersion->uploader?->name ?? '-' }} &bull; {{ $versions->count() }} versi tersimpan</p>
            </div>
        </div>
    @endif

    {{-- Tabel POK --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-4 sm:p-5">
        @if(!$selectedVersion)
            <div class="py-12 text-center space-y-3">
                <p class="text-sm font-bold text-slate-700">Belum ada data POK untuk Tahun {{ $tahun }}</p>
                <p class="text-xs text-slate-400">Klik tombol <strong>Upload / Update POK Excel</strong> untuk mengunggah file POK (.xlsx).</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table id="tbl-administrasi-pok" class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/90 text-[11px] font-semibold text-slate-500 uppercase">
                            <th class="py-3 px-3">Kegiatan</th>
                            <th class="py-3 px-3">Output (RO)</th>
                            <th class="py-3 px-3">Komponen</th>
                            <th class="py-3 px-3">Akun</th>
                            <th class="py-3 px-3">Uraian Rincian</th>
                            <th class="py-3 px-3 text-center">Volume</th>
                            <th class="py-3 px-3 text-right">Harga Satuan</th>
                            <th class="py-3 px-3 text-right">Jumlah</th>
                        </tr>
                        <tr class="bg-white border-b border-slate-200/80">
                            <th class="p-2"><input type="text" id="pok-col-kegiatan" placeholder="Cari Kegiatan..." class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-normal text-slate-700 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300"></th>
                            <th class="p-2"><input type="text" id="pok-col-output" placeholder="Cari Output (RO)..." class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-normal text-slate-700 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300"></th>
                            <th class="p-2"><input type="text" id="pok-col-komponen" placeholder="Cari Komponen..." class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-normal text-slate-700 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300"></th>
                            <th class="p-2"></th>
                            <th class="p-2"><input type="text" id="pok-col-uraian" placeholder="Cari Uraian Rincian..." class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-normal text-slate-700 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300"></th>
                            <th class="p-2"></th>
                            <th class="p-2"></th>
                            <th class="p-2"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal Upload / Update POK --}}
    <div x-show="openUpload" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/80 via-sky-50/50 to-white border-b border-slate-100 flex items-center justify-between">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-emerald-100 text-emerald-800">Import POK</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-0.5">Upload / Update File POK Excel</h3>
                </div>
                <button type="button" @click="openUpload = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('administrasi.pok.import') }}" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tahun Anggaran <span class="text-rose-500">*</span></label>
                        <input type="number" name="tahun" value="{{ $tahun }}" min="2020" max="2100" required
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Update Tanggal Revisi <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_revisi" value="{{ now()->format('Y-m-d') }}" required
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keterangan Versi / Revisi</label>
                    <input type="text" name="keterangan" placeholder="Contoh: POK Awal 2027 / Revisi ke-1"
                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    <p class="text-[10px] text-slate-400 mt-1">Setiap upload akan disimpan sebagai versi tanggal baru tanpa menimpa versi POK sebelumnya.</p>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">File POK Excel (.xlsx / .xls) <span class="text-rose-500">*</span></label>
                    <input type="file" name="file" accept=".xlsx,.xls" required
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50 text-xs">
                </div>
                <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
                    <button type="button" @click="openUpload = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Import &amp; Simpan Versi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($selectedVersion)
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pokTable = $('#tbl-administrasi-pok').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        orderCellsTop: true,
        ajax: {
            url: @json(route('administrasi.pok.data')),
            data: (d) => Object.assign(d, {
                version_id: @json($selectedVersion->id),
                search_kegiatan: $('#pok-col-kegiatan').val() || '',
                search_output: $('#pok-col-output').val() || '',
                search_komponen: $('#pok-col-komponen').val() || '',
                search_uraian: $('#pok-col-uraian').val() || '',
            }),
        },
        pageLength: 25,
        columns: [
            { data: 'kegiatan_label', name: 'kegiatan_nama', className: 'py-3 px-3 text-[11px] text-slate-600' },
            { data: 'output_label', name: 'ro_nama', className: 'py-3 px-3 text-[11px] text-slate-600' },
            { data: 'komponen_label', name: 'komponen_nama', className: 'py-3 px-3 text-[11px] text-slate-600' },
            { data: 'akun_label', name: 'akun_nama', className: 'py-3 px-3 text-[11px] font-mono text-indigo-700' },
            { data: 'uraian', name: 'uraian', className: 'py-3 px-3 font-semibold text-slate-800' },
            { data: 'volume_label', name: 'volume', className: 'py-3 px-3 text-center whitespace-nowrap' },
            { data: 'harga_fmt', name: 'harga_satuan', className: 'py-3 px-3 text-right whitespace-nowrap' },
            { data: 'jumlah_fmt', name: 'jumlah', className: 'py-3 px-3 text-right font-bold text-emerald-700 whitespace-nowrap' },
        ],
        language: {
            processing: 'Memuat rincian POK...',
            search: 'Cari POK:',
            lengthMenu: 'Tampilkan _MENU_',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ rincian',
            zeroRecords: 'Tidak ada rincian POK yang cocok',
        },
    });

    let pokColTimer = null;
    $('#pok-col-kegiatan, #pok-col-output, #pok-col-komponen, #pok-col-uraian').on('input', function () {
        clearTimeout(pokColTimer);
        pokColTimer = setTimeout(() => pokTable.ajax.reload(), 250);
    });
});
</script>
@endif
@endpush
