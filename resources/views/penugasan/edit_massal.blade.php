@extends('layouts.app')

@section('title', 'Edit Penugasan Massal — ' . $sub->nama)
@section('breadcrumb', ($sub->periodeKegiatan->masterKegiatan->nama_kegiatan ?? 'Kegiatan') . ' / Edit Massal')

@section('content')
@php
    $periode = $sub->periodeKegiatan;
    $master = $periode?->masterKegiatan;
    $levelMap = [
        'kecamatan' => 'Kecamatan (7 digit)',
        'desa' => 'Desa (10 digit)',
        'sls' => 'SLS (14 digit)',
        'sub_sls' => 'Sub-SLS (16 digit)',
        'nks' => 'NKS',
    ];
    $levelLabel = $levelMap[$sub->level_wilayah ?? 'kecamatan'] ?? strtoupper($sub->level_wilayah ?? 'kecamatan');
@endphp

<div class="max-w-7xl mx-auto space-y-5" x-data="editMassalSpreadsheet()" x-init="init()" @mouseup.window="stopDrag()" @copy.window="handleCopy($event)" @paste.window="handleWindowPaste($event)" @keydown.window="handleWindowKeydown($event)">
    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <a href="{{ route('kegiatan.periode.show', $periode) }}"
                       class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-600 transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>Kembali</span>
                    </a>
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[11px] font-semibold">
                        Edit Penugasan Massal
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-medium">
                        Level Wilayah: {{ $levelLabel }}
                    </span>
                </div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $sub->nama }}</h1>
                <p class="text-xs text-slate-500">
                    {{ $master?->nama_kegiatan ?? '-' }} &middot; {{ $periode?->nama_periode ?? '-' }}
                    &middot; <span class="font-medium text-slate-700">{{ count($rows) }} Petugas</span>
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <button type="button" @click="resetAll()" :disabled="saving || validating"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer disabled:opacity-50">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>
                <button type="button" @click="validateAll(true)" :disabled="saving || validating"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-xs font-semibold text-amber-800 transition cursor-pointer disabled:opacity-50">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                    <span x-text="validating ? 'Memvalidasi...' : 'Validasi'"></span>
                </button>
                <button type="button" @click="saveAll()" :disabled="saving || validating || rows.length === 0"
                        class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-xs font-semibold text-white shadow-sm transition cursor-pointer disabled:opacity-50">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                </button>
            </div>
        </div>

        {{-- Info & Stats Bar --}}
        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start sm:items-center gap-2 text-xs text-slate-600">
                <i data-lucide="table-2" class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5 sm:mt-0"></i>
                <span>
                    Kolom <strong class="text-slate-800">Target</strong>, <strong class="text-slate-800">Satuan</strong>, <strong class="text-slate-800">ID Wilayah</strong>, <strong class="text-slate-800">Translok PPL</strong>, dan <strong class="text-slate-800">Translok PML</strong> dapat diedit langsung atau <em>copy-paste</em> (<kbd class="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[10px] font-mono">Ctrl+V</kbd>) dari Excel/Spreadsheet. Kolom <strong class="text-slate-800">Nama Wilayah Tugas</strong> dikunci dan terisi otomatis dari Master Wilayah.
                </span>
            </div>
            <div class="flex items-center gap-2 shrink-0 text-[11px] font-semibold">
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                    Valid: <span x-text="stats.valid"></span>
                </span>
                <template x-if="stats.invalid > 0">
                    <button type="button" @click="showErrorModal = true"
                            class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-800 border border-rose-300 transition cursor-pointer inline-flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                        <span>Error: <span x-text="stats.invalid"></span> (Lihat Daftar)</span>
                    </button>
                </template>
                <template x-if="stats.pending > 0">
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200/70">
                        Perlu Validasi: <span x-text="stats.pending"></span>
                    </span>
                </template>
            </div>
        </div>
    </div>

    {{-- Feedback Banner --}}
    <template x-if="banner.message">
        <div class="rounded-xl border px-4 py-3 text-xs font-medium flex items-center justify-between gap-3 transition"
             :class="banner.type === 'error'
                ? 'bg-rose-50 border-rose-200 text-rose-800'
                : (banner.type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-indigo-50 border-indigo-200 text-indigo-800')">
            <span x-text="banner.message"></span>
            <button type="button" @click="banner.message = ''" class="opacity-60 hover:opacity-100 cursor-pointer">&times;</button>
        </div>
    </template>

    {{-- Spreadsheet Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        @if(empty($rows))
            <div class="p-12 text-center">
                <p class="text-sm font-medium text-slate-600">Belum ada petugas yang dialokasikan pada tahapan ini.</p>
                <a href="{{ route('penugasan.wizard', $sub) }}"
                   class="mt-3 inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 transition">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Petugas</span>
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            @if($isPersiapanOrMonev)
                                <th class="py-3 px-2 w-10 text-center border-r border-slate-200/70">Urut</th>
                            @endif
                            <th class="py-3 px-3 w-10 text-center border-r border-slate-200/70">#</th>
                            <th class="py-3 px-3.5 min-w-[210px] border-r border-slate-200/70">
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                                    <span>Nama Petugas</span>
                                </span>
                            </th>
                            <th class="py-3 px-2.5 w-28 border-r border-slate-200/70 bg-indigo-50/40 text-indigo-700">
                                Target
                            </th>
                            <th class="py-3 px-2.5 w-32 border-r border-slate-200/70 bg-indigo-50/40 text-indigo-700">
                                Satuan
                            </th>
                            @if($isPersiapanOrMonev)
                                <th class="py-3 px-2.5 min-w-[180px] border-r border-slate-200/70 bg-indigo-50/40 text-indigo-700">
                                    Jabatan / Peran
                                </th>
                            @else
                                <th class="py-3 px-2.5 min-w-[210px] border-r border-slate-200/70 bg-indigo-50/40 text-indigo-700">
                                    ID Wilayah <span class="font-normal normal-case text-indigo-500">(pisahkan koma jika &gt;1)</span>
                                </th>
                                <th class="py-3 px-3.5 min-w-[260px] border-r border-slate-200/70">
                                    <span class="inline-flex items-center gap-1.5">
                                        <i data-lucide="lock" class="w-3 h-3 text-slate-400"></i>
                                        <span>Nama Wilayah Tugas</span>
                                    </span>
                                </th>
                            @endif
                            <th class="py-3 px-2.5 w-28 border-r border-slate-200/70 bg-emerald-50/50 text-emerald-700 text-center">
                                Translok PPL
                            </th>
                            <th class="py-3 px-2.5 w-28 border-r border-slate-200/70 bg-sky-50/50 text-sky-700 text-center">
                                Translok PML
                            </th>
                            <th class="py-3 px-3 min-w-[150px]">Status Validasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80">
                        <template x-for="(row, rIdx) in rows" :key="row.row_key || row.id">
                            <tr :data-row="rIdx"
                                @if($isPersiapanOrMonev)
                                    draggable="true"
                                    @dragstart="dragIdx = rIdx"
                                    @dragover.prevent="dragOverIdx = rIdx"
                                    @dragleave="if (dragOverIdx === rIdx) dragOverIdx = null"
                                    @drop.prevent="dropRow(rIdx)"
                                    @dragend="dragIdx = null; dragOverIdx = null"
                                @endif
                                class="transition-colors"
                                :class="row.status === 'invalid' ? 'bg-rose-50/70 border-l-4 border-l-rose-500' : (dragOverIdx === rIdx ? 'bg-indigo-50/80 ring-2 ring-inset ring-indigo-300' : (row.dirty ? 'bg-amber-50/20' : 'hover:bg-slate-50/60'))">
                                @if($isPersiapanOrMonev)
                                    <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="py-2 px-2 text-center border-r border-slate-200/70 bg-slate-50/60 cursor-grab active:cursor-grabbing text-slate-400 hover:text-slate-700 select-none align-middle" title="Seret untuk mengubah urutan">
                                        <span class="font-mono text-sm leading-none">⋮⋮</span>
                                    </td>
                                @endif
                                {{-- No --}}
                                <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="py-2 px-3 text-center text-slate-400 font-mono text-[11px] border-r border-slate-200/70 bg-slate-50/60 align-middle"
                                    x-text="row.group_no || (rIdx + 1)"></td>

                                {{-- Petugas (Locked + Rowspan) --}}
                                <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="py-2 px-3.5 border-r border-slate-200/70 bg-slate-50/60 select-none align-middle">
                                    <div class="font-semibold text-slate-800 leading-tight" x-text="row.user_name"></div>
                                    <div class="text-[10px] text-slate-400 mt-0.5" x-text="row.user_role"></div>
                                </td>

                                {{-- Target (Editable + Rowspan) --}}
                                <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="p-0 border-r border-slate-200/70 relative align-middle"
                                    :class="cellClass(rIdx, 0)">
                                    <input type="text" inputmode="numeric"
                                           x-model="row.target_volume"
                                           :data-cell="`0-${rIdx}`"
                                           @mousedown="startSelect($event, rIdx, 0)"
                                           @mouseenter="dragSelect(rIdx, 0)"
                                           @focus="focusCellState(rIdx, 0)"
                                           @input="row.target_volume = String(row.target_volume).replace(/[^\d]/g, ''); markDirty(row)"
                                           @paste="handlePaste($event, rIdx, 0)"
                                           @keydown="handleKeydown($event, rIdx, 0)"
                                           class="w-full h-11 px-2.5 bg-transparent text-slate-800 font-medium text-right focus:outline-none focus:bg-indigo-50/50 focus:ring-2 focus:ring-inset focus:ring-indigo-400 transition">
                                </td>

                                {{-- Satuan (Editable + Rowspan) --}}
                                <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="p-0 border-r border-slate-200/70 relative align-middle"
                                    :class="cellClass(rIdx, 1)">
                                    <input type="text" maxlength="50"
                                           x-model="row.satuan_volume"
                                           :data-cell="`1-${rIdx}`"
                                           @mousedown="startSelect($event, rIdx, 1)"
                                           @mouseenter="dragSelect(rIdx, 1)"
                                           @focus="focusCellState(rIdx, 1)"
                                           @input="markDirty(row)"
                                           @paste="handlePaste($event, rIdx, 1)"
                                           @keydown="handleKeydown($event, rIdx, 1)"
                                           class="w-full h-11 px-2.5 bg-transparent text-slate-800 font-medium focus:outline-none focus:bg-indigo-50/50 focus:ring-2 focus:ring-inset focus:ring-indigo-400 transition">
                                </td>

                                @if($isPersiapanOrMonev)
                                    {{-- Jabatan / Peran (Editable) --}}
                                    <td class="p-0 border-r border-slate-200/70 relative"
                                        :class="cellClass(rIdx, 2)">
                                        <input type="text"
                                               x-model="row.catatan"
                                               :data-cell="`2-${rIdx}`"
                                               placeholder="PPL / PML / Panitia / Subject Matter / Kepala"
                                               @mousedown="startSelect($event, rIdx, 2)"
                                               @mouseenter="dragSelect(rIdx, 2)"
                                               @focus="focusCellState(rIdx, 2)"
                                               @input="markDirty(row)"
                                               @paste="handlePaste($event, rIdx, 2)"
                                               @keydown="handleKeydown($event, rIdx, 2)"
                                               class="w-full h-11 px-2.5 bg-transparent text-xs text-slate-800 focus:outline-none focus:bg-indigo-50/50 focus:ring-2 focus:ring-inset focus:ring-indigo-400 transition">
                                    </td>
                                @else
                                    {{-- ID Wilayah (Editable) --}}
                                    <td class="p-0 border-r border-slate-200/70 relative"
                                        :class="cellClass(rIdx, 2)">
                                        <input type="text"
                                               x-model="row.id_wilayah"
                                               :data-cell="`2-${rIdx}`"
                                               placeholder="ID SubSLS / SLS / Desa / Kec"
                                               @mousedown="startSelect($event, rIdx, 2)"
                                               @mouseenter="dragSelect(rIdx, 2)"
                                               @focus="focusCellState(rIdx, 2)"
                                               @input="markDirty(row)"
                                               @paste="handlePaste($event, rIdx, 2)"
                                               @keydown="handleKeydown($event, rIdx, 2)"
                                               class="w-full h-11 px-2.5 bg-transparent font-mono text-[11px] text-slate-800 focus:outline-none focus:bg-indigo-50/50 focus:ring-2 focus:ring-inset focus:ring-indigo-400 transition">
                                    </td>

                                    {{-- Nama Wilayah Tugas (Locked) --}}
                                    <td class="py-2 px-3.5 border-r border-slate-200/70 bg-slate-50/60 text-slate-600">
                                        <template x-if="row.wilayah_display">
                                            <span class="text-[11px] leading-snug block" x-text="row.wilayah_display"></span>
                                        </template>
                                        <template x-if="!row.wilayah_display">
                                            <span class="text-[11px] text-slate-400 italic">- Belum ada wilayah -</span>
                                        </template>
                                    </td>
                                @endif

                                {{-- Translok PPL (Editable + Rowspan) --}}
                                <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="p-0 border-r border-slate-200/70 relative align-middle"
                                    :class="cellClass(rIdx, 3)">
                                    <input type="text" inputmode="numeric"
                                           x-model="row.translok_ppl"
                                           :data-cell="`3-${rIdx}`"
                                           @mousedown="startSelect($event, rIdx, 3)"
                                           @mouseenter="dragSelect(rIdx, 3)"
                                           @focus="focusCellState(rIdx, 3)"
                                           @input="row.translok_ppl = String(row.translok_ppl).replace(/[^\d]/g, ''); markDirty(row)"
                                           @paste="handlePaste($event, rIdx, 3)"
                                           @keydown="handleKeydown($event, rIdx, 3)"
                                           class="w-full h-11 px-2.5 bg-transparent text-slate-800 font-semibold text-right focus:outline-none focus:bg-emerald-50/50 focus:ring-2 focus:ring-inset focus:ring-emerald-400 transition">
                                </td>

                                {{-- Translok PML (Editable + Rowspan) --}}
                                <td :rowspan="row.group_span || 1" x-show="row.is_first_of_group !== false" class="p-0 border-r border-slate-200/70 relative align-middle"
                                    :class="cellClass(rIdx, 4)"
                                    :title="row.pengawas_name ? ('PML: ' + row.pengawas_name) : 'Belum ada PML'">
                                    <input type="text" inputmode="numeric"
                                           x-model="row.translok_pml"
                                           :data-cell="`4-${rIdx}`"
                                           @mousedown="startSelect($event, rIdx, 4)"
                                           @mouseenter="dragSelect(rIdx, 4)"
                                           @focus="focusCellState(rIdx, 4)"
                                           @input="row.translok_pml = String(row.translok_pml).replace(/[^\d]/g, ''); markDirty(row)"
                                           @paste="handlePaste($event, rIdx, 4)"
                                           @keydown="handleKeydown($event, rIdx, 4)"
                                           class="w-full h-11 px-2.5 bg-transparent text-slate-800 font-semibold text-right focus:outline-none focus:bg-sky-50/50 focus:ring-2 focus:ring-inset focus:ring-sky-400 transition">
                                </td>

                                {{-- Status --}}
                                <td class="py-2 px-3">
                                    <template x-if="row.status === 'valid'">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Valid</span>
                                        </span>
                                    </template>
                                    <template x-if="row.status === 'pending'">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[11px] font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Belum Validasi</span>
                                        </span>
                                    </template>
                                    <template x-if="row.status === 'invalid'">
                                        <div class="text-[11px] text-rose-700 font-medium leading-snug" x-text="row.error"></div>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal Daftar Error Validasi --}}
    <div x-show="showErrorModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[2px]"
         @keydown.escape.window="showErrorModal = false">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden"
             @click.outside="showErrorModal = false">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-rose-50/60">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Ditemukan <span x-text="errorList.length"></span> Baris Bermasalah</h3>
                        <p class="text-[11px] text-slate-500">Klik salah satu baris di bawah untuk langsung menuju sel yang error.</p>
                    </div>
                </div>
                <button type="button" @click="showErrorModal = false"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-white flex items-center justify-center cursor-pointer transition">
                    &times;
                </button>
            </div>

            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                <template x-for="item in errorList" :key="item.row_key || item.id">
                    <button type="button" @click="jumpToError(item)"
                            class="w-full text-left px-5 py-3 hover:bg-rose-50/50 transition flex items-start justify-between gap-3 cursor-pointer group">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-mono text-[10px] font-bold"
                                      x-text="`Baris #${item.rowIdx + 1}`"></span>
                                <span class="text-xs font-semibold text-slate-800" x-text="item.user_name"></span>
                            </div>
                            <p class="text-[11px] text-rose-700 font-medium" x-text="item.error"></p>
                        </div>
                        <span class="text-[11px] font-semibold text-indigo-600 opacity-70 group-hover:opacity-100 shrink-0 mt-0.5">
                            Perbaiki &rarr;
                        </span>
                    </button>
                </template>
            </div>

            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" @click="showErrorModal = false"
                        class="h-8 px-4 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function editMassalSpreadsheet() {
    const initialRows = @json($rows);
    const isPersiapanOrMonev = @json($isPersiapanOrMonev);
    const cols = isPersiapanOrMonev
        ? ['target_volume', 'satuan_volume', 'catatan', 'translok_ppl', 'translok_pml']
        : ['target_volume', 'satuan_volume', 'id_wilayah', 'translok_ppl', 'translok_pml'];

    return {
        rows: [],
        originalSnapshot: '',
        validating: false,
        saving: false,
        showErrorModal: false,
        dragIdx: null,
        dragOverIdx: null,
        banner: { type: 'info', message: '' },
        selStart: null,
        selEnd: null,
        isDragging: false,
        flashedCells: {},

        init() {
            this.originalSnapshot = JSON.stringify(initialRows);
            this.rows = initialRows.map(r => ({
                ...r,
                dirty: false,
                status: 'valid',
                error: '',
                error_fields: [],
            }));
        },

        get stats() {
            let valid = 0, invalid = 0, pending = 0;
            for (const r of this.rows) {
                if (r.status === 'invalid') invalid++;
                else if (r.status === 'pending') pending++;
                else valid++;
            }
            return { valid, invalid, pending };
        },

        get errorList() {
            return this.rows
                .map((r, idx) => ({ ...r, rowIdx: idx }))
                .filter(r => r.status === 'invalid');
        },

        markDirty(row) {
            row.dirty = true;
            row.status = 'pending';
            row.error = '';
            row.error_fields = [];
        },

        resetAll() {
            const parsed = JSON.parse(this.originalSnapshot);
            this.rows = parsed.map(r => ({
                ...r,
                dirty: false,
                status: 'valid',
                error: '',
                error_fields: [],
            }));
            this.showErrorModal = false;
            this.banner = { type: 'info', message: 'Perubahan direset ke data awal.' };
        },

        handleKeydown(e, rIdx, cIdx) {
            if (e.key === 'ArrowDown' || e.key === 'Enter') {
                e.preventDefault();
                this.focusCell(rIdx + 1, cIdx);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                this.focusCell(rIdx - 1, cIdx);
            }
        },

        focusCell(rIdx, cIdx) {
            if (rIdx < 0 || rIdx >= this.rows.length || cIdx < 0 || cIdx >= cols.length) return;
            this.selStart = { r: rIdx, c: cIdx };
            this.selEnd = { r: rIdx, c: cIdx };
            const el = document.querySelector(`[data-cell="${cIdx}-${rIdx}"]`);
            if (el) {
                el.focus();
                el.select();
            }
        },

        focusCellState(rIdx, cIdx) {
            if (!this.isDragging) {
                this.selStart = { r: rIdx, c: cIdx };
                this.selEnd = { r: rIdx, c: cIdx };
            }
        },

        startSelect(e, rIdx, cIdx) {
            if (e.shiftKey && this.selStart) {
                e.preventDefault();
                this.selEnd = { r: rIdx, c: cIdx };
                window.getSelection()?.removeAllRanges();
                return;
            }
            this.selStart = { r: rIdx, c: cIdx };
            this.selEnd = { r: rIdx, c: cIdx };
            this.isDragging = true;
        },

        dragSelect(rIdx, cIdx) {
            if (!this.isDragging) return;
            this.selEnd = { r: rIdx, c: cIdx };
            if (this.hasMultiSelection()) {
                window.getSelection()?.removeAllRanges();
            }
        },

        stopDrag() {
            this.isDragging = false;
        },

        getSelectionBounds() {
            if (!this.selStart || !this.selEnd) return null;
            return {
                minR: Math.min(this.selStart.r, this.selEnd.r),
                maxR: Math.max(this.selStart.r, this.selEnd.r),
                minC: Math.min(this.selStart.c, this.selEnd.c),
                maxC: Math.max(this.selStart.c, this.selEnd.c),
            };
        },

        hasMultiSelection() {
            const b = this.getSelectionBounds();
            return b ? (b.maxR > b.minR || b.maxC > b.minC) : false;
        },

        cellClass(rIdx, cIdx) {
            const key = `${cIdx}-${rIdx}`;
            if (this.flashedCells[key]) {
                return 'bg-indigo-100/80 ring-2 ring-inset ring-indigo-400';
            }
            const row = this.rows[rIdx];
            const colKey = cols[cIdx];
            if (row && row.status === 'invalid' && Array.isArray(row.error_fields) && row.error_fields.includes(colKey)) {
                return 'bg-rose-100/90 ring-2 ring-inset ring-rose-500 text-rose-900';
            }
            const b = this.getSelectionBounds();
            if (b && this.hasMultiSelection() && rIdx >= b.minR && rIdx <= b.maxR && cIdx >= b.minC && cIdx <= b.maxC) {
                return 'bg-indigo-50/70 ring-1 ring-inset ring-indigo-300';
            }
            return '';
        },

        flashCell(rIdx, cIdx) {
            const key = `${cIdx}-${rIdx}`;
            this.flashedCells[key] = true;
            setTimeout(() => {
                delete this.flashedCells[key];
            }, 700);
        },

        parseTsvMatrix(text) {
            const normalized = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n');
            const lines = normalized.split('\n');
            if (lines.length > 1 && lines[lines.length - 1] === '') {
                lines.pop();
            }
            return lines.map(line => line.split('\t').map(cell => {
                let v = cell.trim();
                if (v.startsWith('"') && v.endsWith('"') && v.length >= 2) {
                    v = v.slice(1, -1).replace(/""/g, '"').trim();
                }
                return v;
            }));
        },

        applyCellValue(rIdx, cIdx, rawVal) {
            if (rIdx < 0 || rIdx >= this.rows.length || cIdx < 0 || cIdx >= cols.length) return;
            const row = this.rows[rIdx];
            const key = cols[cIdx];
            if (key === 'target_volume' || key === 'translok_ppl' || key === 'translok_pml') {
                const num = parseInt(String(rawVal).replace(/[^\d]/g, ''), 10);
                row[key] = Number.isNaN(num) ? 0 : num;
            } else {
                row[key] = String(rawVal).trim();
            }
            row.dirty = true;
            row.status = 'pending';
            row.error = '';
            row.error_fields = [];
            this.flashCell(rIdx, cIdx);
        },

        handleCopy(e) {
            if (!this.hasMultiSelection()) return;
            const b = this.getSelectionBounds();
            const lines = [];
            for (let r = b.minR; r <= b.maxR; r++) {
                const cells = [];
                for (let c = b.minC; c <= b.maxC; c++) {
                    cells.push(this.rows[r][cols[c]] ?? '');
                }
                lines.push(cells.join('\t'));
            }
            e.preventDefault();
            e.clipboardData?.setData('text/plain', lines.join('\n'));
            this.banner = { type: 'info', message: `${(b.maxR - b.minR + 1) * (b.maxC - b.minC + 1)} sel disalin ke clipboard.` };
        },

        handleWindowKeydown(e) {
            if (!this.hasMultiSelection()) return;
            if (e.key === 'Delete' || e.key === 'Backspace') {
                e.preventDefault();
                const b = this.getSelectionBounds();
                for (let r = b.minR; r <= b.maxR; r++) {
                    for (let c = b.minC; c <= b.maxC; c++) {
                        this.applyCellValue(r, c, cols[c] === 'target_volume' ? 1 : '');
                    }
                }
            }
        },

        handleWindowPaste(e) {
            if (e.target && e.target.closest('input[data-cell]')) return;
            if (!this.selStart) return;
            const b = this.getSelectionBounds();
            this.handlePaste(e, b ? b.minR : this.selStart.r, b ? b.minC : this.selStart.c);
        },

        handlePaste(e, startRow, startCol) {
            const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            if (!text) return;

            const matrix = this.parseTsvMatrix(text);
            const isSingleValue = matrix.length === 1 && matrix[0].length === 1;

            if (isSingleValue && this.hasMultiSelection()) {
                e.preventDefault();
                const b = this.getSelectionBounds();
                const val = matrix[0][0];
                for (let r = b.minR; r <= b.maxR; r++) {
                    for (let c = b.minC; c <= b.maxC; c++) {
                        this.applyCellValue(r, c, val);
                    }
                }
                return;
            }

            if (isSingleValue && !text.includes('\n') && !text.includes('\t')) {
                return; // Biarkan paste normal di dalam 1 sel
            }

            e.preventDefault();
            e.stopPropagation();

            matrix.forEach((lineCells, rOffset) => {
                const targetRowIdx = startRow + rOffset;
                if (targetRowIdx >= this.rows.length) return;
                lineCells.forEach((val, cOffset) => {
                    const targetColIdx = startCol + cOffset;
                    if (targetColIdx >= cols.length) return;
                    this.applyCellValue(targetRowIdx, targetColIdx, val);
                });
            });
        },

        dropRow(targetIdx) {
            if (this.dragIdx === null || this.dragIdx === targetIdx) {
                this.dragOverIdx = null;
                return;
            }
            const moved = this.rows.splice(this.dragIdx, 1)[0];
            this.rows.splice(targetIdx, 0, moved);
            this.dragIdx = null;
            this.dragOverIdx = null;
        },

        jumpToError(item) {
            this.showErrorModal = false;
            const firstField = (item.error_fields && item.error_fields[0]) || 'id_wilayah';
            const cIdx = Math.max(0, cols.indexOf(firstField));
            const rIdx = item.rowIdx;

            this.$nextTick(() => {
                const rowEl = document.querySelector(`tr[data-row="${rIdx}"]`);
                if (rowEl) {
                    rowEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                setTimeout(() => {
                    this.focusCell(rIdx, cIdx);
                    this.flashCell(rIdx, cIdx);
                }, 180);
            });
        },

        async validateAll(showToast = false) {
            if (this.rows.length === 0) return true;
            this.validating = true;
            try {
                const res = await fetch('{{ route('penugasan.edit-massal.validate', $sub) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        rows: this.rows.map(r => ({
                            row_key: r.row_key,
                            id: r.id,
                            is_first_of_group: r.is_first_of_group !== false,
                            target_volume: r.target_volume,
                            satuan_volume: r.satuan_volume,
                            id_wilayah: r.id_wilayah,
                            catatan: r.catatan,
                            translok_ppl: r.translok_ppl,
                            translok_pml: r.translok_pml,
                        })),
                    }),
                });

                const data = await res.json();
                if (!res.ok) {
                    this.banner = { type: 'error', message: data.message || 'Gagal memvalidasi data.' };
                    return false;
                }

                const byKey = new Map((data.results || []).map(item => [String(item.row_key || item.id), item]));
                let allValid = true;
                for (const r of this.rows) {
                    const check = byKey.get(String(r.row_key || r.id));
                    if (!check) continue;
                    r.wilayah_display = check.wilayah_display || '';
                    if (check.code_normalized !== undefined && check.valid) {
                        r.id_wilayah = check.code_normalized;
                    }
                    if (check.valid) {
                        r.status = 'valid';
                        r.error = '';
                        r.error_fields = [];
                    } else {
                        r.status = 'invalid';
                        r.error = check.error || 'Data tidak valid';
                        r.error_fields = check.error_fields || ['id_wilayah'];
                        allValid = false;
                    }
                }

                if (!allValid) {
                    this.showErrorModal = true;
                }

                if (showToast) {
                    this.banner = allValid
                        ? { type: 'success', message: 'Semua baris valid dan siap disimpan.' }
                        : { type: 'error', message: `Terdapat ${this.stats.invalid} baris yang belum valid.` };
                }
                return allValid;
            } catch (err) {
                this.banner = { type: 'error', message: 'Koneksi gagal saat validasi.' };
                return false;
            } finally {
                this.validating = false;
            }
        },

        async saveAll() {
            const isOk = await this.validateAll(false);
            if (!isOk) {
                this.banner = { type: 'error', message: `Simpan dibatalkan: masih ada ${this.stats.invalid} baris bermasalah.` };
                return;
            }

            this.saving = true;
            try {
                const res = await fetch('{{ route('penugasan.edit-massal.save', $sub) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        rows: this.rows.map(r => ({
                            row_key: r.row_key,
                            id: r.id,
                            is_first_of_group: r.is_first_of_group !== false,
                            target_volume: r.target_volume,
                            satuan_volume: r.satuan_volume,
                            id_wilayah: r.id_wilayah,
                            catatan: r.catatan,
                            translok_ppl: r.translok_ppl,
                            translok_pml: r.translok_pml,
                        })),
                    }),
                });

                const data = await res.json();
                if (!res.ok || !data.ok) {
                    this.banner = { type: 'error', message: data.message || 'Gagal menyimpan perubahan.' };
                    return;
                }

                this.banner = { type: 'success', message: data.message || 'Berhasil disimpan!' };
                window.location.href = data.redirect || '{{ route('kegiatan.periode.show', $periode) }}';
            } catch (err) {
                this.banner = { type: 'error', message: 'Terjadi kesalahan jaringan saat menyimpan.' };
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endpush
@endsection
