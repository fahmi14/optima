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
</style>
@endpush

@section('content')
<div class="max-w-full mx-auto space-y-5">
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
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const loadingBadge = `<span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100/90 text-slate-500 border border-slate-200/70 whitespace-nowrap" title="Fitur sedang disiapkan"><svg class="w-3 h-3 animate-spin text-slate-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>Segera</span></span>`;

    $('#tbl-administrasi-pendukung').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        ajax: {
            url: @json(route('administrasi.pendukung.data')),
            data: (d) => Object.assign(d, { tahun: @json($tahun) }),
        },
        pageLength: 15,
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
                        return `<a href="${info.export_url}" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 hover:bg-emerald-100 text-[11px] font-bold transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xs whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                            <span>Export Excel</span>
                        </a>`;
                    }
                    return `<span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200/70 whitespace-nowrap" title="Lengkapi alokasi wilayah penugasan terlebih dahulu">Belum Lengkap</span>`;
                }
            },
            { data: null, orderable: false, searchable: false, className: 'py-3.5 px-3 text-center', render: () => loadingBadge },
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
});
</script>
@endpush
