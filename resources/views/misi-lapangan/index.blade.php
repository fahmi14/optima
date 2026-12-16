@extends('layouts.app')

@section('title', 'Misi Lapangan')

@section('content')
<div x-data="misiLapanganApp()" x-init="init()" class="max-w-7xl mx-auto space-y-5">
    {{-- Header --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200/70 shrink-0">
                <i data-lucide="compass" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Misi Lapangan (Kombinasi Pekerjaan)</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kombinasikan beberapa pekerjaan di tanggal yang sama dari <strong>Kantor BPS Kab. Wonosobo (Rojoimo)</strong>. Syarat translok (Rp {{ number_format($tarifTransport, 0, ',', '.') }}): total waktu perjalanan + pengerjaan minimal <strong>{{ $minJam }} jam</strong>.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="tab = 'saya'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                :class="tab === 'saya' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                Misi Saya
            </button>
            @if($canApprove)
            <button type="button" @click="tab = 'approval'"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                :class="tab === 'approval' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100'">
                <span>Persetujuan Ketua Tim</span>
                @php $pendingCnt = $pendingApprovals->where('status', 'Menunggu Persetujuan')->count(); @endphp
                @if($pendingCnt > 0)
                    <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-extrabold">{{ $pendingCnt }}</span>
                @endif
            </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">{{ session('error') }}</div>
    @endif

    {{-- TAB 1: PENGAJUAN & RIWAYAT MISI SAYA --}}
    <div x-show="tab === 'saya'" class="space-y-5">
        {{-- Form Builder Misi Lapangan --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Buat Pengajuan Misi Lapangan</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Titik berangkat &amp; pulang dikunci dari <strong>Kantor BPS Kab. Wonosobo (Rojoimo, Kec. Wonosobo)</strong>.</p>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <label class="font-semibold text-slate-700">Tanggal Misi:</label>
                    <input type="date" x-model="tanggalMisi" @change="loadTasks()"
                        class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-400">
                </div>
            </div>

            <div x-show="loadingTasks" class="py-6 text-center text-xs text-slate-400">Memuat daftar alokasi pekerjaan...</div>

            <div x-show="!loadingTasks && tasks.length === 0" class="py-8 text-center text-xs text-slate-400 italic">
                Anda belum memiliki alokasi penugasan aktif.
            </div>

            {{-- Daftar Pilihan Pekerjaan --}}
            <div x-show="!loadingTasks && tasks.length > 0" class="space-y-3">
                <div class="text-xs font-bold text-slate-700">1. Pilih Pekerjaan yang Dikombinasikan, Desa Tujuan &amp; Jumlah Target Satuan:</div>
                <div class="space-y-2.5">
                    <template x-for="(task, tIdx) in tasks" :key="task.penugasan_id">
                        <div class="p-4 rounded-2xl border transition"
                             :class="task.selected ? 'bg-indigo-50/40 border-indigo-300 ring-1 ring-indigo-200' : (task.overlaps_date ? 'bg-white border-slate-200 hover:border-slate-300' : 'bg-slate-50/60 border-slate-200/70 opacity-75')">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                                <label class="flex items-start gap-3 cursor-pointer flex-1">
                                    <input type="checkbox" x-model="task.selected" @change="onTaskSelectionChange()"
                                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <div class="space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold text-xs text-slate-800" x-text="task.kegiatan_nama + ' — ' + task.tahapan_nama"></span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                  :class="task.overlaps_date ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
                                                  x-text="task.overlaps_date ? 'Sesuai Tanggal Misi' : 'Di Luar Rentang Tanggal'"></span>
                                        </div>
                                        <div class="text-[11px] text-slate-500">
                                            Periode: <strong x-text="task.periode_nama"></strong> &bull;
                                            Estimasi: <strong x-text="task.estimasi_jam_per_satuan + ' jam/' + task.satuan_volume"></strong> &bull;
                                            Tim: <span x-text="task.tim_kerja_nama"></span>
                                        </div>
                                    </div>
                                </label>

                                <div x-show="task.selected" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 lg:w-[460px] shrink-0 text-xs">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1">
                                            Desa Tujuan
                                            <span x-show="task.needs_desa_confirmation" class="text-amber-600">(Konfirmasi Desa)</span>
                                        </label>
                                        <select x-model="task.selected_desa_iddesa" @change="recalculate()"
                                            class="w-full border border-slate-200 rounded-xl px-2.5 py-2 text-xs bg-white font-semibold focus:outline-none focus:ring-1 focus:ring-indigo-400">
                                            <option value="">-- Pilih Desa Tujuan --</option>
                                            <template x-for="d in task.desas" :key="d.iddesa">
                                                <option :value="d.iddesa" x-text="d.nama + ' (Kec. ' + d.kecamatan + ')'"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 mb-1" x-text="'Target Dikerjakan (' + task.satuan_volume + ')'"></label>
                                        <input type="number" min="1" x-model.number="task.jumlah_satuan" @input="recalculate()"
                                            class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 bg-white focus:outline-none focus:ring-1 focus:ring-indigo-400">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Sumber Anggaran & Rangkuman Perhitungan --}}
            <div x-show="selectedTasks.length > 0" class="pt-4 border-t border-slate-100 space-y-4">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700">2. Pilih Sumber Anggaran Translok (Menentukan Ketua Tim Approver)</label>
                        <select x-model="sumberAnggaranKey"
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-400">
                            <option value="">-- Pilih Sumber Anggaran Tahapan --</option>
                            <template x-for="opt in budgetOptions" :key="opt.key">
                                <option :value="opt.key" x-text="opt.label + ' (Approver: ' + opt.ketua_tim + ')'"></option>
                            </template>
                        </select>
                        <p x-show="budgetOptions.length === 0" class="text-[11px] text-rose-600 font-semibold">
                            Tahapan yang dipilih belum memiliki POK Translok yang disandingkan. Hubungi Ketua Tim / Admin.
                        </p>
                    </div>

                    <div class="flex items-end justify-end h-full">
                        <button type="button" @click="recalculate()" :disabled="calculating"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold cursor-pointer transition">
                            <i data-lucide="calculator" class="w-4 h-4"></i>
                            <span x-text="calculating ? 'Menghitung...' : 'Hitung Ulang Jarak & Waktu'"></span>
                        </button>
                    </div>
                </div>

                {{-- Hasil Perhitungan Rute --}}
                <div x-show="calcResult" class="p-4 rounded-2xl border space-y-3"
                     :class="calcResult?.memenuhi_syarat ? 'bg-emerald-50/50 border-emerald-200' : 'bg-amber-50/50 border-amber-200'">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-xs font-bold" :class="calcResult?.memenuhi_syarat ? 'text-emerald-900' : 'text-amber-900'">
                            <span x-text="calcResult?.memenuhi_syarat ? '✓ Memenuhi Syarat Translok (≥ ' + (calcResult?.min_jam || 5) + ' Jam)' : '✕ Belum Memenuhi Syarat Translok (Minimal ' + (calcResult?.min_jam || 5) + ' Jam)'"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-bold text-slate-700">
                                Total Jarak: <span x-text="(calcResult?.total_jarak_km || 0) + ' km'"></span>
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-bold text-indigo-700">
                                Total Waktu: <span x-text="(calcResult?.total_waktu_jam || 0) + ' jam'"></span>
                                <span class="font-normal text-slate-400" x-text="'(' + (calcResult?.total_waktu_perjalanan_jam || 0) + 'j jalan + ' + (calcResult?.total_waktu_pekerjaan_jam || 0) + 'j kerja)'"></span>
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold">
                                Translok: Rp <span x-text="new Intl.NumberFormat('id-ID').format(calcResult?.tarif_transport || 0)"></span>
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto bg-white rounded-xl border border-slate-200/80">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase font-bold">
                                    <th class="py-2 px-3">#</th>
                                    <th class="py-2 px-3">Rute Perjalanan</th>
                                    <th class="py-2 px-3">Pekerjaan</th>
                                    <th class="py-2 px-3 text-right">Jarak</th>
                                    <th class="py-2 px-3 text-right">Waktu Jalan</th>
                                    <th class="py-2 px-3 text-right">Waktu Kerja</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="leg in (calcResult?.legs || [])" :key="leg.urutan">
                                    <tr>
                                        <td class="py-2 px-3 font-mono text-slate-400" x-text="leg.urutan"></td>
                                        <td class="py-2 px-3 font-semibold text-slate-700" x-text="leg.dari + ' → ' + leg.ke"></td>
                                        <td class="py-2 px-3 text-slate-600" x-text="leg.kegiatan"></td>
                                        <td class="py-2 px-3 text-right font-semibold" x-text="leg.jarak_km + ' km'"></td>
                                        <td class="py-2 px-3 text-right text-indigo-700 font-semibold" x-text="leg.waktu_perjalanan_jam + ' jam'"></td>
                                        <td class="py-2 px-3 text-right text-emerald-700 font-semibold" x-text="leg.waktu_kerja_jam + ' jam'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="button" @click="submitMisi()" :disabled="submitting || !calcResult?.memenuhi_syarat || !sumberAnggaranKey"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold transition shadow-xs"
                            :class="(calcResult?.memenuhi_syarat && sumberAnggaranKey) ? 'bg-slate-800 hover:bg-slate-900 text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed'">
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span x-text="submitting ? 'Mengirim...' : 'Ajukan Misi Lapangan'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Riwayat Pengajuan Misi Saya --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">Riwayat Pengajuan Misi Lapangan Saya</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Kombinasi Pekerjaan &amp; Desa</th>
                            <th class="py-3 px-4">Sumber Anggaran &amp; Approver</th>
                            <th class="py-3 px-4 text-right">Jarak / Waktu</th>
                            <th class="py-3 px-4 text-right">Translok</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($myMisis as $m)
                            <tr class="hover:bg-slate-50/60">
                                <td class="py-3 px-4 font-semibold text-slate-700 whitespace-nowrap">{{ $m->tanggal_misi->format('d/m/Y') }}</td>
                                <td class="py-3 px-4 space-y-1">
                                    @foreach($m->items as $it)
                                        <div class="text-[11px]">
                                            <span class="font-bold text-slate-800">{{ $it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} ({{ $it->penugasan?->subKegiatan?->nama ?? '-' }})</span>
                                            <span class="text-slate-500">&mdash; Desa {{ $it->desa_nama }}, Kec. {{ $it->kecamatan_nama }} ({{ $it->jumlah_satuan }} sat &times; {{ $it->estimasi_jam_per_satuan }}j)</span>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="py-3 px-4 text-[11px]">
                                    <div class="font-semibold text-slate-700">{{ $m->pokItem?->uraian_rincian ?? '-' }}</div>
                                    <div class="text-slate-400">Ketua Tim: {{ $m->approverTimKerja?->ketua_tim ?: ($m->approverTimKerja?->nama ?? '-') }}</div>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ number_format((float) $m->total_jarak_km, 2, ',', '.') }} km</div>
                                    <div class="text-[11px] text-indigo-700 font-bold">{{ number_format((float) $m->total_waktu_jam, 2, ',', '.') }} jam</div>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format((float) $m->nominal_transport, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @php
                                        $badge = match($m->status) {
                                            'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'Ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                    @endphp
                                    <span class="inline-block px-2.5 py-1 rounded-full border text-[10px] font-bold {{ $badge }}">{{ $m->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400 italic">Belum ada pengajuan misi lapangan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: PERSETUJUAN KETUA TIM --}}
    @if($canApprove)
    <div x-show="tab === 'approval'" x-cloak class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Daftar Persetujuan Misi Lapangan</h3>
            <p class="text-[11px] text-slate-500">Menampilkan pengajuan Misi Lapangan yang menggunakan anggaran tahapan Tim Kerja Anda.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-3 px-4">Petugas &amp; Tanggal</th>
                        <th class="py-3 px-4">Rute &amp; Pekerjaan</th>
                        <th class="py-3 px-4">Sumber Anggaran</th>
                        <th class="py-3 px-4 text-right">Jarak / Waktu</th>
                        <th class="py-3 px-4 text-center">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingApprovals as $ap)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $ap->user?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $ap->tanggal_misi->format('d/m/Y') }}</div>
                            </td>
                            <td class="py-3 px-4 space-y-1">
                                @foreach($ap->items as $it)
                                    <div class="text-[11px]">
                                        <span class="font-bold text-slate-800">{{ $it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} ({{ $it->penugasan?->subKegiatan?->nama ?? '-' }})</span>
                                        <span class="text-slate-500">&mdash; Desa {{ $it->desa_nama }}, Kec. {{ $it->kecamatan_nama }} ({{ $it->jumlah_satuan }} sat)</span>
                                    </div>
                                @endforeach
                            </td>
                            <td class="py-3 px-4 text-[11px] text-slate-700 font-semibold">
                                {{ $ap->pokItem?->uraian_rincian ?? '-' }}
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="font-semibold">{{ number_format((float) $ap->total_jarak_km, 2, ',', '.') }} km</div>
                                <div class="text-[11px] text-indigo-700 font-bold">{{ number_format((float) $ap->total_waktu_jam, 2, ',', '.') }} jam</div>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($ap->status === 'Menunggu Persetujuan')
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('misi-lapangan.approve', $ap) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('misi-lapangan.reject', $ap) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold cursor-pointer">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $ap->status === 'Disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $ap->status }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400 italic">Belum ada pengajuan untuk tim Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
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

        init() {
            this.loadTasks();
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
@endpush
