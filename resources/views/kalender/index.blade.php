@extends('layouts.app')

@section('title', 'Kalender Pekerjaan')

@section('content')
<div x-data="{
    selectedEvent: null,
    selectedDay: null,
    activeTahapanIndex: 0,
    selectedPetugasIndex: null,
    selectedTranslokIdx: null,

    openDayModal(day) {
        if ((!day.events || day.events.length === 0) && (!day.translok_logs || day.translok_logs.length === 0)) return;
        this.selectedDay = day;
        this.selectedTranslokIdx = null;
    },

    openKegiatanDetail(ev) {
        this.selectedEvent = ev;
        this.activeTahapanIndex = 0;
        this.selectedPetugasIndex = null;
        this.selectedDay = null;
    }
}" class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Kalender Pekerjaan</h1>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                @if($isManager)
                    Menampilkan rentang jadwal kegiatan hingga tanggal deadline. Klik kegiatan atau tanggal untuk melihat detail tahapan &amp; petugas.
                @else
                    Jadwal penugasan dan kegiatan kerja Anda sendiri berdasarkan rentang pelaksanaan.
                @endif
            </p>
        </div>
    </div>

    <!-- Banner Info Kuota Kerja Bulanan & SBML -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gradient-to-br from-slate-50 to-white border border-slate-200/80 rounded-2xl p-5 shadow-2xs flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Hari Kerja Bulan Ini</span>
                <p class="text-xl font-bold text-slate-800">{{ $infoBulan['hari_kerja'] }} <span class="text-xs font-normal text-slate-500">Hari</span></p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-600 font-bold text-xs flex items-center justify-center shadow-2xs">HK</div>
        </div>

        <div class="bg-gradient-to-br from-sky-50/50 to-white border border-sky-100 rounded-2xl p-5 shadow-2xs flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-[11px] font-bold text-sky-700/70 uppercase tracking-wider">Standar Kuota Jam Kerja</span>
                <p class="text-xl font-bold text-sky-800">{{ $infoBulan['kuota_jam'] }} <span class="text-xs font-normal text-sky-600">Jam ({{ $infoBulan['hari_kerja'] }} &times; 8 jam)</span></p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-sky-100/70 text-sky-700 flex items-center justify-center shadow-2xs">
                <i data-lucide="clock" class="w-5 h-5"></i>
            </div>
        </div>

        <div class="bg-gradient-to-br from-emerald-50/50 to-white border border-emerald-100 rounded-2xl p-5 shadow-2xs flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-[11px] font-bold text-emerald-700/70 uppercase tracking-wider">Batas SBML Mitra</span>
                <p class="text-xl font-bold text-emerald-800">Rp {{ number_format($infoBulan['sbml'], 0, ',', '.') }} <span class="text-xs font-normal text-emerald-600">/ bln</span></p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-100/70 text-emerald-700 flex items-center justify-center shadow-2xs">
                <i data-lucide="wallet" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- Filter Bar (Tanpa Input Bulan, Tetap Pertahankan Bulan & Zoom) -->
    <x-filter-toggle :active="request()->anyFilled(['tim_kerja_id', 'user_id', 'kecamatan_id', 'jenis_tahapan', 'status'])" mb="mb-0">
        <form method="GET" action="{{ route('kalender.index') }}" class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-2xs flex flex-wrap items-center gap-3">
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            <input type="hidden" name="zoom" value="{{ $zoom }}">

            @if($isManager)
                <select name="tim_kerja_id" class="text-xs bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 transition focus:outline-none">
                    <option value="">Semua Tim Kerja</option>
                    @foreach($timKerjas as $tim)
                        <option value="{{ $tim->id }}" {{ request('tim_kerja_id') == $tim->id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                    @endforeach
                </select>

                <select name="user_id" class="text-xs bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 transition focus:outline-none">
                    <option value="">Semua Petugas</option>
                    @foreach($usersList as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ ucfirst($u->tipe) }})</option>
                    @endforeach
                </select>

                <select name="kecamatan_id" class="text-xs bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 transition focus:outline-none">
                    <option value="">Semua Kecamatan</option>
                    @foreach($kecamatans as $kec)
                        <option value="{{ $kec->id }}" {{ request('kecamatan_id') == $kec->id ? 'selected' : '' }}>Kec. {{ $kec->nama }}</option>
                    @endforeach
                </select>
            @endif

            <select name="jenis_tahapan" class="text-xs bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 transition focus:outline-none">
                <option value="">Semua Jenis Tahapan</option>
                @foreach(['Persiapan', 'Pelaksanaan', 'Monev', 'Pengolahan', 'Diseminasi'] as $j)
                    <option value="{{ $j }}" {{ request('jenis_tahapan') === $j ? 'selected' : '' }}>{{ $j }}</option>
                @endforeach
            </select>

            <select name="status" class="text-xs bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 transition focus:outline-none">
                <option value="">Semua Status</option>
                @foreach(['Belum Mulai', 'Berjalan', 'Menunggu Verifikasi', 'Revisi', 'Selesai'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>

            <button type="submit" class="px-5 py-2.5 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer transition shadow-2xs">Filter</button>
            <a href="{{ route('kalender.index', ['bulan' => $bulan, 'zoom' => $zoom]) }}" class="px-3 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition">Reset</a>
        </form>
    </x-filter-toggle>

    <!-- LEGENDA KEGIATAN (NAMA KEGIATAN (TAHAPAN KEGIATAN)) -->
    @if(!empty($legends))
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-2xs flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Legenda:</span>
            @foreach($legends as $leg)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold border {{ $leg['bg'] }} {{ $leg['border'] }} {{ $leg['text'] }}">
                    <span class="w-2.5 h-2.5 rounded-full {{ $leg['dot'] }}"></span>
                    <span>{{ $leg['label'] }}</span>
                </span>
            @endforeach
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 ml-auto">
                <span>★ Akhir Rentang = Deadline</span>
            </span>
        </div>
    @endif

    <!-- TOOLBAR NAVIGASI BULAN & ZOOM DI ATAS KALENDER -->
    @php
        $zoomIdx = array_search($zoom, $zoomOptions);
        $zoomInVal = $zoomIdx > 0 ? $zoomOptions[$zoomIdx - 1] : null;
        $zoomOutVal = $zoomIdx !== false && $zoomIdx < count($zoomOptions) - 1 ? $zoomOptions[$zoomIdx + 1] : null;
    @endphp
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white border border-slate-200/80 rounded-2xl p-3 shadow-2xs">
        <!-- Navigasi Prev / Judul Bulan / Next -->
        <div class="flex items-center gap-1.5">
            <a href="{{ route('kalender.index', array_merge(request()->query(), ['bulan' => $prevBulan])) }}" class="p-2 bg-slate-50 hover:bg-slate-100 border border-slate-200/70 rounded-xl text-slate-600 transition" title="Bulan Sebelumnya">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <span class="px-4 py-1.5 text-xs sm:text-sm font-bold text-slate-800 min-w-[180px] text-center tracking-wide">
                {{ $headerTitle }}
            </span>
            <a href="{{ route('kalender.index', array_merge(request()->query(), ['bulan' => $nextBulan])) }}" class="p-2 bg-slate-50 hover:bg-slate-100 border border-slate-200/70 rounded-xl text-slate-600 transition" title="Bulan Berikutnya">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>

        <!-- Kontrol Zoom In / Zoom Out (1, 2, 4, 9, 12 Bulan) -->
        <div class="flex flex-wrap items-center gap-1 bg-slate-50 p-1 rounded-xl border border-slate-200/70">
            <a
                href="{{ $zoomInVal ? route('kalender.index', array_merge(request()->query(), ['zoom' => $zoomInVal])) : '#' }}"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $zoomInVal ? 'text-slate-700 hover:bg-white hover:shadow-2xs' : 'text-slate-300 pointer-events-none' }}"
                title="Zoom In"
            >
                <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i>
                <span class="hidden md:inline">Zoom In</span>
            </a>
            @foreach($zoomOptions as $zOpt)
                <a
                    href="{{ route('kalender.index', array_merge(request()->query(), ['zoom' => $zOpt])) }}"
                    class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition {{ $zoom === $zOpt ? 'bg-slate-800 text-white shadow-2xs' : 'text-slate-500 hover:bg-white hover:text-slate-800' }}"
                >
                    {{ $zOpt }} Bln
                </a>
            @endforeach
            <a
                href="{{ $zoomOutVal ? route('kalender.index', array_merge(request()->query(), ['zoom' => $zoomOutVal])) : '#' }}"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $zoomOutVal ? 'text-slate-700 hover:bg-white hover:shadow-2xs' : 'text-slate-300 pointer-events-none' }}"
                title="Zoom Out"
            >
                <i data-lucide="zoom-out" class="w-3.5 h-3.5"></i>
                <span class="hidden md:inline">Zoom Out</span>
            </a>
        </div>
    </div>

    <!-- CALENDAR GRID MULTI-ZOOM (1, 2, 4, 9, 12 BULAN) -->
    @php
        $gridColsClass = match($zoom) {
            2 => 'grid-cols-1 xl:grid-cols-2 gap-5',
            4 => 'grid-cols-1 md:grid-cols-2 gap-4',
            9 => 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4',
            12 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4',
            default => 'grid-cols-1 gap-6',
        };
    @endphp

    <div class="grid {{ $gridColsClass }}">
        @foreach($months as $monthObj)
            <div class="bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden flex flex-col">
                <!-- Judul Bulan -->
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-800 tracking-wide">{{ $monthObj['title'] }}</h2>
                    <span class="text-[10px] font-semibold text-slate-400 uppercase">{{ $zoom === 1 ? 'Tampilan Penuh' : 'Ringkas' }}</span>
                </div>

                @if($zoom <= 2)
                    <!-- MODE 1 ATAU 2 BULAN (DETAIL PENUH) -->
                    <div class="overflow-x-auto">
                        <div class="{{ $zoom === 1 ? 'min-w-[850px]' : 'min-w-[560px]' }}">
                            <div class="grid grid-cols-7 bg-slate-50/60 border-b border-slate-100 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <div class="py-3">Sen</div>
                                <div class="py-3">Sel</div>
                                <div class="py-3">Rab</div>
                                <div class="py-3">Kam</div>
                                <div class="py-3">Jum</div>
                                <div class="py-3 text-amber-600/90">Sab</div>
                                <div class="py-3 text-rose-600/90">Min</div>
                            </div>

                            <div class="grid grid-cols-7 divide-x divide-y divide-slate-100">
                                @foreach($monthObj['days'] as $day)
                                    @php
                                        $evCount = count($day['events']);
                                        $okCount = count($day['translok_logs'] ?? []);
                                        $hasAny = ($evCount + $okCount) > 0;
                                        $hasDeadline = collect($day['events'])->contains('is_deadline', true);
                                        $isHoliday = !empty($day['is_holiday']);
                                        $holName = $day['holiday_name'] ?? null;
                                        $dayBg = $day['in_month']
                                            ? ($holName ? 'bg-rose-50/70' : ($isHoliday ? 'bg-rose-50/35' : 'bg-white'))
                                            : 'bg-slate-50/40 text-slate-300';
                                    @endphp
                                    <button
                                        type="button"
                                        @if($hasAny) @click="openDayModal({{ json_encode($day) }})" @endif
                                        title="{{ $holName ? $holName : ($isHoliday ? 'Akhir Pekan' : '') }}"
                                        class="{{ $zoom === 1 ? 'min-h-[115px] p-2.5' : 'min-h-[95px] p-2' }} flex flex-col justify-between text-left transition {{ $dayBg }} {{ $day['in_month'] && $hasAny ? 'hover:bg-indigo-50/40 cursor-pointer' : '' }}"
                                    >
                                        <div class="flex items-center justify-between w-full gap-1">
                                            <span class="text-xs font-bold {{ $day['is_today'] ? 'w-6 h-6 rounded-full bg-slate-800 text-white flex items-center justify-center shadow-xs' : ($day['in_month'] ? ($isHoliday ? 'text-rose-600' : 'text-slate-700') : 'text-slate-400') }}">
                                                {{ $day['day'] }}
                                            </span>
                                            @if($holName && $day['in_month'])
                                                <span class="px-1.5 py-0.5 rounded-md text-[9px] font-bold bg-rose-100 text-rose-700 border border-rose-200/70 truncate max-w-[95px]">
                                                    {{ $holName }}
                                                </span>
                                            @elseif($hasDeadline)
                                                <span class="text-[10px] font-extrabold text-rose-600" title="Deadline Akhir Rentang">★</span>
                                            @endif
                                        </div>

                                        @if($hasAny)
                                            <div class="flex flex-wrap gap-1.5 mt-2">
                                                @if($evCount > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-xl text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200/80 shadow-2xs">
                                                        <span>{{ $evCount }} Kegiatan</span>
                                                    </span>
                                                @endif
                                                @if($okCount > 0)
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200/80 shadow-2xs">
                                                        <span>{{ $okCount }} OK</span>
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <!-- MODE ZOOM OUT (4, 9, 12 BULAN - MINI KALENDER PASTEL RAPI) -->
                    <div class="p-3 flex-1">
                        <div class="grid grid-cols-7 text-center text-[10px] font-bold text-slate-400 uppercase pb-1.5 border-b border-slate-100">
                            <div>S</div><div>S</div><div>R</div><div>K</div><div>J</div>
                            <div class="text-amber-500">S</div><div class="text-rose-500">M</div>
                        </div>
                        <div class="grid grid-cols-7 gap-1 pt-1.5">
                            @foreach($monthObj['days'] as $day)
                                @php
                                    $evCount = count($day['events']);
                                    $okCount = count($day['translok_logs'] ?? []);
                                    $hasAny = ($evCount + $okCount) > 0;
                                    $hasDeadline = collect($day['events'])->contains('is_deadline', true);
                                    $isHoliday = !empty($day['is_holiday']);
                                    $holName = $day['holiday_name'] ?? null;
                                @endphp
                                <button
                                    type="button"
                                    @if($hasAny) @click="openDayModal({{ json_encode($day) }})" @endif
                                    class="min-h-[48px] p-1 rounded-xl border text-left flex flex-col justify-between transition {{ $day['in_month'] ? ($holName ? 'bg-rose-50/80 border-rose-200/70' : ($isHoliday ? 'bg-rose-50/40 border-transparent' : ($hasAny ? 'bg-slate-50/70 border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/40 cursor-pointer' : 'bg-white border-transparent'))) : 'opacity-30 border-transparent' }}"
                                    title="{{ trim(($holName ? $holName . ' — ' : '') . ($hasAny ? $day['formatted_date'] . ' (' . $evCount . ' kegiatan, ' . $okCount . ' OK)' : $day['formatted_date'])) }}"
                                >
                                    <div class="flex items-center justify-between w-full">
                                        <span class="text-[10px] font-bold leading-none {{ $day['is_today'] ? 'px-1.5 py-0.5 rounded-full bg-slate-800 text-white' : ($isHoliday ? 'text-rose-600' : 'text-slate-700') }}">
                                            {{ $day['day'] }}
                                        </span>
                                        @if($hasDeadline)
                                            <span class="text-[8px] font-bold text-rose-500">★</span>
                                        @endif
                                    </div>
                                    @if($hasAny)
                                        <div class="flex flex-wrap gap-0.5 mt-1">
                                            @if($evCount > 0)
                                                <span class="px-1 py-0.5 rounded text-[8px] font-bold bg-indigo-100 text-indigo-800 leading-none">{{ $evCount }}</span>
                                            @endif
                                            @if($okCount > 0)
                                                <span class="px-1 py-0.5 rounded text-[8px] font-bold bg-emerald-100 text-emerald-800 leading-none">{{ $okCount }} OK</span>
                                            @endif
                                        </div>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- MODAL DAFTAR KEGIATAN & TRANSLOK OK PADA TANGGAL -->
    <div x-show="selectedDay" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 space-y-5 shadow-2xl border border-slate-100 max-h-[90vh] flex flex-col" x-if="selectedDay">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="text-[10px] font-bold text-indigo-600 uppercase">Agenda Tanggal</span>
                    <h3 class="text-base font-bold text-slate-800" x-text="selectedDay.formatted_date"></h3>
                </div>
                <button @click="selectedDay = null" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-xl cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <div class="flex-1 overflow-y-auto space-y-5 pr-1">
                <!-- Daftar Kegiatan Berlangsung -->
                <div x-show="(selectedDay.events || []).length > 0" class="space-y-2">
                    <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Kegiatan yang Sedang Berlangsung</h4>
                    <template x-for="(ev, idx) in (selectedDay.events || [])" :key="idx">
                        <button
                            type="button"
                            @click="openKegiatanDetail(ev)"
                            class="w-full text-left p-3.5 rounded-2xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 transition flex items-center justify-between gap-3 cursor-pointer"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-3 h-3 rounded-full shrink-0" :class="ev.style.dot"></span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate" x-text="ev.nama_kegiatan"></p>
                                    <p class="text-[10px] text-slate-400" x-text="ev.tim_kerja + ' • Rentang: ' + ev.rentang"></p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-bold shrink-0" x-text="ev.total_petugas + ' Petugas'"></span>
                        </button>
                    </template>
                </div>

                <!-- Daftar Translok Terisi (OK) -->
                <div x-show="(selectedDay.translok_logs || []).length > 0" class="space-y-2">
                    <h4 class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Alokasi Translok Terisi (<span x-text="(selectedDay.translok_logs || []).length"></span> OK)</span>
                    </h4>
                    <template x-for="(tr, tIdx) in (selectedDay.translok_logs || [])" :key="tr.id || tIdx">
                        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/30 overflow-hidden">
                            <button
                                type="button"
                                @click="selectedTranslokIdx = (selectedTranslokIdx === tIdx ? null : tIdx)"
                                class="w-full text-left p-3.5 hover:bg-emerald-50/60 transition flex items-center justify-between gap-3 cursor-pointer"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate" x-text="tr.nama"></p>
                                    <p class="text-[11px] text-emerald-800 font-semibold truncate mt-0.5">
                                        Tujuan: <span x-text="tr.tujuan"></span>
                                    </p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">OK</span>
                                    <p class="text-[10px] text-slate-500 mt-0.5" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(tr.nominal || 0)"></p>
                                </div>
                            </button>
                            <div x-show="selectedTranslokIdx === tIdx" x-cloak class="px-3.5 pb-3.5 pt-2 border-t border-emerald-200/60 bg-white/80 text-[11px] space-y-1 text-slate-600">
                                <p>Kegiatan: <strong class="text-slate-800" x-text="tr.kegiatan + ' (' + tr.tahapan + ')'"></strong></p>
                                <p>Asal &rarr; Tujuan: <strong class="text-slate-800" x-text="tr.asal + ' → ' + tr.tujuan"></strong></p>
                                <p>Wilayah Tugas: <strong class="text-slate-800" x-text="tr.wilayah_tugas"></strong></p>
                                <p>Status SPJ: <span class="font-bold text-emerald-700" x-text="tr.status_spj"></span></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Dialog Detail Kegiatan, Tahapan, & Daftar Petugas (Modern, Pastel, Lega) -->
    <div x-show="selectedEvent" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6 transition-all">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 space-y-6 shadow-2xl max-h-[92vh] flex flex-col border border-slate-100" x-if="selectedEvent">
            <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
                <div class="space-y-1">
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100/70">
                        Detail Kegiatan
                    </span>
                    <h3 class="text-xl font-bold text-slate-800 tracking-tight" x-text="selectedEvent.nama_kegiatan"></h3>
                    <p class="text-xs text-slate-500 flex flex-wrap items-center gap-2 pt-0.5">
                        <span x-text="selectedEvent.tim_kerja"></span> &bull;
                        <span>Tanggal: <strong class="text-slate-700" x-text="selectedEvent.tanggal"></strong></span> &bull;
                        <span>Rentang: <strong class="text-indigo-700" x-text="selectedEvent.rentang"></strong></span>
                    </p>
                </div>
                <button @click="selectedEvent = null" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-widest">Pilih Tahapan (Sebelum Deadline):</label>
                <select
                    x-model.number="activeTahapanIndex"
                    @change="selectedPetugasIndex = null"
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-800 bg-slate-50/80 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-300"
                >
                    <template x-for="(thp, tIdx) in (selectedEvent.tahapans || [])" :key="tIdx">
                        <option :value="tIdx" x-text="thp.nama_tahapan + ' (' + (thp.petugas || []).length + ' Petugas)'"></option>
                    </template>
                </select>
            </div>

            <div class="flex-1 overflow-y-auto space-y-4 pr-1" x-data="{ currentTahapan() { return (selectedEvent.tahapans || [])[activeTahapanIndex] || {} } }">
                <div class="p-4 bg-slate-50/80 rounded-2xl border border-slate-200/70 text-xs flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-800 text-sm" x-text="currentTahapan().nama_tahapan"></span>
                            <span class="text-slate-500 text-[11px] px-2 py-0.5 rounded-md bg-white border border-slate-200/60" x-text="currentTahapan().jenis"></span>
                        </div>
                        <p class="text-[11px] text-slate-400">Periode: <span class="font-medium text-slate-600" x-text="currentTahapan().periode"></span></p>
                    </div>
                    <div class="text-right bg-white px-3.5 py-2 rounded-xl border border-slate-200/60 shadow-2xs">
                        <span class="text-[10px] font-medium text-slate-400 block uppercase tracking-wider">Estimasi Waktu</span>
                        <p class="font-bold text-slate-800 text-xs"><span x-text="currentTahapan().estimasi_jam_satuan"></span> Jam / Satuan</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center justify-between">
                        <span>Daftar Petugas (<span x-text="(currentTahapan().petugas || []).length"></span>)</span>
                        <span class="text-[11px] font-normal text-slate-400">Indikator Jam Kerja, Honor &amp; Translok</span>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(pet, pIdx) in (currentTahapan().petugas || [])" :key="pIdx">
                            <div class="rounded-2xl border border-slate-200/80 bg-white hover:border-indigo-300 transition text-xs shadow-2xs overflow-hidden">
                                <button
                                    type="button"
                                    @click="selectedPetugasIndex = (selectedPetugasIndex === pIdx ? null : pIdx)"
                                    class="w-full p-4 text-left flex items-center justify-between gap-3 cursor-pointer hover:bg-slate-50/50 transition"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="pet.tipe === 'mitra' ? 'bg-emerald-500' : 'bg-sky-500'"></span>
                                        <span class="text-sm font-bold text-slate-800 truncate" x-text="pet.nama"></span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md font-semibold capitalize tracking-wide shrink-0" :class="pet.tipe === 'mitra' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200'" x-text="pet.tipe"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-700" x-text="pet.status"></span>
                                        <span class="text-[10px] font-semibold text-indigo-600" x-text="selectedPetugasIndex === pIdx ? 'Tutup Detail ▲' : 'Detail Alokasi ▼'"></span>
                                    </div>
                                </button>

                                <div x-show="selectedPetugasIndex === pIdx" x-cloak class="px-4 pb-4 pt-3 border-t border-slate-100 bg-slate-50/40 space-y-3">
                                    <div class="space-y-1 text-[11px] text-slate-600">
                                        <p>Alokasi Wilayah Tugas: <strong class="text-slate-800" x-text="pet.kecamatan"></strong></p>
                                        <template x-if="pet.target">
                                            <p>Target &amp; Realisasi: <strong class="text-slate-800" x-text="pet.target"></strong></p>
                                        </template>
                                        <template x-if="pet.pengawas_nama">
                                            <p class="text-indigo-700 font-semibold">Pengawas (PML): <span x-text="pet.pengawas_nama"></span></p>
                                        </template>
                                        <p class="text-slate-500" x-text="pet.info"></p>
                                    </div>

                                    <template x-if="pet.workload">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                                            <div class="p-3 rounded-xl bg-white border border-slate-100 space-y-1.5">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-500 font-medium">Beban Jam Kerja:</span>
                                                    <span class="font-bold" :class="pet.workload.is_jam_aman ? 'text-emerald-700' : 'text-rose-600'">
                                                        <span x-text="pet.workload.total_jam"></span> / <span x-text="pet.workload.kuota_jam"></span> Jam
                                                    </span>
                                                </div>
                                                <div class="w-full h-2 bg-slate-200/70 rounded-full overflow-hidden">
                                                    <div class="h-full rounded-full transition-all" :class="pet.workload.is_jam_aman ? (pet.workload.persentase_jam > 80 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500'" :style="'width: ' + Math.min(100, Number(pet.workload.persentase_jam || 0)) + '%'"></div>
                                                </div>
                                                <div class="flex justify-between items-center text-[10px] text-slate-400">
                                                    <span>Status: <strong :class="pet.workload.is_jam_aman ? 'text-slate-700' : 'text-rose-600'" x-text="pet.workload.is_jam_aman ? 'Aman (≤ Kuota)' : 'Overload Jam'"></strong></span>
                                                    <span class="font-semibold text-slate-600" x-text="(pet.workload.persentase_jam || 0) + '%'"></span>
                                                </div>
                                            </div>

                                            <div class="p-3 rounded-xl bg-white border border-slate-100 space-y-1.5">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-500 font-medium">Honor Bulan Ini:</span>
                                                    <span class="font-bold" :class="pet.workload.is_honor_aman ? 'text-emerald-700' : 'text-rose-600'">
                                                        Rp <span x-text="new Intl.NumberFormat('id-ID').format(pet.workload.total_honor || 0)"></span>
                                                    </span>
                                                </div>
                                                <div class="w-full h-2 bg-slate-200/70 rounded-full overflow-hidden">
                                                    <div class="h-full rounded-full transition-all duration-300" :class="pet.workload.is_honor_aman ? ((pet.workload.persentase_honor || 0) > 80 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500'" :style="'width: ' + Math.min(100, Number(pet.workload.persentase_honor || 0)) + '%'"></div>
                                                </div>
                                                <div class="flex justify-between items-center text-[10px] text-slate-400">
                                                    <span>SBML: Rp <span x-text="new Intl.NumberFormat('id-ID').format(pet.workload.sbml || 0)"></span></span>
                                                    <span class="font-bold" :class="pet.workload.is_honor_aman ? 'text-emerald-600' : 'text-rose-600'" x-text="(pet.workload.persentase_honor || 0) + '%'"></span>
                                                </div>
                                            </div>

                                            <div class="sm:col-span-2 p-3 rounded-xl bg-sky-50/50 border border-sky-100 space-y-1.5">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-sky-800 font-medium">Translok Bulan Ini:</span>
                                                    <span class="font-bold text-sky-900">
                                                        Rp <span x-text="new Intl.NumberFormat('id-ID').format(pet.workload.total_translok || 0)"></span>
                                                    </span>
                                                </div>
                                                <div class="w-full h-2 bg-sky-100 rounded-full overflow-hidden">
                                                    <div class="h-full bg-sky-500 rounded-full transition-all duration-300" :style="'width: ' + Math.min(100, Number(pet.workload.persentase_translok || 0)) + '%'"></div>
                                                </div>
                                                <div class="flex justify-between items-center text-[10px] text-sky-700/70">
                                                    <span>Akumulasi SPJ Turun Lapangan</span>
                                                    <span class="font-bold text-sky-800" x-text="(pet.workload.persentase_translok || 0) + '% dari acuan'"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-slate-100">
                <button type="button" @click="selectedEvent = null" class="px-5 py-2.5 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer transition shadow-2xs">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
