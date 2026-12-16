@extends('layouts.app')

@section('title', 'Kegiatan & Periode')

@section('content')
<div x-data="kegiatanPage()">
    <div class="reveal-on-scroll flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Daftar Kegiatan &amp; Periode</h1>
            <p class="text-xs text-slate-500">Hirarki 4 tingkat: Master Kegiatan Global &rarr; Periode &rarr; Sub-Kegiatan Custom &rarr; Distribusi Penugasan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('kegiatan.sync-rencana') }}" class="inline">
                @csrf
                @if(request('tahun'))
                    <input type="hidden" name="tahun" value="{{ request('tahun') }}">
                @endif
                <button type="submit"
                    title="Sinkronkan nama kegiatan & alokasi petugas ke Rencana Kegiatan"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold bg-sky-50 border border-sky-200/80 text-sky-700 hover:bg-sky-100/80 rounded-xl cursor-pointer shadow-2xs transition">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Sync ke Rencana</span>
                </button>
            </form>
            <button @click="openImport = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl cursor-pointer shadow-2xs transition">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600"></i>
                <span>Import Kegiatan &amp; Tahapan</span>
            </button>
            <button @click="openMaster = true" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 rounded-xl cursor-pointer shadow-2xs transition">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Master Kegiatan Baru</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <x-filter-toggle :active="request()->anyFilled(['search', 'tim_kerja_id', 'tahun', 'periode', 'bulan'])" mb="mb-6">
        <form method="GET" action="{{ route('kegiatan.index') }}" class="bg-white border border-slate-200/80 rounded-2xl p-4 flex flex-wrap items-center gap-3 shadow-2xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kegiatan atau periode..." class="flex-1 min-w-[180px] text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none">

            <select name="tim_kerja_id" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <option value="">Semua Tim Kerja</option>
                @foreach($timKerjas as $tim)
                    <option value="{{ $tim->id }}" {{ request('tim_kerja_id') == $tim->id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                @endforeach
            </select>

            <select name="tahun" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <option value="">Semua Tahun</option>
                @foreach($tahunList as $th)
                    <option value="{{ $th }}" {{ request('tahun') == $th ? 'selected' : '' }}>{{ $th }}</option>
                @endforeach
            </select>

            <select name="periode" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <option value="">Semua Periode</option>
                @foreach($periodeList as $perNama)
                    <option value="{{ $perNama }}" {{ request('periode') === $perNama ? 'selected' : '' }}>{{ $perNama }}</option>
                @endforeach
            </select>

            <input type="month" name="bulan" value="{{ request('bulan') }}" title="Filter Bulan Pelaksanaan" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">

            <button type="submit" class="px-4 py-2 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer">Filter</button>
            <a href="{{ route('kegiatan.index') }}" class="px-3 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
        </form>
    </x-filter-toggle>

    <!-- Daftar Kegiatan & Periode (Desain Kartu Lega & Fresh) -->
    <div class="space-y-5">
        @forelse($kegiatans as $master)
            @php
                $masterPayload = [
                    'id' => $master->id,
                    'tim_kerja_id' => $master->tim_kerja_id,
                    'nama' => $master->nama,
                    'nama_lengkap' => $master->nama_lengkap,
                    'tahun' => $master->tahun,
                    'deskripsi' => $master->deskripsi,
                ];

                // Kumpulkan semua sumber POK Honor dari seluruh periode & tahapan di master ini
                $allHonorPokIds = collect();
                $allTranslokPokIds = collect();
                foreach ($master->periodes as $per) {
                    $hIds = is_array($per->honor_pok_item_ids) && !empty($per->honor_pok_item_ids)
                        ? $per->honor_pok_item_ids
                        : ($per->pok_item_id ? [$per->pok_item_id] : []);
                    $allHonorPokIds = $allHonorPokIds->merge($hIds);
                    foreach ($per->subKegiatans as $subKeg) {
                        if ($subKeg->pok_item_id) {
                            $allHonorPokIds->push($subKeg->pok_item_id);
                        }
                        if ($subKeg->pok_transport_item_id) {
                            $allTranslokPokIds->push($subKeg->pok_transport_item_id);
                        }
                    }
                    $tIds = is_array($per->translok_pok_item_ids) && !empty($per->translok_pok_item_ids)
                        ? $per->translok_pok_item_ids
                        : ($per->pok_transport_item_id ? [$per->pok_transport_item_id] : []);
                    $allTranslokPokIds = $allTranslokPokIds->merge($tIds);
                }
                $allHonorPokIds = $allHonorPokIds->map(fn ($id) => (int) $id)->filter()->unique()->values();
                $allTranslokPokIds = $allTranslokPokIds->map(fn ($id) => (int) $id)->filter()->unique()->values();
                $pokItemsMap = \App\Models\PokItem::whereIn('id', $allHonorPokIds->merge($allTranslokPokIds)->unique()->all())->get()->keyBy('id');

                $honorUsageByPok = [];
                $manualHonorTerpakai = 0.0;
                $manualHonorPagu = 0.0;
                foreach ($master->periodes as $per) {
                    $perHasHonorPok = !empty($per->pok_item_id) || !empty($per->honor_pok_item_ids);
                    if (!$perHasHonorPok) {
                        $manualHonorPagu += (float) ($per->pagu_honor ?? 0);
                    }
                    foreach ($per->subKegiatans as $subKeg) {
                        $subHonorSum = (float) $subKeg->penugasans->sum('honor_total');
                        $targetPokId = $subKeg->pok_item_id ?: $per->pok_item_id;
                        if ($targetPokId) {
                            $honorUsageByPok[$targetPokId] = ($honorUsageByPok[$targetPokId] ?? 0) + $subHonorSum;
                        } else {
                            $manualHonorTerpakai += $subHonorSum;
                        }
                    }
                }

                $honorGroups = $allHonorPokIds->map(function ($pokId) use ($pokItemsMap, $honorUsageByPok) {
                    $pok = $pokItemsMap->get($pokId);
                    if (!$pok) return null;
                    $terpakai = (float) ($honorUsageByPok[$pokId] ?? 0);
                    $pagu = (float) ($pok->jumlah ?? 0);
                    $persen = $pagu > 0 ? round(($terpakai / $pagu) * 100, 1) : ($terpakai > 0 ? 100 : 0);
                    return [
                        'label' => $pok->uraian,
                        'sublabel' => trim(($pok->akun_kode ?: '') . ($pok->ro_kode ? ' • ' . $pok->ro_kode : '')),
                        'is_pok' => true,
                        'pagu' => $pagu,
                        'terpakai' => $terpakai,
                        'sisa' => max(0, $pagu - $terpakai),
                        'persen' => $persen,
                    ];
                })->filter()->values();

                if ($manualHonorPagu > 0 || $manualHonorTerpakai > 0) {
                    $persenManual = $manualHonorPagu > 0 ? round(($manualHonorTerpakai / $manualHonorPagu) * 100, 1) : 100;
                    $honorGroups->push([
                        'label' => 'Honor (Manual / Non-POK)',
                        'sublabel' => 'Manual',
                        'is_pok' => false,
                        'pagu' => $manualHonorPagu,
                        'terpakai' => $manualHonorTerpakai,
                        'sisa' => max(0, $manualHonorPagu - $manualHonorTerpakai),
                        'persen' => $persenManual,
                    ]);
                }

                $translokUsageByPok = [];
                $manualTranslokTerpakai = 0.0;
                $manualTranslokPagu = 0.0;
                foreach ($master->periodes as $per) {
                    $perTranslokSum = (float) ($periodeStats[$per->id]['total_transport'] ?? 0);
                    if ($per->pok_transport_item_id) {
                        $translokUsageByPok[$per->pok_transport_item_id] = ($translokUsageByPok[$per->pok_transport_item_id] ?? 0) + $perTranslokSum;
                    } else {
                        $manualTranslokPagu += (float) ($per->pagu_transport ?? 0);
                        $manualTranslokTerpakai += $perTranslokSum;
                    }
                }

                $translokGroups = $allTranslokPokIds->map(function ($pokId) use ($pokItemsMap, $translokUsageByPok) {
                    $pok = $pokItemsMap->get($pokId);
                    if (!$pok) return null;
                    $terpakai = (float) ($translokUsageByPok[$pokId] ?? 0);
                    $pagu = (float) ($pok->jumlah ?? 0);
                    $persen = $pagu > 0 ? round(($terpakai / $pagu) * 100, 1) : ($terpakai > 0 ? 100 : 0);
                    return [
                        'label' => $pok->uraian,
                        'sublabel' => trim(($pok->akun_kode ?: '') . ($pok->ro_kode ? ' • ' . $pok->ro_kode : '')),
                        'is_pok' => true,
                        'pagu' => $pagu,
                        'terpakai' => $terpakai,
                        'sisa' => max(0, $pagu - $terpakai),
                        'persen' => $persen,
                    ];
                })->filter()->values();

                if ($manualTranslokPagu > 0 || $manualTranslokTerpakai > 0) {
                    $persenTManual = $manualTranslokPagu > 0 ? round(($manualTranslokTerpakai / $manualTranslokPagu) * 100, 1) : 100;
                    $translokGroups->push([
                        'label' => 'Translok (Manual / Non-POK)',
                        'sublabel' => 'Manual',
                        'is_pok' => false,
                        'pagu' => $manualTranslokPagu,
                        'terpakai' => $manualTranslokTerpakai,
                        'sisa' => max(0, $manualTranslokPagu - $manualTranslokTerpakai),
                        'persen' => $persenTManual,
                    ]);
                }
            @endphp

            <div x-data="{ open: true }" data-reveal-delay="{{ ($loop->index % 6) * 45 }}"
                 class="reveal-on-scroll bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden transition hover:border-slate-300/90">
                <!-- Header Master Kegiatan -->
                <div @click="open = !open"
                     class="p-5 sm:p-6 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/40 cursor-pointer select-none transition-colors hover:bg-slate-50/90">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <span class="mt-0.5 inline-flex items-center justify-center w-7 h-7 rounded-xl bg-white border border-slate-200/90 text-slate-500 shadow-2xs shrink-0 transition-transform duration-200"
                                  :class="open ? 'rotate-90 text-indigo-600 border-indigo-200' : ''">
                                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </span>
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-sm sm:text-base font-bold text-slate-800 tracking-tight">{{ $master->nama }}</h2>
                                    <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-slate-100 text-slate-700 border border-slate-200/80">{{ $master->tahun }}</span>
                                    <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80">{{ $master->timKerja?->nama }}</span>
                                    <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-sky-50 text-sky-700 border border-sky-200/70">{{ $master->periodes->count() }} periode</span>
                                </div>
                                @if($master->nama_lengkap)
                                    <p class="text-xs font-medium text-slate-600 leading-relaxed">{{ $master->nama_lengkap }}</p>
                                @endif
                                @if($master->deskripsi)
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $master->deskripsi }}</p>
                                @endif
                            </div>
                        </div>

                        <div @click.stop class="flex flex-wrap items-center gap-2 shrink-0 pl-10 lg:pl-0">
                            <form method="POST" action="{{ route('kegiatan.master.sync-rencana', $master) }}" class="inline">
                                @csrf
                                <button type="submit" title="Sync kegiatan & petugas ini ke Rencana Kegiatan"
                                        class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-sky-50/80 text-sky-700 border border-sky-200/70 hover:bg-sky-100 rounded-xl cursor-pointer transition whitespace-nowrap">
                                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                    <span>Sync</span>
                                </button>
                            </form>
                            <button type="button" @click="openAddPeriode(@js($masterPayload))"
                                    class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-emerald-50/70 text-emerald-700 border border-emerald-200/70 hover:bg-emerald-100 rounded-xl cursor-pointer transition whitespace-nowrap">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                <span>Tambah Periode</span>
                            </button>
                            <button type="button" @click="openEditMaster(@js($masterPayload))" title="Edit Master Kegiatan"
                                    class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-indigo-50/80 text-indigo-700 border border-indigo-200/70 hover:bg-indigo-100 rounded-xl cursor-pointer transition whitespace-nowrap">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                <span>Edit</span>
                            </button>
                            <form method="POST" action="{{ route('kegiatan.master.destroy', $master) }}" class="inline"
                                  onsubmit="return optimaConfirm(event, 'Hapus Master Kegiatan {{ $master->nama }} beserta seluruh periode dan penugasannya?', 'Hapus Master Kegiatan')">
                                @csrf @method('DELETE')
                                <button type="submit" title="Hapus Master Kegiatan"
                                        class="inline-flex items-center justify-center w-9 h-9 bg-rose-50/70 text-rose-500 border border-rose-200/60 hover:text-rose-700 hover:bg-rose-100 rounded-xl cursor-pointer transition">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    @if($honorGroups->isNotEmpty() || $translokGroups->isNotEmpty())
                        <div @click.stop class="mt-4 pl-0 sm:pl-10">
                            <div class="optima-hscroll-wrap relative group/hscroll">
                                {{-- Tombol Scroll Kiri --}}
                                <button type="button"
                                    aria-label="Geser POK ke kiri"
                                    class="optima-hscroll-prev hidden items-center justify-center w-8 h-8 rounded-full bg-white/95 hover:bg-white text-slate-700 border border-slate-200 shadow-md absolute left-1 top-1/2 -translate-y-1/2 z-20 transition-all duration-200 cursor-pointer">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </button>

                                {{-- Fade Kiri --}}
                                <div class="optima-hscroll-fade-left pointer-events-none opacity-0 transition-opacity duration-200 absolute inset-y-0 left-0 w-10 bg-gradient-to-r from-white via-white/80 to-transparent z-10 rounded-l-2xl"></div>

                                <div class="optima-hscroll-cards optima-no-scrollbar flex flex-nowrap gap-3.5 overflow-x-auto py-1.5 px-1 cursor-grab active:cursor-grabbing select-none">
                                @foreach($honorGroups as $hg)
                                    <div class="optima-hscroll-card w-[310px] sm:w-[345px] shrink-0 p-3.5 rounded-2xl bg-white/95 border border-emerald-200/70 space-y-2 shadow-2xs will-change-transform">
                                        <div class="flex items-start justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <span class="font-bold text-emerald-800 block truncate" title="{{ $hg['label'] }}">
                                                    Serapan Honor ({{ $hg['persen'] }}%) &bull; {{ \Illuminate\Support\Str::limit($hg['label'], 36) }}
                                                </span>
                                                @if($hg['sublabel'])
                                                    <span class="text-[10px] text-slate-400 font-medium">{{ $hg['sublabel'] }}</span>
                                                @endif
                                            </div>
                                            <span class="font-bold text-emerald-700 shrink-0">Sisa: Rp {{ number_format($hg['sisa'], 0, ',', '.') }}</span>
                                        </div>
                                        <div class="w-full h-2 bg-emerald-100/70 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300 {{ $hg['pagu'] > 0 && $hg['terpakai'] > $hg['pagu'] ? 'bg-rose-500' : 'bg-emerald-500' }}"
                                                 style="width: {{ min(100, $hg['persen']) }}%"></div>
                                        </div>
                                        <p class="text-[11px] text-slate-500">
                                            Terpakai <strong class="text-slate-700">Rp {{ number_format($hg['terpakai'], 0, ',', '.') }}</strong> dari pagu <strong class="text-slate-700">Rp {{ number_format($hg['pagu'], 0, ',', '.') }}</strong>
                                        </p>
                                    </div>
                                @endforeach

                                @foreach($translokGroups as $tg)
                                    <div class="optima-hscroll-card w-[310px] sm:w-[345px] shrink-0 p-3.5 rounded-2xl bg-white/95 border border-sky-200/70 space-y-2 shadow-2xs will-change-transform">
                                        <div class="flex items-start justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <span class="font-bold text-sky-800 block truncate" title="{{ $tg['label'] }}">
                                                    Serapan Translok ({{ $tg['persen'] }}%) &bull; {{ \Illuminate\Support\Str::limit($tg['label'], 36) }}
                                                </span>
                                                @if($tg['sublabel'])
                                                    <span class="text-[10px] text-slate-400 font-medium">{{ $tg['sublabel'] }}</span>
                                                @endif
                                            </div>
                                            <span class="font-bold text-sky-700 shrink-0">Sisa: Rp {{ number_format($tg['sisa'], 0, ',', '.') }}</span>
                                        </div>
                                        <div class="w-full h-2 bg-sky-100/70 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300 {{ $tg['pagu'] > 0 && $tg['terpakai'] > $tg['pagu'] ? 'bg-rose-500' : 'bg-sky-500' }}"
                                                 style="width: {{ min(100, $tg['persen']) }}%"></div>
                                        </div>
                                        <p class="text-[11px] text-slate-500">
                                            Terpakai <strong class="text-slate-700">Rp {{ number_format($tg['terpakai'], 0, ',', '.') }}</strong> dari pagu <strong class="text-slate-700">Rp {{ number_format($tg['pagu'], 0, ',', '.') }}</strong>
                                        </p>
                                    </div>
                                @endforeach
                                </div>

                                {{-- Fade Kanan --}}
                                <div class="optima-hscroll-fade-right pointer-events-none opacity-0 transition-opacity duration-200 absolute inset-y-0 right-0 w-10 bg-gradient-to-l from-white via-white/80 to-transparent z-10 rounded-r-2xl"></div>

                                {{-- Tombol Scroll Kanan --}}
                                <button type="button"
                                    aria-label="Geser POK ke kanan"
                                    class="optima-hscroll-next hidden items-center justify-center w-8 h-8 rounded-full bg-white/95 hover:bg-white text-slate-700 border border-slate-200 shadow-md absolute right-1 top-1/2 -translate-y-1/2 z-20 transition-all duration-200 cursor-pointer">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Daftar Periode di dalam Master Kegiatan -->
                <div x-show="open" x-transition.opacity.duration.150ms class="border-t border-slate-100 divide-y divide-slate-100">
                    @forelse($master->periodes as $per)
                        @php
                            $pStat = $periodeStats[$per->id] ?? [];
                            $terpakaiTransport = (float) ($pStat['total_transport'] ?? 0);
                            $doneTasks = (int) ($pStat['done_tasks'] ?? 0);
                            $totalTasks = (int) ($pStat['total_tasks'] ?? 0);
                            $subCount = (int) ($pStat['sub_count'] ?? 0);
                            $terpakaiHonor = (float) ($pStat['total_honor'] ?? 0);

                            $paguTrans = (float) $per->pagu_transport;
                            $paguHonor = (float) ($per->pagu_honor ?? 0);

                            $honorIds = is_array($per->honor_pok_item_ids) && !empty($per->honor_pok_item_ids)
                                ? $per->honor_pok_item_ids
                                : ($per->pok_item_id ? [$per->pok_item_id] : []);
                            $translokIds = is_array($per->translok_pok_item_ids) && !empty($per->translok_pok_item_ids)
                                ? $per->translok_pok_item_ids
                                : ($per->pok_transport_item_id ? [$per->pok_transport_item_id] : []);
                            $mapPokSummary = fn ($p) => [
                                'id' => $p->id,
                                'uraian' => $p->uraian,
                                'akun_kode' => $p->akun_kode,
                                'ro_kode' => $p->ro_kode,
                                'jumlah' => (float) $p->jumlah,
                            ];
                            $honorPokList = !empty($honorIds)
                                ? \App\Models\PokItem::whereIn('id', $honorIds)->get()->map($mapPokSummary)->values()->all()
                                : [];
                            $translokPokList = !empty($translokIds)
                                ? \App\Models\PokItem::whereIn('id', $translokIds)->get()->map($mapPokSummary)->values()->all()
                                : [];

                            $perPayload = [
                                'id' => $per->id,
                                'nama_periode' => $per->nama_periode,
                                'pagu_transport' => $paguTrans,
                                'pagu_honor' => $paguHonor,
                                'pok_item_id' => $per->pok_item_id,
                                'honor_pok_items' => $honorPokList,
                                'pok_item' => $honorPokList[0] ?? null,
                                'pok_transport_item_id' => $per->pok_transport_item_id,
                                'translok_pok_items' => $translokPokList,
                                'pok_transport_item' => $translokPokList[0] ?? null,
                            ];

                            $missingFields = [];
                            if ($paguTrans <= 0) {
                                $missingFields[] = 'Pagu Transport Lokal masih Rp 0';
                            }
                            if ($paguHonor <= 0) {
                                $missingFields[] = 'Pagu Honor masih Rp 0';
                            }
                        @endphp

                        <div class="px-5 sm:px-6 py-4 hover:bg-slate-50/70 transition-colors flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
                            <!-- Info Periode & Sumber POK -->
                            <div class="space-y-1.5 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-indigo-400 shrink-0"></span>
                                    <h3 class="text-sm font-bold text-slate-800">{{ $per->nama_periode }}</h3>
                                    @if(!empty($missingFields))
                                        <button type="button"
                                            @click="openEditPeriode(@js($perPayload), @js($master->nama), {{ (int) $master->tahun }})"
                                            title="Klik untuk melengkapi pagu periode"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition cursor-pointer">
                                            <i data-lucide="alert-triangle" class="w-3 h-3 text-amber-600"></i>
                                            <span>Isian Belum Lengkap</span>
                                        </button>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 pl-4 text-[11px]">
                                    <span class="font-semibold text-slate-600">{{ $subCount }} tahapan</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-slate-500">{{ $doneTasks }} / {{ $totalTasks }} tugas selesai</span>
                                    @if($per->pokItem)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80" title="{{ $per->pokItem->uraian }}">
                                            POK Honor: {{ \Illuminate\Support\Str::limit($per->pokItem->uraian, 38) }}
                                        </span>
                                    @endif
                                    @if($per->pokTransportItem)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-sky-50 text-sky-700 border border-sky-200/80" title="{{ $per->pokTransportItem->uraian }}">
                                            POK Translok: {{ \Illuminate\Support\Str::limit($per->pokTransportItem->uraian, 38) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Ringkasan Pagu & Nominal Dialokasikan -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs shrink-0">
                                <div class="px-3 py-2 rounded-xl bg-slate-50/90 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-semibold block">Pagu Translok</span>
                                    <span class="font-bold text-slate-700">Rp {{ number_format($paguTrans, 0, ',', '.') }}</span>
                                </div>
                                <div class="px-3 py-2 rounded-xl bg-slate-50/90 border border-slate-200/70">
                                    <span class="text-[10px] text-slate-400 font-semibold block">Pagu Honor</span>
                                    <span class="font-bold text-indigo-700">Rp {{ number_format($paguHonor, 0, ',', '.') }}</span>
                                </div>
                                <div class="px-3 py-2 rounded-xl bg-sky-50/60 border border-sky-200/60">
                                    <span class="text-[10px] text-sky-700 font-semibold block">Alokasi Translok</span>
                                    <span class="font-bold text-sky-900">Rp {{ number_format($terpakaiTransport, 0, ',', '.') }}</span>
                                </div>
                                <div class="px-3 py-2 rounded-xl bg-emerald-50/60 border border-emerald-200/60">
                                    <span class="text-[10px] text-emerald-700 font-semibold block">Alokasi Honor</span>
                                    <span class="font-bold text-emerald-900">Rp {{ number_format($terpakaiHonor, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            <!-- Tombol Aksi Periode -->
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if(!empty($missingFields))
                                    <button type="button"
                                        @click="incompleteWarning = {
                                            per: @js($perPayload),
                                            masterNama: @js($master->nama),
                                            masterTahun: {{ (int) $master->tahun }},
                                            kelolaUrl: @js(route('kegiatan.periode.show', $per)),
                                            missing: @js($missingFields)
                                        }"
                                        class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 hover:bg-amber-100 rounded-xl transition cursor-pointer whitespace-nowrap">
                                        <span>Kelola Tahapan &amp; Tugas</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </button>
                                @else
                                    <a href="{{ route('kegiatan.periode.show', $per) }}"
                                       class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-slate-700 text-white border border-slate-700 hover:bg-slate-800 rounded-xl transition whitespace-nowrap">
                                        <span>Kelola Tahapan &amp; Tugas</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                @endif
                                <button type="button" @click="openCopyPeriode(@js($perPayload), @js($master->nama))" title="Copy Periode"
                                        class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold text-sky-700 bg-sky-50/80 hover:bg-sky-100 border border-sky-200/70 rounded-xl cursor-pointer transition whitespace-nowrap">
                                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                    <span>Copy</span>
                                </button>
                                <button type="button" @click="openEditPeriode(@js($perPayload), @js($master->nama), {{ (int) $master->tahun }})" title="Edit Periode"
                                        class="inline-flex items-center justify-center w-9 h-9 text-indigo-600 bg-indigo-50/80 hover:bg-indigo-100 border border-indigo-200/70 rounded-xl cursor-pointer transition">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <form method="POST" action="{{ route('kegiatan.periode.destroy', $per) }}" class="inline"
                                      onsubmit="return optimaConfirm(event, 'Hapus periode {{ $per->nama_periode }} beserta seluruh tahapan di dalamnya?', 'Hapus Periode')">
                                    @csrf @method('DELETE')
                                    <button type="submit" title="Hapus Periode"
                                            class="inline-flex items-center justify-center w-9 h-9 bg-rose-50/70 text-rose-500 border border-rose-200/60 hover:text-rose-700 hover:bg-rose-100 rounded-xl cursor-pointer transition">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-5 text-xs text-slate-400 italic">Belum ada periode pada kegiatan ini.</div>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="bg-white border border-slate-200/80 rounded-3xl p-10 text-center text-xs text-slate-400 shadow-2xs">
                Tidak ada data kegiatan yang sesuai filter.
            </div>
        @endforelse
    </div>

    @if($kegiatans->hasPages())
        <div class="mt-5">
            {{ $kegiatans->links() }}
        </div>
    @endif

    <!-- Modal Master Kegiatan Baru -->
    <div x-show="openMaster" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-slate-100">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-800">Buat Master Kegiatan Global</h3>
                <button @click="openMaster = false" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form method="POST" action="{{ route('kegiatan.master.store') }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tim Kerja</label>
                    @if(!($canChooseTimKerja ?? true))
                        <input type="hidden" name="tim_kerja_id" value="{{ $defaultTimKerjaId }}">
                        <div class="w-full flex items-center justify-between gap-2 border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-100/90 text-slate-700 font-semibold cursor-not-allowed">
                            <span class="truncate">{{ $timKerjas->firstWhere('id', (int) ($defaultTimKerjaId ?? 0))?->nama ?? '-' }}</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/70 shrink-0">Terkunci</span>
                        </div>
                    @else
                        <select name="tim_kerja_id" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none">
                            @foreach(($selectableTimKerjas ?? $timKerjas) as $tim)
                                <option value="{{ $tim->id }}" @selected((int) ($defaultTimKerjaId ?? 0) === (int) $tim->id)>{{ $tim->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1.5">Nama Alias Kegiatan <span class="text-[10px] font-normal text-slate-400">(Singkatan)</span></label>
                        <input type="text" name="nama" required placeholder="Contoh: SUSENAS 2026" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tahun</label>
                        <input type="number" name="tahun" value="{{ date('Y') }}" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Lengkap Kegiatan <span class="text-[10px] font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" name="nama_lengkap" placeholder="Contoh: Survei Sosial Ekonomi Nasional Tahun 2026" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Deskripsi / Catatan <span class="text-[10px] font-normal text-slate-400">(Opsional)</span></label>
                    <textarea name="deskripsi" rows="2" placeholder="Catatan tambahan kegiatan..." class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="openMaster = false" class="px-4 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Master Kegiatan -->
    <div x-show="editMaster" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-slate-100" x-if="editMaster">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100">Edit Kegiatan</span>
                    <h3 class="text-base font-bold text-slate-800 mt-1" x-text="editMaster.nama"></h3>
                </div>
                <button @click="editMaster = null" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form method="POST" :action="'{{ url('/kegiatan/master') }}/' + editMaster.id" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tim Kerja</label>
                    @if(!($canChooseTimKerja ?? true))
                        <input type="hidden" name="tim_kerja_id" :value="editMaster.tim_kerja_id">
                        <div class="w-full flex items-center justify-between gap-2 border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-100/90 text-slate-700 font-semibold cursor-not-allowed">
                            <span class="truncate">{{ $timKerjas->firstWhere('id', (int) ($defaultTimKerjaId ?? 0))?->nama ?? '-' }}</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/70 shrink-0">Terkunci</span>
                        </div>
                    @else
                        <select name="tim_kerja_id" x-model="editMaster.tim_kerja_id" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none">
                            @foreach(($selectableTimKerjas ?? $timKerjas) as $tim)
                                <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1.5">Nama Alias Kegiatan <span class="text-[10px] font-normal text-slate-400">(Singkatan)</span></label>
                        <input type="text" name="nama" x-model="editMaster.nama" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tahun</label>
                        <input type="number" name="tahun" x-model="editMaster.tahun" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Lengkap Kegiatan <span class="text-[10px] font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" name="nama_lengkap" x-model="editMaster.nama_lengkap" placeholder="Contoh: Survei Sosial Ekonomi Nasional Tahun 2026" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Deskripsi / Catatan <span class="text-[10px] font-normal text-slate-400">(Opsional)</span></label>
                    <textarea name="deskripsi" x-model="editMaster.deskripsi" rows="2" placeholder="Catatan tambahan kegiatan..." class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="editMaster = null" class="px-4 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Periode -->
    <div x-show="addPeriodeMaster" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto" x-if="addPeriodeMaster">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-100">Periode Baru</span>
                    <h3 class="text-base font-bold text-slate-800 mt-1" x-text="addPeriodeMaster.nama"></h3>
                </div>
                <button @click="addPeriodeMaster = null" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form method="POST" :action="'{{ url('/kegiatan') }}/' + addPeriodeMaster.id + '/periode'" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="pok_item_id" :value="addPeriodePok.linkHonor ? (addPeriodePok.pok_item_id || '') : ''">
                <input type="hidden" name="honor_pok_item_ids" :value="addPeriodePok.linkHonor ? JSON.stringify((addPeriodePok.selectedHonors || []).map(x => x.id)) : '[]'">
                <input type="hidden" name="pok_transport_item_id" :value="addPeriodePok.linkTranslok ? (addPeriodePok.pok_transport_item_id || '') : ''">
                <input type="hidden" name="translok_pok_item_ids" :value="addPeriodePok.linkTranslok ? JSON.stringify((addPeriodePok.selectedTransloks || []).map(x => x.id)) : '[]'">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Periode</label>
                    <input type="text" name="nama_periode" required placeholder="Contoh: Periode April" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>

                {{-- Pilih Tahun & Versi POK --}}
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Tahun POK</label>
                        <select x-model.number="pokTahun" @change="pokVersionId = 0; loadPokMetaAndSearch()" data-native-select
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold text-xs">
                            <template x-for="y in pokAvailableYears" :key="'add-yr-' + y">
                                <option :value="y" x-text="'Tahun ' + y"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Versi POK (Terbaru di Atas)</label>
                        <select x-model.number="pokVersionId" @change="refreshActivePokSearches()" data-native-select
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold text-xs">
                            <template x-for="v in pokVersions" :key="'add-ver-' + v.id">
                                <option :value="v.id" x-text="'Versi ' + v.tanggal_revisi + (v.keterangan ? ' (' + v.keterangan + ')' : '')"></option>
                            </template>
                            <option x-show="pokVersions.length === 0" value="0">Belum ada POK tahun ini</option>
                        </select>
                    </div>
                </div>

                {{-- Link Pagu Honor ke POK (Selain Satuan O-K) --}}
                <div class="p-3.5 rounded-2xl bg-emerald-50/50 border border-emerald-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-emerald-900">Link Pagu Honor ke POK? <span class="text-[10px] font-normal text-emerald-700">(Selain O-K)</span></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="addPeriodePok.linkHonor = false; addPeriodePok.pok_item_id = null; addPeriodePok.selectedHonors = []; addPeriodePok.pagu_honor = 0;"
                                :class="!addPeriodePok.linkHonor ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Tidak</button>
                            <button type="button" @click="addPeriodePok.linkHonor = true; searchPokByCategory('honor');"
                                :class="addPeriodePok.linkHonor ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Ya, Cari Honor POK</button>
                        </div>
                    </div>
                    <div x-show="addPeriodePok.linkHonor" x-cloak class="space-y-2">
                        <template x-if="addPeriodePok.selectedHonors.length > 0">
                            <div class="space-y-1.5">
                                <template x-for="(sel, sIdx) in addPeriodePok.selectedHonors" :key="'add-sel-h-' + sel.id">
                                    <div class="p-2.5 rounded-xl bg-white border border-emerald-300 text-xs flex items-start justify-between gap-2">
                                        <div class="min-w-0 space-y-0.5">
                                            <span class="font-bold text-emerald-900 block truncate" x-text="sel.uraian"></span>
                                            <p class="text-[10px] text-slate-500" x-text="(sel.output || '-') + ' • Rp ' + new Intl.NumberFormat('id-ID').format(sel.jumlah || 0)"></p>
                                        </div>
                                        <button type="button" @click="removePokItem('add', 'honor', sIdx)" class="text-[11px] text-rose-500 font-bold cursor-pointer shrink-0">&times; Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="space-y-2">
                            <input type="text" x-model="pokHonorQuery" @input.debounce.250ms="searchPokByCategory('honor')"
                                placeholder="Cari rincian honor, Output (RO), akun, atau komponen (klik untuk menambah &amp; menjumlahkan)..."
                                class="w-full border border-emerald-200 rounded-xl px-3.5 py-2.5 bg-white text-xs focus:outline-none focus:ring-1 focus:ring-emerald-400">
                            <p x-show="pokHonorLoading" class="text-[11px] text-emerald-700 font-semibold">Mencari rincian honor POK...</p>
                            <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
                                <template x-for="item in pokHonorResults" :key="'add-h-' + item.id">
                                    <button type="button" @click="addPokItem('add', 'honor', item)"
                                        :disabled="isPokSelected('add', 'honor', item.id)"
                                        :class="isPokSelected('add', 'honor', item.id) ? 'bg-emerald-50/70 border-emerald-300 opacity-75 cursor-default' : 'bg-white hover:bg-emerald-50 border-slate-200 hover:border-emerald-300 cursor-pointer'"
                                        class="w-full text-left p-3 rounded-2xl border transition space-y-1 shadow-2xs">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-bold text-slate-900 leading-snug" x-text="item.uraian"></span>
                                            <span class="text-xs font-extrabold text-emerald-700 shrink-0" x-text="isPokSelected('add', 'honor', item.id) ? '✓ Dipilih' : '+ Rp ' + new Intl.NumberFormat('id-ID').format(item.jumlah)"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-700">Output (RO): <span class="font-semibold" x-text="item.output"></span></p>
                                        <p class="text-[10px] text-slate-500" x-text="item.komponen + ' • ' + item.akun + ' • Satuan: ' + (item.satuan || '-') + ' (@ Rp ' + new Intl.NumberFormat('id-ID').format(item.harga_satuan) + ')'"></p>
                                    </button>
                                </template>
                                <p x-show="!pokHonorLoading && pokHonorQuery.trim() !== '' && pokHonorResults.length === 0" class="text-[11px] text-slate-400 text-center py-3">Tidak ada rincian honor ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Link Pagu Translok ke POK (Khusus Satuan O-K) --}}
                <div class="p-3.5 rounded-2xl bg-sky-50/50 border border-sky-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sky-900">Link Pagu Translok ke POK? <span class="text-[10px] font-normal text-sky-700">(Satuan O-K)</span></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="addPeriodePok.linkTranslok = false; addPeriodePok.pok_transport_item_id = null; addPeriodePok.selectedTransloks = []; addPeriodePok.pagu_transport = 0;"
                                :class="!addPeriodePok.linkTranslok ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Tidak</button>
                            <button type="button" @click="addPeriodePok.linkTranslok = true; searchPokByCategory('translok');"
                                :class="addPeriodePok.linkTranslok ? 'bg-sky-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Ya, Cari Translok POK</button>
                        </div>
                    </div>
                    <div x-show="addPeriodePok.linkTranslok" x-cloak class="space-y-2">
                        <template x-if="addPeriodePok.selectedTransloks.length > 0">
                            <div class="space-y-1.5">
                                <template x-for="(sel, sIdx) in addPeriodePok.selectedTransloks" :key="'add-sel-t-' + sel.id">
                                    <div class="p-2.5 rounded-xl bg-white border border-sky-300 text-xs flex items-start justify-between gap-2">
                                        <div class="min-w-0 space-y-0.5">
                                            <span class="font-bold text-sky-900 block truncate" x-text="sel.uraian"></span>
                                            <p class="text-[10px] text-slate-500" x-text="(sel.output || '-') + ' • Rp ' + new Intl.NumberFormat('id-ID').format(sel.jumlah || 0)"></p>
                                        </div>
                                        <button type="button" @click="removePokItem('add', 'translok', sIdx)" class="text-[11px] text-rose-500 font-bold cursor-pointer shrink-0">&times; Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="space-y-2">
                            <input type="text" x-model="pokTranslokQuery" @input.debounce.250ms="searchPokByCategory('translok')"
                                placeholder="Cari rincian translok (O-K), Output (RO), akun (klik untuk menambah &amp; menjumlahkan)..."
                                class="w-full border border-sky-200 rounded-xl px-3.5 py-2.5 bg-white text-xs focus:outline-none focus:ring-1 focus:ring-sky-400">
                            <p x-show="pokTranslokLoading" class="text-[11px] text-sky-700 font-semibold">Mencari rincian translok POK...</p>
                            <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
                                <template x-for="item in pokTranslokResults" :key="'add-t-' + item.id">
                                    <button type="button" @click="addPokItem('add', 'translok', item)"
                                        :disabled="isPokSelected('add', 'translok', item.id)"
                                        :class="isPokSelected('add', 'translok', item.id) ? 'bg-sky-50/70 border-sky-300 opacity-75 cursor-default' : 'bg-white hover:bg-sky-50 border-slate-200 hover:border-sky-300 cursor-pointer'"
                                        class="w-full text-left p-3 rounded-2xl border transition space-y-1 shadow-2xs">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-bold text-slate-900 leading-snug" x-text="item.uraian"></span>
                                            <span class="text-xs font-extrabold text-sky-700 shrink-0" x-text="isPokSelected('add', 'translok', item.id) ? '✓ Dipilih' : '+ Rp ' + new Intl.NumberFormat('id-ID').format(item.jumlah)"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-700">Output (RO): <span class="font-semibold" x-text="item.output"></span></p>
                                        <p class="text-[10px] text-slate-500" x-text="item.komponen + ' • ' + item.akun + ' • Satuan: ' + (item.satuan || '-') + ' (@ Rp ' + new Intl.NumberFormat('id-ID').format(item.harga_satuan) + ')'"></p>
                                    </button>
                                </template>
                                <p x-show="!pokTranslokLoading && pokTranslokQuery.trim() !== '' && pokTranslokResults.length === 0" class="text-[11px] text-slate-400 text-center py-3">Tidak ada rincian translok (O-K) ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Pagu Transport Lokal (Rp)</label>
                        <input type="number" name="pagu_transport" x-model.number="addPeriodePok.pagu_transport" min="0" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Pagu Honor (Rp)</label>
                        <input type="number" name="pagu_honor" x-model.number="addPeriodePok.pagu_honor" min="0" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-bold">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="addPeriodeMaster = null" class="px-4 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 cursor-pointer">Simpan Periode</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Periode -->
    <div x-show="editPeriode" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto" x-if="editPeriode">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100">Edit Periode</span>
                    <h3 class="text-base font-bold text-slate-800 mt-1" x-text="editPeriode.master_nama"></h3>
                </div>
                <button @click="editPeriode = null" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form method="POST" :action="'{{ url('/periode') }}/' + editPeriode.id" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                <input type="hidden" name="pok_item_id" :value="editPeriode.link_pok ? (editPeriode.pok_item_id || '') : ''">
                <input type="hidden" name="honor_pok_item_ids" :value="editPeriode.link_pok ? JSON.stringify((editPeriode.selected_honors || []).map(x => x.id)) : '[]'">
                <input type="hidden" name="pok_transport_item_id" :value="editPeriode.link_translok ? (editPeriode.pok_transport_item_id || '') : ''">
                <input type="hidden" name="translok_pok_item_ids" :value="editPeriode.link_translok ? JSON.stringify((editPeriode.selected_transloks || []).map(x => x.id)) : '[]'">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Periode</label>
                    <input type="text" name="nama_periode" x-model="editPeriode.nama_periode" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold">
                </div>

                {{-- Pilih Tahun & Versi POK --}}
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Tahun POK</label>
                        <select x-model.number="pokTahun" @change="pokVersionId = 0; loadPokMetaAndSearch()" data-native-select
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold text-xs">
                            <template x-for="y in pokAvailableYears" :key="'edit-yr-' + y">
                                <option :value="y" x-text="'Tahun ' + y"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Versi POK (Terbaru di Atas)</label>
                        <select x-model.number="pokVersionId" @change="refreshActivePokSearches()" data-native-select
                            class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold text-xs">
                            <template x-for="v in pokVersions" :key="'edit-ver-' + v.id">
                                <option :value="v.id" x-text="'Versi ' + v.tanggal_revisi + (v.keterangan ? ' (' + v.keterangan + ')' : '')"></option>
                            </template>
                            <option x-show="pokVersions.length === 0" value="0">Belum ada POK tahun ini</option>
                        </select>
                    </div>
                </div>

                {{-- Link Pagu Honor ke POK (Selain O-K) --}}
                <div class="p-3.5 rounded-2xl bg-emerald-50/50 border border-emerald-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-emerald-900">Link Pagu Honor ke POK? <span class="text-[10px] font-normal text-emerald-700">(Selain O-K)</span></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="editPeriode.link_pok = false; editPeriode.pok_item_id = null; editPeriode.selected_honors = []; editPeriode.pagu_honor = 0;"
                                :class="!editPeriode.link_pok ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Tidak</button>
                            <button type="button" @click="editPeriode.link_pok = true; searchPokByCategory('honor');"
                                :class="editPeriode.link_pok ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Ya, Cari Honor POK</button>
                        </div>
                    </div>
                    <div x-show="editPeriode.link_pok" x-cloak class="space-y-2">
                        <template x-if="editPeriode.selected_honors && editPeriode.selected_honors.length > 0">
                            <div class="space-y-1.5">
                                <template x-for="(sel, sIdx) in editPeriode.selected_honors" :key="'edit-sel-h-' + sel.id">
                                    <div class="p-2.5 rounded-xl bg-white border border-emerald-300 text-xs flex items-start justify-between gap-2">
                                        <div class="min-w-0 space-y-0.5">
                                            <span class="font-bold text-emerald-900 block truncate" x-text="sel.uraian"></span>
                                            <p class="text-[10px] text-slate-500" x-text="(sel.output || sel.ro_kode || '-') + ' • Rp ' + new Intl.NumberFormat('id-ID').format(sel.jumlah || 0)"></p>
                                        </div>
                                        <button type="button" @click="removePokItem('edit', 'honor', sIdx)" class="text-[11px] text-rose-500 font-bold cursor-pointer shrink-0">&times; Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="space-y-2">
                            <input type="text" x-model="pokHonorQuery" @input.debounce.250ms="searchPokByCategory('honor')"
                                placeholder="Cari rincian honor, Output (RO), akun, atau komponen (klik untuk menambah &amp; menjumlahkan)..."
                                class="w-full border border-emerald-200 rounded-xl px-3.5 py-2.5 bg-white text-xs focus:outline-none focus:ring-1 focus:ring-emerald-400">
                            <p x-show="pokHonorLoading" class="text-[11px] text-emerald-700 font-semibold">Mencari rincian honor POK...</p>
                            <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
                                <template x-for="item in pokHonorResults" :key="'edit-h-' + item.id">
                                    <button type="button" @click="addPokItem('edit', 'honor', item)"
                                        :disabled="isPokSelected('edit', 'honor', item.id)"
                                        :class="isPokSelected('edit', 'honor', item.id) ? 'bg-emerald-50/70 border-emerald-300 opacity-75 cursor-default' : 'bg-white hover:bg-emerald-50 border-slate-200 hover:border-emerald-300 cursor-pointer'"
                                        class="w-full text-left p-3 rounded-2xl border transition space-y-1 shadow-2xs">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-bold text-slate-900 leading-snug" x-text="item.uraian"></span>
                                            <span class="text-xs font-extrabold text-emerald-700 shrink-0" x-text="isPokSelected('edit', 'honor', item.id) ? '✓ Dipilih' : '+ Rp ' + new Intl.NumberFormat('id-ID').format(item.jumlah)"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-700">Output (RO): <span class="font-semibold" x-text="item.output"></span></p>
                                        <p class="text-[10px] text-slate-500" x-text="item.komponen + ' • ' + item.akun + ' • Satuan: ' + (item.satuan || '-') + ' (@ Rp ' + new Intl.NumberFormat('id-ID').format(item.harga_satuan) + ')'"></p>
                                    </button>
                                </template>
                                <p x-show="!pokHonorLoading && pokHonorQuery.trim() !== '' && pokHonorResults.length === 0" class="text-[11px] text-slate-400 text-center py-3">Tidak ada rincian honor ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Link Pagu Translok ke POK (Khusus Satuan O-K) --}}
                <div class="p-3.5 rounded-2xl bg-sky-50/50 border border-sky-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sky-900">Link Pagu Translok ke POK? <span class="text-[10px] font-normal text-sky-700">(Satuan O-K)</span></span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="editPeriode.link_translok = false; editPeriode.pok_transport_item_id = null; editPeriode.selected_transloks = []; editPeriode.pagu_transport = 0;"
                                :class="!editPeriode.link_translok ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Tidak</button>
                            <button type="button" @click="editPeriode.link_translok = true; searchPokByCategory('translok');"
                                :class="editPeriode.link_translok ? 'bg-sky-600 text-white' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer">Ya, Cari Translok POK</button>
                        </div>
                    </div>
                    <div x-show="editPeriode.link_translok" x-cloak class="space-y-2">
                        <template x-if="editPeriode.selected_transloks && editPeriode.selected_transloks.length > 0">
                            <div class="space-y-1.5">
                                <template x-for="(sel, sIdx) in editPeriode.selected_transloks" :key="'edit-sel-t-' + sel.id">
                                    <div class="p-2.5 rounded-xl bg-white border border-sky-300 text-xs flex items-start justify-between gap-2">
                                        <div class="min-w-0 space-y-0.5">
                                            <span class="font-bold text-sky-900 block truncate" x-text="sel.uraian"></span>
                                            <p class="text-[10px] text-slate-500" x-text="(sel.output || sel.ro_kode || '-') + ' • Rp ' + new Intl.NumberFormat('id-ID').format(sel.jumlah || 0)"></p>
                                        </div>
                                        <button type="button" @click="removePokItem('edit', 'translok', sIdx)" class="text-[11px] text-rose-500 font-bold cursor-pointer shrink-0">&times; Hapus</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="space-y-2">
                            <input type="text" x-model="pokTranslokQuery" @input.debounce.250ms="searchPokByCategory('translok')"
                                placeholder="Cari rincian translok (O-K), Output (RO), akun (klik untuk menambah &amp; menjumlahkan)..."
                                class="w-full border border-sky-200 rounded-xl px-3.5 py-2.5 bg-white text-xs focus:outline-none focus:ring-1 focus:ring-sky-400">
                            <p x-show="pokTranslokLoading" class="text-[11px] text-sky-700 font-semibold">Mencari rincian translok POK...</p>
                            <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
                                <template x-for="item in pokTranslokResults" :key="'edit-t-' + item.id">
                                    <button type="button" @click="addPokItem('edit', 'translok', item)"
                                        :disabled="isPokSelected('edit', 'translok', item.id)"
                                        :class="isPokSelected('edit', 'translok', item.id) ? 'bg-sky-50/70 border-sky-300 opacity-75 cursor-default' : 'bg-white hover:bg-sky-50 border-slate-200 hover:border-sky-300 cursor-pointer'"
                                        class="w-full text-left p-3 rounded-2xl border transition space-y-1 shadow-2xs">
                                        <div class="flex items-start justify-between gap-3">
                                            <span class="text-xs font-bold text-slate-900 leading-snug" x-text="item.uraian"></span>
                                            <span class="text-xs font-extrabold text-sky-700 shrink-0" x-text="isPokSelected('edit', 'translok', item.id) ? '✓ Dipilih' : '+ Rp ' + new Intl.NumberFormat('id-ID').format(item.jumlah)"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-700">Output (RO): <span class="font-semibold" x-text="item.output"></span></p>
                                        <p class="text-[10px] text-slate-500" x-text="item.komponen + ' • ' + item.akun + ' • Satuan: ' + (item.satuan || '-') + ' (@ Rp ' + new Intl.NumberFormat('id-ID').format(item.harga_satuan) + ')'"></p>
                                    </button>
                                </template>
                                <p x-show="!pokTranslokLoading && pokTranslokQuery.trim() !== '' && pokTranslokResults.length === 0" class="text-[11px] text-slate-400 text-center py-3">Tidak ada rincian translok (O-K) ditemukan.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Pagu Transport Lokal (Rp)</label>
                        <input type="number" name="pagu_transport" x-model.number="editPeriode.pagu_transport" min="0" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Pagu Honor (Rp)</label>
                        <input type="number" name="pagu_honor" x-model.number="editPeriode.pagu_honor" min="0" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-bold">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="editPeriode = null" class="px-4 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Import Kegiatan (Lega, Pastel, Drag & Drop) -->
    <div x-show="openImport" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div x-show="openImport"
             x-data="{
                dragOver: false,
                selectedFileName: '',
                selectedFileSize: '',
                isUploading: false,
                handleFile(file) {
                    if (!file) return;
                    this.selectedFileName = file.name;
                    const kb = file.size / 1024;
                    this.selectedFileSize = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
                }
             }"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-slate-100 overflow-hidden">
            {{-- Header Modal --}}
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/90 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-700 border border-emerald-200/80 flex items-center justify-center shrink-0">
                        <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-emerald-100/80 text-emerald-700">Import Excel</span>
                        <h3 class="text-sm font-bold text-slate-800 mt-0.5">Import Kegiatan, Periode &amp; Tahapan</h3>
                    </div>
                </div>
                <button type="button" @click="openImport = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('kegiatan.import') }}" enctype="multipart/form-data"
                  @submit="isUploading = true"
                  class="p-6 space-y-5 text-xs">
                @csrf

                <p class="text-xs text-slate-500 leading-relaxed">
                    Master Kegiatan &amp; Periode otomatis dicocokkan agar tidak duplikat. Gunakan ID Tim Kerja dan Jenis Tahapan dari sheet referensi.
                </p>

                {{-- Langkah 1: Download Template --}}
                <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-200/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 transition hover:bg-sky-50">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700">Langkah 1</span>
                            <p class="text-xs font-bold text-slate-800">Unduh Template Excel (.xlsx)</p>
                        </div>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Sudah dilengkapi sheet <span class="font-semibold text-sky-700">Info_Jenis_Tahapan</span> &amp; <span class="font-semibold text-emerald-700">Info_Tim_Kerja</span>.
                        </p>
                    </div>
                    <a href="{{ route('kegiatan.template') }}"
                       class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-100/70 border border-sky-200 rounded-xl shadow-2xs transition-all duration-200 hover:-translate-y-0.5">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>Download Template</span>
                    </a>
                </div>

                {{-- Langkah 2: Drag & Drop Upload Zone --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Langkah 2</span>
                        <label for="input-excel-kegiatan" class="text-xs font-bold text-slate-800">Pilih atau Tarik File Excel ke Sini</label>
                    </div>

                    <label for="input-excel-kegiatan"
                        @dragover.prevent="dragOver = true"
                        @dragleave.prevent="dragOver = false"
                        @drop.prevent="
                            dragOver = false;
                            if ($event.dataTransfer.files.length) {
                                $refs.kegFileInput.files = $event.dataTransfer.files;
                                handleFile($event.dataTransfer.files[0]);
                            }
                        "
                        class="block rounded-2xl border-2 border-dashed p-6 text-center cursor-pointer transition-all duration-200"
                        :class="dragOver ? 'border-emerald-400 bg-emerald-50/70 scale-[1.01]' : (selectedFileName ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/60 hover:border-sky-300 hover:bg-sky-50/30')">
                        <input id="input-excel-kegiatan" x-ref="kegFileInput" type="file" name="file" accept=".xlsx,.csv,.xls" required class="hidden"
                               @change="handleFile($event.target.files[0])">

                        <template x-if="!selectedFileName">
                            <div class="space-y-2">
                                <div class="mx-auto w-11 h-11 rounded-2xl bg-white border border-slate-200/80 text-slate-400 flex items-center justify-center shadow-2xs">
                                    <i data-lucide="upload-cloud" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-slate-700">Klik untuk memilih file atau tarik &amp; lepas di sini</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Format didukung: .xlsx, .xls, .csv (maks. 5 MB)</p>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedFileName">
                            <div class="space-y-2">
                                <div class="mx-auto w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center">
                                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-emerald-800 break-all" x-text="selectedFileName"></p>
                                    <p class="text-[11px] text-emerald-600 mt-0.5" x-text="'Ukuran: ' + selectedFileSize + ' • Siap diunggah'"></p>
                                </div>
                                <span class="inline-block text-[11px] font-semibold text-slate-500 underline hover:text-slate-700">Ganti file lain</span>
                            </div>
                        </template>
                    </label>
                </div>

                {{-- Footer Modal --}}
                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="openImport = false"
                        class="px-4 py-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        :disabled="!selectedFileName || isUploading"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-semibold text-white rounded-xl shadow-xs transition-all duration-200"
                        :class="selectedFileName && !isUploading ? 'bg-emerald-600 hover:bg-emerald-700 hover:-translate-y-0.5 cursor-pointer' : 'bg-slate-300 cursor-not-allowed'">
                        <svg x-show="isUploading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <i x-show="!isUploading" data-lucide="upload" class="w-3.5 h-3.5"></i>
                        <span x-text="isUploading ? 'Mengimpor Data...' : 'Upload & Proses Excel'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Peringatan Isian Periode Belum Lengkap saat Klik Kelola -->
    <div x-show="incompleteWarning !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-100" x-if="incompleteWarning">
            <div class="px-6 py-4 bg-amber-50/80 border-b border-amber-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-white text-amber-600 border border-amber-200 flex items-center justify-center shadow-2xs">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Isian Periode Belum Lengkap</h3>
                        <p class="text-[11px] text-slate-500" x-text="incompleteWarning.masterNama + ' — ' + incompleteWarning.per.nama_periode"></p>
                    </div>
                </div>
                <button type="button" @click="incompleteWarning = null" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-6 space-y-4 text-xs">
                <p class="text-slate-600 leading-relaxed">
                    Beberapa isian pada periode ini masih kosong atau bernilai Rp 0:
                </p>
                <ul class="space-y-2 p-3.5 rounded-2xl bg-amber-50/50 border border-amber-200/70 text-amber-900">
                    <template x-for="(item, idx) in incompleteWarning.missing" :key="idx">
                        <li class="flex items-center gap-2 font-semibold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                            <span x-text="item"></span>
                        </li>
                    </template>
                </ul>
                <p class="text-[11px] text-slate-400">
                    Disarankan melengkapi pagu periode terlebih dahulu sebelum mengelola tahapan dan distribusi petugas.
                </p>
            </div>

            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                <button type="button" @click="incompleteWarning = null" class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 cursor-pointer">
                    Batal
                </button>
                <a :href="incompleteWarning.kelolaUrl" class="px-3.5 py-2 text-xs font-semibold rounded-xl bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition">
                    Tetap Lanjut Kelola
                </a>
                <button type="button"
                    @click="const w = incompleteWarning; incompleteWarning = null; openEditPeriode(w.per, w.masterNama, w.masterTahun);"
                    class="px-4 py-2 text-xs font-bold rounded-xl bg-slate-800 text-white hover:bg-slate-900 transition cursor-pointer">
                    Lengkapi (Edit Periode)
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Copy Periode -->
    <div x-show="copyPeriodeModal !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-100" x-if="copyPeriodeModal">
            <div class="px-6 py-4 bg-sky-50/80 border-b border-sky-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-white text-sky-600 border border-sky-200 flex items-center justify-center shadow-2xs">
                        <i data-lucide="copy" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Salin (Copy) Periode</h3>
                        <p class="text-[11px] text-slate-500" x-text="copyPeriodeModal.master_nama + ' — dari ' + copyPeriodeModal.source_nama"></p>
                    </div>
                </div>
                <button type="button" @click="copyPeriodeModal = null" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/periode') }}/' + copyPeriodeModal.id + '/copy'" class="p-6 space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Periode Baru <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_periode" x-model="copyPeriodeModal.nama_periode" required
                           placeholder="Contoh: Periode Mei 2026"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold focus:outline-none focus:ring-2 focus:ring-sky-200">
                    <p class="text-[11px] text-slate-400 mt-1">Pagu transport dan pagu honor disamakan dengan periode sumber.</p>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-2.5">
                    <p class="font-bold text-slate-700 text-[11px] uppercase tracking-wider">Opsi yang Ikut Disalin</p>
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="copy_tahapan" value="1" x-model="copyPeriodeModal.copy_tahapan"
                               @change="if(!copyPeriodeModal.copy_tahapan) copyPeriodeModal.copy_petugas = false"
                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-200">
                        <div>
                            <span class="font-semibold text-slate-800 block">Salin Tahapan (Sub-Kegiatan)</span>
                            <span class="text-[11px] text-slate-500">Menyalin seluruh tahapan beserta jadwal, SBML, dan honornya.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 pl-4 transition"
                           :class="copyPeriodeModal.copy_tahapan ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed'">
                        <input type="checkbox" name="copy_petugas" value="1"
                               x-model="copyPeriodeModal.copy_petugas"
                               :disabled="!copyPeriodeModal.copy_tahapan"
                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-200">
                        <div>
                            <span class="font-semibold text-slate-800 block">Salin Alokasi Petugas (Penugasan)</span>
                            <span class="text-[11px] text-slate-500">Menyalin daftar petugas, wilayah, dan target pada tiap tahapan (progres direset ke 0%).</span>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="copyPeriodeModal = null" class="px-4 py-2.5 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 cursor-pointer">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        <span>Salin Periode</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.kegiatanPage = function () {
    return {
        openMaster: false,
        openImport: false,
        addPeriodeMaster: null,
        editMaster: null,
        editPeriode: null,
        copyPeriodeModal: null,
        incompleteWarning: null,
        addPeriodePok: { linkHonor: false, linkTranslok: false, pok_item_id: null, pok_transport_item_id: null, selectedHonors: [], selectedTransloks: [], pagu_honor: 0, pagu_transport: 0 },
        pokTahun: new Date().getFullYear(),
        pokVersionId: 0,
        pokAvailableYears: [2027, new Date().getFullYear(), new Date().getFullYear() + 1],
        pokVersions: [],
        pokHonorQuery: '',
        pokHonorResults: [],
        pokHonorLoading: false,
        pokTranslokQuery: '',
        pokTranslokResults: [],
        pokTranslokLoading: false,

        async loadPokMetaAndSearch() {
            try {
                const url = @json(route('administrasi.pok.search-items'))
                    + '?tahun=' + encodeURIComponent(this.pokTahun || new Date().getFullYear())
                    + '&version_id=' + encodeURIComponent(this.pokVersionId || 0)
                    + '&q=';
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    if (Array.isArray(data.available_years) && data.available_years.length > 0) {
                        this.pokAvailableYears = data.available_years;
                    }
                    this.pokVersions = data.versions || [];
                    if (data.selected_version_id) {
                        this.pokVersionId = Number(data.selected_version_id);
                    }
                }
            } catch (e) {
                console.error('Gagal memuat metadata POK:', e);
            }
            this.refreshActivePokSearches();
        },

        refreshActivePokSearches() {
            if (this.addPeriodeMaster) {
                if (this.addPeriodePok.linkHonor) this.searchPokByCategory('honor');
                if (this.addPeriodePok.linkTranslok) this.searchPokByCategory('translok');
            }
            if (this.editPeriode) {
                if (this.editPeriode.link_pok) this.searchPokByCategory('honor');
                if (this.editPeriode.link_translok) this.searchPokByCategory('translok');
            }
        },

        async searchPokByCategory(category = 'honor') {
            const isTranslok = category === 'translok';
            const q = String(isTranslok ? this.pokTranslokQuery : this.pokHonorQuery || '').trim();
            if (q === '') {
                if (isTranslok) { this.pokTranslokResults = []; this.pokTranslokLoading = false; }
                else { this.pokHonorResults = []; this.pokHonorLoading = false; }
                return;
            }
            if (isTranslok) { this.pokTranslokLoading = true; } else { this.pokHonorLoading = true; }

            try {
                const url = @json(route('administrasi.pok.search-items'))
                    + '?tahun=' + encodeURIComponent(this.pokTahun || new Date().getFullYear())
                    + '&version_id=' + encodeURIComponent(this.pokVersionId || 0)
                    + '&category=' + encodeURIComponent(category)
                    + '&q=' + encodeURIComponent(q || '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    if (Array.isArray(data.available_years) && data.available_years.length > 0) {
                        this.pokAvailableYears = data.available_years;
                    }
                    this.pokVersions = data.versions || [];
                    if (data.selected_version_id) {
                        this.pokVersionId = Number(data.selected_version_id);
                    }
                    if (isTranslok) {
                        this.pokTranslokResults = data.items || [];
                    } else {
                        this.pokHonorResults = data.items || [];
                    }
                }
            } catch (e) {
                console.error('Gagal mencari POK:', e);
            } finally {
                if (isTranslok) { this.pokTranslokLoading = false; } else { this.pokHonorLoading = false; }
            }
        },

        isPokSelected(mode, kind, itemId) {
            const target = mode === 'add' ? this.addPeriodePok : this.editPeriode;
            if (!target) return false;
            const list = mode === 'add'
                ? (kind === 'honor' ? target.selectedHonors : target.selectedTransloks)
                : (kind === 'honor' ? target.selected_honors : target.selected_transloks);
            return Array.isArray(list) && list.some(x => Number(x.id) === Number(itemId));
        },

        addPokItem(mode, kind, item) {
            const target = mode === 'add' ? this.addPeriodePok : this.editPeriode;
            if (!target || !item) return;
            const list = mode === 'add'
                ? (kind === 'honor' ? target.selectedHonors : target.selectedTransloks)
                : (kind === 'honor' ? target.selected_honors : target.selected_transloks);
            if (list.some(x => Number(x.id) === Number(item.id))) return;

            list.push(item);
            const idKey = kind === 'honor' ? 'pok_item_id' : 'pok_transport_item_id';
            const paguKey = kind === 'honor' ? 'pagu_honor' : 'pagu_transport';
            target[idKey] = list[0]?.id || null;
            target[paguKey] = list.reduce((sum, x) => sum + Math.round(Number(x.jumlah || 0)), 0);
        },

        removePokItem(mode, kind, idx) {
            const target = mode === 'add' ? this.addPeriodePok : this.editPeriode;
            if (!target) return;
            const list = mode === 'add'
                ? (kind === 'honor' ? target.selectedHonors : target.selectedTransloks)
                : (kind === 'honor' ? target.selected_honors : target.selected_transloks);
            list.splice(idx, 1);
            const idKey = kind === 'honor' ? 'pok_item_id' : 'pok_transport_item_id';
            const paguKey = kind === 'honor' ? 'pagu_honor' : 'pagu_transport';
            target[idKey] = list[0]?.id || null;
            target[paguKey] = list.reduce((sum, x) => sum + Math.round(Number(x.jumlah || 0)), 0);
        },

        openAddPeriode(master) {
            this.addPeriodeMaster = master;
            this.addPeriodePok = { linkHonor: false, linkTranslok: false, pok_item_id: null, pok_transport_item_id: null, selectedHonors: [], selectedTransloks: [], pagu_honor: 0, pagu_transport: 0 };
            this.pokTahun = Number(master.tahun || new Date().getFullYear());
            this.pokVersionId = 0;
            this.pokHonorQuery = '';
            this.pokHonorResults = [];
            this.pokTranslokQuery = '';
            this.pokTranslokResults = [];
            this.loadPokMetaAndSearch();
        },

        openEditMaster(master) {
            this.editMaster = {
                id: master.id,
                tim_kerja_id: master.tim_kerja_id,
                nama: master.nama,
                nama_lengkap: master.nama_lengkap || '',
                tahun: master.tahun,
                deskripsi: master.deskripsi || ''
            };
        },

        openEditPeriode(per, masterNama, masterTahun = null) {
            this.editPeriode = {
                id: per.id,
                master_nama: masterNama,
                master_tahun: masterTahun || new Date().getFullYear(),
                nama_periode: per.nama_periode,
                pagu_transport: Number(per.pagu_transport || 0),
                pagu_honor: Number(per.pagu_honor || 0),
                link_pok: !!(per.pok_item_id || (per.honor_pok_items && per.honor_pok_items.length)),
                pok_item_id: per.pok_item_id || null,
                selected_honors: Array.isArray(per.honor_pok_items) ? per.honor_pok_items : (per.pok_item ? [per.pok_item] : []),
                link_translok: !!(per.pok_transport_item_id || (per.translok_pok_items && per.translok_pok_items.length)),
                pok_transport_item_id: per.pok_transport_item_id || null,
                selected_transloks: Array.isArray(per.translok_pok_items) ? per.translok_pok_items : (per.pok_transport_item ? [per.pok_transport_item] : [])
            };
            this.pokTahun = Number(this.editPeriode.master_tahun);
            this.pokVersionId = 0;
            this.pokHonorQuery = '';
            this.pokHonorResults = [];
            this.pokTranslokQuery = '';
            this.pokTranslokResults = [];
            this.loadPokMetaAndSearch();
        },

        openCopyPeriode(per, masterNama) {
            this.copyPeriodeModal = {
                id: per.id,
                master_nama: masterNama,
                source_nama: per.nama_periode,
                nama_periode: per.nama_periode + ' (Salinan)',
                copy_tahapan: true,
                copy_petugas: true
            };
        }
    };
};

document.addEventListener('DOMContentLoaded', () => {
    const updateHscrollState = (wrap) => {
        const container = wrap.querySelector('.optima-hscroll-cards');
        if (!container) return;

        const rect = container.getBoundingClientRect();
        const cards = container.querySelectorAll('.optima-hscroll-card');
        cards.forEach((card) => {
            const cRect = card.getBoundingClientRect();
            const cardW = Math.max(1, cRect.width);
            const leftOverflow = Math.max(0, rect.left - cRect.left);
            const rightOverflow = Math.max(0, cRect.right - rect.right);
            const edgeFactor = Math.max(0, Math.min(1, 1 - (Math.max(leftOverflow, rightOverflow) / (cardW * 0.85))));
            const scale = 0.88 + (0.12 * edgeFactor);
            const opacity = 0.30 + (0.70 * edgeFactor);
            card.style.transform = `scale(${scale.toFixed(3)})`;
            card.style.opacity = opacity.toFixed(3);
        });

        const maxScroll = Math.max(0, container.scrollWidth - container.clientWidth);
        const canLeft = container.scrollLeft > 4;
        const canRight = maxScroll > 4 && container.scrollLeft < (maxScroll - 4);

        const prevBtn = wrap.querySelector('.optima-hscroll-prev');
        const nextBtn = wrap.querySelector('.optima-hscroll-next');
        const fadeLeft = wrap.querySelector('.optima-hscroll-fade-left');
        const fadeRight = wrap.querySelector('.optima-hscroll-fade-right');

        if (prevBtn) {
            prevBtn.classList.toggle('hidden', !canLeft);
            prevBtn.classList.toggle('inline-flex', canLeft);
        }
        if (nextBtn) {
            nextBtn.classList.toggle('hidden', !canRight);
            nextBtn.classList.toggle('inline-flex', canRight);
        }
        if (fadeLeft) fadeLeft.style.opacity = canLeft ? '1' : '0';
        if (fadeRight) fadeRight.style.opacity = canRight ? '1' : '0';
    };

    document.querySelectorAll('.optima-hscroll-wrap').forEach((wrap) => {
        const container = wrap.querySelector('.optima-hscroll-cards');
        if (!container) return;

        updateHscrollState(wrap);

        let targetLeft = container.scrollLeft;
        let currentLeft = container.scrollLeft;
        let animId = null;
        let isDragging = false;
        let startX = 0;
        let dragStartScroll = 0;
        let velocity = 0;
        let lastX = 0;

        const animateLerp = () => {
            const diff = targetLeft - currentLeft;
            if (Math.abs(diff) < 0.5) {
                container.scrollLeft = targetLeft;
                currentLeft = targetLeft;
                updateHscrollState(wrap);
                animId = null;
                return;
            }
            currentLeft += diff * 0.16;
            container.scrollLeft = currentLeft;
            updateHscrollState(wrap);
            animId = requestAnimationFrame(animateLerp);
        };

        const scrollToTarget = (nextTarget) => {
            const maxScroll = Math.max(0, container.scrollWidth - container.clientWidth);
            targetLeft = Math.max(0, Math.min(maxScroll, nextTarget));
            if (!animId) {
                currentLeft = container.scrollLeft;
                animId = requestAnimationFrame(animateLerp);
            }
        };

        container.addEventListener('scroll', () => {
            if (!animId && !isDragging) {
                targetLeft = container.scrollLeft;
                currentLeft = container.scrollLeft;
            }
            updateHscrollState(wrap);
        }, { passive: true });

        window.addEventListener('resize', () => updateHscrollState(wrap), { passive: true });

        wrap.querySelector('.optima-hscroll-prev')?.addEventListener('click', () => {
            scrollToTarget(targetLeft - 360);
        });
        wrap.querySelector('.optima-hscroll-next')?.addEventListener('click', () => {
            scrollToTarget(targetLeft + 360);
        });

        container.addEventListener('wheel', (e) => {
            if (container.scrollWidth <= container.clientWidth) return;
            const delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
            if (delta !== 0) {
                e.preventDefault();
                scrollToTarget(targetLeft + delta * 1.15);
            }
        }, { passive: false });

        container.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return;
            isDragging = true;
            if (animId) {
                cancelAnimationFrame(animId);
                animId = null;
            }
            startX = e.pageX;
            lastX = e.pageX;
            dragStartScroll = container.scrollLeft;
            velocity = 0;
        });

        window.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            e.preventDefault();
            const dx = e.pageX - startX;
            velocity = e.pageX - lastX;
            lastX = e.pageX;
            container.scrollLeft = dragStartScroll - dx;
            targetLeft = container.scrollLeft;
            currentLeft = container.scrollLeft;
            updateHscrollState(wrap);
        });

        window.addEventListener('mouseup', () => {
            if (!isDragging) return;
            isDragging = false;
            if (Math.abs(velocity) > 1.5) {
                scrollToTarget(container.scrollLeft - velocity * 10);
            }
        });
    });
});
</script>
<style>
.optima-no-scrollbar {
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.optima-no-scrollbar::-webkit-scrollbar {
    display: none;
}
</style>
@endsection
