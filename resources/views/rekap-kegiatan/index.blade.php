@extends('layouts.app')

@section('title', 'Rekap Kegiatan')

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
    .dataTables_wrapper .dataTables_filter input:focus {
        background-color: #ffffff;
        border-color: #a5b4fc;
    }
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        font-size: 0.75rem;
        color: #64748b;
        padding: 0.75rem 1.25rem;
    }
    #tbl-rekap-kegiatan thead th.text-center,
    #tbl-rekap-kegiatan tbody td.text-center {
        text-align: center !important;
    }
</style>
@endpush

@section('content')
<div class="max-w-full mx-auto space-y-5">
    {{-- Header & Filter --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 shrink-0">
                <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">
                    Rekap Kegiatan per Tim Kerja {{ $tahun }}
                    @if($bulan)
                        <span class="text-indigo-600">&bull; {{ $months[$bulan] ?? '' }}</span>
                    @endif
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Klik setiap angka pada tabel untuk melihat daftar rincian rencana kegiatan, kegiatan, tahapan, mitra, dan pegawai organik.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('rekap-kegiatan.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="bulan" onchange="this.form.submit()" class="w-auto text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 focus:bg-white focus:outline-none">
                <option value="">Semua Bulan</option>
                @foreach($months as $mNum => $mName)
                    <option value="{{ $mNum }}" {{ (int) ($bulan ?? 0) === (int) $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                @endforeach
            </select>

            <select name="tahun" onchange="this.form.submit()" class="w-auto text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 focus:bg-white focus:outline-none">
                @foreach($availableYears as $y)
                    <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- Card Progres Pengisian Rencana Kegiatan --}}
    <div class="reveal-on-scroll bg-gradient-to-r from-indigo-50/70 via-sky-50/50 to-emerald-50/60 rounded-3xl border border-indigo-200/70 p-5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white border border-indigo-200/80 text-indigo-600 flex items-center justify-center shadow-2xs">
                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                </span>
                <div>
                    <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Progres Pengisian Rencana Kegiatan (Ketua Tim)</h2>
                    <p class="text-[11px] text-slate-500">
                        <strong class="text-indigo-700">{{ $summary['tim_sudah_rencana'] }}</strong> dari <strong>{{ $summary['total_tim'] }}</strong> Tim Kerja memiliki rencana kegiatan
                        {{ $bulan ? ('bulan ' . ($months[$bulan] ?? '') . ' ') : '' }}tahun {{ $tahun }}.
                    </p>
                </div>
            </div>
            <div class="flex items-baseline gap-1.5 self-start sm:self-auto">
                <span class="text-2xl font-extrabold text-indigo-700">{{ $summary['persen_rencana'] }}%</span>
                <span class="text-[11px] font-semibold text-slate-500">selesai</span>
            </div>
        </div>
        <div class="w-full h-3.5 bg-white/90 rounded-full border border-indigo-100 overflow-hidden p-0.5">
            <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500 transition-all duration-700"
                 style="width: {{ min(100, max(0, $summary['persen_rencana'])) }}%"></div>
        </div>
    </div>

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-gradient-to-br from-sky-50/60 to-white rounded-2xl border border-sky-200/70 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Rencana Kegiatan</span>
            <p class="text-xl font-extrabold text-sky-900 mt-1">{{ $summary['total_rencana'] }}</p>
            <p class="text-[11px] text-slate-500 mt-0.5">{{ $summary['tim_sudah_rencana'] }} / {{ $summary['total_tim'] }} Tim mengisi</p>
        </div>

        <div class="bg-gradient-to-br from-indigo-50/60 to-white rounded-2xl border border-indigo-200/70 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">Kegiatan &amp; Tahapan</span>
            <p class="text-xl font-extrabold text-indigo-900 mt-1">
                {{ $summary['total_kegiatan'] }}
                <span class="text-xs font-semibold text-violet-700">&bull; {{ $summary['total_tahapan'] }} Tahapan</span>
            </p>
            <p class="text-[11px] text-slate-500 mt-0.5">{{ $summary['total_penugasan'] }} penugasan aktif</p>
        </div>

        <div class="bg-gradient-to-br from-amber-50/60 to-white rounded-2xl border border-amber-200/70 p-4 shadow-2xs space-y-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 block">Total Mitra Terlibat (Unik)</span>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="bg-white/90 rounded-xl border border-amber-200/60 px-2.5 py-1.5">
                    <span class="text-[10px] text-slate-400 block">Rencana Keg.</span>
                    <strong class="text-base font-extrabold text-amber-800">{{ $summary['total_rencana_mitra'] }}</strong>
                </div>
                <div class="bg-white/90 rounded-xl border border-amber-200/60 px-2.5 py-1.5">
                    <span class="text-[10px] text-slate-400 block">Penugasan</span>
                    <strong class="text-base font-extrabold text-amber-900">{{ $summary['total_penugasan_mitra'] }}</strong>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-emerald-50/60 to-white rounded-2xl border border-emerald-200/70 p-4 shadow-2xs space-y-2">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Total Organik Terlibat (Unik)</span>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div class="bg-white/90 rounded-xl border border-emerald-200/60 px-2.5 py-1.5">
                    <span class="text-[10px] text-slate-400 block">Rencana Keg.</span>
                    <strong class="text-base font-extrabold text-emerald-800">{{ $summary['total_rencana_organik'] }}</strong>
                </div>
                <div class="bg-white/90 rounded-xl border border-emerald-200/60 px-2.5 py-1.5">
                    <span class="text-[10px] text-slate-400 block">Penugasan</span>
                    <strong class="text-base font-extrabold text-emerald-900">{{ $summary['total_penugasan_organik'] }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Yajra DataTables Rekap Kegiatan --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto py-2">
            <table id="tbl-rekap-kegiatan" class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th rowspan="2" class="py-3 px-4 w-12 text-center border-r border-slate-200/70">No</th>
                        <th rowspan="2" class="py-3 px-4 border-r border-slate-200/70">Nama Ketua Tim</th>
                        <th rowspan="2" class="py-3 px-4 border-r border-slate-200/70">Tim</th>
                        <th rowspan="2" class="py-3 px-3 text-center border-r border-slate-200/70">Rencana Kegiatan</th>
                        <th rowspan="2" class="py-3 px-3 text-center border-r border-slate-200/70">Kegiatan</th>
                        <th rowspan="2" class="py-3 px-3 text-center border-r border-slate-200/70">Tahapan</th>
                        <th colspan="2" class="py-2 px-4 text-center border-r border-slate-200/70 bg-amber-50/60 text-amber-800">Jumlah Mitra</th>
                        <th colspan="2" class="py-2 px-4 text-center bg-emerald-50/60 text-emerald-800">Jumlah Organik</th>
                    </tr>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[10px] font-bold text-slate-500 uppercase">
                        <th class="py-2 px-3 text-center bg-amber-50/40 text-amber-700 border-r border-slate-200/60">Rencana</th>
                        <th class="py-2 px-3 text-center bg-amber-50/40 text-amber-800 border-r border-slate-200/70">Penugasan</th>
                        <th class="py-2 px-3 text-center bg-emerald-50/40 text-emerald-700 border-r border-slate-200/60">Rencana</th>
                        <th class="py-2 px-3 text-center bg-emerald-50/40 text-emerald-800">Penugasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>

    {{-- Modal Rincian Angka Rekap --}}
    <div id="modal-rekap-detail" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-3xl w-full shadow-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/80 via-sky-50/70 to-emerald-50/60 border-b border-slate-100 flex items-start justify-between gap-3">
                <div>
                    <h3 id="rekap-detail-title" class="text-sm font-bold text-slate-800">Rincian Data</h3>
                    <p id="rekap-detail-subtitle" class="text-[11px] text-slate-500 mt-0.5">-</p>
                </div>
                <button type="button" onclick="window.closeRekapDetail()" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white/70 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 space-y-3">
                <input type="text" id="rekap-detail-search" placeholder="Cari di daftar ini..."
                    class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300">
                <div class="max-h-[55vh] overflow-y-auto border border-slate-200/80 rounded-2xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead id="rekap-detail-thead" class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase text-slate-500 sticky top-0"></thead>
                        <tbody id="rekap-detail-tbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
            <div class="px-6 py-3 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-xs">
                <span id="rekap-detail-count" class="text-slate-500 font-medium">0 data</span>
                <button type="button" onclick="window.closeRekapDetail()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
$(function () {
    const dataUrl = @json(route('rekap-kegiatan.data', ['tahun' => $tahun, 'bulan' => $bulan]));
    const detailBaseUrl = @json(route('rekap-kegiatan.detail'));
    const currentTahun = @json($tahun);
    const currentBulan = @json($bulan);

    $('#tbl-rekap-kegiatan').DataTable({
        processing: true,
        serverSide: true,
        ajax: dataUrl,
        pageLength: 25,
        order: [[2, 'asc']],
        language: {
            search: 'Cari Tim / Ketua Tim:',
            lengthMenu: 'Tampilkan _MENU_ tim',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ tim',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Tim atau Ketua Tim tidak ditemukan.',
            processing: 'Memuat rekap...',
            paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'py-3 px-4 text-center font-bold text-slate-400' },
            { data: 'ketua_tim', name: 'ketua_tim', className: 'py-3 px-4 font-bold text-slate-800' },
            { data: 'tim_html', name: 'nama_tim', className: 'py-3 px-4' },
            { data: 'rencana_btn', name: 'jumlah_rencana', searchable: false, className: 'py-3 px-3 text-center' },
            { data: 'kegiatan_btn', name: 'jumlah_kegiatan', searchable: false, className: 'py-3 px-3 text-center' },
            { data: 'tahapan_btn', name: 'jumlah_tahapan', searchable: false, className: 'py-3 px-3 text-center' },
            { data: 'rencana_mitra_btn', name: 'rencana_mitra', searchable: false, className: 'py-3 px-3 text-center' },
            { data: 'penugasan_mitra_btn', name: 'penugasan_mitra', searchable: false, className: 'py-3 px-3 text-center' },
            { data: 'rencana_organik_btn', name: 'rencana_organik', searchable: false, className: 'py-3 px-3 text-center' },
            { data: 'penugasan_organik_btn', name: 'penugasan_organik', searchable: false, className: 'py-3 px-3 text-center' },
        ]
    });

    let detailRowsCache = [];

    function renderDetailRows(filterText) {
        const kw = (filterText || '').trim().toLowerCase();
        const filtered = kw === ''
            ? detailRowsCache
            : detailRowsCache.filter(r => r.some(cell => String(cell ?? '').toLowerCase().includes(kw)));

        const tbody = document.getElementById('rekap-detail-tbody');
        document.getElementById('rekap-detail-count').textContent = filtered.length + ' data';

        if (filtered.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="py-8 text-center text-slate-400 italic">Tidak ada data untuk ditampilkan.</td></tr>';
            return;
        }

        tbody.innerHTML = filtered.map((r, i) => {
            const cells = r.map(c => `<td class="py-2.5 px-3 text-slate-700">${$('<div>').text(String(c ?? '-')).html()}</td>`).join('');
            return `<tr class="hover:bg-slate-50/70"><td class="py-2.5 px-3 text-center text-slate-400 font-mono">${i + 1}</td>${cells}</tr>`;
        }).join('');
    }

    document.getElementById('rekap-detail-search').addEventListener('input', function () {
        renderDetailRows(this.value);
    });

    window.openRekapDetail = async function (timId, type) {
        const modal = document.getElementById('modal-rekap-detail');
        const thead = document.getElementById('rekap-detail-thead');
        const tbody = document.getElementById('rekap-detail-tbody');
        const searchInput = document.getElementById('rekap-detail-search');

        searchInput.value = '';
        document.getElementById('rekap-detail-title').textContent = 'Memuat Rincian...';
        document.getElementById('rekap-detail-subtitle').textContent = '';
        thead.innerHTML = '';
        tbody.innerHTML = '<tr><td class="py-8 text-center text-slate-400">Sedang memuat data...</td></tr>';
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        try {
            const params = new URLSearchParams({
                tim_kerja_id: timId,
                tahun: currentTahun,
                type: type,
            });
            if (currentBulan) params.set('bulan', currentBulan);

            const res = await fetch(detailBaseUrl + '?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            document.getElementById('rekap-detail-title').textContent = data.title || 'Rincian Data';
            document.getElementById('rekap-detail-subtitle').textContent = data.subtitle || '';

            const cols = data.columns || [];
            thead.innerHTML = '<tr><th class="py-2.5 px-3 w-10 text-center">No</th>' +
                cols.map(c => `<th class="py-2.5 px-3">${$('<div>').text(String(c)).html()}</th>`).join('') +
                '</tr>';

            detailRowsCache = Array.isArray(data.rows) ? data.rows : [];
            renderDetailRows('');
        } catch (err) {
            tbody.innerHTML = '<tr><td class="py-8 text-center text-rose-600">Gagal memuat rincian data.</td></tr>';
        }
    };

    window.closeRekapDetail = function () {
        const modal = document.getElementById('modal-rekap-detail');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };
});
</script>
@endpush
