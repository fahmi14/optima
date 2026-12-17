@extends('layouts.app')

@section('title', 'Dashboard Pegawai')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Dashboard {{ auth()->user()->role === 'mitra' ? 'Mitra Statistik' : 'Pegawai' }}</h1>
            <p class="text-xs text-slate-500">Halo, <strong>{{ auth()->user()->name }}</strong> &mdash; ringkasan beban kerja lapangan bulan <strong>{{ $bulanLabel }}</strong> (waktu &amp; jarak tempuh) serta progres tugas Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('misi-lapangan.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 rounded-xl shadow-xs transition">
                <i data-lucide="compass" class="w-4 h-4"></i>
                <span>Buka Misi Lapangan</span>
            </a>
            <a href="{{ route('kegiatan-saya.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl transition">
                <i data-lucide="briefcase" class="w-4 h-4 text-slate-500"></i>
                <span>Kegiatan Saya</span>
            </a>
        </div>
    </div>

    <!-- KPI Beban Kerja Bulan Ini -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-emerald-200/80 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Waktu Bulan Ini</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="text-2xl font-bold text-emerald-700 mt-3">{{ number_format($totalWaktuBulanIniJam, 2, ',', '.') }} <span class="text-sm font-semibold">Jam</span></p>
            <p class="text-[11px] text-slate-400 mt-1">Dari {{ number_format($misiBulanIniCount) }} misi lapangan ({{ $bulanLabel }})</p>
        </div>

        <div class="bg-white border border-sky-200/80 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Total Jarak Ditempuh</span>
                <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i data-lucide="route" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="text-2xl font-bold text-sky-700 mt-3">{{ number_format($totalJarakBulanIniKm, 2, ',', '.') }} <span class="text-sm font-semibold">km</span></p>
            <p class="text-[11px] text-slate-400 mt-1">Akumulasi perjalanan bulan {{ $bulanLabel }}</p>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Beban Kerja Aktif</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full border {{ $workload['badge_class'] }}">
                    {{ $workload['status'] }} ({{ $workload['persentase'] }}%)
                </span>
            </div>
            <p class="text-lg font-bold text-slate-800">{{ $workload['total_poin'] }} / {{ $workload['kapasitas_maks'] }} Poin</p>
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full {{ $workload['bar_class'] }} rounded-full" style="width: {{ $workload['bar_persen'] }}%"></div>
            </div>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Tugas Belum Selesai</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="text-2xl font-bold text-slate-800 mt-3">{{ number_format($totalTugasAktif) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">
                H-3: <strong class="text-amber-600">{{ $tugasMendekatiDeadline }}</strong> &middot; Overdue: <strong class="text-rose-600">{{ $tugasOverdue }}</strong>
            </p>
        </div>
    </div>

    <!-- Ringkasan Misi Lapangan Bulan Ini -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Beban Misi Lapangan Bulan {{ $bulanLabel }}</h2>
                <p class="text-[11px] text-slate-400">Menampilkan seluruh perjalanan &amp; misi lapangan Anda pada bulan berjalan (tidak termasuk yang ditolak).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl">
                    Estimasi Translok Misi: Rp {{ number_format($totalNominalMisiBulanIni, 0, ',', '.') }}
                </span>
                <span class="text-xs font-semibold text-slate-600 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl">
                    Total Hak Transport: Rp {{ number_format($totalHakTransport, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Kegiatan &amp; Rute Kunjungan</th>
                        <th class="py-3 px-4 text-right">Jarak Tempuh</th>
                        <th class="py-3 px-4 text-right">Total Waktu</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($misiBulanIniList as $misi)
                        @php
                            $misiBadge = match($misi->status) {
                                'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'Ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3.5 px-4 font-semibold text-slate-800 whitespace-nowrap">
                                {{ optional($misi->tanggal_misi)->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="space-y-1">
                                    @foreach($misi->items as $item)
                                        <p class="text-slate-700">
                                            <span class="font-semibold">{{ $item->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-' }}</span>
                                            <span class="text-slate-400">({{ $item->penugasan?->subKegiatan?->nama ?? '-' }})</span>
                                            &mdash; {{ $item->desa_nama }}{{ $item->kecamatan_nama ? ', Kec. ' . $item->kecamatan_nama : '' }}
                                            <span class="text-[11px] text-slate-500">({{ $item->jumlah_satuan }} sat)</span>
                                        </p>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-sky-700 whitespace-nowrap">
                                {{ number_format((float) $misi->total_jarak_km, 2, ',', '.') }} km
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-emerald-700 whitespace-nowrap">
                                {{ number_format((float) $misi->total_waktu_jam, 2, ',', '.') }} jam
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 text-[10px] font-semibold rounded-full border {{ $misiBadge }}">{{ $misi->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">
                                Belum ada Misi Lapangan tercatat di bulan {{ $bulanLabel }}.
                                <a href="{{ route('misi-lapangan.index') }}" class="text-emerald-600 font-semibold hover:underline ml-1">Buat Misi Lapangan</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
