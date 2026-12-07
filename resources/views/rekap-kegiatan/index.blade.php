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
                    Ringkasan ketua tim, jumlah rencana kegiatan, kegiatan &amp; penugasan, serta petugas mitra dan organik yang terlibat.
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

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Tim Kerja</span>
            <p class="text-xl font-extrabold text-slate-800 mt-1">{{ $summary['total_tim'] }}</p>
        </div>
        <div class="bg-gradient-to-br from-sky-50/60 to-white rounded-2xl border border-sky-200/70 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Rencana Kegiatan</span>
            <p class="text-xl font-extrabold text-sky-900 mt-1">{{ $summary['total_rencana'] }}</p>
        </div>
        <div class="bg-gradient-to-br from-indigo-50/60 to-white rounded-2xl border border-indigo-200/70 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">Kegiatan &amp; Penugasan</span>
            <p class="text-xl font-extrabold text-indigo-900 mt-1">{{ $summary['total_kegiatan'] }} <span class="text-xs font-semibold text-indigo-600">({{ $summary['total_penugasan'] }} tugas)</span></p>
        </div>
        <div class="bg-gradient-to-br from-amber-50/60 to-white rounded-2xl border border-amber-200/70 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Total Mitra</span>
            <p class="text-xl font-extrabold text-amber-900 mt-1">{{ $summary['total_mitra'] }}</p>
        </div>
        <div class="bg-gradient-to-br from-emerald-50/60 to-white rounded-2xl border border-emerald-200/70 p-4 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Total Organik</span>
            <p class="text-xl font-extrabold text-emerald-900 mt-1">{{ $summary['total_organik'] }}</p>
        </div>
    </div>

    {{-- Tabel Rekap Kegiatan --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4">Nama Ketua Tim</th>
                        <th class="py-3.5 px-4">Tim</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Rencana Kegiatan</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Kegiatan &amp; Penugasan</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Mitra</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Organik</th>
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
                                <span class="inline-flex items-center justify-center min-w-[2.25rem] px-2.5 py-1 rounded-xl bg-sky-50 text-sky-800 border border-sky-200/70 font-bold">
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
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2.25rem] px-2.5 py-1 rounded-xl bg-amber-50 text-amber-800 border border-amber-200/70 font-bold">
                                    {{ $row['jumlah_mitra'] }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center justify-center min-w-[2.25rem] px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-bold">
                                    {{ $row['jumlah_organik'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Belum ada data Tim Kerja.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rekapRows->isNotEmpty())
                <tfoot>
                    <tr class="bg-slate-50/90 border-t-2 border-slate-200 font-bold text-slate-800">
                        <td colspan="3" class="py-3.5 px-4 text-right uppercase text-[11px] tracking-wider text-slate-500">Total Keseluruhan ({{ $tahun }})</td>
                        <td class="py-3.5 px-4 text-center text-sky-800">{{ $summary['total_rencana'] }}</td>
                        <td class="py-3.5 px-4 text-center text-indigo-800">{{ $summary['total_kegiatan'] }} Kegiatan ({{ $summary['total_penugasan'] }} Tugas)</td>
                        <td class="py-3.5 px-4 text-center text-amber-800">{{ $summary['total_mitra'] }}</td>
                        <td class="py-3.5 px-4 text-center text-emerald-800">{{ $summary['total_organik'] }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
