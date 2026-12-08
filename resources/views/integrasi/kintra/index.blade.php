@extends('layouts.app')

@section('title', 'Integrasi KINTRA - OPTIMA 3307')

@section('content')
<div x-data="kintraPage()" class="max-w-full mx-auto space-y-5">
    {{-- Header & Status Koneksi --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 shrink-0">
                <i data-lucide="link-2" class="w-5 h-5"></i>
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg font-bold text-slate-800 tracking-tight">Integrasi KINTRA BPS</h1>
                    @if($health['ok'])
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Terhubung ke KINTRA
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80" title="{{ $health['message'] }}">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            KINTRA Tidak Terjangkau
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Sinkronisasi kegiatan, Grade kinerja (A–E), rekomendasi survei, peringatan blacklist, dan riwayat nilai petugas (Organik &amp; Mitra).
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('integrasi.kintra.sync-officers') }}" class="inline">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl shadow-2xs transition cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Sync Master Nilai &amp; Grade Petugas</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Peringatan ramah jika KINTRA tidak terjangkau --}}
    @if(!$health['ok'])
        <div class="bg-amber-50/90 border border-amber-200 rounded-2xl p-4 flex items-start gap-3 text-xs text-amber-900">
            <i data-lucide="wifi-off" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold">Koneksi ke API KINTRA sedang bermasalah</p>
                <p class="text-amber-800 mt-0.5">{{ $health['message'] }} Data nilai yang sudah pernah disinkronkan tetap tersimpan dan dapat dilihat di bawah.</p>
            </div>
        </div>
    @endif

    {{-- Tabs --}}
    <div class="flex items-center gap-2 border-b border-slate-200/80 pb-3">
        <button type="button" @click="tab = 'kegiatan'"
            :class="tab === 'kegiatan' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer">
            Daftar Kegiatan &amp; Kirim/Sinkron ke KINTRA ({{ $kegiatans->count() }})
        </button>
        <button type="button" @click="tab = 'petugas'"
            :class="tab === 'petugas' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
            class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer">
            Nilai &amp; Status KINTRA (Organik &amp; Mitra) ({{ $syncedUsers->total() }})
        </button>
    </div>

    {{-- TAB 1: Daftar Kegiatan & Checklist Sinkronisasi --}}
    <div x-show="tab === 'kegiatan'" class="space-y-4">
        <x-filter-toggle :active="request()->anyFilled(['tahun', 'tim_kerja_id', 'search'])" mb="mb-2">
            <form method="GET" action="{{ route('integrasi.kintra.index') }}" class="bg-white border border-slate-200/80 rounded-2xl p-4 flex flex-wrap items-center gap-3 shadow-2xs">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama kegiatan..." class="flex-1 min-w-[200px] text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <select name="tahun" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <option value="">Semua Tahun</option>
                    @foreach($tahunList as $th)
                        <option value="{{ $th }}" {{ $tahun == $th ? 'selected' : '' }}>{{ $th }}</option>
                    @endforeach
                </select>
                <select name="tim_kerja_id" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <option value="">Semua Tim Kerja</option>
                    @foreach($timKerjas as $tim)
                        <option value="{{ $tim->id }}" {{ $timKerjaId == $tim->id ? 'selected' : '' }}>{{ $tim->nama }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer">Filter</button>
                <a href="{{ route('integrasi.kintra.index') }}" class="px-3 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
            </form>
        </x-filter-toggle>

        <form method="POST" action="{{ route('integrasi.kintra.sync-activities') }}" class="bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden">
            @csrf
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/60">
                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" @change="toggleAllKegiatan($event.target.checked)" class="rounded border-slate-300 text-indigo-600">
                        <span>Pilih Semua</span>
                    </label>
                    <span class="text-xs text-slate-500">(<span x-text="selectedMasters.length"></span> kegiatan dicentang)</span>
                </div>
                <button type="submit" :disabled="selectedMasters.length === 0"
                    :class="selectedMasters.length === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700 cursor-pointer'"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-indigo-600 text-white rounded-xl shadow-2xs transition">
                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                    <span>Kirim &amp; Sinkronkan Kegiatan Terpilih</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                            <th class="py-3 px-4 w-10 text-center">Pilih</th>
                            <th class="py-3 px-4">Kegiatan OPTIMA</th>
                            <th class="py-3 px-4">Status KINTRA &amp; Ringkasan</th>
                            <th class="py-3 px-4 text-right">Nilai Kegiatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($kegiatans as $m)
                            @php
                                $sum = is_array($m->kintra_summary_json) ? $m->kintra_summary_json : [];
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-4 text-center">
                                    <input type="checkbox" name="master_ids[]" value="{{ $m->id }}"
                                        x-model="selectedMasters"
                                        class="keg-checkbox rounded border-slate-300 text-indigo-600 cursor-pointer">
                                </td>
                                <td class="py-3 px-4">
                                    <p class="font-bold text-slate-800">{{ $m->nama }}</p>
                                    @if($m->nama_lengkap)
                                        <p class="text-[11px] text-slate-500">{{ $m->nama_lengkap }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-700">{{ $m->tahun }}</span>
                                        <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-700">{{ $m->timKerja?->nama ?? '-' }}</span>
                                        <span class="px-2 py-0.5 text-[10px] rounded-full bg-sky-50 text-sky-700">{{ $m->periodes_count }} periode</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    @if($m->kintra_activity_id)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                            ID KINTRA #{{ $m->kintra_activity_id }}
                                            @if($m->kintra_synced_at) &bull; {{ $m->kintra_synced_at->format('d/m/Y H:i') }} @endif
                                        </span>
                                        @if(!empty($sum))
                                            <p class="text-[11px] text-slate-600 mt-1">
                                                Tim: <strong>{{ $sum['total_teams'] ?? '-' }}</strong> &bull;
                                                Evaluasi: <strong>{{ $sum['total_evaluations'] ?? 0 }}</strong> &bull;
                                                Rata-rata: <strong>{{ $sum['average_score'] ?? '-' }}</strong>
                                            </p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500">
                                            Belum dikirim ke KINTRA
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if($m->kintra_activity_id)
                                        <button type="button"
                                            @click="openActivityScores('{{ route('integrasi.kintra.activity-scores', $m) }}', @js($m->nama_lengkap ?: $m->nama))"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 text-[11px] font-bold transition cursor-pointer">
                                            <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i>
                                            <span>Lihat Nilai</span>
                                        </button>
                                    @else
                                        <span class="text-[11px] text-slate-400 italic">Kirim dulu</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400">Tidak ada kegiatan yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    {{-- TAB 2: Nilai & Status Pegawai Organik / Mitra dari KINTRA --}}
    <div x-show="tab === 'petugas'" x-cloak class="space-y-4">
        <x-filter-toggle :active="request()->anyFilled(['officer_tipe', 'officer_grade', 'officer_status', 'officer_search'])" mb="mb-2">
            <form method="GET" action="{{ route('integrasi.kintra.index') }}" class="bg-white border border-slate-200/80 rounded-2xl p-4 flex flex-wrap items-center gap-3 shadow-2xs">
                <input type="text" name="officer_search" value="{{ $officerSearch }}" placeholder="Cari nama, NIP, SOBAT ID, email..." class="flex-1 min-w-[200px] text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <select name="officer_tipe" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <option value="">Semua Tipe (Organik &amp; Mitra)</option>
                    <option value="mitra" {{ $officerTipe === 'mitra' ? 'selected' : '' }}>Mitra</option>
                    <option value="organik" {{ $officerTipe === 'organik' ? 'selected' : '' }}>Pegawai Organik</option>
                </select>
                <select name="officer_grade" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <option value="">Semua Grade</option>
                    @foreach(['A', 'B', 'C', 'D', 'E'] as $gr)
                        <option value="{{ $gr }}" {{ $officerGrade === $gr ? 'selected' : '' }}>Grade {{ $gr }}</option>
                    @endforeach
                </select>
                <select name="officer_status" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <option value="">Semua Status</option>
                    <option value="recommended" {{ $officerStatus === 'recommended' ? 'selected' : '' }}>Recommended</option>
                    <option value="blacklisted" {{ $officerStatus === 'blacklisted' ? 'selected' : '' }}>Blacklisted</option>
                </select>
                <button type="submit" class="px-4 py-2 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer">Filter</button>
                <a href="{{ route('integrasi.kintra.index') }}" class="px-3 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
            </form>
        </x-filter-toggle>

        <div class="bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                            <th class="py-3 px-4">Petugas &amp; Identitas</th>
                            <th class="py-3 px-4">Tipe / Unit</th>
                            <th class="py-3 px-4 text-center">Grade</th>
                            <th class="py-3 px-4 text-center">Skor</th>
                            <th class="py-3 px-4">Rekomendasi &amp; Status</th>
                            <th class="py-3 px-4 text-right">Riwayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($syncedUsers as $u)
                            @php
                                $gradeColor = match ($u->kintra_grade) {
                                    'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'B' => 'bg-sky-50 text-sky-700 border-sky-200',
                                    'C' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'D', 'E' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-4">
                                    <p class="font-bold text-slate-800">{{ $u->name }}</p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ $u->tipe === 'organik' ? ('NIP: ' . ($u->nip ?: '-')) : ('SOBAT: ' . ($u->masterMitra?->sobat_id ?? $u->id_sobat ?? '-')) }}
                                    </p>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md {{ $u->tipe === 'organik' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $u->tipe === 'organik' ? 'Pegawai Organik' : 'Mitra' }}
                                    </span>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $u->tipe === 'organik' ? ($u->timKerja?->nama ?? 'Wonosobo') : ('Kec. ' . $u->kecamatanAsalNama()) }}
                                    </p>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold border {{ $gradeColor }}">
                                        {{ $u->kintra_grade ?: '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center font-bold text-slate-700">
                                    {{ $u->kintra_score !== null ? number_format((float) $u->kintra_score, 2) : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($u->kintra_is_blacklisted)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                                <i data-lucide="alert-octagon" class="w-3 h-3"></i>
                                                Blacklisted
                                            </span>
                                        @endif
                                        @if($u->kintra_is_recommended)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i data-lucide="thumbs-up" class="w-3 h-3"></i>
                                                Recommended
                                            </span>
                                        @endif
                                        @if($u->kintra_recommendation)
                                            <span class="text-[11px] text-slate-600">{{ $u->kintra_recommendation }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" @click="openHistory('{{ route('integrasi.kintra.officer', $u) }}', @js($u->name))"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 text-[11px] font-bold cursor-pointer">
                                        <i data-lucide="history" class="w-3.5 h-3.5"></i>
                                        <span>Riwayat Nilai</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-400">
                                    Belum ada data nilai dari KINTRA. Klik <strong>Sync Master Nilai &amp; Grade Petugas</strong> atau sinkronkan kegiatan terlebih dahulu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($syncedUsers->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $syncedUsers->links() }}
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Lihat Nilai Kegiatan KINTRA --}}
    <div x-show="activityModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-4xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[90vh] flex flex-col" x-if="activityModal">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/80 via-sky-50/50 to-white border-b border-slate-100 flex items-center justify-between">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-indigo-100 text-indigo-800">Rekap Nilai Kegiatan KINTRA</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-1" x-text="activityModal.title"></h3>
                </div>
                <button type="button" @click="activityModal = null" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-4 text-xs">
                <p x-show="activityModal.loading" class="text-center py-8 text-slate-500 font-semibold">Mengambil rekap nilai dari KINTRA...</p>
                <template x-if="!activityModal.loading">
                    <div class="space-y-4">
                        <template x-if="activityModal.error">
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 font-medium" x-text="activityModal.error"></div>
                        </template>

                        <template x-if="activityModal.summary">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                                    <span class="text-[10px] font-bold uppercase text-slate-400">Total Tim</span>
                                    <p class="text-base font-extrabold text-slate-800 mt-0.5" x-text="activityModal.summary.total_teams ?? '-'"></p>
                                </div>
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                                    <span class="text-[10px] font-bold uppercase text-slate-400">Total Evaluasi</span>
                                    <p class="text-base font-extrabold text-slate-800 mt-0.5" x-text="activityModal.summary.total_evaluations ?? '-'"></p>
                                </div>
                                <div class="p-3 rounded-2xl bg-indigo-50/70 border border-indigo-200/80">
                                    <span class="text-[10px] font-bold uppercase text-indigo-700">Rata-rata Skor</span>
                                    <p class="text-base font-extrabold text-indigo-900 mt-0.5" x-text="activityModal.summary.average_score ?? '-'"></p>
                                </div>
                                <div class="p-3 rounded-2xl bg-emerald-50/70 border border-emerald-200/80">
                                    <span class="text-[10px] font-bold uppercase text-emerald-700">Petugas Terevaluasi</span>
                                    <p class="text-base font-extrabold text-emerald-900 mt-0.5" x-text="activityModal.recap.length"></p>
                                </div>
                            </div>
                        </template>

                        <div class="border border-slate-200 rounded-2xl overflow-x-auto">
                            <table class="w-full text-left border-collapse text-[11px]">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                    <tr>
                                        <th class="p-2.5">Petugas</th>
                                        <th class="p-2.5">Role / Kec</th>
                                        <th class="p-2.5 text-center">Nilai Tim</th>
                                        <th class="p-2.5 text-center">Nilai Organik</th>
                                        <th class="p-2.5 text-center">Gap</th>
                                        <th class="p-2.5 text-center">Final</th>
                                        <th class="p-2.5 text-center">Grade</th>
                                        <th class="p-2.5 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-if="activityModal.recap.length === 0">
                                        <tr><td colspan="8" class="p-6 text-center text-slate-400">Belum ada data rekap nilai pada kegiatan ini di KINTRA.</td></tr>
                                    </template>
                                    <template x-for="(r, idx) in activityModal.recap" :key="'rec-' + idx">
                                        <tr class="hover:bg-slate-50/60">
                                            <td class="p-2.5 font-bold text-slate-800" x-text="r.name || r.officer_name || r.email || '-'"></td>
                                            <td class="p-2.5 text-slate-600" x-text="(r.role || '-') + (r.district ? ' • ' + r.district : '')"></td>
                                            <td class="p-2.5 text-center" x-text="r.team_score ?? '-'"></td>
                                            <td class="p-2.5 text-center" x-text="r.organik_score ?? '-'"></td>
                                            <td class="p-2.5 text-center" x-text="r.score_gap ?? '-'"></td>
                                            <td class="p-2.5 text-center font-bold text-slate-800" x-text="r.final_score ?? '-'"></td>
                                            <td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-extrabold" x-text="r.grade || '-'"></span></td>
                                            <td class="p-2.5 text-center" x-text="r.eval_status || '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal Riwayat Nilai KINTRA --}}
    <div x-show="historyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[88vh] flex flex-col" x-if="historyModal">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/80 to-white border-b border-slate-100 flex items-center justify-between">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-indigo-100 text-indigo-800">Riwayat Nilai KINTRA</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-1" x-text="historyModal.title"></h3>
                </div>
                <button type="button" @click="historyModal = null" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 overflow-y-auto space-y-4 text-xs">
                <p x-show="historyModal.loading" class="text-center py-6 text-slate-500 font-semibold">Mengambil riwayat nilai dari KINTRA...</p>
                <template x-if="!historyModal.loading">
                    <div class="space-y-3">
                        <template x-if="historyModal.history.length === 0">
                            <p class="text-center py-6 text-slate-400">Belum ada riwayat evaluasi kegiatan pada KINTRA.</p>
                        </template>
                        <template x-for="(h, idx) in historyModal.history" :key="'kh-' + idx">
                            <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/60 flex items-center justify-between gap-3">
                                <div>
                                    <p class="font-bold text-slate-800" x-text="h.activity_name || h.activity || 'Kegiatan'"></p>
                                    <p class="text-[11px] text-slate-500" x-text="(h.year ? 'Tahun ' + h.year : '') + (h.role ? ' • ' + h.role : '') + (h.eval_status ? ' • Status: ' + h.eval_status : '')"></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="inline-block px-2.5 py-0.5 rounded-lg bg-indigo-100 text-indigo-800 font-extrabold" x-text="'Grade ' + (h.grade || '-')"></span>
                                    <p class="text-[11px] font-bold text-slate-700 mt-1" x-text="'Skor: ' + (h.final_score ?? h.score ?? '-')"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
window.kintraPage = function () {
    return {
        tab: @js(request()->anyFilled(['officer_tipe', 'officer_grade', 'officer_status', 'officer_search', 'officer_page']) ? 'petugas' : 'kegiatan'),
        selectedMasters: [],
        historyModal: null,
        activityModal: null,

        toggleAllKegiatan(checked) {
            if (checked) {
                this.selectedMasters = Array.from(document.querySelectorAll('.keg-checkbox')).map(el => el.value);
            } else {
                this.selectedMasters = [];
            }
        },

        async openActivityScores(url, title) {
            this.activityModal = { title, loading: true, error: null, summary: null, recap: [] };
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (!data.ok) {
                    this.activityModal.error = data.message || 'Gagal mengambil rekap nilai.';
                }
                this.activityModal.summary = data.summary || null;
                this.activityModal.recap = Array.isArray(data.recap) ? data.recap : [];
            } catch (e) {
                this.activityModal.error = 'Gagal terhubung ke server.';
            } finally {
                this.activityModal.loading = false;
                this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
            }
        },

        async openHistory(url, name) {
            this.historyModal = { title: name, loading: true, history: [] };
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.historyModal.history = Array.isArray(data.history) ? data.history : [];
            } catch (e) {
                this.historyModal.history = [];
            } finally {
                this.historyModal.loading = false;
                this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
            }
        }
    };
};
</script>
@endsection
