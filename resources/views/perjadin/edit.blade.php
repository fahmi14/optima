@extends('layouts.app')

@section('title', 'Edit Laporan Perjalanan Dinas')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Edit Laporan Perjalanan Dinas</h1>
            <p class="text-xs text-slate-500">Perbarui tanggal, jam, rincian kegiatan, pejabat dikunjungi, atau foto bukti perjalanan dinas.</p>
        </div>
        <a href="{{ route('perjadin.index', ['tanggal' => $perjadin->tanggal->format('Y-m-d')]) }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 rounded-xl">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Daftar Perjadin</span>
        </a>
    </div>

    <form method="POST" action="{{ route('perjadin.update', $perjadin) }}" enctype="multipart/form-data" class="bg-white border border-slate-200/80 rounded-2xl shadow-xs p-6 space-y-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="from" value="{{ request('from', '') }}">

        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
            <div>
                <label class="block font-semibold mb-1">Tanggal Tugas</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', $perjadin->tanggal->format('Y-m-d')) }}" required class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Waktu Berangkat</label>
                <input type="time" name="waktu_berangkat" value="{{ old('waktu_berangkat', $perjadin->waktu_berangkat?->format('H:i') ?? '08:00') }}" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Waktu Pulang</label>
                <input type="time" name="waktu_pulang" value="{{ old('waktu_pulang', $perjadin->waktu_pulang?->format('H:i') ?? '16:00') }}" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Anggaran Membiayai</label>
                <input type="text" name="anggaran_membiayai" value="{{ old('anggaran_membiayai', $perjadin->anggaran_membiayai ?? '054') }}" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">No. Surat Tugas</label>
                <input type="text" name="no_surat_tugas" value="{{ old('no_surat_tugas', $perjadin->no_surat_tugas) }}" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold mb-1">Tgl. Surat Tugas</label>
                <input type="date" name="tgl_surat_tugas" value="{{ old('tgl_surat_tugas', $perjadin->tgl_surat_tugas?->format('Y-m-d')) }}" class="w-full border border-slate-200 rounded-xl px-3 py-2">
            </div>
        </div>

        <div class="space-y-3">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rincian Kegiatan Lapangan</h3>
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden">
                @foreach($perjadin->items as $item)
                    @php
                        $alloc = $penugasansById->get($item->penugasan_id) ?? ['kecamatans' => [], 'desas_by_kecamatan' => []];
                        $allocKecs = $alloc['kecamatans'] ?? [];
                        if ($item->kecamatan_tujuan && !in_array($item->kecamatan_tujuan, $allocKecs, true)) {
                            $allocKecs[] = $item->kecamatan_tujuan;
                        }
                        $desasByKec = $alloc['desas_by_kecamatan'] ?? [];
                    @endphp
                    <div class="p-4 space-y-3 bg-slate-50/40 text-xs" x-data="{
                        selectedKec: @js($item->kecamatan_tujuan ?? ''),
                        selectedDesa: @js($item->desa_tujuan ?? ''),
                        desasByKec: @js($desasByKec),
                        availableDesas() {
                            const list = this.desasByKec[this.selectedKec] || [];
                            if (this.selectedDesa && !list.includes(this.selectedDesa)) {
                                return [this.selectedDesa, ...list];
                            }
                            return list;
                        }
                    }">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold text-slate-800">{{ $item->nama_kegiatan }}</p>
                            <select name="items[{{ $item->id }}][status]" class="border border-slate-200 rounded-lg px-2.5 py-1 bg-white text-[11px] font-semibold">
                                <option value="Selesai" @selected($item->status === 'Selesai')>Selesai</option>
                                <option value="Berjalan" @selected($item->status === 'Berjalan')>Berjalan</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Kecamatan Tujuan</label>
                                <select name="items[{{ $item->id }}][kecamatan_tujuan]" x-model="selectedKec" @change="selectedDesa = (desasByKec[selectedKec] || [])[0] || ''" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                                    @foreach($allocKecs as $kName)
                                        <option value="{{ $kName }}">{{ $kName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Desa Tujuan</label>
                                <select name="items[{{ $item->id }}][desa_tujuan]" x-model="selectedDesa" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                                    <option value="">- Pilih Desa -</option>
                                    <template x-for="dName in availableDesas()" :key="dName">
                                        <option :value="dName" x-text="dName" :selected="selectedDesa === dName"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Pejabat &amp; Nama Dikunjungi</label>
                                <input type="text" name="items[{{ $item->id }}][pejabat_ditemui]" value="{{ old("items.{$item->id}.pejabat_ditemui", $item->pejabat_ditemui) }}" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Mulai</label>
                                <input type="time" name="items[{{ $item->id }}][waktu_mulai]" value="{{ old("items.{$item->id}.waktu_mulai", $item->waktu_mulai?->format('H:i')) }}" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Selesai</label>
                                <input type="time" name="items[{{ $item->id }}][waktu_selesai]" value="{{ old("items.{$item->id}.waktu_selesai", $item->waktu_selesai?->format('H:i')) }}" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Rincian Kegiatan Lapangan</label>
                            <textarea name="items[{{ $item->id }}][rincian_kegiatan]" rows="2" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white">{{ old("items.{$item->id}.rincian_kegiatan", $item->rincian_kegiatan) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="space-y-3 text-xs">
            <h3 class="font-bold text-slate-800 uppercase tracking-wider">Foto Bukti Saat Ini ({{ $perjadin->fotos->count() }} foto)</h3>
            @if($perjadin->fotos->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($perjadin->fotos as $foto)
                        @php
                            $itemObj = $perjadin->items->firstWhere('id', $foto->laporan_perjadin_item_id);
                            $responden = $itemObj?->pejabat_ditemui ?: ($perjadin->pejabat_dikunjungi ?: '-');
                        @endphp
                        <div class="border border-slate-200 rounded-2xl overflow-hidden bg-white shadow-xs">
                            <a href="{{ asset($foto->file_path) }}" target="_blank" class="block bg-slate-100">
                                <img src="{{ asset($foto->file_path) }}" alt="Foto Perjadin" class="w-full h-auto max-h-[520px] object-contain mx-auto">
                            </a>
                            <div class="p-3 space-y-1.5 border-t border-slate-100">
                                <p class="text-xs font-bold text-slate-800">
                                    Responden / Pejabat Ditemui: <span class="text-emerald-700">{{ $responden }}</span>
                                </p>
                                @if($foto->caption)
                                    <p class="text-[11px] text-slate-500">{{ $foto->caption }}</p>
                                @endif
                                <label class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-semibold cursor-pointer pt-1">
                                    <input type="checkbox" name="hapus_foto_ids[]" value="{{ $foto->id }}" class="rounded border-slate-300 text-rose-600">
                                    <span>Hapus foto ini</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tambah Foto Baru (Opsional)</label>
                <input type="file" name="fotos_baru[]" multiple accept="image/*" class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-200 file:text-xs file:font-semibold file:bg-white">
            </div>
        </div>

        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs">
            <div class="flex-1 max-w-sm">
                <label class="block font-bold text-slate-700 mb-1">Status Laporan</label>
                <select name="status" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                    <option value="Selesai" @selected(old('status', $perjadin->status) === 'Selesai')>Selesai (Terbitkan PDF &amp; Link KIPAPP)</option>
                    <option value="Berjalan" @selected(old('status', $perjadin->status) === 'Berjalan')>Berjalan (Draft Sementara)</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('perjadin.index') }}" class="px-4 py-2.5 text-xs font-semibold bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-100">Batal</a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl cursor-pointer">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
