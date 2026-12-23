@extends('layouts.app')

@section('title', 'Input 1 Pintu')

@section('content')
<div x-data="inputSatuPintuApp()" class="max-w-4xl mx-auto space-y-5">
    {{-- Header + Progress Bar --}}
    <div class="rounded-3xl bg-white border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/70 shrink-0">
                    <i data-lucide="route" class="w-5 h-5"></i>
                </span>
                <div>
                    <h1 class="text-lg font-extrabold text-slate-800">Input 1 Pintu</h1>
                    <p class="text-[11px] text-slate-500">Jawab satu per satu langkah di bawah ini sampai selesai.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 font-semibold" x-text="`Langkah ${qIndex} dari ${totalSteps}`"></span>
                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-extrabold" x-text="`${progressPercent}%`"></span>
            </div>
        </div>

        {{-- Progress Bar --}}
        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full bg-gradient-to-r from-emerald-500 to-sky-500 rounded-full transition-all duration-500 ease-out"
                 :style="`width: ${progressPercent}%`"></div>
        </div>
    </div>

    {{-- Q1: SUDAH BIKIN RENCANA KERJA ATAU BELUM? --}}
    <div x-show="qIndex === 1" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 1</span>
            <h2 class="text-xl font-extrabold text-slate-800">Apakah Anda sudah membuat Rencana Kerja untuk kegiatan ini?</h2>
            <p class="text-xs text-slate-500">Pilih salah satu untuk melanjutkan ke langkah berikutnya.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <button type="button" @click="chooseRencanaMode('existing')"
                    class="text-left p-5 rounded-2xl border-2 transition cursor-pointer group"
                    :class="rencanaMode === 'existing' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 hover:border-emerald-300 hover:bg-slate-50/70'">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <div class="text-sm font-bold text-slate-800">Sudah Ada</div>
                        <div class="text-xs text-slate-500 mt-0.5">Pilih dari daftar Rencana Kerja yang sudah dibuat</div>
                    </div>
                </div>
            </button>

            <button type="button" @click="chooseRencanaMode('new')"
                    class="text-left p-5 rounded-2xl border-2 transition cursor-pointer group"
                    :class="rencanaMode === 'new' ? 'border-indigo-500 bg-indigo-50/50' : 'border-slate-200 hover:border-indigo-300 hover:bg-slate-50/70'">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <div class="text-sm font-bold text-slate-800">Belum, Bikin Dulu</div>
                        <div class="text-xs text-slate-500 mt-0.5">Buat Rencana Kerja baru langsung di sini</div>
                    </div>
                </div>
            </button>
        </div>
    </div>

    {{-- Q2: PILIH RENCANA KERJA ATAU BUAT BARU --}}
    <div x-show="qIndex === 2" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 2</span>
            <h2 class="text-xl font-extrabold text-slate-800" x-text="rencanaMode === 'existing' ? 'Pilih Rencana Kerja Anda' : 'Buat Rencana Kerja Baru'"></h2>
            <p class="text-xs text-slate-500" x-text="rencanaMode === 'existing' ? 'Sistem akan otomatis mengecek apakah sudah ter-sync ke Kegiatan & Penugasan.' : 'Isi data Rencana Kerja, lalu sistem otomatis men-sync ke Kegiatan & Penugasan.'"></p>
        </div>

        <div x-show="rencanaMode === 'existing'" class="text-xs space-y-3">
            <label class="block font-semibold text-slate-700">Daftar Rencana Kerja *</label>
            <select x-model="selectedRencanaId" class="w-full border border-slate-200 rounded-xl px-3.5 py-3 bg-white text-xs font-medium">
                <option value="">-- Pilih Rencana Kerja --</option>
                @foreach($rencanas as $r)
                    <option value="{{ $r->id }}">
                        [{{ $r->tahun }}] {{ $r->nama_kegiatan }}
                        &mdash; {{ $r->timKerja?->nama ?? '-' }}
                        ({{ $r->master_kegiatan_id ? 'Sudah Sync' : 'Belum Sync - otomatis sync' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div x-show="rencanaMode === 'new'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Nama Kegiatan (Singkat) *</label>
                <input type="text" x-model="newRencana.nama_kegiatan" placeholder="Contoh: Sakernas Februari 2027"
                       class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap Kegiatan</label>
                <input type="text" x-model="newRencana.nama_lengkap" placeholder="Contoh: Survei Angkatan Kerja Nasional Februari 2027"
                       class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tim Kerja *</label>
                <select x-model="newRencana.tim_kerja_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    @foreach($timKerjas as $tk)
                        <option value="{{ $tk->id }}">{{ $tk->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tahun *</label>
                <input type="number" x-model="newRencana.tahun" min="2020" max="2100" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Bulan Mulai (1-12) *</label>
                <input type="number" x-model="newRencana.bulan_mulai" min="1" max="12" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Bulan Selesai (1-12) *</label>
                <input type="number" x-model="newRencana.bulan_selesai" min="1" max="12" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 1" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="submitQ2()" :disabled="busy"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                <span x-text="busy ? 'Memproses...' : 'Cek / Sync & Lanjut'"></span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    {{-- Q3: MASTER KEGIATAN --}}
    <div x-show="qIndex === 3" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 3</span>
            <h2 class="text-xl font-extrabold text-slate-800">Apakah Master Kegiatan sudah sesuai atau perlu diperbarui?</h2>
            <p class="text-xs text-slate-500">Anda dapat langsung mengubah nama atau tim kerja di sini sebelum melanjutkan.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Nama Master Kegiatan *</label>
                <input type="text" x-model="masterForm.nama" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" x-model="masterForm.nama_lengkap" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tim Kerja *</label>
                <select x-model="masterForm.tim_kerja_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    @foreach($timKerjas as $tk)
                        <option value="{{ $tk->id }}">{{ $tk->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tahun *</label>
                <input type="number" x-model="masterForm.tahun" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 2" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="submitQ3()" :disabled="busy"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                <span x-text="busy ? 'Menyimpan...' : 'Simpan & Lanjut'"></span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    {{-- Q4: PERIODE KEGIATAN & POK --}}
    <div x-show="qIndex === 4" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 4</span>
                <h2 class="text-xl font-extrabold text-slate-800">Pilih atau Buat Periode Kegiatan &amp; Anggaran POK</h2>
                <p class="text-xs text-slate-500">Pilih periode yang sudah ada atau buat baru, lalu pilih sumber POK Honor &amp; Translok.</p>
            </div>
            <button type="button" @click="resetPeriodeForm()"
                    class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/70 text-xs font-bold cursor-pointer shrink-0">
                + Buat Periode Baru
            </button>
        </div>

        <template x-if="periodes.length > 0">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <template x-for="p in periodes" :key="p.id">
                    <button type="button" @click="selectExistingPeriode(p.id)"
                            class="text-left p-3.5 rounded-2xl border transition cursor-pointer"
                            :class="Number(periodeForm.periode_id) === Number(p.id) ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-200/60' : 'border-slate-200 bg-slate-50/50 hover:bg-slate-50'">
                        <div class="text-xs font-bold text-slate-800" x-text="p.nama_periode"></div>
                        <div class="text-[11px] text-slate-500 mt-1">
                            Honor: <span class="font-semibold text-slate-700" x-text="formatRupiah(p.pagu_honor)"></span> &bull;
                            Translok: <span class="font-semibold text-slate-700" x-text="formatRupiah(p.pagu_transport)"></span>
                        </div>
                    </button>
                </template>
            </div>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Periode *</label>
                <input type="text" x-model="periodeForm.nama_periode" placeholder="Contoh: Februari 2027"
                       class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                <input type="date" x-model="periodeForm.tgl_mulai" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Selesai</label>
                <input type="date" x-model="periodeForm.tgl_selesai" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs">
            {{-- POK Honor --}}
            <div class="p-5 rounded-2xl bg-sky-50/40 border border-sky-200/80 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="font-extrabold text-sky-950 text-sm flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                            <span>POK Honor</span>
                        </div>
                        <p class="text-[11px] text-sky-700/80">Bisa pilih lebih dari 1 item anggaran honor.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-white border border-sky-200 text-sky-800 font-bold text-[11px]"
                          x-text="`Total: ${formatRupiah(selectedHonorPoks.reduce((s, x) => s + Number(x.jumlah || 0), 0))}`"></span>
                </div>

                <div class="relative">
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <input type="text" x-model="pokHonorSearch"
                                   @focus="if (pokHonorResults.length === 0) searchPok('honor')"
                                   @input.debounce.300ms="searchPok('honor')"
                                   @keydown.enter.prevent="searchPok('honor')"
                                   placeholder="Ketik nama survei, uraian, atau kode akun honor..."
                                   class="w-full border border-sky-200 rounded-xl pl-3.5 pr-8 py-2.5 bg-white text-xs focus:ring-2 focus:ring-sky-200 focus:border-sky-400 outline-none">
                            <button type="button" x-show="pokHonorResults.length > 0" @click="pokHonorResults = []"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">&times;</button>
                        </div>
                        <button type="button" @click="searchPok('honor')" class="px-3.5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer transition">Cari</button>
                    </div>

                    <template x-if="pokHonorResults.length > 0">
                        <div class="mt-2 max-h-72 overflow-y-auto space-y-2 bg-white rounded-2xl border border-sky-200 p-2.5 shadow-lg">
                            <div class="flex items-center justify-between px-1 pb-1 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase">
                                <span x-text="`Hasil Pencarian (${pokHonorResults.length})`"></span>
                                <button type="button" @click="pokHonorResults = []" class="text-sky-600 hover:underline cursor-pointer">Tutup</button>
                            </div>
                            <template x-for="item in pokHonorResults" :key="item.id">
                                <button type="button" @click="addPokItem('honor', item)"
                                        class="w-full text-left p-3 rounded-xl border transition cursor-pointer space-y-1.5"
                                        :class="selectedHonorPoks.some(x => Number(x.id) === Number(item.id)) ? 'bg-sky-50/70 border-sky-300' : 'bg-slate-50/50 border-slate-200/70 hover:bg-sky-50/60 hover:border-sky-300'">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-mono text-[10px] font-bold" x-text="item.ro_kode || '-'"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-700 font-mono text-[10px] font-semibold" x-text="`Akun ${item.akun_kode || '-'}`"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[10px] font-semibold" x-text="`Komp ${item.komponen_kode || '-'}`"></span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="selectedHonorPoks.some(x => Number(x.id) === Number(item.id)) ? 'bg-emerald-100 text-emerald-700' : 'bg-sky-600 text-white'"
                                              x-text="selectedHonorPoks.some(x => Number(x.id) === Number(item.id)) ? '✓ Terpilih' : '+ Pilih'"></span>
                                    </div>
                                    <div class="text-xs font-bold text-slate-800 leading-snug" x-text="item.uraian"></div>
                                    <div class="text-[10px] text-slate-500" x-text="item.ro_nama || item.kegiatan_nama || ''"></div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/60 text-[11px]">
                                        <span class="text-slate-600">Vol: <strong x-text="`${item.volume} ${item.satuan || ''}`"></strong></span>
                                        <span class="text-sky-700 font-bold" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'sat'}`"></span>
                                        <span class="text-slate-800 font-extrabold">Pagu: <span x-text="formatRupiah(item.jumlah)"></span></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="space-y-2">
                    <template x-if="selectedHonorPoks.length === 0">
                        <div class="p-3 rounded-xl border border-dashed border-sky-200 text-center text-[11px] text-sky-700/70">
                            Belum ada POK Honor dipilih. Klik kolom pencarian di atas.
                        </div>
                    </template>
                    <template x-for="(item, idx) in selectedHonorPoks" :key="item.id">
                        <div class="flex items-start justify-between gap-2.5 p-3 rounded-xl bg-white border border-sky-200 shadow-2xs text-[11px]">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-mono text-[10px] font-bold" x-text="item.ro_kode || item.akun_kode || 'POK'"></span>
                                    <span class="text-slate-400 text-[10px]" x-text="item.komponen_kode ? `Komp ${item.komponen_kode}` : ''"></span>
                                </div>
                                <div class="font-bold text-slate-800 leading-snug" x-text="item.uraian"></div>
                                <div class="text-slate-500">
                                    Tarif: <strong class="text-sky-700" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'sat'}`"></strong>
                                    &bull; Pagu: <strong class="text-slate-700" x-text="formatRupiah(item.jumlah)"></strong>
                                </div>
                            </div>
                            <button type="button" @click="selectedHonorPoks.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 font-bold px-1.5 py-0.5 rounded-lg hover:bg-rose-50 cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- POK Translok --}}
            <div class="p-5 rounded-2xl bg-emerald-50/40 border border-emerald-200/80 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="font-extrabold text-emerald-950 text-sm flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <span>POK Translok</span>
                        </div>
                        <p class="text-[11px] text-emerald-700/80">Bisa pilih lebih dari 1 item transport lokal.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-white border border-emerald-200 text-emerald-800 font-bold text-[11px]"
                          x-text="`Total: ${formatRupiah(selectedTranslokPoks.reduce((s, x) => s + Number(x.jumlah || 0), 0))}`"></span>
                </div>

                <div class="relative">
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <input type="text" x-model="pokTranslokSearch"
                                   @focus="if (pokTranslokResults.length === 0) searchPok('translok')"
                                   @input.debounce.300ms="searchPok('translok')"
                                   @keydown.enter.prevent="searchPok('translok')"
                                   placeholder="Ketik nama survei, transport lokal, atau kode..."
                                   class="w-full border border-emerald-200 rounded-xl pl-3.5 pr-8 py-2.5 bg-white text-xs focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400 outline-none">
                            <button type="button" x-show="pokTranslokResults.length > 0" @click="pokTranslokResults = []"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">&times;</button>
                        </div>
                        <button type="button" @click="searchPok('translok')" class="px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer transition">Cari</button>
                    </div>

                    <template x-if="pokTranslokResults.length > 0">
                        <div class="mt-2 max-h-72 overflow-y-auto space-y-2 bg-white rounded-2xl border border-emerald-200 p-2.5 shadow-lg">
                            <div class="flex items-center justify-between px-1 pb-1 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase">
                                <span x-text="`Hasil Pencarian (${pokTranslokResults.length})`"></span>
                                <button type="button" @click="pokTranslokResults = []" class="text-emerald-600 hover:underline cursor-pointer">Tutup</button>
                            </div>
                            <template x-for="item in pokTranslokResults" :key="item.id">
                                <button type="button" @click="addPokItem('translok', item)"
                                        class="w-full text-left p-3 rounded-xl border transition cursor-pointer space-y-1.5"
                                        :class="selectedTranslokPoks.some(x => Number(x.id) === Number(item.id)) ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50/50 border-slate-200/70 hover:bg-emerald-50/60 hover:border-emerald-300'">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-mono text-[10px] font-bold" x-text="item.ro_kode || '-'"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-700 font-mono text-[10px] font-semibold" x-text="`Akun ${item.akun_kode || '-'}`"></span>
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-semibold" x-text="`Komp ${item.komponen_kode || '-'}`"></span>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              :class="selectedTranslokPoks.some(x => Number(x.id) === Number(item.id)) ? 'bg-emerald-700 text-white' : 'bg-emerald-600 text-white'"
                                              x-text="selectedTranslokPoks.some(x => Number(x.id) === Number(item.id)) ? '✓ Terpilih' : '+ Pilih'"></span>
                                    </div>
                                    <div class="text-xs font-bold text-slate-800 leading-snug" x-text="item.uraian"></div>
                                    <div class="text-[10px] text-slate-500" x-text="item.ro_nama || item.kegiatan_nama || ''"></div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/60 text-[11px]">
                                        <span class="text-slate-600">Vol: <strong x-text="`${item.volume} ${item.satuan || ''}`"></strong></span>
                                        <span class="text-emerald-700 font-bold" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'OK'}`"></span>
                                        <span class="text-slate-800 font-extrabold">Pagu: <span x-text="formatRupiah(item.jumlah)"></span></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="space-y-2">
                    <template x-if="selectedTranslokPoks.length === 0">
                        <div class="p-3 rounded-xl border border-dashed border-emerald-200 text-center text-[11px] text-emerald-700/70">
                            Belum ada POK Translok dipilih. Klik kolom pencarian di atas.
                        </div>
                    </template>
                    <template x-for="(item, idx) in selectedTranslokPoks" :key="item.id">
                        <div class="flex items-start justify-between gap-2.5 p-3 rounded-xl bg-white border border-emerald-200 shadow-2xs text-[11px]">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono text-[10px] font-bold" x-text="item.ro_kode || item.akun_kode || 'POK'"></span>
                                    <span class="text-slate-400 text-[10px]" x-text="item.komponen_kode ? `Komp ${item.komponen_kode}` : ''"></span>
                                </div>
                                <div class="font-bold text-slate-800 leading-snug" x-text="item.uraian"></div>
                                <div class="text-slate-500">
                                    Tarif: <strong class="text-emerald-700" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'OK'}`"></strong>
                                    &bull; Pagu: <strong class="text-slate-700" x-text="formatRupiah(item.jumlah)"></strong>
                                </div>
                            </div>
                            <button type="button" @click="selectedTranslokPoks.splice(idx, 1)" class="text-rose-500 hover:text-rose-700 font-bold px-1.5 py-0.5 rounded-lg hover:bg-rose-50 cursor-pointer">&times;</button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 3" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="submitQ4()" :disabled="busy"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                <span x-text="busy ? 'Menyimpan...' : 'Simpan Periode & Lanjut'"></span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    {{-- Q5: TAHAPAN KEGIATAN --}}
    <div x-show="qIndex === 5" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 5</span>
                <h2 class="text-xl font-extrabold text-slate-800">Pilih atau Buat Tahapan Kegiatan</h2>
                <p class="text-xs text-slate-500">Tentukan tahapan dan level wilayah tugas yang akan dialokasikan.</p>
            </div>
            <button type="button" @click="resetSubForm()"
                    class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/70 text-xs font-bold cursor-pointer shrink-0">
                + Buat Tahapan Baru
            </button>
        </div>

        <template x-if="subKegiatans.length > 0">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <template x-for="s in subKegiatans" :key="s.id">
                    <button type="button" @click="selectExistingSub(s)"
                            class="text-left p-3.5 rounded-2xl border transition cursor-pointer"
                            :class="Number(subForm.sub_id) === Number(s.id) ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-200/60' : 'border-slate-200 bg-slate-50/50 hover:bg-slate-50'">
                        <div class="text-xs font-bold text-slate-800" x-text="s.nama"></div>
                        <div class="text-[11px] text-slate-500 mt-1" x-text="`${s.jenis_tahapan} • Level: ${s.level_wilayah || 'kecamatan'}`"></div>
                    </button>
                </template>
            </div>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Nama Tahapan *</label>
                <input type="text" x-model="subForm.nama" placeholder="Contoh: Pendataan Lapangan"
                       class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Tahapan *</label>
                <select x-model="subForm.jenis_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    <option value="Pelaksanaan">Pelaksanaan</option>
                    <option value="Persiapan">Persiapan</option>
                    <option value="Monev">Monev</option>
                    <option value="Pengolahan">Pengolahan</option>
                    <option value="Diseminasi">Diseminasi</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Level Wilayah Tugas *</label>
                <select x-model="subForm.level_wilayah" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    <option value="kecamatan">Kecamatan (7 digit)</option>
                    <option value="desa">Desa/Kelurahan (10 digit)</option>
                    <option value="sls">SLS (14 digit)</option>
                    <option value="sub_sls">Sub-SLS (16 digit)</option>
                    <option value="nks">NKS</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                <input type="date" x-model="subForm.tgl_mulai_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Deadline Tahapan</label>
                <input type="date" x-model="subForm.deadline_tahapan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
            </div>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 4" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="submitQ5()" :disabled="busy"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                <span x-text="busy ? 'Menyimpan...' : 'Simpan Tahapan & Lanjut'"></span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    {{-- Q6: TAMBAH PETUGAS & RELASI WILAYAH --}}
    <div x-show="qIndex === 6" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 6</span>
                <h2 class="text-xl font-extrabold text-slate-800">Siapa saja Petugas, Pengawas (PML), dan Wilayah Tugasnya?</h2>
                <p class="text-xs text-slate-500">Download template Excel atau langsung copas kolom <code>nama_petugas</code>, <code>nama_pengawas</code>, <code>id_wilayah</code>.</p>
            </div>
            <a href="{{ route('input-satu-pintu.template') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold shrink-0">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Download Template Excel</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                <label class="block font-bold text-slate-700">Upload File Excel (.xlsx / .xls)</label>
                <input type="file" x-ref="excelFile" accept=".xlsx,.xls"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-slate-200 file:bg-white file:text-xs file:font-semibold">
                <button type="button" @click="parseExcel('file')" :disabled="busy"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold cursor-pointer">
                    Upload &amp; Tampilkan Tabel
                </button>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                <label class="block font-bold text-slate-700">Atau Copas Langsung dari Excel (&gt;1 baris)</label>
                <textarea x-model="pastedSpreadsheet" rows="3"
                          @paste="setTimeout(() => parseExcel('paste'), 50)"
                          placeholder="Tempel (Ctrl+V) beberapa baris dari Excel: Petugas | Pengawas | ID Wilayah..."
                          class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-mono text-[11px]"></textarea>
                <div class="flex items-center gap-2">
                    <button type="button" @click="parseExcel('paste')" :disabled="busy"
                            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
                        Proses Teks Copas
                    </button>
                    <button type="button" x-show="pplRows.length > 0" @click="pplRows = []; pastedSpreadsheet = ''"
                            class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 font-semibold cursor-pointer">
                        Bersihkan
                    </button>
                </div>
            </div>
        </div>

        {{-- Banner Ketidakcocokan Level Wilayah (di atas tabel) --}}
        <template x-if="levelMismatch">
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="space-y-1 text-amber-900">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0"></i>
                        <span>Ketidakcocokan Kode Wilayah!</span>
                    </div>
                    <p class="leading-relaxed">
                        Kode yang dimasukkan adalah kode <strong x-text="levelMismatch.detected_label"></strong>,
                        sedangkan saat menetapkan di awal adalah <strong x-text="levelMismatch.current_label"></strong>.
                        Apakah Anda ingin melakukan perubahan wilayah kerja jadi <strong x-text="levelMismatch.detected_label"></strong>?
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="applyLevelMismatch()" :disabled="busy"
                            class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-2xs transition cursor-pointer disabled:opacity-50">
                        <span x-text="`Ubah Wilayah Jadi ${levelMismatch.detected_label}`"></span>
                    </button>
                    <button type="button" @click="levelMismatch = null"
                            class="px-3 py-2.5 rounded-xl bg-white border border-amber-200 text-amber-800 font-semibold hover:bg-amber-100 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </template>

        {{-- Toolbar & Tabel Preview Copas / Excel --}}
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2">
                <button type="button" @click="addEmptyRow()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer transition">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Baris</span>
                </button>
                <span class="text-slate-500 font-medium" x-text="`${pplRows.length} baris`"></span>
            </div>
            <button type="button" x-show="pplRows.length > 0" @click="recheckRows()" :disabled="busy"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer transition disabled:opacity-50">
                <i data-lucide="search-check" class="w-4 h-4"></i>
                <span x-text="busy ? 'Memeriksa...' : 'Cek Nama & ID Wilayah'"></span>
            </button>
        </div>

        <template x-if="pplRows.length > 0">
            <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px]">
                        <tr>
                            <th class="px-3 py-2.5 w-10 text-center">#</th>
                            <th class="px-3 py-2.5 min-w-[230px]">Petugas (PPL)</th>
                            <th class="px-3 py-2.5 min-w-[230px]">Pengawas (PML)</th>
                            <th class="px-3 py-2.5 min-w-[240px]">ID Wilayah (7/10/14/16 Digit)</th>
                            <th class="px-3 py-2.5 w-14 text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, idx) in pplRows" :key="idx">
                            <tr class="align-top" :class="(!row.user_id || row.invalid_wilayah.length > 0) ? 'bg-rose-50/40' : 'hover:bg-slate-50/60'">
                                <td class="px-3 py-2.5 text-center text-slate-400 font-bold" x-text="idx + 1"></td>
                                <td class="px-3 py-2.5 space-y-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" x-model="row.raw_petugas"
                                               @input="row.user_id = null; row.pendata_check = null"
                                               placeholder="Ketik / tempel nama petugas"
                                               class="flex-1 border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white text-xs font-medium">
                                        <button type="button" @click="openCandidateModal(idx, 'pendata')" title="Cari / pilih saran nama petugas"
                                                class="p-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 text-slate-500 hover:text-sky-700 cursor-pointer shrink-0">
                                            <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                    <template x-if="row.pendata_check">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span x-show="row.pendata_check.status === 'matched'"
                                                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                &#10003; <span x-text="`${row.pendata_check.selected?.name} (${row.pendata_check.selected?.tipe || ''})`"></span>
                                            </span>
                                            <button type="button" x-show="row.pendata_check.status === 'ambiguous'"
                                                    @click="openCandidateModal(idx, 'pendata')"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 text-[10px] font-bold cursor-pointer">
                                                &#9888; <span x-text="row.pendata_check.message"></span>
                                            </button>
                                            <button type="button" x-show="row.pendata_check.status === 'not_found' || row.pendata_check.status === 'empty_error'"
                                                    @click="openCandidateModal(idx, 'pendata')"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 text-[10px] font-bold cursor-pointer">
                                                &#10007; <span x-text="`${row.pendata_check.message} • Klik cari/pilih`"></span>
                                            </button>
                                        </div>
                                    </template>
                                </td>
                                <td class="px-3 py-2.5 space-y-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" x-model="row.raw_pengawas"
                                               @input="row.pengawas_id = null; row.pengawas_check = null"
                                               placeholder="Opsional (kosongkan jika tanpa PML)"
                                               class="flex-1 border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white text-xs font-medium">
                                        <button type="button" @click="openCandidateModal(idx, 'pengawas')" title="Cari / pilih saran nama pengawas"
                                                class="p-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 text-slate-500 hover:text-sky-700 cursor-pointer shrink-0">
                                            <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                    <template x-if="!row.pengawas_check || row.pengawas_check.status === 'empty'">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 border border-slate-200/80 text-[10px] font-semibold">
                                            Tidak ada pengawas
                                        </span>
                                    </template>
                                    <template x-if="row.pengawas_check && row.pengawas_check.status !== 'empty'">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span x-show="row.pengawas_check.status === 'matched'"
                                                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                &#10003; <span x-text="`${row.pengawas_check.selected?.name} (${row.pengawas_check.selected?.tipe || ''})`"></span>
                                            </span>
                                            <button type="button" x-show="row.pengawas_check.status === 'ambiguous'"
                                                    @click="openCandidateModal(idx, 'pengawas')"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 text-[10px] font-bold cursor-pointer">
                                                &#9888; <span x-text="row.pengawas_check.message"></span>
                                            </button>
                                            <button type="button" x-show="row.pengawas_check.status === 'not_found'"
                                                    @click="openCandidateModal(idx, 'pengawas')"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 text-[10px] font-bold cursor-pointer">
                                                &#10007; <span x-text="`${row.pengawas_check.message} • Klik cari/pilih`"></span>
                                            </button>
                                        </div>
                                    </template>
                                </td>
                                <td class="px-3 py-2.5 space-y-1">
                                    <input type="text" x-model="row.raw_id_wilayah"
                                           @input="row.wilayah_tugas = []; row.invalid_wilayah = []"
                                           placeholder="Contoh: 3307010 atau pisah koma"
                                           class="w-full border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white font-mono text-xs">
                                    <div class="text-[11px] font-medium text-emerald-700" x-show="row.wilayah_tugas.length > 0" x-text="row.wilayah_tugas.join(', ')"></div>
                                    <template x-if="row.invalid_wilayah.length > 0">
                                        <div class="text-[11px] text-rose-600 font-semibold" x-text="'ID salah: ' + row.invalid_wilayah.join(', ')"></div>
                                    </template>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <button type="button" @click="pplRows.splice(idx, 1)" class="text-rose-600 font-bold cursor-pointer text-base">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 5" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="submitQ6()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                <span>Nama &amp; Wilayah Fix &rarr;</span>
            </button>
        </div>
    </div>

    {{-- Q7: ANGGARAN & BEBAN PPL --}}
    <div x-show="qIndex === 7" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Pertanyaan 7</span>
            <h2 class="text-xl font-extrabold text-slate-800">Bagaimana Anggaran POK &amp; Beban Kerja untuk PPL?</h2>
            <p class="text-xs text-slate-500">Pilih komponen anggaran PPL, POK-nya, dan apakah beban semua PPL sama atau berbeda per baris.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Komponen Anggaran PPL *</label>
                <select x-model="pplBudget.komponen" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 bg-white font-semibold">
                    <option value="honor">Honor Saja</option>
                    <option value="translok">Translok Saja</option>
                    <option value="keduanya">Keduanya (Honor &amp; Translok)</option>
                    <option value="tanpa">Tanpa Anggaran</option>
                </select>
            </div>

            {{-- Custom Dropdown POK Honor PPL --}}
            <div x-show="pplBudget.komponen === 'honor' || pplBudget.komponen === 'keduanya'" class="relative">
                <label class="block font-semibold text-slate-700 mb-1.5">POK Honor PPL *</label>
                <button type="button" @click="openPokDropdown = (openPokDropdown === 'ppl_honor' ? '' : 'ppl_honor')"
                        class="w-full text-left border border-sky-200 rounded-xl px-3.5 py-2.5 bg-sky-50/40 hover:bg-sky-50/80 transition flex items-center justify-between gap-2 cursor-pointer">
                    <div class="min-w-0">
                        <template x-if="getSelectedPok(selectedHonorPoks, pplBudget.pok_honor_id)">
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-800 leading-snug" x-text="getSelectedPok(selectedHonorPoks, pplBudget.pok_honor_id).uraian"></div>
                                <div class="text-[11px] text-sky-700 font-semibold"
                                     x-text="`${getSelectedPok(selectedHonorPoks, pplBudget.pok_honor_id).ro_kode || '-'} • ${formatRupiah(getSelectedPok(selectedHonorPoks, pplBudget.pok_honor_id).harga_satuan)}/${getSelectedPok(selectedHonorPoks, pplBudget.pok_honor_id).satuan || 'sat'}`"></div>
                            </div>
                        </template>
                        <template x-if="!getSelectedPok(selectedHonorPoks, pplBudget.pok_honor_id)">
                            <span class="text-slate-400">-- Pilih POK Honor PPL --</span>
                        </template>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-sky-600 shrink-0"></i>
                </button>
                <div x-show="openPokDropdown === 'ppl_honor'" @click.outside="openPokDropdown = ''" x-cloak
                     class="mt-1.5 max-h-64 overflow-y-auto space-y-1.5 bg-white rounded-2xl border border-sky-200 p-2 shadow-xl z-20">
                    <template x-for="item in selectedHonorPoks" :key="'ppl-h-' + item.id">
                        <button type="button" @click="pplBudget.pok_honor_id = String(item.id); applyPokToPpl(); openPokDropdown = ''"
                                class="w-full text-left p-2.5 rounded-xl border transition cursor-pointer space-y-1"
                                :class="Number(pplBudget.pok_honor_id) === Number(item.id) ? 'bg-sky-50 border-sky-400' : 'border-slate-100 hover:bg-sky-50/50'">
                            <div class="flex items-center justify-between gap-1 text-[10px]">
                                <span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 font-mono font-bold" x-text="`${item.ro_kode || '-'} • Akun ${item.akun_kode || '-'}`"></span>
                                <span x-show="Number(pplBudget.pok_honor_id) === Number(item.id)" class="text-emerald-600 font-bold">✓ Terpilih</span>
                            </div>
                            <div class="font-bold text-slate-800 text-xs leading-snug" x-text="item.uraian"></div>
                            <div class="text-[11px] text-slate-500 flex justify-between">
                                <span class="text-sky-700 font-bold" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'sat'}`"></span>
                                <span>Pagu: <strong x-text="formatRupiah(item.jumlah)"></strong></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Custom Dropdown POK Translok PPL --}}
            <div x-show="pplBudget.komponen === 'translok' || pplBudget.komponen === 'keduanya'" class="relative">
                <label class="block font-semibold text-slate-700 mb-1.5">POK Translok PPL *</label>
                <button type="button" @click="openPokDropdown = (openPokDropdown === 'ppl_translok' ? '' : 'ppl_translok')"
                        class="w-full text-left border border-emerald-200 rounded-xl px-3.5 py-2.5 bg-emerald-50/40 hover:bg-emerald-50/80 transition flex items-center justify-between gap-2 cursor-pointer">
                    <div class="min-w-0">
                        <template x-if="getSelectedPok(selectedTranslokPoks, pplBudget.pok_translok_id)">
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-800 leading-snug" x-text="getSelectedPok(selectedTranslokPoks, pplBudget.pok_translok_id).uraian"></div>
                                <div class="text-[11px] text-emerald-700 font-semibold"
                                     x-text="`${getSelectedPok(selectedTranslokPoks, pplBudget.pok_translok_id).ro_kode || '-'} • ${formatRupiah(getSelectedPok(selectedTranslokPoks, pplBudget.pok_translok_id).harga_satuan)}/${getSelectedPok(selectedTranslokPoks, pplBudget.pok_translok_id).satuan || 'OK'}`"></div>
                            </div>
                        </template>
                        <template x-if="!getSelectedPok(selectedTranslokPoks, pplBudget.pok_translok_id)">
                            <span class="text-slate-400">-- Pilih POK Translok PPL --</span>
                        </template>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                </button>
                <div x-show="openPokDropdown === 'ppl_translok'" @click.outside="openPokDropdown = ''" x-cloak
                     class="mt-1.5 max-h-64 overflow-y-auto space-y-1.5 bg-white rounded-2xl border border-emerald-200 p-2 shadow-xl z-20">
                    <template x-for="item in selectedTranslokPoks" :key="'ppl-t-' + item.id">
                        <button type="button" @click="pplBudget.pok_translok_id = String(item.id); openPokDropdown = ''"
                                class="w-full text-left p-2.5 rounded-xl border transition cursor-pointer space-y-1"
                                :class="Number(pplBudget.pok_translok_id) === Number(item.id) ? 'bg-emerald-50 border-emerald-400' : 'border-slate-100 hover:bg-emerald-50/50'">
                            <div class="flex items-center justify-between gap-1 text-[10px]">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono font-bold" x-text="`${item.ro_kode || '-'} • Akun ${item.akun_kode || '-'}`"></span>
                                <span x-show="Number(pplBudget.pok_translok_id) === Number(item.id)" class="text-emerald-700 font-bold">✓ Terpilih</span>
                            </div>
                            <div class="font-bold text-slate-800 text-xs leading-snug" x-text="item.uraian"></div>
                            <div class="text-[11px] text-slate-500 flex justify-between">
                                <span class="text-emerald-700 font-bold" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'OK'}`"></span>
                                <span>Pagu: <strong x-text="formatRupiah(item.jumlah)"></strong></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Apakah Beban PPL Sama Semua?</label>
                <div class="flex gap-2 mt-1">
                    <button type="button" @click="pplBudget.sama_semua = true; applyUniformPpl()"
                            class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer"
                            :class="pplBudget.sama_semua ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200'">
                        Ya, Sama
                    </button>
                    <button type="button" @click="pplBudget.sama_semua = false"
                            class="px-3 py-1.5 rounded-xl border text-xs font-bold cursor-pointer"
                            :class="!pplBudget.sama_semua ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200'">
                        Tidak, Per Baris
                    </button>
                </div>
            </div>
            <div x-show="pplBudget.sama_semua">
                <label class="block font-semibold text-slate-700 mb-1">Target Volume per PPL *</label>
                <input type="number" min="1" x-model.number="pplBudget.target_uniform" @input="applyUniformPpl()"
                       class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Satuan &amp; Honor/Satuan</label>
                <div class="flex gap-2">
                    <input type="text" x-model="pplBudget.satuan" class="w-1/2 border border-slate-200 rounded-xl px-3 py-2 bg-white" placeholder="Satuan">
                    <input type="number" min="0" x-model.number="pplBudget.honor_satuan" class="w-1/2 border border-slate-200 rounded-xl px-3 py-2 bg-white" placeholder="Honor">
                </div>
            </div>
        </div>

        <div x-show="!pplBudget.sama_semua" class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-bold text-slate-700">Isi Beban Per Baris (Bisa Paste multi-baris dari Excel atau klik &darr;)</span>
                <template x-if="selectedPplCells.length > 0">
                    <div class="flex items-center gap-2">
                        <input type="number" min="1" x-model.number="bulkFillValue" class="w-20 border border-indigo-300 rounded-lg px-2 py-1 text-xs">
                        <button type="button" @click="applyToSelectedCells()" class="px-3 py-1 rounded-lg bg-indigo-600 text-white font-bold text-xs cursor-pointer">
                            Terapkan ke <span x-text="selectedPplCells.length"></span> Baris
                        </button>
                    </div>
                </template>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 text-slate-600 uppercase text-[10px]">
                        <tr>
                            <th class="px-3 py-2 w-10 text-center">Pilih</th>
                            <th class="px-3 py-2">Nama PPL</th>
                            <th class="px-3 py-2">Wilayah</th>
                            <th class="px-3 py-2 w-40">Target Volume</th>
                            <th class="px-3 py-2 w-32 text-right">Total Honor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, idx) in pplRows" :key="idx">
                            <tr>
                                <td class="px-3 py-2 text-center"><input type="checkbox" :value="idx" x-model="selectedPplCells" class="rounded border-slate-300"></td>
                                <td class="px-3 py-2 font-semibold text-slate-800" x-text="getUserName(row.user_id)"></td>
                                <td class="px-3 py-2 text-[11px] text-slate-500" x-text="row.wilayah_tugas.join(', ') || '-'"></td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-1">
                                        <input type="number" min="1" x-model.number="row.target_volume" @paste="handleCellPaste($event, idx)"
                                               class="w-24 border border-slate-200 rounded-lg px-2 py-1 text-xs font-bold bg-white">
                                        <button type="button" @click="fillDownFrom(idx)" title="Salin ke baris bawah"
                                                class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-indigo-100 text-slate-600 text-[10px] font-bold cursor-pointer">&darr;</button>
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-right font-bold"
                                    x-text="formatRupiah((pplBudget.komponen === 'honor' || pplBudget.komponen === 'keduanya') ? (row.target_volume * pplBudget.honor_satuan) : 0)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 6" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="submitQ7()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                <span>Lanjut &rarr;</span>
            </button>
        </div>
    </div>

    {{-- Q8: ANGGARAN & BEBAN PML (HANYA JIKA ADA PENGAWAS) --}}
    <div x-show="qIndex === 8" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-indigo-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Pertanyaan 8</span>
            <h2 class="text-xl font-extrabold text-indigo-950">Bagaimana Anggaran POK untuk Pengawas (PML)?</h2>
            <p class="text-xs text-slate-500">Volume PML otomatis menjumlahkan total muatan PPL binaannya.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Komponen Anggaran PML *</label>
                <select x-model="pmlBudget.komponen" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 bg-white font-semibold">
                    <option value="honor">Honor Saja</option>
                    <option value="translok">Translok Saja</option>
                    <option value="keduanya">Keduanya (Honor &amp; Translok)</option>
                    <option value="tanpa">Tanpa Anggaran</option>
                </select>
            </div>

            {{-- Custom Dropdown POK Honor PML --}}
            <div x-show="pmlBudget.komponen === 'honor' || pmlBudget.komponen === 'keduanya'" class="relative">
                <label class="block font-semibold text-slate-700 mb-1.5">POK Honor PML *</label>
                <button type="button" @click="openPokDropdown = (openPokDropdown === 'pml_honor' ? '' : 'pml_honor')"
                        class="w-full text-left border border-indigo-200 rounded-xl px-3.5 py-2.5 bg-indigo-50/40 hover:bg-indigo-50/80 transition flex items-center justify-between gap-2 cursor-pointer">
                    <div class="min-w-0">
                        <template x-if="getSelectedPok(selectedHonorPoks, pmlBudget.pok_honor_id)">
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-800 leading-snug" x-text="getSelectedPok(selectedHonorPoks, pmlBudget.pok_honor_id).uraian"></div>
                                <div class="text-[11px] text-indigo-700 font-semibold"
                                     x-text="`${getSelectedPok(selectedHonorPoks, pmlBudget.pok_honor_id).ro_kode || '-'} • ${formatRupiah(getSelectedPok(selectedHonorPoks, pmlBudget.pok_honor_id).harga_satuan)}/${getSelectedPok(selectedHonorPoks, pmlBudget.pok_honor_id).satuan || 'sat'}`"></div>
                            </div>
                        </template>
                        <template x-if="!getSelectedPok(selectedHonorPoks, pmlBudget.pok_honor_id)">
                            <span class="text-slate-400">-- Pilih POK Honor PML --</span>
                        </template>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-indigo-600 shrink-0"></i>
                </button>
                <div x-show="openPokDropdown === 'pml_honor'" @click.outside="openPokDropdown = ''" x-cloak
                     class="mt-1.5 max-h-64 overflow-y-auto space-y-1.5 bg-white rounded-2xl border border-indigo-200 p-2 shadow-xl z-20">
                    <template x-for="item in selectedHonorPoks" :key="'pml-h-' + item.id">
                        <button type="button" @click="pmlBudget.pok_honor_id = String(item.id); applyPokToPml(); openPokDropdown = ''"
                                class="w-full text-left p-2.5 rounded-xl border transition cursor-pointer space-y-1"
                                :class="Number(pmlBudget.pok_honor_id) === Number(item.id) ? 'bg-indigo-50 border-indigo-400' : 'border-slate-100 hover:bg-indigo-50/50'">
                            <div class="flex items-center justify-between gap-1 text-[10px]">
                                <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 font-mono font-bold" x-text="`${item.ro_kode || '-'} • Akun ${item.akun_kode || '-'}`"></span>
                                <span x-show="Number(pmlBudget.pok_honor_id) === Number(item.id)" class="text-emerald-600 font-bold">✓ Terpilih</span>
                            </div>
                            <div class="font-bold text-slate-800 text-xs leading-snug" x-text="item.uraian"></div>
                            <div class="text-[11px] text-slate-500 flex justify-between">
                                <span class="text-indigo-700 font-bold" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'sat'}`"></span>
                                <span>Pagu: <strong x-text="formatRupiah(item.jumlah)"></strong></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Custom Dropdown POK Translok PML --}}
            <div x-show="pmlBudget.komponen === 'translok' || pmlBudget.komponen === 'keduanya'" class="relative">
                <label class="block font-semibold text-slate-700 mb-1.5">POK Translok PML *</label>
                <button type="button" @click="openPokDropdown = (openPokDropdown === 'pml_translok' ? '' : 'pml_translok')"
                        class="w-full text-left border border-emerald-200 rounded-xl px-3.5 py-2.5 bg-emerald-50/40 hover:bg-emerald-50/80 transition flex items-center justify-between gap-2 cursor-pointer">
                    <div class="min-w-0">
                        <template x-if="getSelectedPok(selectedTranslokPoks, pmlBudget.pok_translok_id)">
                            <div class="space-y-0.5">
                                <div class="font-bold text-slate-800 leading-snug" x-text="getSelectedPok(selectedTranslokPoks, pmlBudget.pok_translok_id).uraian"></div>
                                <div class="text-[11px] text-emerald-700 font-semibold"
                                     x-text="`${getSelectedPok(selectedTranslokPoks, pmlBudget.pok_translok_id).ro_kode || '-'} • ${formatRupiah(getSelectedPok(selectedTranslokPoks, pmlBudget.pok_translok_id).harga_satuan)}/${getSelectedPok(selectedTranslokPoks, pmlBudget.pok_translok_id).satuan || 'OK'}`"></div>
                            </div>
                        </template>
                        <template x-if="!getSelectedPok(selectedTranslokPoks, pmlBudget.pok_translok_id)">
                            <span class="text-slate-400">-- Pilih POK Translok PML --</span>
                        </template>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                </button>
                <div x-show="openPokDropdown === 'pml_translok'" @click.outside="openPokDropdown = ''" x-cloak
                     class="mt-1.5 max-h-64 overflow-y-auto space-y-1.5 bg-white rounded-2xl border border-emerald-200 p-2 shadow-xl z-20">
                    <template x-for="item in selectedTranslokPoks" :key="'pml-t-' + item.id">
                        <button type="button" @click="pmlBudget.pok_translok_id = String(item.id); openPokDropdown = ''"
                                class="w-full text-left p-2.5 rounded-xl border transition cursor-pointer space-y-1"
                                :class="Number(pmlBudget.pok_translok_id) === Number(item.id) ? 'bg-emerald-50 border-emerald-400' : 'border-slate-100 hover:bg-emerald-50/50'">
                            <div class="flex items-center justify-between gap-1 text-[10px]">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono font-bold" x-text="`${item.ro_kode || '-'} • Akun ${item.akun_kode || '-'}`"></span>
                                <span x-show="Number(pmlBudget.pok_translok_id) === Number(item.id)" class="text-emerald-700 font-bold">✓ Terpilih</span>
                            </div>
                            <div class="font-bold text-slate-800 text-xs leading-snug" x-text="item.uraian"></div>
                            <div class="text-[11px] text-slate-500 flex justify-between">
                                <span class="text-emerald-700 font-bold" x-text="`${formatRupiah(item.harga_satuan)}/${item.satuan || 'OK'}`"></span>
                                <span>Pagu: <strong x-text="formatRupiah(item.jumlah)"></strong></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200/80">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-indigo-50/60 text-indigo-900 uppercase text-[10px]">
                    <tr>
                        <th class="px-3 py-2.5">#</th>
                        <th class="px-3 py-2.5">Pengawas (PML)</th>
                        <th class="px-3 py-2.5">PPL Binaan</th>
                        <th class="px-3 py-2.5 text-right">Total Muatan</th>
                        <th class="px-3 py-2.5 text-right">Total Honor PML</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(pml, idx) in computedPmlRows" :key="pml.user_id">
                        <tr>
                            <td class="px-3 py-2 text-slate-400" x-text="idx + 1"></td>
                            <td class="px-3 py-2 font-bold text-slate-800" x-text="pml.name"></td>
                            <td class="px-3 py-2 text-slate-600" x-text="pml.ppl_names.join(', ')"></td>
                            <td class="px-3 py-2 text-right font-extrabold text-indigo-700" x-text="`${pml.target_volume} ${pmlBudget.satuan || pplBudget.satuan}`"></td>
                            <td class="px-3 py-2 text-right font-bold"
                                x-text="formatRupiah((pmlBudget.komponen === 'honor' || pmlBudget.komponen === 'keduanya') ? (pml.target_volume * pmlBudget.honor_satuan) : 0)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = 7" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="qIndex = 9"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                <span>Lanjut ke Ringkasan &rarr;</span>
            </button>
        </div>
    </div>

    {{-- Q9: RINGKASAN & SIMPAN AKHIR --}}
    <div x-show="qIndex === 9" x-transition:enter="transition ease-out duration-250" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-cloak
         class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs space-y-6">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Selesai</span>
            <h2 class="text-xl font-extrabold text-slate-800">Siap Menyimpan Penugasan 1 Pintu?</h2>
            <p class="text-xs text-slate-500">Periksa ringkasan di bawah ini lalu klik Simpan.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <div class="text-[11px] text-slate-400">Master Kegiatan</div>
                <div class="font-bold text-slate-800 mt-1" x-text="masterForm.nama"></div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <div class="text-[11px] text-slate-400">Periode &amp; Tahapan</div>
                <div class="font-bold text-slate-800 mt-1" x-text="`${periodeForm.nama_periode} • ${subForm.nama}`"></div>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/70">
                <div class="text-[11px] text-emerald-700">Total PPL</div>
                <div class="text-lg font-extrabold text-emerald-800 mt-0.5" x-text="`${pplRows.length} Petugas`"></div>
            </div>
            <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200/70">
                <div class="text-[11px] text-indigo-700">Total PML</div>
                <div class="text-lg font-extrabold text-indigo-800 mt-0.5" x-text="`${computedPmlRows.length} Pengawas`"></div>
            </div>
        </div>

        <div class="flex justify-between pt-4 border-t border-slate-100">
            <button type="button" @click="qIndex = computedPmlRows.length > 0 ? 8 : 7"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">&larr; Kembali</button>
            <button type="button" @click="confirmSaveFinal()" :disabled="busy"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span x-text="busy ? 'Menyimpan...' : 'Simpan Penugasan 1 Pintu'"></span>
            </button>
        </div>
    </div>

    {{-- Modal Autocomplete & Saran Nama Mirip --}}
    <div x-show="candidateModal.open" x-cloak class="fixed inset-0 z-[110] overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs" @click="candidateModal.open = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl border border-slate-200/90 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-800" x-text="candidateModal.role === 'pendata' ? 'Pilih Petugas (PPL)' : 'Pilih Pengawas (PML)'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Input asal: <strong class="text-slate-700" x-text="candidateModal.rawInput || '-'"></strong>
                        </p>
                    </div>
                    <button type="button" @click="candidateModal.open = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
                </div>

                {{-- Nama yang mungkin dimaksud --}}
                <template x-if="candidateModal.suggestions.length > 0">
                    <div class="space-y-2">
                        <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Nama yang Mungkin Dimaksud</div>
                        <div class="max-h-40 overflow-y-auto space-y-1.5">
                            <template x-for="cand in candidateModal.suggestions" :key="'sug-' + cand.id">
                                <button type="button" @click="pickCandidate(cand)"
                                        class="w-full text-left p-2.5 rounded-xl border border-amber-200/80 bg-amber-50/40 hover:bg-amber-100/60 transition flex items-center justify-between gap-2 cursor-pointer text-xs">
                                    <div>
                                        <div class="font-bold text-slate-800" x-text="cand.name"></div>
                                        <div class="text-[11px] text-slate-500" x-text="`${cand.tipe || ''} • ${cand.domisili || '-'}`"></div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]" x-text="`${cand.similarity}% mirip`"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Autocomplete Search --}}
                <div class="space-y-2 text-xs">
                    <label class="block font-bold text-slate-700">Cari Manual (Nama, Email, NIP, Kec/Desa)</label>
                    <input type="text" x-model="candidateModal.search"
                           @input.debounce.250ms="searchCandidateUsers()"
                           placeholder="Ketik nama petugas atau pengawas..."
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50 focus:bg-white outline-none focus:ring-2 focus:ring-sky-200">
                    <div class="max-h-56 overflow-y-auto space-y-1.5 pt-1">
                        <template x-for="u in candidateModal.results" :key="'res-' + u.id">
                            <button type="button" @click="pickCandidate(u)"
                                    class="w-full text-left p-2.5 rounded-xl border border-slate-200/70 hover:bg-sky-50 hover:border-sky-300 transition flex items-center justify-between gap-2 cursor-pointer">
                                <div>
                                    <div class="font-bold text-slate-800" x-text="u.name"></div>
                                    <div class="text-[11px] text-slate-500" x-text="`${u.tipe || ''} • ${u.email || '-'} • ${u.domisili || '-'}`"></div>
                                </div>
                                <span class="px-2 py-0.5 rounded-lg bg-sky-100 text-sky-700 font-bold text-[10px]">Pilih</span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function inputSatuPintuApp() {
    const usersList = @json($users);
    const usersMap = {};
    for (const u of usersList) usersMap[u.id] = u.name;

    return {
        qIndex: 1,
        busy: false,

        rencanaMode: 'existing',
        selectedRencanaId: '',
        newRencana: {
            nama_kegiatan: '',
            nama_lengkap: '',
            tahun: {{ now()->year }},
            bulan_mulai: 1,
            bulan_selesai: 12,
            tim_kerja_id: {{ $timKerjas->first()?->id ?? 'null' }}
        },

        masterId: null,
        masterForm: { nama: '', nama_lengkap: '', tahun: {{ now()->year }}, tim_kerja_id: '', deskripsi: '' },

        periodes: [],
        periodeForm: { periode_id: '', nama_periode: '', tgl_mulai: '', tgl_selesai: '' },
        pokHonorSearch: '',
        pokHonorResults: [],
        selectedHonorPoks: [],
        pokTranslokSearch: '',
        pokTranslokResults: [],
        selectedTranslokPoks: [],

        subKegiatans: [],
        subForm: {
            sub_id: '',
            nama: '',
            jenis_tahapan: 'Pelaksanaan',
            kategori_sbml: 'pendataan',
            level_wilayah: 'kecamatan',
            tgl_mulai_tahapan: '',
            deadline_tahapan: '',
            estimasi_jam_per_satuan: 1.0
        },

        pastedSpreadsheet: '',
        pplRows: [],
        levelMismatch: null,
        openPokDropdown: '',
        selectedPplCells: [],
        bulkFillValue: 1,
        candidateModal: {
            open: false,
            rowIndex: null,
            role: 'pendata',
            rawInput: '',
            suggestions: [],
            search: '',
            results: []
        },

        pplBudget: {
            komponen: 'honor',
            pok_honor_id: '',
            pok_translok_id: '',
            sama_semua: true,
            target_uniform: 1,
            satuan: 'Dokumen',
            honor_satuan: 0
        },
        pmlBudget: {
            komponen: 'honor',
            pok_honor_id: '',
            pok_translok_id: '',
            satuan: 'Dokumen',
            honor_satuan: 0
        },

        get totalSteps() {
            return this.computedPmlRows.length > 0 ? 9 : 8;
        },

        get progressPercent() {
            const logicalStep = (this.qIndex === 9 && this.computedPmlRows.length === 0) ? 8 : this.qIndex;
            return Math.min(100, Math.round((logicalStep / this.totalSteps) * 100));
        },

        chooseRencanaMode(mode) {
            this.rencanaMode = mode;
            this.qIndex = 2;
        },

        getSelectedPok(list, id) {
            if (!id) return null;
            return list.find(x => Number(x.id) === Number(id)) || null;
        },

        getUserName(id) {
            return usersMap[id] || '-';
        },

        formatRupiah(val) {
            return 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');
        },

        async postJson(url, body, method = 'POST') {
            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(body)
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Terjadi kesalahan pada server.');
            }
            return data;
        },

        async submitQ2() {
            this.busy = true;
            try {
                let payload = {};
                if (this.rencanaMode === 'existing') {
                    if (!this.selectedRencanaId) throw new Error('Pilih Rencana Kerja terlebih dahulu.');
                    payload = { rencana_id: this.selectedRencanaId };
                } else {
                    if (!this.newRencana.nama_kegiatan.trim()) throw new Error('Nama kegiatan wajib diisi.');
                    payload = this.newRencana;
                }
                const data = await this.postJson('{{ route("input-satu-pintu.rencana-sync") }}', payload);
                this.masterId = data.master.id;
                this.masterForm = {
                    nama: data.master.nama || '',
                    nama_lengkap: data.master.nama_lengkap || '',
                    tahun: data.master.tahun || {{ now()->year }},
                    tim_kerja_id: data.master.tim_kerja_id || '',
                    deskripsi: data.master.deskripsi || ''
                };
                this.periodes = data.periodes || [];
                this.qIndex = 3;
            } catch (e) {
                window.optimaAlert(e.message, 'Perhatian', 'warning');
            } finally {
                this.busy = false;
            }
        },

        async submitQ3() {
            this.busy = true;
            try {
                const url = `{{ url('/input-satu-pintu/master') }}/${this.masterId}`;
                const data = await this.postJson(url, this.masterForm, 'PUT');
                this.periodes = data.periodes || [];
                if (this.periodes.length > 0 && !this.periodeForm.periode_id) {
                    await this.selectExistingPeriode(this.periodes[0].id);
                }
                this.qIndex = 4;
            } catch (e) {
                window.optimaAlert(e.message, 'Perhatian', 'warning');
            } finally {
                this.busy = false;
            }
        },

        resetPeriodeForm() {
            this.periodeForm = { periode_id: '', nama_periode: '', tgl_mulai: '', tgl_selesai: '' };
            this.selectedHonorPoks = [];
            this.selectedTranslokPoks = [];
            this.subKegiatans = [];
        },

        async selectExistingPeriode(id) {
            const res = await fetch(`{{ url('/input-satu-pintu/periode') }}/${id}`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.ok) {
                const p = data.periode;
                this.periodeForm = {
                    periode_id: p.id,
                    nama_periode: p.nama_periode || '',
                    tgl_mulai: p.tgl_mulai ? String(p.tgl_mulai).substring(0, 10) : '',
                    tgl_selesai: p.tgl_selesai ? String(p.tgl_selesai).substring(0, 10) : ''
                };
                this.selectedHonorPoks = data.honor_pok_items || [];
                this.selectedTranslokPoks = data.translok_pok_items || [];
                this.subKegiatans = data.sub_kegiatans || [];
            }
        },

        async searchPok(kind) {
            const q = kind === 'honor' ? this.pokHonorSearch : this.pokTranslokSearch;
            const tahun = this.masterForm.tahun || {{ now()->year }};
            const url = `{{ route('administrasi.pok.search-items') }}?category=${encodeURIComponent(kind)}&tahun=${encodeURIComponent(tahun)}&q=${encodeURIComponent(q)}`;
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (kind === 'honor') this.pokHonorResults = data.items || [];
            else this.pokTranslokResults = data.items || [];
        },

        addPokItem(kind, item) {
            const target = kind === 'honor' ? this.selectedHonorPoks : this.selectedTranslokPoks;
            if (!target.some(x => Number(x.id) === Number(item.id))) target.push(item);
        },

        async submitQ4() {
            this.busy = true;
            try {
                if (!this.periodeForm.nama_periode.trim()) throw new Error('Nama Periode wajib diisi.');
                const url = `{{ url('/input-satu-pintu/master') }}/${this.masterId}/periode`;
                const data = await this.postJson(url, {
                    ...this.periodeForm,
                    honor_pok_item_ids: this.selectedHonorPoks.map(x => x.id),
                    translok_pok_item_ids: this.selectedTranslokPoks.map(x => x.id)
                });
                this.periodeForm.periode_id = data.periode.id;
                const exists = this.periodes.findIndex(p => Number(p.id) === Number(data.periode.id));
                if (exists >= 0) this.periodes[exists] = data.periode;
                else this.periodes.push(data.periode);

                this.subKegiatans = data.sub_kegiatans || [];
                if (this.subKegiatans.length > 0 && !this.subForm.sub_id) {
                    this.selectExistingSub(this.subKegiatans[0]);
                }
                this.qIndex = 5;
            } catch (e) {
                window.optimaAlert(e.message, 'Perhatian', 'warning');
            } finally {
                this.busy = false;
            }
        },

        resetSubForm() {
            this.subForm = {
                sub_id: '',
                nama: '',
                jenis_tahapan: 'Pelaksanaan',
                kategori_sbml: 'pendataan',
                level_wilayah: 'kecamatan',
                tgl_mulai_tahapan: this.periodeForm.tgl_mulai || '',
                deadline_tahapan: this.periodeForm.tgl_selesai || '',
                estimasi_jam_per_satuan: 1.0
            };
        },

        selectExistingSub(s) {
            this.subForm = {
                sub_id: s.id,
                nama: s.nama || '',
                jenis_tahapan: s.jenis_tahapan || 'Pelaksanaan',
                kategori_sbml: s.kategori_sbml || 'pendataan',
                level_wilayah: s.level_wilayah || 'kecamatan',
                tgl_mulai_tahapan: s.tgl_mulai_tahapan ? String(s.tgl_mulai_tahapan).substring(0, 10) : '',
                deadline_tahapan: s.deadline_tahapan ? String(s.deadline_tahapan).substring(0, 10) : '',
                estimasi_jam_per_satuan: s.estimasi_jam_per_satuan || 1.0
            };
        },

        async submitQ5() {
            this.busy = true;
            try {
                if (!this.subForm.nama.trim()) throw new Error('Nama Tahapan wajib diisi.');
                const url = `{{ url('/input-satu-pintu/periode') }}/${this.periodeForm.periode_id}/sub`;
                const data = await this.postJson(url, this.subForm);
                this.subForm.sub_id = data.sub.id;
                const idx = this.subKegiatans.findIndex(x => Number(x.id) === Number(data.sub.id));
                if (idx >= 0) this.subKegiatans[idx] = data.sub;
                else this.subKegiatans.push(data.sub);
                this.qIndex = 6;
            } catch (e) {
                window.optimaAlert(e.message, 'Perhatian', 'warning');
            } finally {
                this.busy = false;
            }
        },

        async parseExcel(mode) {
            this.busy = true;
            try {
                const fd = new FormData();
                fd.append('level_wilayah', this.subForm.level_wilayah);
                if (mode === 'file') {
                    const file = this.$refs.excelFile?.files?.[0];
                    if (!file) throw new Error('Pilih file Excel terlebih dahulu.');
                    fd.append('file', file);
                } else {
                    if (!this.pastedSpreadsheet.trim()) throw new Error('Tempel data spreadsheet terlebih dahulu.');
                    fd.append('pasted_text', this.pastedSpreadsheet);
                }
                const res = await fetch('{{ route("input-satu-pintu.parse-spreadsheet") }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal membaca spreadsheet.');
                this.pplRows = data.rows || [];
                this.levelMismatch = data.level_mismatch || null;
            } catch (e) {
                window.optimaAlert(e.message, 'Gagal Parsing', 'danger');
            } finally {
                this.busy = false;
            }
        },

        addEmptyRow() {
            this.pplRows.push({
                row_no: this.pplRows.length + 1,
                raw_petugas: '',
                user_id: null,
                user_name: '',
                pendata_check: null,
                raw_pengawas: '',
                pengawas_id: null,
                pengawas_name: '',
                pengawas_check: null,
                raw_id_wilayah: '',
                kecamatan_id: null,
                wilayah_tugas: [],
                invalid_wilayah: [],
                target_volume: 1
            });
        },

        async recheckRows() {
            if (this.pplRows.length === 0) return;
            this.busy = true;
            try {
                const data = await this.postJson('{{ route("input-satu-pintu.parse-spreadsheet") }}', {
                    level_wilayah: this.subForm.level_wilayah,
                    rows: this.pplRows.map(r => ({
                        raw_petugas: r.raw_petugas,
                        raw_pengawas: r.raw_pengawas,
                        raw_id_wilayah: r.raw_id_wilayah
                    }))
                });
                this.pplRows = data.rows || [];
                this.levelMismatch = data.level_mismatch || null;
            } catch (e) {
                window.optimaAlert(e.message, 'Gagal Memeriksa', 'danger');
            } finally {
                this.busy = false;
            }
        },

        async applyLevelMismatch() {
            if (!this.levelMismatch) return;
            const targetLevel = this.levelMismatch.detected_level;
            this.busy = true;
            try {
                this.subForm.level_wilayah = targetLevel;
                const url = `{{ url('/input-satu-pintu/periode') }}/${this.periodeForm.periode_id}/sub`;
                const res = await this.postJson(url, this.subForm);
                const idx = this.subKegiatans.findIndex(x => Number(x.id) === Number(res.sub.id));
                if (idx >= 0) this.subKegiatans[idx] = res.sub;
                this.levelMismatch = null;
                await this.recheckRows();
            } catch (err) {
                window.optimaAlert(err.message, 'Gagal Sinkronisasi Wilayah', 'danger');
            } finally {
                this.busy = false;
            }
        },

        async openCandidateModal(rowIndex, role) {
            const row = this.pplRows[rowIndex];
            if (!row) return;
            const check = role === 'pendata' ? row.pendata_check : row.pengawas_check;
            const raw = role === 'pendata' ? row.raw_petugas : row.raw_pengawas;
            this.candidateModal = {
                open: true,
                rowIndex,
                role,
                rawInput: raw || '',
                suggestions: check?.candidates || [],
                search: raw || '',
                results: []
            };
            await this.searchCandidateUsers();
        },

        async searchCandidateUsers() {
            const q = this.candidateModal.search || '';
            const res = await fetch(`{{ route('input-satu-pintu.search-users') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            this.candidateModal.results = data.users || [];
        },

        pickCandidate(user) {
            const row = this.pplRows[this.candidateModal.rowIndex];
            if (!row) return;
            usersMap[user.id] = user.name;
            if (this.candidateModal.role === 'pendata') {
                row.user_id = user.id;
                row.user_name = user.name;
                row.raw_petugas = user.name;
                row.pendata_check = { status: 'matched', selected: user, candidates: [user], message: 'Dipilih manual' };
            } else {
                row.pengawas_id = user.id;
                row.pengawas_name = user.name;
                row.raw_pengawas = user.name;
                row.pengawas_check = { status: 'matched', selected: user, candidates: [user], message: 'Dipilih manual' };
            }
            this.candidateModal.open = false;
        },

        submitQ6() {
            if (this.pplRows.length === 0) {
                window.optimaAlert('Silakan upload Excel atau proses data petugas terlebih dahulu.', 'Peringatan', 'warning');
                return;
            }
            const invalid = this.pplRows.filter(r => !r.user_id || r.invalid_wilayah.length > 0);
            if (invalid.length > 0) {
                window.optimaAlert(`Masih ada ${invalid.length} baris yang Petugas atau ID Wilayah-nya belum valid.`, 'Peringatan', 'warning');
                return;
            }
            if (this.selectedHonorPoks.length > 0 && !this.pplBudget.pok_honor_id) {
                this.pplBudget.pok_honor_id = String(this.selectedHonorPoks[0].id);
                this.applyPokToPpl();
                this.pmlBudget.pok_honor_id = String(this.selectedHonorPoks[0].id);
                this.applyPokToPml();
            }
            if (this.selectedTranslokPoks.length > 0 && !this.pplBudget.pok_translok_id) {
                this.pplBudget.pok_translok_id = String(this.selectedTranslokPoks[0].id);
                this.pmlBudget.pok_translok_id = String(this.selectedTranslokPoks[0].id);
            }
            this.qIndex = 7;
        },

        submitQ7() {
            this.qIndex = this.computedPmlRows.length > 0 ? 8 : 9;
        },

        applyPokToPpl() {
            const pok = this.selectedHonorPoks.find(x => Number(x.id) === Number(this.pplBudget.pok_honor_id));
            if (pok) {
                this.pplBudget.satuan = pok.satuan || 'Dokumen';
                this.pplBudget.honor_satuan = Number(pok.harga_satuan || 0);
            }
        },

        applyPokToPml() {
            const pok = this.selectedHonorPoks.find(x => Number(x.id) === Number(this.pmlBudget.pok_honor_id));
            if (pok) {
                this.pmlBudget.satuan = pok.satuan || this.pplBudget.satuan || 'Dokumen';
                this.pmlBudget.honor_satuan = Number(pok.harga_satuan || 0);
            }
        },

        applyUniformPpl() {
            const v = Math.max(1, Number(this.pplBudget.target_uniform || 1));
            for (const r of this.pplRows) r.target_volume = v;
        },

        handleCellPaste(e, startIdx) {
            if (this.pplBudget.sama_semua) return;
            const text = (e.clipboardData || window.clipboardData).getData('text');
            if (!text) return;
            const vals = text.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
            if (vals.length <= 1 && this.selectedPplCells.length <= 1) return;

            e.preventDefault();
            if (vals.length > 1) {
                vals.forEach((val, offset) => {
                    const targetRow = this.pplRows[startIdx + offset];
                    const num = parseInt(val.replace(/\D/g, ''), 10);
                    if (targetRow && num > 0) targetRow.target_volume = num;
                });
            } else if (this.selectedPplCells.length > 0) {
                const num = parseInt(vals[0].replace(/\D/g, ''), 10);
                if (num > 0) {
                    for (const idx of this.selectedPplCells) {
                        if (this.pplRows[idx]) this.pplRows[idx].target_volume = num;
                    }
                }
            }
        },

        fillDownFrom(startIdx) {
            const val = Math.max(1, Number(this.pplRows[startIdx]?.target_volume || 1));
            for (let i = startIdx; i < this.pplRows.length; i++) {
                this.pplRows[i].target_volume = val;
            }
        },

        applyToSelectedCells() {
            const val = Math.max(1, Number(this.bulkFillValue || 1));
            for (const idx of this.selectedPplCells) {
                if (this.pplRows[idx]) this.pplRows[idx].target_volume = val;
            }
        },

        get computedPmlRows() {
            const map = {};
            for (const r of this.pplRows) {
                const pId = Number(r.pengawas_id || 0);
                if (!pId) continue;
                if (!map[pId]) {
                    map[pId] = {
                        user_id: pId,
                        name: this.getUserName(pId),
                        ppl_names: [],
                        wilayah_tugas: [],
                        kecamatan_id: r.kecamatan_id || null,
                        target_volume: 0
                    };
                }
                const pplName = this.getUserName(r.user_id);
                if (!map[pId].ppl_names.includes(pplName)) map[pId].ppl_names.push(pplName);
                for (const w of (r.wilayah_tugas || [])) {
                    if (!map[pId].wilayah_tugas.includes(w)) map[pId].wilayah_tugas.push(w);
                }
                map[pId].target_volume += Math.max(1, Number(r.target_volume || 1));
            }
            return Object.values(map);
        },

        confirmSaveFinal() {
            window.dispatchEvent(new CustomEvent('open-confirm', {
                detail: {
                    alertOnly: false,
                    title: 'Simpan Penugasan 1 Pintu',
                    message: `Simpan ${this.pplRows.length} penugasan PPL dan ${this.computedPmlRows.length} penugasan PML ke tahapan "${this.subForm.nama}"?`,
                    type: 'success',
                    confirmText: 'Ya, Simpan Sekarang',
                    cancelText: 'Periksa Lagi',
                    onConfirm: () => this.executeSaveFinal()
                }
            }));
        },

        async executeSaveFinal() {
            this.busy = true;
            try {
                const url = `{{ url('/input-satu-pintu/sub') }}/${this.subForm.sub_id}/store-final`;
                const data = await this.postJson(url, {
                    ppl_komponen: this.pplBudget.komponen,
                    ppl_pok_honor_id: this.pplBudget.pok_honor_id || null,
                    ppl_pok_translok_id: this.pplBudget.pok_translok_id || null,
                    ppl_satuan: this.pplBudget.satuan || 'Dokumen',
                    ppl_honor_satuan: Number(this.pplBudget.honor_satuan || 0),
                    ppl_rows: this.pplRows.map(r => ({
                        user_id: Number(r.user_id),
                        pengawas_id: r.pengawas_id ? Number(r.pengawas_id) : null,
                        kecamatan_id: r.kecamatan_id ? Number(r.kecamatan_id) : null,
                        wilayah_tugas: r.wilayah_tugas || [],
                        target_volume: Math.max(1, Number(r.target_volume || 1))
                    })),
                    pml_komponen: this.pmlBudget.komponen,
                    pml_pok_honor_id: this.pmlBudget.pok_honor_id || null,
                    pml_pok_translok_id: this.pmlBudget.pok_translok_id || null,
                    pml_satuan: this.pmlBudget.satuan || this.pplBudget.satuan || 'Dokumen',
                    pml_honor_satuan: Number(this.pmlBudget.honor_satuan || 0),
                    pml_rows: this.computedPmlRows.map(p => ({
                        user_id: Number(p.user_id),
                        kecamatan_id: p.kecamatan_id ? Number(p.kecamatan_id) : null,
                        wilayah_tugas: p.wilayah_tugas || [],
                        target_volume: p.target_volume
                    }))
                });

                window.dispatchEvent(new CustomEvent('open-confirm', {
                    detail: {
                        alertOnly: true,
                        title: 'Berhasil Disimpan',
                        message: data.message,
                        type: 'success',
                        confirmText: 'Buka Periode Kegiatan',
                        onConfirm: () => {
                            if (data.redirect_url) window.location.href = data.redirect_url;
                        }
                    }
                }));
            } catch (e) {
                window.optimaAlert(e.message, 'Gagal Menyimpan', 'danger');
            } finally {
                this.busy = false;
            }
        }
    };
}
</script>
@endsection
