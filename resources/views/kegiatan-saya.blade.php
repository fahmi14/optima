@extends('layouts.app')

@section('title', 'Kegiatan Saya')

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
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Kegiatan Saya</h1>
            <p class="text-xs text-slate-500">Daftar laporan kunjungan lapangan hasil kiriman dari aplikasi Android OPTIMA beserta dokumentasi geotag dan jam pelaksanaan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('misi-lapangan.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 rounded-xl shadow-xs transition">
                <i data-lucide="compass" class="w-4 h-4"></i>
                <span>Kelola Misi Lapangan</span>
            </a>
        </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Riwayat Kiriman Kunjungan Android</h2>
                    <p class="text-[11px] text-slate-400">Menampilkan laporan perjalanan dinas &amp; kunjungan yang telah disinkronkan dari aplikasi Android</p>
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
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'semua'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'semua' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Semua ({{ $countSemua }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'selesai'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'selesai' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Selesai ({{ $countSelesai }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'draft'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'draft' ? 'bg-amber-600 text-white border-amber-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Draft / Berjalan ({{ $countDraft }})
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('kegiatan-saya.index') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center text-xs bg-slate-50/70 p-3 rounded-2xl border border-slate-200/70">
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

        <div class="divide-y divide-slate-100">
            @forelse($reports as $lp)
                @php
                    $dateKey = $lp->tanggal?->format('Y-m-d');
                    $misisOnDate = $dateKey ? $misiByDate->get($dateKey, collect()) : collect();
                    $isDone = strtolower((string) $lp->status) === 'selesai' || ($lp->items->isNotEmpty() && $lp->items->every(fn ($i) => strtolower((string) $i->status) === 'selesai'));
                    $pdfUrl = $lp->pdfUrl() ?: route('perjadin.pdf', $lp);
                    $tglIndo = $lp->tanggal?->translatedFormat('d F Y') ?? '-';
                @endphp
                <div class="p-5 hover:bg-slate-50/40 transition space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="px-3 py-1 rounded-xl bg-slate-800 text-white text-xs font-bold">
                                {{ $tglIndo }}
                            </span>
                            <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full border {{ $isDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                {{ $isDone ? 'Selesai' : ($lp->status ?: 'Draft') }}
                            </span>
                            <span class="text-xs text-slate-500">
                                Berangkat: <strong class="text-slate-700">{{ $lp->waktu_berangkat?->format('H:i') ?? '-' }}</strong>
                                &bull;
                                Pulang: <strong class="text-slate-700">{{ $lp->waktu_pulang?->format('H:i') ?? '-' }}</strong>
                            </span>
                            @if($lp->fotos->isNotEmpty())
                                <span class="px-2 py-0.5 text-[11px] font-semibold rounded-lg bg-sky-50 text-sky-700 border border-sky-200">
                                    {{ $lp->fotos->count() }} Foto Geotag
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($misisOnDate->isNotEmpty())
                                <a href="{{ route('misi-lapangan.index') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition">
                                    <i data-lucide="compass" class="w-3.5 h-3.5"></i>
                                    <span>Misi: {{ $misisOnDate->first()->status }}</span>
                                </a>
                            @endif
                            <a href="{{ $pdfUrl }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition">
                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                <span>Lihat PDF</span>
                            </a>
                            <a href="{{ route('perjadin.word', $lp) }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold rounded-lg bg-sky-600 text-white hover:bg-sky-700 transition">
                                <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                                <span>Download Word</span>
                            </a>
                            <button type="button" @click="copyLink({{ $lp->id }}, '{{ $pdfUrl }}')" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                <span x-text="copiedId === {{ $lp->id }} ? 'Link Tersalin!' : 'Salin Link PDF'"></span>
                            </button>
                            <button type="button" @click="openDeleteModal({{ $lp->id }}, '{{ addslashes($tglIndo) }}')" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold rounded-lg bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition cursor-pointer">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($lp->items as $item)
                            <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/70 space-y-1.5 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-bold text-slate-800">{{ $item->nama_kegiatan ?: ($item->penugasan?->subKegiatan?->nama ?? 'Kegiatan Lapangan') }}</p>
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full border {{ strtolower((string)$item->status) === 'selesai' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                        {{ $item->status ?: 'Berjalan' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500">
                                    Lokasi: <strong class="text-slate-700">{{ $item->desa_tujuan ? 'Desa ' . $item->desa_tujuan . ', ' : '' }}{{ $item->kecamatan_tujuan ? 'Kec. ' . $item->kecamatan_tujuan : '-' }}</strong>
                                </p>
                                @if($item->pejabat_ditemui)
                                    <p class="text-[11px] text-slate-600">Pejabat Ditemui: <strong>{{ $item->pejabat_ditemui }}</strong></p>
                                @endif
                                @if($item->rincian_kegiatan)
                                    <p class="text-[11px] text-slate-600">Temuan / Rincian: {{ $item->rincian_kegiatan }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if($lp->fotos->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                            @foreach($lp->fotos as $foto)
                                @php
                                    $itemObj = $lp->items->firstWhere('id', $foto->laporan_perjadin_item_id);
                                    $responden = $itemObj?->pejabat_ditemui ?: ($lp->pejabat_dikunjungi ?: '-');
                                @endphp
                                <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-xs">
                                    <a href="{{ asset($foto->file_path) }}" target="_blank" class="block bg-slate-100">
                                        <img src="{{ asset($foto->file_path) }}" alt="Foto Kunjungan" class="w-full h-auto max-h-[520px] object-contain mx-auto">
                                    </a>
                                    <div class="p-3 border-t border-slate-100 space-y-1 text-xs">
                                        <p class="font-bold text-slate-800">
                                            Responden / Pejabat Ditemui: <span class="text-emerald-700">{{ $responden }}</span>
                                        </p>
                                        @if($foto->caption)
                                            <p class="text-[11px] text-slate-500">{{ $foto->caption }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-12 text-center text-xs text-slate-400">
                    Belum ada kiriman laporan kunjungan dari aplikasi Android pada filter ini.
                </div>
            @endforelse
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
