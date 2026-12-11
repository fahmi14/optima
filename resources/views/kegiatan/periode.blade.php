@extends('layouts.app')

@section('title', $periode->masterKegiatan->nama . ' - ' . $periode->nama_periode)

@section('content')
@php
    $jenisOrder = [
        'Persiapan' => 1,
        'Pelaksanaan' => 2,
        'Monev' => 3,
        'Pengolahan' => 4,
        'Diseminasi' => 5,
    ];
    $groupedSubs = $periode->subKegiatans
        ->groupBy(fn ($s) => $s->jenis_tahapan ?: 'Lainnya')
        ->sortBy(fn ($group, $jenis) => $jenisOrder[$jenis] ?? 99);
    $firstJenisTab = $groupedSubs->keys()->first() ?? '';
@endphp
<div x-data="periodePage()">
    <!-- Breadcrumb & Header -->
    <div class="reveal-on-scroll flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-6">
        <div>
            <a href="{{ route('kegiatan.index') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-slate-800 mb-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kembali ke Daftar Kegiatan</span>
            </a>
            <h1 class="text-lg font-bold text-slate-800">{{ $periode->masterKegiatan->nama }} &mdash; {{ $periode->nama_periode }}</h1>
            <p class="text-xs text-slate-500">
                {{ $periode->masterKegiatan->timKerja?->nama }}
                @if($periode->tgl_mulai && $periode->tgl_selesai)
                    &middot; {{ $periode->tgl_mulai->format('d M Y') }} s/d {{ $periode->tgl_selesai->format('d M Y') }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($otherPeriodes->isNotEmpty())
            <button @click="openClone = true" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-amber-50/70 border border-amber-200/70 text-amber-800 hover:bg-amber-100 rounded-xl cursor-pointer transition whitespace-nowrap">
                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                <span>Salin Tahapan Periode Lain</span>
            </button>
            @endif
            @if($periode->subKegiatans->isNotEmpty())
                <button @click="openImportTugas = true" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-emerald-50/70 border border-emerald-200/70 text-emerald-700 hover:bg-emerald-100 rounded-xl cursor-pointer transition whitespace-nowrap">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                    <span>Import Penugasan Massal</span>
                </button>
            @else
                <button type="button" disabled title="Input tahapan kegiatan terlebih dahulu sebelum melakukan distribusi petugas" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-slate-100 border border-slate-200 text-slate-400 rounded-xl cursor-not-allowed whitespace-nowrap">
                    <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Import Penugasan Massal</span>
                </button>
            @endif
            <button @click="openSub = true" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-slate-700 text-white border border-slate-700 hover:bg-slate-800 rounded-xl cursor-pointer transition whitespace-nowrap">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Tambah Tahapan</span>
            </button>
        </div>
    </div>

    <!-- Pagu & Serapan Honor + Translok Summary -->
    @php
        $paguTransport = (float) ($periode->pagu_transport ?? 0);
        $sisaTransport = (float) $sisaPagu;
        $persenTransport = $paguTransport > 0 ? round(($terpakaiTransport / $paguTransport) * 100, 1) : 0;
        $barTransport = min(100, max(0, $persenTransport));

        $paguHonor = (float) ($periode->pagu_honor ?? 0);
        $terpakaiHonor = (float) $periode->subKegiatans->sum(fn ($s) => $s->penugasans->sum('honor_total'));
        $sisaHonor = $paguHonor - $terpakaiHonor;
        $persenHonor = $paguHonor > 0 ? round(($terpakaiHonor / $paguHonor) * 100, 1) : 0;
        $barHonor = min(100, max(0, $persenHonor));

        $totalPaguPeriode = $paguHonor + $paguTransport;
        $propHonor = $totalPaguPeriode > 0 ? round(($paguHonor / $totalPaguPeriode) * 100, 1) : 0;
        $propTransport = $totalPaguPeriode > 0 ? round(($paguTransport / $totalPaguPeriode) * 100, 1) : 0;
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        {{-- Card Serapan Honor --}}
        <div data-reveal-delay="0" class="reveal-on-scroll bg-white border border-indigo-100 rounded-2xl p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Serapan Pagu Honor</span>
                    <p class="text-lg font-extrabold text-slate-800 mt-0.5">Rp {{ number_format($terpakaiHonor, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">/ Rp {{ number_format($paguHonor, 0, ',', '.') }}</span></p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $persenHonor > 100 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                        {{ $persenHonor }}% Terserap
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1">Proporsi Pagu: <strong class="text-slate-600">{{ $propHonor }}%</strong></p>
                </div>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 {{ $persenHonor > 100 ? 'bg-rose-500' : 'bg-indigo-500' }}" style="width: {{ $barHonor }}%"></div>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-slate-500">Sisa Pagu Honor:</span>
                <span class="font-bold {{ $sisaHonor < 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($sisaHonor, 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Card Serapan Translok --}}
        <div data-reveal-delay="60" class="reveal-on-scroll bg-white border border-amber-100 rounded-2xl p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Serapan Pagu Translok</span>
                    <p class="text-lg font-extrabold text-slate-800 mt-0.5">Rp {{ number_format($terpakaiTransport, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">/ Rp {{ number_format($paguTransport, 0, ',', '.') }}</span></p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-extrabold {{ $persenTransport > 100 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                        {{ $persenTransport }}% Terserap
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1">Proporsi Pagu: <strong class="text-slate-600">{{ $propTransport }}%</strong></p>
                </div>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 {{ $persenTransport > 100 ? 'bg-rose-500' : 'bg-amber-500' }}" style="width: {{ $barTransport }}%"></div>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-slate-500">Sisa Pagu Translok:</span>
                <span class="font-bold {{ $sisaTransport < 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($sisaTransport, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- TAMPILAN TAHAPAN KEGIATAN BERBENTUK TAB JENIS TAHAPAN -->
    @if($periode->subKegiatans->isNotEmpty())
        <div class="space-y-4">
            <!-- Tab Headers: Jenis Tahapan -->
            <div data-reveal-delay="80" class="reveal-on-scroll bg-white p-2 rounded-2xl border border-slate-200/80 shadow-2xs flex flex-wrap gap-2 items-center">
                @foreach($groupedSubs as $jenis => $items)
                    <button
                        type="button"
                        @click="setActiveJenisTab(@js($jenis))"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all duration-200 flex items-center gap-2 cursor-pointer"
                        :class="activeJenisTab === @js($jenis)
                            ? 'bg-slate-800 text-white shadow-sm scale-[1.01]'
                            : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
                    >
                        <span>{{ $jenis }}</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] transition-colors"
                            :class="activeJenisTab === @js($jenis) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                        >
                            {{ $items->count() }} tahapan
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Tab Contents: Daftar Nama Tahapan di dalam Jenis Tahapan yang Aktif -->
            @foreach($groupedSubs as $jenis => $items)
                <div x-show="activeJenisTab === @js($jenis)"
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="space-y-5">
                    @foreach($items as $sub)
                        <div x-data="{ expanded: {{ $items->count() === 1 ? 'true' : 'false' }} }" data-reveal-delay="{{ ($loop->index % 5) * 60 }}" class="reveal-on-scroll bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden transition-all duration-200 hover:shadow-sm hover:border-slate-300/80">
                    <div @click="expanded = !expanded" class="p-5 sm:p-6 bg-gradient-to-r from-slate-50/80 via-white to-sky-50/30 border-b border-slate-100 space-y-3.5 cursor-pointer select-none">
                        {{-- Baris 1: Nama Tahapan & Tombol Aksi --}}
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-500 transition-transform duration-300" :class="expanded ? 'rotate-180 bg-indigo-50 text-indigo-600' : ''">
                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                    </span>
                                    <h3 class="text-base font-bold text-slate-800 tracking-tight">{{ $sub->nama }}</h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/70">
                                        {{ $sub->penugasans->count() }} petugas
                                    </span>
                                    @if($sub->no_surat_tugas)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200/70 font-mono">
                                            ST: {{ $sub->no_surat_tugas }}
                                        </span>
                                    @else
                                        <button type="button" @click.stop="openEditSubModal({{ $sub->toJson() }}, true)"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70 hover:bg-indigo-100 transition cursor-pointer">
                                            <i data-lucide="sparkles" class="w-3 h-3"></i>
                                            <span>Generate No. ST</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div @click.stop class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('penugasan.wizard', $sub) }}"
                                   class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-slate-700 text-white border border-slate-700 hover:bg-slate-800 rounded-xl transition whitespace-nowrap cursor-pointer">
                                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                                    <span>Tambah Petugas</span>
                                </a>
                                @if($sub->penugasans->count() > 0)
                                    <a href="{{ route('penugasan.edit-massal', $sub) }}"
                                       class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 rounded-xl transition whitespace-nowrap cursor-pointer">
                                        <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
                                        <span>Edit Massal</span>
                                    </a>
                                @endif
                                <button type="button" @click="openEditSubModal({{ $sub->toJson() }})"
                                    class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold bg-indigo-50/80 text-indigo-700 border border-indigo-200/70 hover:bg-indigo-100 rounded-xl transition whitespace-nowrap cursor-pointer"
                                    title="Edit tahapan ini">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    <span>Edit</span>
                                </button>
                                <form method="POST" action="{{ route('kegiatan.sub.destroy', $sub) }}" class="inline" onsubmit="return optimaConfirm(event, 'Tahapan {{ $sub->nama }} beserta seluruh penugasan di dalamnya akan dihapus permanen. Lanjutkan?', 'Hapus Tahapan Kegiatan')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center w-9 h-9 bg-rose-50/70 text-rose-500 border border-rose-200/60 hover:text-rose-700 hover:bg-rose-100 rounded-xl transition cursor-pointer" title="Hapus tahapan ini">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- Baris 2: Info Metadata Tahapan (Rapi & Tidak Bertumpuk) --}}
                        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100 text-[11px]">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-semibold bg-violet-50 text-violet-800 border border-violet-200/70">
                                <span class="text-violet-500">PJ:</span> {{ $sub->timKerja?->nama ?? $periode->masterKegiatan?->timKerja?->nama ?? '-' }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-semibold bg-amber-50 text-amber-800 border border-amber-200/70">
                                <span class="text-amber-600">SBML:</span> {{ ucfirst($sub->kategori_sbml ?: 'pendataan') }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/60">
                                <span class="text-indigo-500">Level:</span> {{ ucfirst($sub->level_wilayah ?: 'kecamatan') }}
                            </span>
                            @if($sub->tgl_mulai_tahapan && $sub->deadline_tahapan)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium bg-slate-100/80 text-slate-700 border border-slate-200/60">
                                    <i data-lucide="calendar" class="w-3 h-3 text-slate-500"></i>
                                    <span>{{ $sub->tgl_mulai_tahapan->format('d M Y') }} – {{ $sub->deadline_tahapan->format('d M Y') }}</span>
                                </span>
                            @elseif($sub->deadline_tahapan)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium bg-slate-100/80 text-slate-700 border border-slate-200/60">
                                    <i data-lucide="calendar" class="w-3 h-3 text-slate-500"></i>
                                    <span>Deadline: {{ $sub->deadline_tahapan->format('d M Y') }}</span>
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-semibold bg-sky-50 text-sky-700 border border-sky-200/60">
                                <i data-lucide="clock" class="w-3 h-3 text-sky-500"></i>
                                <span>{{ (float) ($sub->estimasi_jam_per_satuan ?: 1) }} jam / satuan</span>
                            </span>
                            @if($sub->honor_per_satuan > 0)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                    <i data-lucide="wallet" class="w-3 h-3 text-emerald-500"></i>
                                    <span>Rp {{ number_format($sub->honor_per_satuan, 0, ',', '.') }} / satuan</span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div x-show="expanded"
                         x-cloak
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 text-[11px] font-semibold text-slate-400 uppercase bg-slate-50/40">
                                    <th class="py-3 px-4">Petugas &amp; Identitas</th>
                                    <th class="py-3 px-4">Wilayah Tugas</th>
                                    <th class="py-3 px-4">Target / Realisasi</th>
                                    <th class="py-3 px-4">Estimasi Jam &amp; Deadline</th>
                                    <th class="py-3 px-4">Pengawas (PML)</th>
                                    <th class="py-3 px-4">Transport Lokal</th>
                                    <th class="py-3 px-4">Status &amp; Bukti</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($sub->penugasans as $tugas)
                                    <tr class="hover:bg-slate-50/50 transition">
                                        <td class="py-3.5 px-4">
                                            <p class="font-bold text-slate-800">{{ $tugas->user?->name }}</p>
                                            <p class="text-[11px] text-slate-400 mt-0.5">
                                                <span class="capitalize">{{ $tugas->user?->tipe }}</span> &middot; ID: {{ $tugas->user?->nip ?: ($tugas->user?->id_sobat ?: '-') }}
                                            </p>
                                        </td>
                                        <td class="py-3.5 px-4 max-w-[200px]">
                                            @if(!empty($tugas->wilayah_tugas))
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach((array)$tugas->wilayah_tugas as $w)
                                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                            {{ $w }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-slate-600 font-medium">Kec. {{ $tugas->kecamatan?->nama ?? '-' }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <p class="font-semibold text-slate-700">{{ $tugas->realisasi_volume }} / {{ $tugas->target_volume }} {{ $tugas->satuan_volume }}</p>
                                            <div class="flex items-center gap-2 mt-1">
                                                <div class="w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                                    <div class="h-full bg-emerald-500" style="width: {{ $tugas->progres_persen }}%"></div>
                                                </div>
                                                <span class="text-[10px] text-slate-500 font-bold">{{ $tugas->progres_persen }}%</span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="block font-bold text-slate-700">{{ $tugas->durasiJam() }} Jam</span>
                                            <span class="block text-[11px] text-slate-400">{{ $tugas->deadline_tugas?->format('d/m/Y') ?? '-' }}</span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($tugas->pengawas)
                                                <span class="font-semibold text-slate-800">{{ $tugas->pengawas->name }}</span>
                                                <span class="block text-[10px] text-slate-400">{{ $tugas->pengawas->roleLabel() }}</span>
                                            @else
                                                <span class="text-slate-400 italic text-[11px]">- Mandiri -</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($tugas->alokasiTransports->isNotEmpty())
                                                @foreach($tugas->alokasiTransports as $tr)
                                                    @if($tr->tgl_tugas)
                                                        <span class="inline-block px-2 py-0.5 mb-0.5 text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-md">
                                                            {{ $tr->tgl_tugas->format('d/m') }}: Rp {{ number_format($tr->nominal, 0, ',', '.') }}
                                                        </span>
                                                    @else
                                                        <span class="inline-block px-2 py-0.5 mb-0.5 text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200 rounded-md">
                                                            Hari ke-{{ $tr->hari_ke ?? 1 }} (Menunggu Petugas)
                                                        </span>
                                                    @endif
                                                @endforeach
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold rounded-full {{ $tugas->status === 'Selesai' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700' }}">
                                                {{ $tugas->status }}
                                            </span>
                                            @if($tugas->file_bukti)
                                                <a href="{{ asset($tugas->file_bukti) }}" target="_blank" class="block text-[11px] text-sky-600 hover:underline mt-1 font-medium">Lihat Bukti</a>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                                            <!-- Tombol Edit Petugas -->
                                            <button
                                                type="button"
                                                @click="openEditModal({{ json_encode($tugas) }}, @js($sub->level_wilayah ?: 'kecamatan'))"
                                                class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition cursor-pointer"
                                                title="Edit penugasan petugas ini"
                                            >
                                                Edit
                                            </button>
                                            <button @click="verifyTask = {{ $tugas->toJson() }}" class="px-2.5 py-1 text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 rounded-lg cursor-pointer">
                                                Verifikasi
                                            </button>
                                            <form method="POST" action="{{ route('penugasan.destroy', $tugas) }}" class="inline" onsubmit="return optimaConfirm(event, 'Hapus penugasan untuk {{ $tugas->user?->name }}?', 'Hapus Penugasan')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="px-2 py-1 text-[11px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-10 px-4 text-center text-slate-400 italic">
                                            Belum ada petugas pada tahapan ini. Silakan gunakan tombol <strong class="text-slate-600">"Tambah Petugas"</strong> di atas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white border border-slate-200/80 rounded-3xl p-10 text-center text-xs text-slate-500 shadow-2xs space-y-4">
            <div class="space-y-1">
                <p class="font-bold text-slate-700 text-sm">Belum ada tahapan pada periode ini</p>
                <p class="text-slate-400">Tambahkan tahapan terlebih dahulu sebelum dapat membuka <strong>Distribusi Petugas (Wizard)</strong>.</p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                <button type="button" @click="openSub = true" class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 rounded-xl cursor-pointer shadow-2xs transition">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Tahapan</span>
                </button>
                <button type="button" disabled title="Tambahkan tahapan terlebih dahulu untuk menambah petugas"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-semibold bg-slate-100 text-slate-400 border border-slate-200 rounded-xl cursor-not-allowed">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Petugas</span>
                </button>
            </div>
        </div>
    @endif

    <!-- MODAL EDIT PENUGASAN PETUGAS (LEGA, RAPI, PASTEL) -->
    <div x-show="editTask" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6 transition-all">
        <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 space-y-6 shadow-2xl border border-slate-100 max-h-[92vh] overflow-y-auto" x-if="editTask">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Edit Penugasan</span>
                    <h3 class="text-lg font-bold text-slate-800 tracking-tight mt-1" x-text="editTask.user_name"></h3>
                </div>
                <button @click="editTask = null" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/penugasan') }}/' + editTask.id" @submit="if (!validateEditTaskWilayah()) { $event.preventDefault(); }" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Target Volume</label>
                        <input type="number" name="target_volume" x-model.number="editTask.target_volume" min="1" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Satuan Volume</label>
                        <input type="text" name="satuan_volume" x-model="editTask.satuan_volume" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Kecamatan Tugas / Domisili</label>
                    <select name="kecamatan_id" x-model="editTask.kecamatan_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                        <option value="">- Tanpa Kecamatan Khusus -</option>
                        @foreach($kecamatans as $kec)
                            <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block font-semibold text-slate-700">Daftar Wilayah Tugas <span class="text-[10px] font-normal text-indigo-600 uppercase" x-text="'(Level: ' + editTask.level_wilayah + ')'"></span></label>
                        <button
                            type="button"
                            @click="editTask.wilayah_list.push(''); editTask.wilayah_invalid.push(false);"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 text-[11px] font-bold transition cursor-pointer"
                        >
                            <span>+ Tambah Wilayah</span>
                        </button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(wItem, wIdx) in (editTask?.wilayah_list || [])" :key="wIdx">
                            <div class="relative" x-effect="searchQuery = editTask.wilayah_list[wIdx] ?? ''" x-data="{
                                searchQuery: editTask.wilayah_list[wIdx] ?? '',
                                suggestions: [],
                                isOpen: false,
                                isLoading: false,
                                debounceTimer: null,
                                fetchSuggestions() {
                                    clearTimeout(this.debounceTimer);
                                    if (!this.searchQuery || this.searchQuery.length < 1) {
                                        this.suggestions = [];
                                        this.isOpen = false;
                                        return;
                                    }
                                    this.isLoading = true;
                                    this.debounceTimer = setTimeout(() => {
                                        const url = '{{ route('api.wilayah.search') }}?level=' + encodeURIComponent(editTask.level_wilayah || 'kecamatan') + '&q=' + encodeURIComponent(this.searchQuery) + (editTask.kecamatan_id ? '&kecamatan_id=' + editTask.kecamatan_id : '');
                                        fetch(url)
                                            .then(res => res.json())
                                            .then(data => {
                                                this.suggestions = data;
                                                this.isOpen = this.suggestions.length > 0;
                                                this.isLoading = false;
                                            })
                                            .catch(() => { this.isLoading = false; });
                                    }, 250);
                                },
                                pickSuggestion(item) {
                                    this.searchQuery = item.value;
                                    editTask.wilayah_list[wIdx] = item.value;
                                    editTask.wilayah_invalid[wIdx] = false;
                                    if (item.id_kec && !editTask.kecamatan_id) {
                                        editTask.kecamatan_id = String(item.id_kec);
                                    }
                                    this.isOpen = false;
                                }
                            }">
                                <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-50/80 border border-slate-200/80">
                                    <span class="w-6 h-6 rounded-lg bg-white border border-slate-200 text-[10px] font-bold text-slate-500 flex items-center justify-center shrink-0" x-text="wIdx + 1"></span>
                                    <input
                                        type="text"
                                        name="wilayah_tugas[]"
                                        x-model="searchQuery"
                                        @input="editTask.wilayah_list[wIdx] = searchQuery; editTask.wilayah_invalid[wIdx] = searchQuery.trim() !== ''; fetchSuggestions()"
                                        @focus="fetchSuggestions()"
                                        @click.outside="isOpen = false"
                                        placeholder="Ketik untuk cari dari Master Wilayah..."
                                        :class="(editTask.wilayah_invalid && editTask.wilayah_invalid[wIdx]) ? 'border-rose-400 ring-2 ring-rose-100 bg-rose-50/30' : 'border-slate-200 bg-white'"
                                        class="flex-1 border rounded-lg px-3 py-1.5 text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-indigo-300"
                                    >
                                    <button
                                        type="button"
                                        @click="if (editTask.wilayah_list.length > 1) { editTask.wilayah_list.splice(wIdx, 1); editTask.wilayah_invalid.splice(wIdx, 1); } else { editTask.wilayah_list[0] = ''; editTask.wilayah_invalid[0] = false; }"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer shrink-0"
                                        title="Hapus baris wilayah"
                                    >
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                                <p x-show="editTask.wilayah_invalid && editTask.wilayah_invalid[wIdx]" x-cloak class="text-[10px] font-semibold text-rose-600 mt-1 pl-1">
                                    Wajib pilih dari daftar Master Wilayah (klik pilihan autocomplete).
                                </p>
                                <div x-show="isOpen" x-cloak class="absolute z-40 left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-white rounded-2xl border border-slate-200 shadow-xl py-1 text-xs divide-y divide-slate-100">
                                    <template x-for="(sug, sIdx) in suggestions" :key="sIdx">
                                        <div @click="pickSuggestion(sug)" class="px-3.5 py-2 hover:bg-indigo-50/70 cursor-pointer transition flex flex-col">
                                            <span class="font-bold text-slate-800" x-text="sug.label"></span>
                                            <span class="text-[10px] text-slate-400" x-text="sug.subtext"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                    <p class="text-[10px] text-slate-400">Isian wilayah wajib dipilih dari daftar Master Wilayah (autocomplete).</p>
                </div>

                {{-- Seksi Transport Lokal & Hari Translok (Jika Penugasan Memiliki Translok) --}}
                <div x-show="editTask.alokasi_transports && editTask.alokasi_transports.length > 0" class="p-4 rounded-2xl bg-amber-50/40 border border-amber-200/80 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Transport Lokal</span>
                            <h4 class="text-xs font-bold text-slate-800">Perbaikan Lokasi &amp; Hari Translok</h4>
                        </div>
                        <button type="button" @click="addEditTranslokDay()"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200/80 text-amber-900 border border-amber-200 text-[11px] font-bold transition cursor-pointer">
                            <span>+ Tambah Hari Translok</span>
                        </button>
                    </div>

                    {{-- Terapkan Serentak ke Semua Hari --}}
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-2.5 rounded-xl bg-white/90 border border-amber-200/60 items-end">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Tanggal Serentak</label>
                            <input type="date" x-model="editTask.bulk_translok_tgl" class="w-full border border-slate-200 rounded-lg px-2 py-1.5 text-[11px] bg-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Lokasi Kec. Serentak</label>
                            <select x-model="editTask.bulk_translok_kec_id" class="w-full border border-slate-200 rounded-lg px-2 py-1.5 text-[11px] bg-white">
                                <option value="">- Tetap masing-masing -</option>
                                @foreach($kecamatans as $kec)
                                    <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Nominal Serentak</label>
                            <input type="number" min="0" x-model="editTask.bulk_translok_nominal" placeholder="Rp" class="w-full border border-slate-200 rounded-lg px-2 py-1.5 text-[11px] bg-white">
                        </div>
                        <button type="button" @click="applyBulkEditTranslok()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-semibold transition cursor-pointer">
                            Terapkan Serentak
                        </button>
                    </div>

                    {{-- Daftar Hari Translok --}}
                    <div class="space-y-2 max-h-52 overflow-y-auto pr-1">
                        <template x-for="(tr, trIdx) in editTask.alokasi_transports" :key="'tr-' + trIdx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2.5 rounded-xl bg-white border border-amber-100">
                                <input type="hidden" :name="'translok_items[' + trIdx + '][id]'" :value="tr.id || ''">
                                <div class="sm:col-span-2 flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-800 text-white text-[10px] font-bold" x-text="'H-' + (trIdx + 1)"></span>
                                    <span class="text-[9px] font-semibold text-slate-400" x-text="tr.status_spj"></span>
                                </div>
                                <div class="sm:col-span-4">
                                    <input type="date" :name="'translok_items[' + trIdx + '][tgl_tugas]'" x-model="tr.tgl_tugas" class="w-full border border-slate-200 rounded-lg px-2 py-1.5 text-[11px] bg-white">
                                </div>
                                <div class="sm:col-span-3">
                                    <select :name="'translok_items[' + trIdx + '][kecamatan_id]'" x-model="tr.kecamatan_id" class="w-full border border-slate-200 rounded-lg px-2 py-1.5 text-[11px] bg-white">
                                        <option value="">- Pilih Kec -</option>
                                        @foreach($kecamatans as $kec)
                                            <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="number" min="0" :name="'translok_items[' + trIdx + '][nominal]'" x-model.number="tr.nominal" class="w-full border border-slate-200 rounded-lg px-2 py-1.5 text-[11px] bg-white font-semibold">
                                </div>
                                <div class="sm:col-span-1 text-right">
                                    <button type="button"
                                            x-show="editTask.alokasi_transports.length > 1 && tr.status_spj === 'Draft'"
                                            @click="editTask.alokasi_transports.splice(trIdx, 1)"
                                            class="p-1 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                            title="Hapus hari ini">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Deadline Tugas</label>
                        <input type="date" name="deadline_tugas" x-model="editTask.deadline_tugas" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Status Penugasan</label>
                        <select name="status" x-model="editTask.status" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none focus:ring-1 focus:ring-slate-400 font-semibold">
                            <option value="Belum Mulai">Belum Mulai</option>
                            <option value="Berjalan">Berjalan</option>
                            <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                            <option value="Selesai">Selesai</option>
                            <option value="Revisi">Revisi</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="editTask = null" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Tahapan (Sub-Kegiatan) -->
    <div x-show="editSub" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6 transition-all">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto" x-if="editSub">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Edit Tahapan</span>
                    <h3 class="text-lg font-bold text-slate-800 tracking-tight mt-1" x-text="editSub.nama"></h3>
                </div>
                <button @click="editSub = null" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/sub') }}/' + editSub.id" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Tahapan</label>
                    <input type="text" name="nama" x-model="editSub.nama" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold focus:outline-none focus:ring-1 focus:ring-slate-400">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block font-semibold text-slate-700">Nomor Surat Tugas <span class="text-slate-400 font-normal">(Opsional / Boleh Kosong)</span></label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" x-show="editSub.has_saved_st && !editSub.edit_no_st" @click="editSub.edit_no_st = true"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/80 text-[11px] font-bold transition cursor-pointer">
                                Edit No. ST
                            </button>
                            <button type="button" x-show="!editSub.has_saved_st || editSub.edit_no_st" @click="openStGenerator('edit')"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/70 text-[11px] font-bold transition cursor-pointer">
                                <i data-lucide="sparkles" class="w-3 h-3"></i>
                                <span>Bantu Generate No. ST</span>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="st_tanggal_surat" :value="stGen.tanggal">
                    <input type="hidden" name="st_kode_arsip" :value="stGen.kode_arsip">
                    <input type="text" name="no_surat_tugas" x-model="editSub.no_surat_tugas"
                        :readonly="editSub.has_saved_st && !editSub.edit_no_st"
                        :class="(editSub.has_saved_st && !editSub.edit_no_st) ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white'"
                        placeholder="Contoh: B-001/33070/KP.200/2026" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-mono focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <div x-show="stGen.open && stGen.mode === 'edit'" x-cloak class="mt-2 p-3 rounded-2xl bg-indigo-50/60 border border-indigo-200/80 space-y-2.5 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Tanggal Surat</label>
                                <input type="date" x-model="stGen.tanggal" class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white text-xs">
                            </div>
                            <div class="relative">
                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Kode Arsip</label>
                                <input type="text" x-model="stGen.kode_arsip" @input.debounce.250ms="searchStKodeArsip()" @focus="searchStKodeArsip()" @click.outside="stGen.showKodeList = false"
                                    placeholder="KP.200 / KP.650" class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white text-xs font-mono">
                                <div x-show="stGen.showKodeList && stGen.kodeResults.length > 0" x-cloak class="absolute z-50 left-0 right-0 mt-1 max-h-40 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg divide-y divide-slate-100 text-[11px]">
                                    <template x-for="item in stGen.kodeResults" :key="item.kode">
                                        <button type="button" @mousedown.prevent="stGen.kode_arsip = item.kode; stGen.showKodeList = false;" class="w-full text-left px-2.5 py-1.5 hover:bg-indigo-50 flex items-center justify-between gap-2 cursor-pointer">
                                            <span class="font-mono font-bold text-indigo-700" x-text="item.kode"></span>
                                            <span class="text-slate-500 truncate" x-text="item.uraian"></span>
                                        </button>
                                    </template>
                                </div>
                                <div class="flex gap-1.5 mt-1">
                                    <button type="button" @click="stGen.kode_arsip = 'KP.200'" :class="stGen.kode_arsip === 'KP.200' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2 py-0.5 rounded-lg border text-[10px] font-bold cursor-pointer">KP.200 (Mitra)</button>
                                    <button type="button" @click="stGen.kode_arsip = 'KP.650'" :class="stGen.kode_arsip === 'KP.650' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2 py-0.5 rounded-lg border text-[10px] font-bold cursor-pointer">KP.650 (Organik)</button>
                                </div>
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-500">Nomor baru dicatat ke menu No Surat setelah Anda klik Simpan Perubahan.</p>
                        <p x-show="stGen.error" x-cloak class="text-[11px] font-semibold text-rose-600" x-text="stGen.error"></p>
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="stGen.open = false" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 text-[11px] font-semibold cursor-pointer">Tutup</button>
                            <button type="button" @click="generateNoSuratTugas('edit')" :disabled="stGen.loading" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                                <span x-text="stGen.loading ? 'Memproses...' : 'Generate Preview'"></span>
                            </button>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tim Penanggung Jawab Tahapan</label>
                    <select name="tim_kerja_id" x-model="editSub.tim_kerja_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                        @foreach($timKerjas as $tim)
                            <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Jenis Tahapan</label>
                        <select name="jenis_tahapan" x-model="editSub.jenis_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none">
                            <option value="Persiapan">Persiapan</option>
                            <option value="Pelaksanaan">Pelaksanaan</option>
                            <option value="Monev">Monev</option>
                            <option value="Pengolahan">Pengolahan</option>
                            <option value="Diseminasi">Diseminasi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Kategori SBML</label>
                        <select name="kategori_sbml" x-model="editSub.kategori_sbml" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none font-semibold">
                            <option value="pendataan">Pendataan</option>
                            <option value="pengawasan">Pengawasan</option>
                            <option value="pengolahan">Pengolahan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Level Wilayah</label>
                        <select name="level_wilayah" x-model="editSub.level_wilayah" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none">
                            <option value="kecamatan">Kecamatan</option>
                            <option value="desa">Desa</option>
                            <option value="sls">SLS (RT/RW)</option>
                            <option value="sub_sls">Sub-SLS</option>
                            <option value="nks">NKS</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Estimasi Jam / Satuan</label>
                        <input type="number" step="any" name="estimasi_jam_per_satuan" x-model.number="editSub.estimasi_jam_per_satuan" min="0.0001" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Honor / Satuan (Rp)</label>
                        <input type="number" name="honor_per_satuan" x-model.number="editSub.honor_per_satuan" min="0" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-bold">
                    </div>
                </div>
                @if($periodeHonorPokItems->isNotEmpty() || $periodeTranslokPokItems->isNotEmpty())
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @if($periodeHonorPokItems->isNotEmpty())
                    <div>
                        <label class="block text-[11px] font-bold text-emerald-800 mb-1">Sumber POK Honor (dari Periode)</label>
                        <select name="pok_item_id" x-model="editSub.pok_item_id" @change="onSelectEditSubPokHonor()" data-native-select class="w-full border border-emerald-200 rounded-xl px-3 py-2 bg-white text-xs font-semibold">
                            <option value="">-- Pilih POK Honor --</option>
                            @foreach($periodeHonorPokItems as $hPok)
                                <option value="{{ $hPok->id }}" data-harga="{{ (int) round((float) $hPok->harga_satuan) }}">{{ $hPok->uraian }} (Rp {{ number_format((float) $hPok->harga_satuan, 0, ',', '.') }}/{{ $hPok->satuan }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    @if($periodeTranslokPokItems->isNotEmpty())
                    <div>
                        <label class="block text-[11px] font-bold text-amber-800 mb-1">Sumber POK Translok (dari Periode)</label>
                        <select name="pok_transport_item_id" x-model="editSub.pok_transport_item_id" data-native-select class="w-full border border-amber-200 rounded-xl px-3 py-2 bg-white text-xs font-semibold">
                            <option value="">-- Pilih POK Translok --</option>
                            @foreach($periodeTranslokPokItems as $tPok)
                                <option value="{{ $tPok->id }}">{{ $tPok->uraian }} (Pagu Rp {{ number_format((float) $tPok->jumlah, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                </div>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Mulai Tahapan</label>
                        <input type="date" name="tgl_mulai_tahapan" x-model="editSub.tgl_mulai_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Selesai (Deadline)</label>
                        <input type="date" name="deadline_tahapan" x-model="editSub.deadline_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="editSub = null" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Sub-Kegiatan -->
    <div x-show="openSub" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6 transition-all">
        <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Tahapan Baru</span>
                    <h3 class="text-lg font-bold text-slate-800 tracking-tight mt-1">Tambah Tahapan</h3>
                </div>
                <button @click="openSub = false" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('kegiatan.sub.store', $periode) }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Tahapan</label>
                    <input type="text" name="nama" x-model="newSubNama" required placeholder="Contoh: Pencacahan Lapangan / Pengolahan Dokumen" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block font-semibold text-slate-700">Nomor Surat Tugas <span class="text-slate-400 font-normal">(Opsional / Boleh Kosong)</span></label>
                        <button type="button" @click="openStGenerator('create')"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/70 text-[11px] font-bold transition cursor-pointer">
                            <i data-lucide="sparkles" class="w-3 h-3"></i>
                            <span>Bantu Generate No. ST</span>
                        </button>
                    </div>
                    <input type="hidden" name="st_tanggal_surat" :value="stGen.tanggal">
                    <input type="hidden" name="st_kode_arsip" :value="stGen.kode_arsip">
                    <input type="text" name="no_surat_tugas" x-model="newSubNoSurat" placeholder="Contoh: B-001/33070/KP.200/2026" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400 font-mono">
                    <div x-show="stGen.open && stGen.mode === 'create'" x-cloak class="mt-2 p-3 rounded-2xl bg-indigo-50/60 border border-indigo-200/80 space-y-2.5 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Tanggal Surat</label>
                                <input type="date" x-model="stGen.tanggal" class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white text-xs">
                            </div>
                            <div class="relative">
                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Kode Arsip</label>
                                <input type="text" x-model="stGen.kode_arsip" @input.debounce.250ms="searchStKodeArsip()" @focus="searchStKodeArsip()" @click.outside="stGen.showKodeList = false"
                                    placeholder="KP.200 / KP.650" class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white text-xs font-mono">
                                <div x-show="stGen.showKodeList && stGen.kodeResults.length > 0" x-cloak class="absolute z-50 left-0 right-0 mt-1 max-h-40 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg divide-y divide-slate-100 text-[11px]">
                                    <template x-for="item in stGen.kodeResults" :key="item.kode">
                                        <button type="button" @mousedown.prevent="stGen.kode_arsip = item.kode; stGen.showKodeList = false;" class="w-full text-left px-2.5 py-1.5 hover:bg-indigo-50 flex items-center justify-between gap-2 cursor-pointer">
                                            <span class="font-mono font-bold text-indigo-700" x-text="item.kode"></span>
                                            <span class="text-slate-500 truncate" x-text="item.uraian"></span>
                                        </button>
                                    </template>
                                </div>
                                <div class="flex gap-1.5 mt-1">
                                    <button type="button" @click="stGen.kode_arsip = 'KP.200'" :class="stGen.kode_arsip === 'KP.200' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2 py-0.5 rounded-lg border text-[10px] font-bold cursor-pointer">KP.200 (Mitra)</button>
                                    <button type="button" @click="stGen.kode_arsip = 'KP.650'" :class="stGen.kode_arsip === 'KP.650' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2 py-0.5 rounded-lg border text-[10px] font-bold cursor-pointer">KP.650 (Organik)</button>
                                </div>
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-500">Nomor baru dicatat ke menu No Surat setelah Anda klik Tambah Tahapan.</p>
                        <p x-show="stGen.error" x-cloak class="text-[11px] font-semibold text-rose-600" x-text="stGen.error"></p>
                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="stGen.open = false" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 text-[11px] font-semibold cursor-pointer">Tutup</button>
                            <button type="button" @click="generateNoSuratTugas('create')" :disabled="stGen.loading" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                                <span x-text="stGen.loading ? 'Memproses...' : 'Generate Preview'"></span>
                            </button>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tim Penanggung Jawab Tahapan <span class="text-slate-400 font-normal">(Bisa didelegasikan ke tim lain)</span></label>
                    <select name="tim_kerja_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                        @foreach($timKerjas as $tim)
                            <option value="{{ $tim->id }}" {{ $tim->id === $periode->masterKegiatan?->tim_kerja_id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Jenis Tahapan</label>
                        <select name="jenis_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                            <option value="Persiapan">Persiapan</option>
                            <option value="Pelaksanaan" selected>Pelaksanaan</option>
                            <option value="Monev">Monev</option>
                            <option value="Pengolahan">Pengolahan</option>
                            <option value="Diseminasi">Diseminasi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Kategori SBML</label>
                        <select name="kategori_sbml" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400 font-semibold">
                            <option value="pendataan">Pendataan</option>
                            <option value="pengawasan">Pengawasan</option>
                            <option value="pengolahan">Pengolahan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Level Wilayah</label>
                        <select name="level_wilayah" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                            <option value="kecamatan">Kecamatan</option>
                            <option value="desa">Desa</option>
                            <option value="sls">SLS (RT/RW)</option>
                            <option value="sub_sls">Sub-SLS</option>
                            <option value="nks">NKS</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Estimasi Jam / Satuan</label>
                        <input type="number" step="any" name="estimasi_jam_per_satuan" value="7" min="0.0001" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400 font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Honor / Satuan (Rp)</label>
                        <input type="number" name="honor_per_satuan" x-model.number="newSubHonorPerSatuan" min="0" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                    </div>
                </div>
                @if($periodeHonorPokItems->isNotEmpty() || $periodeTranslokPokItems->isNotEmpty())
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @if($periodeHonorPokItems->isNotEmpty())
                    <div>
                        <label class="block text-[11px] font-bold text-emerald-800 mb-1">Sumber POK Honor (dari Periode)</label>
                        <select name="pok_item_id" x-model="newSubPokHonorId" @change="onSelectNewSubPokHonor()" data-native-select class="w-full border border-emerald-200 rounded-xl px-3 py-2 bg-white text-xs font-semibold">
                            <option value="">-- Pilih POK Honor --</option>
                            @foreach($periodeHonorPokItems as $hPok)
                                <option value="{{ $hPok->id }}" data-harga="{{ (int) round((float) $hPok->harga_satuan) }}">{{ $hPok->uraian }} (Rp {{ number_format((float) $hPok->harga_satuan, 0, ',', '.') }}/{{ $hPok->satuan }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    @if($periodeTranslokPokItems->isNotEmpty())
                    <div>
                        <label class="block text-[11px] font-bold text-amber-800 mb-1">Sumber POK Translok (dari Periode)</label>
                        <select name="pok_transport_item_id" x-model="newSubPokTranslokId" data-native-select class="w-full border border-amber-200 rounded-xl px-3 py-2 bg-white text-xs font-semibold">
                            <option value="">-- Pilih POK Translok --</option>
                            @foreach($periodeTranslokPokItems as $tPok)
                                <option value="{{ $tPok->id }}">{{ $tPok->uraian }} (Pagu Rp {{ number_format((float) $tPok->jumlah, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                </div>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Mulai Tahapan</label>
                        <input type="date" name="tgl_mulai_tahapan" value="{{ $periode->tgl_mulai?->format('Y-m-d') ?? '' }}" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Selesai (Deadline)</label>
                        <input type="date" name="deadline_tahapan" value="{{ $periode->tgl_selesai?->format('Y-m-d') ?? '' }}" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="openSub = false" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer">Simpan Tahapan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Salin Tahapan Periode Lain -->
    @if($otherPeriodes->isNotEmpty())
    <div x-show="openClone" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6 transition-all">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 space-y-6 shadow-2xl border border-slate-100">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-amber-50 text-amber-800 border border-amber-100">Salin Otomatis</span>
                    <h3 class="text-lg font-bold text-slate-800 tracking-tight mt-1">Salin Struktur Tahapan</h3>
                </div>
                <button @click="openClone = false" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('kegiatan.sub.clone', $periode) }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Pilih Periode Sumber</label>
                    <select name="source_periode_id" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400">
                        @foreach($otherPeriodes as $op)
                            <option value="{{ $op->id }}">{{ $op->nama_periode }} ({{ $op->subKegiatans->count() }} tahapan)</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="openClone = false" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer">Salin Tahapan</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Modal Verifikasi Tugas -->
    <div x-show="verifyTask" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4 sm:p-6 transition-all">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-6 shadow-2xl border border-slate-100" x-if="verifyTask">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-100">Verifikasi</span>
                    <h3 class="text-lg font-bold text-slate-800 tracking-tight mt-1">Verifikasi Hasil Tugas</h3>
                </div>
                <button @click="verifyTask = null" class="text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" :action="'{{ url('/penugasan') }}/' + verifyTask.id + '/verify'" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Keputusan Verifikasi</label>
                    <select name="status" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400 font-semibold">
                        <option value="Selesai">Selesai (Disetujui)</option>
                        <option value="Revisi">Revisi (Perlu Perbaikan)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Catatan Ketua Tim</label>
                    <textarea name="catatan" rows="3" placeholder="Tambahkan catatan hasil pemeriksaan tugas..." class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/60 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"></textarea>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="verifyTask = null" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer">Simpan Verifikasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Import Penugasan Massal (Lega, Pastel, Drag & Drop) -->
    <div x-show="openImportTugas" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div x-show="openImportTugas"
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
             class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col">
            {{-- Header Modal --}}
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/90 via-indigo-50/50 to-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-700 border border-emerald-200/80 flex items-center justify-center shrink-0">
                        <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-emerald-100/80 text-emerald-700">Import Excel</span>
                        <h3 class="text-sm font-bold text-slate-800 mt-0.5">Import Penugasan Massal</h3>
                    </div>
                </div>
                <button type="button" @click="openImportTugas = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('penugasan.import', $periode) }}" enctype="multipart/form-data"
                  @submit="isUploading = true"
                  class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                @csrf
                <input type="hidden" name="sub_kegiatan_id" :value="importSubId">
                <input type="hidden" name="level_wilayah" :value="importLevelWilayah">

                {{-- Langkah 1: Pilih Tahapan & Master Wilayah + Download --}}
                <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-200/70 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700">Langkah 1</span>
                            <p class="text-xs font-bold text-slate-800">Pilih Tahapan, Wilayah &amp; Unduh Template</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tahapan Tujuan</label>
                            <select x-model="importSubId"
                                    @change="if (subLevelMap[importSubId]) importLevelWilayah = subLevelMap[importSubId]"
                                    class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold text-slate-800 focus:outline-none">
                                @foreach($periode->subKegiatans as $sOpt)
                                    <option value="{{ $sOpt->id }}">{{ $sOpt->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Level Master Wilayah</label>
                            <select x-model="importLevelWilayah"
                                    class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-semibold text-indigo-800 focus:outline-none">
                                <option value="kecamatan">Kecamatan</option>
                                <option value="desa">Desa / Kelurahan</option>
                                <option value="sls">SLS</option>
                                <option value="sub_sls">Sub-SLS</option>
                                <option value="nks">NKS</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pt-1">
                        <p class="text-[11px] text-slate-500">
                            Sudah termasuk sheet <span class="font-semibold text-indigo-700">Master_Wilayah</span>, <span class="font-semibold text-sky-700">Info_Mitra</span>, &amp; <span class="font-semibold text-emerald-700">Info_Pegawai</span>.
                        </p>
                        <a :href="'{{ route('penugasan.template') }}?periode_id={{ $periode->id }}&sub_id=' + encodeURIComponent(importSubId) + '&level=' + encodeURIComponent(importLevelWilayah)"
                           class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-100/70 border border-sky-200 rounded-xl shadow-2xs transition-all duration-200 hover:-translate-y-0.5">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Download Template (<span class="uppercase" x-text="importLevelWilayah.replace('_', '-')"></span>)</span>
                        </a>
                    </div>
                </div>

                {{-- Langkah 2: Drag & Drop Upload Zone --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Langkah 2</span>
                        <label for="input-excel-penugasan" class="text-xs font-bold text-slate-800">Pilih atau Tarik File Excel ke Sini</label>
                    </div>

                    <label for="input-excel-penugasan"
                        @dragover.prevent="dragOver = true"
                        @dragleave.prevent="dragOver = false"
                        @drop.prevent="
                            dragOver = false;
                            if ($event.dataTransfer.files.length) {
                                $refs.tugasFileInput.files = $event.dataTransfer.files;
                                handleFile($event.dataTransfer.files[0]);
                            }
                        "
                        class="block rounded-2xl border-2 border-dashed p-6 text-center cursor-pointer transition-all duration-200"
                        :class="dragOver ? 'border-emerald-400 bg-emerald-50/70 scale-[1.01]' : (selectedFileName ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/60 hover:border-sky-300 hover:bg-sky-50/30')">
                        <input id="input-excel-penugasan" x-ref="tugasFileInput" type="file" name="file" accept=".xlsx,.csv,.xls" required class="hidden"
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
                    <button type="button" @click="openImportTugas = false"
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
                        <span x-text="isUploading ? 'Mengimpor Penugasan...' : 'Upload & Proses Excel'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.periodePage = function () {
    return {
        openSub: false,
        openClone: false,
        openImportTugas: false,
        assignSub: null,
        dapatTransport: false,
        verifyTask: null,
        editTask: null,
        editSub: null,
        activeJenisTab: (() => {
            const available = @json($groupedSubs->keys()->values()->all());
            const saved = localStorage.getItem('optima_periode_tab_{{ $periode->id }}');
            if (saved && available.includes(saved)) return saved;
            return @js($firstJenisTab);
        })(),
        setActiveJenisTab(jenis) {
            this.activeJenisTab = jenis;
            localStorage.setItem('optima_periode_tab_{{ $periode->id }}', jenis);
        },
        importSubId: @js((string) ($periode->subKegiatans->first()?->id ?? '')),
        importLevelWilayah: @js($periode->subKegiatans->first()?->level_wilayah ?: 'kecamatan'),
        subLevelMap: @json($periode->subKegiatans->pluck('level_wilayah', 'id')),
        newSubNama: '',
        newSubNoSurat: '',
        newSubHonorPerSatuan: {{ (int) round((float) ($periode->pokItem?->harga_satuan ?? 0)) }},
        newSubPokHonorId: '{{ $periodeHonorPokItems->first()?->id ?? '' }}',
        newSubPokTranslokId: '{{ $periodeTranslokPokItems->first()?->id ?? '' }}',
        periodeHonorPokMap: @js($periodeHonorPokItems->mapWithKeys(fn ($p) => [$p->id => (int) round((float) $p->harga_satuan)])),
        stGen: {
            open: false,
            mode: 'edit',
            tanggal: @js($periode->tgl_mulai?->format('Y-m-d') ?? now()->format('Y-m-d')),
            kode_arsip: 'KP.200',
            showKodeList: false,
            kodeResults: [],
            loading: false,
            error: '',
        },

        async searchStKodeArsip() {
            const q = String(this.stGen.kode_arsip || '').trim();
            try {
                const res = await fetch(@json(route('administrasi.no-surat.kode-arsip')) + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                this.stGen.kodeResults = Array.isArray(json) ? json : (json.items || []);
                this.stGen.showKodeList = this.stGen.kodeResults.length > 0;
            } catch (e) {
                this.stGen.kodeResults = [];
            }
        },

        openStGenerator(mode) {
            this.stGen.mode = mode;
            this.stGen.error = '';
            if (mode === 'edit' && this.editSub && this.editSub.tgl_mulai_tahapan) {
                this.stGen.tanggal = this.editSub.tgl_mulai_tahapan;
            }
            this.stGen.open = !this.stGen.open;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },

        async generateNoSuratTugas(mode) {
            this.stGen.loading = true;
            this.stGen.error = '';
            const masterNama = @js($periode->masterKegiatan->nama);
            const subNama = mode === 'edit' ? (this.editSub?.nama || '') : (this.newSubNama || 'Tahapan Baru');
            const payload = {
                tanggal_surat: this.stGen.tanggal,
                kode_arsip: this.stGen.kode_arsip || 'KP.200',
                perihal: `${masterNama} - ${subNama}`.trim(),
                tim_kerja_id: mode === 'edit' ? (this.editSub?.tim_kerja_id || @js($periode->masterKegiatan->tim_kerja_id)) : @js($periode->masterKegiatan->tim_kerja_id),
                sub_kegiatan_id: mode === 'edit' ? (this.editSub?.id || null) : null,
                preview_only: true,
            };

            try {
                const res = await fetch('{{ route('administrasi.no-surat.quick-generate') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.ok) {
                    this.stGen.error = json.message || 'Gagal membuat nomor surat tugas.';
                } else {
                    if (mode === 'edit' && this.editSub) {
                        this.editSub.no_surat_tugas = json.nomor_lengkap;
                    } else {
                        this.newSubNoSurat = json.nomor_lengkap;
                    }
                    this.stGen.open = false;
                }
            } catch (e) {
                this.stGen.error = 'Terjadi kesalahan koneksi saat generate nomor surat.';
            } finally {
                this.stGen.loading = false;
            }
        },

        onSelectNewSubPokHonor() {
            const id = String(this.newSubPokHonorId || '');
            if (id && this.periodeHonorPokMap[id] !== undefined) {
                this.newSubHonorPerSatuan = Number(this.periodeHonorPokMap[id]);
            }
        },
        onSelectEditSubPokHonor() {
            if (!this.editSub) return;
            const id = String(this.editSub.pok_item_id || '');
            if (id && this.periodeHonorPokMap[id] !== undefined) {
                this.editSub.honor_per_satuan = Number(this.periodeHonorPokMap[id]);
            }
        },
        openEditSubModal(sub, autoOpenStGen = false) {
            this.editSub = {
                id: sub.id,
                tim_kerja_id: sub.tim_kerja_id || @js($periode->masterKegiatan->tim_kerja_id),
                nama: sub.nama || '',
                no_surat_tugas: sub.no_surat_tugas || '',
                has_saved_st: Boolean(sub.no_surat_tugas && String(sub.no_surat_tugas).trim() !== ''),
                edit_no_st: false,
                jenis_tahapan: sub.jenis_tahapan || 'Lapangan',
                kategori_sbml: sub.kategori_sbml || 'pendataan',
                level_wilayah: sub.level_wilayah || 'kecamatan',
                estimasi_jam_per_satuan: Number(sub.estimasi_jam_per_satuan || 1),
                honor_per_satuan: Number(sub.honor_per_satuan || 0),
                pok_item_id: sub.pok_item_id ? String(sub.pok_item_id) : '',
                pok_transport_item_id: sub.pok_transport_item_id ? String(sub.pok_transport_item_id) : '',
                tgl_mulai_tahapan: sub.tgl_mulai_tahapan ? String(sub.tgl_mulai_tahapan).substring(0, 10) : '',
                deadline_tahapan: sub.deadline_tahapan ? String(sub.deadline_tahapan).substring(0, 10) : ''
            };
            this.stGen.open = false;
            if (autoOpenStGen) {
                this.openStGenerator('edit');
            }
        },

        openEditModal(task, subLevel = 'kecamatan') {
            const joined = Array.isArray(task.wilayah_tugas)
                ? task.wilayah_tugas.join(', ')
                : (task.wilayah_tugas || '');
            const splitItems = joined.trim() !== ''
                ? joined.split(/,\s*(?![^()]*\))/).map(s => s.trim()).filter(Boolean)
                : [];
            const wList = splitItems.length > 0 ? splitItems : [''];
            const transloks = Array.isArray(task.alokasi_transports)
                ? [...task.alokasi_transports]
                    .sort((a, b) => Number(a.hari_ke || 0) - Number(b.hari_ke || 0))
                    .map((a, idx) => ({
                        id: a.id || null,
                        hari_ke: a.hari_ke || (idx + 1),
                        tgl_tugas: a.tgl_tugas ? String(a.tgl_tugas).substring(0, 10) : '',
                        kecamatan_id: a.kecamatan_id ? String(a.kecamatan_id) : (task.kecamatan_id ? String(task.kecamatan_id) : ''),
                        nominal: Number(a.nominal || 0),
                        status_spj: a.status_spj || 'Draft',
                    }))
                : [];
            this.editTask = {
                id: task.id,
                user_name: task.user ? task.user.name : '-',
                level_wilayah: subLevel || task.level_wilayah || 'kecamatan',
                kecamatan_id: task.kecamatan_id ? String(task.kecamatan_id) : '',
                target_volume: task.target_volume || 1,
                satuan_volume: task.satuan_volume || 'Dokumen',
                deadline_tugas: task.deadline_tugas ? String(task.deadline_tugas).substring(0, 10) : '',
                status: task.status || 'Belum Mulai',
                wilayah_list: wList,
                wilayah_invalid: wList.map(() => false),
                alokasi_transports: transloks,
                bulk_translok_kec_id: '',
                bulk_translok_tgl: '',
                bulk_translok_nominal: '',
            };
        },

        addEditTranslokDay() {
            if (!this.editTask) return;
            const list = this.editTask.alokasi_transports;
            const last = list.length > 0 ? list[list.length - 1] : null;
            list.push({
                id: null,
                hari_ke: list.length + 1,
                tgl_tugas: '',
                kecamatan_id: last?.kecamatan_id || this.editTask.kecamatan_id || '',
                nominal: last ? Number(last.nominal || 0) : 0,
                status_spj: 'Draft',
            });
        },

        applyBulkEditTranslok() {
            if (!this.editTask) return;
            const kec = this.editTask.bulk_translok_kec_id;
            const tgl = this.editTask.bulk_translok_tgl;
            const nom = this.editTask.bulk_translok_nominal;
            this.editTask.alokasi_transports.forEach(row => {
                if (kec !== '') row.kecamatan_id = String(kec);
                if (tgl !== '') row.tgl_tugas = tgl;
                if (nom !== '' && nom !== null) row.nominal = Number(nom);
            });
        },

        validateEditTaskWilayah() {
            if (!this.editTask) return true;
            if (this.editTask.wilayah_invalid && this.editTask.wilayah_invalid.some(Boolean)) {
                optimaAlert('Wilayah tugas wajib dipilih dari daftar Master Wilayah (klik pilihan autocomplete yang muncul).', 'Wilayah Tugas Belum Dipilih', 'warning');
                return false;
            }
            return true;
        }
    };
};
</script>
@endpush
