@extends('layouts.app')

@section('title', 'Misi Lapangan')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<style>
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        padding: 0.35rem 0.75rem;
        font-size: 0.75rem;
        color: #334155;
        outline: none;
    }
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        font-size: 0.75rem;
        color: #64748b;
        padding: 0.75rem 1rem;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #0f766e !important;
        color: #ffffff !important;
        border: 1px solid #0f766e !important;
        border-radius: 0.65rem;
    }
    table.dataTable.no-footer { border-bottom: 1px solid #f1f5f9; }
    table.dataTable thead th.text-center,
    table.dataTable tbody td.text-center { text-align: center !important; }
    .misi-ease {
        transition: all 0.32s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .misi-card-hover:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px -12px rgba(15, 23, 42, 0.10);
    }
    @keyframes misiFadeSlideUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .misi-stagger {
        animation: misiFadeSlideUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    @media (prefers-reduced-motion: reduce) {
        .misi-ease, .misi-card-hover:hover, .misi-stagger {
            transition: none !important;
            transform: none !important;
            animation: none !important;
        }
    }
</style>
@endpush

@section('content')
<div x-data="misiLapanganApp()" x-init="init()" class="max-w-7xl mx-auto space-y-6">
    {{-- Header Pastel Lega & Elegan --}}
    <div class="misi-stagger bg-gradient-to-br from-emerald-50/70 via-white to-sky-50/70 rounded-3xl border border-emerald-200/60 shadow-2xs p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="flex items-start sm:items-center gap-4">
            <span class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-white text-emerald-600 border border-emerald-200/80 shadow-2xs shrink-0">
                <i data-lucide="compass" class="w-6 h-6"></i>
            </span>
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100/80 text-emerald-800 border border-emerald-200/70 text-[10px] font-bold uppercase tracking-wider">Misi Lapangan</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-sky-100/80 text-sky-800 border border-sky-200/70 text-[10px] font-bold">Min. {{ $minJam }} Jam &bull; Rp {{ number_format($tarifTransport, 0, ',', '.') }}</span>
                </div>
                <h1 class="text-xl font-bold text-slate-800 tracking-tight">Kombinasi Pekerjaan &amp; Pengajuan Translok</h1>
                <p class="text-xs text-slate-500 leading-relaxed max-w-2xl">
                    Gabungkan beberapa alokasi pekerjaan pada tanggal yang sama dengan titik berangkat &amp; pulang dari <strong class="text-slate-700">Kantor BPS Kab. Wonosobo (Rojoimo)</strong>.
                </p>
            </div>
        </div>

        <div class="inline-flex items-center gap-1.5 bg-white/90 p-1.5 rounded-2xl border border-slate-200/80 shadow-2xs self-start lg:self-auto">
            <button type="button" @click="tab = 'saya'"
                class="misi-ease px-4 py-2.5 rounded-xl text-xs font-bold cursor-pointer"
                :class="tab === 'saya' ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50'">
                Misi Saya
            </button>
            @if($canApprove)
            <button type="button" @click="tab = 'approval'"
                class="misi-ease inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold cursor-pointer"
                :class="tab === 'approval' ? 'bg-indigo-600 text-white shadow-xs' : 'text-indigo-700 hover:bg-indigo-50'">
                <span>Persetujuan Ketua Tim</span>
                @php $pendingCnt = $pendingApprovals->where('status', 'Menunggu Persetujuan')->count(); @endphp
                @if($pendingCnt > 0)
                    <span class="px-2 py-0.5 rounded-full bg-amber-300 text-amber-950 text-[10px] font-extrabold">{{ $pendingCnt }}</span>
                @endif
            </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="misi-stagger p-4 rounded-2xl bg-emerald-50/90 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2.5">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="misi-stagger p-4 rounded-2xl bg-rose-50/90 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2.5">
            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- TAB 1: PENGAJUAN & RIWAYAT MISI SAYA --}}
    <div x-show="tab === 'saya'" x-transition:enter="misi-ease" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6">
        {{-- Form Builder Misi Lapangan --}}
        <div class="misi-stagger bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-6 sm:p-7 space-y-6" style="animation-delay: 40ms;">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-5 border-b border-slate-100">
                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200/70 text-[10px] font-bold">
                        <i data-lucide="map-pin" class="w-3 h-3"></i>
                        <span>Asal &amp; Pulang Terkunci: Kantor BPS Kab. Wonosobo (Rojoimo)</span>
                    </span>
                    <h2 class="text-base font-bold text-slate-800">Rancang Misi Lapangan Baru</h2>
                </div>
                <div class="flex items-center gap-3 bg-slate-50/80 px-4 py-2.5 rounded-2xl border border-slate-200/80">
                    <label class="text-xs font-bold text-slate-600">Tanggal Misi:</label>
                    <input type="date" x-model="tanggalMisi" @change="loadTasks()"
                        class="border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-bold text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-sky-200">
                </div>
            </div>

            <div x-show="loadingTasks" class="py-10 text-center text-xs text-slate-400">
                <span class="inline-block animate-pulse">Memuat daftar alokasi pekerjaan Anda...</span>
            </div>

            <div x-show="!loadingTasks && tasks.length === 0" class="py-10 text-center text-xs text-slate-400 italic bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
                Tidak ada alokasi penugasan yang aktif pada tanggal misi yang dipilih.
            </div>

            {{-- Langkah 1: Daftar Pilihan Pekerjaan --}}
            <div x-show="!loadingTasks && tasks.length > 0" class="space-y-3.5">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-bold text-slate-700 flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 inline-flex items-center justify-center text-[10px] font-extrabold">1</span>
                        <span>Pilih Pekerjaan yang Dikombinasikan, Desa Tujuan &amp; Target Satuan</span>
                    </div>
                    <span class="text-[11px] font-semibold text-slate-400" x-text="selectedTasks.length + ' pekerjaan dipilih'"></span>
                </div>

                <div class="space-y-3">
                    <template x-for="task in tasks.filter(t => t.overlaps_date || t.selected)" :key="task.penugasan_id">
                        <div class="misi-ease misi-card-hover p-4 sm:p-5 rounded-2xl border"
                             :class="task.selected ? 'bg-gradient-to-r from-indigo-50/50 via-white to-sky-50/40 border-indigo-300 ring-1 ring-indigo-200/80' : (task.overlaps_date ? 'bg-white border-slate-200/90 hover:border-slate-300' : 'bg-slate-50/70 border-slate-200/70 opacity-80')">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <label class="flex items-start gap-3.5 cursor-pointer flex-1">
                                    <input type="checkbox" x-model="task.selected" @change="onTaskSelectionChange()"
                                        class="mt-1 w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-xs text-slate-800" x-text="task.kegiatan_nama + ' — ' + task.tahapan_nama"></span>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border"
                                                  :class="task.overlaps_date ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-slate-100 text-slate-500 border-slate-200'"
                                                  x-text="task.overlaps_date ? 'Sesuai Tanggal' : 'Di Luar Rentang'"></span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 flex flex-wrap gap-x-2 gap-y-0.5">
                                            <span>Periode: <strong class="text-slate-700" x-text="task.periode_nama"></strong></span>
                                            <span>&bull;</span>
                                            <span>Estimasi: <strong class="text-indigo-700" x-text="task.estimasi_jam_per_satuan + ' jam/' + task.satuan_volume"></strong></span>
                                            <span>&bull;</span>
                                            <span>Tim: <span x-text="task.tim_kerja_nama"></span></span>
                                        </div>
                                    </div>
                                </label>

                                <div x-show="task.selected"
                                     x-transition:enter="misi-ease"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     class="grid grid-cols-1 sm:grid-cols-2 gap-3 lg:w-[470px] shrink-0 text-xs">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">
                                            Desa Tujuan
                                            <span x-show="task.needs_desa_confirmation" class="text-amber-600">(Konfirmasi Desa)</span>
                                        </label>
                                        <select x-model="task.selected_desa_iddesa" @change="recalculate()"
                                            class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                            <option value="">-- Pilih Desa Tujuan --</option>
                                            <template x-for="d in task.desas" :key="d.iddesa">
                                                <option :value="d.iddesa" x-text="d.nama + ' (Kec. ' + d.kecamatan + ')'"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1" x-text="'Target Dikerjakan (' + task.satuan_volume + ')'"></label>
                                        <input type="number" min="1" x-model.number="task.jumlah_satuan" @input="recalculate()"
                                            class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-200">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Langkah 2 & 3: Sumber Anggaran & Rangkuman Perhitungan --}}
            <div x-show="selectedTasks.length > 0"
                 x-transition:enter="misi-ease"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="pt-5 border-t border-slate-100 space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-end">
                    <div class="lg:col-span-2 space-y-2">
                        <label class="text-xs font-bold text-slate-700 flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 inline-flex items-center justify-center text-[10px] font-extrabold">2</span>
                            <span>Pilih Sumber Anggaran Translok (Menentukan Ketua Tim Approver)</span>
                        </label>
                        <select x-model="sumberAnggaranKey"
                            class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-semibold bg-slate-50/80 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200">
                            <option value="">-- Pilih Sumber Anggaran Tahapan --</option>
                            <template x-for="opt in budgetOptions" :key="opt.key">
                                <option :value="opt.key" :disabled="(opt.sisa_kuota_hari ?? 0) <= 0" x-text="opt.label + ' (Approver: ' + opt.ketua_tim + ')'"></option>
                            </template>
                        </select>
                        <template x-if="selectedBudgetOption">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                <span class="px-2.5 py-1 rounded-lg border"
                                      :class="(selectedBudgetOption.sisa_kuota_hari ?? 0) > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                      x-text="'Kuota Translok: Sisa ' + (selectedBudgetOption.sisa_kuota_hari ?? 0) + ' dari ' + (selectedBudgetOption.kuota_hari ?? 0) + ' hari (Terpakai: ' + (selectedBudgetOption.terpakai_hari ?? 0) + ' hari)'"></span>
                                <span x-show="(selectedBudgetOption.sisa_kuota_hari ?? 0) <= 0" class="text-rose-600">
                                    Kuota translok pada tahapan ini sudah habis!
                                </span>
                            </div>
                        </template>
                        <p x-show="budgetOptions.length === 0" class="text-[11px] text-rose-600 font-semibold">
                            Tahapan yang dipilih belum memiliki POK Translok yang disandingkan. Hubungi Ketua Tim / Admin.
                        </p>
                    </div>

                    <div class="flex lg:justify-end">
                        <button type="button" @click="recalculate()" :disabled="calculating"
                            class="misi-ease active:scale-[0.98] inline-flex items-center gap-2 px-5 py-2.5 min-h-[42px] rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 text-xs font-bold cursor-pointer">
                            <i data-lucide="calculator" class="w-4 h-4"></i>
                            <span x-text="calculating ? 'Menghitung...' : 'Hitung Ulang Jarak & Waktu'"></span>
                        </button>
                    </div>
                </div>

                {{-- Hasil Perhitungan Rute --}}
                <div x-show="calcResult"
                     x-transition:enter="misi-ease"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="p-5 rounded-2xl border space-y-4"
                     :class="calcResult?.memenuhi_syarat ? 'bg-gradient-to-br from-emerald-50/60 via-white to-sky-50/40 border-emerald-200/80' : 'bg-gradient-to-br from-amber-50/60 via-white to-rose-50/30 border-amber-200/80'">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-xs font-bold" :class="calcResult?.memenuhi_syarat ? 'text-emerald-800' : 'text-amber-800'">
                            <span class="w-6 h-6 rounded-full inline-flex items-center justify-center text-white text-[11px]"
                                  :class="calcResult?.memenuhi_syarat ? 'bg-emerald-500' : 'bg-amber-500'"
                                  x-text="calcResult?.memenuhi_syarat ? '✓' : '!'"></span>
                            <span x-text="calcResult?.memenuhi_syarat ? 'Memenuhi Syarat Translok (≥ ' + (calcResult?.min_jam || 5) + ' Jam)' : 'Belum Memenuhi Syarat Translok (Minimal ' + (calcResult?.min_jam || 5) + ' Jam)'"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 text-xs">
                            <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 font-bold text-slate-700 shadow-2xs">
                                Jarak: <span x-text="(calcResult?.total_jarak_km || 0) + ' km'"></span>
                            </span>
                            <span class="px-3 py-1.5 rounded-xl bg-white border border-indigo-200/80 font-bold text-indigo-700 shadow-2xs">
                                Total: <span x-text="(calcResult?.total_waktu_jam || 0) + ' jam'"></span>
                                <span class="font-normal text-slate-400" x-text="'(' + (calcResult?.total_waktu_perjalanan_jam || 0) + 'j jalan + ' + (calcResult?.total_waktu_pekerjaan_jam || 0) + 'j kerja)'"></span>
                            </span>
                            <span class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-bold shadow-2xs">
                                Rp <span x-text="new Intl.NumberFormat('id-ID').format(calcResult?.tarif_transport || 0)"></span>
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto bg-white rounded-2xl border border-slate-200/80">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-slate-50/90 border-b border-slate-200 text-slate-500 uppercase font-bold">
                                    <th class="py-2.5 px-3.5">#</th>
                                    <th class="py-2.5 px-3.5">Rute Perjalanan</th>
                                    <th class="py-2.5 px-3.5">Pekerjaan</th>
                                    <th class="py-2.5 px-3.5 text-right">Jarak</th>
                                    <th class="py-2.5 px-3.5 text-right">Waktu Jalan</th>
                                    <th class="py-2.5 px-3.5 text-right">Waktu Kerja</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="leg in (calcResult?.legs || [])" :key="leg.urutan">
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-2.5 px-3.5 font-mono text-slate-400" x-text="leg.urutan"></td>
                                        <td class="py-2.5 px-3.5 font-semibold text-slate-700" x-text="leg.dari + ' → ' + leg.ke"></td>
                                        <td class="py-2.5 px-3.5 text-slate-600" x-text="leg.kegiatan"></td>
                                        <td class="py-2.5 px-3.5 text-right font-semibold" x-text="leg.jarak_km + ' km'"></td>
                                        <td class="py-2.5 px-3.5 text-right text-indigo-700 font-semibold" x-text="leg.waktu_perjalanan_jam + ' jam'"></td>
                                        <td class="py-2.5 px-3.5 text-right text-emerald-700 font-semibold" x-text="leg.waktu_kerja_jam + ' jam'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="button" @click="submitMisi()" :disabled="submitting || !calcResult?.memenuhi_syarat || !sumberAnggaranKey || (selectedBudgetOption && (selectedBudgetOption.sisa_kuota_hari ?? 0) <= 0)"
                            class="misi-ease active:scale-[0.98] inline-flex items-center gap-2 px-6 py-3 min-h-[44px] rounded-2xl text-xs font-bold shadow-xs"
                            :class="(calcResult?.memenuhi_syarat && sumberAnggaranKey && (!selectedBudgetOption || (selectedBudgetOption.sisa_kuota_hari ?? 0) > 0)) ? 'bg-slate-800 hover:bg-slate-900 text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed'">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            <span x-text="submitting ? 'Mengirim...' : 'Ajukan Misi Lapangan'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Riwayat Pengajuan Misi Saya --}}
        <div class="misi-stagger bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden" style="animation-delay: 80ms;">
            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800">Riwayat Pengajuan Misi Lapangan Saya</h3>
                <span class="text-[11px] font-semibold text-slate-400">{{ $myMisis->count() }} pengajuan</span>
            </div>
            <div class="p-4 overflow-x-auto">
                <table id="tbl-riwayat-misi" class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                            <th class="py-3.5 px-5">Tanggal</th>
                            <th class="py-3.5 px-5">Kombinasi Pekerjaan &amp; Desa</th>
                            <th class="py-3.5 px-5">Sumber Anggaran &amp; Approver</th>
                            <th class="py-3.5 px-5 text-right">Jarak / Waktu</th>
                            <th class="py-3.5 px-5 text-right">Translok</th>
                            <th class="py-3.5 px-5 text-center">Status</th>
                            <th class="py-3.5 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myMisis as $m)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-5 font-semibold text-slate-700 whitespace-nowrap">{{ $m->tanggal_misi->format('d/m/Y') }}</td>
                                <td class="py-3.5 px-5 space-y-1">
                                    @foreach($m->items as $it)
                                        <div class="text-[11px]">
                                            <span class="font-bold text-slate-800">{{ $it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} ({{ $it->penugasan?->subKegiatan?->nama ?? '-' }})</span>
                                            <span class="text-slate-500">&mdash; Desa {{ $it->desa_nama }}, Kec. {{ $it->kecamatan_nama }} ({{ $it->jumlah_satuan }} sat &times; {{ $it->estimasi_jam_per_satuan }}j)</span>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="py-3.5 px-5 text-[11px]">
                                    <div class="font-semibold text-slate-700">{{ $m->formatSumberAnggaranLabel() }}</div>
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ number_format((float) $m->total_jarak_km, 2, ',', '.') }} km</div>
                                    <div class="text-[11px] text-indigo-700 font-bold">{{ number_format((float) $m->total_waktu_jam, 2, ',', '.') }} jam</div>
                                </td>
                                <td class="py-3.5 px-5 text-right font-bold text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format((float) $m->nominal_transport, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-5 text-center">
                                    @php
                                        $badge = match($m->status) {
                                            'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'Ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                    @endphp
                                    <span class="inline-block px-3 py-1 rounded-full border text-[10px] font-bold {{ $badge }}">{{ $m->status }}</span>
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    @if($m->status !== 'Disetujui' || auth()->user()->isAdmin())
                                        <button type="button"
                                            @click="openDeleteModal({{ $m->id }}, '{{ $m->tanggal_misi->format('d/m/Y') }}', '{{ addslashes($m->pokItem?->uraian_rincian ?? '') }}')"
                                            title="Hapus Pengajuan"
                                            class="misi-ease inline-flex items-center justify-center w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/70 cursor-pointer">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @else
                                        <span class="text-[11px] text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-slate-400 italic">Belum ada pengajuan misi lapangan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: PERSETUJUAN KETUA TIM --}}
    @if($canApprove)
    <div x-show="tab === 'approval'" x-cloak x-transition:enter="misi-ease" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-indigo-50/60 via-white to-sky-50/40 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Daftar Persetujuan Misi Lapangan</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Menampilkan pengajuan Misi Lapangan yang menggunakan anggaran tahapan Tim Kerja Anda.</p>
        </div>
        <div class="p-4 overflow-x-auto">
            <table id="tbl-approval-misi" class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-3.5 px-5">Petugas &amp; Tanggal</th>
                        <th class="py-3.5 px-5">Rute &amp; Pekerjaan</th>
                        <th class="py-3.5 px-5">Sumber Anggaran</th>
                        <th class="py-3.5 px-5 text-right">Jarak / Waktu</th>
                        <th class="py-3.5 px-5 text-center">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingApprovals as $ap)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $ap->user?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $ap->tanggal_misi->format('d/m/Y') }}</div>
                            </td>
                            <td class="py-3.5 px-5 space-y-1">
                                @foreach($ap->items as $it)
                                    <div class="text-[11px]">
                                        <span class="font-bold text-slate-800">{{ $it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} ({{ $it->penugasan?->subKegiatan?->nama ?? '-' }})</span>
                                        <span class="text-slate-500">&mdash; Desa {{ $it->desa_nama }}, Kec. {{ $it->kecamatan_nama }} ({{ $it->jumlah_satuan }} sat)</span>
                                    </div>
                                @endforeach
                            </td>
                            <td class="py-3.5 px-5 text-[11px] text-slate-700 font-semibold">
                                @php
                                    $apPeriodeId = $ap->subKegiatan?->periode_kegiatan_id ?? $ap->items->first()?->penugasan?->subKegiatan?->periode_kegiatan_id;
                                    $apEditTahapanUrl = $apPeriodeId ? route('kegiatan.periode.show', ['periode' => $apPeriodeId]) : '#';
                                @endphp
                                <div>{{ $ap->formatSumberAnggaranLabel() }}</div>
                                @if(!$ap->hasSuratTugas())
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-semibold">
                                            <i data-lucide="alert-triangle" class="w-3 h-3 shrink-0"></i>
                                            <span>Belum ada No. Surat Tugas</span>
                                        </span>
                                        @if($apPeriodeId)
                                            <a href="{{ $apEditTahapanUrl }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold transition">
                                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                                <span>Edit Tahapan</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="font-semibold">{{ number_format((float) $ap->total_jarak_km, 2, ',', '.') }} km</div>
                                <div class="text-[11px] text-indigo-700 font-bold">{{ number_format((float) $ap->total_waktu_jam, 2, ',', '.') }} jam</div>
                            </td>
                            <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                @if($ap->status === 'Menunggu Persetujuan')
                                    <div class="inline-flex items-center gap-2">
                                        @if(!$ap->hasSuratTugas())
                                            <button type="button"
                                                @click="openApproveWarningModal({{ $ap->id }}, '{{ addslashes($ap->user?->name ?? '-') }}', '{{ $ap->tanggal_misi->format('d/m/Y') }}', '{{ addslashes($ap->formatSumberAnggaranLabel()) }}', '{{ $apEditTahapanUrl }}')"
                                                class="misi-ease active:scale-[0.97] px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer shadow-2xs">
                                                Setujui
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('misi-lapangan.approve', $ap) }}">
                                                @csrf
                                                <button type="submit" class="misi-ease active:scale-[0.97] px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer shadow-2xs">Setujui</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('misi-lapangan.reject', $ap) }}">
                                            @csrf
                                            <button type="submit" class="misi-ease active:scale-[0.97] px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold cursor-pointer">Tolak</button>
                                        </form>
                                    </div>
                                @elseif($ap->status === 'Disetujui')
                                    <div class="inline-flex items-center gap-2">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Disetujui</span>
                                        <form method="POST" action="{{ route('misi-lapangan.reject', $ap) }}"
                                            onsubmit="return optimaConfirm(event, 'Ubah status Misi Lapangan ini menjadi Ditolak? Alokasi transport yang terkait akan dibatalkan.', 'Ubah ke Ditolak', 'danger', 'Ya, Tolak')">
                                            @csrf
                                            <button type="submit" class="misi-ease active:scale-[0.97] px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-bold cursor-pointer">
                                                Ubah ke Ditolak
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">{{ $ap->status }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-400 italic">Belum ada pengajuan untuk tim Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- MODAL KONFIRMASI HAPUS RIWAYAT PENGAJUAN --}}
    <div x-show="deleteModal.open" x-cloak
         x-transition:enter="misi-ease"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="misi-ease"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div @click.away="deleteModal.open = false"
             x-transition:enter="misi-ease"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-rose-50/80 via-white to-amber-50/50 border-b border-slate-100 flex items-center gap-3.5">
                <span class="w-10 h-10 rounded-2xl bg-rose-100/80 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Hapus Pengajuan Misi Lapangan?</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="'Tanggal Misi: ' + deleteModal.tanggal"></p>
                </div>
            </div>
            <div class="p-6 space-y-3 text-xs text-slate-600">
                <p>Anda yakin ingin menghapus pengajuan Misi Lapangan tanggal <strong x-text="deleteModal.tanggal"></strong> ini?</p>
                <div x-show="deleteModal.anggaran && deleteModal.anggaran !== '-'" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] font-semibold text-slate-700" x-text="'Sumber Anggaran: ' + deleteModal.anggaran"></div>
            </div>
            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="deleteModal.open = false"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-600 cursor-pointer">
                    Batal
                </button>
                <form method="POST" :action="'{{ url('/misi-lapangan') }}/' + deleteModal.id">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="misi-ease active:scale-[0.98] inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL PERINGATAN SURAT TUGAS SAAT MENYETUJUI MISI --}}
    <div x-show="approveWarningModal.open" x-cloak
         x-transition:enter="misi-ease"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="misi-ease"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div @click.away="approveWarningModal.open = false"
             x-transition:enter="misi-ease"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-amber-50/90 via-white to-orange-50/50 border-b border-slate-100 flex items-center gap-3.5">
                <span class="w-10 h-10 rounded-2xl bg-amber-100/80 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Nomor Surat Tugas Belum Diisi</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="approveWarningModal.petugas + ' • ' + approveWarningModal.tanggal"></p>
                </div>
            </div>
            <div class="p-6 space-y-3 text-xs text-slate-600 leading-relaxed">
                <p>Tahapan kegiatan ini sebaiknya memiliki <strong>Nomor Surat Tugas</strong> terlebih dahulu agar laporan perjalanan dinas dapat di-generate dengan sempurna.</p>
                <div class="p-3 rounded-2xl bg-amber-50/60 border border-amber-200/70 text-[11px] font-semibold text-amber-900" x-text="approveWarningModal.anggaran"></div>
            </div>
            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                <button type="button" @click="approveWarningModal.open = false"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-600 cursor-pointer">
                    Batal
                </button>
                <a x-show="approveWarningModal.editTahapanUrl && approveWarningModal.editTahapanUrl !== '#'"
                   :href="approveWarningModal.editTahapanUrl"
                   class="misi-ease inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                    <span>Edit Tahapan</span>
                </a>
                <form method="POST" :action="'{{ url('/misi-lapangan') }}/' + approveWarningModal.id + '/approve'">
                    @csrf
                    <button type="submit"
                        class="misi-ease active:scale-[0.98] inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Tetap Setujui</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function misiLapanganApp() {
    return {
        tab: 'saya',
        tanggalMisi: '{{ now()->format("Y-m-d") }}',
        loadingTasks: false,
        calculating: false,
        submitting: false,
        tasks: [],
        sumberAnggaranKey: '',
        calcResult: null,
        deleteModal: {
            open: false,
            id: null,
            tanggal: '',
            anggaran: '',
        },
        approveWarningModal: {
            open: false,
            id: null,
            petugas: '',
            tanggal: '',
            anggaran: '',
            editTahapanUrl: '#',
        },

        init() {
            this.loadTasks();
        },

        openDeleteModal(id, tanggal, anggaran) {
            this.deleteModal = { open: true, id, tanggal, anggaran };
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },

        openApproveWarningModal(id, petugas, tanggal, anggaran, editTahapanUrl) {
            this.approveWarningModal = { open: true, id, petugas, tanggal, anggaran, editTahapanUrl };
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },

        get selectedTasks() {
            return (this.tasks || []).filter(t => t.selected);
        },

        get budgetOptions() {
            const seen = new Set();
            const opts = [];
            this.selectedTasks.forEach(t => {
                (t.budget_options || []).forEach(b => {
                    const key = b.sub_kegiatan_id + ':' + b.pok_item_id;
                    if (!seen.has(key)) {
                        seen.add(key);
                        opts.push({ ...b, key });
                    }
                });
            });
            return opts;
        },

        get selectedBudgetOption() {
            return (this.budgetOptions || []).find(o => o.key === this.sumberAnggaranKey) || null;
        },

        async loadTasks() {
            this.loadingTasks = true;
            this.calcResult = null;
            this.sumberAnggaranKey = '';
            try {
                const url = @json(route('misi-lapangan.form-options')) + '?tanggal_misi=' + encodeURIComponent(this.tanggalMisi || '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.tasks = (data.tasks || []).map(t => ({
                    ...t,
                    selected: false,
                    selected_desa_iddesa: (!t.needs_desa_confirmation && t.desas?.length === 1) ? t.desas[0].iddesa : '',
                    jumlah_satuan: 1,
                }));
            } finally {
                this.loadingTasks = false;
                this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
            }
        },

        onTaskSelectionChange() {
            const opts = this.budgetOptions;
            if (!opts.some(o => o.key === this.sumberAnggaranKey)) {
                this.sumberAnggaranKey = opts.length === 1 ? opts[0].key : '';
            }
            this.recalculate();
        },

        async recalculate() {
            const readyItems = this.selectedTasks
                .filter(t => t.selected_desa_iddesa && (Number(t.jumlah_satuan) || 0) >= 1)
                .map(t => ({
                    penugasan_id: t.penugasan_id,
                    desa_iddesa: t.selected_desa_iddesa,
                    jumlah_satuan: Number(t.jumlah_satuan) || 1,
                }));

            if (readyItems.length === 0 || readyItems.length !== this.selectedTasks.length) {
                this.calcResult = null;
                return;
            }

            this.calculating = true;
            try {
                const res = await fetch(@json(route('misi-lapangan.calculate')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ items: readyItems }),
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.calcResult = data;
                }
            } finally {
                this.calculating = false;
            }
        },

        async submitMisi() {
            if (!this.calcResult?.memenuhi_syarat || !this.sumberAnggaranKey) return;
            this.submitting = true;
            try {
                const items = this.selectedTasks.map(t => ({
                    penugasan_id: t.penugasan_id,
                    desa_iddesa: t.selected_desa_iddesa,
                    jumlah_satuan: Number(t.jumlah_satuan) || 1,
                }));
                const res = await fetch(@json(route('misi-lapangan.store')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        tanggal_misi: this.tanggalMisi,
                        sumber_anggaran_key: this.sumberAnggaranKey,
                        items,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal mengajukan Misi Lapangan.');
                }
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dtLang = {
        emptyTable: 'Belum ada data.',
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
        infoEmpty: '0 data',
        paginate: { previous: '‹', next: '›' }
    };
    if (document.getElementById('tbl-riwayat-misi') && $('#tbl-riwayat-misi tbody tr td[colspan]').length === 0) {
        $('#tbl-riwayat-misi').DataTable({ pageLength: 10, order: [[0, 'desc']], language: dtLang });
    }
    if (document.getElementById('tbl-approval-misi') && $('#tbl-approval-misi tbody tr td[colspan]').length === 0) {
        $('#tbl-approval-misi').DataTable({ pageLength: 10, order: [[0, 'desc']], language: dtLang });
    }
});
</script>
@endpush
