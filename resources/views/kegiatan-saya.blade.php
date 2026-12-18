@extends('layouts.app')

@section('title', 'Hasil Lapangan')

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
</style>
@endpush

@section('content')
<div x-data="{
    copiedId: null,
    deleteModal: { open: false, id: null, tanggal: '' },
    copyLink(id, url) {
        if (!url) return;
        navigator.clipboard.writeText(url).then(() => {
            this.copiedId = id;
            setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 2000);
        });
    },
    openDeleteModal(id, tanggal) {
        this.deleteModal = { open: true, id, tanggal };
        this.$nextTick(() => lucide.createIcons());
    }
}" class="space-y-6">
    <!-- Hero Header Pastel -->
    <div class="rounded-3xl bg-gradient-to-r from-emerald-50/80 via-white to-sky-50/80 border border-emerald-100/80 p-6 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100/80 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">
                <i data-lucide="map-pin-check" class="w-3 h-3"></i> Laporan Android
            </span>
            <h1 class="text-xl font-extrabold text-slate-800 tracking-tight">Hasil Lapangan</h1>
            <p class="text-xs text-slate-500 max-w-2xl">Daftar ringkas laporan kunjungan lapangan hasil sinkronisasi aplikasi Android OPTIMA. Klik <strong>Edit</strong> untuk melihat atau memperbarui foto dokumentasi &amp; rincian kunjungan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('misi-lapangan.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 rounded-2xl shadow-xs transition">
                <i data-lucide="compass" class="w-4 h-4"></i>
                <span>Kelola Misi Lapangan</span>
            </a>
        </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Riwayat Kiriman Kunjungan Android</h2>
                    <p class="text-[11px] text-slate-400">Filter status, tahun, dan rentang tanggal kunjungan lapangan Anda</p>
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
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'semua'])) }}" class="px-3.5 py-1.5 text-xs font-semibold rounded-2xl border transition {{ $filter === 'semua' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Semua ({{ $countSemua }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'selesai'])) }}" class="px-3.5 py-1.5 text-xs font-semibold rounded-2xl border transition {{ $filter === 'selesai' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50/50 text-emerald-700 border-emerald-200 hover:bg-emerald-50' }}">
                        Clear / Selesai ({{ $countSelesai }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'draft'])) }}" class="px-3.5 py-1.5 text-xs font-semibold rounded-2xl border transition {{ $filter === 'draft' ? 'bg-amber-600 text-white border-amber-600' : 'bg-amber-50/50 text-amber-700 border-amber-200 hover:bg-amber-50' }}">
                        Draft ({{ $countDraft }})
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('kegiatan-saya.index') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center text-xs bg-slate-50/70 p-3.5 rounded-2xl border border-slate-200/70">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <div class="lg:col-span-4">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari kegiatan, desa, kecamatan, pejabat, atau temuan..." class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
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
                    <input type="date" name="tgl_mulai" value="{{ $tglMulai }}" title="Tanggal Awal" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                    <span class="text-slate-400 text-[11px] shrink-0">s/d</span>
                    <input type="date" name="tgl_selesai" value="{{ $tglSelesai }}" title="Tanggal Akhir" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 px-3 py-2 text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 rounded-xl transition cursor-pointer">Filter</button>
                    @if($tahun || $tglMulai || $tglSelesai || $search)
                        <a href="{{ route('kegiatan-saya.index', ['filter' => $filter]) }}" class="px-2.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 rounded-xl transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="p-4 overflow-x-auto">
            <table id="tbl-hasil-lapangan" class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3.5 px-4">Tanggal &amp; Jam</th>
                        <th class="py-3.5 px-4">Kegiatan &amp; Lokasi Kunjungan</th>
                        <th class="py-3.5 px-4 text-center">Foto</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($reports as $lp)
                        @php
                            $dateKey = $lp->tanggal?->format('Y-m-d');
                            $misisOnDate = $dateKey ? $misiByDate->get($dateKey, collect()) : collect();
                            $durasiMenit = ($lp->waktu_berangkat && $lp->waktu_pulang)
                                ? max(0, $lp->waktu_berangkat->diffInMinutes($lp->waktu_pulang, false))
                                : 0;
                            $durasiJam = round($durasiMenit / 60, 2);
                            $fotoCount = $lp->fotos->count();
                            $kurangJam = $durasiMenit < 300;
                            $kurangFoto = $fotoCount < 2;
                            $memenuhiSyarat = !$kurangJam && !$kurangFoto;
                            $isDone = $memenuhiSyarat && (strtolower((string) $lp->status) === 'selesai' || ($lp->items->isNotEmpty() && $lp->items->every(fn ($i) => strtolower((string) $i->status) === 'selesai')));
                            $pdfUrl = $lp->pdfUrl() ?: route('perjadin.pdf', $lp);
                            $tglIndo = $lp->tanggal?->locale('id')->translatedFormat('l, d F Y') ?? '-';
                        @endphp
                        <tr class="hover:bg-emerald-50/25 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap" data-order="{{ $dateKey ?? '' }}">
                                <div class="font-bold text-slate-800">{{ $tglIndo }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Berangkat: <strong>{{ $lp->waktu_berangkat?->format('H:i') ?? '-' }}</strong>
                                    &bull; Pulang: <strong>{{ $lp->waktu_pulang?->format('H:i') ?? '-' }}</strong>
                                    &bull; <span class="{{ $kurangJam ? 'text-rose-600 font-bold' : 'text-emerald-700 font-semibold' }}">{{ number_format($durasiJam, 1, ',', '.') }} jam</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($lp->items as $item)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-50 border border-slate-200/70 text-[11px]">
                                            <span class="font-bold text-slate-800">{{ $item->nama_kegiatan ?: ($item->penugasan?->subKegiatan?->nama ?? 'Kegiatan') }}</span>
                                            <span class="text-slate-400">&bull;</span>
                                            <span class="text-slate-500">{{ $item->desa_tujuan ? 'Desa ' . $item->desa_tujuan . ', ' : '' }}{{ $item->kecamatan_tujuan ? 'Kec. ' . $item->kecamatan_tujuan : '-' }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 text-[11px] font-bold rounded-full border {{ $kurangFoto ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-sky-50 text-sky-700 border-sky-200' }}">
                                    {{ $fotoCount }} Foto
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if(!$memenuhiSyarat)
                                    @php
                                        $alasan = collect([
                                            $kurangJam ? '< 5 jam' : null,
                                            $kurangFoto ? 'Foto < 2' : null,
                                        ])->filter()->implode(', ');
                                    @endphp
                                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-full border bg-rose-50 text-rose-700 border-rose-200" title="Belum memenuhi syarat ({{ $alasan }})">
                                        Belum Syarat ({{ $alasan }})
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-full border {{ $isDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                        {{ $isDone ? 'Clear' : 'Draft' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <a href="{{ route('perjadin.edit', ['perjadin' => $lp, 'from' => 'kegiatan-saya']) }}" title="Edit Laporan"
                                        class="w-8 h-8 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200/80 inline-flex items-center justify-center transition">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                    @if($memenuhiSyarat)
                                        <a href="{{ $pdfUrl }}" target="_blank" title="Lihat PDF"
                                            class="w-8 h-8 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 inline-flex items-center justify-center transition">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        </a>
                                        <a href="{{ route('perjadin.word', $lp) }}" title="Download Word"
                                            class="w-8 h-8 rounded-full bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200/80 inline-flex items-center justify-center transition">
                                            <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                                        </a>
                                        <button type="button" @click="copyLink({{ $lp->id }}, '{{ $pdfUrl }}')" :title="copiedId === {{ $lp->id }} ? 'Link Tersalin!' : 'Salin Link PDF'"
                                            :class="copiedId === {{ $lp->id }} ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 hover:bg-slate-100 text-slate-600 border-slate-200/80'"
                                            class="w-8 h-8 rounded-full border inline-flex items-center justify-center transition cursor-pointer">
                                            <i x-show="copiedId !== {{ $lp->id }}" data-lucide="copy" class="w-3.5 h-3.5"></i>
                                            <i x-show="copiedId === {{ $lp->id }}" x-cloak data-lucide="check" class="w-3.5 h-3.5"></i>
                                        </button>
                                    @endif
                                    <button type="button" @click="openDeleteModal({{ $lp->id }}, '{{ addslashes($tglIndo) }}')" title="Hapus Laporan"
                                        class="w-8 h-8 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/80 inline-flex items-center justify-center transition cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Kiriman Android --}}
    <div x-show="deleteModal.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
        <div @click.away="deleteModal.open = false" class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-5 bg-gradient-to-r from-rose-50/80 via-white to-amber-50/50 border-b border-slate-100 flex items-center gap-3.5">
                <span class="w-10 h-10 rounded-2xl bg-rose-100/80 text-rose-600 border border-rose-200 flex items-center justify-center shrink-0">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Hapus Laporan Kunjungan?</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5" x-text="'Tanggal: ' + deleteModal.tanggal"></p>
                </div>
            </div>
            <div class="p-6 text-xs text-slate-600">
                Laporan kunjungan beserta foto dokumentasi dari kiriman Android pada tanggal tersebut akan dihapus permanen.
            </div>
            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="deleteModal.open = false" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <form method="POST" :action="'{{ url('/perjadin') }}/' + deleteModal.id">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_to" value="kegiatan-saya">
                    <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('tbl-hasil-lapangan')) {
        $('#tbl-hasil-lapangan').DataTable({
            pageLength: 10,
            order: [[0, 'desc']],
            language: {
                emptyTable: 'Belum ada kiriman laporan kunjungan dari aplikasi Android.',
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_ laporan',
                infoEmpty: '0 laporan',
                paginate: { previous: '‹', next: '›' }
            }
        });
    }
});
</script>
@endpush
