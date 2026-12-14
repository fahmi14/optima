@extends('layouts.app')

@section('title', 'Rencana Kegiatan')

@section('breadcrumbs')
    <span class="text-slate-700">Rencana Kegiatan</span>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<style>
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.35rem 0.65rem;
        font-size: 0.75rem;
        background-color: #f8fafc;
        color: #334155;
        outline: none;
    }
    .dataTables_wrapper .dataTables_length select:focus,
    .dataTables_wrapper .dataTables_filter input:focus {
        background-color: #ffffff;
        border-color: #7dd3fc;
        box-shadow: 0 0 0 3px rgba(186, 230, 253, 0.35);
    }
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 0.45rem;
        margin-bottom: 0.45rem;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 0.65rem !important;
        padding: 0.2rem 0.6rem !important;
        border: 1px solid transparent !important;
        font-size: 0.75rem !important;
        color: #475569 !important;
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
    #tbl-rencana-matriks thead th.th-center { text-align: center !important; }
    #tbl-rencana-matriks tfoot td.td-center { text-align: center !important; }

    /* Freeze 3 baris header & 2 kolom pertama (Petugas + Total Kegiatan) */
    .matrix-hscroll-outer {
        position: relative;
    }
    .matrix-scroll-wrap {
        width: 100%;
        max-width: 100%;
        min-height: 360px;
        max-height: 68vh;
        overflow: auto;
        border-radius: 1rem;
        border: 1px solid #e2e8f0;
        position: relative;
        scrollbar-width: thin;
        cursor: grab;
    }
    .rk-check {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.4rem;
        height: 1.4rem;
        border-radius: 0.45rem;
        background-color: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
        font-weight: 700;
        font-size: 11px;
        line-height: 1;
    }
    .matrix-scroll-wrap:active {
        cursor: grabbing;
    }
    .matrix-hscroll-fade-left,
    .matrix-hscroll-fade-right {
        pointer-events: none;
        position: absolute;
        top: 1px;
        bottom: 12px;
        width: 36px;
        z-index: 35;
        opacity: 0;
        transition: opacity 0.2s ease;
    }
    .matrix-hscroll-fade-left {
        left: 306px;
        background: linear-gradient(to right, rgba(255,255,255,0.92), rgba(255,255,255,0));
    }
    .matrix-hscroll-fade-right {
        right: 1px;
        border-top-right-radius: 1rem;
        border-bottom-right-radius: 1rem;
        background: linear-gradient(to left, rgba(255,255,255,0.92), rgba(255,255,255,0));
    }
    .matrix-hscroll-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 45;
        width: 32px;
        height: 32px;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.96);
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 12px -2px rgba(15, 23, 42, 0.14);
        display: none;
        align-items: center;
        justify-content: center;
        color: #334155;
        cursor: pointer;
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .matrix-hscroll-btn:hover {
        background: #ffffff;
        transform: translateY(-50%) scale(1.06);
        color: #0f172a;
    }
    .matrix-hscroll-btn.prev { left: 314px; }
    .matrix-hscroll-btn.next { right: 10px; }
    #tbl-rencana-matriks {
        width: max-content !important;
        min-width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin: 0 !important;
    }
    #tbl-rencana-matriks thead {
        position: sticky;
        top: 0;
        z-index: 30;
    }
    #tbl-rencana-matriks .freeze-col-1 {
        position: sticky;
        left: 0;
        width: 210px;
        min-width: 210px;
        max-width: 210px;
        box-sizing: border-box;
    }
    #tbl-rencana-matriks .freeze-col-2 {
        position: sticky;
        left: 210px;
        width: 96px;
        min-width: 96px;
        max-width: 96px;
        box-sizing: border-box;
        box-shadow: 4px 0 8px -4px rgba(15, 23, 42, 0.08);
    }
    #tbl-rencana-matriks thead .freeze-col-1,
    #tbl-rencana-matriks thead .freeze-col-2 {
        z-index: 40;
        background-color: #f8fafc;
    }
    #tbl-rencana-matriks tbody .freeze-col-1,
    #tbl-rencana-matriks tbody .freeze-col-2 {
        z-index: 20;
        background-color: #ffffff;
    }
    #tbl-rencana-matriks tbody tr:hover .freeze-col-1,
    #tbl-rencana-matriks tbody tr:hover .freeze-col-2 {
        background-color: #f8fafc;
    }
    #tbl-rencana-matriks tfoot .freeze-col-1,
    #tbl-rencana-matriks tfoot .freeze-col-2 {
        z-index: 20;
        background-color: #f8fafc;
    }
</style>
@endpush

@section('content')
@php
    $bulanNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $rencanasMeta = $rencanas->mapWithKeys(function ($r) use ($bulanNames, $editableRencanaIds) {
        $bMulai = $bulanNames[$r->bulan_mulai] ?? $r->bulan_mulai;
        $bSelesai = $bulanNames[$r->bulan_selesai] ?? $r->bulan_selesai;
        $bulanText = $r->bulan_mulai === $r->bulan_selesai ? $bMulai : "{$bMulai} – {$bSelesai}";

        return [
            $r->id => [
                'id' => $r->id,
                'nama_kegiatan' => $r->nama_kegiatan,
                'bulan' => $bulanText,
                'periode_label' => $r->periode_label,
                'tim_kerja' => $r->timKerja?->nama ?? '-',
                'can_edit' => in_array((int) $r->id, $editableRencanaIds, true),
                'edit_url' => route('rencana-kegiatan.wizard', ['edit' => $r->id]),
            ],
        ];
    });
@endphp

<div id="rencana-kegiatan-root"
     class="max-w-full mx-auto space-y-5"
     x-data="rencanaKegiatanPage()"
     @open-petugas-modal.window="modalPetugas = $event.detail">
    {{-- Header & Filter Bar (Lega, Rapi, 2-Tier) --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 space-y-5">
        {{-- Baris 1: Judul Halaman & Tombol Aksi Utama --}}
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5">
                <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-50 to-indigo-50 text-sky-600 border border-sky-200/70 shadow-2xs shrink-0">
                    <i data-lucide="calendar-range" class="w-5 h-5"></i>
                </span>
                <div>
                    <h1 class="text-lg font-bold text-slate-800 tracking-tight">Rencana Kegiatan {{ $tahun }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Matriks keterlibatan petugas (urut Januari – Desember). Klik angka total kegiatan untuk melihat daftar kegiatan.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                {{-- Tombol Sync ke Kegiatan & Penugasan --}}
                @if($rencanas->isNotEmpty())
                    <form method="POST" action="{{ route('rencana-kegiatan.sync-all') }}" class="inline">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button type="submit"
                            title="Kirim semua rencana kegiatan & petugas ke menu Kegiatan & Penugasan"
                            class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100/90 border border-sky-200/80 rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            <span>Sync ke Kegiatan</span>
                        </button>
                    </form>
                @endif

                {{-- Tombol Cloning Kegiatan --}}
                <button type="button"
                    x-show="cloneables.length > 0"
                    x-cloak
                    @click="openClone()"
                    title="Salin rencana kegiatan beserta alokasi petugas ke tahun lain"
                    class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 text-xs font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100/90 border border-violet-200/80 rounded-xl shadow-2xs transition cursor-pointer whitespace-nowrap">
                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                    <span>Cloning</span>
                </button>

                {{-- Grup Tombol Excel (Export & Import) --}}
                <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-slate-50 border border-slate-200/80">
                    @if($rencanas->isNotEmpty())
                        <a href="{{ route('rencana-kegiatan.export', array_filter(['tahun' => $tahun, 'bulan' => $bulan, 'tim_kerja_id' => $timKerjaId, 'tipe' => $tipe !== 'all' ? $tipe : null])) }}"
                           title="Export tabel matriks rencana kegiatan ke Excel (.xlsx)"
                           class="inline-flex items-center justify-center gap-1.5 h-8 px-3 text-xs font-semibold text-teal-700 bg-white hover:bg-teal-50 border border-teal-200/80 rounded-lg shadow-2xs transition whitespace-nowrap">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Export Excel</span>
                        </a>
                    @endif

                    @if(auth()->user()->hasRole('admin'))
                        <button type="button"
                            @click="openImportModal = true; selectedFileName = ''; selectedFileSize = ''; isUploading = false;"
                            class="inline-flex items-center justify-center gap-1.5 h-8 px-3 text-xs font-semibold text-emerald-700 bg-white hover:bg-emerald-50 border border-emerald-200/80 rounded-lg shadow-2xs transition cursor-pointer whitespace-nowrap">
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                            <span>Import Excel</span>
                        </button>
                    @endif
                </div>

                {{-- Tombol Tambah Rencana Kegiatan --}}
                <a href="{{ route('rencana-kegiatan.wizard', ['tahun' => $tahun]) }}"
                   class="inline-flex items-center justify-center gap-1.5 h-9 px-4 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl shadow-xs transition whitespace-nowrap">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Rencana</span>
                </a>
            </div>
        </div>

        {{-- Baris 2: Filter Bar (Tahun, Bulan, Tim Kerja, Tipe Petugas) & Ringkasan Statistik --}}
        @php
            $selectedBulanLabel = $bulan ? ($bulanNames[$bulan] ?? 'Semua Bulan') : 'Semua Bulan';
            $selectedTim = $timKerjaId ? $timKerjas->firstWhere('id', $timKerjaId) : null;
            $selectedTimLabel = $selectedTim?->nama ?? 'Semua Tim';
            $hasActiveFilter = $bulan !== null || $timKerjaId !== null || $tipe !== 'all';
        @endphp
        <div class="pt-4 border-t border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
            <form id="form-filter-rencana" method="GET" action="{{ route('rencana-kegiatan.index') }}"
                  x-data="{ openFilter: null }"
                  class="flex flex-wrap items-center gap-2.5">
                <input type="hidden" name="tahun" id="input-filter-tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" id="input-filter-bulan" value="{{ $bulan ?? '' }}">
                <input type="hidden" name="tim_kerja_id" id="input-filter-tim" value="{{ $timKerjaId ?? '' }}">
                <input type="hidden" name="tipe" value="{{ $tipe }}">

                {{-- Filter Tahun --}}
                <div class="relative">
                    <button type="button"
                        @click="openFilter = openFilter === 'year' ? null : 'year'"
                        class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-sky-50/70 hover:bg-sky-100/70 border border-sky-200/80 rounded-xl shadow-2xs transition cursor-pointer">
                        <span class="w-5 h-5 rounded-lg bg-white text-sky-600 border border-sky-100 flex items-center justify-center">
                            <i data-lucide="calendar" class="w-3 h-3"></i>
                        </span>
                        <span class="text-[11px] text-slate-500 font-medium">Tahun</span>
                        <span class="font-bold text-slate-800">{{ $tahun }}</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="openFilter === 'year' ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="openFilter === 'year'" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute left-0 mt-2 w-44 bg-white rounded-2xl border border-slate-200/90 shadow-lg p-1.5 z-40">
                        @foreach($availableYears as $y)
                            <button type="button"
                                @click="document.getElementById('input-filter-tahun').value = '{{ $y }}'; document.getElementById('form-filter-rencana').submit();"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $tahun === $y ? 'bg-sky-50 text-sky-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <span>Tahun {{ $y }}</span>
                                @if($tahun === $y)
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-sky-600"></i>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Filter Bulan --}}
                <div class="relative">
                    <button type="button"
                        @click="openFilter = openFilter === 'bulan' ? null : 'bulan'"
                        class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-xl shadow-2xs transition cursor-pointer border {{ $bulan ? 'bg-indigo-50/80 text-indigo-800 border-indigo-200/90 hover:bg-indigo-100/70' : 'bg-slate-50/80 text-slate-700 border-slate-200/80 hover:bg-slate-100/80' }}">
                        <span class="w-5 h-5 rounded-lg bg-white border flex items-center justify-center {{ $bulan ? 'text-indigo-600 border-indigo-100' : 'text-slate-500 border-slate-200/70' }}">
                            <i data-lucide="calendar-days" class="w-3 h-3"></i>
                        </span>
                        <span class="text-[11px] text-slate-500 font-medium">Bulan</span>
                        <span class="font-bold">{{ $selectedBulanLabel }}</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="openFilter === 'bulan' ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="openFilter === 'bulan'" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute left-0 mt-2 w-48 max-h-72 overflow-y-auto bg-white rounded-2xl border border-slate-200/90 shadow-lg p-1.5 z-40">
                        <button type="button"
                            @click="document.getElementById('input-filter-bulan').value = ''; document.getElementById('form-filter-rencana').submit();"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $bulan === null ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <span>Semua Bulan</span>
                            @if($bulan === null)
                                <i data-lucide="check" class="w-3.5 h-3.5 text-indigo-600"></i>
                            @endif
                        </button>
                        @foreach($bulanNames as $bNum => $bLabel)
                            <button type="button"
                                @click="document.getElementById('input-filter-bulan').value = '{{ $bNum }}'; document.getElementById('form-filter-rencana').submit();"
                                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $bulan === $bNum ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <span>{{ $bLabel }}</span>
                                @if($bulan === $bNum)
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-indigo-600"></i>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Filter Tim Kerja --}}
                <div class="relative">
                    <button type="button"
                        @click="openFilter = openFilter === 'tim' ? null : 'tim'"
                        class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-xl shadow-2xs transition cursor-pointer border {{ $timKerjaId ? 'bg-teal-50/80 text-teal-800 border-teal-200/90 hover:bg-teal-100/70' : 'bg-slate-50/80 text-slate-700 border-slate-200/80 hover:bg-slate-100/80' }}">
                        <span class="w-5 h-5 rounded-lg bg-white border flex items-center justify-center {{ $timKerjaId ? 'text-teal-600 border-teal-100' : 'text-slate-500 border-slate-200/70' }}">
                            <i data-lucide="briefcase" class="w-3 h-3"></i>
                        </span>
                        <span class="text-[11px] text-slate-500 font-medium">Tim</span>
                        <span class="font-bold max-w-[160px] truncate">{{ $selectedTimLabel }}</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="openFilter === 'tim' ? 'rotate-180' : ''"></i>
                    </button>

                    <div x-show="openFilter === 'tim'" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute left-0 mt-2 w-64 max-h-72 overflow-y-auto bg-white rounded-2xl border border-slate-200/90 shadow-lg p-1.5 z-40">
                        <button type="button"
                            @click="document.getElementById('input-filter-tim').value = ''; document.getElementById('form-filter-rencana').submit();"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer {{ $timKerjaId === null ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <span>Semua Tim</span>
                            @if($timKerjaId === null)
                                <i data-lucide="check" class="w-3.5 h-3.5 text-teal-600"></i>
                            @endif
                        </button>
                        @foreach($timKerjas as $tim)
                            <button type="button"
                                @click="document.getElementById('input-filter-tim').value = '{{ $tim->id }}'; document.getElementById('form-filter-rencana').submit();"
                                class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-left {{ $timKerjaId === (int) $tim->id ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <span class="truncate">{{ $tim->nama }}</span>
                                @if($timKerjaId === (int) $tim->id)
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-teal-600 shrink-0"></i>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Filter Semua / Organik / Mitra --}}
                <div class="inline-flex items-center p-1 bg-slate-100/80 rounded-xl border border-slate-200/60">
                    @php
                        $tabs = [
                            'all' => 'Semua',
                            'organik' => 'Organik',
                            'mitra' => 'Mitra',
                        ];
                    @endphp
                    @foreach($tabs as $key => $label)
                        <a href="{{ route('rencana-kegiatan.index', array_filter(['tahun' => $tahun, 'tipe' => $key, 'bulan' => $bulan, 'tim_kerja_id' => $timKerjaId], fn ($v) => $v !== null && $v !== '')) }}"
                           class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition-all {{ $tipe === $key ? 'bg-white text-slate-800 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                @if($hasActiveFilter)
                    <a href="{{ route('rencana-kegiatan.index', ['tahun' => $tahun]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-600 bg-rose-50/70 hover:bg-rose-100/80 border border-rose-200/70 rounded-xl transition"
                       title="Reset semua filter ke default">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset</span>
                    </a>
                @endif
            </form>

            {{-- Ringkasan Statistik --}}
            <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-sky-50 text-sky-700 border border-sky-100 font-semibold">
                    <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                    {{ $rencanas->count() }} Rencana Kegiatan
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100 font-semibold">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                    {{ $totalPetugasCount }} Petugas Teralokasi
                </span>
            </div>
        </div>
    </div>

    {{-- Tabel Matriks Rencana Kegiatan (Yajra DataTables Server-Side, Kompak & Efisien) --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-4">
        @if($rencanas->isEmpty())
            <div class="px-6 py-14 text-center">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-sky-50 text-sky-500 border border-sky-100 mb-3">
                    <i data-lucide="calendar-plus" class="w-6 h-6"></i>
                </div>
                <h2 class="text-sm font-bold text-slate-800">Belum ada rencana kegiatan untuk tahun {{ $tahun }}</h2>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                    Mulai susun rencana kegiatan tahunan dengan menambahkan kegiatan baru atau menyalin dari kegiatan yang sudah ada.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2.5 mt-4">
                    <button type="button"
                        x-show="cloneables.length > 0"
                        x-cloak
                        @click="openClone()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 border border-violet-200 rounded-xl transition cursor-pointer">
                        <i data-lucide="copy" class="w-4 h-4"></i>
                        <span>Cloning dari Tahun Lain</span>
                    </button>
                    <a href="{{ route('rencana-kegiatan.wizard', ['tahun' => $tahun]) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl transition">
                        <i data-lucide="wand-2" class="w-4 h-4"></i>
                        <span>Buka Wizard Rencana Kegiatan</span>
                    </a>
                </div>
            </div>
        @else
            <table id="tbl-rencana-matriks" class="text-xs">
                <thead>
                        {{-- Baris Header 1 (Paling Atas): Nama Tim Kegiatan (di-merge 1 per tim) --}}
                        @php
                            $timGroups = [];
                            foreach ($rencanas as $rencana) {
                                $timLabel = $rencana->timKerja?->nama ?? 'Lintas Tim';
                                $lastIdx = count($timGroups) - 1;
                                if ($lastIdx >= 0 && $timGroups[$lastIdx]['label'] === $timLabel) {
                                    $timGroups[$lastIdx]['count']++;
                                } else {
                                    $timGroups[] = ['label' => $timLabel, 'count' => 1];
                                }
                            }
                        @endphp
                        <tr class="bg-indigo-50/95">
                            <th rowspan="3" class="freeze-col-1 bg-slate-50 px-3 py-2.5 text-left font-bold text-slate-600 uppercase tracking-wider text-[11px] border-r border-b border-slate-200/80 align-middle">
                                Petugas
                            </th>
                            <th rowspan="3" class="freeze-col-2 th-center bg-slate-50 px-2 py-2.5 text-center font-bold text-slate-600 uppercase tracking-wider text-[11px] border-r border-b border-slate-200/80 align-middle">
                                Total Kegiatan
                            </th>
                            @foreach($timGroups as $tg)
                                <th colspan="{{ $tg['count'] }}"
                                    class="th-center px-3 py-1.5 text-center bg-indigo-50 text-indigo-700 font-bold text-[10px] tracking-wide border-r border-b border-indigo-200/80 last:border-r-0 whitespace-nowrap">
                                    {{ $tg['label'] }}
                                </th>
                            @endforeach
                        </tr>

                        {{-- Baris Header 2: Bulan --}}
                        <tr class="bg-sky-50/95">
                            @foreach($rencanas as $rencana)
                                @php
                                    $bMulai = $bulanNames[$rencana->bulan_mulai] ?? $rencana->bulan_mulai;
                                    $bSelesai = $bulanNames[$rencana->bulan_selesai] ?? $rencana->bulan_selesai;
                                    $bulanHeader = $rencana->bulan_mulai === $rencana->bulan_selesai ? $bMulai : "{$bMulai} – {$bSelesai}";
                                @endphp
                                <th class="th-center px-2.5 py-1.5 text-center bg-sky-50 text-sky-700 font-bold text-[10px] uppercase tracking-wider border-r border-b border-sky-100/90 last:border-r-0 whitespace-nowrap">
                                    {{ $bulanHeader }}
                                </th>
                            @endforeach
                        </tr>

                        {{-- Baris Header 3: Nama Kegiatan + Aksi Edit/Hapus --}}
                        <tr class="bg-slate-50 border-b border-slate-200/80">
                            @foreach($rencanas as $rencana)
                                <th class="th-center bg-slate-50 px-2.5 py-2 text-center align-top min-w-[130px] max-w-[165px] border-r border-b border-slate-200/70 last:border-r-0 group">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="font-bold text-slate-700 text-[11px] leading-snug line-clamp-2" title="{{ $rencana->nama_kegiatan }}">
                                            {{ $rencana->nama_kegiatan }}
                                        </span>
                                        @if(in_array((int) $rencana->id, $editableRencanaIds, true))
                                            <div class="flex items-center gap-1 opacity-75 group-hover:opacity-100 transition">
                                                <form method="POST" action="{{ route('rencana-kegiatan.sync', $rencana) }}" class="inline">
                                                    @csrf
                                                    <button type="submit"
                                                        title="Sync ke Kegiatan & Penugasan"
                                                        class="px-1.5 py-0.5 rounded-md text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 text-[11px] font-bold transition cursor-pointer">
                                                        &#8635;
                                                    </button>
                                                </form>
                                                <a href="{{ route('rencana-kegiatan.wizard', ['edit' => $rencana->id]) }}"
                                                   title="Edit Rencana Kegiatan"
                                                   class="px-1.5 py-0.5 rounded-md text-slate-400 hover:text-sky-600 hover:bg-sky-50 text-[11px] font-bold transition">
                                                    &#9998;
                                                </a>
                                                <button type="button"
                                                    @click="deleteTarget = @js([
                                                        'action' => route('rencana-kegiatan.destroy', $rencana),
                                                        'nama' => $rencana->nama_kegiatan,
                                                        'periode' => $rencana->periode_label,
                                                        'users_count' => $rencana->users_count,
                                                    ])"
                                                    title="Hapus Rencana Kegiatan"
                                                    class="px-1.5 py-0.5 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 text-[11px] font-bold transition cursor-pointer">
                                                    &#10005;
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100"></tbody>
                    <tfoot>
                        <tr class="bg-slate-50 border-t border-slate-200/80 font-semibold text-slate-600">
                            <td class="freeze-col-1 td-center bg-slate-50 px-3 py-2.5 text-center border-r border-t border-slate-200/70">
                                Total Petugas Terlibat
                            </td>
                            <td class="freeze-col-2 td-center bg-slate-50 px-2 py-2.5 text-center border-r border-t border-slate-200/70">
                                {{ $totalPetugasCount }}
                            </td>
                            @foreach($rencanas as $rencana)
                                <td class="td-center px-2.5 py-2.5 text-center border-r border-slate-100 last:border-r-0 text-slate-700 text-[11px]">
                                    {{ $rencana->users_count }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
        @endif
    </div>

    {{-- Modal Daftar Kegiatan Petugas --}}
    <div x-show="modalPetugas !== null" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl w-full max-w-lg overflow-hidden" x-transition>
            <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-slate-800 truncate" x-text="modalPetugas?.name"></h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                              :class="modalPetugas?.tipe === 'organik' ? 'bg-indigo-50 text-indigo-600 border border-indigo-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100'"
                              x-text="modalPetugas?.tipe === 'organik' ? 'Organik' : 'Mitra'"></span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="modalPetugas?.sub_label"></p>
                </div>
                <button type="button" @click="modalPetugas = null"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-6 max-h-[65vh] overflow-y-auto space-y-2.5">
                <template x-if="modalPetugas && modalPetugas.kegiatans.length > 0">
                    <div class="space-y-2.5">
                        <template x-for="(keg, idx) in modalPetugas.kegiatans" :key="keg.id">
                            <div class="flex items-start justify-between gap-3 p-3.5 rounded-2xl bg-slate-50/80 border border-slate-200/70">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold shrink-0"
                                              x-text="idx + 1"></span>
                                        <p class="text-xs font-bold text-slate-800" x-text="keg.nama_kegiatan"></p>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 pl-7">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-100"
                                              x-text="keg.periode_label"></span>
                                        <span x-show="keg.tim_kerja && keg.tim_kerja !== '-'"
                                              class="text-[11px] text-slate-500"
                                              x-text="keg.tim_kerja"></span>
                                    </div>
                                </div>
                                <a x-show="keg.can_edit" :href="keg.edit_url"
                                   class="shrink-0 px-2.5 py-1 text-[11px] font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 rounded-lg transition">
                                    Edit
                                </a>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="!modalPetugas || modalPetugas.kegiatans.length === 0">
                    <p class="py-6 text-center text-xs text-slate-400">Belum ada kegiatan untuk petugas ini.</p>
                </template>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/60 border-t border-slate-100 flex justify-end">
                <button type="button" @click="modalPetugas = null"
                    class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Rencana Kegiatan --}}
    <div x-show="deleteTarget !== null" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl w-full max-w-md overflow-hidden" x-transition>
            <div class="p-6 text-center space-y-4">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-rose-50 text-rose-500 border border-rose-100 flex items-center justify-center">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </div>

                <div>
                    <h3 class="text-base font-bold text-slate-800">Hapus Rencana Kegiatan?</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                        Rencana kegiatan berikut akan dihapus permanen beserta daftar keterlibatan petugas di dalamnya.
                    </p>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50/90 border border-slate-200/70 text-left space-y-1.5">
                    <p class="text-xs font-bold text-slate-800" x-text="deleteTarget?.nama"></p>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-100"
                              x-text="deleteTarget?.periode"></span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-100"
                              x-text="(deleteTarget?.users_count ?? 0) + ' petugas teralokasi'"></span>
                    </div>
                </div>
            </div>

            <form method="POST" :action="deleteTarget?.action"
                  class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteTarget = null"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-rose-500 hover:bg-rose-600 rounded-xl shadow-xs transition cursor-pointer">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Ya, Hapus Rencana</span>
                </button>
            </form>
        </div>
    </div>

    @if(auth()->user()->hasRole('admin'))
    {{-- Modal Import Excel Rencana Kegiatan (Khusus Admin, Pastel & Motion) --}}
    <div x-show="openImportModal" x-cloak
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-180"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[3px] p-4">
        <div x-show="openImportModal"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 scale-95 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-4"
             class="bg-white rounded-3xl border border-slate-200/80 shadow-2xl w-full max-w-xl overflow-hidden">

            {{-- Header Gradasi Pastel --}}
            <div class="px-6 py-5 bg-gradient-to-r from-emerald-50/90 via-sky-50/80 to-indigo-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white text-emerald-600 border border-emerald-200/80 shadow-2xs flex items-center justify-center transition-transform duration-500 hover:rotate-6 hover:scale-105">
                        <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-800 tracking-tight">Import Rencana Kegiatan (Excel)</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Unggah banyak rencana kegiatan &amp; alokasi petugas sekaligus</p>
                    </div>
                </div>
                <button type="button" @click="openImportModal = false"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white/80 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('rencana-kegiatan.import') }}" enctype="multipart/form-data"
                  @submit="isUploading = true"
                  class="p-6 space-y-5">
                @csrf

                {{-- Pilih Tahun Target Import (Custom Pastel Dropdown) --}}
                <div class="p-4 rounded-2xl bg-gradient-to-r from-indigo-50/60 via-sky-50/50 to-white border border-indigo-200/70 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Target Tahun Import</span>
                            <p class="text-xs font-bold text-slate-800">Tahun Rencana Kegiatan yang Diimport</p>
                            <p class="text-[11px] text-slate-500">Pilih tahun tujuan untuk data Excel yang diunggah.</p>
                        </div>

                        <div class="relative shrink-0" x-data="{ openImportYear: false }">
                            <input type="hidden" name="tahun" :value="importTahun">
                            <button type="button"
                                @click="openImportYear = !openImportYear"
                                class="inline-flex items-center justify-between gap-3 min-w-[148px] px-3.5 py-2.5 text-xs font-semibold text-slate-700 bg-white hover:bg-indigo-50/50 border border-indigo-200/80 rounded-2xl shadow-2xs transition cursor-pointer">
                                <span class="inline-flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                                        <i data-lucide="calendar" class="w-3 h-3"></i>
                                    </span>
                                    <span class="font-bold text-slate-800" x-text="'Tahun ' + importTahun"></span>
                                </span>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="openImportYear ? 'rotate-180' : ''"></i>
                            </button>

                            <div x-show="openImportYear" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 class="absolute right-0 mt-2 w-44 bg-white rounded-2xl border border-slate-200/90 shadow-xl p-1.5 z-50">
                                @foreach($availableYears as $y)
                                    <button type="button"
                                        @click="importTahun = {{ $y }}; openImportYear = false;"
                                        class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer"
                                        :class="Number(importTahun) === {{ $y }} ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'">
                                        <span>Tahun {{ $y }}</span>
                                        <i x-show="Number(importTahun) === {{ $y }}" data-lucide="check" class="w-3.5 h-3.5 text-indigo-600"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-[11px] font-medium text-slate-600 cursor-pointer pt-1 border-t border-indigo-100/80 w-full">
                        <input type="checkbox" name="override_tahun" value="1" x-model="overrideTahun"
                               class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-200">
                        <span>Terapkan tahun pilihan di atas ke semua baris Excel (abaikan kolom tahun di file jika berbeda)</span>
                    </label>
                </div>

                {{-- Kartu Download Template --}}
                <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-200/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 transition hover:bg-sky-50">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700">Langkah 1</span>
                            <p class="text-xs font-bold text-slate-800">Unduh Template Excel (.xlsx)</p>
                        </div>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Sudah termasuk sheet <span class="font-semibold text-emerald-700">Master_Tim_Kerja</span> (ID Tim) &amp; <span class="font-semibold text-indigo-700">Referensi_Petugas</span> (SOBAT ID / NIP).
                        </p>
                    </div>
                    <a :href="'{{ route('rencana-kegiatan.template') }}?tahun=' + importTahun"
                       class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-xs font-semibold text-sky-700 bg-white hover:bg-sky-100/70 border border-sky-200 rounded-xl shadow-2xs transition-all duration-200 hover:-translate-y-0.5">
                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                        <span>Download Template</span>
                    </a>
                </div>

                {{-- Drag & Drop Upload Zone --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Langkah 2</span>
                        <label for="input-excel-rencana" class="text-xs font-bold text-slate-800">Pilih atau Tarik File Excel ke Sini</label>
                    </div>

                    <label for="input-excel-rencana"
                        @dragover.prevent="dragOver = true"
                        @dragleave.prevent="dragOver = false"
                        @drop.prevent="
                            dragOver = false;
                            if ($event.dataTransfer.files.length) {
                                $refs.excelInput.files = $event.dataTransfer.files;
                                handleFile($event.dataTransfer.files[0]);
                            }
                        "
                        class="block rounded-3xl border-2 border-dashed p-7 text-center cursor-pointer transition-all duration-300"
                        :class="dragOver
                            ? 'border-emerald-400 bg-emerald-50/70 scale-[1.02] shadow-sm'
                            : (selectedFileName
                                ? 'border-emerald-300 bg-emerald-50/35'
                                : 'border-slate-200 bg-slate-50/60 hover:border-sky-300 hover:bg-sky-50/30')">

                        <input id="input-excel-rencana"
                               x-ref="excelInput"
                               type="file"
                               name="file"
                               accept=".xlsx,.xls"
                               required
                               class="sr-only"
                               @change="handleFile($event.target.files[0])">

                        <template x-if="!selectedFileName">
                            <div class="space-y-2.5">
                                <div class="mx-auto w-12 h-12 rounded-2xl bg-white border border-slate-200/80 text-sky-600 shadow-2xs flex items-center justify-center transition-transform duration-300"
                                     :class="dragOver ? '-translate-y-1.5 scale-110 text-emerald-600 border-emerald-200' : ''">
                                    <i data-lucide="upload-cloud" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-700">Klik untuk memilih file atau seret &amp; lepas (.xlsx / .xls)</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Maksimal ukuran file 10 MB</p>
                                </div>
                            </div>
                        </template>

                        <template x-if="selectedFileName">
                            <div class="space-y-2" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
                                <div class="mx-auto w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center">
                                    <i data-lucide="check-circle-2" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-emerald-800 break-all" x-text="selectedFileName"></p>
                                    <p class="text-[11px] text-emerald-600 mt-0.5" x-text="'Ukuran: ' + selectedFileSize + ' • Siap diunggah'"></p>
                                </div>
                                <span class="inline-block text-[11px] font-semibold text-slate-500 underline hover:text-slate-700">
                                    Ganti file lain
                                </span>
                            </div>
                        </template>
                    </label>
                </div>

                {{-- Footer Modal --}}
                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="openImportModal = false"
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
    @endif

    {{-- Modal Cloning Rencana Kegiatan ke Tahun Lain --}}
    <div x-show="openCloneModal" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div x-show="openCloneModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh]">
            {{-- Header Modal --}}
            <div class="px-6 py-4 bg-gradient-to-r from-violet-50/90 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-violet-100 text-violet-700 border border-violet-200/80 flex items-center justify-center">
                        <i data-lucide="copy" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Cloning Rencana Kegiatan</h3>
                        <p class="text-[11px] text-slate-500">Salin kegiatan terpilih beserta jadwal bulan, tim kerja, &amp; seluruh alokasi petugasnya.</p>
                    </div>
                </div>
                <button type="button" @click="openCloneModal = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('rencana-kegiatan.clone') }}" @submit="isCloning = true" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                <input type="hidden" name="target_tahun" :value="cloneTargetTahun">
                <template x-for="sid in cloneSelectedIds" :key="'clone-hidden-' + sid">
                    <input type="hidden" name="rencana_ids[]" :value="sid">
                </template>

                <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    {{-- Pengaturan Tahun Sumber & Tahun Tujuan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-gradient-to-r from-violet-50/60 via-sky-50/40 to-white border border-violet-200/70">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Ambil Daftar Dari Tahun</label>
                            <select x-model.number="cloneSourceTahun"
                                    @change="cloneSelectedIds = []; cloneSearch = '';"
                                    class="w-full px-3.5 py-2.5 text-xs font-bold text-slate-800 bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-200">
                                <template x-for="yr in cloneSourceYears()" :key="'src-yr-' + yr">
                                    <option :value="yr" x-text="'Tahun ' + yr"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-violet-700 mb-1.5">Cloning Ke Tahun</label>
                            <select x-model.number="cloneTargetTahun"
                                    class="w-full px-3.5 py-2.5 text-xs font-bold text-violet-800 bg-white border border-violet-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-violet-200">
                                @foreach($cloneTargetYears as $ty)
                                    <option value="{{ $ty }}">Tahun {{ $ty }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Pencarian & Pilih Semua --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="relative flex-1">
                            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input type="text" x-model="cloneSearch" placeholder="Cari nama kegiatan atau tim kerja..."
                                   class="w-full pl-9 pr-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-violet-200">
                        </div>
                        <button type="button" @click="toggleSelectAllClone()"
                                class="inline-flex items-center justify-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-xl border transition cursor-pointer shrink-0"
                                :class="allFilteredCloneSelected() ? 'bg-violet-50 text-violet-700 border-violet-200' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                            <input type="checkbox" :checked="allFilteredCloneSelected()" class="w-3.5 h-3.5 rounded border-slate-300 text-violet-600 pointer-events-none">
                            <span x-text="allFilteredCloneSelected() ? 'Batal Pilih Semua' : 'Pilih Semua (' + filteredCloneItems().length + ')'"></span>
                        </button>
                    </div>

                    {{-- Daftar Rencana Kegiatan --}}
                    <div class="border border-slate-200/80 rounded-2xl divide-y divide-slate-100 max-h-72 overflow-y-auto bg-white">
                        <template x-if="filteredCloneItems().length === 0">
                            <div class="p-8 text-center text-xs text-slate-400">
                                Tidak ada rencana kegiatan yang cocok pada tahun <span class="font-semibold" x-text="cloneSourceTahun"></span>.
                            </div>
                        </template>

                        <template x-for="item in filteredCloneItems()" :key="'clone-item-' + item.id">
                            <label class="flex items-start gap-3 p-3.5 hover:bg-violet-50/40 transition cursor-pointer"
                                   :class="isCloneSelected(item.id) ? 'bg-violet-50/50' : ''">
                                <input type="checkbox"
                                       :checked="isCloneSelected(item.id)"
                                       @change="toggleCloneItem(item.id)"
                                       class="mt-0.5 w-4 h-4 rounded border-slate-300 text-violet-600 focus:ring-violet-200 cursor-pointer">
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-bold text-slate-800 leading-snug" x-text="item.nama_kegiatan"></p>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70 shrink-0">
                                            <i data-lucide="users" class="w-3 h-3"></i>
                                            <span x-text="item.users_count + ' Petugas'"></span>
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-slate-500">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-medium" x-text="item.tim_kerja"></span>
                                        <span class="inline-flex items-center gap-1 text-slate-500">
                                            <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                            <span x-text="item.periode_label"></span>
                                        </span>
                                    </div>
                                </div>
                            </label>
                        </template>
                    </div>
                </div>

                {{-- Footer Modal --}}
                <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shrink-0">
                    <div class="text-[11px] text-slate-500">
                        Dipilih: <span class="font-bold text-violet-700" x-text="cloneSelectedIds.length"></span> kegiatan
                        (<span class="font-bold text-emerald-700" x-text="selectedClonePetugasTotal()"></span> alokasi petugas)
                    </div>
                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button" @click="openCloneModal = false"
                                class="px-4 py-2.5 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="cloneSelectedIds.length === 0 || isCloning"
                                class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-semibold text-white rounded-xl shadow-xs transition-all duration-200"
                                :class="cloneSelectedIds.length > 0 && !isCloning ? 'bg-violet-600 hover:bg-violet-700 hover:-translate-y-0.5 cursor-pointer' : 'bg-slate-300 cursor-not-allowed'">
                            <svg x-show="isCloning" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <i x-show="!isCloning" data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span x-text="isCloning ? 'Menyalin Kegiatan...' : ('Clone ' + cloneSelectedIds.length + ' Kegiatan ke ' + cloneTargetTahun)"></span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.rencanaKegiatanPage = function () {
    return {
        modalPetugas: null,
        deleteTarget: null,
        openImportModal: false,
        importTahun: {{ $tahun }},
        overrideTahun: true,
        dragOver: false,
        selectedFileName: '',
        selectedFileSize: '',
        isUploading: false,
        handleFile(file) {
            if (!file) return;
            this.selectedFileName = file.name;
            const kb = file.size / 1024;
            this.selectedFileSize = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
        },
        openCloneModal: false,
        cloneables: @json($cloneableRencanas),
        cloneSourceTahun: {{ $tahun }},
        cloneTargetTahun: {{ $tahun + 1 }},
        cloneSearch: '',
        cloneSelectedIds: [],
        isCloning: false,
        cloneSourceYears() {
            return [...new Set(this.cloneables.map(item => Number(item.tahun)))].sort((a, b) => b - a);
        },
        openClone() {
            const years = this.cloneSourceYears();
            if (years.includes({{ $tahun }})) {
                this.cloneSourceTahun = {{ $tahun }};
            } else if (years.length > 0) {
                this.cloneSourceTahun = years[0];
            } else {
                this.cloneSourceTahun = {{ $tahun }};
            }
            this.cloneTargetTahun = Number(this.cloneSourceTahun) + 1;
            this.cloneSearch = '';
            this.cloneSelectedIds = [];
            this.isCloning = false;
            this.openCloneModal = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        filteredCloneItems() {
            const q = (this.cloneSearch || '').toLowerCase().trim();
            return this.cloneables.filter(item => {
                if (Number(item.tahun) !== Number(this.cloneSourceTahun)) return false;
                if (!q) return true;
                return (item.nama_kegiatan || '').toLowerCase().includes(q)
                    || (item.tim_kerja || '').toLowerCase().includes(q);
            });
        },
        isCloneSelected(id) {
            return this.cloneSelectedIds.includes(Number(id));
        },
        toggleCloneItem(id) {
            const numId = Number(id);
            if (this.cloneSelectedIds.includes(numId)) {
                this.cloneSelectedIds = this.cloneSelectedIds.filter(i => i !== numId);
            } else {
                this.cloneSelectedIds.push(numId);
            }
        },
        allFilteredCloneSelected() {
            const items = this.filteredCloneItems();
            return items.length > 0 && items.every(item => this.cloneSelectedIds.includes(Number(item.id)));
        },
        toggleSelectAllClone() {
            const items = this.filteredCloneItems();
            const filteredIds = items.map(item => Number(item.id));
            if (this.allFilteredCloneSelected()) {
                this.cloneSelectedIds = this.cloneSelectedIds.filter(id => !filteredIds.includes(id));
            } else {
                const merged = new Set([...this.cloneSelectedIds, ...filteredIds]);
                this.cloneSelectedIds = [...merged];
            }
        },
        selectedClonePetugasTotal() {
            return this.cloneables
                .filter(item => this.cloneSelectedIds.includes(Number(item.id)))
                .reduce((sum, item) => sum + Number(item.users_count || 0), 0);
        }
    };
};
</script>
@endpush

@if($rencanas->isNotEmpty())
@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const checkBadge = `<span class="rk-check" title="Terlibat">&#10003;</span>`;
    const dashCell = `<span class="text-slate-300">—</span>`;

    const rencanaIds = @json($rencanas->pluck('id')->values()->all());
    const rencanasMeta = @json($rencanasMeta);
    const rowCache = new Map();

    const columns = [
        {
            data: 'name',
            name: 'name',
            className: 'freeze-col-1 px-3 py-2 border-r border-b border-slate-100',
            render: (data, type, row) => {
                rowCache.set(Number(row.id), row);
                const badgeClass = row.tipe === 'organik'
                    ? 'bg-indigo-50 text-indigo-600 border border-indigo-100'
                    : 'bg-emerald-50 text-emerald-700 border border-emerald-100';
                const badgeLabel = row.tipe === 'organik' ? 'Organik' : 'Mitra';
                return `
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-800 truncate">${escapeHtml(row.name)}</p>
                            <p class="text-[10px] text-slate-400 truncate">${escapeHtml(row.sub_label)}</p>
                        </div>
                        <span class="shrink-0 inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-semibold ${badgeClass}">
                            ${badgeLabel}
                        </span>
                    </div>
                `;
            }
        },
        {
            data: 'total_kegiatan',
            name: 'total_kegiatan',
            searchable: false,
            className: 'freeze-col-2 px-2 py-2 text-center border-r border-b border-slate-200/70',
            render: (data, type, row) => {
                const total = Number(data || 0);
                return `
                    <button type="button"
                        data-user-id="${row.id}"
                        title="Klik untuk melihat daftar kegiatan"
                        class="btn-detail-kegiatan inline-flex items-center justify-center min-w-[2rem] px-2.5 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200/80 hover:bg-sky-100 hover:border-sky-300 transition cursor-pointer">
                        ${total}
                    </button>
                `;
            }
        }
    ];

    rencanaIds.forEach((id) => {
        columns.push({
            data: null,
            orderable: false,
            searchable: false,
            className: 'px-2.5 py-2 text-center border-r border-slate-100 last:border-r-0',
            render: (data, type, row) => {
                if (!row._involvedSet) {
                    row._involvedSet = new Set(Array.isArray(row.involved_ids) ? row.involved_ids : []);
                }
                return row._involvedSet.has(id) ? checkBadge : dashCell;
            }
        });
    });

    $('#tbl-rencana-matriks').DataTable({
        processing: true,
        serverSide: true,
        deferRender: true,
        searchDelay: 350,
        autoWidth: false,
        dom: '<"flex flex-wrap items-center justify-between gap-3 mb-3"lf><"matrix-scroll-wrap"t><"flex flex-wrap items-center justify-between gap-3 mt-3"ip>',
        ajax: {
            url: window.location.pathname.replace(/\/+$/, '') + '/data',
            data: (d) => {
                if (Array.isArray(d.columns)) {
                    d.columns = d.columns.slice(0, 2);
                }
                return Object.assign(d, {
                    tahun: @json($tahun),
                    tipe: @json($tipe),
                    bulan: @json($bulan),
                    tim_kerja_id: @json($timKerjaId),
                });
            },
            error: (xhr) => {
                console.error('tbl-rencana-matriks Ajax error:', xhr.status, xhr.responseText);
            }
        },
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
        order: [[1, 'desc'], [0, 'asc']],
        language: {
            processing: 'Memuat data petugas...',
            search: 'Cari Petugas:',
            lengthMenu: 'Tampilkan _MENU_ petugas',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ petugas',
            infoEmpty: 'Tidak ada data petugas',
            infoFiltered: '(disaring dari _MAX_ total petugas)',
            zeroRecords: 'Tidak ada petugas yang cocok dengan pencarian',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        },
        columns: columns,
    });

    $(document).on('click', '.btn-detail-kegiatan', function () {
        const userId = Number($(this).data('user-id'));
        const row = rowCache.get(userId);
        if (!row) return;

        const kegiatans = (row.involved_ids || [])
            .map((id) => rencanasMeta[id])
            .filter(Boolean);

        window.dispatchEvent(new CustomEvent('open-petugas-modal', {
            detail: {
                id: row.id,
                name: row.name,
                tipe: row.tipe,
                sub_label: row.sub_label,
                kegiatans: kegiatans,
            }
        }));
    });

    // Efek horizontal scroll mulus (lerp + drag inertia + edge fade/scale + tombol panah) pada tabel Rencana Kegiatan
    const wrap = document.querySelector('.matrix-scroll-wrap');
    if (wrap) {
        const outer = document.createElement('div');
        outer.className = 'matrix-hscroll-outer';
        wrap.parentNode.insertBefore(outer, wrap);
        outer.appendChild(wrap);

        const fadeLeft = document.createElement('div');
        fadeLeft.className = 'matrix-hscroll-fade-left';
        const fadeRight = document.createElement('div');
        fadeRight.className = 'matrix-hscroll-fade-right';
        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'matrix-hscroll-btn prev';
        prevBtn.setAttribute('aria-label', 'Geser tabel ke kiri');
        prevBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'matrix-hscroll-btn next';
        nextBtn.setAttribute('aria-label', 'Geser tabel ke kanan');
        nextBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';

        outer.appendChild(fadeLeft);
        outer.appendChild(fadeRight);
        outer.appendChild(prevBtn);
        outer.appendChild(nextBtn);

        const updateMatrixHscroll = () => {
            const wRect = wrap.getBoundingClientRect();
            const frozenBoundary = wRect.left + 306;
            const rightBoundary = wRect.right;

            const maxScroll = Math.max(0, wrap.scrollWidth - wrap.clientWidth);
            const canLeft = wrap.scrollLeft > 4;
            const canRight = maxScroll > 4 && wrap.scrollLeft < (maxScroll - 4);

            fadeLeft.style.opacity = canLeft ? '1' : '0';
            fadeRight.style.opacity = canRight ? '1' : '0';
            prevBtn.style.display = canLeft ? 'inline-flex' : 'none';
            nextBtn.style.display = canRight ? 'inline-flex' : 'none';

            // Batch read seluruh rect header terlebih dahulu (tanpa menyentuh tbody) agar bebas layout thrashing
            const headerCells = Array.from(wrap.querySelectorAll('thead tr:nth-child(3) th'));
            const rects = headerCells.map((cell) => cell.getBoundingClientRect());

            headerCells.forEach((cell, i) => {
                const cRect = rects[i];
                const cellW = Math.max(1, cRect.width);
                const leftOverflow = Math.max(0, frozenBoundary - cRect.left);
                const rightOverflow = Math.max(0, cRect.right - rightBoundary);
                const edgeFactor = Math.max(0, Math.min(1, 1 - (Math.max(leftOverflow, rightOverflow) / (cellW * 0.9))));
                const scale = 0.88 + (0.12 * edgeFactor);
                const opacity = 0.30 + (0.70 * edgeFactor);
                cell.style.opacity = opacity.toFixed(3);
                const inner = cell.firstElementChild;
                if (inner) {
                    inner.style.transform = `scale(${scale.toFixed(3)})`;
                }
            });
        };

        let targetLeft = wrap.scrollLeft;
        let currentLeft = wrap.scrollLeft;
        let animId = null;
        let isDragging = false;
        let startX = 0;
        let dragStartScroll = 0;
        let velocity = 0;
        let lastX = 0;

        const animateLerp = () => {
            const diff = targetLeft - currentLeft;
            if (Math.abs(diff) < 0.5) {
                wrap.scrollLeft = targetLeft;
                currentLeft = targetLeft;
                updateMatrixHscroll();
                animId = null;
                return;
            }
            currentLeft += diff * 0.16;
            wrap.scrollLeft = currentLeft;
            updateMatrixHscroll();
            animId = requestAnimationFrame(animateLerp);
        };

        const scrollToTarget = (nextTarget) => {
            const maxScroll = Math.max(0, wrap.scrollWidth - wrap.clientWidth);
            targetLeft = Math.max(0, Math.min(maxScroll, nextTarget));
            if (!animId) {
                currentLeft = wrap.scrollLeft;
                animId = requestAnimationFrame(animateLerp);
            }
        };

        prevBtn.addEventListener('click', () => scrollToTarget(targetLeft - 360));
        nextBtn.addEventListener('click', () => scrollToTarget(targetLeft + 360));

        wrap.addEventListener('scroll', () => {
            if (!animId && !isDragging) {
                targetLeft = wrap.scrollLeft;
                currentLeft = wrap.scrollLeft;
            }
            updateMatrixHscroll();
        }, { passive: true });

        window.addEventListener('resize', updateMatrixHscroll, { passive: true });
        $('#tbl-rencana-matriks').on('draw.dt', () => setTimeout(updateMatrixHscroll, 30));

        wrap.addEventListener('wheel', (e) => {
            if (wrap.scrollWidth <= wrap.clientWidth) return;
            if (e.shiftKey || Math.abs(e.deltaX) > Math.abs(e.deltaY)) {
                e.preventDefault();
                const delta = e.shiftKey && Math.abs(e.deltaY) > 0 ? e.deltaY : e.deltaX;
                scrollToTarget(targetLeft + delta * 1.15);
            }
        }, { passive: false });

        wrap.addEventListener('mousedown', (e) => {
            if (e.button !== 0 || e.target.closest('button, a, input, form')) return;
            isDragging = true;
            if (animId) {
                cancelAnimationFrame(animId);
                animId = null;
            }
            startX = e.pageX;
            lastX = e.pageX;
            dragStartScroll = wrap.scrollLeft;
            velocity = 0;
        });

        window.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            e.preventDefault();
            const dx = e.pageX - startX;
            velocity = e.pageX - lastX;
            lastX = e.pageX;
            wrap.scrollLeft = dragStartScroll - dx;
            targetLeft = wrap.scrollLeft;
            currentLeft = wrap.scrollLeft;
            updateMatrixHscroll();
        });

        window.addEventListener('mouseup', () => {
            if (!isDragging) return;
            isDragging = false;
            if (Math.abs(velocity) > 1.5) {
                scrollToTarget(wrap.scrollLeft - velocity * 10);
            }
        });

        setTimeout(updateMatrixHscroll, 60);
    }
});
</script>
@endpush
@endif
