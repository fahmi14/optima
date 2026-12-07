@extends('layouts.app')

@section('title', 'Rekap Kegiatan')

@section('content')
<div x-data="{ search: '' }" class="max-w-full mx-auto space-y-5">
    {{-- Header --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 shrink-0">
                <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Rekap Kegiatan per Tim Kerja {{ $tahun }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Ringkasan ketua tim, progres pengisian rencana kegiatan, kegiatan &amp; penugasan, serta petugas mitra dan organik yang terlibat.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <input type="text" x-model="search" placeholder="Cari tim atau ketua tim..."
                class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300 w-56">

            <form method="GET" action="{{ route('rekap-kegiatan.index') }}">
                <select name="tahun" onchange="this.form.submit()" class="w-auto text-xs font-semibold">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- Card Progres Pengisian Rencana Kegiatan oleh Ketua Tim --}}
    <div class="reveal-on-scroll bg-gradient-to-r from-indigo-50/70 via-sky-50/50 to-emerald-50/60 rounded-3xl border border-indigo-200/70 p-5 shadow-2xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white border border-indigo-200/80 text-indigo-600 flex items-center justify-center shadow-2xs">
                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                </span>
                <div>
                    <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Progres Pengisian Rencana Kegiatan (Ketua Tim)</h2>
                    <p class="text-[11px] text-slate-500">
                        <strong class="text-indigo-700">{{ $summary['tim_sudah_rencana'] }}</strong> dari <strong>{{ $summary['total_tim'] }}</strong> Tim Kerja sudah mengisi rencana kegiatan tahun {{ $tahun }}.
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
            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">Kegiatan &amp; Penugasan</span>
            <p class="text-xl font-extrabold text-indigo-900 mt-1">{{ $summary['total_kegiatan'] }} <span class="text-xs font-semibold text-indigo-600">({{ $summary['total_penugasan'] }} tugas)</span></p>
            <p class="text-[11px] text-slate-500 mt-0.5">Master kegiatan &amp; penugasan aktif</p>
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

    {{-- Tabel Rekap Kegiatan --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th rowspan="2" class="py-3 px-4 w-12 text-center border-r border-slate-200/70">No</th>
                        <th rowspan="2" class="py-3 px-4 border-r border-slate-200/70">Nama Ketua Tim</th>
                        <th rowspan="2" class="py-3 px-4 border-r border-slate-200/70">Tim</th>
                        <th rowspan="2" class="py-3 px-4 text-center border-r border-slate-200/70">Jumlah Rencana Kegiatan</th>
                        <th rowspan="2" class="py-3 px-4 text-center border-r border-slate-200/70">Jumlah Kegiatan &amp; Penugasan</th>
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
                <tbody class="divide-y divide-slate-100">
                    @forelse($rekapRows as $idx => $row)
                        <tr x-show="search.trim() === '' || @js(strtolower($row['nama_tim'] . ' ' . $row['ketua_tim'] . ' ' . ($row['kode'] ?? ''))).includes(search.toLowerCase())"
                            class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3.5 px-4 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-800">{{ $row['ketua_tim'] }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    @if($row['kode'])
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono text-[10px] font-bold">{{ $row['kode'] }}</span>
                                    @endif
                                    <span class="font-semibold text-slate-700">{{ $row['nama_tim'] }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2.25rem] px-2.5 py-1 rounded-xl border font-bold {{ $row['jumlah_rencana'] > 0 ? 'bg-sky-50 text-sky-800 border-sky-200/70' : 'bg-slate-50 text-slate-400 border-slate-200/70' }}">
                                    {{ $row['jumlah_rencana'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="inline-flex items-center justify-center min-w-[2.25rem] px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200/70 font-bold">
                                        {{ $row['jumlah_kegiatan'] }} Kegiatan
                                    </span>
                                    <span class="inline-flex items-center justify-center px-2 py-1 rounded-xl bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                        {{ $row['jumlah_penugasan'] }} Tugas
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-1 rounded-lg bg-amber-50/70 text-amber-800 border border-amber-200/60 font-bold">
                                    {{ $row['rencana_mitra'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-1 rounded-lg bg-amber-100/70 text-amber-900 border border-amber-300/60 font-bold">
                                    {{ $row['penugasan_mitra'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-1 rounded-lg bg-emerald-50/70 text-emerald-800 border border-emerald-200/60 font-bold">
                                    {{ $row['rencana_organik'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-1 rounded-lg bg-emerald-100/70 text-emerald-900 border border-emerald-300/60 font-bold">
                                    {{ $row['penugasan_organik'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-slate-400">Belum ada data Tim Kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rekapRows->isNotEmpty())
                <tfoot>
                    <tr class="bg-slate-50/90 border-t-2 border-slate-200 font-bold text-slate-800">
                        <td colspan="3" class="py-3.5 px-4 text-right uppercase text-[11px] tracking-wider text-slate-500">Total per Baris Tim ({{ $tahun }})</td>
                        <td class="py-3.5 px-4 text-center text-sky-800">{{ $summary['total_rencana'] }}</td>
                        <td class="py-3.5 px-4 text-center text-indigo-800">{{ $summary['total_kegiatan'] }} Kegiatan ({{ $summary['total_penugasan'] }} Tugas)</td>
                        <td class="py-3.5 px-3 text-center text-amber-800">{{ $summary['sum_rencana_mitra'] }}</td>
                        <td class="py-3.5 px-3 text-center text-amber-900">{{ $summary['sum_penugasan_mitra'] }}</td>
                        <td class="py-3.5 px-3 text-center text-emerald-800">{{ $summary['sum_rencana_organik'] }}</td>
                        <td class="py-3.5 px-3 text-center text-emerald-900">{{ $summary['sum_penugasan_organik'] }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
