@extends('layouts.app')

@section('title', 'Wizard Planning & KIPAPP')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Wizard Planning Kegiatan &amp; Bahan KIPAPP</h1>
            <p class="text-xs text-slate-500">Centang kegiatan harian, perbarui status &amp; bukti (wajib jika Selesai), dan ekspor tabel KIPAPP (.xlsx) beserta link data dukung.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('perjadin.index', ['tanggal' => $tanggal]) }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200 hover:bg-sky-100 rounded-xl transition">
                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                <span>Wizard Perjadin Lapangan</span>
            </a>
            <a href="{{ route('planning.kipapp.export', ['bulan' => $bulan]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold bg-emerald-600 text-white hover:bg-emerald-700 rounded-xl transition">
                <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                <span>Export Excel KIPAPP ({{ $bulan }})</span>
            </a>
        </div>
    </div>

    @php
        $planTahunList = $penugasans->map(fn ($p) => $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun)->filter()->unique()->sortDesc()->values();
    @endphp

    <!-- Wizard Form Planning Harian -->
    <form method="POST" action="{{ route('planning.store') }}" enctype="multipart/form-data" class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden" x-data="{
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
        }
    }">
        @csrf
        <div class="p-5 border-b border-slate-100 space-y-3 bg-slate-50/60">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Langkah 1 &amp; 2: Checklist Planning Kegiatan</h2>
                    <p class="text-[11px] text-slate-500">Pilih tanggal, centang kegiatan yang akan dikerjakan, isi capaian &amp; status. Jika <strong>Selesai</strong>, wajib unggah bukti.</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <label class="text-xs font-semibold text-slate-700">Tanggal Planning:</label>
                    <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="window.location='{{ route('planning.index') }}?tanggal=' + this.value + '&bulan=' + this.value.substring(0,7)" class="text-xs bg-white border border-slate-200 rounded-xl px-3 py-2 font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center text-xs">
                <div class="lg:col-span-4">
                    <input type="text" x-model="searchKegiatan" placeholder="Cari nama kegiatan atau wilayah..." class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                </div>
                <div class="lg:col-span-2">
                    <select x-model="filterTahun" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">Semua Tahun</option>
                        @foreach($planTahunList as $th)
                            <option value="{{ $th }}">{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 flex items-center gap-1.5">
                    <input type="date" x-model="filterTglMulai" title="Periode Tanggal Awal" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                    <span class="text-slate-400 text-[11px] shrink-0">s/d</span>
                    <input type="date" x-model="filterTglSelesai" title="Periode Tanggal Akhir" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                </div>
                <div class="lg:col-span-3 flex flex-wrap items-center lg:justify-end gap-1.5">
                    <button type="button" @click="filterKategori = 'semua'" :class="filterKategori === 'semua' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Semua</button>
                    <button type="button" @click="filterKategori = 'aktif'" :class="filterKategori === 'aktif' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Aktif</button>
                    <button type="button" @click="filterKategori = 'mendatang'" :class="filterKategori === 'mendatang' ? 'bg-amber-600 text-white border-amber-600' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Mendatang</button>
                    <button type="button" @click="filterKategori = 'selesai'" :class="filterKategori === 'selesai' ? 'bg-sky-600 text-white border-sky-600' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'" class="px-2.5 py-1.5 rounded-xl border font-semibold text-[11px] cursor-pointer transition">Selesai</button>
                </div>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @php
                $isEditModeDate = $existingToday->isNotEmpty();
                $wizardIds = collect((array) request()->input('penugasan_ids', []))->map(fn ($v) => (int) $v)->filter()->all();
                if (request()->filled('penugasan_id')) {
                    $wizardIds[] = (int) request('penugasan_id');
                }
            @endphp
            @if($isEditModeDate)
                <div class="p-4 bg-amber-50 border-b border-amber-200 text-xs text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="font-bold">Mode Edit Aktif ({{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }}):</span>
                        Anda sudah melakukan entri Planning pada tanggal ini. Untuk 1 hari tidak dapat menambah entri baru, silakan edit kegiatan yang sudah dientri di bawah.
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-100 border border-amber-300 font-bold text-[11px] shrink-0">{{ $existingToday->count() }} Kegiatan Dientri</span>
                </div>
            @endif
            @forelse($penugasans as $p)
                @php
                    $existing = $existingToday->get($p->id);
                    $lockedNew = $isEditModeDate && !$existing;
                    $checked = (bool) $existing || (!$isEditModeDate && in_array((int) $p->id, $wizardIds, true));
                    $curStatus = $existing?->status ?? 'Direncanakan';
                    $curProgres = $existing?->progres_persen ?? $p->progres_persen;
                    $curCapaian = $existing?->capaian ?? '';
                    $kegTahun = (string) ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun ?? '');
                    $kegPeriode = (string) ($p->subKegiatan?->periodeKegiatan?->nama_periode ?? '');
                    $tglMulai = $p->subKegiatan?->periodeKegiatan?->tgl_mulai;
                    $kegStart = $tglMulai?->format('Y-m-d') ?? $p->deadline_tugas?->format('Y-m-d') ?? '';
                    $kegEnd = $p->subKegiatan?->periodeKegiatan?->tgl_selesai?->format('Y-m-d') ?? $p->deadline_tugas?->format('Y-m-d') ?? $kegStart;
                    $kategori = $p->status === 'Selesai'
                        ? 'selesai'
                        : (($p->status === 'Belum Mulai' || ($tglMulai && $tglMulai->gt(today()))) ? 'mendatang' : 'aktif');
                    $searchStr = mb_strtolower(trim(($p->subKegiatan?->nama ?? '') . ' ' . ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') . ' ' . $kegPeriode . ' ' . $kegTahun . ' ' . ($p->kecamatan?->nama ?? '')));
                @endphp
                <div class="p-4 sm:p-5 hover:bg-slate-50/40 transition"
                    x-data="{ checked: {{ $checked ? 'true' : 'false' }}, status: '{{ $curStatus }}' }"
                    x-show="(filterKategori === 'semua' || '{{ $kategori }}' === filterKategori || checked) && (!filterTahun || '{{ $kegTahun }}' === filterTahun || checked) && (matchDateRange('{{ $kegStart }}', '{{ $kegEnd }}') || checked) && (!searchKegiatan.trim() || @js($searchStr).includes(searchKegiatan.toLowerCase().trim()))"
                >
                    <div class="flex flex-col lg:flex-row lg:items-start gap-4">
                        <label class="flex items-start gap-3 flex-1 {{ $lockedNew ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                            <input type="checkbox" name="selected_ids[]" value="{{ $p->id }}" x-model="checked" @disabled($lockedNew) class="mt-1 w-4 h-4 rounded border-slate-300 text-emerald-600">
                            <div>
                                <p class="text-xs font-bold text-slate-800">{{ $p->subKegiatan?->nama }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }} &middot; {{ $p->subKegiatan?->periodeKegiatan?->nama_periode }}
                                    &middot; Kec. {{ $p->kecamatan?->nama ?? '-' }}
                                </p>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-[10px]">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-semibold">Status Tugas: {{ $p->status }}</span>
                                    @if($p->deadline_tugas)
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-semibold">Deadline: {{ $p->deadline_tugas->format('d M Y') }}</span>
                                    @endif
                                </div>
                            </div>
                        </label>

                        <div x-show="checked" class="grid grid-cols-1 sm:grid-cols-4 gap-3 lg:w-[62%] text-xs">
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Status Planning</label>
                                <select name="items[{{ $p->id }}][status]" x-model="status" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                                    <option value="Direncanakan">Direncanakan</option>
                                    <option value="Berjalan">Berjalan</option>
                                    <option value="Selesai">Selesai (Wajib Bukti)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Progres (%)</label>
                                <input type="number" name="items[{{ $p->id }}][progres_persen]" value="{{ $curProgres }}" min="0" max="100" class="w-full border border-slate-200 rounded-xl px-2.5 py-2">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Capaian (Untuk KIPAPP)</label>
                                <input type="text" name="items[{{ $p->id }}][capaian]" value="{{ $curCapaian }}" placeholder="Contoh: Menyelesaikan 10 dokumen..." class="w-full border border-slate-200 rounded-xl px-2.5 py-2">
                            </div>
                            <div class="sm:col-span-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                <div class="flex-1">
                                    <label class="block text-[10px] font-semibold mb-1" :class="status === 'Selesai' ? 'text-rose-600' : 'text-slate-600'">
                                        Upload Bukti (Gambar / PDF / Dokumen) <span x-show="status === 'Selesai'">* Wajib</span>
                                    </label>
                                    <input type="file" name="items[{{ $p->id }}][file_bukti]" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx" class="text-[11px] w-full">
                                </div>
                                @if($existing?->file_bukti)
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ $existing->shareUrl() }}" target="_blank" class="px-2.5 py-1 text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg hover:bg-emerald-100">
                                            Link Bukti
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">Belum ada penugasan yang dialokasikan kepada Anda.</div>
            @endforelse
        </div>

        @if($penugasans->isNotEmpty())
        <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white rounded-xl transition cursor-pointer">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Planning &amp; Generate Link KIPAPP</span>
            </button>
        </div>
        @endif
    </form>

    <!-- Tabel Rekap Bahan KIPAPP Bulanan -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Rekap Bahan Pengisian KIPAPP</h2>
                <p class="text-[11px] text-slate-400">Kolom sesuai form KIPAPP: Tanggal, Kegiatan, Progres, Capaian, dan Link Data Dukung.</p>
            </div>
            <form method="GET" action="{{ route('planning.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <input type="month" name="bulan" value="{{ $bulan }}" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Kegiatan</th>
                        <th class="py-3 px-4">Progres</th>
                        <th class="py-3 px-4">Capaian</th>
                        <th class="py-3 px-4">Data Dukung (Link KIPAPP)</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($mergedKipapp as $item)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3 px-4 font-semibold text-slate-800 whitespace-nowrap">{{ $item['tanggal'] }}</td>
                            <td class="py-3 px-4">
                                <p class="font-semibold text-slate-800">{{ $item['kegiatan'] }}</p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @if($item['has_kantor'])
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-emerald-50 text-emerald-700">Kantor</span>
                                    @endif
                                    @if($item['has_lapangan'])
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-sky-50 text-sky-700">Lapangan (Perjadin)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 font-bold text-slate-700">{{ $item['progres'] }}%</td>
                            <td class="py-3 px-4 text-slate-600 whitespace-pre-line">{{ $item['capaian'] }}</td>
                            <td class="py-3 px-4" colspan="2">
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ $item['link'] }}" target="_blank" class="text-[11px] text-sky-600 hover:underline truncate max-w-[240px]">{{ $item['link'] }}</a>
                                    <button type="button" onclick="navigator.clipboard.writeText('{{ $item['link'] }}')" class="px-2 py-0.5 text-[10px] font-semibold bg-slate-100 hover:bg-slate-200 rounded-md cursor-pointer shrink-0">Salin Link</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada data planning atau laporan perjadin pada bulan {{ $bulan }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
