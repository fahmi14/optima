@extends('layouts.app')

@section('title', 'Daftar Pekerjaan')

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
    .dataTables_wrapper .dataTables_length select:focus,
    .dataTables_wrapper .dataTables_filter input:focus {
        background-color: #ffffff;
        border-color: #94a3b8;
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
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 0.65rem !important;
        padding: 0.25rem 0.65rem !important;
        border: 1px solid transparent !important;
        font-size: 0.75rem !important;
        color: #475569 !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #e0f2fe !important;
        color: #0369a1 !important;
        border-color: #bae6fd !important;
        font-weight: 700 !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover:not(.current):not(.disabled) {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #e2e8f0 !important;
    }
    table.dataTable.no-footer { border-bottom: 1px solid #f1f5f9; }
    table.dataTable thead th { border-bottom: 1px solid #e2e8f0 !important; }
</style>
@endpush

@section('content')
<div
    x-data="{
        selectedIds: [],
        showSyncModal: false,
        toggleRow(id, checked) {
            if (checked) {
                if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
            } else {
                this.selectedIds = this.selectedIds.filter(item => item !== id);
            }
        }
    }"
    @sync-toggle.window="toggleRow($event.detail.id, $event.detail.checked)"
    class="space-y-6"
>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-br from-sky-50/60 via-white to-emerald-50/40 border border-slate-200/80 rounded-3xl p-6 shadow-2xs">
        <div>
            <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-full bg-sky-100/80 text-sky-800 border border-sky-200/70 uppercase tracking-wider">
                Rekap &amp; Sinkronisasi Perjadin
            </span>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight mt-2">Daftar Pekerjaan</h1>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Daftar kegiatan dan tahapan sesuai rentang bulan. Centang pekerjaan yang sudah memiliki <strong>No. Surat Tugas</strong> untuk sinkron ke Web Perjadin.
            </p>
        </div>

        <div x-show="selectedIds.length > 0" x-cloak class="shrink-0">
            <button
                type="button"
                @click="showSyncModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-emerald-100 hover:bg-emerald-200 text-emerald-900 border border-emerald-200 text-xs font-bold shadow-2xs transition cursor-pointer"
            >
                <i data-lucide="refresh-cw" class="w-4 h-4 text-emerald-700"></i>
                <span>Sinkron ke Web Perjadin (<span x-text="selectedIds.length"></span>)</span>
            </button>
        </div>
    </div>

    <!-- Filter Rentang Bulan & Tahun -->
    <x-filter-toggle :active="request()->anyFilled(['bulan_dari', 'bulan_sampai', 'tahun'])" mb="mb-0">
        <form method="GET" action="{{ route('daftar-pekerjaan.index') }}" class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-2xs flex flex-wrap items-end gap-3 text-xs">
            <div class="min-w-[150px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Bulan</label>
                <select name="bulan_dari" class="w-full bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none">
                    @foreach($bulanList as $num => $namaBulan)
                        <option value="{{ $num }}" {{ $bulanDari === $num ? 'selected' : '' }}>{{ $namaBulan }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-[150px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Bulan</label>
                <select name="bulan_sampai" class="w-full bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none">
                    @foreach($bulanList as $num => $namaBulan)
                        <option value="{{ $num }}" {{ $bulanSampai === $num ? 'selected' : '' }}>{{ $namaBulan }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-[110px]">
                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tahun</label>
                <select name="tahun" class="w-full bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none font-semibold">
                    @foreach($tahunList as $th)
                        <option value="{{ $th }}" {{ $tahun === $th ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-sky-100 hover:bg-sky-200 text-sky-900 border border-sky-200 font-bold transition cursor-pointer">
                Tampilkan
            </button>
            <a href="{{ route('daftar-pekerjaan.index') }}" class="px-3 py-2.5 text-slate-500 hover:text-slate-800 font-semibold transition">
                Reset
            </a>
        </form>
    </x-filter-toggle>

    <!-- Tabel Yajra DataTables -->
    <div class="bg-white border border-slate-200/80 rounded-3xl p-5 sm:p-6 shadow-2xs overflow-x-auto">
        <table id="tbl-daftar-pekerjaan" class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-3 px-3 w-10 text-center">Pilih</th>
                    <th class="py-3 px-3 w-12 text-center">No</th>
                    <th class="py-3 px-3">Tanggal</th>
                    <th class="py-3 px-3">Kegiatan</th>
                    <th class="py-3 px-3">Periode</th>
                    <th class="py-3 px-3">Tahapan</th>
                    <th class="py-3 px-3">Jumlah Beban</th>
                    <th class="py-3 px-3">Lokasi</th>
                    <th class="py-3 px-3">Link</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100"></tbody>
        </table>
    </div>

    <!-- Modal Sinkron ke Web Perjadin -->
    <div
        x-show="showSyncModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4"
    >
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-slate-100 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center">
                <i data-lucide="construction" class="w-7 h-7"></i>
            </div>
            <div class="space-y-1.5">
                <h3 class="text-base font-bold text-slate-800">Sinkron ke Web Perjadin</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Masih dalam proses pengembangan
                </p>
                <p class="text-[11px] text-slate-400">
                    (<span x-text="selectedIds.length"></span> pekerjaan dipilih)
                </p>
            </div>
            <div class="pt-2">
                <button
                    type="button"
                    @click="showSyncModal = false"
                    class="px-6 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const dt = $('#tbl-daftar-pekerjaan').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: @json(route('daftar-pekerjaan.data')),
            data: (d) => Object.assign(d, {
                bulan_dari: @json($bulanDari),
                bulan_sampai: @json($bulanSampai),
                tahun: @json($tahun),
            })
        },
        pageLength: 10,
        lengthMenu: [[10, 20, 50, 100], [10, 20, 50, 100]],
        language: {
            processing: 'Memuat daftar pekerjaan...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ pekerjaan',
            infoEmpty: 'Tidak ada data pekerjaan',
            infoFiltered: '(disaring dari _MAX_ total data)',
            zeroRecords: 'Tidak ada pekerjaan pada rentang bulan ini',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-center',
                render: (data, type, row) => {
                    if (!row.has_surat_tugas) {
                        return `<input type="checkbox" disabled title="Tahapan belum memiliki No. Surat Tugas" class="w-4 h-4 rounded border-slate-200 bg-slate-100 cursor-not-allowed opacity-50">`;
                    }
                    return `<input type="checkbox" class="chk-sync w-4 h-4 rounded border-slate-300 text-emerald-600 cursor-pointer" data-id="${row.id}">`;
                }
            },
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center font-semibold text-slate-500' },
            {
                data: 'tanggal',
                name: 'tanggal',
                render: (data) => `<span class="text-slate-700 font-medium">${escapeHtml(data)}</span>`
            },
            {
                data: 'kegiatan',
                name: 'kegiatan',
                render: (data) => `<span class="font-bold text-slate-800">${escapeHtml(data)}</span>`
            },
            {
                data: 'nama_periode',
                name: 'nama_periode',
                render: (data) => `<span class="text-slate-600 font-medium">${escapeHtml(data)}</span>`
            },
            {
                data: 'tahapan',
                name: 'tahapan',
                render: (data, type, row) => {
                    const stBadge = row.has_surat_tugas
                        ? `<span class="inline-block mt-1 px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80">ST: ${escapeHtml(row.no_surat_tugas)}</span>`
                        : `<span class="inline-block mt-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-400">Belum ada No. ST</span>`;
                    return `<div><p class="font-semibold text-slate-700">${escapeHtml(row.tahapan)}</p>${stBadge}</div>`;
                }
            },
            {
                data: 'beban_volume',
                name: 'beban_volume',
                render: (data, type, row) => `
                    <div class="flex flex-col gap-1">
                        <span class="inline-block w-fit px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-100">${escapeHtml(row.beban_volume)}</span>
                        <span class="inline-block w-fit px-2 py-0.5 rounded-md text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-100">${escapeHtml(row.beban_jam)}</span>
                    </div>
                `
            },
            {
                data: 'lokasi',
                name: 'lokasi',
                render: (data) => `<span class="text-slate-600">${escapeHtml(data)}</span>`
            },
            {
                data: 'link_perjadin',
                name: 'link_perjadin',
                render: (data) => {
                    if (data) {
                        return `<a href="${escapeHtml(data)}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-semibold hover:bg-sky-100">Buka Link</a>`;
                    }
                    return `<span class="text-[11px] text-slate-400 italic">Belum disinkron</span>`;
                }
            }
        ]
    });

    $('#tbl-daftar-pekerjaan tbody').on('change', '.chk-sync', function () {
        const id = Number($(this).data('id'));
        const checked = $(this).is(':checked');
        window.dispatchEvent(new CustomEvent('sync-toggle', { detail: { id, checked } }));
    });
});
</script>
@endpush
