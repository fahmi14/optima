@extends('layouts.app')

@section('title', 'Wizard Kegiatan Lapangan (Perjadin)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Wizard Kegiatan Lapangan &amp; Laporan Perjalanan Dinas</h1>
            <p class="text-xs text-slate-500">Centang 1 atau lebih kegiatan lapangan pada tanggal tertentu, unggah minimal 2 foto bukti, lalu cetak PDF Laporan Perjalanan Dinas sesuai template BPS Wonosobo.</p>
        </div>
        <a href="{{ route('planning.index', ['tanggal' => $tanggal]) }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl">
            <i data-lucide="calendar-check" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Planning</span>
        </a>
    </div>

    @php
        $tahunList = $penugasans->map(fn ($p) => $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun)->filter()->unique()->sortDesc()->values();
    @endphp

    @if($existingPerjadinOnDate)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-sm font-bold text-amber-900">Sudah Ada Entri pada {{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }}</h2>
                    <p class="text-xs text-amber-800">Untuk 1 hari hanya diperbolehkan 1 entri Laporan Perjalanan Dinas. Anda tidak dapat membuat entri baru pada tanggal ini, silakan edit laporan yang sudah ada atau pilih tanggal lain.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <input type="date" value="{{ $tanggal }}" onchange="window.location='{{ route('perjadin.index') }}?tanggal=' + this.value" class="text-xs bg-white border border-amber-300 rounded-xl px-3 py-2 font-semibold">
                    <a href="{{ route('perjadin.edit', $existingPerjadinOnDate) }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white rounded-xl transition">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                        <span>Edit Laporan Tanggal Ini</span>
                    </a>
                </div>
            </div>
        </div>
    @else
    <form method="POST" action="{{ route('perjadin.store') }}" enctype="multipart/form-data" class="bg-white border border-slate-200/80 rounded-2xl shadow-xs p-6 space-y-5" x-init="updateNoSuratTugas()" x-data="{
        noSuratTugas: '',
        searchKegiatan: '',
        filterKategori: 'semua',
        filterTahun: '',
        filterTglMulai: '',
        filterTglSelesai: '',
        matchDateRange(start, end) {
            if (!this.filterTglMulai && !this.filterTglSelesai) return true;
            if (!start && !end) return false;
            const s = start || end;
            const e = end || start;
            if (this.filterTglMulai && e < this.filterTglMulai) return false;
            if (this.filterTglSelesai && s > this.filterTglSelesai) return false;
            return true;
        },
        updateNoSuratTugas() {
            const firstChecked = this.$el.querySelector('input[name=\'selected_penugasan_ids[]\']:checked');
            if (firstChecked) {
                const st = firstChecked.getAttribute('data-surat-tugas') || '';
                if (st) this.noSuratTugas = st;
            }
        }
    }">
        @csrf

        <!-- Header Umum Perjadin -->
        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
            <div>
                <label class="block font-semibold mb-1">Tanggal Tugas</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="window.location='{{ route('perjadin.index') }}?tanggal=' + this.value" required class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Waktu Berangkat</label>
                <input type="time" name="waktu_berangkat" value="08:00" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Waktu Pulang</label>
                <input type="time" name="waktu_pulang" value="16:00" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Anggaran Membiayai</label>
                <input type="text" name="anggaran_membiayai" value="054" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">No. Surat Tugas (Otomatis)</label>
                <input type="text" name="no_surat_tugas" x-model="noSuratTugas" placeholder="Otomatis dari kegiatan pertama" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50">
            </div>
            <div>
                <label class="block font-semibold mb-1">Tgl. Surat Tugas</label>
                <input type="date" name="tgl_surat_tugas" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
        </div>

        <!-- Pilih Kegiatan Lapangan (>1) -->
        <div class="space-y-3">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">1. Pilih Kegiatan Lapangan &amp; Urutan Kegiatan (Bisa &gt; 1, Mengisi Bagian B PDF)</h3>

            <!-- Filter Bar Rapi -->
            <div class="p-3 bg-slate-50/80 rounded-2xl border border-slate-200/80 grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center text-xs">
                <div class="lg:col-span-4">
                    <input type="text" x-model="searchKegiatan" placeholder="Cari nama kegiatan atau wilayah..." class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs bg-white focus:outline-none focus:border-slate-400">
                </div>
                <div class="lg:col-span-2">
                    <select x-model="filterTahun" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs bg-white">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $th)
                            <option value="{{ $th }}">{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 flex items-center gap-1.5">
                    <input type="date" x-model="filterTglMulai" title="Periode Tanggal Awal" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 text-xs bg-white">
                    <span class="text-slate-400 text-[11px] shrink-0">s/d</span>
                    <input type="date" x-model="filterTglSelesai" title="Periode Tanggal Akhir" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 text-xs bg-white">
                </div>
                <div class="lg:col-span-3 flex flex-wrap items-center lg:justify-end gap-1.5">
                    <button type="button" @click="filterKategori = 'semua'" :class="filterKategori === 'semua' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Semua</button>
                    <button type="button" @click="filterKategori = 'aktif'" :class="filterKategori === 'aktif' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Aktif</button>
                    <button type="button" @click="filterKategori = 'mendatang'" :class="filterKategori === 'mendatang' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Mendatang</button>
                    <button type="button" @click="filterKategori = 'selesai'" :class="filterKategori === 'selesai' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Selesai</button>
                </div>
            </div>
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden">
                @php
                    $wizardIds = collect((array) request()->input('penugasan_ids', []))->map(fn ($v) => (int) $v)->filter()->all();
                    if (request()->filled('penugasan_id')) {
                        $wizardIds[] = (int) request('penugasan_id');
                    }
                @endphp
                @forelse($penugasans as $p)
                    @php
                        $allocKecs = $p->allocated_kecamatans ?? [];
                        $desasByKec = $p->allocated_desas_by_kecamatan ?? [];
                        $defaultKec = $allocKecs[0] ?? '';
                        $defaultDesas = $defaultKec ? ($desasByKec[$defaultKec] ?? []) : [];
                        $noSurat = $p->subKegiatan?->no_surat_tugas ?? '';
                        $kegTahun = (string) ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun ?? '');
                        $kegPeriode = (string) ($p->subKegiatan?->periodeKegiatan?->nama_periode ?? '');
                        $tglMulai = $p->subKegiatan?->periodeKegiatan?->tgl_mulai;
                        $kegStart = $tglMulai?->format('Y-m-d') ?? $p->deadline_tugas?->format('Y-m-d') ?? '';
                        $kegEnd = $p->subKegiatan?->periodeKegiatan?->tgl_selesai?->format('Y-m-d') ?? $p->deadline_tugas?->format('Y-m-d') ?? $kegStart;
                        $kategori = $p->status === 'Selesai'
                            ? 'selesai'
                            : (($p->status === 'Belum Mulai' || ($tglMulai && $tglMulai->gt(today()))) ? 'mendatang' : 'aktif');
                        $searchStr = mb_strtolower(trim(($p->subKegiatan?->nama ?? '') . ' ' . ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') . ' ' . $kegPeriode . ' ' . $kegTahun . ' ' . implode(' ', $allocKecs)));
                        $isWizardChecked = in_array((int) $p->id, $wizardIds, true);
                    @endphp
                    <div class="p-4 space-y-3"
                        x-data="{
                            checked: {{ $isWizardChecked ? 'true' : 'false' }},
                            selectedKec: @js($defaultKec),
                            selectedDesa: @js($defaultDesas[0] ?? ''),
                            desasByKec: @js($desasByKec),
                            availableDesas() {
                                return this.desasByKec[this.selectedKec] || [];
                            },
                            onKecChange() {
                                const list = this.availableDesas();
                                this.selectedDesa = list.length > 0 ? list[0] : '';
                            }
                        }"
                        x-show="(filterKategori === 'semua' || '{{ $kategori }}' === filterKategori || checked) && (!filterTahun || '{{ $kegTahun }}' === filterTahun || checked) && (matchDateRange('{{ $kegStart }}', '{{ $kegEnd }}') || checked) && (!searchKegiatan.trim() || @js($searchStr).includes(searchKegiatan.toLowerCase().trim()))"
                    >
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="selected_penugasan_ids[]" value="{{ $p->id }}" data-surat-tugas="{{ $noSurat }}" x-model="checked" @change="updateNoSuratTugas()" class="mt-1 w-4 h-4 rounded border-slate-300 text-sky-600">
                            <div class="text-xs">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="font-bold text-slate-800">{{ $p->subKegiatan?->nama }}</p>
                                    @if($kegTahun)
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-slate-100 text-slate-700">{{ $kegTahun }}</span>
                                    @endif
                                    @if($kegPeriode)
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-indigo-50 text-indigo-700">{{ $kegPeriode }}</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }}
                                    &middot; Wilayah Dialokasikan: {{ !empty($allocKecs) ? implode(', ', $allocKecs) : ($p->kecamatan?->nama ?? '-') }}
                                    @if($noSurat)
                                        &middot; ST: <span class="font-semibold text-slate-700">{{ $noSurat }}</span>
                                    @endif
                                </p>
                            </div>
                        </label>

                        <div x-show="checked" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pl-7 text-xs">
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Kecamatan Tujuan (Sesuai Alokasi)</label>
                                <select name="items[{{ $p->id }}][kecamatan_tujuan]" x-model="selectedKec" @change="onKecChange()" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                                    @forelse($allocKecs as $kNama)
                                        <option value="{{ $kNama }}">{{ $kNama }}</option>
                                    @empty
                                        <option value="">Belum ada alokasi kecamatan</option>
                                    @endforelse
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Desa Tujuan (Sesuai Kecamatan)</label>
                                <select name="items[{{ $p->id }}][desa_tujuan]" x-model="selectedDesa" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                                    <template x-if="availableDesas().length === 0">
                                        <option value="">- Tidak ada desa dialokasikan -</option>
                                    </template>
                                    <template x-for="dNama in availableDesas()" :key="dNama">
                                        <option :value="dNama" x-text="dNama"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Pejabat &amp; Nama yang Dikunjungi</label>
                                <input type="text" name="items[{{ $p->id }}][pejabat_ditemui]" placeholder="Kepala Desa : Heri Setiyawan" class="w-full border border-slate-200 rounded-xl px-2.5 py-2">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Mulai</label>
                                    <input type="time" name="items[{{ $p->id }}][waktu_mulai]" class="w-full border border-slate-200 rounded-xl px-2 py-2">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Selesai</label>
                                    <input type="time" name="items[{{ $p->id }}][waktu_selesai]" class="w-full border border-slate-200 rounded-xl px-2 py-2">
                                </div>
                            </div>
                            <div class="sm:col-span-2 lg:col-span-4">
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Rincian Kegiatan Lapangan (Masuk ke B. Urutan Kegiatan PDF)</label>
                                <textarea name="items[{{ $p->id }}][rincian_kegiatan]" rows="2" placeholder="Uraikan hasil supervisi / pengawasan / konfirmasi lapangan..." class="w-full border border-slate-200 rounded-xl px-3 py-2"></textarea>
                            </div>
                            <div class="sm:col-span-2 lg:col-span-4 p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                                <label class="block text-[10px] font-bold text-slate-700 mb-1">Upload Foto Bukti Kegiatan Ini (Total semua kegiatan minimal 2 foto jika Selesai)</label>
                                <input type="file" name="items[{{ $p->id }}][fotos][]" multiple accept=".jpg,.jpeg,.png,.webp" class="w-full text-[11px]">
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-center text-xs text-slate-400">Belum ada penugasan untuk Anda.</p>
                @endforelse
            </div>
        </div>

        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
            <div class="flex-1 max-w-sm">
                <label class="block font-bold text-slate-700 mb-1">Status Laporan</label>
                <select name="status" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    <option value="Selesai">Selesai (Terbitkan PDF &amp; Link KIPAPP)</option>
                    <option value="Berjalan">Berjalan (Draft Sementara)</option>
                </select>
            </div>
            <p class="text-[11px] text-slate-500">Pejabat yang dikunjungi dan foto bukti pada masing-masing kegiatan akan otomatis disusun ke Bagian C &amp; D di PDF Laporan Perjadin.</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white rounded-xl cursor-pointer">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                <span>Simpan &amp; Buat Laporan Perjadin</span>
            </button>
        </div>
    </form>
    @endif

    <!-- Riwayat Laporan Perjalanan Dinas -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-800">Riwayat Laporan Perjalanan Dinas</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3 px-4">Tanggal &amp; Jam</th>
                        <th class="py-3 px-4">Kegiatan &amp; Tujuan</th>
                        <th class="py-3 px-4">Foto</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">PDF &amp; Link KIPAPP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($riwayatPerjadin as $rp)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-800">{{ $rp->tanggal->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ $rp->waktu_berangkat?->format('H:i') ?? '-' }} s/d {{ $rp->waktu_pulang?->format('H:i') ?? '-' }} WIB
                                </p>
                            </td>
                            <td class="py-3 px-4">
                                @foreach($rp->items as $it)
                                    <p class="font-semibold text-slate-700">&bull; {{ $it->nama_kegiatan }} ({{ $it->desa_tujuan ? "Desa {$it->desa_tujuan}, " : '' }}Kec. {{ $it->kecamatan_tujuan ?? '-' }})</p>
                                @endforeach
                            </td>
                            <td class="py-3 px-4">{{ $rp->fotos->count() }} foto</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $rp->status }}</span>
                            </td>
                            <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                                <a href="{{ route('perjadin.pdf', $rp) }}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold bg-slate-800 text-white rounded-lg hover:bg-slate-900">
                                    Cetak PDF
                                </a>
                                @if($rp->pdfUrl())
                                    <button type="button" onclick="navigator.clipboard.writeText('{{ $rp->pdfUrl() }}')" class="px-2.5 py-1.5 text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200 rounded-lg cursor-pointer hover:bg-sky-100">
                                        Salin Link KIPAPP
                                    </button>
                                @endif
                                <a href="{{ route('perjadin.edit', $rp) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 rounded-lg hover:bg-amber-100">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('perjadin.destroy', $rp) }}" class="inline" onsubmit="return confirm('Yakin ingin menghapus laporan perjalanan dinas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 rounded-lg hover:bg-rose-100 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada laporan perjalanan dinas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
