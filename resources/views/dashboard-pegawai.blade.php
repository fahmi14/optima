@extends('layouts.app')

@section('title', 'Dashboard Pegawai')

@section('content')
<div x-data="{
    showJenisModal: false,
    wizardStep: 1,
    wizardJenis: 'lapangan',
    wizardTanggal: '{{ now()->format('Y-m-d') }}',
    wizardSelectedIds: [],
    wizardSearch: '',
    wizardFilter: 'semua',
    selectedNamaKegiatan: '',
    recordedPerjadinUrls: @js($recordedPerjadinUrls ?? []),
    recordedPlanningDates: @js($recordedPlanningDates ?? []),
    existingEntryUrl() {
        if (!this.wizardTanggal) return null;
        if (this.wizardJenis === 'lapangan') {
            return this.recordedPerjadinUrls[this.wizardTanggal] || null;
        }
        if (this.recordedPlanningDates.includes(this.wizardTanggal)) {
            return '{{ route('planning.index') }}?tanggal=' + this.wizardTanggal;
        }
        return null;
    },
    openKerjakanModal(id = null, nama = '') {
        this.wizardStep = 1;
        this.wizardJenis = 'lapangan';
        this.wizardTanggal = '{{ now()->format('Y-m-d') }}';
        this.wizardSelectedIds = id ? [String(id)] : [];
        this.wizardSearch = '';
        this.wizardFilter = 'semua';
        this.selectedNamaKegiatan = nama;
        this.showJenisModal = true;
        this.$nextTick(() => lucide.createIcons());
    },
    toggleWizardId(idStr) {
        const idx = this.wizardSelectedIds.indexOf(idStr);
        if (idx >= 0) {
            this.wizardSelectedIds.splice(idx, 1);
        } else {
            this.wizardSelectedIds.push(idStr);
        }
    },
    submitWizard() {
        if (this.wizardSelectedIds.length === 0) return;
        const base = this.wizardJenis === 'lapangan' ? '{{ route('perjadin.index') }}' : '{{ route('planning.index') }}';
        const params = new URLSearchParams();
        params.set('tanggal', this.wizardTanggal || '{{ now()->format('Y-m-d') }}');
        params.set('from_wizard', '1');
        this.wizardSelectedIds.forEach(id => params.append('penugasan_ids[]', id));
        window.location.href = base + '?' + params.toString();
    }
}" class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Dashboard {{ auth()->user()->role === 'mitra' ? 'Mitra Statistik' : 'Pegawai' }}</h1>
            <p class="text-xs text-slate-500">Halo, <strong>{{ auth()->user()->name }}</strong> &mdash; pantau kegiatan aktif, mendatang, selesai, serta kerjakan laporan harian atau perjalanan dinas Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" @click="openKerjakanModal()" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 rounded-xl shadow-xs transition cursor-pointer">
                <i data-lucide="play-circle" class="w-4 h-4"></i>
                <span>Kerjakan Kegiatan</span>
            </button>
            <a href="{{ route('planning.kipapp.export', ['bulan' => now()->format('Y-m')]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl transition">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                <span>Export KIPAPP</span>
            </a>
        </div>
    </div>

    <!-- KPI Pribadi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Tugas Belum Selesai</span>
                <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="text-2xl font-bold text-slate-800 mt-3">{{ number_format($totalTugasAktif) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Dialokasikan kepada Anda</p>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Mendekati Deadline (H-3)</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="text-2xl font-bold text-amber-600 mt-3">{{ number_format($tugasMendekatiDeadline) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Segera jatuh tempo</p>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-slate-500">Tugas Overdue</span>
                <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
            </div>
            <p class="text-2xl font-bold text-rose-600 mt-3">{{ number_format($tugasOverdue) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Melewati batas deadline</p>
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
    </div>

    <!-- Daftar Kegiatan + Filter Periode & Status -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Daftar Kegiatan Anda</h2>
                    <p class="text-[11px] text-slate-400">Menampilkan kegiatan dalam periode sesuai filter (Tahun, Rentang Tanggal, &amp; Status)</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $baseFilterQuery = array_filter([
                            'tahun' => $tahun,
                            'tgl_mulai' => $tglMulai,
                            'tgl_selesai' => $tglSelesai,
                            'search' => $search,
                        ]);
                    @endphp
                    <a href="{{ route('dashboard', array_merge($baseFilterQuery, ['filter' => 'aktif'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'aktif' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Aktif ({{ $countAktif }})
                    </a>
                    <a href="{{ route('dashboard', array_merge($baseFilterQuery, ['filter' => 'mendatang'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'mendatang' ? 'bg-amber-600 text-white border-amber-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Mendatang ({{ $countMendatang }})
                    </a>
                    <a href="{{ route('dashboard', array_merge($baseFilterQuery, ['filter' => 'selesai'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'selesai' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Selesai ({{ $countSelesai }})
                    </a>
                    <a href="{{ route('dashboard', array_merge($baseFilterQuery, ['filter' => 'semua'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'semua' ? 'bg-slate-700 text-white border-slate-700' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Semua
                    </a>
                    <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl">
                        Transport: Rp {{ number_format($totalHakTransport, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- Filter Periode & Pencarian -->
            <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center text-xs bg-slate-50/70 p-3 rounded-2xl border border-slate-200/70">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <div class="lg:col-span-4">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama kegiatan, periode, atau kecamatan..." class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                </div>
                <div class="lg:col-span-2">
                    <select name="tahun" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $th)
                            <option value="{{ $th }}" @selected((string)$tahun === (string)$th)>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-4 flex items-center gap-1.5">
                    <input type="date" name="tgl_mulai" value="{{ $tglMulai }}" title="Periode Tanggal Awal" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                    <span class="text-slate-400 text-[11px] shrink-0">s/d</span>
                    <input type="date" name="tgl_selesai" value="{{ $tglSelesai }}" title="Periode Tanggal Akhir" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 px-3 py-2 text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 rounded-xl transition cursor-pointer">Filter</button>
                    @if($tahun || $tglMulai || $tglSelesai || $search)
                        <a href="{{ route('dashboard', ['filter' => $filter]) }}" class="px-2.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 rounded-xl transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3 px-4">Kegiatan &amp; Tahapan</th>
                        <th class="py-3 px-4">Wilayah Tugas</th>
                        <th class="py-3 px-4">Target &amp; Progres</th>
                        <th class="py-3 px-4">Informasi Deadline</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tugasAktif as $tugas)
                        @php
                            $deadline = $tugas->deadline_tugas;
                            $daysLeft = $deadline ? (int) now()->startOfDay()->diffInDays($deadline->startOfDay(), false) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $tugas->subKegiatan?->nama }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $tugas->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }}
                                    &middot; {{ $tugas->subKegiatan?->periodeKegiatan?->nama_periode }}
                                </p>
                                <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-medium rounded-md bg-slate-100 text-slate-600">
                                    {{ $tugas->subKegiatan?->periodeKegiatan?->masterKegiatan?->timKerja?->nama }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i>
                                    Kec. {{ $tugas->kecamatan?->nama ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <p class="font-semibold text-slate-700">{{ $tugas->realisasi_volume }} / {{ $tugas->target_volume }} {{ $tugas->satuan_volume }}</p>
                                <div class="flex items-center gap-2 mt-1">
                                    <div class="w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-sage-500 rounded-full" style="width: {{ $tugas->progres_persen }}%"></div>
                                    </div>
                                    <span class="text-[10px] font-semibold text-slate-500">{{ $tugas->progres_persen }}%</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($deadline)
                                    <p class="font-semibold text-slate-800">{{ $deadline->format('d M Y') }}</p>
                                    @if($daysLeft < 0)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                                            Terlambat {{ abs($daysLeft) }} hari
                                        </span>
                                    @elseif($daysLeft === 0)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            Deadline Hari Ini!
                                        </span>
                                    @elseif($daysLeft <= 3)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            H-{{ $daysLeft }} ({{ $daysLeft }} hari lagi)
                                        </span>
                                    @else
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ $daysLeft }} hari lagi
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $stClass = match($tugas->status) {
                                        'Revisi' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'Menunggu Verifikasi' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        'Berjalan' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 text-[10px] font-semibold rounded-full border {{ $stClass }}">{{ $tugas->status }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <button type="button" @click="openKerjakanModal({{ $tugas->id }}, '{{ addslashes($tugas->subKegiatan?->nama ?? '') }}')" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold bg-slate-800 text-white hover:bg-slate-900 rounded-lg transition cursor-pointer">
                                    <span>Kerjakan</span>
                                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                Tidak ada tugas yang belum selesai. Semua tugas Anda telah tuntas!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Wizard Bertahap: 1. Jenis -> 2. Tanggal -> 3. Pilih Kegiatan (>1) -->
    <div x-show="showJenisModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="showJenisModal = false" class="bg-white rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl max-h-[90vh] flex flex-col">
            <div class="flex items-start justify-between gap-2 shrink-0">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200" x-text="'Langkah ' + wizardStep + ' dari 3'"></span>
                        <h3 class="text-sm font-bold text-slate-800" x-text="wizardStep === 1 ? 'Pilih Jenis Kegiatan' : (wizardStep === 2 ? 'Pilih Tanggal Pelaksanaan' : 'Pilih Kegiatan yang Dikerjakan (Bisa > 1)')"></h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-1" x-text="selectedNamaKegiatan && wizardStep === 1 ? 'Fokus awal: ' + selectedNamaKegiatan : 'Ikuti langkah berikut sebelum mengisi rincian kegiatan.'"></p>
                </div>
                <button type="button" @click="showJenisModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <!-- Langkah 1: Pilih Kegiatan Lapangan atau Bukan -->
            <div x-show="wizardStep === 1" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="button" @click="wizardJenis = 'lapangan'" :class="wizardJenis === 'lapangan' ? 'border-sky-500 bg-sky-50 ring-2 ring-sky-200' : 'border-slate-200 bg-white hover:bg-slate-50'" class="p-4 rounded-2xl border-2 text-left transition flex flex-col gap-2 cursor-pointer">
                        <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center">
                            <i data-lucide="map-pin" class="w-5 h-5"></i>
                        </div>
                        <h4 class="text-xs font-bold text-slate-800">Kegiatan Lapangan (Perjadin)</h4>
                        <p class="text-[11px] text-slate-600 leading-relaxed">Supervisi, pengawasan, atau kunjungan lapangan dengan transport &amp; Laporan Perjalanan Dinas (PDF + min. 2 foto).</p>
                    </button>

                    <button type="button" @click="wizardJenis = 'kantor'" :class="wizardJenis === 'kantor' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-200' : 'border-slate-200 bg-white hover:bg-slate-50'" class="p-4 rounded-2xl border-2 text-left transition flex flex-col gap-2 cursor-pointer">
                        <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center">
                            <i data-lucide="laptop" class="w-5 h-5"></i>
                        </div>
                        <h4 class="text-xs font-bold text-slate-800">Kegiatan Kantor / Non-Lapangan</h4>
                        <p class="text-[11px] text-slate-600 leading-relaxed">Pemeriksaan dokumen, pengolahan, entri data, atau administrasi kantor (checklist planning &amp; upload bukti).</p>
                    </button>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showJenisModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Batal</button>
                    <button type="button" @click="wizardStep = 2" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl cursor-pointer inline-flex items-center gap-1.5">
                        <span>Lanjutkan</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>

            <!-- Langkah 2: Pilih Tanggal -->
            <div x-show="wizardStep === 2" class="space-y-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="block text-xs font-bold text-slate-700">Tanggal Pelaksanaan Kegiatan</label>
                    <input type="date" x-model="wizardTanggal" class="w-full text-sm font-semibold bg-white border border-slate-300 rounded-xl px-3.5 py-2.5">
                    <p class="text-[11px] text-slate-500">Pilih tanggal pada kalender untuk kegiatan yang akan dikerjakan.</p>
                </div>

                <div x-show="existingEntryUrl()" class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                    <p class="font-bold">Sudah Ada Entri pada Tanggal Ini</p>
                    <p class="text-[11px] text-amber-800">Dalam 1 hari tidak dapat melakukan entri baru lagi. Anda hanya dapat mengedit entri yang sudah ada.</p>
                </div>

                <div class="flex justify-between gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="wizardStep = 1" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Kembali</button>
                    <template x-if="existingEntryUrl()">
                        <a :href="existingEntryUrl()" class="px-5 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl inline-flex items-center gap-1.5">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            <span>Edit Entri Tanggal Ini</span>
                        </a>
                    </template>
                    <template x-if="!existingEntryUrl()">
                        <button type="button" @click="wizardStep = 3" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl cursor-pointer inline-flex items-center gap-1.5">
                            <span>Lanjutkan</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Langkah 3: Pilih Kegiatan (>1 dengan Checkbox) -->
            <div x-show="wizardStep === 3" class="space-y-3 overflow-hidden flex flex-col flex-1">
                <div class="flex flex-col sm:flex-row gap-2 items-stretch sm:items-center shrink-0">
                    <input type="text" x-model="wizardSearch" placeholder="Cari kegiatan atau wilayah..." class="flex-1 text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                    <div class="flex flex-wrap gap-1">
                        <button type="button" @click="wizardFilter = 'semua'" :class="wizardFilter === 'semua' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200'" class="px-2.5 py-1.5 rounded-xl border text-[11px] font-semibold cursor-pointer">Semua</button>
                        <button type="button" @click="wizardFilter = 'aktif'" :class="wizardFilter === 'aktif' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2.5 py-1.5 rounded-xl border text-[11px] font-semibold cursor-pointer">Aktif</button>
                        <button type="button" @click="wizardFilter = 'mendatang'" :class="wizardFilter === 'mendatang' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2.5 py-1.5 rounded-xl border text-[11px] font-semibold cursor-pointer">Mendatang</button>
                        <button type="button" @click="wizardFilter = 'selesai'" :class="wizardFilter === 'selesai' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200'" class="px-2.5 py-1.5 rounded-xl border text-[11px] font-semibold cursor-pointer">Selesai</button>
                    </div>
                </div>

                <div class="overflow-y-auto border border-slate-200 rounded-2xl divide-y divide-slate-100 max-h-72">
                    @foreach($wizardTasks as $wt)
                        @php
                            $wtTglMulai = $wt->subKegiatan?->periodeKegiatan?->tgl_mulai;
                            $wtKat = $wt->status === 'Selesai'
                                ? 'selesai'
                                : (($wt->status === 'Belum Mulai' || ($wtTglMulai && $wtTglMulai->gt(today()))) ? 'mendatang' : 'aktif');
                            $wtSearch = mb_strtolower(trim(($wt->subKegiatan?->nama ?? '') . ' ' . ($wt->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') . ' ' . ($wt->subKegiatan?->periodeKegiatan?->nama_periode ?? '') . ' ' . ($wt->kecamatan?->nama ?? '')));
                        @endphp
                        <label
                            x-show="(wizardFilter === 'semua' || '{{ $wtKat }}' === wizardFilter || wizardSelectedIds.includes('{{ $wt->id }}')) && (!wizardSearch.trim() || @js($wtSearch).includes(wizardSearch.toLowerCase().trim()))"
                            class="flex items-start gap-3 p-3.5 hover:bg-slate-50 cursor-pointer transition"
                            :class="wizardSelectedIds.includes('{{ $wt->id }}') ? 'bg-emerald-50/60' : ''"
                        >
                            <input type="checkbox" :checked="wizardSelectedIds.includes('{{ $wt->id }}')" @change="toggleWizardId('{{ $wt->id }}')" class="mt-0.5 w-4 h-4 rounded border-slate-300 text-emerald-600">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-slate-800">{{ $wt->subKegiatan?->nama }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $wt->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }} &middot; {{ $wt->subKegiatan?->periodeKegiatan?->nama_periode }} &middot; Kec. {{ $wt->kecamatan?->nama ?? '-' }}
                                </p>
                            </div>
                            <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-slate-100 text-slate-600 shrink-0">{{ $wt->status }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 shrink-0">
                    <button type="button" @click="wizardStep = 2" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl cursor-pointer">Kembali</button>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-semibold text-emerald-700" x-text="'Terpilih: ' + wizardSelectedIds.length + ' kegiatan'"></span>
                        <button type="button" @click="submitWizard()" :disabled="wizardSelectedIds.length === 0" :class="wizardSelectedIds.length === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-emerald-700 cursor-pointer'" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 rounded-xl inline-flex items-center gap-1.5">
                            <span>Lanjutkan &amp; Isi Kegiatan</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
