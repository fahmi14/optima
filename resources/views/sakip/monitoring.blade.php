@extends('layouts.app')

@section('title', 'SAKIP — Monitoring')
@section('breadcrumb', 'SAKIP / Monitoring')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    {{-- Header & Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[11px] font-bold uppercase tracking-wider">SAKIP</span>
                    <span class="text-xs text-slate-400">Tahun {{ $selectedTahun }}</span>
                </div>
                <h1 class="text-xl font-bold text-slate-900 mt-1">Monitoring Progres &amp; Manajemen Risiko</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pemantauan capaian progres tahapan periode kegiatan serta register risiko dan mitigasi.</p>
            </div>
            <a href="{{ route('sakip.input-progres', ['tahun' => $selectedTahun]) }}"
               class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-sm transition self-start lg:self-auto">
                <i data-lucide="clipboard-edit" class="w-3.5 h-3.5"></i>
                <span>Input Progres</span>
            </a>
        </div>

        <form method="GET" action="{{ route('sakip.monitoring') }}" class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="hidden" name="view_mode" value="{{ $viewMode }}">
            <input type="hidden" name="sort_dir" value="{{ $sortDir }}">
            <select name="tahun" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ (int) $selectedTahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endforeach
            </select>
            <select name="triwulan" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <option value="">Semua Triwulan</option>
                @foreach([1, 2, 3, 4] as $tw)
                    <option value="{{ $tw }}" {{ (int) $selectedTriwulan === $tw ? 'selected' : '' }}>Triwulan {{ $tw }}</option>
                @endforeach
            </select>
            <select name="tim_kerja_id" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <option value="">Semua Tim Kerja</option>
                @foreach($timKerjas as $tk)
                    <option value="{{ $tk->id }}" {{ request('tim_kerja_id') == $tk->id ? 'selected' : '' }}>
                        {{ $tk->nama }} {{ $tk->kode ? '(' . $tk->kode . ')' : '' }}
                    </option>
                @endforeach
            </select>
            <select name="status" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <option value="">Semua Status</option>
                <option value="Belum" {{ request('status') === 'Belum' ? 'selected' : '' }}>Belum</option>
                <option value="Sedang" {{ request('status') === 'Sedang' ? 'selected' : '' }}>Sedang</option>
                <option value="Sudah" {{ request('status') === 'Sudah' ? 'selected' : '' }}>Sudah</option>
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kegiatan..."
                   class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition cursor-pointer">
                    Filter
                </button>
                @if(request()->hasAny(['triwulan', 'tim_kerja_id', 'status', 'search']))
                    <a href="{{ route('sakip.monitoring', ['tahun' => $selectedTahun, 'view_mode' => $viewMode, 'sort_dir' => $sortDir]) }}"
                       class="h-9 px-3 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 inline-flex items-center">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- 8 Summary Cards (2x4 Grid) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Total Kegiatan</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['total_kegiatan'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Seluruh kegiatan terdata</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Belum Dimulai</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['belum_dimulai'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Memerlukan persiapan</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Sedang Berjalan</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['sedang_berjalan'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Dalam proses pelaksanaan</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Selesai</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['selesai'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Kegiatan telah dituntaskan</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Risiko Teridentifikasi</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['risiko_teridentifikasi'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Risiko pada kegiatan</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Risiko Tinggi / Ekstrem</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['risiko_tinggi_ekstrem'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Perlu perhatian prioritas</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Mitigasi Belum Selesai</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['mitigasi_belum_selesai'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Perlu pemantauan PIC</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
            <p class="text-xs font-medium text-slate-500">Mitigasi Tuntas</p>
            <p class="text-2xl font-bold text-slate-900 mt-1.5">{{ $summary['mitigasi_tuntas'] }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Pengendalian dilaksanakan</p>
        </div>
    </div>

    {{-- Register Risiko dan Pemantauan Mitigasi --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">Register Risiko dan Pemantauan Mitigasi</h2>
            <span class="text-[11px] text-slate-400">Skor inheren = kemungkinan &times; dampak</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5 min-w-[220px]">Kegiatan / Risiko</th>
                        <th class="py-3.5 px-4 min-w-[200px]">Penyebab dan Dampak</th>
                        <th class="py-3.5 px-4 min-w-[145px]">Skor Risiko</th>
                        <th class="py-3.5 px-4 min-w-[200px]">Rencana Mitigasi</th>
                        <th class="py-3.5 px-4 min-w-[140px]">PIC / Batas Waktu</th>
                        <th class="py-3.5 px-4 min-w-[115px]">Status Mitigasi</th>
                        <th class="py-3.5 px-5 min-w-[190px]">Realisasi / Bukti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($registerRisiko as $item)
                        @php
                            $sp = $item['sakip'];
                            $lvl = $item['level_risiko'];
                            $lvlAfter = $item['level_setelah'];
                            $mitStatus = $item['status_mitigasi'];
                            $mitBadge = match($mitStatus) {
                                'sudah' => ['Sudah', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'sedang' => ['Sedang', 'bg-amber-50 text-amber-700 border-amber-200'],
                                default => ['Belum', 'bg-slate-100 text-slate-700 border-slate-200'],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            <td class="py-4 px-5 space-y-1">
                                <div class="font-bold text-slate-800">{{ $item['nama_singkat'] }} &middot; {{ $item['nama_periode'] }}</div>
                                <p class="text-[11px] text-slate-600 leading-relaxed">{{ $sp->uraian_risiko }}</p>
                            </td>
                            <td class="py-4 px-4 space-y-1.5 text-[11px]">
                                @if($sp->penyebab_risiko)
                                    <div><span class="font-semibold text-slate-600">Penyebab:</span> <span class="text-slate-600">{{ $sp->penyebab_risiko }}</span></div>
                                @endif
                                @if($sp->dampak_risiko)
                                    <div><span class="font-semibold text-slate-600">Dampak:</span> <span class="text-slate-600">{{ $sp->dampak_risiko }}</span></div>
                                @endif
                            </td>
                            <td class="py-4 px-4 space-y-1.5">
                                @if($item['skor_risiko'] && $lvl)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[11px] font-semibold {{ $lvl['badge'] }}">
                                        {{ $lvl['label'] }} ({{ $sp->kemungkinan }} &times; {{ $sp->dampak }} = {{ $item['skor_risiko'] }})
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400">-</span>
                                @endif
                                @if($item['skor_setelah'] && $lvlAfter)
                                    <div class="text-[10px] text-slate-500">
                                        Setelah mitigasi:
                                        <span class="font-semibold text-slate-700">{{ $lvlAfter['label'] }} ({{ $sp->kemungkinan_setelah }} &times; {{ $sp->dampak_setelah }} = {{ $item['skor_setelah'] }})</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-[11px] text-slate-600 leading-relaxed">
                                {{ $sp->rencana_mitigasi ?: '-' }}
                            </td>
                            <td class="py-4 px-4 text-[11px] space-y-0.5">
                                <div class="font-semibold text-slate-700">{{ $sp->pic_mitigasi ?: '-' }}</div>
                                <div class="text-slate-400">{{ $sp->batas_waktu_mitigasi ? $sp->batas_waktu_mitigasi->format('d M Y') : '-' }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $mitBadge[1] }}">
                                    {{ $mitBadge[0] }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-[11px] text-slate-600 space-y-1">
                                <div>{{ $sp->realisasi_mitigasi ?: '-' }}</div>
                                @if($sp->link_bukti_dukung)
                                    <a href="{{ $sp->link_bukti_dukung }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1 text-indigo-600 hover:underline font-medium">
                                        <i data-lucide="external-link" class="w-3 h-3"></i>
                                        <span>Bukti Dukung</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-6 text-center text-xs text-slate-400">
                                Belum ada risiko yang dicatat. Risiko dapat ditambahkan melalui menu <a href="{{ route('sakip.input-progres', ['tahun' => $selectedTahun]) }}" class="text-indigo-600 font-semibold hover:underline">Input Progres</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rekap Progres Tahapan Periode Kegiatan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Progres Pelaksanaan Kegiatan (Per Periode)</h2>
                <p class="text-[11px] text-slate-400">
                    @if($selectedTriwulan)
                        Menampilkan Triwulan {{ $selectedTriwulan }} beserta kegiatan triwulan sebelumnya yang sudah selesai.
                    @else
                        Dihitung otomatis dari rentang tanggal tahapan
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/70">
                    <a href="{{ route('sakip.monitoring', array_merge(request()->query(), ['tahun' => $selectedTahun, 'view_mode' => 'grouping'])) }}"
                       class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $viewMode === 'grouping' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        By Grouping
                    </a>
                    <a href="{{ route('sakip.monitoring', array_merge(request()->query(), ['tahun' => $selectedTahun, 'view_mode' => 'tanggal', 'sort_dir' => $sortDir])) }}"
                       class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $viewMode === 'tanggal' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                        By Tanggal
                    </a>
                </div>
                @if($viewMode === 'tanggal')
                    <a href="{{ route('sakip.monitoring', array_merge(request()->query(), ['tahun' => $selectedTahun, 'view_mode' => 'tanggal', 'sort_dir' => $sortDir === 'asc' ? 'desc' : 'asc'])) }}"
                       class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition">
                        <i data-lucide="{{ $sortDir === 'asc' ? 'arrow-up-narrow-wide' : 'arrow-down-wide-narrow' }}" class="w-3.5 h-3.5 text-indigo-600"></i>
                        <span>{{ $sortDir === 'asc' ? 'Terlama → Terbaru (ASC)' : 'Terbaru → Terlama (DESC)' }}</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            @if($viewMode === 'grouping')
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-5 min-w-[210px] border-r border-slate-100">Nama Kegiatan</th>
                            <th class="py-3.5 px-4 min-w-[180px]">Periode &amp; Tanggal</th>
                            <th class="py-3.5 px-4 min-w-[240px]">Progres Tahapan</th>
                            <th class="py-3.5 px-4 w-24">Status</th>
                            <th class="py-3.5 px-4 min-w-[200px]">Kendala &amp; Solusi</th>
                            <th class="py-3.5 px-5 w-28 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($groupedItems as $group)
                            @php
                                $first = $group->first();
                                $rowspan = $group->count();
                            @endphp
                            @foreach($group as $gIdx => $item)
                                @php
                                    $stBadge = match($item['status']) {
                                        'Sudah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'Sedang' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/60 align-top">
                                    @if($gIdx === 0)
                                        <td rowspan="{{ $rowspan }}" class="py-4 px-5 border-r border-slate-100 bg-slate-50/30 align-top">
                                            <div class="font-bold text-slate-800">{{ $first['nama_singkat'] }}</div>
                                            @if($first['nama_kegiatan'] !== $first['nama_singkat'])
                                                <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $first['nama_kegiatan'] }}</div>
                                            @endif
                                            <div class="text-[11px] text-indigo-600 font-medium mt-1">{{ $first['tim_nama'] }}</div>
                                        </td>
                                    @endif
                                    <td class="py-4 px-4">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-semibold text-slate-800">{{ $item['nama_periode'] }}</span>
                                            @if($item['triwulan_label'] !== '-')
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $item['triwulan_label'] }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">{{ $item['rentang_tanggal'] }}</div>
                                    </td>
                                    <td class="py-4 px-4 space-y-2">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                                <div class="h-full rounded-full transition-all {{ $item['progres_persen'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                                                     style="width: {{ min(100, max(0, $item['progres_persen'])) }}%"></div>
                                            </div>
                                            <span class="font-bold text-slate-700 w-11 text-right">{{ $item['progres_persen'] }}%</span>
                                        </div>
                                        @if(!empty($item['breakdown']))
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($item['breakdown'] as $bd)
                                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium">
                                                        {{ $bd['jenis'] }}: {{ $bd['done'] }}/{{ $bd['total'] }} ({{ $bd['contrib'] }}%)
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-[10px] text-slate-400 italic">Belum ada tahapan</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $stBadge }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-[11px] text-slate-600 space-y-1">
                                        @if($item['sakip']?->kendala)
                                            <div><span class="font-semibold text-slate-700">Kendala:</span> {{ Str::limit($item['sakip']->kendala, 90) }}</div>
                                        @endif
                                        @if($item['sakip']?->solusi)
                                            <div><span class="font-semibold text-slate-700">Solusi:</span> {{ Str::limit($item['sakip']->solusi, 90) }}</div>
                                        @endif
                                        @if(!$item['sakip']?->kendala && !$item['sakip']?->solusi)
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5 text-right">
                                        <a href="{{ route('sakip.input-progres', ['tahun' => $selectedTahun, 'periode_id' => $item['periode_id']]) }}"
                                           class="inline-flex items-center gap-1 h-8 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-semibold transition">
                                            <i data-lucide="edit-3" class="w-3 h-3"></i>
                                            <span>Input</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-xs text-slate-400">
                                    Tidak ada periode kegiatan ditemukan untuk filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-5 min-w-[230px]">Kegiatan &amp; Periode</th>
                            <th class="py-3.5 px-4 min-w-[170px]">Rentang Tanggal</th>
                            <th class="py-3.5 px-4 min-w-[240px]">Progres Tahapan</th>
                            <th class="py-3.5 px-4 w-24">Status</th>
                            <th class="py-3.5 px-4 min-w-[200px]">Kendala &amp; Solusi</th>
                            <th class="py-3.5 px-5 w-28 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                            @php
                                $stBadge = match($item['status']) {
                                    'Sudah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'Sedang' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60 align-top">
                                <td class="py-4 px-5">
                                    <div class="font-bold text-slate-800">{{ $item['nama_singkat'] }} &middot; {{ $item['nama_periode'] }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $item['tim_nama'] }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="text-[11px] font-medium text-slate-700">{{ $item['rentang_tanggal'] }}</div>
                                    @if($item['triwulan_label'] !== '-')
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">{{ $item['triwulan_label'] }}</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 space-y-2">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all {{ $item['progres_persen'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                                                 style="width: {{ min(100, max(0, $item['progres_persen'])) }}%"></div>
                                        </div>
                                        <span class="font-bold text-slate-700 w-11 text-right">{{ $item['progres_persen'] }}%</span>
                                    </div>
                                    @if(!empty($item['breakdown']))
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($item['breakdown'] as $bd)
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium">
                                                    {{ $bd['jenis'] }}: {{ $bd['done'] }}/{{ $bd['total'] }} ({{ $bd['contrib'] }}%)
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">Belum ada tahapan</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $stBadge }}">
                                        {{ $item['status'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-[11px] text-slate-600 space-y-1">
                                    @if($item['sakip']?->kendala)
                                        <div><span class="font-semibold text-slate-700">Kendala:</span> {{ Str::limit($item['sakip']->kendala, 90) }}</div>
                                    @endif
                                    @if($item['sakip']?->solusi)
                                        <div><span class="font-semibold text-slate-700">Solusi:</span> {{ Str::limit($item['sakip']->solusi, 90) }}</div>
                                    @endif
                                    @if(!$item['sakip']?->kendala && !$item['sakip']?->solusi)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 text-right">
                                    <a href="{{ route('sakip.input-progres', ['tahun' => $selectedTahun, 'periode_id' => $item['periode_id']]) }}"
                                       class="inline-flex items-center gap-1 h-8 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-semibold transition">
                                        <i data-lucide="edit-3" class="w-3 h-3"></i>
                                        <span>Input</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-xs text-slate-400">
                                    Tidak ada periode kegiatan ditemukan untuk filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
