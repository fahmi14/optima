@extends('layouts.app')

@section('title', $editRencana ? 'Edit Rencana Kegiatan' : 'Wizard Rencana Kegiatan')

@section('breadcrumbs')
    <a href="{{ route('rencana-kegiatan.index', ['tahun' => $tahun]) }}" class="hover:text-slate-800 transition">Rencana Kegiatan</a>
    <span class="mx-2 text-slate-300">/</span>
    <span class="text-slate-700">{{ $editRencana ? 'Edit Rencana' : 'Wizard Tambah Rencana' }}</span>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<style>
    @keyframes fadeSlideUp {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes softPop {
        0% { transform: scale(1); }
        45% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    .anim-pop {
        animation: softPop 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .wizard-dt tbody tr {
        animation: fadeSlideUp 0.24s ease-out both;
        transition: background-color 0.2s ease, transform 0.18s ease;
    }
    .wizard-dt tbody tr.row-selected-mitra {
        background-color: rgba(236, 253, 245, 0.72) !important;
    }
    .wizard-dt tbody tr.row-selected-organik {
        background-color: rgba(238, 242, 255, 0.72) !important;
    }
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
        margin-bottom: 1rem !important;
        font-size: 0.75rem;
        color: #64748b;
    }
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        margin-top: 1rem !important;
        font-size: 0.75rem;
        color: #64748b;
    }
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e2e8f0;
        border-radius: 0.85rem;
        padding: 0.48rem 0.85rem;
        font-size: 0.75rem;
        background-color: #f8fafc;
        color: #334155;
        outline: none;
        transition: all 0.2s ease;
    }
    .dataTables_wrapper .dataTables_filter input {
        min-width: 240px;
    }
    .dataTables_wrapper .dataTables_length select:focus,
    .dataTables_wrapper .dataTables_filter input:focus {
        background-color: #ffffff;
        border-color: #7dd3fc;
        box-shadow: 0 0 0 3px rgba(186, 230, 253, 0.35);
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 0.75rem !important;
        padding: 0.3rem 0.7rem !important;
        border: 1px solid transparent !important;
        font-size: 0.75rem !important;
        color: #475569 !important;
        transition: all 0.18s ease !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #e0f2fe !important;
        color: #0369a1 !important;
        border-color: #bae6fd !important;
        font-weight: 700 !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button:hover:not(.current):not(.disabled) {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #e2e8f0 !important;
    }
    table.dataTable.no-footer { border-bottom: 1px solid #f1f5f9; }
    table.dataTable thead th { border-bottom: 1px solid #e2e8f0 !important; }
</style>
@endpush

@section('content')
@php
    $isEdit = (bool) $editRencana;
    $initialMitraIds = $editRencana
        ? $editRencana->users->where('tipe', 'mitra')->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
        : collect(old('mitra_ids', []))->map(fn ($id) => (int) $id)->unique()->values()->all();

    $initialOrganikIds = $editRencana
        ? $editRencana->users->where('tipe', 'organik')->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
        : collect(old('organik_ids', []))->map(fn ($id) => (int) $id)->unique()->values()->all();

    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

<div class="w-full mx-auto space-y-7"
     x-data="rencanaWizard({
        isEdit: @js($isEdit),
        copySources: @js($copySources),
        initialStep: @js($isEdit || $errors->any() ? 2 : 1),
        initialNama: @js(old('nama_kegiatan', $editRencana?->nama_kegiatan ?? '')),
        initialNamaLengkap: @js(old('nama_lengkap', $editRencana?->nama_lengkap ?? '')),
        initialTahun: @js((int) old('tahun', $editRencana?->tahun ?? $tahun)),
        initialBulanMulai: @js((int) old('bulan_mulai', $editRencana?->bulan_mulai ?? 1)),
        initialBulanSelesai: @js((int) old('bulan_selesai', $editRencana?->bulan_selesai ?? 1)),
        defaultTimKerjaId: @js($defaultTimKerjaId ? (string) $defaultTimKerjaId : ''),
        initialTimKerjaId: @js((string) old('tim_kerja_id', $editRencana?->tim_kerja_id ?? $defaultTimKerjaId ?? '')),
        initialMitraIds: @js($initialMitraIds),
        initialOrganikIds: @js($initialOrganikIds),
        months: @js($months)
     })">

    {{-- Stepper Header --}}
    <div class="bg-gradient-to-r from-white via-sky-50/40 to-emerald-50/40 rounded-3xl border border-slate-200/80 shadow-2xs p-6 lg:p-7">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-2xl bg-sky-100/80 text-sky-700 border border-sky-200/70 flex items-center justify-center shadow-2xs">
                    <i data-lucide="wand-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-slate-800 tracking-tight">
                        {{ $isEdit ? 'Edit Rencana Kegiatan' : 'Wizard Rencana Kegiatan' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $isEdit ? 'Perbarui nama kegiatan, rentang bulan, atau daftar petugas terlibat.' : 'Pilih tambah baru atau salin kegiatan, lalu tentukan rentang bulan dan alokasi petugas.' }}
                    </p>
                </div>
            </div>

            @if(!$isEdit)
                <div class="flex items-center gap-2.5 text-xs font-semibold">
                    <button type="button" @click="step = 1"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl border transition-all duration-200 cursor-pointer"
                        :class="step === 1 ? 'bg-slate-800 text-white border-slate-800 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                        <span class="w-5 h-5 rounded-full text-[11px] flex items-center justify-center"
                              :class="step === 1 ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">1</span>
                        <span>Metode</span>
                    </button>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300"></i>
                    <button type="button" @click="lanjutStep2()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl border transition-all duration-200 cursor-pointer"
                        :class="step === 2 ? 'bg-slate-800 text-white border-slate-800 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                        <span class="w-5 h-5 rounded-full text-[11px] flex items-center justify-center"
                              :class="step === 2 ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">2</span>
                        <span>Detail &amp; Alokasi Petugas</span>
                    </button>
                </div>
            @endif
        </div>
    </div>

    {{-- Step 1: Tambah Baru vs Salin Kegiatan --}}
    @if(!$isEdit)
    <div x-show="step === 1"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <button type="button" @click="pilihTambahBaru()"
                class="text-left bg-white rounded-3xl border-2 p-7 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                :class="mode === 'baru' ? 'border-sky-300 bg-sky-50/40 ring-4 ring-sky-100/70' : 'border-slate-200/80 hover:border-sky-200'">
                <div class="flex items-start justify-between gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-sky-100/80 text-sky-700 border border-sky-200/70 flex items-center justify-center shrink-0">
                        <i data-lucide="file-plus-2" class="w-5 h-5"></i>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-sky-50 text-sky-700 border border-sky-200/70"
                          x-text="mode === 'baru' ? 'Dipilih' : 'Mulai Baru'">
                    </span>
                </div>
                <h2 class="mt-5 text-base font-bold text-slate-800">Tambah Baru (Manual)</h2>
                <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">
                    Buat rencana kegiatan baru dari awal dengan mengisi nama kegiatan, rentang bulan pelaksanaan, serta memilih mitra dan organik yang terlibat.
                </p>
            </button>

            <button type="button" @click="pilihModeSalin()"
                class="text-left bg-white rounded-3xl border-2 p-7 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                :class="mode === 'salin' ? 'border-emerald-300 bg-emerald-50/40 ring-4 ring-emerald-100/70' : 'border-slate-200/80 hover:border-emerald-200'">
                <div class="flex items-start justify-between gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100/80 text-emerald-700 border border-emerald-200/70 flex items-center justify-center shrink-0">
                        <i data-lucide="copy" class="w-5 h-5"></i>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200/70"
                          x-text="mode === 'salin' ? 'Dipilih' : 'Dari Template / Riwayat'">
                    </span>
                </div>
                <h2 class="mt-5 text-base font-bold text-slate-800">Salin Kegiatan</h2>
                <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">
                    Salin nama kegiatan, rentang bulan, dan daftar petugas dari rencana kegiatan sebelumnya atau Master Kegiatan yang sudah tersedia.
                </p>
            </button>
        </div>

        {{-- Daftar Salin Kegiatan --}}
        <div x-show="mode === 'salin'"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-7 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Pilih Kegiatan yang Akan Disalin</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih salah satu kegiatan lalu klik tombol <strong>Selanjutnya</strong> di bawah.</p>
                </div>
                <div class="relative w-full sm:w-80">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" x-model="searchCopy" placeholder="Cari nama kegiatan..."
                        class="w-full pl-9 pr-4 py-2.5 text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-300 transition">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 max-h-96 overflow-y-auto pr-1">
                <template x-for="src in filteredCopySources()" :key="src.key">
                    <button type="button" @click="terapkanSalinan(src)"
                        class="text-left p-4 rounded-2xl border-2 transition-all duration-200 group cursor-pointer"
                        :class="selectedCopyKey === src.key ? 'border-emerald-400 bg-emerald-50/50 ring-3 ring-emerald-100/80' : 'border-slate-200/80 hover:border-emerald-300 hover:bg-emerald-50/20'">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold"
                                  :class="src.source_type === 'rencana' ? 'bg-sky-50 text-sky-700 border border-sky-100' : 'bg-indigo-50 text-indigo-700 border border-indigo-100'"
                                  x-text="src.source_type === 'rencana' ? 'Rencana Kegiatan' : 'Master Kegiatan'">
                            </span>
                            <span class="text-[11px] font-semibold text-slate-500" x-text="src.periode_label"></span>
                        </div>
                        <p class="text-xs font-bold text-slate-800 group-hover:text-emerald-800 line-clamp-2" x-text="src.nama_kegiatan"></p>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <p class="text-[11px] text-slate-400"
                               x-text="src.petugas_count > 0 ? (src.petugas_count + ' petugas ikut disalin') : 'Salin nama & rentang bulan'"></p>
                            <span x-show="selectedCopyKey === src.key" class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2.5 py-0.5 rounded-full">
                                Terpilih
                            </span>
                        </div>
                    </button>
                </template>
                <div x-show="filteredCopySources().length === 0" class="col-span-full py-8 text-center text-xs text-slate-400">
                    Tidak ada kegiatan sumber yang cocok dengan pencarian Anda.
                </div>
            </div>
        </div>

        {{-- Tombol Navigasi Step 1 --}}
        <div class="flex items-center justify-between bg-white rounded-3xl border border-slate-200/80 shadow-2xs px-7 py-4.5">
            <a href="{{ route('rencana-kegiatan.index', ['tahun' => $tahun]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Matriks</span>
            </a>

            <button type="button"
                @click="lanjutStep2()"
                :disabled="!canProceedStep1()"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-xs font-semibold text-white rounded-xl shadow-xs transition-all duration-200"
                :class="canProceedStep1() ? 'bg-slate-800 hover:bg-slate-900 hover:-translate-y-0.5 cursor-pointer' : 'bg-slate-300 cursor-not-allowed'">
                <span>Selanjutnya</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>
    @endif

    {{-- Step 2: Form Rencana Kegiatan --}}
    <form method="POST"
          action="{{ $isEdit ? route('rencana-kegiatan.update', $editRencana) : route('rencana-kegiatan.store') }}"
          x-show="step === 2"
          x-transition:enter="transition ease-out duration-300"
          x-transition:enter-start="opacity-0 translate-y-2"
          x-transition:enter-end="opacity-100 translate-y-0"
          class="space-y-7">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        {{-- Hidden Inputs menjaga pilihan lintas halaman DataTables --}}
        <template x-for="id in selectedMitraList()" :key="'hm-' + id">
            <input type="hidden" name="mitra_ids[]" :value="id">
        </template>
        <template x-for="id in selectedOrganikList()" :key="'ho-' + id">
            <input type="hidden" name="organik_ids[]" :value="id">
        </template>

        @if($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-6 py-4 text-xs text-rose-700 space-y-1">
                <p class="font-bold">Periksa kembali isian berikut:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Informasi & Periode Kegiatan --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-7 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Informasi &amp; Periode Kegiatan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kegiatan pada matriks akan diurutkan otomatis dari bulan Januari hingga Desember.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200/70 self-start sm:self-auto"
                      x-text="periodePreview()">
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-6">
                    <label for="nama_kegiatan" class="block text-xs font-semibold text-slate-700 mb-2">
                        Nama Alias Kegiatan (Singkatan) <span class="text-rose-500">*</span>
                    </label>
                    <input id="nama_kegiatan" type="text" name="nama_kegiatan" x-model="namaKegiatan" required
                        placeholder="Contoh: Pendataan Sakernas Agustus"
                        class="w-full px-4 py-3 text-xs text-slate-800 bg-slate-50/80 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-300 transition">
                </div>

                <div class="md:col-span-6">
                    <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-2">
                        Nama Lengkap Kegiatan <span class="text-[11px] font-normal text-slate-400">(Opsional)</span>
                    </label>
                    <input id="nama_lengkap" type="text" name="nama_lengkap" x-model="namaLengkap"
                        placeholder="Contoh: Survei Angkatan Kerja Nasional Tahun 2027"
                        class="w-full px-4 py-3 text-xs text-slate-800 bg-slate-50/80 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-300 transition">
                </div>

                <div class="md:col-span-2 relative" x-data="{ openYear: false }">
                    <label class="block text-xs font-semibold text-slate-700 mb-2">
                        Tahun <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" name="tahun" :value="tahun">
                    <button type="button"
                        @click="openYear = !openYear"
                        class="w-full flex items-center justify-between gap-2 px-4 py-3 text-xs font-bold text-slate-800 bg-sky-50/60 hover:bg-sky-100/60 border border-sky-200/80 rounded-2xl transition cursor-pointer">
                        <span class="inline-flex items-center gap-2">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-sky-600"></i>
                            <span x-text="tahun"></span>
                        </span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="openYear ? 'rotate-180' : ''"></i>
                    </button>
                    <div x-show="openYear" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute left-0 right-0 mt-2 bg-white rounded-2xl border border-slate-200/90 shadow-lg p-1.5 z-40">
                        @foreach($availableYears as $y)
                            <button type="button"
                                @click="tahun = {{ $y }}; openYear = false; reloadMitraTable();"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                                :class="Number(tahun) === {{ $y }} ? 'bg-sky-50 text-sky-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'">
                                <span>{{ $y }}</span>
                                <i x-show="Number(tahun) === {{ $y }}" data-lucide="check" class="w-3.5 h-3.5 text-sky-600"></i>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="md:col-span-4">
                    <label for="tim_kerja_id" class="block text-xs font-semibold text-slate-700 mb-2">
                        Tim Kerja <span class="text-slate-400 font-normal">({{ $canChooseTimKerja ? 'Pilih Tim' : 'Otomatis' }})</span>
                    </label>
                    @if(!$canChooseTimKerja)
                        <input type="hidden" name="tim_kerja_id" :value="timKerjaId">
                        <div class="w-full flex items-center justify-between gap-2 px-4 py-3 text-xs font-semibold text-slate-700 bg-slate-100/90 border border-slate-200 rounded-2xl cursor-not-allowed">
                            <span class="truncate">
                                {{ $timKerjas->firstWhere('id', (int) ($defaultTimKerjaId ?? 0))?->nama ?? 'Tim Anda' }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/70 shrink-0">
                                <i data-lucide="lock" class="w-3 h-3"></i>
                                <span>Terkunci</span>
                            </span>
                        </div>
                    @else
                        <select id="tim_kerja_id" name="tim_kerja_id" x-model="timKerjaId" {{ $isAdminUser ? '' : 'required' }}
                            class="w-full px-4 py-3 text-xs text-slate-800 bg-slate-50/80 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-300 transition">
                            @if($isAdminUser)
                                <option value="">-- Semua / Lintas Tim --</option>
                            @endif
                            @foreach($selectableTimKerjas as $tim)
                                <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            {{-- Periode Rentang Bulan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="bulan_mulai" class="block text-xs font-semibold text-slate-700 mb-2">
                        Periode Mulai (Bulan) <span class="text-rose-500">*</span>
                    </label>
                    <select id="bulan_mulai" name="bulan_mulai" x-model.number="bulanMulai" @change="syncRentangBulan()" required
                        class="w-full px-4 py-3 text-xs font-semibold text-slate-800 bg-slate-50/80 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-300 transition">
                        @foreach($months as $num => $name)
                            <option value="{{ $num }}">{{ $num }} - {{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="bulan_selesai" class="block text-xs font-semibold text-slate-700 mb-2">
                        Periode Selesai (Bulan) <span class="text-rose-500">*</span>
                    </label>
                    <select id="bulan_selesai" name="bulan_selesai" x-model.number="bulanSelesai" required
                        class="w-full px-4 py-3 text-xs font-semibold text-slate-800 bg-slate-50/80 border border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-300 transition">
                        @foreach($months as $num => $name)
                            <option value="{{ $num }}" :disabled="{{ $num }} < bulanMulai">{{ $num }} - {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Ringkasan Live Alokasi Petugas --}}
        <div class="bg-gradient-to-r from-emerald-50/60 via-white to-indigo-50/60 rounded-3xl border border-slate-200/80 shadow-2xs px-7 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-2xl bg-white border border-slate-200/80 text-slate-700 flex items-center justify-center shadow-2xs">
                    <i data-lucide="user-check" class="w-4 h-4"></i>
                </span>
                <div>
                    <p class="text-xs font-bold text-slate-800">Ringkasan Alokasi Petugas</p>
                    <p class="text-[11px] text-slate-500">Klik baris atau kotak centang pada tabel di bawah untuk mengalokasikan petugas.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span :class="pulseMitra ? 'anim-pop' : ''"
                      class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 transition">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span x-text="selectedMitra.size + ' Mitra'"></span>
                </span>
                <span :class="pulseOrganik ? 'anim-pop' : ''"
                      class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80 transition">
                    <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                    <span x-text="selectedOrganik.size + ' Organik'"></span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200/80">
                    Total: <span x-text="selectedMitra.size + selectedOrganik.size"></span> petugas
                </span>
            </div>
        </div>

        {{-- Pemilihan Mitra & Organik Terlibat (Lega & Memanfaatkan Lebar Layar) --}}
        <div class="space-y-7">
            {{-- Mitra Terlibat --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-7 flex flex-col space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Mitra Terlibat</h3>
                            <p class="text-xs text-slate-500">Pilih mitra KEPKA tahun {{ $tahun }} yang direncanakan terlibat</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span :class="pulseMitra ? 'anim-pop' : ''"
                              class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80"
                              x-text="selectedMitra.size + ' mitra dipilih'"></span>
                        <button type="button" @click="clearGroup('mitra')" x-show="selectedMitra.size > 0"
                            x-transition
                            class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                            Reset Pilihan
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="tbl-wizard-mitra" class="wizard-dt w-full text-xs border-collapse">
                        <thead>
                            <tr class="bg-emerald-50/40 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                                <th class="py-3.5 px-4 text-center w-16">Pilih</th>
                                <th class="py-3.5 px-4 text-left">Nama &amp; SOBAT ID</th>
                                <th class="py-3.5 px-4 text-left">Kontak (Email &amp; No HP)</th>
                                <th class="py-3.5 px-4 text-left">Domisili (Kec / Desa)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>

            {{-- Organik Terlibat --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-7 flex flex-col space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                            <i data-lucide="user-check" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Organik Terlibat</h3>
                            <p class="text-xs text-slate-500">Pilih pegawai organik BPS yang direncanakan terlibat</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span :class="pulseOrganik ? 'anim-pop' : ''"
                              class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80"
                              x-text="selectedOrganik.size + ' organik dipilih'"></span>
                        <button type="button" @click="clearGroup('organik')" x-show="selectedOrganik.size > 0"
                            x-transition
                            class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                            Reset Pilihan
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="tbl-wizard-organik" class="wizard-dt w-full text-xs border-collapse">
                        <thead>
                            <tr class="bg-indigo-50/40 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                                <th class="py-3.5 px-4 text-center w-16">Pilih</th>
                                <th class="py-3.5 px-4 text-left">Pegawai &amp; NIP</th>
                                <th class="py-3.5 px-4 text-left">Jabatan &amp; Pangkat/Gol</th>
                                <th class="py-3.5 px-4 text-left">Kontak &amp; Alamat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Action Bar --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 bg-white rounded-3xl border border-slate-200/80 shadow-2xs px-7 py-5">
            <div class="flex items-center gap-2">
                @if(!$isEdit)
                    <button type="button" @click="step = 1"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        <span>Kembali ke Metode</span>
                    </button>
                @else
                    <a href="{{ route('rencana-kegiatan.index', ['tahun' => $tahun]) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        <span>Batal</span>
                    </a>
                @endif
            </div>

            <button type="submit"
                class="inline-flex items-center justify-center gap-2 px-6 py-3 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl shadow-xs transition-all duration-200 hover:-translate-y-0.5 cursor-pointer">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>{{ $isEdit ? 'Perbarui Rencana Kegiatan' : 'Simpan Rencana Kegiatan' }}</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
    window.__wizardState = null;

    function rencanaWizard(config) {
        return {
            isEdit: config.isEdit,
            step: config.initialStep,
            mode: 'baru',
            selectedCopyKey: null,
            copySources: config.copySources || [],
            months: config.months || {},
            searchCopy: '',

            namaKegiatan: config.initialNama || '',
            namaLengkap: config.initialNamaLengkap || '',
            tahun: config.initialTahun || new Date().getFullYear(),
            bulanMulai: config.initialBulanMulai || 1,
            bulanSelesai: config.initialBulanSelesai || 1,
            defaultTimKerjaId: config.defaultTimKerjaId || '',
            timKerjaId: config.initialTimKerjaId || '',
            selectedMitra: new Set((config.initialMitraIds || []).map(Number)),
            selectedOrganik: new Set((config.initialOrganikIds || []).map(Number)),
            pulseMitra: false,
            pulseOrganik: false,

            init() {
                window.__wizardState = this;
            },

            canProceedStep1() {
                if (this.mode === 'baru') return true;
                if (this.mode === 'salin') return Boolean(this.selectedCopyKey);
                return false;
            },

            lanjutStep2() {
                if (!this.canProceedStep1()) return;
                this.step = 2;
                this.$nextTick(() => this.redrawTables());
            },

            pilihTambahBaru() {
                this.mode = 'baru';
                this.selectedCopyKey = null;
                this.namaKegiatan = '';
                this.namaLengkap = '';
                this.bulanMulai = 1;
                this.bulanSelesai = 1;
                this.timKerjaId = this.defaultTimKerjaId || '';
                this.selectedMitra = new Set();
                this.selectedOrganik = new Set();
            },

            pilihModeSalin() {
                this.mode = 'salin';
            },

            filteredCopySources() {
                const q = this.searchCopy.trim().toLowerCase();
                if (!q) return this.copySources;
                return this.copySources.filter(s => (s.nama_kegiatan || '').toLowerCase().includes(q));
            },

            terapkanSalinan(src) {
                this.mode = 'salin';
                this.selectedCopyKey = src.key;
                this.namaKegiatan = src.nama_kegiatan || '';
                this.bulanMulai = Number(src.bulan_mulai || 1);
                this.bulanSelesai = Number(src.bulan_selesai || this.bulanMulai);
                if (this.bulanSelesai < this.bulanMulai) {
                    this.bulanSelesai = this.bulanMulai;
                }
                this.timKerjaId = this.defaultTimKerjaId
                    ? this.defaultTimKerjaId
                    : (src.tim_kerja_id ? String(src.tim_kerja_id) : '');
                this.selectedMitra = new Set((src.mitra_ids || []).map(Number));
                this.selectedOrganik = new Set((src.organik_ids || []).map(Number));
            },

            syncRentangBulan() {
                if (Number(this.bulanSelesai) < Number(this.bulanMulai)) {
                    this.bulanSelesai = Number(this.bulanMulai);
                }
            },

            periodePreview() {
                const m1 = this.months[this.bulanMulai] || this.bulanMulai;
                const m2 = this.months[this.bulanSelesai] || this.bulanSelesai;
                const durasi = Math.max(1, Number(this.bulanSelesai) - Number(this.bulanMulai) + 1);
                if (Number(this.bulanMulai) === Number(this.bulanSelesai)) {
                    return `${m1} ${this.tahun} (1 bulan)`;
                }
                return `${m1} – ${m2} ${this.tahun} (${durasi} bulan)`;
            },

            triggerPulse(group) {
                if (group === 'mitra') {
                    this.pulseMitra = false;
                    this.$nextTick(() => { this.pulseMitra = true; });
                    setTimeout(() => { this.pulseMitra = false; }, 320);
                } else {
                    this.pulseOrganik = false;
                    this.$nextTick(() => { this.pulseOrganik = true; });
                    setTimeout(() => { this.pulseOrganik = false; }, 320);
                }
            },

            toggleUser(group, id, checked) {
                const num = Number(id);
                const target = group === 'mitra' ? this.selectedMitra : this.selectedOrganik;
                if (checked) {
                    target.add(num);
                } else {
                    target.delete(num);
                }
                if (group === 'mitra') {
                    this.selectedMitra = new Set(target);
                } else {
                    this.selectedOrganik = new Set(target);
                }
                this.triggerPulse(group);
            },

            clearGroup(group) {
                if (group === 'mitra') {
                    this.selectedMitra = new Set();
                } else {
                    this.selectedOrganik = new Set();
                }
                this.triggerPulse(group);
                this.redrawTables();
            },

            selectedMitraList() {
                return Array.from(this.selectedMitra);
            },

            selectedOrganikList() {
                return Array.from(this.selectedOrganik);
            },

            reloadMitraTable() {
                if (window.__dtMitra) {
                    window.__dtMitra.ajax.reload();
                }
            },

            redrawTables() {
                if (window.__dtMitra) window.__dtMitra.ajax.reload(null, false);
                if (window.__dtOrganik) window.__dtOrganik.ajax.reload(null, false);
            }
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        const escapeHtml = (str) => String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        const commonLang = {
            processing: 'Memuat data...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_ – _END_ dari _TOTAL_ data',
            infoEmpty: '0 data',
            infoFiltered: '(disaring dari _MAX_ data)',
            zeroRecords: 'Tidak ada data yang cocok',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        };

        window.__dtMitra = $('#tbl-wizard-mitra').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: @json(route('rencana-kegiatan.wizard-petugas-data')),
                data: (d) => Object.assign(d, {
                    tipe: 'mitra',
                    tahun: window.__wizardState ? window.__wizardState.tahun : @json($tahun),
                    selected_ids: window.__wizardState ? Array.from(window.__wizardState.selectedMitra) : @json($initialMitraIds),
                })
            },
            pageLength: 10,
            lengthMenu: [[10, 20, 50], [10, 20, 50]],
            order: [[1, 'asc']],
            language: commonLang,
            createdRow: (row, data) => {
                $(row).addClass('hover:bg-emerald-50/35 cursor-pointer');
                if (window.__wizardState && window.__wizardState.selectedMitra.has(Number(data.id))) {
                    $(row).addClass('row-selected-mitra');
                }
            },
            columns: [
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    className: 'py-3.5 px-4 text-center align-middle',
                    render: (id) => {
                        const state = window.__wizardState;
                        const isChecked = state ? state.selectedMitra.has(Number(id)) : false;
                        return `<input type="checkbox" data-group="mitra" data-id="${id}" ${isChecked ? 'checked' : ''} class="chk-wizard-user w-4.5 h-4.5 rounded-md border-slate-300 text-emerald-600 focus:ring-emerald-200 cursor-pointer transition">`;
                    }
                },
                {
                    data: 'name',
                    name: 'name',
                    className: 'py-3.5 px-4 align-middle',
                    render: (data, type, row) => `
                        <div class="space-y-1">
                            <p class="font-bold text-slate-800 text-[13px]">${escapeHtml(row.name)}</p>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100 font-mono">
                                SOBAT: ${escapeHtml(row.sobat_id || '-')}
                            </span>
                        </div>
                    `
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'py-3.5 px-4 align-middle',
                    render: (data, type, row) => `
                        <div class="space-y-1">
                            <p class="text-slate-700 font-medium">${escapeHtml(row.kontak_email || '-')}</p>
                            <p class="text-[11px] text-slate-500">${escapeHtml(row.kontak_hp || '-')}</p>
                        </div>
                    `
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'py-3.5 px-4 align-middle',
                    render: (data, type, row) => `
                        <div class="space-y-1 max-w-[300px]">
                            <p class="font-semibold text-slate-700">${escapeHtml(row.domisili_kecamatan || '-')}</p>
                            <p class="text-[11px] text-slate-500">${escapeHtml(row.domisili_desa || '-')}</p>
                            ${row.domisili_detail ? `<p class="text-[10px] text-slate-400 truncate" title="${escapeHtml(row.domisili_detail)}">${escapeHtml(row.domisili_detail)}</p>` : ''}
                        </div>
                    `
                }
            ]
        });

        window.__dtOrganik = $('#tbl-wizard-organik').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            ajax: {
                url: @json(route('rencana-kegiatan.wizard-petugas-data')),
                data: (d) => Object.assign(d, {
                    tipe: 'organik',
                    tahun: window.__wizardState ? window.__wizardState.tahun : @json($tahun),
                    selected_ids: window.__wizardState ? Array.from(window.__wizardState.selectedOrganik) : @json($initialOrganikIds),
                })
            },
            pageLength: 10,
            lengthMenu: [[10, 20, 50], [10, 20, 50]],
            order: [[1, 'asc']],
            language: commonLang,
            createdRow: (row, data) => {
                $(row).addClass('hover:bg-indigo-50/35 cursor-pointer');
                if (window.__wizardState && window.__wizardState.selectedOrganik.has(Number(data.id))) {
                    $(row).addClass('row-selected-organik');
                }
            },
            columns: [
                {
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    className: 'py-3.5 px-4 text-center align-middle',
                    render: (id) => {
                        const state = window.__wizardState;
                        const isChecked = state ? state.selectedOrganik.has(Number(id)) : false;
                        return `<input type="checkbox" data-group="organik" data-id="${id}" ${isChecked ? 'checked' : ''} class="chk-wizard-user w-4.5 h-4.5 rounded-md border-slate-300 text-indigo-600 focus:ring-indigo-200 cursor-pointer transition">`;
                    }
                },
                {
                    data: 'name',
                    name: 'name',
                    className: 'py-3.5 px-4 align-middle',
                    render: (data, type, row) => `
                        <div class="space-y-1">
                            <p class="font-bold text-slate-800 text-[13px]">${escapeHtml(row.name)}</p>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100 font-mono">
                                NIP: ${escapeHtml(row.nip || '-')}
                            </span>
                        </div>
                    `
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'py-3.5 px-4 align-middle',
                    render: (data, type, row) => `
                        <div class="space-y-1">
                            <p class="font-semibold text-slate-700">${escapeHtml(row.jabatan || '-')}</p>
                            <p class="text-[11px] text-slate-500">${escapeHtml(row.pangkat_golongan || '-')}</p>
                        </div>
                    `
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'py-3.5 px-4 align-middle',
                    render: (data, type, row) => `
                        <div class="space-y-1 max-w-[320px]">
                            <p class="text-slate-700 font-medium">${escapeHtml(row.kontak_email || '-')}</p>
                            <p class="text-[11px] text-slate-500">${escapeHtml(row.kontak_hp || '-')}</p>
                            ${row.alamat ? `<p class="text-[10px] text-slate-400 truncate" title="${escapeHtml(row.alamat)}">${escapeHtml(row.alamat)}</p>` : ''}
                        </div>
                    `
                }
            ]
        });

        $(document).on('change', '.chk-wizard-user', function () {
            const $chk = $(this);
            const group = $chk.data('group');
            const id = $chk.data('id');
            const checked = $chk.is(':checked');
            const $tr = $chk.closest('tr');
            const activeClass = group === 'mitra' ? 'row-selected-mitra' : 'row-selected-organik';
            $tr.toggleClass(activeClass, checked);

            if (window.__wizardState) {
                window.__wizardState.toggleUser(group, id, checked);
            }
        });

        // Klik baris untuk alokasi cepat dengan motion sorotan
        $(document).on('click', '.wizard-dt tbody tr', function (e) {
            if ($(e.target).is('input, a, button')) return;
            const $chk = $(this).find('.chk-wizard-user');
            if ($chk.length) {
                $chk.prop('checked', !$chk.prop('checked')).trigger('change');
            }
        });
    });
</script>
@endpush
