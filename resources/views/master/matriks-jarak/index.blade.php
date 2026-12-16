@extends('layouts.app')

@section('title', 'Master Matriks Jarak & Waktu')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<style>
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.375rem 0.75rem;
        font-size: 0.75rem;
        background-color: #f8fafc;
        outline: none;
    }
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        font-size: 0.75rem;
        color: #64748b;
        padding: 0.75rem 1.25rem;
    }
</style>
@endpush

@section('content')
<div class="max-w-full mx-auto space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 shrink-0">
                <i data-lucide="route" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Master Matriks Jarak &amp; Waktu Tempuh (OSRM)</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Referensi jarak (km) dan waktu tempuh (jam) antar desa/kelurahan di Kabupaten Wonosobo untuk perhitungan Misi Lapangan.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select id="filter-asal-kec" class="text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold">
                <option value="">Semua Kec. Asal</option>
                @foreach($kecamatans as $kec)
                    <option value="{{ $kec }}">Asal: {{ $kec }}</option>
                @endforeach
            </select>
            <select id="filter-tujuan-kec" class="text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-semibold">
                <option value="">Semua Kec. Tujuan</option>
                @foreach($kecamatans as $kec)
                    <option value="{{ $kec }}">Tujuan: {{ $kec }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto py-2">
            <table id="tbl-matriks-jarak" class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">ID Desa Asal</th>
                        <th class="py-3 px-4">Desa / Kec. Asal</th>
                        <th class="py-3 px-4">ID Desa Tujuan</th>
                        <th class="py-3 px-4">Desa / Kec. Tujuan</th>
                        <th class="py-3 px-4 text-right">Jarak (km)</th>
                        <th class="py-3 px-4 text-right">Waktu Tempuh (jam)</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>

    {{-- Modal Edit Jarak & Waktu --}}
    <div id="modal-edit-jarak" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Edit Jarak &amp; Waktu Tempuh</h3>
                    <p id="edit-jarak-subtitle" class="text-[11px] text-slate-500 mt-0.5">-</p>
                </div>
                <button type="button" onclick="window.closeEditJarak()" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <form id="form-edit-jarak" class="p-6 space-y-4 text-xs">
                <input type="hidden" id="edit-jarak-id">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jarak (km)</label>
                    <input type="number" step="0.01" min="0" id="edit-jarak-km" required
                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-400">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Waktu Tempuh (jam)</label>
                    <input type="number" step="0.01" min="0" id="edit-waktu-jam" required
                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-400">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="window.closeEditJarak()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Simpan</button>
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
$(function () {
    const table = $('#tbl-matriks-jarak').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: @json(route('master.matriks-jarak.data')),
            data: function (d) {
                d.asal_kecamatan = $('#filter-asal-kec').val();
                d.tujuan_kecamatan = $('#filter-tujuan-kec').val();
            }
        },
        pageLength: 25,
        order: [[1, 'asc'], [3, 'asc']],
        language: {
            search: 'Cari Desa / ID Desa / Kec:',
            lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ rute',
            processing: 'Memuat matriks...',
            paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'py-2.5 px-4 text-center text-slate-400 font-mono' },
            { data: 'asal_iddesa', name: 'asal_iddesa', className: 'py-2.5 px-4 font-mono text-[11px] text-slate-500' },
            { data: 'asal_label', name: 'asal_desa', className: 'py-2.5 px-4 font-semibold text-slate-700' },
            { data: 'tujuan_iddesa', name: 'tujuan_iddesa', className: 'py-2.5 px-4 font-mono text-[11px] text-slate-500' },
            { data: 'tujuan_label', name: 'tujuan_desa', className: 'py-2.5 px-4 font-semibold text-slate-700' },
            { data: 'jarak_km', name: 'jarak_km', className: 'py-2.5 px-4 text-right font-semibold text-slate-800' },
            { data: 'waktu_tempuh_jam', name: 'waktu_tempuh_jam', className: 'py-2.5 px-4 text-right font-semibold text-indigo-700' },
            { data: 'aksi', name: 'aksi', orderable: false, searchable: false, className: 'py-2.5 px-4 text-center' },
        ]
    });

    $('#filter-asal-kec, #filter-tujuan-kec').on('change', function () {
        table.ajax.reload();
    });

    window.openEditJarak = function (item) {
        $('#edit-jarak-id').val(item.id);
        $('#edit-jarak-subtitle').text(`${item.asal_desa} (${item.asal_kecamatan}) → ${item.tujuan_desa} (${item.tujuan_kecamatan})`);
        $('#edit-jarak-km').val(item.jarak_km);
        $('#edit-waktu-jam').val(item.waktu_tempuh_jam);
        $('#modal-edit-jarak').removeClass('hidden').addClass('flex');
    };

    window.closeEditJarak = function () {
        $('#modal-edit-jarak').addClass('hidden').removeClass('flex');
    };

    $('#form-edit-jarak').on('submit', async function (e) {
        e.preventDefault();
        const id = $('#edit-jarak-id').val();
        const res = await fetch(@json(url('/master/matriks-jarak')) + '/' + id, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({
                jarak_km: $('#edit-jarak-km').val(),
                waktu_tempuh_jam: $('#edit-waktu-jam').val(),
            }),
        });
        const data = await res.json();
        if (res.ok && data.ok) {
            window.closeEditJarak();
            table.ajax.reload(null, false);
        } else {
            alert(data.message || 'Gagal memperbarui data.');
        }
    });
});
</script>
@endpush
