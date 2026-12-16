@extends('layouts.app')

@section('title', 'Distribusi Penugasan: ' . $sub->nama)

@section('content')
<div x-data="penugasanWizard()" class="space-y-6">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('kegiatan.periode.show', $periode->id) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 transition mb-1">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Periode Kegiatan</span>
            </a>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">Distribusi Petugas: {{ $sub->nama }}</h1>
            <p class="text-xs text-slate-500 mt-1">
                {{ $periode->masterKegiatan?->nama }} &bull; {{ $periode->nama_periode }} &bull; Acuan Mitra KEPKA Tahun <strong>{{ $tahun }}</strong>
            </p>
        </div>

        <!-- Stepper Indicator (Lega, Rapi, Pastel) -->
        <div class="flex items-center gap-1.5 sm:gap-2 self-start sm:self-auto bg-white p-2 rounded-2xl border border-slate-200/80 shadow-2xs overflow-x-auto max-w-full">
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0" :class="step === 1 ? 'bg-slate-800 text-white' : (step > 1 ? 'text-emerald-700 bg-emerald-50' : 'text-slate-400')">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px]" :class="step === 1 ? 'bg-white/20 text-white' : (step > 1 ? 'bg-emerald-200 text-emerald-800' : 'bg-slate-100 text-slate-500')">1</span>
                <span>Metode</span>
            </div>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0" :class="step === 2 ? 'bg-slate-800 text-white' : (step > 2 ? 'text-emerald-700 bg-emerald-50' : 'text-slate-400')">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px]" :class="step === 2 ? 'bg-white/20 text-white' : (step > 2 ? 'bg-emerald-200 text-emerald-800' : 'bg-slate-100 text-slate-500')">2</span>
                <span>Petugas</span>
            </div>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0" :class="step === 3 ? 'bg-slate-800 text-white' : (step > 3 ? 'text-emerald-700 bg-emerald-50' : 'text-slate-400')">
                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px]" :class="step === 3 ? 'bg-white/20 text-white' : (step > 3 ? 'bg-emerald-200 text-emerald-800' : 'bg-slate-100 text-slate-500')">3</span>
                <span>Wilayah &amp; Beban</span>
            </div>
            <template x-if="adaPengawas">
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0" :class="step === 4 ? 'bg-slate-800 text-white' : (step > 4 ? 'text-emerald-700 bg-emerald-50' : 'text-slate-400')">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px]" :class="step === 4 ? 'bg-white/20 text-white' : (step > 4 ? 'bg-emerald-200 text-emerald-800' : 'bg-slate-100 text-slate-500')">4</span>
                        <span>Pilih Pengawas</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
                    <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0" :class="step === 5 ? 'bg-slate-800 text-white' : 'text-slate-400'">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px]" :class="step === 5 ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500')">5</span>
                        <span>Honor &amp; Transport Pengawas</span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Banner Info Kuota Jam & SBML Bulan Ini -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-gradient-to-br from-slate-50 to-white border border-slate-200/80 rounded-2xl p-4 shadow-2xs flex items-center justify-between">
            <div class="space-y-0.5">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Bulan Pelaksanaan</span>
                <p class="text-base font-bold text-slate-800">{{ $infoBulan['nama_bulan'] }} ({{ $infoBulan['hari_kerja'] }} HK)</p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center font-bold text-xs">HK</div>
        </div>
        <div class="bg-gradient-to-br from-sky-50/50 to-white border border-sky-100 rounded-2xl p-4 shadow-2xs flex items-center justify-between">
            <div class="space-y-0.5">
                <span class="text-[10px] font-bold text-sky-700/70 uppercase tracking-wider">Kuota Jam Kerja Petugas</span>
                <p class="text-base font-bold text-sky-800">{{ $infoBulan['kuota_jam'] }} Jam <span class="text-xs font-normal text-sky-600">({{ $infoBulan['hari_kerja'] }} &times; 8 jam)</span></p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-sky-100/70 text-sky-700 flex items-center justify-center">
                <i data-lucide="clock" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="bg-gradient-to-br from-emerald-50/50 to-white border border-emerald-100 rounded-2xl p-4 shadow-2xs flex items-center justify-between">
            <div class="space-y-0.5">
                <span class="text-[10px] font-bold text-emerald-700/70 uppercase tracking-wider">Batas SBML Mitra</span>
                <p class="text-base font-bold text-emerald-800">Rp {{ number_format($infoBulan['sbml'], 0, ',', '.') }} <span class="text-xs font-normal text-emerald-600">/ bulan</span></p>
            </div>
            <div class="w-9 h-9 rounded-xl bg-emerald-100/70 text-emerald-700 flex items-center justify-center">
                <i data-lucide="wallet" class="w-4 h-4"></i>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 1: Menentukan Apakah Input Manual atau Pakai File Template Excel -->
    <!-- ========================================================================= -->
    <div x-show="step === 1" class="space-y-6">
        <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-10 shadow-2xs space-y-8">
            <div class="text-center max-w-xl mx-auto space-y-2">
                <span class="inline-block px-3 py-1 text-[11px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Langkah 1</span>
                <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Pilih Metode Distribusi Petugas</h2>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Anda dapat mendistribusikan tugas secara langsung melalui wizard interaktif, atau menggunakan template file Excel massal dengan validasi otomatis anti-double SPJ.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 max-w-5xl mx-auto">
                <!-- Opsi A: Input Manual Bertahap -->
                <div
                    @click="metode = 'manual'"
                    class="p-6 rounded-3xl border-2 transition cursor-pointer flex flex-col justify-between space-y-4 shadow-2xs hover:border-slate-400"
                    :class="metode === 'manual' ? 'border-slate-800 bg-slate-50/60 ring-2 ring-slate-800/10' : 'border-slate-200 bg-white'"
                >
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center">
                            <i data-lucide="user-check" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Input Manual Interaktif</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                Pilih pegawai organik &amp; mitra KEPKA tahun {{ $tahun }} dengan mencentang nama, atur level wilayah (5 level), serta alokasikan pengawas jika ada.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-700 pt-2 border-t border-slate-100">
                        <input type="radio" name="pilih_metode" value="manual" :checked="metode === 'manual'" class="w-4 h-4 text-slate-800">
                        <span>Gunakan Wizard Manual</span>
                    </div>
                </div>

                <!-- Opsi B: Copas Langsung (Spreadsheet) -->
                <div
                    @click="metode = 'copas'"
                    class="p-6 rounded-3xl border-2 transition cursor-pointer flex flex-col justify-between space-y-4 shadow-2xs hover:border-slate-400"
                    :class="metode === 'copas' ? 'border-sky-600 bg-sky-50/50 ring-2 ring-sky-600/10' : 'border-slate-200 bg-white'"
                >
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center">
                            <i data-lucide="table-2" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Copas Langsung (Spreadsheet)</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                Tempel langsung dari Excel/Sheets (Nama Pendata, Nama Pengawas, ID Wilayah 7/10/14/16 digit) tanpa upload file, lengkap dengan cek kemiripan nama &amp; wilayah otomatis.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-sky-800 pt-2 border-t border-sky-100">
                        <input type="radio" name="pilih_metode" value="copas" :checked="metode === 'copas'" class="w-4 h-4 text-sky-600">
                        <span>Gunakan Copas Spreadsheet</span>
                    </div>
                </div>

                <!-- Opsi C: Pakai File Template Excel -->
                <div
                    @click="metode = 'excel'"
                    class="p-6 rounded-3xl border-2 transition cursor-pointer flex flex-col justify-between space-y-4 shadow-2xs hover:border-slate-400"
                    :class="metode === 'excel' ? 'border-emerald-600 bg-emerald-50/40 ring-2 ring-emerald-600/10' : 'border-slate-200 bg-white'"
                >
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                            <i data-lucide="file-spreadsheet" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Import File Excel Template</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                Distribusikan puluhan/ratusan penugasan sekaligus melalui berkas spreadsheet Excel (.xlsx). Sudah disediakan template baku siap pakai.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-emerald-800 pt-2 border-t border-emerald-100">
                        <input type="radio" name="pilih_metode" value="excel" :checked="metode === 'excel'" class="w-4 h-4 text-emerald-600">
                        <span>Gunakan Import Excel</span>
                    </div>
                </div>
            </div>

            <!-- Jika memilih Excel: Tampilkan Bagian Download Template & Form Upload (Kalem & Pastel) -->
            <div x-show="metode === 'excel'" x-data="{ fileName: '' }" class="max-w-3xl mx-auto p-6 sm:p-7 bg-gradient-to-br from-emerald-50/40 via-white to-sky-50/40 rounded-3xl border border-emerald-200/70 space-y-5 shadow-2xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-emerald-100/80">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-sky-100/80 text-sky-800 border border-sky-200/70 mb-1">Langkah 1 &bull; Template</span>
                        <h4 class="text-sm font-bold text-slate-800">Template File Excel Penugasan</h4>
                        <p class="text-xs text-slate-500 mt-0.5">Download template resmi untuk tahapan ini, isi data petugas, lalu unggah kembali di bawah.</p>
                    </div>
                    <a href="{{ route('penugasan.wizard.template', $sub) }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-sky-100 hover:bg-sky-200 text-sky-900 border border-sky-200 rounded-2xl transition shadow-2xs shrink-0">
                        <i data-lucide="download" class="w-4 h-4 text-sky-700"></i>
                        <span>Download Template (.xlsx)</span>
                    </a>
                </div>

                <form method="POST" action="{{ route('penugasan.import', $periode) }}" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-slate-700 mb-2">Unggah Berkas Excel Hasil Pengisian (.xlsx / .csv)</label>
                        <label class="flex flex-col items-center justify-center gap-2 p-6 rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/30 hover:bg-emerald-50/60 hover:border-emerald-300 transition cursor-pointer text-center">
                            <span class="w-11 h-11 rounded-2xl bg-emerald-100/80 text-emerald-700 flex items-center justify-center">
                                <i data-lucide="upload-cloud" class="w-5 h-5"></i>
                            </span>
                            <span class="text-xs font-bold text-slate-700" x-text="fileName ? fileName : 'Klik untuk memilih berkas Excel (.xlsx / .csv)'"></span>
                            <span class="text-[11px] text-slate-400">Maksimal ukuran file 10 MB</span>
                            <input
                                type="file"
                                name="file"
                                accept=".xlsx,.csv,.xls"
                                required
                                @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                class="hidden"
                            >
                        </label>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-2xl bg-emerald-100 hover:bg-emerald-200 text-emerald-900 border border-emerald-200 font-bold transition shadow-2xs cursor-pointer">
                            <i data-lucide="sparkles" class="w-4 h-4 text-emerald-700"></i>
                            <span>Upload &amp; Jalankan Distribusi</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Navigasi Langkah Berikutnya (Untuk Metode Manual & Copas) -->
            <div x-show="metode === 'manual'" class="flex justify-end pt-4 border-t border-slate-100">
                <button type="button" @click="step = 2" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer text-xs">
                    <span>Lanjut ke Langkah 2: Pilih Petugas</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
            <div x-show="metode === 'copas'" class="flex justify-end pt-4 border-t border-slate-100">
                <button type="button" @click="step = 'copas'; $nextTick(() => lucide.createIcons())" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-sky-600 text-white font-semibold hover:bg-sky-700 transition shadow-2xs cursor-pointer text-xs">
                    <span>Buka Spreadsheet Copas Langsung</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- HALAMAN COPAS: Spreadsheet Copas Langsung (Tanpa Import File)             -->
    <!-- ========================================================================= -->
    <div x-show="step === 'copas'" x-cloak class="space-y-6">
        <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-2xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[11px] font-bold rounded-lg bg-sky-50 text-sky-700 border border-sky-100">Alternatif Copas Langsung</span>
                    <h2 class="text-xl font-bold text-slate-800 tracking-tight mt-1">Spreadsheet Penugasan (Tanpa Upload Excel)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tempel kolom <strong>Nama Pendata</strong>, <strong>Nama Pengawas</strong>, dan <strong>ID Wilayah</strong> (7 digit Kec / 10 digit Desa / 14 digit SLS / 16 digit Sub-SLS), lalu klik <strong>Cek Nama &amp; ID Wilayah</strong>.
                    </p>
                </div>
                <button type="button" @click="step = 1" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold cursor-pointer shrink-0">
                    &larr; Kembali ke Langkah 1
                </button>
            </div>

            {{-- Kotak Tempel Cepat dari Excel / Google Sheets --}}
            <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-200/80 space-y-2.5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="font-bold text-sky-900">Tempel Langsung dari Excel / Google Sheets (3 Kolom: Nama Pendata &rarr; Nama Pengawas &rarr; ID Wilayah)</label>
                    <span class="text-[11px] text-sky-700">Contoh ID Sub-SLS 16 digit: <code>3307130006001700</code> &bull; Desa 10 digit: <code>3307130006</code></span>
                </div>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <textarea x-model="copasPasteText" rows="3"
                        @paste="setTimeout(() => parseCopasPaste(), 50)"
                        placeholder="Tempel baris dari Excel di sini (Ctrl+V)&#10;Contoh:&#10;Budi Santoso&#9;Arif Priyono&#9;3307080006004100"
                        class="flex-1 border border-sky-200 rounded-xl px-3.5 py-2.5 bg-white font-mono text-[11px] focus:outline-none focus:ring-1 focus:ring-sky-400"></textarea>
                    <div class="flex sm:flex-col gap-2 shrink-0">
                        <button type="button" @click="parseCopasPaste()"
                            class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer transition">
                            Isi ke Tabel
                        </button>
                        <button type="button" @click="clearCopasRows()"
                            class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 font-semibold cursor-pointer transition">
                            Reset Tabel
                        </button>
                    </div>
                </div>
            </div>

            {{-- Pertanyaan Translok Lintas Kecamatan (Mitra) & Jumlah Translok (Organik) --}}
            <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/80 space-y-3 text-xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="font-bold text-emerald-950">Apakah untuk Mitra ada translok lintas kecamatan?</div>
                        <p class="text-[11px] text-emerald-700 mt-0.5">
                            Jika <strong>Ya</strong>, petugas Mitra yang bertugas di &gt; 1 kecamatan berbeda akan dihitung transloknya secara otomatis (1 hari per kecamatan tujuan selain asal). Untuk <strong>Organik</strong> cukup isi jumlah hari transloknya.
                        </p>
                    </div>
                    <div class="inline-flex rounded-xl bg-white p-1 border border-emerald-200 shrink-0">
                        <button type="button"
                            @click="copasMitraTranslok = false; recomputeCopasTranslok()"
                            class="px-3.5 py-1.5 rounded-lg font-bold transition cursor-pointer"
                            :class="!copasMitraTranslok ? 'bg-slate-800 text-white' : 'text-slate-600 hover:bg-slate-50'">
                            Tidak
                        </button>
                        <button type="button"
                            @click="copasMitraTranslok = true; recomputeCopasTranslok()"
                            class="px-3.5 py-1.5 rounded-lg font-bold transition cursor-pointer"
                            :class="copasMitraTranslok ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-50'">
                            Ya, Hitung Otomatis
                        </button>
                    </div>
                </div>

                {{-- Ringkasan Translok Mitra & Organik setelah Cek Nama & Wilayah --}}
                <template x-if="copasChecked && (copasMitraSummaries.length > 0 || copasOrganikSummaries.length > 0)">
                    <div class="pt-3 border-t border-emerald-200/70 space-y-3">
                        {{-- Daftar Mitra (jika Ya) --}}
                        <template x-if="copasMitraTranslok && copasMitraSummaries.length > 0">
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-bold text-emerald-900">Ringkasan Translok Otomatis Mitra (PPL &amp; PML):</div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    <template x-for="m in copasMitraSummaries" :key="m.key">
                                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-[11px]"
                                             :class="m.needsChoice ? 'bg-rose-50 border-rose-300 text-rose-800' : 'bg-white border-emerald-200 text-slate-700'">
                                            <div class="min-w-0">
                                                <div class="font-bold truncate">
                                                    <span x-text="m.name"></span>
                                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px]" x-text="m.roleLabel"></span>
                                                </div>
                                                <div class="text-[10px] mt-0.5" :class="m.needsChoice ? 'text-rose-700 font-semibold' : 'text-slate-500'" x-text="m.statusText"></div>
                                            </div>
                                            <template x-if="m.needsChoice || m.reason === 'manual'">
                                                <button type="button" @click="openCopasMitraOriginModal(m)"
                                                    class="px-2.5 py-1 rounded-lg font-bold shrink-0 cursor-pointer transition"
                                                    :class="m.needsChoice ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200'">
                                                    <span x-text="m.needsChoice ? 'Pilih Asal!' : 'Ubah Asal'"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Daftar Organik (hanya ditanyakan jumlah translok saja) --}}
                        <template x-if="copasOrganikSummaries.length > 0">
                            <div class="space-y-1.5">
                                <div class="text-[11px] font-bold text-slate-800">Petugas Organik (Isi Jumlah Hari Translok):</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                    <template x-for="org in copasOrganikSummaries" :key="org.key">
                                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-slate-200 text-[11px]">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-800 truncate" x-text="org.name"></div>
                                                <div class="text-[10px] text-slate-500" x-text="org.roleLabel"></div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <input type="number" min="0"
                                                    x-model.number="copasOrganikDays[org.key]"
                                                    class="w-16 border border-slate-200 rounded-lg px-2 py-1 text-right font-bold text-slate-800 bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-indigo-400">
                                                <span class="text-[10px] text-slate-500">hari</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Toolbar Spreadsheet --}}
            <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2">
                    <button type="button" @click="addCopasRow()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer transition">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Baris</span>
                    </button>
                    <span class="text-slate-500 font-medium" x-text="copasRows.length + ' baris'"></span>
                </div>
                <button type="button" @click="checkCopasRows()" :disabled="copasChecking"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-2xs cursor-pointer transition disabled:opacity-60">
                    <i data-lucide="search-check" class="w-4 h-4"></i>
                    <span x-text="copasChecking ? 'Memeriksa Nama & Wilayah...' : 'Cek Nama & ID Wilayah'"></span>
                </button>
            </div>

            {{-- Tabel Spreadsheet --}}
            <div class="border border-slate-200 rounded-2xl overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase">
                            <th class="p-3 w-10 text-center">#</th>
                            <th class="p-3 min-w-[230px]">Nama Pendata (Organik / Mitra)</th>
                            <th class="p-3 min-w-[230px]">Nama Pengawas (Opsional)</th>
                            <th class="p-3 min-w-[270px]">ID Wilayah (7 / 10 / 14 / 16 Digit)</th>
                            <th class="p-3 w-12 text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, rIdx) in copasRows" :key="'copas-' + rIdx">
                            <tr class="hover:bg-slate-50/50 align-top">
                                <td class="p-2.5 text-center font-bold text-slate-400" x-text="rIdx + 1"></td>
                                <td class="p-2.5 space-y-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" x-model="row.nama_pendata" @input="row.pendata_check = null; row.pendata_locked = false; copasChecked = false"
                                            placeholder="Ketik / tempel nama pendata"
                                            class="flex-1 border border-slate-200 rounded-xl px-3 py-2 bg-white font-medium focus:outline-none focus:ring-1 focus:ring-sky-400">
                                        <button type="button" @click="openCopasCandidateModal(rIdx, 'pendata')" title="Cari manual pendata (Organik / Mitra)"
                                            class="p-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 text-slate-500 hover:text-sky-700 cursor-pointer shrink-0 transition">
                                            <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                    <template x-if="row.pendata_check">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span x-show="row.pendata_check.status === 'matched'"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                &#10003; <span x-text="row.pendata_check.selected?.name + ' (' + (row.pendata_check.selected?.tipe || '') + ')'"></span>
                                                <span x-show="row.pendata_locked" class="ml-1 px-1 py-0.2 rounded bg-emerald-200/70 text-emerald-900">Terkunci</span>
                                            </span>
                                            <button type="button" x-show="row.pendata_locked"
                                                @click="row.pendata_locked = false; row.pendata_check = null; copasChecked = false"
                                                class="text-[10px] font-semibold text-slate-500 hover:text-slate-800 underline cursor-pointer">
                                                Ubah
                                            </button>
                                            <button type="button" x-show="row.pendata_check.status === 'ambiguous'"
                                                @click="openCopasCandidateModal(rIdx, 'pendata')"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 text-[10px] font-bold cursor-pointer">
                                                &#9888; <span x-text="row.pendata_check.message"></span>
                                            </button>
                                            <button type="button" x-show="row.pendata_check.status === 'not_found' || row.pendata_check.status === 'empty_error'"
                                                @click="openCopasCandidateModal(rIdx, 'pendata')"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 text-[10px] font-bold cursor-pointer">
                                                &#10007; <span x-text="row.pendata_check.message + ' • Klik cari manual'"></span>
                                            </button>
                                        </div>
                                    </template>
                                </td>
                                <td class="p-2.5 space-y-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" x-model="row.nama_pengawas" @input="row.pengawas_check = null; row.pengawas_locked = false; copasChecked = false"
                                            placeholder="Nama pengawas (kosongkan jika tidak ada)"
                                            class="flex-1 border border-slate-200 rounded-xl px-3 py-2 bg-white font-medium focus:outline-none focus:ring-1 focus:ring-sky-400">
                                        <button type="button" @click="openCopasCandidateModal(rIdx, 'pengawas')" title="Cari manual pengawas (Organik / Mitra)"
                                            class="p-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 text-slate-500 hover:text-sky-700 cursor-pointer shrink-0 transition">
                                            <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                    <template x-if="row.pengawas_check && row.pengawas_check.status !== 'empty'">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span x-show="row.pengawas_check.status === 'matched'"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                &#10003; <span x-text="row.pengawas_check.selected?.name + ' (' + (row.pengawas_check.selected?.tipe || '') + ')'"></span>
                                                <span x-show="row.pengawas_locked" class="ml-1 px-1 py-0.2 rounded bg-emerald-200/70 text-emerald-900">Terkunci</span>
                                            </span>
                                            <button type="button" x-show="row.pengawas_locked"
                                                @click="row.pengawas_locked = false; row.pengawas_check = null; copasChecked = false"
                                                class="text-[10px] font-semibold text-slate-500 hover:text-slate-800 underline cursor-pointer">
                                                Ubah
                                            </button>
                                            <button type="button" x-show="row.pengawas_check.status === 'ambiguous'"
                                                @click="openCopasCandidateModal(rIdx, 'pengawas')"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 text-[10px] font-bold cursor-pointer">
                                                &#9888; <span x-text="row.pengawas_check.message"></span>
                                            </button>
                                            <button type="button" x-show="row.pengawas_check.status === 'not_found'"
                                                @click="openCopasCandidateModal(rIdx, 'pengawas')"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 text-[10px] font-bold cursor-pointer">
                                                &#10007; <span x-text="row.pengawas_check.message + ' • Klik cari manual'"></span>
                                            </button>
                                        </div>
                                    </template>
                                </td>
                                <td class="p-2.5 space-y-1.5">
                                    <input type="text" x-model="row.id_wilayah" @input="row.wilayah_check = null; copasChecked = false"
                                        placeholder="3307130006001700"
                                        class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-mono focus:outline-none focus:ring-1 focus:ring-sky-400">
                                    <template x-if="row.wilayah_check">
                                        <div>
                                            <span x-show="row.wilayah_check.valid"
                                                class="inline-block px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold"
                                                x-text="row.wilayah_check.detail"></span>
                                            <span x-show="!row.wilayah_check.valid"
                                                class="inline-block px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold"
                                                x-text="row.wilayah_check.detail"></span>
                                        </div>
                                    </template>
                                </td>
                                <td class="p-2.5 text-center">
                                    <button type="button" @click="removeCopasRow(rIdx)" x-show="copasRows.length > 1"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">&times;</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-slate-100">
                <div class="space-y-1">
                    <p class="text-[11px] text-slate-500">
                        Setelah semua baris berstatus valid (&#10003;), klik lanjut untuk melengkapi honor, tanggal deadline, dan transport pada halaman penugasan.
                    </p>
                    <p x-show="copasChecked && !canApplyCopas()" x-cloak class="text-[11px] font-semibold text-rose-600">
                        <span x-show="getCopasUnresolvedMitras().length > 0">
                            Ada <span x-text="getCopasUnresolvedMitras().length"></span> petugas Mitra yang kecamatan asalnya belum ditentukan (seri &amp; tidak cocok domisili). Pilih kecamatan asal terlebih dahulu.
                        </span>
                        <span x-show="getCopasUnresolvedMitras().length === 0">
                            Masih ada petugas/pengawas yang belum cocok di database (Mitra KEPKA / Organik) atau ID wilayah belum valid. Selesaikan terlebih dahulu sebelum lanjut.
                        </span>
                    </p>
                </div>
                <button type="button" @click="applyCopasToAssignments()" :disabled="!canApplyCopas()"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-semibold text-xs transition shadow-2xs"
                    :class="canApplyCopas() ? 'bg-slate-800 hover:bg-slate-900 text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed'">
                    <span>Terapkan &amp; Lanjut ke Rincian Penugasan</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- HALAMAN 2: Menampilkan Daftar Pegawai Organik & Mitra, Centang + Search -->
    <!-- ========================================================================= -->
    <div x-show="step === 2" class="space-y-6">
        <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-2xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <span class="inline-block px-3 py-1 text-[11px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Langkah 2</span>
                    <h2 class="text-xl font-bold text-slate-800 tracking-tight mt-1">Pilih Pegawai Organik &amp; Mitra Terlibat</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Centang petugas yang akan ditugaskan. Tersedia filter pencarian dan opsi pilih semua.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-600 bg-slate-100 px-3 py-1.5 rounded-xl">
                        Terpilih: <strong class="text-slate-900" x-text="selectedPetugasIds.length"></strong> Petugas
                    </span>
                </div>
            </div>

            <!-- Filter Pencarian & Tipe Petugas Server-Side (Yajra-Style) -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[240px] relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3"></i>
                    <input
                        type="text"
                        x-model="searchKeyword"
                        @input.debounce.300ms="fetchPetugas(1)"
                        placeholder="Cari nama pegawai, NIP, ID SOBAT, kecamatan..."
                        class="w-full text-xs bg-slate-50/80 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                    >
                </div>
                <select
                    x-model="filterTipe"
                    @change="fetchPetugas(1)"
                    class="text-xs bg-slate-50/80 border border-slate-200 rounded-xl px-4 py-2.5 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                >
                    <option value="all">Semua Tipe (Organik &amp; Mitra)</option>
                    <option value="organik">Hanya Pegawai Organik</option>
                    <option value="mitra">Hanya Mitra KEPKA (Tahun {{ $tahun }})</option>
                </select>
                <select
                    x-model.number="perPage"
                    @change="fetchPetugas(1)"
                    class="text-xs bg-slate-50/80 border border-slate-200 rounded-xl px-3 py-2.5 focus:bg-white focus:outline-none focus:ring-1 focus:ring-slate-400 font-semibold"
                >
                    <option value="15">15 per hal</option>
                    <option value="30">30 per hal</option>
                    <option value="50">50 per hal</option>
                    <option value="100">100 per hal</option>
                </select>
                <button
                    type="button"
                    @click="toggleSelectAllPage()"
                    class="px-4 py-2.5 text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition cursor-pointer"
                >
                    <span x-text="isAllPageSelected() ? 'Batal Pilih Halaman Ini' : 'Centang Halaman Ini'"></span>
                </button>
            </div>

            <!-- Tabel Daftar Petugas untuk Dicentang (Server-side Yajra Style) -->
            <div class="border border-slate-200/80 rounded-2xl overflow-hidden shadow-2xs relative">
                <!-- Loading State Indicator -->
                <div x-show="isLoading" class="absolute inset-0 bg-white/60 backdrop-blur-2xs flex items-center justify-center z-20">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-700 bg-white px-4 py-2 rounded-xl shadow-md border border-slate-100">
                        <svg class="animate-spin h-4 w-4 text-slate-800" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memuat data petugas...</span>
                    </div>
                </div>

                <div class="max-h-[500px] overflow-y-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="sticky top-0 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider z-10">
                            <tr>
                                <th class="py-3 px-4 w-12 text-center">Pilih</th>
                                <th class="py-3 px-4">Nama Petugas &amp; Identitas</th>
                                <th class="py-3 px-4">Tipe / Role</th>
                                <th class="py-3 px-4">Wilayah Domisili</th>
                                <th class="py-3 px-4">Beban Jam Kerja Aktif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="p in petugasList" :key="p.id">
                                <tr
                                    @click="togglePetugas(p)"
                                    class="cursor-pointer transition-colors"
                                    :class="selectedPetugasIds.some(id => id == p.id) ? 'bg-indigo-50/50 hover:bg-indigo-50/70' : 'hover:bg-slate-50/60'"
                                >
                                    <td class="py-3 px-4 text-center" @click.stop>
                                        <input
                                            type="checkbox"
                                            :value="p.id"
                                            :checked="selectedPetugasIds.some(id => id == p.id)"
                                            @change="togglePetugas(p)"
                                            class="w-4 h-4 rounded border-slate-300 text-slate-800 focus:ring-slate-400 cursor-pointer"
                                        >
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800 text-sm flex flex-wrap items-center gap-2">
                                            <span class="w-2 h-2 rounded-full" :class="p.tipe === 'mitra' ? 'bg-sky-500' : 'bg-emerald-500'"></span>
                                            <span x-text="p.name"></span>
                                            <span x-show="p.in_rencana" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/80">
                                                Rencana Kegiatan
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-0.5">
                                            ID/NIP: <span class="font-mono text-slate-600 font-semibold" x-text="p.nip_sobat"></span>
                                        </p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span
                                            class="px-2.5 py-0.5 rounded-md text-[10px] font-bold capitalize"
                                            :class="p.tipe === 'mitra' ? 'bg-sky-50 text-sky-700 border border-sky-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100'"
                                            x-text="p.tipe"
                                        ></span>
                                        <p class="text-[11px] text-slate-400 mt-1" x-text="p.role_label"></p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <p class="font-semibold text-slate-700">Kec. <span x-text="p.kecamatan_nama"></span></p>
                                        <p class="text-[11px] text-slate-400" x-text="p.tim"></p>
                                    </td>
                                    <td class="py-3 px-4 min-w-[150px]">
                                        <div class="flex items-center justify-between text-[11px] mb-1">
                                            <span class="font-bold text-slate-700"><span x-text="p.workload.total_jam"></span> / <span x-text="p.workload.kuota_jam"></span> Jam</span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="p.workload.badge_class" x-text="p.workload.status"></span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full" :class="p.workload.bar_class" :style="'width: ' + Math.min(100, p.workload.persentase_jam) + '%'"></div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="!isLoading && petugasList.length === 0">
                                <td colspan="5" class="py-10 text-center text-slate-400 italic">
                                    Tidak ada data petugas yang sesuai kriteria pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Bar Server-side Yajra Style -->
                <div class="p-3.5 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
                    <div>
                        Menampilkan <strong x-text="((currentPage - 1) * perPage) + (petugasList.length > 0 ? 1 : 0)"></strong> sampai <strong x-text="((currentPage - 1) * perPage) + petugasList.length"></strong> dari <strong x-text="totalRecords"></strong> total petugas
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="fetchPetugas(currentPage - 1)"
                            :disabled="currentPage <= 1 || isLoading"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                        >
                            &larr; Prev
                        </button>
                        <span class="px-3 py-1.5 font-bold text-slate-800">
                            Hal <span x-text="currentPage"></span> / <span x-text="lastPage || 1"></span>
                        </span>
                        <button
                            type="button"
                            @click="fetchPetugas(currentPage + 1)"
                            :disabled="currentPage >= lastPage || isLoading"
                            class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                        >
                            Next &rarr;
                        </button>
                    </div>
                </div>
            </div>

            <!-- Navigasi Langkah 2 -->
            <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                <button type="button" @click="step = 1" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold text-xs">
                    &larr; Kembali
                </button>
                <button
                    type="button"
                    @click="proceedToStep3()"
                    :disabled="selectedPetugasIds.length === 0"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer text-xs disabled:opacity-40 disabled:cursor-not-allowed"
                >
                    <span>Lanjut ke Langkah 3: Wilayah &amp; Beban (<span x-text="selectedPetugasIds.length"></span>)</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- FORM UTAMA UNTUK LANGKAH 3 (WILAYAH & BEBAN) DAN LANGKAH 4 (PENGAWAS)    -->
    <!-- ========================================================================= -->
    <form method="POST" action="{{ route('penugasan.wizard.store', $sub) }}" novalidate @submit="prepareJsonPayload(); saveWizardDraft(); if (!validateAllWilayah()) { $event.preventDefault(); }" class="space-y-6">
        @csrf
        <input type="hidden" name="assignments_json" x-ref="assignmentsJsonInput">
        <input type="hidden" name="pengawas_assignments_json" x-ref="pengawasAssignmentsJsonInput">
        <input type="hidden" name="level_wilayah" :value="levelWilayah">
        <input type="hidden" name="ada_pengawas" :value="adaPengawas ? 1 : 0">

        <!-- ===================================================================== -->
        <!-- HALAMAN 3: Penentuan Level Wilayah, Pengisian Wilayah (>1) & Beban   -->
        <!-- ===================================================================== -->
        <div x-show="step === 3" class="space-y-6">
            <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-2xs space-y-6">
                <!-- Header Langkah 3 -->
                <div class="pb-4 border-b border-slate-100">
                    <span class="inline-block px-3 py-1 text-[11px] font-bold rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-100">Langkah 3</span>
                    <h2 class="text-xl font-bold text-slate-800 tracking-tight mt-1">Atur Wilayah Tugas &amp; Beban Kerja</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih metode input terlebih dahulu: <strong>Input Manual</strong> atau <strong>Upload Template Excel</strong>.</p>
                </div>

                <!-- 1. KONFIGURASI WILAYAH TUGAS (SELALU TAMPIL PERTAMA) -->
                <div class="p-5 rounded-3xl bg-gradient-to-br from-indigo-50/40 via-white to-slate-50/60 border border-indigo-100 shadow-2xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-bold text-indigo-700 uppercase tracking-wider">1. Konfigurasi Wilayah Tugas</span>
                            <h3 class="text-sm font-bold text-slate-800">Pilih Level Wilayah Penugasan untuk Tahapan Ini:</h3>
                        </div>
                        <span class="text-xs text-slate-500">
                            Level aktif: <strong class="text-indigo-700 capitalize" x-text="wilayahConfirmed ? levelWilayahLabel(levelWilayah) : 'Belum dipilih'"></strong>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 pt-1">
                        <template x-for="lvl in levelOptions" :key="lvl.id">
                            <button
                                type="button"
                                @click="setLevelWilayah(lvl.id)"
                                class="p-3 rounded-2xl border-2 text-left transition flex flex-col justify-between cursor-pointer space-y-1.5"
                                :class="(wilayahConfirmed && levelWilayah === lvl.id)
                                    ? 'border-indigo-600 bg-indigo-50/80 shadow-2xs ring-2 ring-indigo-600/10' 
                                    : 'border-slate-200/80 bg-white hover:border-slate-300'"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-800" x-text="lvl.label"></span>
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-indigo-600" x-show="wilayahConfirmed && levelWilayah === lvl.id"></i>
                                </div>
                                <p class="text-[10px] text-slate-400 leading-tight" x-text="lvl.desc"></p>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- 2. PILIH METODE PENGISIAN (MUNCUL SETELAH WILAYAH TUGAS DIPILIH) -->
                <div x-show="wilayahConfirmed"
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="p-4 sm:p-5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                    <div>
                        <h4 class="text-xs font-bold text-slate-800">2. Pilih Metode Pengisian</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Tampilan di bawah akan menyesuaikan pilihan Anda.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <button
                            type="button"
                            @click="alokasiMode = 'manual'; metodeConfirmed = true;"
                            :class="(metodeConfirmed && alokasiMode === 'manual') ? 'bg-indigo-50/80 border-indigo-300 ring-2 ring-indigo-100 text-indigo-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3.5 rounded-2xl border text-left transition cursor-pointer flex items-center gap-3"
                        >
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="(metodeConfirmed && alokasiMode === 'manual') ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-500'">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="font-bold">Input Manual</p>
                                <p class="text-[11px] opacity-75">Atur peran pengawas, beban, dan pembayaran secara bertahap.</p>
                            </div>
                        </button>
                        <button
                            type="button"
                            @click="alokasiMode = 'template'; metodeConfirmed = true;"
                            :class="(metodeConfirmed && alokasiMode === 'template') ? 'bg-emerald-50/80 border-emerald-300 ring-2 ring-emerald-100 text-emerald-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3.5 rounded-2xl border text-left transition cursor-pointer flex items-center gap-3"
                        >
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="(metodeConfirmed && alokasiMode === 'template') ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="font-bold">Upload Template Excel</p>
                                <p class="text-[11px] opacity-75">Download template (+ Master Petugas), upload, lihat preview, lalu proses.</p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- JIKA INPUT MANUAL: MUNCUL PERAN PENGAWAS & OPSI BEBAN + METODE PEMBAYARAN -->
                <div x-show="wilayahConfirmed && metodeConfirmed && alokasiMode === 'manual'"
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="space-y-5">
                    <!-- 3. Peran Pengawas & 4. Opsi Alokasi Beban ke Semua Petugas -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="p-4 sm:p-5 rounded-2xl bg-indigo-50/35 border border-indigo-100 flex flex-col justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-bold text-indigo-700 uppercase tracking-wider">3. Peran Pengawas</span>
                                <h4 class="text-xs font-bold text-slate-800 mt-0.5">Apakah tahapan ini melibatkan Role Pengawas (PML/Supervisor)?</h4>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer text-xs font-semibold text-slate-700">
                                    <input type="checkbox" x-model="adaPengawas" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                                    <span>Ya, Libatkan Pengawas (PML)</span>
                                </label>
                                <span class="text-[11px]" :class="adaPengawas ? 'text-indigo-700 font-bold' : 'text-slate-400'">
                                    <span x-show="adaPengawas">Lanjut ke Langkah 4</span>
                                    <span x-show="!adaPengawas">Langsung Simpan di Langkah 3</span>
                                </span>
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 rounded-2xl bg-sky-50/40 border border-sky-100 flex flex-col justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-bold text-sky-700 uppercase tracking-wider">4. Opsi Alokasi Beban (Satuan)</span>
                                <h4 class="text-xs font-bold text-slate-800 mt-0.5">Terapkan target beban satuan yang sama ke semua petugas:</h4>
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <input type="number" x-model="bulkVolume" min="1" placeholder="Vol" class="w-24 bg-white border border-slate-200 rounded-xl px-3 py-2 text-center font-bold">
                                <span class="text-slate-500 font-medium">Satuan</span>
                                <button type="button" @click="applyBulkVolume()" class="ml-auto px-4 py-2 bg-slate-800 text-white font-semibold rounded-xl hover:bg-slate-900 transition cursor-pointer">
                                    Terapkan ke Semua
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Pertanyaan Metode Pembayaran: Honor / Translok / Keduanya -->
                    <div class="p-4 sm:p-5 rounded-2xl bg-amber-50/35 border border-amber-200/70 space-y-3 text-xs">
                        <div>
                            <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider">5. Metode Pembayaran Petugas</span>
                            <h4 class="text-xs font-bold text-slate-800 mt-0.5">Tahapan ini dibayarkan menggunakan Honor, Translok, atau Keduanya?</h4>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <button type="button" @click="setMetodePembayaran('honor')"
                                :class="(pembayaranConfirmed && metodePembayaran === 'honor') ? 'bg-emerald-50 border-emerald-400 ring-2 ring-emerald-100 text-emerald-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                                class="p-3 rounded-xl border text-left transition cursor-pointer">
                                <p class="font-bold">Honor Saja</p>
                                <p class="text-[11px] opacity-75">Tanpa alokasi transportasi lapangan</p>
                            </button>
                            <button type="button" @click="setMetodePembayaran('translok')"
                                :class="(pembayaranConfirmed && metodePembayaran === 'translok') ? 'bg-amber-50 border-amber-400 ring-2 ring-amber-100 text-amber-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                                class="p-3 rounded-xl border text-left transition cursor-pointer">
                                <p class="font-bold">Translok Saja</p>
                                <p class="text-[11px] opacity-75">Fokus SPJ transportasi (honor Rp 0)</p>
                            </button>
                            <button type="button" @click="setMetodePembayaran('keduanya')"
                                :class="(pembayaranConfirmed && metodePembayaran === 'keduanya') ? 'bg-sky-50 border-sky-400 ring-2 ring-sky-100 text-sky-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                                class="p-3 rounded-xl border text-left transition cursor-pointer">
                                <p class="font-bold">Keduanya (Honor &amp; Translok)</p>
                                <p class="text-[11px] opacity-75">Alokasi honor satuan &amp; transportasi</p>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- JIKA UPLOAD TEMPLATE: DOWNLOAD (+ MASTER PETUGAS) -> UPLOAD -> PREVIEW -> PROSES -->
                <div x-show="wilayahConfirmed && metodeConfirmed && alokasiMode === 'template'"
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-data="{ alokasiFileName: '' }"
                     class="p-5 sm:p-6 rounded-3xl bg-gradient-to-br from-sky-50/50 via-white to-emerald-50/50 border border-emerald-200/70 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 border-b border-emerald-100/80">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-100/80 text-emerald-700 flex items-center justify-center shrink-0">
                                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Upload Template Alokasi Wilayah</h4>
                                <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                    Template berisi sheet <strong>Alokasi</strong>, <strong>Referensi Wilayah</strong> (<span x-text="levelWilayahLabel(levelWilayah)"></span>), dan <strong>Master Petugas</strong> (ditandai yang sudah di Rencana Kegiatan).
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="downloadAlokasiTemplate()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-sky-100 hover:bg-sky-200 text-sky-900 border border-sky-200 rounded-2xl transition shadow-2xs cursor-pointer shrink-0 self-start sm:self-auto"
                        >
                            <i data-lucide="download" class="w-4 h-4 text-sky-700"></i>
                            <span>Download Template (<span x-text="selectedPetugasIds.length"></span> Petugas)</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-stretch">
                        <label class="md:col-span-8 flex items-center gap-3 px-4 py-3 rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/30 hover:bg-emerald-50/60 hover:border-emerald-300 transition cursor-pointer">
                            <span class="w-9 h-9 rounded-xl bg-white border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-700 truncate" x-text="alokasiFileName ? alokasiFileName : 'Pilih berkas Excel (.xlsx / .csv / .xls)'"></p>
                                <p class="text-[11px] text-slate-400" x-text="alokasiFileName ? 'Berkas siap dipreview sebelum diproses' : 'Klik di sini untuk menelusuri file dari komputer'"></p>
                            </div>
                            <input
                                type="file"
                                x-ref="alokasiFile"
                                accept=".xlsx,.csv,.xls"
                                @change="alokasiFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                class="hidden"
                            >
                        </label>

                        <button
                            type="button"
                            @click="importAlokasiExcel()"
                            :disabled="alokasiImporting"
                            class="md:col-span-4 inline-flex items-center justify-center gap-2 px-5 py-3 text-xs font-bold bg-emerald-100 hover:bg-emerald-200 disabled:opacity-50 text-emerald-900 border border-emerald-200 rounded-2xl transition shadow-2xs cursor-pointer"
                        >
                            <i data-lucide="eye" class="w-4 h-4 text-emerald-700"></i>
                            <span x-text="alokasiImporting ? 'Membaca File...' : 'Upload & Preview'"></span>
                        </button>
                    </div>

                    <div x-show="alokasiImportResult" x-cloak class="p-3 rounded-xl border text-xs space-y-1" :class="alokasiImportResult?.errors?.length ? 'bg-amber-50/80 border-amber-200 text-amber-900' : 'bg-emerald-50/80 border-emerald-200 text-emerald-900'">
                        <p class="font-semibold">
                            Hasil pembacaan: <span x-text="alokasiImportResult?.success_rows || 0"></span> baris berhasil dipetakan ke petugas.
                        </p>
                        <template x-if="alokasiImportResult?.errors?.length">
                            <ul class="list-disc pl-5 text-[11px] text-rose-700 space-y-0.5 max-h-28 overflow-y-auto">
                                <template x-for="(err, eIdx) in alokasiImportResult.errors" :key="eIdx">
                                    <li x-text="err"></li>
                                </template>
                            </ul>
                        </template>
                    </div>

                    <!-- TABEL PREVIEW HASIL UPLOAD TEMPLATE -->
                    <div x-show="alokasiPreviewRows.length > 0" x-cloak class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden space-y-3 p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h5 class="text-xs font-bold text-slate-800">Preview Hasil Upload Template</h5>
                                <p class="text-[11px] text-slate-500">Periksa pemetaan petugas dan wilayah di bawah sebelum memproses ke daftar kartu petugas.</p>
                            </div>
                            <button type="button" @click="alokasiTemplateApplied = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white rounded-xl transition cursor-pointer">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                <span>Proses &amp; Tampilkan Daftar Petugas</span>
                            </button>
                        </div>

                        <div class="overflow-x-auto max-h-64 overflow-y-auto border border-slate-100 rounded-xl">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase border-b border-slate-200">
                                        <th class="py-2 px-3">Petugas</th>
                                        <th class="py-2 px-3">Wilayah Hasil Mapping</th>
                                        <th class="py-2 px-3 text-center">Target</th>
                                        <th class="py-2 px-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="pr in alokasiPreviewRows" :key="pr.user_id">
                                        <tr>
                                            <td class="py-2 px-3 font-semibold text-slate-800" x-text="pr.name"></td>
                                            <td class="py-2 px-3 text-slate-600" x-text="pr.wilayah"></td>
                                            <td class="py-2 px-3 text-center font-bold text-slate-700" x-text="pr.target"></td>
                                            <td class="py-2 px-3 text-center">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                      :class="pr.ok ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                                                      x-text="pr.ok ? 'Siap' : 'Belum Ada Wilayah'"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar Pengisian Tugas Petugas -->
                <div class="p-4 rounded-2xl border transition shadow-2xs space-y-2.5"
                     :class="completedAssignmentsCount() === assignments.length ? 'bg-emerald-50/60 border-emerald-200' : 'bg-slate-50/80 border-slate-200'">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-bold transition"
                                  :class="completedAssignmentsCount() === assignments.length ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-700'">
                                <i data-lucide="check" class="w-4 h-4" x-show="completedAssignmentsCount() === assignments.length"></i>
                                <span x-show="completedAssignmentsCount() !== assignments.length" x-text="completedAssignmentsCount()"></span>
                            </span>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">
                                    Progres Pengisian Data Penugasan Petugas
                                </h4>
                                <p class="text-[11px] text-slate-500">
                                    <strong class="text-slate-700" x-text="completedAssignmentsCount()"></strong> dari <strong class="text-slate-700" x-text="assignments.length"></strong> petugas telah siap didistribusikan (<span class="font-semibold text-slate-800" x-text="completionPercentage() + '%'"></span>).
                                    <span x-show="completedAssignmentsCount() < assignments.length" class="text-rose-600 font-medium">
                                        (Ada <span x-text="assignments.length - completedAssignmentsCount()"></span> petugas belum lengkap wilayah/target)
                                    </span>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-[11px]">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-semibold bg-emerald-100/70 text-emerald-800">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Lengkap: <strong x-text="completedAssignmentsCount()"></strong>
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-semibold bg-rose-100/70 text-rose-800" x-show="completedAssignmentsCount() < assignments.length">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span> Belum: <strong x-text="assignments.length - completedAssignmentsCount()"></strong>
                            </span>
                        </div>
                    </div>
                    <!-- Bar Visual -->
                    <div class="w-full h-2.5 bg-slate-200/80 rounded-full overflow-hidden">
                        <div
                            class="h-full rounded-full transition-all duration-300 ease-out"
                            :class="completedAssignmentsCount() === assignments.length ? 'bg-emerald-500' : 'bg-slate-700'"
                            :style="'width: ' + completionPercentage() + '%'"
                        ></div>
                    </div>
                </div>

                <!-- Info Default Satuan & Waktu -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 bg-slate-50/80 rounded-2xl border border-slate-200/80 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Satuan Default:</span>
                        <p class="font-bold text-slate-800">{{ $sub->nama }} (Dokumen)</p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Estimasi Waktu:</span>
                        <p class="font-bold text-slate-800">{{ (float) ($sub->estimasi_jam_per_satuan ?: 7) }} Jam / Satuan</p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Honor / Satuan:</span>
                        <p class="font-bold text-slate-800">Rp {{ number_format($sub->honor_per_satuan ?: 0, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Deadline Tahapan:</span>
                        <p class="font-bold text-slate-800">{{ $sub->deadline_tahapan?->format('d M Y') ?? '-' }}</p>
                    </div>
                </div>

                <!-- DAFTAR KARTU PETUGAS TERPILIH (MUNCUL DENGAN FADE-IN SETELAH PERTANYAAN TERISI) -->
                <div x-show="(alokasiMode === 'manual' && wilayahConfirmed && metodeConfirmed && pembayaranConfirmed) || (alokasiMode === 'template' && alokasiTemplateApplied)"
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="space-y-4">
                    <!-- Toolbar Alokasi Tanggal Translok Serentak / Per Individu -->
                    <div x-show="metodePembayaran !== 'honor'"
                         x-transition
                         class="p-3.5 sm:p-4 rounded-2xl bg-amber-50/60 border border-amber-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer select-none">
                                <input type="checkbox"
                                       :checked="isAllTranslokSelected()"
                                       @change="toggleSelectAllTranslok()"
                                       class="w-4 h-4 rounded border-amber-300 text-amber-600 focus:ring-amber-300 cursor-pointer">
                                <span>Pilih Semua Petugas</span>
                            </label>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-amber-800 border border-amber-200"
                                  x-text="selectedTranslokUserIds.length + ' petugas dicentang'"></span>
                        </div>
                        <button type="button"
                                @click="openTranslokModalFor(selectedTranslokUserIds)"
                                :disabled="selectedTranslokUserIds.length === 0"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold rounded-xl transition shadow-2xs"
                                :class="selectedTranslokUserIds.length > 0
                                    ? 'bg-amber-500 hover:bg-amber-600 text-white cursor-pointer'
                                    : 'bg-slate-200 text-slate-400 cursor-not-allowed'">
                            <i data-lucide="calendar-check" class="w-3.5 h-3.5"></i>
                            <span>Alokasikan Tanggal Translok (<span x-text="selectedTranslokUserIds.length"></span>)</span>
                        </button>
                    </div>

                    <template x-for="(assign, index) in assignments" :key="assign.user_id">
                        <div
                            class="p-5 rounded-2xl border transition space-y-4 shadow-2xs"
                            :class="hasCardError(assign.petugas?.name, index, false)
                                ? 'bg-rose-50/75 border-rose-500 ring-2 ring-rose-300'
                                : (isAssignmentComplete(assign) 
                                    ? 'bg-emerald-50/40 border-emerald-200/80 hover:border-emerald-300' 
                                    : 'bg-rose-50/50 border-rose-200/90 hover:border-rose-300')"
                        >
                            <div x-show="hasCardError(assign.petugas?.name, index, false)" x-cloak
                                 class="p-2.5 rounded-xl bg-rose-100 border border-rose-300 text-rose-800 text-[11px] font-semibold flex items-start gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold shrink-0">ERROR</span>
                                <span x-text="getCardErrorText(assign.petugas?.name, index, false)"></span>
                            </div>
                            <input type="hidden" :name="'assignments[' + index + '][user_id]'" :value="assign.user_id">
                            <input type="hidden" :name="'assignments[' + index + '][satuan_volume]'" :value="assign.satuan_volume">
                            <input type="hidden" :name="'assignments[' + index + '][estimasi_jam_per_satuan]'" :value="assign.estimasi_jam_per_satuan">
                            <input type="hidden" :name="'assignments[' + index + '][honor_per_satuan]'" :value="assign.honor_per_satuan">

                            <!-- Baris 1: Identitas Petugas, Status Kelengkapan & Tombol Hapus -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="checkbox"
                                               x-show="metodePembayaran !== 'honor'"
                                               :value="String(assign.user_id)"
                                               x-model="selectedTranslokUserIds"
                                               title="Centang untuk alokasi tanggal translok"
                                               class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-300 cursor-pointer">
                                        <span class="w-2.5 h-2.5 rounded-full" :class="(assign.petugas?.tipe || 'organik') === 'mitra' ? 'bg-sky-500' : 'bg-emerald-500'"></span>
                                        <h3 class="text-base font-bold text-slate-800" x-text="assign.petugas?.name || ('Petugas ID #' + assign.user_id)"></h3>
                                        <span
                                            class="text-[10px] px-2 py-0.5 rounded-md font-bold capitalize"
                                            :class="(assign.petugas?.tipe || 'organik') === 'mitra' ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200'"
                                            x-text="assign.petugas?.tipe || 'petugas'"
                                        ></span>

                                        <!-- Badge Status Pengisian Pastel -->
                                        <template x-if="isAssignmentComplete(assign)">
                                            <span class="inline-flex items-center gap-1 text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <i data-lucide="check-circle-2" class="w-3 h-3 text-emerald-600"></i>
                                                <span>Data Lengkap</span>
                                            </span>
                                        </template>
                                        <template x-if="!isAssignmentComplete(assign)">
                                            <span class="inline-flex items-center gap-1 text-[10px] px-2.5 py-0.5 rounded-full font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                <i data-lucide="alert-circle" class="w-3 h-3 text-rose-600"></i>
                                                <span x-text="getIncompleteReason(assign)"></span>
                                            </span>
                                        </template>
                                    </div>
                                    <p class="text-xs text-slate-500">
                                        ID/NIP: <span class="font-mono text-slate-700 font-semibold" x-text="assign.petugas?.nip_sobat || '-'"></span> &bull; Domisili: Kec. <span class="text-slate-700 font-medium" x-text="assign.petugas?.kecamatan_nama || '-'"></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button
                                        type="button"
                                        x-show="metodePembayaran !== 'honor'"
                                        @click="openTranslokModalFor([assign.user_id])"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200/80 rounded-xl transition cursor-pointer"
                                        title="Atur tanggal translok khusus petugas ini"
                                    >
                                        <i data-lucide="calendar" class="w-3 h-3"></i>
                                        <span>Atur Tgl Translok</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeAssignment(index)"
                                        class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-100/70 rounded-xl transition cursor-pointer"
                                        title="Hapus dari daftar penugasan ini"
                                    >
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Baris 2: PENGISIAN WILAYAH TUGAS (BISA >1) SESUAI LEVEL -->
                            <div class="text-xs">
                                <input type="hidden" :name="'assignments[' + index + '][kecamatan_id]'" :value="assign.kecamatan_id">

                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block font-semibold text-slate-700">
                                            Daftar Wilayah Tugas (<span class="capitalize text-indigo-700" x-text="levelWilayahLabel(levelWilayah)"></span>) <span class="text-rose-500">*</span>
                                        </label>
                                        <button
                                            type="button"
                                            @click="addWilayahItem(assign)"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-700 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 rounded-lg transition cursor-pointer"
                                        >
                                            <i data-lucide="plus" class="w-3 h-3"></i>
                                            <span>Tambah Wilayah</span>
                                        </button>
                                    </div>

                                    <!-- Render Items Wilayah (Bisa Lebih dari 1) dengan AUTOCOMPLETE BERJENJANG -->
                                    <div class="space-y-2.5">
                                        <template x-for="(wItem, wIdx) in assign.wilayah_tugas" :key="wIdx">
                                            <div class="relative" x-effect="searchQuery = assign.wilayah_tugas[wIdx] ?? ''" x-data="{
                                                searchQuery: assign.wilayah_tugas[wIdx],
                                                suggestions: [],
                                                isOpen: false,
                                                isLoading: false,
                                                debounceTimer: null,

                                                fetchSuggestions() {
                                                    clearTimeout(this.debounceTimer);
                                                    if (!this.searchQuery || this.searchQuery.length < 1) {
                                                        this.suggestions = [];
                                                        this.isOpen = false;
                                                        return;
                                                    }
                                                    this.isLoading = true;
                                                    this.debounceTimer = setTimeout(() => {
                                                        const url = '{{ route('api.wilayah.search') }}?level=' + levelWilayah + '&q=' + encodeURIComponent(this.searchQuery) + (assign.kecamatan_id ? '&kecamatan_id=' + assign.kecamatan_id : '');
                                                        fetch(url)
                                                            .then(res => res.json())
                                                            .then(data => {
                                                                this.suggestions = data;
                                                                this.isOpen = this.suggestions.length > 0;
                                                                this.isLoading = false;
                                                            })
                                                            .catch(() => {
                                                                this.isLoading = false;
                                                            });
                                                    }, 250);
                                                },

                                                selectItem(item) {
                                                    this.searchQuery = item.value;
                                                    assign.wilayah_tugas[wIdx] = item.value;
                                                    if (!assign.wilayah_invalid) assign.wilayah_invalid = [];
                                                    assign.wilayah_invalid[wIdx] = false;
                                                    if (item.id_kec && !assign.kecamatan_id) {
                                                        assign.kecamatan_id = item.id_kec;
                                                    }
                                                    this.isOpen = false;
                                                }
                                            }">
                                                <div class="flex items-center gap-2">
                                                    <div class="relative flex-1">
                                                        <input
                                                            type="text"
                                                            :name="'assignments[' + index + '][wilayah_tugas][]'"
                                                            x-model="searchQuery"
                                                            @input="assign.wilayah_tugas[wIdx] = searchQuery; if (!assign.wilayah_invalid) assign.wilayah_invalid = []; assign.wilayah_invalid[wIdx] = searchQuery.trim() !== ''; fetchSuggestions()"
                                                            @focus="fetchSuggestions()"
                                                            @click.outside="isOpen = false"
                                                            :placeholder="getWilayahPlaceholder(assign)"
                                                            class="w-full border rounded-xl pl-3.5 pr-8 py-2.5 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-1"
                                                            :class="(assign.wilayah_invalid && assign.wilayah_invalid[wIdx]) ? 'border-rose-400 ring-2 ring-rose-100 bg-rose-50/30' : (assign.wilayah_tugas[wIdx] && assign.wilayah_tugas[wIdx].trim() !== '' ? 'border-slate-200 focus:ring-slate-400' : 'border-rose-300 ring-1 ring-rose-200')"
                                                        >
                                                        <!-- Icon Loading / Search -->
                                                        <div class="absolute right-3 top-3 text-slate-400 pointer-events-none">
                                                            <svg x-show="isLoading" class="animate-spin h-3.5 w-3.5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                                            </svg>
                                                            <i data-lucide="search" class="w-3.5 h-3.5" x-show="!isLoading"></i>
                                                        </div>
                                                    </div>

                                                    <button
                                                        type="button"
                                                        @click="removeWilayahItem(assign, wIdx)"
                                                        class="p-2.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition cursor-pointer"
                                                        x-show="assign.wilayah_tugas.length > 1"
                                                        title="Hapus wilayah ini"
                                                    >
                                                        <i data-lucide="x" class="w-4 h-4"></i>
                                                    </button>
                                                </div>
                                                <p x-show="assign.wilayah_invalid && assign.wilayah_invalid[wIdx]" x-cloak class="text-[10px] font-semibold text-rose-600 mt-1">
                                                    Wajib pilih dari daftar Master Wilayah (klik pilihan autocomplete).
                                                </p>

                                                <!-- DROPDOWN SUGGESTION AUTOCOMPLETE (BERJENJANG SESUAI LEVEL PREVIOUS) -->
                                                <div
                                                    x-show="isOpen"
                                                    x-cloak
                                                    class="absolute z-30 left-0 right-0 mt-1 max-h-56 overflow-y-auto bg-white rounded-2xl border border-slate-200 shadow-xl py-1 text-xs divide-y divide-slate-100"
                                                >
                                                    <template x-for="(sug, sIdx) in suggestions" :key="sIdx">
                                                        <div
                                                            @click="selectItem(sug)"
                                                            class="px-3.5 py-2 hover:bg-indigo-50/70 cursor-pointer transition flex flex-col justify-between"
                                                        >
                                                            <span class="font-bold text-slate-800" x-text="sug.label"></span>
                                                            <span class="text-[10px] text-slate-400 mt-0.5" x-text="sug.subtext"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-[10px] text-slate-400 mt-1">
                                        Petugas dapat dialokasikan lebih dari 1 wilayah tugas. Klik "+ Tambah Wilayah" untuk menambah cakupan wilayah lainnya.
                                    </p>
                                </div>
                            </div>

                            <!-- Baris 3: Target Volume, Satuan, Deadline & Alokasi Transport -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs pt-1">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1.5">
                                        Target Volume Beban <span class="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="number"
                                        :name="'assignments[' + index + '][target_volume]'"
                                        x-model.number="assign.target_volume"
                                        min="1"
                                        placeholder="Min. 1"
                                        required
                                        class="w-full border rounded-xl px-3.5 py-2.5 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1"
                                        :class="assign.target_volume > 0 ? 'border-slate-200 focus:ring-slate-400' : 'border-rose-300 ring-1 ring-rose-200'"
                                    >
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1.5">Nama Satuan</label>
                                    <input
                                        type="text"
                                        x-model="assign.satuan_volume"
                                        placeholder="Misal: DOK / Dokumen"
                                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400"
                                    >
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1.5">Deadline Tugas Petugas</label>
                                    <input
                                        type="date"
                                        :name="'assignments[' + index + '][deadline_tugas]'"
                                        x-model="assign.deadline_tugas"
                                        class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white focus:outline-none focus:ring-1 focus:ring-slate-400"
                                    >
                                </div>
                            </div>

                            <!-- Baris 4: Opsi Alokasi Transportasi & Perjalanan Dinas -->
                            <div x-show="metodePembayaran !== 'honor'"
                                 class="p-4 rounded-2xl border text-xs space-y-3"
                                 :class="assign.dapat_transport ? 'bg-amber-50/50 border-amber-200/80' : 'bg-white/80 border-slate-200/80'">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-2.5 font-semibold text-slate-700 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :name="'assignments[' + index + '][dapat_transport]'"
                                            value="1"
                                            x-model="assign.dapat_transport"
                                            @change="if(assign.dapat_transport) recalculateTransport(assign)"
                                            class="w-4 h-4 rounded border-slate-300 text-slate-800 focus:ring-slate-400"
                                        >
                                        <span>Alokasikan Transportasi / Perjalanan Dinas (SPJ Lapangan)</span>
                                    </label>
                                    <button
                                        type="button"
                                        x-show="assign.petugas?.tipe === 'mitra'"
                                        @click="autoHitungTranslokMitra(assign, false)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-bold transition cursor-pointer"
                                        title="Hitung otomatis translok mitra jika wilayah tugas > 1 kecamatan berbeda"
                                    >
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                        <span>Hitung Translok Otomatis Beda Kecamatan</span>
                                    </button>
                                </div>
                                <div x-show="assign.mitra_translok_note" class="text-[11px] text-emerald-700 bg-emerald-50/80 border border-emerald-200/70 rounded-xl px-3 py-1.5" x-text="assign.mitra_translok_note"></div>

                                <div x-show="assign.dapat_transport" class="space-y-4 pt-2 border-t border-amber-200/50">
                                    <!-- Pertanyaan: Perjalanan Dinas Ke Mana? -->
                                    <div class="space-y-2">
                                        <label class="block font-bold text-slate-800">Perjalanan Dinas ke mana?</label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <label
                                                @click="setJenisPerjalanan(assign, 'dalam_kab')"
                                                class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                                :class="assign.jenis_perjalanan === 'dalam_kab' ? 'bg-white border-indigo-500 ring-1 ring-indigo-200 shadow-2xs' : 'bg-white/60 border-slate-200 hover:bg-white'"
                                            >
                                                <input
                                                    type="radio"
                                                    :name="'assignments[' + index + '][jenis_perjalanan]'"
                                                    value="dalam_kab"
                                                    x-model="assign.jenis_perjalanan"
                                                    class="text-indigo-600"
                                                >
                                                <div>
                                                    <span class="font-bold text-slate-800 block">Dalam Kabupaten Wonosobo</span>
                                                    <span class="text-[10px] text-slate-400">Asal default: Kec. Wonosobo (Maks Rp {{ number_format($maksDalamKab, 0, ',', '.') }}/hr)</span>
                                                </div>
                                            </label>

                                            <label
                                                @click="setJenisPerjalanan(assign, 'luar_kab')"
                                                class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                                :class="assign.jenis_perjalanan === 'luar_kab' ? 'bg-white border-indigo-500 ring-1 ring-indigo-200 shadow-2xs' : 'bg-white/60 border-slate-200 hover:bg-white'"
                                            >
                                                <input
                                                    type="radio"
                                                    :name="'assignments[' + index + '][jenis_perjalanan]'"
                                                    value="luar_kab"
                                                    x-model="assign.jenis_perjalanan"
                                                    class="text-indigo-600"
                                                >
                                                <div>
                                                    <span class="font-bold text-slate-800 block">Luar Kabupaten</span>
                                                    <span class="text-[10px] text-slate-400">Asal default: Kab. Wonosobo (Tarif Rp {{ number_format($tarifLuarKab, 0, ',', '.') }}/hr)</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Jumlah Hari Translok -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">
                                                Jumlah Hari Translok
                                            </label>
                                            <input
                                                type="number"
                                                :name="'assignments[' + index + '][jumlah_hari_transport]'"
                                                x-model.number="assign.jumlah_hari_transport"
                                                @input="syncTransportDays(assign)"
                                                min="0"
                                                class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400"
                                            >
                                        </div>

                                        <!-- Jika Jumlah Hari > 0: Pilih Honor Translok Fix atau Pakai Matriks -->
                                        <div x-show="(assign.jumlah_hari_transport || 0) > 0">
                                            <label class="block font-semibold text-slate-700 mb-1">Honor Translok</label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <label
                                                    @click="assign.mode_tarif = 'matriks'; recalculateTransport(assign)"
                                                    class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border cursor-pointer font-semibold transition"
                                                    :class="(assign.mode_tarif || 'matriks') === 'matriks' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                                >
                                                    <input type="radio" value="matriks" x-model="assign.mode_tarif" class="hidden">
                                                    <span>Pakai Matriks</span>
                                                </label>
                                                <label
                                                    @click="assign.mode_tarif = 'fix'; syncTransportDays(assign)"
                                                    class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border cursor-pointer font-semibold transition"
                                                    :class="assign.mode_tarif === 'fix' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                                >
                                                    <input type="radio" value="fix" x-model="assign.mode_tarif" class="hidden">
                                                    <span>Fix (Nominal Tetap)</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- MODE FIX: Nominal + Set Wilayah & Tanggal per Hari (boleh NULL) -->
                                    <div x-show="(assign.jumlah_hari_transport || 0) > 0 && assign.mode_tarif === 'fix'" class="space-y-3 p-3.5 rounded-xl bg-white/95 border border-slate-200/80">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">Nominal Translok Fix per Hari (Rp)</label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    :name="'assignments[' + index + '][nominal_transport]'"
                                                    x-model.number="assign.nominal_transport"
                                                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400"
                                                >
                                            </div>
                                            <div class="flex items-end">
                                                <p class="text-[11px] text-amber-700 bg-amber-50/80 border border-amber-200/70 rounded-xl px-3 py-2 w-full">
                                                    Wilayah tujuan dan tanggal per hari <strong>boleh dikosongkan</strong> (nanti diisi oleh petugas di Tugas Saya).
                                                </p>
                                            </div>
                                        </div>

                                        <div class="space-y-2 pt-2 border-t border-slate-100">
                                            <template x-for="(day, dIdx) in (assign.transport_days || [])" :key="dIdx">
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center bg-slate-50/70 p-2.5 rounded-xl border border-slate-200/60">
                                                    <div class="sm:col-span-2 font-bold text-slate-600 text-[11px]" x-text="'Hari ke-' + (dIdx + 1)"></div>
                                                    <div class="sm:col-span-6">
                                                        <template x-if="assign.jenis_perjalanan === 'dalam_kab'">
                                                            <select x-model="day.kecamatan_id" class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-xs focus:outline-none">
                                                                <option value="">-- Wilayah Tujuan (Opsional / Diisi Petugas) --</option>
                                                                @foreach($kecamatans as $kec)
                                                                    <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                                                @endforeach
                                                            </select>
                                                        </template>
                                                        <template x-if="assign.jenis_perjalanan === 'luar_kab'">
                                                            <input type="text" x-model="day.tujuan_luar_kab"
                                                                   placeholder="Tujuan Kab/Kota (Opsional / Diisi Petugas)"
                                                                   class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-xs focus:outline-none">
                                                        </template>
                                                    </div>
                                                    <div class="sm:col-span-4">
                                                        <input type="text" readonly
                                                               x-model="day.tgl_tugas"
                                                               x-init="initSingleDayCalendar($el, day)"
                                                               placeholder="Tanggal (Opsional)"
                                                               class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white hover:bg-sky-50/50 text-xs cursor-pointer focus:outline-none">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- MODE MATRIKS -->
                                    <div x-show="(assign.jumlah_hari_transport || 0) > 0 && (assign.mode_tarif || 'matriks') === 'matriks'" class="space-y-3">
                                    <!-- Jika DALAM KABUPATEN: Asal Default Kec. Wonosobo + Rute Tujuan (>1 Kecamatan) -->
                                    <div x-show="assign.jenis_perjalanan === 'dalam_kab'" class="space-y-3 p-3.5 rounded-xl bg-white/90 border border-slate-200/80">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">Kecamatan Asal (Default: Wonosobo)</label>
                                                <select
                                                    x-model="assign.asal_kec_id"
                                                    @change="assign.asal_perjalanan = 'Kec. ' + (kecamatanNamesMap[assign.asal_kec_id] || 'Wonosobo'); recalculateTransport(assign)"
                                                    class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50/70 focus:bg-white focus:outline-none font-semibold"
                                                >
                                                    @foreach($kecamatans as $kec)
                                                        <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" :name="'assignments[' + index + '][asal_perjalanan]'" :value="assign.asal_perjalanan">
                                            </div>

                                            <div>
                                                <div class="flex items-center justify-between mb-1">
                                                    <label class="block font-semibold text-slate-700">Kecamatan Tujuan (Bisa &gt;1 dalam 1 hari)</label>
                                                    <button
                                                        type="button"
                                                        @click="addRuteTujuan(assign)"
                                                        class="text-[10px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-2 py-0.5 rounded-md cursor-pointer"
                                                    >
                                                        + Rute Lanjutan
                                                    </button>
                                                </div>
                                                <div class="space-y-1.5">
                                                    <template x-for="(tujuanId, rIdx) in assign.rute_tujuan_ids" :key="rIdx">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-[10px] font-bold text-slate-400 w-4" x-text="(rIdx + 1) + '.'"></span>
                                                            <select
                                                                :name="'assignments[' + index + '][rute_transport][]'"
                                                                x-model="assign.rute_tujuan_ids[rIdx]"
                                                                @change="recalculateTransport(assign)"
                                                                class="flex-1 border border-slate-200 rounded-xl px-3 py-2 bg-white focus:outline-none font-semibold"
                                                            >
                                                                <option value="">- Pilih Kec. Tujuan (Opsional) -</option>
                                                                @foreach($kecamatans as $kec)
                                                                    <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                                                @endforeach
                                                            </select>
                                                            <button
                                                                type="button"
                                                                @click="removeRuteTujuan(assign, rIdx)"
                                                                x-show="assign.rute_tujuan_ids.length > 1"
                                                                class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg cursor-pointer"
                                                            >
                                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Per-Hari Matriks Otomatis (Mitra Beda Kecamatan) -->
                                        <div x-show="assign.use_per_day_matrix && Array.isArray(assign.transport_days) && assign.transport_days.length > 0" class="pt-2 border-t border-slate-100 space-y-1.5">
                                            <div class="text-[11px] font-bold text-indigo-700">Rincian Translok Matriks per Hari (1 Hari per Kecamatan Tujuan):</div>
                                            <template x-for="(day, dIdx) in (assign.transport_days || [])" :key="dIdx">
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-indigo-50/50 px-3 py-2 rounded-xl border border-indigo-100 text-[11px]">
                                                    <div class="sm:col-span-2 font-bold text-indigo-800" x-text="'Hari ke-' + (dIdx + 1)"></div>
                                                    <div class="sm:col-span-5 font-semibold text-slate-700" x-text="(kecamatanNamesMap[assign.asal_kec_id] || 'Asal') + ' → ' + (kecamatanNamesMap[day.kecamatan_id] || 'Tujuan')"></div>
                                                    <div class="sm:col-span-2 font-bold text-emerald-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(day.nominal || 0)"></div>
                                                    <div class="sm:col-span-3">
                                                        <input type="text" readonly
                                                               x-model="day.tgl_tugas"
                                                               x-init="initSingleDayCalendar($el, day)"
                                                               placeholder="Tanggal (Opsional)"
                                                               class="w-full border border-slate-200 rounded-lg px-2 py-1 bg-white hover:bg-sky-50/50 text-[11px] cursor-pointer focus:outline-none">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <!-- Info Rincian Kalkulasi Rute Otomatis -->
                                        <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="text-slate-500">
                                                Rute: <span class="font-semibold text-slate-700" x-text="assign.rute_summary || 'Pilih kecamatan tujuan (atau kosongkan)'"></span>
                                            </div>
                                            <div class="font-bold text-indigo-700" x-show="assign.rute_raw_total > maksDalamKab">
                                                Total <span x-text="new Intl.NumberFormat('id-ID').format(assign.rute_raw_total)"></span> &rarr; Maksimal Rp {{ number_format($maksDalamKab, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Jika LUAR KABUPATEN: Asal Default Kab. Wonosobo + Tujuan Luar Kab -->
                                    <div x-show="assign.jenis_perjalanan === 'luar_kab'" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-white/90 border border-indigo-100">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Asal (Default: Kabupaten Wonosobo)</label>
                                            <input
                                                type="text"
                                                :name="'assignments[' + index + '][asal_perjalanan]'"
                                                x-model="assign.asal_perjalanan"
                                                class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50/70 font-semibold text-slate-800 focus:outline-none"
                                            >
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Tujuan Kabupaten / Kota (Opsional)</label>
                                            <input
                                                type="text"
                                                :name="'assignments[' + index + '][tujuan_luar_kab]'"
                                                x-model="assign.tujuan_luar_kab"
                                                placeholder="Contoh: Kota Semarang (atau kosongkan)"
                                                class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white focus:outline-none"
                                            >
                                        </div>
                                    </div>

                                    <!-- Tanggal Tugas (Opsional) & Nominal per Hari -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">
                                                Tanggal Tugas Translok <span class="text-[10px] font-normal text-slate-400">(Pilih di Kalender)</span>
                                            </label>
                                            <input
                                                type="text"
                                                readonly
                                                :name="'assignments[' + index + '][tgl_tugas_transport]'"
                                                x-model="assign.tgl_tugas_transport"
                                                x-init="initMultiDateCalendar($el, assign)"
                                                placeholder="Klik untuk pilih tanggal di kalender (opsional)"
                                                class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-slate-50/70 hover:bg-sky-50/50 cursor-pointer focus:outline-none focus:ring-1 focus:ring-sky-400"
                                            >
                                            <p class="text-[10px] text-amber-700 mt-0.5">Jika tujuan/tanggal dikosongkan, petugas wajib mengisinya di Tugas Saya.</p>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">
                                                Nominal per Hari (Rp)
                                                <span class="text-[10px] font-normal text-slate-400">(Otomatis / Custom)</span>
                                            </label>
                                            <input
                                                type="number"
                                                :name="'assignments[' + index + '][nominal_transport]'"
                                                x-model.number="assign.nominal_transport"
                                                min="0"
                                                class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400"
                                            >
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Baris 5: INDIKATOR REAL-TIME JAM KERJA & SBML -->
                            <div class="pt-3 border-t border-slate-200/60 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <!-- Indikator Jam Kerja Real-time -->
                                <div class="p-3 rounded-xl bg-white/90 border border-slate-200/80 space-y-1.5 shadow-2xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500 font-medium text-[11px]">Beban Jam Kerja Setelah Ditambah:</span>
                                        <span class="font-bold text-xs" :class="calculateLiveJam(assign).is_aman ? 'text-emerald-700' : 'text-rose-600'">
                                            <span x-text="calculateLiveJam(assign).total"></span> / {{ $infoBulan['kuota_jam'] }} Jam
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="calculateLiveJam(assign).is_aman ? (calculateLiveJam(assign).persen > 80 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500'"
                                            :style="'width: ' + Math.min(100, calculateLiveJam(assign).persen) + '%'"
                                        ></div>
                                    </div>
                                    <div class="flex justify-between items-center text-[10px] text-slate-400">
                                        <span>Status: <strong :class="calculateLiveJam(assign).is_aman ? 'text-slate-700' : 'text-rose-600'" x-text="calculateLiveJam(assign).is_aman ? 'Aman (≤ Kuota Jam)' : 'Overload Jam Kerja!'"></strong></span>
                                        <span class="font-bold text-slate-600" x-text="calculateLiveJam(assign).persen + '%'"></span>
                                    </div>
                                </div>

                                <!-- Indikator SBML Real-time (Khusus Mitra) -->
                                <div class="p-3 rounded-xl bg-white/90 border border-slate-200/80 space-y-1.5 shadow-2xs" x-show="(assign.petugas?.tipe || 'mitra') === 'mitra'">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500 font-medium text-[11px]">Estimasi Honor Setelah Ditambah:</span>
                                        <span class="font-bold text-xs" :class="calculateLiveHonor(assign).is_aman ? 'text-emerald-700' : 'text-rose-600'">
                                            Rp <span x-text="new Intl.NumberFormat('id-ID').format(calculateLiveHonor(assign).total)"></span>
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="calculateLiveHonor(assign).is_aman ? (calculateLiveHonor(assign).persen > 80 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500'"
                                            :style="'width: ' + Math.min(100, calculateLiveHonor(assign).persen) + '%'"
                                        ></div>
                                    </div>
                                    <div class="flex justify-between items-center text-[10px] text-slate-400">
                                        <span>Maks SBML: Rp {{ number_format($infoBulan['sbml'], 0, ',', '.') }}</span>
                                        <span class="font-bold" :class="calculateLiveHonor(assign).is_aman ? 'text-emerald-600' : 'text-rose-600'" x-text="calculateLiveHonor(assign).is_aman ? 'Aman (≤ SBML)' : 'Melebihi Batas SBML!'"></span>
                                    </div>
                                </div>

                                <!-- Keterangan Organik -->
                                <div class="p-3 rounded-xl bg-white/90 border border-slate-200/80 flex items-center justify-between shadow-2xs" x-show="(assign.petugas?.tipe || 'mitra') !== 'mitra'">
                                    <div>
                                        <span class="text-slate-600 font-medium block text-xs">Pegawai Organik BPS</span>
                                        <p class="text-[10px] text-slate-400 mt-0.5">Penugasan kedinasan dihitung berdasarkan jam kerja.</p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold border" :class="calculateLiveJam(assign).is_aman ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'" x-text="calculateLiveJam(assign).is_aman ? 'Aman' : 'Overload'"></span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Navigasi Langkah 3 -->
                <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                    <button type="button" @click="step = 2" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold text-xs">
                        &larr; Kembali ke Pilih Petugas
                    </button>

                    <!-- Jika ada role pengawas, lanjut ke langkah 4. Jika tidak, langsung tombol submit -->
                    <template x-if="adaPengawas">
                        <button
                            type="button"
                            @click="step = 4"
                            class="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer text-xs"
                        >
                            <span>Lanjut ke Langkah 4: Alokasi Pengawas</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </template>
                    <template x-if="!adaPengawas">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer text-xs"
                        >
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Simpan &amp; Distribusikan (<span x-text="assignments.length"></span> Petugas)</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- HALAMAN 4: Alokasi Pengawas (Bisa Di-skip Jika Tidak Ada Pengawas)     -->
        <!-- ===================================================================== -->
        <div x-show="step === 4" class="space-y-6">
            <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-2xs space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100">
                    <div>
                        <span class="inline-block px-3 py-1 text-[11px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Langkah 4</span>
                        <h2 class="text-xl font-bold text-slate-800 tracking-tight mt-1">Alokasi Pengawas Lapangan (PML / Supervisor)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Tentukan metode alokasi pengawas: menggunakan Template Excel atau secara Manual melalui dialog alokasi.</p>
                    </div>
                </div>

                <!-- PERTANYAAN METODE ALOKASI PENGAWAS (TEMPLATE vs MANUAL) -->
                <div class="p-4 sm:p-5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                    <div>
                        <h4 class="text-xs font-bold text-slate-800">Apakah Pengawas Dialokasikan Menggunakan Template atau Manual?</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Pilih metode yang paling mudah untuk memetakan pengawas ke petugas pendata.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <button
                            type="button"
                            @click="pengawasMode = 'manual'"
                            :class="pengawasMode === 'manual' ? 'bg-indigo-50/80 border-indigo-300 ring-2 ring-indigo-100 text-indigo-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3.5 rounded-2xl border text-left transition cursor-pointer flex items-center gap-3"
                        >
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="pengawasMode === 'manual' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-500'">
                                <i data-lucide="user-plus" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="font-bold">Alokasi Manual (Dialog)</p>
                                <p class="text-[11px] opacity-75">Klik petugas atau tombol Alokasi untuk memilih pengawas via autocomplete.</p>
                            </div>
                        </button>
                        <button
                            type="button"
                            @click="pengawasMode = 'template'"
                            :class="pengawasMode === 'template' ? 'bg-emerald-50/80 border-emerald-300 ring-2 ring-emerald-100 text-emerald-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3.5 rounded-2xl border text-left transition cursor-pointer flex items-center gap-3"
                        >
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="pengawasMode === 'template' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="font-bold">Gunakan Template Excel</p>
                                <p class="text-[11px] opacity-75">Download template berisi daftar petugas &amp; pengawas, lalu upload.</p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- TEMPLATE EXCEL PENGAWAS -->
                <div x-show="pengawasMode === 'template'" x-cloak x-data="{ pengawasFileName: '' }" class="p-5 sm:p-6 rounded-3xl bg-gradient-to-br from-sky-50/50 via-white to-emerald-50/50 border border-emerald-200/70 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 border-b border-emerald-100/80">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-100/80 text-emerald-700 flex items-center justify-center shrink-0">
                                <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">Import Alokasi Pengawas via Excel</h4>
                                <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                    Download template berisi daftar pendata beserta sheet <strong>Referensi Pengawas</strong>, isi email/nama pengawas, lalu unggah kembali.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="downloadPengawasTemplate()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-sky-100 hover:bg-sky-200 text-sky-900 border border-sky-200 rounded-2xl transition shadow-2xs cursor-pointer shrink-0 self-start sm:self-auto"
                        >
                            <i data-lucide="download" class="w-4 h-4 text-sky-700"></i>
                            <span>Download Template Pengawas</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-stretch">
                        <label class="md:col-span-8 flex items-center gap-3 px-4 py-3 rounded-2xl border-2 border-dashed border-emerald-200 bg-emerald-50/30 hover:bg-emerald-50/60 hover:border-emerald-300 transition cursor-pointer">
                            <span class="w-9 h-9 rounded-xl bg-white border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-700 truncate" x-text="pengawasFileName ? pengawasFileName : 'Pilih berkas Excel Alokasi Pengawas (.xlsx / .csv)'"></p>
                                <p class="text-[11px] text-slate-400" x-text="pengawasFileName ? 'Berkas siap diimport' : 'Klik di sini untuk menelusuri file dari komputer'"></p>
                            </div>
                            <input
                                type="file"
                                x-ref="pengawasFile"
                                accept=".xlsx,.csv,.xls"
                                @change="pengawasFileName = $event.target.files[0] ? $event.target.files[0].name : ''"
                                class="hidden"
                            >
                        </label>

                        <button
                            type="button"
                            @click="importPengawasExcel()"
                            :disabled="pengawasImporting"
                            class="md:col-span-4 inline-flex items-center justify-center gap-2 px-5 py-3 text-xs font-bold bg-emerald-100 hover:bg-emerald-200 disabled:opacity-50 text-emerald-900 border border-emerald-200 rounded-2xl transition shadow-2xs cursor-pointer"
                        >
                            <i data-lucide="sparkles" class="w-4 h-4 text-emerald-700"></i>
                            <span x-text="pengawasImporting ? 'Memproses...' : 'Import Pengawas'"></span>
                        </button>
                    </div>

                    <div x-show="pengawasImportResult" x-cloak class="p-3 rounded-xl border text-xs space-y-1" :class="pengawasImportResult?.errors?.length ? 'bg-amber-50/80 border-amber-200 text-amber-900' : 'bg-emerald-50/80 border-emerald-200 text-emerald-900'">
                        <p class="font-semibold">
                            Alokasi pengawas diterapkan: <span x-text="pengawasImportResult?.success_rows || 0"></span> petugas berhasil dipetakan.
                        </p>
                        <template x-if="pengawasImportResult?.errors?.length">
                            <ul class="list-disc pl-5 text-[11px] text-rose-700 space-y-0.5 max-h-28 overflow-y-auto">
                                <template x-for="(err, eIdx) in pengawasImportResult.errors" :key="eIdx">
                                    <li x-text="err"></li>
                                </template>
                            </ul>
                        </template>
                    </div>
                </div>

                <!-- Action Bar Alokasi Manual (Muncul saat Manual & ada yang dicentang) -->
                <div x-show="pengawasMode === 'manual' && selectedStep4Indices.length > 0" x-cloak class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <span class="font-bold text-indigo-900">
                        <span x-text="selectedStep4Indices.length"></span> petugas dipilih untuk dialokasikan pengawas.
                    </span>
                    <button
                        type="button"
                        @click="openPengawasDialog(selectedStep4Indices)"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-100 hover:bg-indigo-200 text-indigo-900 border border-indigo-200 font-bold transition cursor-pointer"
                    >
                        <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                        <span>Alokasikan ke Pengawas</span>
                    </button>
                </div>

                <!-- Tabel Mapping Petugas vs Pengawas -->
                <div x-show="pengawasMode === 'manual' || (pengawasImportResult && pengawasImportResult.success_rows > 0)" class="border border-slate-200/80 rounded-2xl overflow-hidden shadow-2xs">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <tr>
                                <th class="py-3 px-3 w-10 text-center">Pilih</th>
                                <th class="py-3 px-3 w-12 text-center">No</th>
                                <th class="py-3 px-4">Nama Petugas Terpilih</th>
                                <th class="py-3 px-4">Wilayah Tugas &amp; Target Beban</th>
                                <th class="py-3 px-4">Pengawas Terpilih (PML)</th>
                                <th class="py-3 px-4 text-right">Alokasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(assign, index) in assignments" :key="assign.user_id">
                                <tr
                                    @click="toggleStep4Select(index)"
                                    class="hover:bg-indigo-50/30 transition cursor-pointer"
                                    :class="selectedStep4Indices.includes(index) ? 'bg-indigo-50/40' : ''"
                                >
                                    <td class="py-3 px-3 text-center" @click.stop>
                                        <input type="checkbox" :checked="selectedStep4Indices.includes(index)" @change="toggleStep4Select(index)" class="w-4 h-4 rounded border-slate-300 text-indigo-600 cursor-pointer">
                                    </td>
                                    <td class="py-3 px-3 text-center text-slate-400 font-bold" x-text="index + 1"></td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800 text-sm flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full" :class="(assign.petugas?.tipe || 'organik') === 'mitra' ? 'bg-emerald-500' : 'bg-sky-500'"></span>
                                            <span x-text="assign.petugas?.name || ('Petugas #' + assign.user_id)"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-0.5">
                                            <span class="capitalize" x-text="assign.petugas?.tipe"></span> &bull; ID/NIP: <span class="font-mono text-slate-600 font-semibold" x-text="assign.petugas?.nip_sobat"></span>
                                        </p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="space-y-1">
                                            <p class="font-bold text-slate-700">
                                                <span x-text="assign.target_volume"></span> <span x-text="assign.satuan_volume"></span>
                                            </p>
                                            <div class="flex flex-wrap gap-1">
                                                <template x-for="w in getCleanedWilayah(assign)" :key="w">
                                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200" x-text="w"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <input type="hidden" :name="'assignments[' + index + '][pengawas_id]'" :value="assign.pengawas_id">
                                        <template x-if="assign.pengawas_id && getPengawasById(assign.pengawas_id)">
                                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
                                                <span class="font-bold text-slate-800" x-text="getPengawasById(assign.pengawas_id)?.name"></span>
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                                    :class="getPengawasById(assign.pengawas_id)?.tipe === 'organik' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                                    x-text="getPengawasById(assign.pengawas_id)?.tipe === 'organik' ? 'Organik' : 'Mitra'"
                                                ></span>
                                            </div>
                                        </template>
                                        <span x-show="!assign.pengawas_id || !getPengawasById(assign.pengawas_id)" class="text-[11px] text-slate-400 italic">Belum dialokasikan</span>
                                    </td>
                                    <td class="py-3 px-4 text-right" @click.stop>
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="openPengawasDialog([index])"
                                                class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-[11px] font-bold transition cursor-pointer"
                                            >
                                                Alokasi
                                            </button>
                                            <button
                                                type="button"
                                                x-show="assign.pengawas_id"
                                                @click="assign.pengawas_id = ''"
                                                class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 cursor-pointer"
                                                title="Kosongkan pengawas"
                                            >
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- DIALOG ALOKASI PENGAWAS (AUTOCOMPLETE) -->
                <div x-show="pengawasDialogOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
                    <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 space-y-5 shadow-2xl border border-slate-100">
                        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                            <div>
                                <span class="inline-block px-3 py-1 text-[10px] font-bold rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100">Alokasi Pengawas</span>
                                <h3 class="text-base font-bold text-slate-800 mt-1">Pilih Pengawas (Autocomplete)</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Untuk <strong x-text="pengawasDialogTargetIndices.length"></strong> petugas terpilih.
                                </p>
                            </div>
                            <button type="button" @click="pengawasDialogOpen = false" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 cursor-pointer">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="relative">
                                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-3 pointer-events-none"></i>
                                <input
                                    type="text"
                                    x-model="pengawasDialogSearch"
                                    placeholder="Ketik nama pengawas (Organik / Mitra)..."
                                    class="w-full border border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-200"
                                >
                            </div>

                            <div class="max-h-64 overflow-y-auto border border-slate-200/80 rounded-2xl divide-y divide-slate-100">
                                <template x-for="pml in filterPengawas(pengawasDialogSearch)" :key="pml.id">
                                    <button
                                        type="button"
                                        @click="pengawasDialogSelectedId = pml.id"
                                        :class="String(pengawasDialogSelectedId) === String(pml.id) ? 'bg-indigo-50/80' : 'hover:bg-slate-50'"
                                        class="w-full px-4 py-2.5 text-left flex items-center justify-between gap-2 transition cursor-pointer"
                                    >
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-800 truncate" x-text="pml.name"></p>
                                            <p class="text-[10px] text-slate-400 truncate" x-text="'Kec. ' + pml.kecamatan_nama"></p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                                :class="pml.tipe === 'organik' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                                x-text="pml.tipe === 'organik' ? 'Organik' : 'Mitra'"
                                            ></span>
                                            <span x-show="String(pengawasDialogSelectedId) === String(pml.id)" class="text-indigo-600 font-bold">&#10003;</span>
                                        </div>
                                    </button>
                                </template>
                                <div x-show="filterPengawas(pengawasDialogSearch).length === 0" class="p-4 text-center text-slate-400 italic">
                                    Pengawas tidak ditemukan.
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="pengawasDialogOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                            <button
                                type="button"
                                @click="applyPengawasDialog()"
                                :disabled="!pengawasDialogSelectedId"
                                class="px-5 py-2 rounded-xl bg-emerald-100 hover:bg-emerald-200 disabled:opacity-50 text-emerald-900 border border-emerald-200 text-xs font-bold transition cursor-pointer"
                            >
                                Terapkan Pengawas
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Navigasi Langkah 4 -->
                <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                    <button type="button" @click="step = 3" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold text-xs">
                        &larr; Kembali ke Wilayah &amp; Beban
                    </button>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="skipPengawas()"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold text-xs"
                        >
                            Lewati &amp; Simpan Tanpa Pengawas
                        </button>
                        <button
                            type="button"
                            @click="proceedToStep5()"
                            class="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer text-xs"
                        >
                            <span>Lanjut ke Langkah 5: Honor &amp; Transport Pengawas</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===================================================================== -->
        <!-- HALAMAN 5: Atur Honor & Transport Khusus Pengawas (Otomatis Buat Tahapan Pengawasan) -->
        <!-- ===================================================================== -->
        <div x-show="step === 5" class="space-y-6">
            <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-2xs space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100">
                    <div>
                        <span class="inline-block px-3 py-1 text-[11px] font-bold rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-100">Langkah 5</span>
                        <h2 class="text-xl font-bold text-slate-800 tracking-tight mt-1">Atur Honor &amp; Transport Pengawas</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Saat disimpan, sistem otomatis menambahkan tahapan baru <strong>"Pengawasan"</strong> berisi daftar pengawas di bawah ini beserta honor &amp; transportnya.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex flex-wrap items-center gap-2 bg-slate-50 p-2.5 rounded-2xl border border-slate-200/80 text-xs">
                            <span class="font-bold text-slate-600 text-[11px]">Set Volume &amp; Satuan Serentak:</span>
                            <input type="number" x-model.number="bulkPengawasVolume" min="1" placeholder="Vol" class="w-16 bg-white border border-slate-200 rounded-lg px-2 py-1 font-bold text-center">
                            <input type="text" x-model="bulkPengawasSatuan" placeholder="Satuan" class="w-24 bg-white border border-slate-200 rounded-lg px-2.5 py-1 font-semibold">
                            <button type="button" @click="applyBulkPengawasVolumeSatuan()" class="px-2.5 py-1 bg-slate-800 text-white font-semibold rounded-lg hover:bg-slate-900 transition cursor-pointer">Terapkan</button>
                        </div>
                        <div x-show="pengawasPembayaran !== 'translok'" class="flex flex-wrap items-center gap-2 bg-slate-50 p-2.5 rounded-2xl border border-slate-200/80 text-xs">
                            <span class="font-bold text-slate-600 text-[11px]">Set Honor Pengawas Serentak:</span>
                            <input type="number" x-model.number="bulkPengawasHonor" placeholder="Rp" class="w-28 bg-white border border-slate-200 rounded-lg px-2.5 py-1 font-bold">
                            <button type="button" @click="applyBulkPengawasHonor()" class="px-2.5 py-1 bg-slate-800 text-white font-semibold rounded-lg hover:bg-slate-900 transition cursor-pointer">Terapkan</button>
                        </div>
                    </div>
                </div>

                <!-- PERTANYAAN METODE PEMBAYARAN PENGAWAS (HONOR / TRANSLOK / KEDUANYA) -->
                <div x-show="pengawasAssignments.length > 0" class="p-4 sm:p-5 rounded-2xl bg-amber-50/35 border border-amber-200/70 space-y-3 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider">Metode Pembayaran Pengawas</span>
                        <h4 class="text-xs font-bold text-slate-800 mt-0.5">Pengawas dibayarkan menggunakan Honor, Translok, atau Keduanya?</h4>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <button type="button" @click="setPengawasPembayaran('honor')"
                            :class="pengawasPembayaran === 'honor' ? 'bg-emerald-50 border-emerald-400 ring-2 ring-emerald-100 text-emerald-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3 rounded-xl border text-left transition cursor-pointer">
                            <p class="font-bold">Honor Saja</p>
                            <p class="text-[11px] opacity-75">Hanya honor pengawasan</p>
                        </button>
                        <button type="button" @click="setPengawasPembayaran('translok')"
                            :class="pengawasPembayaran === 'translok' ? 'bg-amber-50 border-amber-400 ring-2 ring-amber-100 text-amber-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3 rounded-xl border text-left transition cursor-pointer">
                            <p class="font-bold">Translok Saja</p>
                            <p class="text-[11px] opacity-75">Hanya transportasi pengawasan (honor Rp 0)</p>
                        </button>
                        <button type="button" @click="setPengawasPembayaran('keduanya')"
                            :class="pengawasPembayaran === 'keduanya' ? 'bg-sky-50 border-sky-400 ring-2 ring-sky-100 text-sky-900' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50'"
                            class="p-3 rounded-xl border text-left transition cursor-pointer">
                            <p class="font-bold">Keduanya (Honor &amp; Translok)</p>
                            <p class="text-[11px] opacity-75">Honor &amp; transportasi pengawasan</p>
                        </button>
                    </div>
                </div>

                <!-- Jika tidak ada pengawas yang dipilih -->
                <div x-show="pengawasAssignments.length === 0" class="p-8 rounded-2xl bg-slate-50 border border-slate-200 text-center space-y-2">
                    <p class="text-sm font-bold text-slate-700">Belum ada pengawas yang dipilih pada Langkah 4</p>
                    <p class="text-xs text-slate-400">Silakan kembali ke Langkah 4 untuk memilih pengawas, atau klik Simpan untuk mendistribusikan petugas pendata saja.</p>
                </div>

                <!-- TOOLBAR ALOKASI TANGGAL TRANSLOK PENGAWAS (SERENTAK / PER INDIVIDU) -->
                <div x-show="pengawasAssignments.length > 0 && pengawasPembayaran !== 'honor'"
                     x-transition
                     class="p-3.5 sm:p-4 rounded-2xl bg-amber-50/60 border border-amber-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer select-none">
                            <input type="checkbox"
                                   :checked="isAllPmlTranslokSelected()"
                                   @change="toggleSelectAllPmlTranslok()"
                                   class="w-4 h-4 rounded border-amber-300 text-amber-600 focus:ring-amber-300 cursor-pointer">
                            <span>Pilih Semua Pengawas</span>
                        </label>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white text-amber-800 border border-amber-200"
                              x-text="selectedPmlTranslokUserIds.length + ' pengawas dicentang'"></span>
                    </div>
                    <button type="button"
                            @click="openPmlTranslokModalFor(selectedPmlTranslokUserIds)"
                            :disabled="selectedPmlTranslokUserIds.length === 0"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 text-xs font-bold rounded-xl transition shadow-2xs"
                            :class="selectedPmlTranslokUserIds.length > 0
                                ? 'bg-amber-500 hover:bg-amber-600 text-white cursor-pointer'
                                : 'bg-slate-200 text-slate-400 cursor-not-allowed'">
                        <i data-lucide="calendar-check" class="w-3.5 h-3.5"></i>
                        <span>Alokasikan Tanggal Translok Pengawas (<span x-text="selectedPmlTranslokUserIds.length"></span>)</span>
                    </button>
                </div>

                <!-- Daftar Card Pengawas -->
                <div class="space-y-4">
                    <template x-for="(pmlAssign, pIdx) in pengawasAssignments" :key="pmlAssign.user_id">
                        <div class="p-5 rounded-2xl border space-y-4 shadow-2xs"
                             :class="hasCardError(pmlAssign.name, pIdx, true)
                                ? 'bg-rose-50/75 border-rose-500 ring-2 ring-rose-300'
                                : 'border-indigo-200/80 bg-indigo-50/25'">
                            <div x-show="hasCardError(pmlAssign.name, pIdx, true)" x-cloak
                                 class="p-2.5 rounded-xl bg-rose-100 border border-rose-300 text-rose-800 text-[11px] font-semibold flex items-start gap-2">
                                <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold shrink-0">ERROR</span>
                                <span x-text="getCardErrorText(pmlAssign.name, pIdx, true)"></span>
                            </div>
                            <input type="hidden" :name="'pengawas_assignments[' + pIdx + '][user_id]'" :value="pmlAssign.user_id">
                            <input type="hidden" :name="'pengawas_assignments[' + pIdx + '][kecamatan_id]'" :value="pmlAssign.kecamatan_id">
                            <input type="hidden" :name="'pengawas_assignments[' + pIdx + '][wilayah_tugas]'" :value="(pmlAssign.selected_wilayahs || []).join(', ')">

                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-indigo-100/70">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox"
                                               x-show="pengawasPembayaran !== 'honor'"
                                               :value="String(pmlAssign.user_id)"
                                               x-model="selectedPmlTranslokUserIds"
                                               title="Centang untuk alokasi tanggal translok pengawas"
                                               class="w-4 h-4 rounded border-slate-300 text-amber-600 focus:ring-amber-300 cursor-pointer">
                                        <span class="w-2.5 h-2.5 rounded-full" :class="pmlAssign.tipe === 'mitra' ? 'bg-sky-500' : 'bg-emerald-500'"></span>
                                        <h3 class="text-base font-bold text-slate-800" x-text="pmlAssign.name"></h3>
                                        <span class="text-[10px] px-2 py-0.5 rounded-md font-bold capitalize"
                                              :class="pmlAssign.tipe === 'mitra' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                                              x-text="pmlAssign.tipe"></span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Mengawasi <strong class="text-indigo-700" x-text="pmlAssign.supervised_count"></strong> petugas:
                                        <span class="font-medium text-slate-700" x-text="pmlAssign.supervised_names"></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button"
                                        x-show="pengawasPembayaran !== 'honor'"
                                        @click="openPmlTranslokModalFor([pmlAssign.user_id])"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[11px] font-semibold bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200/80 rounded-xl transition cursor-pointer">
                                        <i data-lucide="calendar" class="w-3 h-3"></i>
                                        <span>Atur Tgl Translok</span>
                                    </button>
                                    <div class="text-right">
                                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Total Honor Pengawasan</span>
                                        <span class="text-sm font-extrabold text-emerald-700">
                                            Rp <span x-text="new Intl.NumberFormat('id-ID').format((pmlAssign.target_volume || 0) * (pmlAssign.honor_per_satuan || 0))"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Pilihan Alokasi Wilayah Pengawasan (Hanya dari Wilayah Pendata yang Diawasi) -->
                            <div class="p-3 rounded-xl bg-white/90 border border-indigo-100 space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-700">Alokasi Wilayah Pengawasan (Dari Wilayah Pendata):</span>
                                    <span class="text-[10px] text-slate-400" x-text="(pmlAssign.selected_wilayahs || []).length + ' / ' + (pmlAssign.available_wilayahs || []).length + ' dipilih'"></span>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="w in (pmlAssign.available_wilayahs || [])" :key="w">
                                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold cursor-pointer transition"
                                               :class="(pmlAssign.selected_wilayahs || []).includes(w) ? 'bg-indigo-50 border-indigo-300 text-indigo-800' : 'bg-slate-50 border-slate-200 text-slate-500'">
                                            <input type="checkbox" :value="w" x-model="pmlAssign.selected_wilayahs" class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600">
                                            <span x-text="w"></span>
                                        </label>
                                    </template>
                                    <span x-show="(pmlAssign.available_wilayahs || []).length === 0" class="text-[11px] text-slate-400 italic">Pendata belum memiliki alokasi wilayah.</span>
                                </div>
                            </div>

                            <!-- Input Volume, Satuan, Jam, Honor, Deadline Pengawas -->
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Target Volume</label>
                                    <input type="number" :name="'pengawas_assignments[' + pIdx + '][target_volume]'" x-model.number="pmlAssign.target_volume" min="1" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Satuan</label>
                                    <input type="text" :name="'pengawas_assignments[' + pIdx + '][satuan_volume]'" x-model="pmlAssign.satuan_volume" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Jam / Satuan</label>
                                    <input type="number" step="any" :name="'pengawas_assignments[' + pIdx + '][estimasi_jam_per_satuan]'" x-model.number="pmlAssign.estimasi_jam_per_satuan" min="0.0001" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Honor / Satuan (Rp)</label>
                                    <input type="number" :name="'pengawas_assignments[' + pIdx + '][honor_per_satuan]'"
                                           x-model.number="pmlAssign.honor_per_satuan"
                                           :readonly="pengawasPembayaran === 'translok'"
                                           min="0"
                                           :class="pengawasPembayaran === 'translok' ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white font-bold text-emerald-700'"
                                           class="w-full border border-slate-200 rounded-xl px-3 py-2">
                                    <span x-show="pengawasPembayaran === 'translok'" class="block text-[10px] text-amber-600 mt-0.5">Otomatis Rp 0 (Translok Saja)</span>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Deadline</label>
                                    <input type="date" :name="'pengawas_assignments[' + pIdx + '][deadline_tugas]'" x-model="pmlAssign.deadline_tugas" class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white">
                                </div>
                            </div>

                            <!-- Opsi Translok Pengawas (Sama dengan PPL: Dalam/Luar Kab, Jumlah Hari, Fix / Matriks) -->
                            <div x-show="pengawasPembayaran !== 'honor'"
                                 class="p-4 rounded-2xl border text-xs space-y-3" :class="pmlAssign.dapat_transport ? 'bg-amber-50/50 border-amber-200/80' : 'bg-white border-slate-200/80'">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-2.5 font-semibold text-slate-700 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :name="'pengawas_assignments[' + pIdx + '][dapat_transport]'"
                                            value="1"
                                            x-model="pmlAssign.dapat_transport"
                                            @change="if(pmlAssign.dapat_transport) recalculateTransport(pmlAssign)"
                                            class="w-4 h-4 rounded border-slate-300 text-slate-800"
                                        >
                                        <span>Alokasikan Translok Pengawas</span>
                                    </label>
                                    <button
                                        type="button"
                                        x-show="pmlAssign.tipe === 'mitra'"
                                        @click="autoHitungTranslokMitra(pmlAssign, true)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-bold transition cursor-pointer"
                                        title="Hitung otomatis translok mitra jika wilayah pengawasan > 1 kecamatan berbeda"
                                    >
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                        <span>Hitung Translok Otomatis Beda Kecamatan</span>
                                    </button>
                                </div>
                                <div x-show="pmlAssign.mitra_translok_note" class="text-[11px] text-emerald-700 bg-emerald-50/80 border border-emerald-200/70 rounded-xl px-3 py-1.5" x-text="pmlAssign.mitra_translok_note"></div>

                                <div x-show="pmlAssign.dapat_transport" class="space-y-4 pt-2 border-t border-amber-200/50">
                                    <!-- Perjalanan Dinas ke mana? -->
                                    <div class="space-y-2">
                                        <label class="block font-bold text-slate-800">Perjalanan Dinas ke mana?</label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <label
                                                @click="setJenisPerjalanan(pmlAssign, 'dalam_kab')"
                                                class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                                :class="pmlAssign.jenis_perjalanan === 'dalam_kab' ? 'bg-white border-indigo-500 ring-1 ring-indigo-200 shadow-2xs' : 'bg-white/60 border-slate-200 hover:bg-white'"
                                            >
                                                <input type="radio" :name="'pengawas_assignments[' + pIdx + '][jenis_perjalanan]'" value="dalam_kab" x-model="pmlAssign.jenis_perjalanan" class="text-indigo-600">
                                                <div>
                                                    <span class="font-bold text-slate-800 block">Dalam Kabupaten Wonosobo</span>
                                                    <span class="text-[10px] text-slate-400">Asal default: Kec. Wonosobo (Maks Rp {{ number_format($maksDalamKab, 0, ',', '.') }}/hr)</span>
                                                </div>
                                            </label>
                                            <label
                                                @click="setJenisPerjalanan(pmlAssign, 'luar_kab')"
                                                class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                                :class="pmlAssign.jenis_perjalanan === 'luar_kab' ? 'bg-white border-indigo-500 ring-1 ring-indigo-200 shadow-2xs' : 'bg-white/60 border-slate-200 hover:bg-white'"
                                            >
                                                <input type="radio" :name="'pengawas_assignments[' + pIdx + '][jenis_perjalanan]'" value="luar_kab" x-model="pmlAssign.jenis_perjalanan" class="text-indigo-600">
                                                <div>
                                                    <span class="font-bold text-slate-800 block">Luar Kabupaten</span>
                                                    <span class="text-[10px] text-slate-400">Asal default: Kab. Wonosobo (Tarif Rp {{ number_format($tarifLuarKab, 0, ',', '.') }}/hr)</span>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Jumlah Hari Translok & Mode Honor (Fix vs Matriks) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                                        <div>
                                            <label class="block font-semibold text-slate-700 mb-1">Jumlah Hari Translok</label>
                                            <input
                                                type="number"
                                                :name="'pengawas_assignments[' + pIdx + '][jumlah_hari_transport]'"
                                                x-model.number="pmlAssign.jumlah_hari_transport"
                                                @input="syncTransportDays(pmlAssign)"
                                                min="0"
                                                class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-400"
                                            >
                                        </div>
                                        <div x-show="(pmlAssign.jumlah_hari_transport || 0) > 0">
                                            <label class="block font-semibold text-slate-700 mb-1">Honor Translok</label>
                                            <div class="grid grid-cols-2 gap-2">
                                                <label
                                                    @click="pmlAssign.mode_tarif = 'matriks'; recalculateTransport(pmlAssign)"
                                                    class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border cursor-pointer font-semibold transition"
                                                    :class="(pmlAssign.mode_tarif || 'matriks') === 'matriks' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                                >
                                                    <input type="radio" value="matriks" x-model="pmlAssign.mode_tarif" class="hidden">
                                                    <span>Pakai Matriks</span>
                                                </label>
                                                <label
                                                    @click="pmlAssign.mode_tarif = 'fix'; syncTransportDays(pmlAssign)"
                                                    class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border cursor-pointer font-semibold transition"
                                                    :class="pmlAssign.mode_tarif === 'fix' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                                >
                                                    <input type="radio" value="fix" x-model="pmlAssign.mode_tarif" class="hidden">
                                                    <span>Fix (Nominal Tetap)</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- MODE FIX: Nominal + Set Wilayah & Tanggal per Hari (boleh NULL) -->
                                    <div x-show="(pmlAssign.jumlah_hari_transport || 0) > 0 && pmlAssign.mode_tarif === 'fix'" class="space-y-3 p-3.5 rounded-xl bg-white/95 border border-slate-200/80">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">Nominal Translok Fix per Hari (Rp)</label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    :name="'pengawas_assignments[' + pIdx + '][nominal_transport]'"
                                                    x-model.number="pmlAssign.nominal_transport"
                                                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white font-bold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400"
                                                >
                                            </div>
                                            <div class="flex items-end">
                                                <p class="text-[11px] text-amber-700 bg-amber-50/80 border border-amber-200/70 rounded-xl px-3 py-2 w-full">
                                                    Wilayah tujuan dan tanggal per hari <strong>boleh dikosongkan</strong> (nanti diisi oleh pengawas di Tugas Saya).
                                                </p>
                                            </div>
                                        </div>

                                        <div class="space-y-2 pt-2 border-t border-slate-100">
                                            <template x-for="(day, dIdx) in (pmlAssign.transport_days || [])" :key="dIdx">
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center bg-slate-50/70 p-2.5 rounded-xl border border-slate-200/60">
                                                    <div class="sm:col-span-2 font-bold text-slate-600 text-[11px]" x-text="'Hari ke-' + (dIdx + 1)"></div>
                                                    <div class="sm:col-span-6">
                                                        <template x-if="pmlAssign.jenis_perjalanan === 'dalam_kab'">
                                                            <select x-model="day.kecamatan_id" class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-xs focus:outline-none">
                                                                <option value="">-- Wilayah Tujuan (Opsional / Diisi Pengawas) --</option>
                                                                @foreach($kecamatans as $kec)
                                                                    <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                                                @endforeach
                                                            </select>
                                                        </template>
                                                        <template x-if="pmlAssign.jenis_perjalanan === 'luar_kab'">
                                                            <input type="text" x-model="day.tujuan_luar_kab"
                                                                   placeholder="Tujuan Kab/Kota (Opsional / Diisi Pengawas)"
                                                                   class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white text-xs focus:outline-none">
                                                        </template>
                                                    </div>
                                                    <div class="sm:col-span-4">
                                                        <input type="text" readonly
                                                               x-model="day.tgl_tugas"
                                                               x-init="initSingleDayCalendar($el, day)"
                                                               placeholder="Tanggal (Opsional)"
                                                               class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 bg-white hover:bg-sky-50/50 text-xs cursor-pointer focus:outline-none">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- MODE MATRIKS -->
                                    <div x-show="(pmlAssign.jumlah_hari_transport || 0) > 0 && (pmlAssign.mode_tarif || 'matriks') === 'matriks'" class="space-y-3">
                                        <div x-show="pmlAssign.jenis_perjalanan === 'dalam_kab'" class="p-3 rounded-xl bg-white/90 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kecamatan Asal</label>
                                                <select x-model="pmlAssign.asal_kec_id"
                                                    @change="pmlAssign.asal_perjalanan = 'Kec. ' + (kecamatanNamesMap[pmlAssign.asal_kec_id] || 'Wonosobo'); recalculateTransport(pmlAssign)"
                                                    class="w-full border border-slate-200 rounded-xl px-3 py-1.5 bg-slate-50/70 font-semibold">
                                                    @foreach($kecamatans as $kec)
                                                        <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" :name="'pengawas_assignments[' + pIdx + '][asal_perjalanan]'" :value="pmlAssign.asal_perjalanan">
                                            </div>
                                            <div>
                                                <div class="flex items-center justify-between mb-1">
                                                    <label class="text-[11px] font-semibold text-slate-600">Kecamatan Tujuan (Opsional)</label>
                                                    <button type="button" @click="addRuteTujuan(pmlAssign)" class="text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-md cursor-pointer">+ Rute</button>
                                                </div>
                                                <div class="space-y-1.5">
                                                    <template x-for="(tujuanId, rIdx) in pmlAssign.rute_tujuan_ids" :key="rIdx">
                                                        <div class="flex items-center gap-1.5">
                                                            <select :name="'pengawas_assignments[' + pIdx + '][rute_transport][]'"
                                                                x-model="pmlAssign.rute_tujuan_ids[rIdx]"
                                                                @change="recalculateTransport(pmlAssign)"
                                                                class="flex-1 border border-slate-200 rounded-xl px-2.5 py-1.5 bg-white font-semibold">
                                                                <option value="">- Pilih Kec. Tujuan (Opsional) -</option>
                                                                @foreach($kecamatans as $kec)
                                                                    <option value="{{ $kec->id }}">Kec. {{ $kec->nama }}</option>
                                                                @endforeach
                                                            </select>
                                                            <button type="button" @click="removeRuteTujuan(pmlAssign, rIdx)" x-show="pmlAssign.rute_tujuan_ids.length > 1" class="p-1 text-slate-400 hover:text-rose-600 cursor-pointer">
                                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Per-Hari Matriks Otomatis (PML Mitra Beda Kecamatan) -->
                                        <div x-show="pmlAssign.use_per_day_matrix && Array.isArray(pmlAssign.transport_days) && pmlAssign.transport_days.length > 0" class="p-3 rounded-xl bg-indigo-50/40 border border-indigo-100 space-y-1.5">
                                            <div class="text-[11px] font-bold text-indigo-700">Rincian Translok Matriks per Hari (1 Hari per Kecamatan Tujuan):</div>
                                            <template x-for="(day, dIdx) in (pmlAssign.transport_days || [])" :key="dIdx">
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white/90 px-3 py-2 rounded-xl border border-indigo-100 text-[11px]">
                                                    <div class="sm:col-span-2 font-bold text-indigo-800" x-text="'Hari ke-' + (dIdx + 1)"></div>
                                                    <div class="sm:col-span-5 font-semibold text-slate-700" x-text="(kecamatanNamesMap[pmlAssign.asal_kec_id] || 'Asal') + ' → ' + (kecamatanNamesMap[day.kecamatan_id] || 'Tujuan')"></div>
                                                    <div class="sm:col-span-2 font-bold text-emerald-700" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(day.nominal || 0)"></div>
                                                    <div class="sm:col-span-3">
                                                        <input type="text" readonly
                                                               x-model="day.tgl_tugas"
                                                               x-init="initSingleDayCalendar($el, day)"
                                                               placeholder="Tanggal (Opsional)"
                                                               class="w-full border border-slate-200 rounded-lg px-2 py-1 bg-white hover:bg-sky-50/50 text-[11px] cursor-pointer focus:outline-none">
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <div x-show="pmlAssign.jenis_perjalanan === 'luar_kab'" class="p-3 rounded-xl bg-white/90 border border-indigo-100 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Asal</label>
                                                <input type="text" :name="'pengawas_assignments[' + pIdx + '][asal_perjalanan]'" x-model="pmlAssign.asal_perjalanan" class="w-full border border-slate-200 rounded-xl px-3 py-1.5 bg-slate-50/70">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tujuan Luar Kab (Opsional)</label>
                                                <input type="text" :name="'pengawas_assignments[' + pIdx + '][tujuan_luar_kab]'" x-model="pmlAssign.tujuan_luar_kab" placeholder="Misal: BPS Prov. Jateng" class="w-full border border-slate-200 rounded-xl px-3 py-1.5 bg-white">
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">
                                                    Tanggal Tugas Translok <span class="text-[10px] font-normal text-slate-400">(Pilih di Kalender)</span>
                                                </label>
                                                <input type="text"
                                                    readonly
                                                    :name="'pengawas_assignments[' + pIdx + '][tgl_tugas_transport]'"
                                                    x-model="pmlAssign.tgl_tugas_transport"
                                                    x-init="initMultiDateCalendar($el, pmlAssign)"
                                                    placeholder="Klik untuk pilih tanggal di kalender (opsional)"
                                                    class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-slate-50/70 hover:bg-sky-50/50 cursor-pointer focus:outline-none focus:ring-1 focus:ring-sky-400">
                                            </div>
                                            <div>
                                                <label class="block font-semibold text-slate-700 mb-1">Nominal per Hari (Rp)</label>
                                                <input type="number"
                                                    :name="'pengawas_assignments[' + pIdx + '][nominal_transport]'"
                                                    x-model.number="pmlAssign.nominal_transport"
                                                    min="0"
                                                    class="w-full border border-slate-200 rounded-xl px-3 py-2 bg-white font-bold text-slate-800 focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Navigasi Langkah 5 -->
                <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                    <button type="button" @click="step = 4" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition cursor-pointer font-semibold text-xs">
                        &larr; Kembali ke Pilih Pengawas
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-slate-800 text-white font-semibold hover:bg-slate-900 transition shadow-2xs cursor-pointer text-xs"
                    >
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan &amp; Buat Tahapan Pengawasan (<span x-text="assignments.length"></span> Petugas, <span x-text="pengawasAssignments.length"></span> Pengawas)</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- MODAL ALOKASI TANGGAL TRANSLOK & WILAYAH OTOMATIS -->
    <div x-show="openTranslokDateModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xl w-full max-w-lg overflow-hidden" x-transition>
            <div class="px-6 py-4 bg-gradient-to-r from-amber-50/80 via-sky-50/70 to-emerald-50/60 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-white text-amber-600 border border-amber-200/80 shadow-2xs flex items-center justify-center">
                        <i data-lucide="calendar-check" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Alokasikan Tanggal Translok</h3>
                        <p class="text-[11px] text-slate-500">
                            Diterapkan untuk <strong class="text-amber-700" x-text="selectedTranslokUserIds.length"></strong> petugas terpilih
                        </p>
                    </div>
                </div>
                <button type="button" @click="openTranslokDateModal = false"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white/80 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-6 space-y-5 text-xs max-h-[70vh] overflow-y-auto">
                <!-- Pembantu Rentang Tanggal Cepat -->
                <div class="p-3.5 rounded-2xl bg-sky-50/60 border border-sky-200/70 space-y-2.5">
                    <p class="font-bold text-sky-900 text-[11px] uppercase tracking-wider">Isi Cepat dari Rentang Tanggal (Opsional)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                            <input type="date" x-model="translokModal.rangeStart" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                            <input type="date" x-model="translokModal.rangeEnd" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <button type="button" @click="fillTranslokRange()"
                                class="w-full px-3 py-2 text-xs font-bold bg-sky-600 hover:bg-sky-700 text-white rounded-xl transition cursor-pointer">
                                Buat Rentang
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Daftar Tanggal Translok -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-800">Daftar Tanggal Tugas Translok</label>
                        <button type="button" @click="translokModal.dates.push('')"
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200/70 rounded-lg transition cursor-pointer">
                            <i data-lucide="plus" class="w-3 h-3"></i>
                            <span>Tambah Tanggal</span>
                        </button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(dt, dIdx) in translokModal.dates" :key="dIdx">
                            <div class="flex items-center gap-2">
                                <span class="w-6 text-center font-bold text-slate-400" x-text="(dIdx + 1) + '.'"></span>
                                <input type="date" x-model="translokModal.dates[dIdx]"
                                    class="flex-1 border border-slate-200 rounded-xl px-3.5 py-2 bg-slate-50/70 focus:bg-white focus:outline-none">
                                <button type="button"
                                    @click="translokModal.dates.splice(dIdx, 1)"
                                    x-show="translokModal.dates.length > 1"
                                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition cursor-pointer">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Opsi Wilayah Kerja Otomatis -->
                <div class="p-4 rounded-2xl border transition"
                     :class="translokModal.autoWilayah ? 'bg-emerald-50/60 border-emerald-200/80' : 'bg-slate-50/70 border-slate-200/80'">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" x-model="translokModal.autoWilayah"
                               class="mt-0.5 w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-300">
                        <div class="space-y-1">
                            <span class="font-bold text-slate-800 block">
                                Gunakan wilayah kerja yang sudah dialokasikan di awal secara otomatis sebagai tujuan translok
                            </span>
                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                <span x-show="translokModal.autoWilayah">
                                    Aktif: Rute tujuan translok &amp; tarif otomatis diisi mengikuti kecamatan wilayah kerja / domisili masing-masing petugas.
                                </span>
                                <span x-show="!translokModal.autoWilayah">
                                    Nonaktif: Hanya tanggal &amp; jumlah hari translok yang diisi (rute tujuan tidak diubah).
                                </span>
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="openTranslokDateModal = false"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="applyTranslokModal()"
                    class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-slate-800 hover:bg-slate-900 rounded-xl shadow-xs transition cursor-pointer">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Terapkan (<span x-text="selectedTranslokUserIds.length"></span> Petugas)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PILIH KECAMATAN ASAL TRANSLOK MITRA (SAAT SERI & TIDAK SESUAI DOMISILI) -->
    <div x-show="mitraOriginModal.open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xl w-full max-w-md overflow-hidden" x-transition>
            <div class="px-6 py-4 bg-gradient-to-r from-emerald-50/80 via-sky-50/70 to-indigo-50/60 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-white text-emerald-600 border border-emerald-200/80 shadow-2xs flex items-center justify-center">
                        <i data-lucide="map-pin" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Pilih Kecamatan Asal Translok</h3>
                        <p class="text-[11px] text-slate-500" x-text="mitraOriginModal.petugasName"></p>
                    </div>
                </div>
                <button type="button" @click="mitraOriginModal.open = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-white/70 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-3 text-xs">
                <p class="text-slate-600 leading-relaxed">
                    Jumlah wilayah tugas antar kecamatan seimbang (tidak ada kecamatan dominan) dan tidak ada yang sama dengan alamat domisili mitra. Silakan pilih <strong>Kecamatan Asal</strong>:
                </p>
                <div class="space-y-2">
                    <template x-for="kId in mitraOriginModal.allUniqueKecIds" :key="kId">
                        <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition"
                               :class="String(mitraOriginModal.selectedAsalId) === String(kId) ? 'bg-emerald-50/70 border-emerald-400 ring-1 ring-emerald-200' : 'bg-white border-slate-200 hover:bg-slate-50'">
                            <span class="flex items-center gap-2.5 font-semibold text-slate-800">
                                <input type="radio" :value="String(kId)" x-model="mitraOriginModal.selectedAsalId" class="text-emerald-600 focus:ring-emerald-500">
                                <span x-text="'Kec. ' + (kecamatanNamesMap[kId] || kId)"></span>
                            </span>
                            <span class="text-[11px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full"
                                  x-text="(mitraOriginModal.countsMap[kId] || 0) + ' wilayah'"></span>
                        </label>
                    </template>
                </div>
            </div>
            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" @click="mitraOriginModal.open = false"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="confirmMitraOriginChoice()"
                    class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition cursor-pointer">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Hitung Translok</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL ALOKASI TANGGAL & WILAYAH TRANSLOK PENGAWAS -->
    <div x-show="openPmlTranslokModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xl w-full max-w-lg overflow-hidden" x-transition>
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/80 via-amber-50/70 to-emerald-50/60 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-white text-indigo-600 border border-indigo-200/80 shadow-2xs flex items-center justify-center">
                        <i data-lucide="calendar-check" class="w-5 h-5"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Alokasikan Tanggal Translok Pengawas</h3>
                        <p class="text-[11px] text-slate-500">
                            Diterapkan untuk <strong class="text-indigo-700" x-text="selectedPmlTranslokUserIds.length"></strong> pengawas terpilih
                        </p>
                    </div>
                </div>
                <button type="button" @click="openPmlTranslokModal = false"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-white/80 transition cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-6 space-y-5 text-xs max-h-[70vh] overflow-y-auto">
                <!-- Isi Cepat Rentang Tanggal -->
                <div class="p-3.5 rounded-2xl bg-sky-50/60 border border-sky-200/70 space-y-2.5">
                    <p class="font-bold text-sky-900 text-[11px] uppercase tracking-wider">Isi Cepat dari Rentang Tanggal (Opsional)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                            <input type="date" x-model="pmlTranslokModal.rangeStart" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                            <input type="date" x-model="pmlTranslokModal.rangeEnd" class="w-full border border-slate-200 rounded-xl px-2.5 py-2 bg-white text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <button type="button" @click="fillPmlTranslokRange()"
                                class="w-full px-3 py-2 text-xs font-bold bg-sky-600 hover:bg-sky-700 text-white rounded-xl transition cursor-pointer">
                                Buat Rentang
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Daftar Tanggal Translok Pengawas -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="font-bold text-slate-800">Daftar Tanggal Tugas Pengawas</label>
                        <button type="button" @click="pmlTranslokModal.dates.push('')"
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200/70 rounded-lg transition cursor-pointer">
                            <i data-lucide="plus" class="w-3 h-3"></i>
                            <span>Tambah Tanggal</span>
                        </button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(dt, dIdx) in pmlTranslokModal.dates" :key="dIdx">
                            <div class="flex items-center gap-2">
                                <span class="w-6 text-center font-bold text-slate-400" x-text="(dIdx + 1) + '.'"></span>
                                <input type="date" x-model="pmlTranslokModal.dates[dIdx]"
                                    class="flex-1 border border-slate-200 rounded-xl px-3.5 py-2 bg-slate-50/70 focus:bg-white focus:outline-none">
                                <button type="button"
                                    @click="pmlTranslokModal.dates.splice(dIdx, 1)"
                                    x-show="pmlTranslokModal.dates.length > 1"
                                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition cursor-pointer">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 3 Opsi Alokasi Wilayah Lokasi Pengawas -->
                <div class="space-y-2">
                    <label class="font-bold text-slate-800 block">Opsi Alokasi Wilayah Lokasi Translok Pengawas</label>
                    <div class="space-y-2">
                        <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition"
                               :class="pmlTranslokModal.wilayahMode === 'serentak' ? 'bg-emerald-50/70 border-emerald-300' : 'bg-slate-50/60 border-slate-200'">
                            <input type="radio" value="serentak" x-model="pmlTranslokModal.wilayahMode" class="mt-0.5 text-emerald-600">
                            <div>
                                <span class="font-bold text-slate-800 block">Serentak Otomatis dari Wilayah Pengawasan</span>
                                <span class="text-[11px] text-slate-500">Rute tujuan otomatis diambil dari kecamatan wilayah pendata yang diawasi.</span>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition"
                               :class="pmlTranslokModal.wilayahMode === 'manual' ? 'bg-indigo-50/70 border-indigo-300' : 'bg-slate-50/60 border-slate-200'">
                            <input type="radio" value="manual" x-model="pmlTranslokModal.wilayahMode" class="mt-0.5 text-indigo-600">
                            <div>
                                <span class="font-bold text-slate-800 block">Manual per Individu / per Tanggal</span>
                                <span class="text-[11px] text-slate-500">Buka pilihan rute wilayah langsung pada masing-masing kartu pengawas.</span>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition"
                               :class="pmlTranslokModal.wilayahMode === 'skip' ? 'bg-amber-50/70 border-amber-300' : 'bg-slate-50/60 border-slate-200'">
                            <input type="radio" value="skip" x-model="pmlTranslokModal.wilayahMode" class="mt-0.5 text-amber-600">
                            <div>
                                <span class="font-bold text-slate-800 block">Skip Alokasi Wilayah</span>
                                <span class="text-[11px] text-slate-500">Lokasi tujuan dikosongkan dan akan diisi langsung oleh Pengawas di Tugas Saya.</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" @click="openPmlTranslokModal = false"
                    class="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="applyPmlTranslokModal()"
                    class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-slate-800 hover:bg-slate-900 rounded-xl shadow-xs transition cursor-pointer">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Terapkan (<span x-text="selectedPmlTranslokUserIds.length"></span> Pengawas)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PILIH KANDIDAT PETUGAS / PENGAWAS (KEMIRIPAN >95% ATAU SARAN) -->
    <div x-show="copasCandidateModal.open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-[2px] p-4">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xl w-full max-w-2xl overflow-hidden" x-transition>
            <div class="px-6 py-4 bg-gradient-to-r from-amber-50/80 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-amber-100 text-amber-800">Pilih Profil Petugas</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-0.5">
                        Kandidat untuk "<span x-text="copasCandidateModal.inputName"></span>"
                    </h3>
                </div>
                <button type="button" @click="copasCandidateModal.open = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-5 max-h-[65vh] overflow-y-auto space-y-3 text-xs">
                <div class="sticky top-0 bg-white pb-2 border-b border-slate-100 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-700">Pencarian Autocomplete (Organik &amp; Mitra)</label>
                    <input type="text"
                           x-ref="copasSearchInput"
                           x-model="copasCandidateModal.searchQuery"
                           @input.debounce.250ms="searchCopasCandidates()"
                           placeholder="Ketik nama, email, kecamatan, atau desa..."
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-200">
                    <p x-show="copasCandidateModal.searching" class="text-[10px] text-sky-600 font-semibold">Mencari petugas...</p>
                </div>

                <div x-show="!copasCandidateModal.searching && (!copasCandidateModal.candidates || copasCandidateModal.candidates.length === 0)"
                     class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-center text-slate-500">
                    Ketik nama, email, kecamatan, atau desa pada kotak pencarian di atas untuk menemukan petugas/mitra.
                </div>

                <template x-for="cand in copasCandidateModal.candidates" :key="'cand-' + cand.id">
                    <div class="p-4 rounded-2xl border border-slate-200 hover:border-sky-300 hover:bg-sky-50/30 transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-800 text-sm" x-text="cand.name"></span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase"
                                    :class="cand.tipe === 'mitra' ? 'bg-sky-100 text-sky-800' : 'bg-emerald-100 text-emerald-800'"
                                    x-text="cand.tipe"></span>
                                <span x-show="cand.similarity !== undefined" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700"
                                    x-text="'Kemiripan ' + cand.similarity + '%'"></span>
                            </div>
                            <p class="text-[11px] text-slate-600">
                                Email: <span class="font-mono font-semibold" x-text="cand.email"></span>
                                &bull; Kec: <strong x-text="cand.kecamatan_nama || '-'"></strong>
                                &bull; Desa: <strong x-text="cand.desa_nama || '-'"></strong>
                            </p>
                            <p class="text-[11px] text-slate-400">
                                Tim: <span x-text="cand.tim_kerja_nama || '-'"></span> &bull; NIP: <span x-text="cand.nip || '-'"></span> &bull; SOBAT ID: <span x-text="cand.sobat_id || '-'"></span>
                            </p>
                        </div>
                        <button type="button" @click="selectCopasCandidate(cand)"
                            class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs cursor-pointer shrink-0">
                            Pilih Petugas Ini
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function penugasanWizard() {
    return {
        step: 1,
        metode: 'manual', // 'manual' | 'copas' | 'excel'
        draftStorageKey: 'optima_wizard_draft_{{ $sub->id }}',
        hasServerError: @json((bool) (session('error') || $errors->any())),
        serverErrorMessages: @json(array_values(array_filter(array_merge([session('error')], $errors->all())))),
        copasPasteText: '',
        copasRows: [{ nama_pendata: '', nama_pengawas: '', id_wilayah: '', pendata_check: null, pengawas_check: null, wilayah_check: null }],
        copasMitraTranslok: false,
        copasMitraOriginMap: {},
        copasOrganikDays: {},
        copasMitraSummaries: [],
        copasOrganikSummaries: [],
        copasPmlTranslokPresets: {},
        copasChecking: false,
        copasChecked: false,
        copasCandidateModal: { open: false, rowIdx: 0, field: 'pendata', inputName: '', searchQuery: '', searching: false, candidates: [] },
        levelWilayah: '{{ $sub->level_wilayah ?: "kecamatan" }}',
        adaPengawas: {{ $sub->ada_pengawas ? 'true' : 'false' }},
        petugasList: [],
        selectedPetugasIds: @json(array_values(array_map('intval', $rencanaPetugasIds ?? []))),
        selectedPetugasMap: @json((object) ($rencanaPetugasMap ?? [])), // id => pet object
        searchKeyword: '',
        filterTipe: 'all',
        currentPage: 1,
        perPage: 15,
        totalRecords: 0,
        lastPage: 1,
        isLoading: false,
        bulkVolume: 1,
        bulkPengawasId: '',
        bulkPengawasVolume: 1,
        bulkPengawasSatuan: @js($periode->pokItem?->satuan ?: 'Dokumen'),
        bulkPengawasHonor: {{ (float) ($sub->honor_per_satuan ?: ($periode->pokItem?->harga_satuan ?? 0)) }},
        pengawasCandidatesList: @json($pengawasCandidates),
        pengawasAssignments: [],
        assignments: [],
        selectedTranslokUserIds: [],
        openTranslokDateModal: false,
        translokModal: {
            dates: [''],
            rangeStart: '',
            rangeEnd: '',
            autoWilayah: true,
        },
        selectedPmlTranslokUserIds: [],
        openPmlTranslokModal: false,
        pmlTranslokModal: {
            dates: [''],
            rangeStart: '',
            rangeEnd: '',
            wilayahMode: 'serentak',
        },
        mitraOriginModal: {
            open: false,
            target: null,
            isPml: false,
            petugasName: '',
            tiedKecIds: [],
            selectedAsalId: '',
            allUniqueKecIds: [],
            countsMap: {},
        },
        alokasiMode: 'manual', // 'manual' | 'template'
        wilayahConfirmed: false,
        metodeConfirmed: false,
        pembayaranConfirmed: false,
        metodePembayaran: 'keduanya', // 'honor' | 'translok' | 'keduanya'
        pengawasPembayaran: 'keduanya', // 'honor' | 'translok' | 'keduanya'
        pengawasMode: 'manual', // 'manual' | 'template'
        alokasiImporting: false,
        alokasiImportResult: null,
        alokasiPreviewRows: [],
        alokasiTemplateApplied: false,
        pengawasImporting: false,
        pengawasImportResult: null,
        selectedStep4Indices: [],
        pengawasDialogOpen: false,
        pengawasDialogTargetIndices: [],
        pengawasDialogSearch: '',
        pengawasDialogSelectedId: '',
        pengawasImporting: false,
        pengawasImportResult: null,
        selectedStep4Indices: [],
        pengawasDialogOpen: false,
        pengawasDialogTargetIndices: [],
        pengawasDialogSearch: '',
        pengawasDialogSelectedId: '',

        levelOptions: [
            { id: 'kecamatan', label: 'Kecamatan', desc: 'Wilayah level kecamatan di Wonosobo' },
            { id: 'desa', label: 'Desa / Kel', desc: 'Desa atau kelurahan sasaran' },
            { id: 'sls', label: 'SLS (RT/RW/Dusun)', desc: 'Satuan Lingkungan Setempat' },
            { id: 'sub_sls', label: 'Sub-SLS', desc: 'Pecahan bagian dalam SLS' },
            { id: 'nks', label: 'NKS', desc: 'Nomor Kode Sampel Statistik' },
        ],

        defaultEstimasiJam: {{ (float) ($sub->estimasi_jam_per_satuan ?: 7) }},
        defaultHonorSatuan: {{ (float) ($sub->honor_per_satuan ?: ($periode->pokItem?->harga_satuan ?? 0)) }},
        defaultSatuanVolume: @js($periode->pokItem?->satuan ?: 'Dokumen'),
        defaultDeadline: '{{ $sub->deadline_tahapan?->format('Y-m-d') ?? '' }}',
        kuotaJam: {{ (float) $infoBulan['kuota_jam'] }},
        sbml: {{ (float) $infoBulan['sbml'] }},
        sbmlOrganik: {{ (float) $infoBulan['sbml_organik'] }},
        sbmlMitra: {{ (float) $infoBulan['sbml_mitra'] }},

        transportMatrix: @json($transportMatrix),
        defaultWonosoboId: '{{ $defaultWonosoboId }}',
        maksDalamKab: {{ (float) $maksDalamKab }},
        tarifLuarKab: {{ (float) $tarifLuarKab }},
        kecamatanNamesMap: @json($kecamatans->pluck('nama', 'id')),

        levelWilayahLabel(id) {
            const found = this.levelOptions.find(o => o.id === id);
            return found ? found.label : id;
        },

        setLevelWilayah(lvlId) {
            this.levelWilayah = lvlId;
            this.wilayahConfirmed = true;
        },

        fetchPetugas(page = 1) {
            if (page < 1) page = 1;
            this.isLoading = true;
            const url = '{{ route('penugasan.wizard.petugas_data', $sub) }}?page=' + page 
                + '&per_page=' + this.perPage 
                + '&tipe=' + this.filterTipe 
                + '&search=' + encodeURIComponent(this.searchKeyword)
                + '&selected_ids=' + encodeURIComponent(this.selectedPetugasIds.join(','));

            fetch(url)
                .then(res => res.json())
                .then(res => {
                    this.petugasList = res.data || [];
                    this.currentPage = res.current_page || 1;
                    this.totalRecords = res.recordsTotal || 0;
                    this.lastPage = res.last_page || 1;
                    this.isLoading = false;

                    // Cache petugas yang termuat ke map
                    this.petugasList.forEach(p => {
                        this.selectedPetugasMap[p.id] = p;
                    });
                })
                .catch(() => {
                    this.isLoading = false;
                });
        },

        isAllPageSelected() {
            if (this.petugasList.length === 0) return false;
            return this.petugasList.every(p => this.selectedPetugasIds.some(id => id == p.id));
        },

        toggleSelectAllPage() {
            if (this.isAllPageSelected()) {
                const idsToRemove = new Set(this.petugasList.map(p => Number(p.id)));
                this.selectedPetugasIds = this.selectedPetugasIds.filter(id => !idsToRemove.has(Number(id)));
                this.assignments = this.assignments.filter(a => !idsToRemove.has(Number(a.user_id)));
            } else {
                const current = new Set(this.selectedPetugasIds.map(Number));
                this.petugasList.forEach(p => {
                    current.add(Number(p.id));
                    this.selectedPetugasMap[p.id] = p;
                });
                this.selectedPetugasIds = Array.from(current);
            }
        },

        togglePetugas(pet) {
            const id = Number(pet.id);
            const idx = this.selectedPetugasIds.findIndex(item => Number(item) === id);
            if (idx > -1) {
                this.selectedPetugasIds.splice(idx, 1);
                this.assignments = this.assignments.filter(a => Number(a.user_id) !== id);
            } else {
                this.selectedPetugasIds.push(id);
                this.selectedPetugasMap[id] = pet;
            }
        },

        async proceedToStep3() {
            if (this.selectedPetugasIds.length === 0) return;

            // Jika ada petugas terpilih yang belum ada di local cache map, fetch detailnya
            const missingIds = this.selectedPetugasIds.filter(id => !this.selectedPetugasMap[id]);
            if (missingIds.length > 0) {
                try {
                    const res = await fetch('{{ route('penugasan.wizard.petugas_details', $sub) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ ids: missingIds })
                    });
                    const extraPets = await res.json();
                    extraPets.forEach(p => {
                        this.selectedPetugasMap[p.id] = p;
                    });
                } catch (e) {
                    console.error('Gagal mengambil detail petugas:', e);
                }
            }

            // Bangun assignments hanya untuk petugas yang masih tercentang
            const existingMap = new Map(this.assignments.map(a => [Number(a.user_id), a]));
            const newAssignments = [];

            this.selectedPetugasIds.forEach(rawId => {
                const id = Number(rawId);
                const pet = this.selectedPetugasMap[id];
                if (existingMap.has(id)) {
                    const existing = existingMap.get(id);
                    if (!existing.petugas && pet) {
                        existing.petugas = pet;
                    }
                    if (!existing.wilayah_tugas || existing.wilayah_tugas.length === 0) {
                        existing.wilayah_tugas = [''];
                    }
                    newAssignments.push(existing);
                } else {
                    // Default awal wilayah belum diisi (string kosong '') agar card langsung berstatus BELUM LENGKAP (merah pastel)
                    newAssignments.push({
                        user_id: id,
                        petugas: pet || {
                            id: id,
                            name: 'Petugas #' + id,
                            tipe: 'mitra',
                            nip_sobat: '-',
                            kecamatan_nama: '-',
                            kecamatan_id: '',
                            workload: { total_jam: 0, total_honor: 0 }
                        },
                        pengawas_id: '',
                        kecamatan_id: pet ? pet.kecamatan_id : '',
                        wilayah_tugas: [''], // Default kosong -> kartu merah
                        target_volume: 1,
                        satuan_volume: this.defaultSatuanVolume,
                        estimasi_jam_per_satuan: this.defaultEstimasiJam,
                        honor_per_satuan: this.defaultHonorSatuan,
                        deadline_tugas: this.defaultDeadline,
                        dapat_transport: false,
                        jumlah_hari_transport: 1,
                        mode_tarif: 'matriks',
                        transport_days: [{ kecamatan_id: '', tujuan_luar_kab: '', tgl_tugas: '' }],
                        jenis_perjalanan: 'dalam_kab',
                        asal_kec_id: this.defaultWonosoboId,
                        asal_perjalanan: 'Kecamatan Wonosobo',
                        tujuan_luar_kab: '',
                        rute_tujuan_ids: [pet && pet.kecamatan_id ? String(pet.kecamatan_id) : ''],
                        rute_summary: '',
                        rute_raw_total: 0,
                        tgl_tugas_transport: '',
                        nominal_transport: 150000,
                    });
                }
            });

            this.assignments = newAssignments;
            this.step = 3;
            this.$nextTick(() => { lucide.createIcons(); });
        },

        addWilayahItem(assign) {
            if (!assign.wilayah_tugas) assign.wilayah_tugas = [];
            assign.wilayah_tugas.push('');
            this.$nextTick(() => { lucide.createIcons(); });
        },

        downloadAlokasiTemplate() {
            const ids = this.selectedPetugasIds.join(',');
            const url = '{{ route('penugasan.wizard.alokasi_template', $sub) }}?ids=' + encodeURIComponent(ids) + '&level=' + encodeURIComponent(this.levelWilayah);
            window.location.href = url;
        },

        downloadPengawasTemplate() {
            const ids = this.selectedPetugasIds.join(',');
            const url = '{{ route('penugasan.wizard.pengawas_template', $sub) }}?ids=' + encodeURIComponent(ids);
            window.location.href = url;
        },

        async importPengawasExcel() {
            const fileInput = this.$refs.pengawasFile;
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                optimaAlert('Pilih file Excel alokasi pengawas terlebih dahulu.', 'File Belum Dipilih', 'warning');
                return;
            }
            this.pengawasImporting = true;
            this.pengawasImportResult = null;
            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const res = await fetch('{{ route('penugasan.wizard.pengawas_import', $sub) }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: formData
                });
                const data = await res.json();
                this.pengawasImportResult = data;
                if (Array.isArray(data.mappings)) {
                    data.mappings.forEach(m => {
                        const target = this.assignments.find(a => Number(a.user_id) === Number(m.user_id));
                        if (target) target.pengawas_id = m.pengawas_id;
                    });
                }
            } catch (e) {
                optimaAlert('Gagal memproses file Excel pengawas.', 'Gagal Memproses Excel', 'danger');
            } finally {
                this.pengawasImporting = false;
            }
        },

        toggleStep4Select(idx) {
            if (this.selectedStep4Indices.includes(idx)) {
                this.selectedStep4Indices = this.selectedStep4Indices.filter(i => i !== idx);
            } else {
                this.selectedStep4Indices.push(idx);
            }
        },

        openPengawasDialog(indices) {
            this.pengawasDialogTargetIndices = [...indices];
            this.pengawasDialogSearch = '';
            this.pengawasDialogSelectedId = indices.length === 1 ? (this.assignments[indices[0]]?.pengawas_id || '') : '';
            this.pengawasDialogOpen = true;
            this.$nextTick(() => { lucide.createIcons(); });
        },

        applyPengawasDialog() {
            if (!this.pengawasDialogSelectedId) return;
            this.pengawasDialogTargetIndices.forEach(idx => {
                if (this.assignments[idx]) {
                    this.assignments[idx].pengawas_id = this.pengawasDialogSelectedId;
                }
            });
            this.selectedStep4Indices = [];
            this.pengawasDialogOpen = false;
        },

        async importAlokasiExcel() {
            const fileInput = this.$refs.alokasiFile;
            if (!fileInput || !fileInput.files || !fileInput.files[0]) {
                optimaAlert('Pilih file Excel (.xlsx / .csv) terlebih dahulu.', 'File Belum Dipilih', 'warning');
                return;
            }

            this.alokasiImporting = true;
            this.alokasiImportResult = null;
            this.alokasiPreviewRows = [];
            this.alokasiTemplateApplied = false;

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            formData.append('level', this.levelWilayah);

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const res = await fetch('{{ route('penugasan.wizard.alokasi_import', $sub) }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: formData,
                });

                const data = await res.json();
                this.alokasiImportResult = data;

                if (data.matched) {
                    const preview = [];
                    this.assignments.forEach(assign => {
                        const match = data.matched[assign.user_id];
                        if (match && Array.isArray(match.wilayah_tugas) && match.wilayah_tugas.length > 0) {
                            assign.wilayah_tugas = [...match.wilayah_tugas];
                            if (match.kecamatan_id) {
                                assign.kecamatan_id = String(match.kecamatan_id);
                            }
                        }
                        const wList = (assign.wilayah_tugas || []).map(s => String(s || '').trim()).filter(Boolean);
                        preview.push({
                            user_id: assign.user_id,
                            name: assign.petugas?.name || ('Petugas #' + assign.user_id),
                            wilayah: wList.length > 0 ? wList.join(', ') : '-',
                            target: assign.target_volume || 1,
                            ok: wList.length > 0,
                        });
                    });
                    this.alokasiPreviewRows = preview;
                }

                fileInput.value = '';
                this.$nextTick(() => { lucide.createIcons(); });
            } catch (e) {
                optimaAlert('Gagal mengimpor file alokasi.', 'Gagal Mengimpor', 'danger');
            } finally {
                this.alokasiImporting = false;
            }
        },

        setJenisPerjalanan(assign, jenis) {
            assign.jenis_perjalanan = jenis;
            if (jenis === 'dalam_kab') {
                assign.asal_kec_id = assign.asal_kec_id || this.defaultWonosoboId;
                assign.asal_perjalanan = 'Kec. ' + (this.kecamatanNamesMap[assign.asal_kec_id] || 'Wonosobo');
                this.recalculateTransport(assign);
            } else {
                assign.asal_perjalanan = 'Kabupaten Wonosobo';
                assign.nominal_transport = this.tarifLuarKab;
            }
        },

        addRuteTujuan(assign) {
            if (!assign.rute_tujuan_ids) assign.rute_tujuan_ids = [];
            assign.rute_tujuan_ids.push('');
            this.$nextTick(() => { lucide.createIcons(); });
        },

        removeRuteTujuan(assign, idx) {
            if (assign.rute_tujuan_ids.length > 1) {
                assign.rute_tujuan_ids.splice(idx, 1);
                this.recalculateTransport(assign);
            }
        },

        recalculateTransport(assign) {
            if (assign.jenis_perjalanan === 'luar_kab') {
                assign.use_per_day_matrix = false;
                assign.nominal_transport = this.tarifLuarKab;
                return;
            }

            if (assign.use_per_day_matrix && Array.isArray(assign.transport_days) && assign.transport_days.length > 0 && assign.mode_tarif !== 'fix') {
                const asalId = String(assign.asal_kec_id || this.defaultWonosoboId);
                let totalNominal = 0;
                const parts = [];
                assign.transport_days.forEach((day, idx) => {
                    const destId = String(day.kecamatan_id || '');
                    const tarif = destId ? Number(this.transportMatrix?.[asalId]?.[destId] ?? 0) : 0;
                    day.nominal = tarif;
                    totalNominal += tarif;
                    const fromName = this.kecamatanNamesMap[asalId] || 'Asal';
                    const toName = this.kecamatanNamesMap[destId] || 'Tujuan';
                    parts.push(`Hari ${idx + 1}: ${fromName} -> ${toName} (Rp ${new Intl.NumberFormat('id-ID').format(tarif)})`);
                });
                assign.rute_raw_total = totalNominal;
                assign.rute_summary = parts.join(' | ');
                assign.nominal_transport = Math.round(totalNominal / assign.transport_days.length);
                return;
            }

            let prevId = assign.asal_kec_id || this.defaultWonosoboId;
            let rawSum = 0;
            let parts = [];

            const targets = (assign.rute_tujuan_ids || []).filter(id => id !== '' && id !== null);
            if (targets.length === 0) {
                assign.rute_summary = 'Pilih kecamatan tujuan';
                assign.rute_raw_total = 0;
                return;
            }

            const visited = new Set();
            targets.forEach(nextId => {
                const key = String(nextId);
                if (visited.has(key)) return;
                visited.add(key);
                const tarif = Number(this.transportMatrix?.[prevId]?.[nextId] ?? 0);
                rawSum += tarif;
                const fromName = this.kecamatanNamesMap[prevId] || 'Asal';
                const toName = this.kecamatanNamesMap[nextId] || 'Tujuan';
                parts.push(`${fromName} -> ${toName} (Rp ${new Intl.NumberFormat('id-ID').format(tarif)})`);
                prevId = nextId;
            });

            assign.rute_raw_total = rawSum;
            assign.rute_summary = parts.join(' + ');
            assign.nominal_transport = Math.min(rawSum, this.maksDalamKab);
        },

        isAllTranslokSelected() {
            return this.assignments.length > 0 && this.selectedTranslokUserIds.length === this.assignments.length;
        },

        toggleSelectAllTranslok() {
            if (this.isAllTranslokSelected()) {
                this.selectedTranslokUserIds = [];
            } else {
                this.selectedTranslokUserIds = this.assignments.map(a => String(a.user_id));
            }
        },

        openTranslokModalFor(userIds) {
            const normalized = (userIds || []).map(id => String(id));
            if (normalized.length === 0) return;

            this.selectedTranslokUserIds = normalized;
            const firstAssign = this.assignments.find(a => normalized.includes(String(a.user_id)));
            const existingDates = (firstAssign?.tgl_tugas_transport || '')
                .split(',')
                .map(s => s.trim())
                .filter(Boolean);

            this.translokModal = {
                dates: existingDates.length > 0 ? existingDates : [this.defaultDeadline || ''],
                rangeStart: '{{ $periode->tgl_mulai?->format("Y-m-d") ?? "" }}',
                rangeEnd: '{{ $periode->tgl_selesai?->format("Y-m-d") ?? "" }}',
                autoWilayah: true,
            };
            this.openTranslokDateModal = true;
            this.$nextTick(() => { lucide.createIcons(); });
        },

        fillTranslokRange() {
            if (!this.translokModal.rangeStart || !this.translokModal.rangeEnd) {
                optimaAlert('Isi tanggal mulai dan tanggal selesai terlebih dahulu.', 'Tanggal Belum Lengkap', 'warning');
                return;
            }
            const start = new Date(this.translokModal.rangeStart + 'T00:00:00');
            const end = new Date(this.translokModal.rangeEnd + 'T00:00:00');
            if (isNaN(start) || isNaN(end) || end < start) {
                optimaAlert('Rentang tanggal tidak valid.', 'Rentang Tanggal Tidak Valid', 'warning');
                return;
            }
            const generated = [];
            const cur = new Date(start);
            let guard = 0;
            while (cur <= end && guard < 62) {
                const y = cur.getFullYear();
                const m = String(cur.getMonth() + 1).padStart(2, '0');
                const d = String(cur.getDate()).padStart(2, '0');
                generated.push(`${y}-${m}-${d}`);
                cur.setDate(cur.getDate() + 1);
                guard++;
            }
            if (generated.length > 0) {
                this.translokModal.dates = generated;
            }
        },

        resolveKecamatanIdsFromAssignment(assign) {
            const found = [];
            if (assign.kecamatan_id) {
                found.push(String(assign.kecamatan_id));
            }
            const entries = Object.entries(this.kecamatanNamesMap || {});
            (assign.wilayah_tugas || []).forEach(w => {
                const lw = String(w || '').toLowerCase();
                if (!lw) return;
                for (const [kId, kName] of entries) {
                    if (lw.includes(String(kName).toLowerCase()) && !found.includes(String(kId))) {
                        found.push(String(kId));
                    }
                }
            });
            if (found.length === 0 && assign.petugas?.kecamatan_id) {
                found.push(String(assign.petugas.kecamatan_id));
            }
            return found;
        },

        extractKecamatanCounts(wilayahArray) {
            const counts = {};
            const uniqueIds = [];
            const entries = Object.entries(this.kecamatanNamesMap || {})
                .sort((a, b) => String(b[1]).length - String(a[1]).length);

            (wilayahArray || []).forEach(w => {
                const lw = String(w || '').toLowerCase().trim();
                if (!lw) return;
                for (const [kId, kName] of entries) {
                    const ln = String(kName || '').toLowerCase();
                    if (ln && lw.includes(ln)) {
                        const key = String(kId);
                        counts[key] = (counts[key] || 0) + 1;
                        if (!uniqueIds.includes(key)) {
                            uniqueIds.push(key);
                        }
                        break;
                    }
                }
            });

            return { counts, uniqueIds };
        },

        autoHitungTranslokMitra(target, isPml = false) {
            const isMitra = isPml ? (target.tipe === 'mitra') : (target.petugas?.tipe === 'mitra');
            if (!isMitra) return;

            const wilayahArr = isPml ? (target.selected_wilayahs || []) : (target.wilayah_tugas || []);
            const { counts, uniqueIds } = this.extractKecamatanCounts(wilayahArr);

            if (uniqueIds.length === 0) {
                optimaAlert('Belum ada wilayah tugas yang teridentifikasi kecamatannya untuk petugas ini.', 'Wilayah Kosong', 'warning');
                return;
            }

            if (uniqueIds.length === 1) {
                const singleId = uniqueIds[0];
                target.dapat_transport = false;
                target.jumlah_hari_transport = 0;
                target.nominal_transport = 0;
                target.use_per_day_matrix = false;
                target.transport_days = [];
                target.rute_tujuan_ids = [singleId];
                target.kecamatan_id = singleId;
                target.mitra_translok_note = `Hanya 1 kecamatan (${this.kecamatanNamesMap[singleId] || ''}), tidak mendapat translok.`;
                return;
            }

            let maxCount = 0;
            uniqueIds.forEach(kId => {
                if ((counts[kId] || 0) > maxCount) maxCount = counts[kId];
            });
            const topKecs = uniqueIds.filter(kId => (counts[kId] || 0) === maxCount);

            if (topKecs.length === 1) {
                this.applyMitraOriginChoice(target, topKecs[0], uniqueIds, counts, isPml, 'dominan');
                return;
            }

            const domicileId = String((isPml ? (target.domisili_kecamatan_id || target.kecamatan_id) : target.petugas?.kecamatan_id) || '');
            if (domicileId && uniqueIds.includes(domicileId)) {
                this.applyMitraOriginChoice(target, domicileId, uniqueIds, counts, isPml, 'domisili');
                return;
            }

            this.mitraOriginModal = {
                open: true,
                target,
                isPml,
                petugasName: isPml ? (target.name || 'Pengawas') : (target.petugas?.name || 'Petugas'),
                tiedKecIds: topKecs,
                selectedAsalId: topKecs[0] || uniqueIds[0],
                allUniqueKecIds: uniqueIds,
                countsMap: counts,
            };
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },

        confirmMitraOriginChoice() {
            const modal = this.mitraOriginModal;
            if (modal.isCopas) {
                this.copasMitraOriginMap[modal.copasKey] = String(modal.selectedAsalId);
                this.recomputeCopasTranslok();
                modal.open = false;
                return;
            }
            if (!modal.target || !modal.selectedAsalId) return;
            this.applyMitraOriginChoice(
                modal.target,
                modal.selectedAsalId,
                modal.allUniqueKecIds,
                modal.countsMap,
                modal.isPml,
                'manual'
            );
            modal.open = false;
        },

        applyMitraOriginChoice(target, chosenAsalId, allUniqueKecIds, countsMap, isPml = false, reason = 'manual') {
            const asalId = String(chosenAsalId);
            const destIds = (allUniqueKecIds || []).filter(id => String(id) !== asalId);

            target.dapat_transport = true;
            target.jenis_perjalanan = 'dalam_kab';
            target.mode_tarif = 'matriks';
            target.use_per_day_matrix = true;
            target.asal_kec_id = asalId;
            target.asal_perjalanan = 'Kec. ' + (this.kecamatanNamesMap[asalId] || 'Wonosobo');
            target.jumlah_hari_transport = destIds.length;
            target.rute_tujuan_ids = [...destIds];
            target.kecamatan_id = destIds[0] || asalId;

            const prevDays = Array.isArray(target.transport_days) ? target.transport_days : [];
            let totalNominal = 0;
            const summaryParts = [];
            target.transport_days = destIds.map((destId, idx) => {
                const tarif = Number(this.transportMatrix?.[asalId]?.[destId] ?? 0);
                totalNominal += tarif;
                const fromName = this.kecamatanNamesMap[asalId] || 'Asal';
                const toName = this.kecamatanNamesMap[destId] || 'Tujuan';
                summaryParts.push(`Hari ${idx + 1}: ${fromName} -> ${toName} (Rp ${new Intl.NumberFormat('id-ID').format(tarif)})`);
                return {
                    kecamatan_id: destId,
                    tujuan_luar_kab: '',
                    tgl_tugas: prevDays[idx]?.tgl_tugas || '',
                    nominal: tarif,
                };
            });

            target.rute_raw_total = totalNominal;
            target.rute_summary = summaryParts.join(' | ');
            target.nominal_transport = destIds.length > 0 ? Math.round(totalNominal / destIds.length) : 0;

            const reasonLabel = reason === 'dominan'
                ? `Asal otomatis dari kecamatan dominan (${this.kecamatanNamesMap[asalId] || ''}: ${countsMap?.[asalId] || 0} wilayah)`
                : (reason === 'domisili'
                    ? `Asal otomatis dari domisili (${this.kecamatanNamesMap[asalId] || ''})`
                    : `Asal dipilih: ${this.kecamatanNamesMap[asalId] || ''}`);
            target.mitra_translok_note = `${reasonLabel} • ${destIds.length} hari (${summaryParts.join(', ')}) • Total Rp ${new Intl.NumberFormat('id-ID').format(totalNominal)}`;
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },

        applyTranslokModal() {
            const cleanDates = Array.from(new Set(
                (this.translokModal.dates || []).map(d => String(d || '').trim()).filter(Boolean)
            )).sort();

            if (cleanDates.length === 0) {
                optimaAlert('Pilih minimal 1 tanggal translok terlebih dahulu.', 'Tanggal Translok Kosong', 'warning');
                return;
            }

            const selectedSet = new Set(this.selectedTranslokUserIds.map(String));
            this.assignments.forEach(assign => {
                if (!selectedSet.has(String(assign.user_id))) return;

                assign.dapat_transport = true;
                assign.tgl_tugas_transport = cleanDates.join(', ');
                assign.jumlah_hari_transport = cleanDates.length;

                if (this.translokModal.autoWilayah) {
                    assign.jenis_perjalanan = 'dalam_kab';
                    assign.asal_kec_id = assign.asal_kec_id || this.defaultWonosoboId;
                    assign.asal_perjalanan = 'Kec. ' + (this.kecamatanNamesMap[assign.asal_kec_id] || 'Wonosobo');
                    const kecIds = this.resolveKecamatanIdsFromAssignment(assign);
                    if (kecIds.length > 0) {
                        assign.kecamatan_id = kecIds[0];
                        assign.rute_tujuan_ids = kecIds;
                    }
                }

                this.recalculateTransport(assign);
            });

            this.openTranslokDateModal = false;
            this.$nextTick(() => { lucide.createIcons(); });
        },

        syncTransportDays(assign) {
            const count = Math.max(0, Number(assign.jumlah_hari_transport) || 0);
            if (!Array.isArray(assign.transport_days)) {
                assign.transport_days = [];
            }
            while (assign.transport_days.length < count) {
                assign.transport_days.push({ kecamatan_id: '', tujuan_luar_kab: '', tgl_tugas: '' });
            }
            if (assign.transport_days.length > count) {
                assign.transport_days.splice(count);
            }
        },

        initSingleDayCalendar(el, day) {
            if (!window.flatpickr) return;
            flatpickr(el, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd M Y',
                allowInput: false,
                defaultDate: day.tgl_tugas || null,
                onChange: (selectedDates, dateStr) => {
                    day.tgl_tugas = dateStr || '';
                },
            });
        },

        removeWilayahItem(assign, idx) {
            if (assign.wilayah_tugas.length > 1) {
                assign.wilayah_tugas.splice(idx, 1);
            }
        },

        getWilayahPlaceholder(assign) {
            const lvl = this.levelWilayah;
            const domisili = assign.petugas?.kecamatan_nama ? 'Kec. ' + assign.petugas.kecamatan_nama : '';
            if (lvl === 'kecamatan') return domisili ? domisili : 'Nama Kecamatan (misal: Kec. Wonosobo)';
            if (lvl === 'desa') return 'Nama Desa / Kelurahan (misal: Desa Kalianget)';
            if (lvl === 'sls') return 'Kode / Nama SLS (misal: RT 02 / RW 01)';
            if (lvl === 'sub_sls') return 'Kode Sub-SLS (misal: Sub-SLS 001)';
            if (lvl === 'nks') return 'Nomor Kode Sampel (NKS) (misal: 3307010001)';
            return 'Nama Wilayah Tugas';
        },

        getCleanedWilayah(assign) {
            if (!assign.wilayah_tugas || !Array.isArray(assign.wilayah_tugas)) return [];
            return assign.wilayah_tugas.filter(w => w && String(w).trim() !== '');
        },

        isAssignmentComplete(assign) {
            if (!assign.target_volume || assign.target_volume <= 0) return false;
            const filledWilayah = this.getCleanedWilayah(assign);
            if (filledWilayah.length === 0) return false;
            if (assign.dapat_transport && (assign.jumlah_hari_transport === null || assign.jumlah_hari_transport === '' || Number(assign.jumlah_hari_transport) < 0)) return false;
            return true;
        },

        getIncompleteReason(assign) {
            const filledWilayah = this.getCleanedWilayah(assign);
            if (filledWilayah.length === 0) return 'Wilayah belum diisi';
            if (!assign.target_volume || assign.target_volume <= 0) return 'Target beban kosong';
            if (assign.dapat_transport && (assign.jumlah_hari_transport === null || assign.jumlah_hari_transport === '' || Number(assign.jumlah_hari_transport) < 0)) return 'Jumlah hari translok tidak valid';
            return 'Belum Lengkap';
        },

        completedAssignmentsCount() {
            return this.assignments.filter(a => this.isAssignmentComplete(a)).length;
        },

        completionPercentage() {
            if (this.assignments.length === 0) return 0;
            return Math.round((this.completedAssignmentsCount() / this.assignments.length) * 100);
        },

        removeAssignment(index) {
            const removed = this.assignments.splice(index, 1);
            if (removed.length > 0) {
                this.selectedPetugasIds = this.selectedPetugasIds.filter(id => id != removed[0].user_id);
            }
        },

        applyBulkVolume() {
            const vol = parseInt(this.bulkVolume) || 1;
            this.assignments.forEach(a => {
                a.target_volume = vol;
            });
        },

        applyBulkPengawas() {
            const pId = this.bulkPengawasId;
            this.assignments.forEach(a => {
                a.pengawas_id = pId;
            });
            this.$nextTick(() => { lucide.createIcons(); });
        },

        setMetodePembayaran(mode) {
            this.metodePembayaran = mode;
            this.pembayaranConfirmed = true;
            this.assignments.forEach(assign => {
                if (mode === 'honor') {
                    assign.dapat_transport = false;
                    if (!assign.honor_per_satuan) assign.honor_per_satuan = this.defaultHonorSatuan;
                } else if (mode === 'translok') {
                    assign.dapat_transport = true;
                    assign.honor_per_satuan = 0;
                    this.recalculateTransport(assign);
                } else {
                    assign.dapat_transport = true;
                    if (!assign.honor_per_satuan) assign.honor_per_satuan = this.defaultHonorSatuan;
                    this.recalculateTransport(assign);
                }
            });
        },

        setPengawasPembayaran(mode) {
            this.pengawasPembayaran = mode;
            this.pengawasAssignments.forEach(pml => {
                if (mode === 'honor') {
                    pml.dapat_transport = false;
                    if (!pml.honor_per_satuan) pml.honor_per_satuan = this.bulkPengawasHonor;
                } else if (mode === 'translok') {
                    pml.dapat_transport = true;
                    pml.honor_per_satuan = 0;
                } else {
                    pml.dapat_transport = true;
                    if (!pml.honor_per_satuan) pml.honor_per_satuan = this.bulkPengawasHonor;
                }
            });
        },

        filterPengawas(query) {
            const kw = (query || '').trim().toLowerCase();
            const assignedSet = new Set((this.selectedPetugasIds || []).map(Number));
            let list = (this.pengawasCandidatesList || []).filter(p => !assignedSet.has(Number(p.id)));
            if (kw !== '') {
                list = list.filter(p =>
                    (p.name && p.name.toLowerCase().includes(kw)) ||
                    (p.kecamatan_nama && p.kecamatan_nama.toLowerCase().includes(kw)) ||
                    (p.tipe && p.tipe.toLowerCase().includes(kw))
                );
            }
            return list.slice(0, 25);
        },

        getPengawasById(id) {
            if (!id) return null;
            return (this.pengawasCandidatesList || []).find(p => String(p.id) === String(id)) || null;
        },

        applyBulkPengawasHonor() {
            if (this.pengawasPembayaran === 'translok') return;
            const h = Number(this.bulkPengawasHonor) || 0;
            this.pengawasAssignments.forEach(p => {
                p.honor_per_satuan = h;
            });
        },

        applyBulkPengawasVolumeSatuan() {
            const v = Math.max(1, Number(this.bulkPengawasVolume) || 1);
            const s = (this.bulkPengawasSatuan || '').trim();
            this.pengawasAssignments.forEach(p => {
                p.target_volume = v;
                if (s !== '') {
                    p.satuan_volume = s;
                }
            });
        },

        validateAllWilayah() {
            if (!this.assignments || this.assignments.length === 0) {
                optimaAlert('Belum ada petugas yang dialokasikan.', 'Petugas Belum Dialokasikan', 'warning');
                return false;
            }
            const invalidVolUsers = [];
            const invalidUsers = [];
            (this.assignments || []).forEach(assign => {
                if (!assign.target_volume || Number(assign.target_volume) < 1) {
                    invalidVolUsers.push(assign.petugas?.name || assign.name || 'Petugas');
                }
                if (assign.wilayah_invalid && assign.wilayah_invalid.some(Boolean)) {
                    invalidUsers.push(assign.petugas?.name || assign.name || 'Petugas');
                }
            });
            if (invalidVolUsers.length > 0) {
                optimaAlert('Target volume minimal 1 pada petugas:\n- ' + invalidVolUsers.join('\n- '), 'Target Volume Tidak Valid', 'warning');
                return false;
            }
            if (invalidUsers.length > 0) {
                optimaAlert('Wilayah tugas wajib dipilih dari daftar Master Wilayah (tidak boleh diketik bebas) pada petugas:\n- ' + invalidUsers.join('\n- '), 'Wilayah Tugas Belum Valid', 'warning');
                return false;
            }
            return true;
        },

        proceedToStep5() {
            if (!this.validateAllWilayah()) return;
            // Kumpulkan pengawas unik yang dipilih pada Langkah 4
            const grouped = new Map();
            this.assignments.forEach(a => {
                if (!a.pengawas_id) return;
                const pid = String(a.pengawas_id);
                if (!grouped.has(pid)) {
                    grouped.set(pid, {
                        petugasNames: [],
                        wilayahs: [],
                        totalPplVolume: 0,
                        satuanVolume: a.satuan_volume || 'Dokumen',
                    });
                }
                const g = grouped.get(pid);
                if (a.petugas?.name) g.petugasNames.push(a.petugas.name);
                g.totalPplVolume += Math.max(1, Number(a.target_volume) || 1);
                this.getCleanedWilayah(a).forEach(w => g.wilayahs.push(w));
            });

            const existingMap = new Map(this.pengawasAssignments.map(pa => [String(pa.user_id), pa]));
            const nextList = [];

            grouped.forEach((info, pid) => {
                const candidate = this.pengawasCandidatesList.find(c => String(c.id) === pid);
                const uniqueWilayahArr = Array.from(new Set(info.wilayahs));
                const uniqueWilayahs = uniqueWilayahArr.join(', ');

                if (existingMap.has(pid)) {
                    const ex = existingMap.get(pid);
                    ex.supervised_count = info.petugasNames.length;
                    ex.supervised_names = info.petugasNames.join(', ');
                    ex.target_volume = info.totalPplVolume || info.petugasNames.length || 1;
                    ex.satuan_volume = info.satuanVolume || this.assignments[0]?.satuan_volume || 'Dokumen';
                    ex.available_wilayahs = uniqueWilayahArr;
                    ex.selected_wilayahs = (ex.selected_wilayahs || []).filter(w => uniqueWilayahArr.includes(w));
                    if (ex.selected_wilayahs.length === 0 && uniqueWilayahArr.length > 0) {
                        ex.selected_wilayahs = [...uniqueWilayahArr];
                    }
                    ex.wilayah_tugas = ex.selected_wilayahs.join(', ');
                    nextList.push(ex);
                } else {
                    const pmlObj = {
                        user_id: pid,
                        name: candidate ? candidate.name : ('Pengawas #' + pid),
                        tipe: candidate ? candidate.tipe : 'organik',
                        kecamatan_id: candidate ? (candidate.kecamatan_id || '') : '',
                        domisili_kecamatan_id: candidate ? (candidate.kecamatan_id || '') : '',
                        supervised_count: info.petugasNames.length,
                        supervised_names: info.petugasNames.join(', '),
                        available_wilayahs: uniqueWilayahArr,
                        selected_wilayahs: [...uniqueWilayahArr],
                        wilayah_tugas: uniqueWilayahs,
                        target_volume: info.totalPplVolume || info.petugasNames.length || 1,
                        satuan_volume: info.satuanVolume || this.assignments[0]?.satuan_volume || 'Dokumen',
                        estimasi_jam_per_satuan: this.defaultEstimasiJam,
                        honor_per_satuan: this.defaultHonorSatuan,
                        deadline_tugas: this.defaultDeadline,
                        dapat_transport: this.pengawasPembayaran !== 'honor',
                        jumlah_hari_transport: 1,
                        mode_tarif: 'matriks',
                        transport_days: [{ kecamatan_id: '', tujuan_luar_kab: '', tgl_tugas: '' }],
                        jenis_perjalanan: 'dalam_kab',
                        asal_kec_id: this.defaultWonosoboId,
                        asal_perjalanan: 'Kecamatan Wonosobo',
                        tujuan_luar_kab: '',
                        rute_tujuan_ids: [candidate && candidate.kecamatan_id ? String(candidate.kecamatan_id) : ''],
                        rute_summary: '',
                        rute_raw_total: 0,
                        tgl_tugas_transport: '',
                        nominal_transport: 150000,
                        wilayah_translok_mode: 'skip',
                    };
                    const preset = this.copasPmlTranslokPresets?.[pid];
                    if (preset) {
                        if (preset.mode === 'mitra_auto') {
                            this.applyMitraOriginChoice(pmlObj, preset.asalId, preset.uniqueIds, preset.counts, true, preset.reason);
                        } else if (preset.mode === 'mitra_zero') {
                            pmlObj.dapat_transport = false;
                            pmlObj.jumlah_hari_transport = 0;
                            pmlObj.nominal_transport = 0;
                            pmlObj.mitra_translok_note = preset.note || '';
                        } else if (preset.mode === 'organik') {
                            const h = Math.max(0, Number(preset.hari) || 0);
                            pmlObj.dapat_transport = h > 0;
                            pmlObj.jumlah_hari_transport = h;
                            if (h > 0) this.recalculateTransport(pmlObj);
                        }
                    }
                    nextList.push(pmlObj);
                }
            });

            this.pengawasAssignments = nextList;
            this.selectedPmlTranslokUserIds = nextList.map(p => String(p.user_id));
            this.bulkPengawasSatuan = nextList[0]?.satuan_volume || this.assignments[0]?.satuan_volume || 'Dokumen';
            this.step = 5;
            this.saveWizardDraft();
            this.$nextTick(() => { lucide.createIcons(); });
        },

        isAllPmlTranslokSelected() {
            return this.pengawasAssignments.length > 0 && this.selectedPmlTranslokUserIds.length === this.pengawasAssignments.length;
        },

        toggleSelectAllPmlTranslok() {
            if (this.isAllPmlTranslokSelected()) {
                this.selectedPmlTranslokUserIds = [];
            } else {
                this.selectedPmlTranslokUserIds = this.pengawasAssignments.map(p => String(p.user_id));
            }
        },

        openPmlTranslokModalFor(userIds) {
            const normalized = (userIds || []).map(id => String(id));
            if (normalized.length === 0) return;

            this.selectedPmlTranslokUserIds = normalized;
            const firstPml = this.pengawasAssignments.find(p => normalized.includes(String(p.user_id)));
            const existingDates = (firstPml?.tgl_tugas_transport || '')
                .split(',')
                .map(s => s.trim())
                .filter(Boolean);

            this.pmlTranslokModal = {
                dates: existingDates.length > 0 ? existingDates : [this.defaultDeadline || ''],
                rangeStart: '{{ $periode->tgl_mulai?->format("Y-m-d") ?? "" }}',
                rangeEnd: '{{ $periode->tgl_selesai?->format("Y-m-d") ?? "" }}',
                wilayahMode: firstPml?.wilayah_translok_mode || 'serentak',
            };
            this.openPmlTranslokModal = true;
            this.$nextTick(() => { lucide.createIcons(); });
        },

        fillPmlTranslokRange() {
            if (!this.pmlTranslokModal.rangeStart || !this.pmlTranslokModal.rangeEnd) {
                optimaAlert('Isi tanggal mulai dan tanggal selesai terlebih dahulu.', 'Tanggal Belum Lengkap', 'warning');
                return;
            }
            const start = new Date(this.pmlTranslokModal.rangeStart + 'T00:00:00');
            const end = new Date(this.pmlTranslokModal.rangeEnd + 'T00:00:00');
            if (isNaN(start) || isNaN(end) || end < start) {
                optimaAlert('Rentang tanggal tidak valid.', 'Rentang Tanggal Tidak Valid', 'warning');
                return;
            }
            const generated = [];
            const cur = new Date(start);
            let guard = 0;
            while (cur <= end && guard < 62) {
                const y = cur.getFullYear();
                const m = String(cur.getMonth() + 1).padStart(2, '0');
                const d = String(cur.getDate()).padStart(2, '0');
                generated.push(`${y}-${m}-${d}`);
                cur.setDate(cur.getDate() + 1);
                guard++;
            }
            if (generated.length > 0) {
                this.pmlTranslokModal.dates = generated;
            }
        },

        applyPmlTranslokModal() {
            const cleanDates = Array.from(new Set(
                (this.pmlTranslokModal.dates || []).map(d => String(d || '').trim()).filter(Boolean)
            )).sort();

            if (cleanDates.length === 0) {
                optimaAlert('Pilih minimal 1 tanggal translok pengawas terlebih dahulu.', 'Tanggal Translok Kosong', 'warning');
                return;
            }

            const selectedSet = new Set(this.selectedPmlTranslokUserIds.map(String));
            const entries = Object.entries(this.kecamatanNamesMap || {});

            this.pengawasAssignments.forEach(pml => {
                if (!selectedSet.has(String(pml.user_id))) return;

                pml.dapat_transport = true;
                pml.tgl_tugas_transport = cleanDates.join(', ');
                pml.jumlah_hari_transport = cleanDates.length;
                pml.wilayah_translok_mode = this.pmlTranslokModal.wilayahMode;

                if (this.pmlTranslokModal.wilayahMode === 'serentak') {
                    pml.jenis_perjalanan = 'dalam_kab';
                    pml.asal_kec_id = pml.asal_kec_id || this.defaultWonosoboId;
                    pml.asal_perjalanan = 'Kec. ' + (this.kecamatanNamesMap[pml.asal_kec_id] || 'Wonosobo');

                    const found = [];
                    (pml.selected_wilayahs || []).forEach(w => {
                        const lw = String(w || '').toLowerCase();
                        for (const [kId, kName] of entries) {
                            if (lw.includes(String(kName).toLowerCase()) && !found.includes(String(kId))) {
                                found.push(String(kId));
                            }
                        }
                    });
                    if (found.length === 0 && pml.kecamatan_id) {
                        found.push(String(pml.kecamatan_id));
                    }
                    if (found.length > 0) {
                        pml.kecamatan_id = found[0];
                        pml.rute_tujuan_ids = found;
                    }
                    this.recalculateTransport(pml);
                } else if (this.pmlTranslokModal.wilayahMode === 'manual') {
                    this.recalculateTransport(pml);
                } else {
                    pml.rute_tujuan_ids = [''];
                    pml.rute_summary = '';
                }
            });

            this.openPmlTranslokModal = false;
            this.$nextTick(() => { lucide.createIcons(); });
        },

        skipPengawas() {
            // Kosongkan pengawas untuk semua dan submit
            this.assignments.forEach(a => { a.pengawas_id = ''; });
            const form = document.querySelector('form');
            if (form) form.submit();
        },

        calculateLiveJam(assign) {
            const currentJam = assign.petugas.workload?.total_jam || 0;
            const addedJam = (assign.target_volume || 0) * (assign.estimasi_jam_per_satuan || 1);
            const total = Math.round((currentJam + addedJam) * 10) / 10;
            const persen = this.kuotaJam > 0 ? Math.round((total / this.kuotaJam) * 100) : 0;
            return {
                total: total,
                persen: persen,
                is_aman: total <= this.kuotaJam,
            };
        },

        calculateLiveHonor(assign) {
            const currentHonor = assign.petugas.workload?.total_honor || 0;
            const addedHonor = (assign.target_volume || 0) * (assign.honor_per_satuan || 0);
            const total = currentHonor + addedHonor;
            const limit = (assign.petugas?.tipe === 'organik') ? this.sbmlOrganik : this.sbmlMitra;
            const persen = limit > 0 ? Math.round((total / limit) * 100) : 0;
            return {
                total: total,
                limit: limit,
                persen: persen,
                is_aman: total <= limit,
            };
        },

        parseCopasPaste() {
            const raw = (this.copasPasteText || '').trim();
            if (!raw) return;
            const lines = raw.split(/\r?\n/).map(l => l.trimEnd()).filter(Boolean);
            const parsed = lines.map(line => {
                const cols = line.split('\t');
                return {
                    nama_pendata: (cols[0] || '').trim(),
                    nama_pengawas: (cols[1] || '').trim(),
                    id_wilayah: (cols[2] || '').trim(),
                    pendata_check: null,
                    pengawas_check: null,
                    wilayah_check: null,
                };
            });
            if (parsed.length > 0) {
                this.copasRows = parsed;
                this.copasChecked = false;
                this.$nextTick(() => lucide.createIcons());
            }
        },

        addCopasRow() {
            this.copasRows.push({ nama_pendata: '', nama_pengawas: '', id_wilayah: '', pendata_check: null, pengawas_check: null, wilayah_check: null });
            this.copasChecked = false;
        },

        removeCopasRow(idx) {
            if (this.copasRows.length > 1) {
                this.copasRows.splice(idx, 1);
            }
        },

        clearCopasRows() {
            this.copasPasteText = '';
            this.copasRows = [{ nama_pendata: '', nama_pengawas: '', id_wilayah: '', pendata_check: null, pengawas_check: null, wilayah_check: null }];
            this.copasChecked = false;
        },

        async checkCopasRows() {
            const payload = this.copasRows.map(r => ({
                nama_pendata: r.nama_pendata || '',
                nama_pengawas: r.nama_pengawas || '',
                id_wilayah: r.id_wilayah || '',
            }));
            this.copasChecking = true;
            try {
                const res = await fetch(@json(route('penugasan.wizard.copas_check', $sub)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    },
                    body: JSON.stringify({ rows: payload }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal memeriksa data.');
                }
                (data.results || []).forEach((r, idx) => {
                    if (!this.copasRows[idx]) return;
                    const row = this.copasRows[idx];
                    if (!(row.pendata_locked && row.pendata_check?.selected)) {
                        row.pendata_check = r.pendata;
                    }
                    if (!(row.pengawas_locked && row.pengawas_check?.selected)) {
                        row.pengawas_check = r.pengawas;
                    }
                    row.wilayah_check = r.wilayah;
                });
                this.copasChecked = true;
                this.recomputeCopasTranslok();
            } catch (e) {
                optimaAlert(e.message || 'Terjadi kesalahan saat memeriksa nama & ID wilayah.', 'Gagal Memeriksa Wilayah', 'danger');
            } finally {
                this.copasChecking = false;
            }
        },

        openCopasCandidateModal(rowIdx, field) {
            const row = this.copasRows[rowIdx];
            if (!row) return;
            const check = field === 'pendata' ? row.pendata_check : row.pengawas_check;
            const initialName = field === 'pendata' ? (row.nama_pendata || '') : (row.nama_pengawas || '');
            const existingCandidates = (check && Array.isArray(check.candidates)) ? check.candidates : [];
            this.copasCandidateModal = {
                open: true,
                rowIdx,
                field,
                inputName: initialName,
                searchQuery: existingCandidates.length === 0 ? initialName : '',
                searching: false,
                candidates: existingCandidates,
            };
            if (existingCandidates.length === 0) {
                this.searchCopasCandidates();
            }
            this.$nextTick(() => {
                this.$refs.copasSearchInput?.focus();
                lucide.createIcons();
            });
        },

        async searchCopasCandidates() {
            const q = (this.copasCandidateModal.searchQuery || '').trim();
            this.copasCandidateModal.searching = true;
            try {
                const url = @json(route('penugasan.wizard.copas_search', $sub)) + '?q=' + encodeURIComponent(q);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.copasCandidateModal.candidates = data.users || [];
                }
            } catch (e) {
                console.error('Gagal mencari petugas:', e);
            } finally {
                this.copasCandidateModal.searching = false;
            }
        },

        initMultiDateCalendar(el, targetObj) {
            if (!el || el._fpMultiInit || typeof flatpickr === 'undefined') return;
            el._fpMultiInit = true;
            const initialDates = (targetObj.tgl_tugas_transport || '')
                .split(',')
                .map(s => s.trim())
                .filter(Boolean);
            const fp = flatpickr(el, {
                mode: 'multiple',
                dateFormat: 'Y-m-d',
                conjunction: ', ',
                locale: 'id',
                defaultDate: initialDates,
                onChange(selectedDates, dateStr) {
                    targetObj.tgl_tugas_transport = dateStr;
                    if (selectedDates.length > 0) {
                        targetObj.jumlah_hari_transport = selectedDates.length;
                    }
                }
            });
            this.$watch(() => targetObj.tgl_tugas_transport, (val) => {
                const arr = (val || '').split(',').map(s => s.trim()).filter(Boolean);
                const cur = fp.selectedDates.map(d => fp.formatDate(d, 'Y-m-d'));
                if (arr.join(',') !== cur.join(',')) {
                    fp.setDate(arr, false);
                }
            });
        },

        init() {
            this.fetchPetugas(1);
            if (this.hasServerError) {
                try {
                    const raw = localStorage.getItem(this.draftStorageKey);
                    if (raw) {
                        const d = JSON.parse(raw);
                        if (d && typeof d === 'object') {
                            if (d.step !== undefined) this.step = d.step;
                            if (d.metode !== undefined) this.metode = d.metode;
                            if (d.copasPasteText !== undefined) this.copasPasteText = d.copasPasteText;
                            if (Array.isArray(d.copasRows) && d.copasRows.length > 0) this.copasRows = d.copasRows;
                            if (d.copasChecked !== undefined) this.copasChecked = d.copasChecked;
                            if (d.levelWilayah !== undefined) this.levelWilayah = d.levelWilayah;
                            if (d.adaPengawas !== undefined) this.adaPengawas = d.adaPengawas;
                            if (d.alokasiMode !== undefined) this.alokasiMode = d.alokasiMode;
                            if (d.wilayahConfirmed !== undefined) this.wilayahConfirmed = d.wilayahConfirmed;
                            if (d.metodeConfirmed !== undefined) this.metodeConfirmed = d.metodeConfirmed;
                            if (d.pembayaranConfirmed !== undefined) this.pembayaranConfirmed = d.pembayaranConfirmed;
                            if (d.metodePembayaran !== undefined) this.metodePembayaran = d.metodePembayaran;
                            if (d.pengawasPembayaran !== undefined) this.pengawasPembayaran = d.pengawasPembayaran;
                            if (d.pengawasMode !== undefined) this.pengawasMode = d.pengawasMode;
                            if (Array.isArray(d.selectedPetugasIds)) this.selectedPetugasIds = d.selectedPetugasIds;
                            if (d.selectedPetugasMap && typeof d.selectedPetugasMap === 'object') this.selectedPetugasMap = d.selectedPetugasMap;
                            if (Array.isArray(d.assignments)) this.assignments = d.assignments;
                            if (Array.isArray(d.pengawasAssignments)) this.pengawasAssignments = d.pengawasAssignments;
                            if (this.assignments.length > 0 && (this.step === 'copas' || this.step === 1)) {
                                const isPmlErr = this.serverErrorMessages.some(m => String(m).toLowerCase().includes('pengawas'));
                                this.step = (isPmlErr && this.pengawasAssignments.length > 0) ? 5 : 3;
                            }
                        }
                    }
                } catch (e) {
                    console.error('Gagal memulihkan draft wizard:', e);
                }
            } else {
                try { localStorage.removeItem(this.draftStorageKey); } catch (e) {}
            }
            this.$nextTick(() => lucide.createIcons());
        },

        saveWizardDraft() {
            try {
                const compactCopasRows = (this.copasRows || []).map(r => ({
                    nama_pendata: r.nama_pendata || '',
                    nama_pengawas: r.nama_pengawas || '',
                    id_wilayah: r.id_wilayah || '',
                    pendata_locked: !!r.pendata_locked,
                    pengawas_locked: !!r.pengawas_locked,
                    pendata_check: r.pendata_check ? {
                        status: r.pendata_check.status,
                        selected: r.pendata_check.selected || null,
                        candidates: r.pendata_check.selected ? [r.pendata_check.selected] : [],
                        message: r.pendata_check.message || '',
                    } : null,
                    pengawas_check: r.pengawas_check ? {
                        status: r.pengawas_check.status,
                        selected: r.pengawas_check.selected || null,
                        candidates: r.pengawas_check.selected ? [r.pengawas_check.selected] : [],
                        message: r.pengawas_check.message || '',
                    } : null,
                    wilayah_check: r.wilayah_check || null,
                }));

                const payload = {
                    step: this.step,
                    metode: this.metode,
                    copasPasteText: this.copasPasteText,
                    copasRows: compactCopasRows,
                    copasChecked: this.copasChecked,
                    levelWilayah: this.levelWilayah,
                    adaPengawas: this.adaPengawas,
                    alokasiMode: this.alokasiMode,
                    wilayahConfirmed: this.wilayahConfirmed,
                    metodeConfirmed: this.metodeConfirmed,
                    pembayaranConfirmed: this.pembayaranConfirmed,
                    metodePembayaran: this.metodePembayaran,
                    pengawasPembayaran: this.pengawasPembayaran,
                    pengawasMode: this.pengawasMode,
                    selectedPetugasIds: this.selectedPetugasIds,
                    selectedPetugasMap: this.selectedPetugasMap,
                    assignments: this.assignments,
                    pengawasAssignments: this.pengawasAssignments,
                };
                localStorage.setItem(this.draftStorageKey, JSON.stringify(payload));
            } catch (e) {
                console.error('Gagal menyimpan draft wizard:', e);
            }
        },

        prepareJsonPayload() {
            if (this.$refs.assignmentsJsonInput) {
                const cleanAssignments = (this.assignments || []).map(a => ({
                    user_id: a.user_id,
                    pengawas_id: a.pengawas_id || null,
                    kecamatan_id: a.kecamatan_id || null,
                    jenis_perjalanan: a.jenis_perjalanan || 'dalam_kab',
                    asal_perjalanan: a.asal_perjalanan || 'Kecamatan Wonosobo',
                    tujuan_luar_kab: a.tujuan_luar_kab || null,
                    rute_transport: Array.isArray(a.rute_tujuan_ids) ? a.rute_tujuan_ids.filter(Boolean) : [],
                    wilayah_tugas: Array.isArray(a.wilayah_tugas) ? a.wilayah_tugas.filter(w => String(w || '').trim() !== '') : [],
                    target_volume: Math.max(1, Number(a.target_volume) || 1),
                    satuan_volume: a.satuan_volume || 'Dokumen',
                    estimasi_jam_per_satuan: Number(a.estimasi_jam_per_satuan) || 1,
                    honor_per_satuan: Number(a.honor_per_satuan) || 0,
                    deadline_tugas: a.deadline_tugas || null,
                    dapat_transport: a.dapat_transport ? 1 : 0,
                    jumlah_hari_transport: Math.max(0, Number(a.jumlah_hari_transport) || 0),
                    mode_tarif: a.mode_tarif || 'matriks',
                    transport_days: (a.mode_tarif === 'fix' || a.use_per_day_matrix) ? (a.transport_days || []) : [],
                    tgl_tugas_transport: a.tgl_tugas_transport || '',
                    nominal_transport: Number(a.nominal_transport) || 0,
                }));
                this.$refs.assignmentsJsonInput.value = JSON.stringify(cleanAssignments);
            }
            if (this.$refs.pengawasAssignmentsJsonInput) {
                const cleanPengawas = (this.pengawasAssignments || []).map(p => ({
                    user_id: p.user_id,
                    kecamatan_id: p.kecamatan_id || null,
                    target_volume: Math.max(1, Number(p.target_volume) || 1),
                    satuan_volume: p.satuan_volume || 'Dokumen',
                    estimasi_jam_per_satuan: Number(p.estimasi_jam_per_satuan) || 1,
                    honor_per_satuan: Number(p.honor_per_satuan) || 0,
                    deadline_tugas: p.deadline_tugas || null,
                    wilayah_tugas: Array.isArray(p.selected_wilayahs) ? p.selected_wilayahs.join(', ') : (p.wilayah_tugas || ''),
                    dapat_transport: p.dapat_transport ? 1 : 0,
                    jumlah_hari_transport: Math.max(0, Number(p.jumlah_hari_transport) || 0),
                    mode_tarif: p.mode_tarif || 'matriks',
                    transport_days: (p.mode_tarif === 'fix' || p.use_per_day_matrix) ? (p.transport_days || []) : [],
                    jenis_perjalanan: p.jenis_perjalanan || 'dalam_kab',
                    asal_perjalanan: p.asal_perjalanan || 'Kecamatan Wonosobo',
                    tujuan_luar_kab: p.tujuan_luar_kab || null,
                    rute_transport: Array.isArray(p.rute_tujuan_ids) ? p.rute_tujuan_ids.filter(Boolean) : [],
                    tgl_tugas_transport: p.tgl_tugas_transport || '',
                    nominal_transport: Number(p.nominal_transport) || 0,
                }));
                this.$refs.pengawasAssignmentsJsonInput.value = JSON.stringify(cleanPengawas);
            }
        },

        getCardErrors(name, index, isPengawas = false) {
            if (!this.serverErrorMessages || this.serverErrorMessages.length === 0) return [];
            const needleName = (name || '').trim().toLowerCase();
            const prefix = isPengawas ? `pengawas_assignments.${index}.` : `assignments.${index}.`;
            return this.serverErrorMessages.filter(msg => {
                const lm = String(msg || '').toLowerCase();
                if (needleName !== '' && lm.includes(needleName)) return true;
                if (lm.includes(prefix)) return true;
                return false;
            });
        },

        hasCardError(name, index, isPengawas = false) {
            return this.getCardErrors(name, index, isPengawas).length > 0;
        },

        getCardErrorText(name, index, isPengawas = false) {
            return this.getCardErrors(name, index, isPengawas).join(' • ');
        },

        selectCopasCandidate(cand) {
            const { rowIdx, field } = this.copasCandidateModal;
            const row = this.copasRows[rowIdx];
            if (!row) return;
            if (field === 'pendata') {
                row.nama_pendata = cand.name;
                row.pendata_locked = true;
                row.pendata_check = {
                    status: 'matched',
                    selected: cand,
                    candidates: [cand],
                    message: cand.similarity !== undefined ? ('Dipilih manual (' + cand.similarity + '%)') : 'Dipilih manual',
                };
            } else {
                row.nama_pengawas = cand.name;
                row.pengawas_locked = true;
                row.pengawas_check = {
                    status: 'matched',
                    selected: cand,
                    candidates: [cand],
                    message: cand.similarity !== undefined ? ('Dipilih manual (' + cand.similarity + '%)') : 'Dipilih manual',
                };
            }
            this.copasCandidateModal.open = false;
            this.recomputeCopasTranslok();
        },

        recomputeCopasTranslok() {
            const mitraMap = new Map();
            const organikMap = new Map();

            const collectEntry = (key, userObj, roleLabel, wilayahLabel) => {
                if (!userObj || !userObj.id) return;
                if (userObj.tipe === 'mitra') {
                    if (!mitraMap.has(key)) {
                        mitraMap.set(key, {
                            key,
                            user: userObj,
                            roleLabel,
                            wilayahs: [],
                        });
                    }
                    if (wilayahLabel) mitraMap.get(key).wilayahs.push(wilayahLabel);
                } else {
                    if (!organikMap.has(key)) {
                        organikMap.set(key, {
                            key,
                            user: userObj,
                            name: userObj.name,
                            roleLabel,
                        });
                        if (this.copasOrganikDays[key] === undefined) {
                            this.copasOrganikDays[key] = 0;
                        }
                    }
                }
            };

            (this.copasRows || []).forEach(r => {
                const wLabel = r.wilayah_check?.valid ? (r.wilayah_check.label || '') : '';
                if (r.pendata_check?.status === 'matched' && r.pendata_check.selected) {
                    collectEntry('ppl_' + r.pendata_check.selected.id, r.pendata_check.selected, 'PPL', wLabel);
                }
                if (r.pengawas_check?.status === 'matched' && r.pengawas_check.selected) {
                    collectEntry('pml_' + r.pengawas_check.selected.id, r.pengawas_check.selected, 'PML', wLabel);
                }
            });

            const mitraList = [];
            mitraMap.forEach(item => {
                const { counts, uniqueIds } = this.extractKecamatanCounts(item.wilayahs);
                let asalId = '';
                let reason = '';
                let needsChoice = false;
                let statusText = '';

                if (uniqueIds.length === 0) {
                    statusText = 'Wilayah belum valid';
                } else if (uniqueIds.length === 1) {
                    statusText = `1 kecamatan (${this.kecamatanNamesMap[uniqueIds[0]] || ''}) • 0 hari`;
                    reason = 'single';
                } else {
                    let maxCount = 0;
                    uniqueIds.forEach(kId => {
                        if ((counts[kId] || 0) > maxCount) maxCount = counts[kId];
                    });
                    const topKecs = uniqueIds.filter(kId => (counts[kId] || 0) === maxCount);
                    const manualChoice = this.copasMitraOriginMap[item.key];

                    if (manualChoice && uniqueIds.includes(String(manualChoice))) {
                        asalId = String(manualChoice);
                        reason = 'manual';
                    } else if (topKecs.length === 1) {
                        asalId = String(topKecs[0]);
                        reason = 'dominan';
                    } else {
                        const domicileId = String(item.user?.kecamatan_id || '');
                        if (domicileId && uniqueIds.includes(domicileId)) {
                            asalId = domicileId;
                            reason = 'domisili';
                        } else {
                            needsChoice = true;
                            statusText = `Seri (${uniqueIds.map(id => this.kecamatanNamesMap[id] || id).join(', ')}) & tidak cocok domisili — wajib pilih asal`;
                        }
                    }

                    if (asalId) {
                        const destCount = uniqueIds.filter(id => id !== asalId).length;
                        const reasonText = reason === 'dominan' ? 'dominan' : (reason === 'domisili' ? 'domisili' : 'dipilih manual');
                        statusText = `Asal: ${this.kecamatanNamesMap[asalId] || asalId} (${reasonText}) • ${destCount} hari translok`;
                    }
                }

                mitraList.push({
                    key: item.key,
                    user: item.user,
                    name: item.user.name,
                    roleLabel: item.roleLabel,
                    uniqueIds,
                    counts,
                    asalId,
                    reason,
                    needsChoice,
                    statusText,
                });
            });

            this.copasMitraSummaries = mitraList;
            this.copasOrganikSummaries = Array.from(organikMap.values());
        },

        openCopasMitraOriginModal(summaryItem) {
            this.mitraOriginModal = {
                open: true,
                isCopas: true,
                copasKey: summaryItem.key,
                target: null,
                isPml: summaryItem.roleLabel === 'PML',
                petugasName: `${summaryItem.name} (${summaryItem.roleLabel})`,
                tiedKecIds: summaryItem.uniqueIds,
                selectedAsalId: summaryItem.asalId || summaryItem.uniqueIds[0] || '',
                allUniqueKecIds: summaryItem.uniqueIds,
                countsMap: summaryItem.counts,
            };
            this.$nextTick(() => { if (typeof lucide !== 'undefined') lucide.createIcons(); });
        },

        getCopasUnresolvedMitras() {
            if (!this.copasMitraTranslok) return [];
            return (this.copasMitraSummaries || []).filter(m => m.needsChoice);
        },

        canApplyCopas() {
            if (!this.copasChecked || this.copasRows.length === 0) return false;
            if (this.getCopasUnresolvedMitras().length > 0) return false;
            return this.copasRows.every(r => {
                const pOk = r.pendata_check && r.pendata_check.status === 'matched' && r.pendata_check.selected;
                const wOk = r.wilayah_check && r.wilayah_check.valid;
                const gOk = !r.pengawas_check || r.pengawas_check.status === 'empty' || (r.pengawas_check.status === 'matched' && r.pengawas_check.selected);
                return pOk && wOk && gOk;
            });
        },

        applyCopasToAssignments() {
            if (!this.canApplyCopas()) return;

            // Deteksi level wilayah dari baris pertama yang valid
            const detectedLevel = this.copasRows[0]?.wilayah_check?.level || this.levelWilayah || 'kecamatan';
            this.levelWilayah = detectedLevel;

            const grouped = new Map();
            let hasAnyPengawas = false;

            this.copasRows.forEach(r => {
                const p = r.pendata_check.selected;
                const g = r.pengawas_check?.selected || null;
                const w = r.wilayah_check;
                if (g) hasAnyPengawas = true;

                const uid = Number(p.id);
                if (!grouped.has(uid)) {
                    grouped.set(uid, {
                        petugas: p,
                        pengawas_id: g ? String(g.id) : '',
                        kecamatan_id: w.kecamatan_id || p.kecamatan_id || '',
                        wilayahs: [],
                    });
                }
                const entry = grouped.get(uid);
                if (w.label && !entry.wilayahs.includes(w.label)) {
                    entry.wilayahs.push(w.label);
                }
                if (!entry.pengawas_id && g) {
                    entry.pengawas_id = String(g.id);
                }
            });

            this.adaPengawas = hasAnyPengawas;
            this.wilayahConfirmed = true;
            this.metodeConfirmed = true;
            this.pembayaranConfirmed = true;
            this.alokasiMode = 'manual';
            this.pengawasMode = 'manual';

            const nextAssignments = [];
            const nextSelectedIds = [];
            const nextSelectedMap = {};
            const mitraSummaryMap = new Map((this.copasMitraSummaries || []).map(m => [m.key, m]));
            const pmlPresets = {};

            grouped.forEach((entry, uid) => {
                nextSelectedIds.push(uid);
                nextSelectedMap[uid] = entry.petugas;
                const assignObj = {
                    user_id: uid,
                    petugas: {
                        ...entry.petugas,
                        workload: { total_jam: 0, total_honor: 0 },
                    },
                    pengawas_id: entry.pengawas_id,
                    kecamatan_id: entry.kecamatan_id,
                    wilayah_tugas: entry.wilayahs.length > 0 ? entry.wilayahs : [''],
                    target_volume: Math.max(1, entry.wilayahs.length),
                    satuan_volume: this.defaultSatuanVolume,
                    estimasi_jam_per_satuan: this.defaultEstimasiJam,
                    honor_per_satuan: this.defaultHonorSatuan,
                    deadline_tugas: this.defaultDeadline,
                    dapat_transport: false,
                    jumlah_hari_transport: 0,
                    mode_tarif: 'matriks',
                    transport_days: [],
                    jenis_perjalanan: 'dalam_kab',
                    asal_kec_id: this.defaultWonosoboId,
                    asal_perjalanan: 'Kecamatan Wonosobo',
                    tujuan_luar_kab: '',
                    rute_tujuan_ids: [entry.kecamatan_id ? String(entry.kecamatan_id) : ''],
                    rute_summary: '',
                    rute_raw_total: 0,
                    tgl_tugas_transport: '',
                    nominal_transport: 150000,
                };

                if (entry.petugas?.tipe === 'mitra' && this.copasMitraTranslok) {
                    const mSum = mitraSummaryMap.get('ppl_' + uid);
                    if (mSum && mSum.uniqueIds.length > 1 && mSum.asalId) {
                        this.applyMitraOriginChoice(assignObj, mSum.asalId, mSum.uniqueIds, mSum.counts, false, mSum.reason);
                    } else if (mSum && mSum.uniqueIds.length === 1) {
                        assignObj.dapat_transport = false;
                        assignObj.jumlah_hari_transport = 0;
                        assignObj.nominal_transport = 0;
                        assignObj.mitra_translok_note = mSum.statusText;
                    }
                } else if (entry.petugas?.tipe !== 'mitra') {
                    const orgDays = Math.max(0, Number(this.copasOrganikDays['ppl_' + uid] || 0));
                    assignObj.dapat_transport = orgDays > 0;
                    assignObj.jumlah_hari_transport = orgDays;
                    if (orgDays > 0) {
                        this.recalculateTransport(assignObj);
                    }
                }

                nextAssignments.push(assignObj);
            });

            (this.copasMitraSummaries || []).forEach(mSum => {
                if (mSum.roleLabel !== 'PML') return;
                const pid = String(mSum.user.id);
                if (!this.copasMitraTranslok) return;
                if (mSum.uniqueIds.length > 1 && mSum.asalId) {
                    pmlPresets[pid] = {
                        mode: 'mitra_auto',
                        asalId: mSum.asalId,
                        uniqueIds: mSum.uniqueIds,
                        counts: mSum.counts,
                        reason: mSum.reason,
                    };
                } else if (mSum.uniqueIds.length === 1) {
                    pmlPresets[pid] = { mode: 'mitra_zero', note: mSum.statusText };
                }
            });
            (this.copasOrganikSummaries || []).forEach(org => {
                if (org.roleLabel !== 'PML') return;
                const pid = String(org.user.id);
                pmlPresets[pid] = {
                    mode: 'organik',
                    hari: Math.max(0, Number(this.copasOrganikDays[org.key] || 0)),
                };
            });

            this.copasPmlTranslokPresets = pmlPresets;
            this.selectedPetugasIds = nextSelectedIds;
            this.selectedPetugasMap = nextSelectedMap;
            this.assignments = nextAssignments;
            this.step = 3;
            this.saveWizardDraft();
            this.$nextTick(() => lucide.createIcons());
        }
    }
}
</script>
@endsection
