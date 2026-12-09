@extends('layouts.app')

@section('title', 'No Surat - Administrasi')

@section('content')
<div x-data="noSuratPage()" class="max-w-full mx-auto space-y-5">
    {{-- Header & Action Bar --}}
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 space-y-5">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5">
                <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-50 to-sky-50 text-indigo-600 border border-indigo-200/70 shadow-2xs shrink-0">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                </span>
                <div>
                    <h1 class="text-lg font-bold text-slate-800 tracking-tight">Penomoran Surat Administrasi</h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Terbagi menjadi 5 jenis nomor surat dengan basis Kode Klasifikasi Arsip BPS &amp; jeda sisipan (+5 nomor/hari kerja) untuk Surat Tugas.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border bg-emerald-50 text-emerald-700 border-emerald-200/80">
                    <i data-lucide="file-check-2" class="w-3.5 h-3.5"></i>
                    <span>Hari Ini: {{ $todayUsed }} nomor terbit</span>
                </span>

                <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl shadow-xs transition-all duration-200 hover:-translate-y-0.5 cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Ambil {{ $catalog[$jenis]['label'] }}</span>
                </button>
            </div>
        </div>

        {{-- 5 Tab Jenis Nomor Surat --}}
        <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2">
            @foreach($catalog as $key => $meta)
                <a href="{{ route('administrasi.no-surat.index', ['jenis' => $key, 'tahun' => $tahun]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all duration-200 {{ $jenis === $key ? 'bg-slate-800 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/70' }}">
                    <span>{{ $meta['short'] }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $jenis === $key ? 'bg-white/20 text-white' : 'bg-white text-slate-500 border border-slate-200/70' }}">
                        {{ $countsByJenis[$key] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Info Format & Filter --}}
        <div class="pt-3 border-t border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100 font-semibold">
                    Format: <span class="font-mono">{{ $catalog[$jenis]['format'] }}</span>
                </span>
                <span>Contoh: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono">{{ $catalog[$jenis]['contoh'] }}</code></span>
                <span class="text-slate-400">&middot; {{ $kodeArsipCount }} Kode Arsip tersedia</span>
            </div>

            <form method="GET" action="{{ route('administrasi.no-surat.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                <select name="tahun" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-semibold text-slate-700">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>
                <input type="date" name="tanggal" value="{{ $tanggalFilter }}" title="Filter Tanggal Surat" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor, perihal, kode..." class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-w-[190px] focus:bg-white focus:outline-none">
                <button type="submit" class="px-3.5 py-2 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer">Filter</button>
                @if($tanggalFilter || $search !== '')
                    <a href="{{ route('administrasi.no-surat.index', ['jenis' => $jenis, 'tahun' => $tahun]) }}" class="px-3 py-2 text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200/70 rounded-xl">Reset</a>
                @endif
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Nomor Surat --}}
    <div data-reveal-delay="80" class="reveal-on-scroll bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-4">No. Urut</th>
                        <th class="py-3.5 px-4">Nomor Surat</th>
                        <th class="py-3.5 px-4">Tanggal Surat</th>
                        @if($jenis === 'surat_tugas')
                            <th class="py-3.5 px-4">Kode / SPD / Jadwal</th>
                        @elseif($jenis === 'surat_keluar' || $jenis === 'pengadaan')
                            <th class="py-3.5 px-4">Penerima / Penyedia</th>
                        @elseif($jenis === 'permintaan_bos')
                            <th class="py-3.5 px-4">Tipe Form</th>
                        @endif
                        <th class="py-3.5 px-4 min-w-[240px]">Perihal / Uraian</th>
                        <th class="py-3.5 px-4">Pemohon &amp; Tim</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($noSurats as $item)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-bold text-slate-500">#{{ $item->nomor_urut }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-800 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200/80">{{ $item->nomor_lengkap }}</span>
                                    <button type="button"
                                        @click="copyNomor(@js($item->nomor_lengkap), {{ $item->id }})"
                                        class="p-1.5 rounded-lg border border-slate-200 text-slate-500 hover:text-indigo-700 hover:bg-indigo-50 transition cursor-pointer"
                                        title="Salin nomor surat">
                                        <i x-show="copiedId !== {{ $item->id }}" data-lucide="copy" class="w-3.5 h-3.5"></i>
                                        <i x-show="copiedId === {{ $item->id }}" x-cloak data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-600 font-medium">
                                {{ $item->tanggal_surat?->translatedFormat('d M Y') }}
                            </td>
                            @if($jenis === 'surat_tugas')
                                <td class="py-3.5 px-4 text-[11px] text-slate-600 space-y-0.5">
                                    <div>
                                        <span class="px-2 py-0.5 rounded-md font-semibold {{ $item->kode_arsip === 'KP.650' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700' }}">
                                            {{ $item->kode_arsip ?: '-' }}
                                        </span>
                                    </div>
                                    @if($item->no_spd)
                                        <div class="text-slate-500">SPD: <span class="font-mono">{{ $item->no_spd }}</span></div>
                                    @endif
                                    @if($item->jadwal_st)
                                        <div class="text-slate-400">Jadwal: {{ $item->jadwal_st }}</div>
                                    @endif
                                </td>
                            @elseif($jenis === 'surat_keluar' || $jenis === 'pengadaan')
                                <td class="py-3.5 px-4 text-slate-700">
                                    <div class="font-semibold">{{ $item->tujuan_penerima ?: '-' }}</div>
                                    @if($item->tipe_dokumen)
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/70">{{ $item->tipe_dokumen }}</span>
                                    @endif
                                </td>
                            @elseif($jenis === 'permintaan_bos')
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">{{ $item->kode_arsip ?: '-' }}</span>
                                </td>
                            @endif
                            <td class="py-3.5 px-4 text-slate-700">
                                <p class="font-medium leading-relaxed">{{ $item->perihal }}</p>
                                @if($item->subKegiatan)
                                    <a href="{{ route('kegiatan.periode.show', $item->subKegiatan->periode_kegiatan_id) }}"
                                       class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200/70 hover:bg-sky-100 transition">
                                        <i data-lucide="link-2" class="w-3 h-3"></i>
                                        <span>{{ $item->subKegiatan->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} &middot; {{ $item->subKegiatan->nama }}</span>
                                    </a>
                                @elseif($item->is_unused)
                                    <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                        <span>Tidak Digunakan Lagi (Kegiatan Dihapus)</span>
                                    </span>
                                @endif
                                @if($item->keterangan)
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $item->keterangan }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-[11px]">
                                <div class="font-semibold text-slate-700">{{ $item->user?->name ?? '-' }}</div>
                                <div class="text-slate-400">{{ $item->timKerja?->nama ?? 'Umum' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                                @if(auth()->user()->hasRole('admin') || (int) $item->user_id === (int) auth()->id())
                                    <button type="button" @click="openEdit({{ json_encode($item) }})"
                                        class="px-2.5 py-1 text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100 hover:bg-indigo-100 rounded-lg cursor-pointer transition">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('administrasi.no-surat.destroy', $item) }}" class="inline"
                                          onsubmit="return optimaConfirm(event, 'Hapus nomor surat {{ $item->nomor_lengkap }}?', 'Hapus Nomor Surat')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg cursor-pointer transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-4 text-center text-slate-400">
                                Belum ada data {{ $catalog[$jenis]['label'] }} untuk tahun {{ $tahun }}. Klik tombol <strong>Ambil {{ $catalog[$jenis]['label'] }}</strong> untuk membuat nomor baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($noSurats->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100">
                {{ $noSurats->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Ambil Nomor Surat Baru --}}
    <div x-show="openCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-slate-100 overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 bg-gradient-to-r from-indigo-50/90 via-sky-50/60 to-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-md bg-indigo-100 text-indigo-700">{{ $catalog[$jenis]['label'] }}</span>
                    <h3 class="text-sm font-bold text-slate-800 mt-0.5">Ambil Nomor Surat Otomatis</h3>
                </div>
                <button type="button" @click="openCreateModal = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('administrasi.no-surat.store') }}" class="p-6 space-y-4 text-xs overflow-y-auto flex-1">
                @csrf
                <input type="hidden" name="jenis" value="{{ $jenis }}">

                {{-- Tanggal & Status Kuota Real-Time --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" x-model="form.tanggal_surat" @change="checkQuota()" required
                               class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                    </div>
                    <div class="p-3 rounded-2xl border text-xs space-y-1"
                         :class="quotaInfo.error_message ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50/70 border-emerald-200 text-emerald-800'">
                        <span class="text-[10px] font-bold uppercase tracking-wider block">Status Tanggal Dipilih</span>
                        <div class="font-bold text-sm" x-text="quotaInfo.used + ' nomor sudah terbit'"></div>
                        <div class="text-[11px]" x-text="quotaInfo.error_message ? quotaInfo.error_message : 'Tersedia (tanpa batas kuota)'"></div>
                        <div x-show="quotaInfo.range_label" x-cloak class="text-[11px] font-mono font-bold text-indigo-700" x-text="quotaInfo.range_label"></div>
                    </div>
                </div>

                {{-- Live Preview Nomor Surat --}}
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Perkiraan Nomor Surat Berikutnya</span>
                        <span class="font-mono font-bold text-sm text-indigo-700" x-text="quotaInfo.preview_nomor || '-'"></span>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-semibold text-slate-600" x-text="'Urut #' + (quotaInfo.next_urut || 1)"></span>
                </div>

                {{-- Field Khusus Per Jenis --}}
                @if($jenis === 'surat_tugas')
                    <div class="space-y-2">
                        <label class="block font-semibold text-slate-700">Kode Arsip Surat Tugas</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="selectKodePreset('KP.650', 'Surat Tugas Pegawai Organik')"
                                :class="form.kode_arsip === 'KP.650' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200'"
                                class="px-3 py-1.5 rounded-xl border text-[11px] font-bold transition cursor-pointer">
                                KP.650 (Organik)
                            </button>
                            <button type="button" @click="selectKodePreset('KP.200', 'Surat Tugas Mitra / Non Organik')"
                                :class="form.kode_arsip === 'KP.200' ? 'bg-sky-600 text-white border-sky-600' : 'bg-sky-50 text-sky-800 border-sky-200'"
                                class="px-3 py-1.5 rounded-xl border text-[11px] font-bold transition cursor-pointer">
                                KP.200 (Mitra / Non Organik)
                            </button>
                        </div>
                    </div>
                @endif

                @if($jenis === 'permintaan_bos')
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Tipe Form BOS (Kamus)</label>
                        <select name="kode_arsip" x-model="form.kode_arsip" @change="checkQuota()" required
                                class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                            @foreach($tipeFormBos as $kode => $desc)
                                <option value="{{ $kode }}">{{ $kode }} &mdash; {{ $desc }}</option>
                            @endforeach
                        </select>
                    </div>
                @elseif($jenis === 'pengadaan')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">Jenis Dokumen Pengadaan</label>
                            <select name="tipe_dokumen" x-model="form.tipe_dokumen" @change="if (form.tipe_dokumen === 'BAST' && !form.kode_arsip) form.kode_arsip = 'PL.714'; checkQuota();"
                                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                                <option value="Surat Pengadaan">Surat Pengadaan (B-X/33070/KODE/TAHUN)</option>
                                <option value="BAST">BAST (B-X/33070/PL.714/TAHUN)</option>
                                <option value="SPK-MB">SPK-MB (X/SPK-MB/TAHUN)</option>
                                <option value="BAPP-MB">BAPP-MB (X/BAPP-MB/TAHUN)</option>
                                <option value="BAST-MB">BAST-MB (X/BAST-MB/TAHUN)</option>
                                <option value="BAP-MB">BAP-MB (X/BAP-MB/TAHUN)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">Nama Penerima / Penyedia</label>
                            <input type="text" name="tujuan_penerima" x-model="form.tujuan_penerima" placeholder="Opsional"
                                   class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                        </div>
                    </div>
                @endif

                @if(in_array($jenis, ['surat_tugas', 'surat_keluar', 'pengadaan'], true))
                    <div class="relative" x-show="form.tipe_dokumen === '' || form.tipe_dokumen === 'Surat Pengadaan' || form.tipe_dokumen === 'BAST'">
                        <label class="block font-semibold text-slate-700 mb-1.5">Cari Kode Klasifikasi Arsip</label>
                        <input type="text" name="kode_arsip" x-model="form.kode_arsip"
                               @input="searchKodeArsip(); checkQuota()"
                               @focus="searchKodeArsip()"
                               @click.outside="arsipOpen = false"
                               placeholder="Ketik kode atau uraian (mis. KP.200, VS.220, PR.700, PL.714)..."
                               class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-mono font-semibold">
                        <div x-show="arsipOpen && arsipSuggestions.length > 0" x-cloak
                             class="absolute z-40 left-0 right-0 mt-1 max-h-52 overflow-y-auto bg-white rounded-2xl border border-slate-200 shadow-xl divide-y divide-slate-100">
                            <template x-for="sug in arsipSuggestions" :key="sug.kode">
                                <div @click="pickKodeArsip(sug)" class="px-3.5 py-2 hover:bg-indigo-50/70 cursor-pointer">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono font-bold text-indigo-700" x-text="sug.kode"></span>
                                        <span class="text-[10px] text-slate-400 truncate" x-text="sug.kategori"></span>
                                    </div>
                                    <p class="text-[11px] text-slate-700 mt-0.5" x-text="sug.uraian"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif

                @if($jenis === 'surat_keluar')
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Alamat / Instansi Penerima</label>
                        <input type="text" name="tujuan_penerima" x-model="form.tujuan_penerima" placeholder="Contoh: BPS Provinsi Jawa Tengah / Pegawai"
                               class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                    </div>
                @endif

                @if($jenis === 'surat_tugas')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">No. SPD (jika ada)</label>
                            <input type="text" name="no_spd" x-model="form.no_spd" placeholder="Opsional"
                                   class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1.5">Jadwal ST</label>
                            <input type="text" name="jadwal_st" x-model="form.jadwal_st" placeholder="Contoh: 1-10 Jan 2026"
                                   class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Kaitkan ke Tahapan Kegiatan (Opsional)</label>
                    <select name="sub_kegiatan_id" x-model="form.sub_kegiatan_id" @change="onSelectTahapan()"
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                        <option value="">- Tidak dikaitkan ke tahapan -</option>
                        @foreach($tahapans as $tahap)
                            <option value="{{ $tahap->id }}">
                                {{ $tahap->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} ({{ $tahap->periodeKegiatan?->nama_periode ?? '-' }}) &mdash; {{ $tahap->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tim Kerja</label>
                    <select name="tim_kerja_id" x-model="form.tim_kerja_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                        <option value="">- Umum / Lintas Tim -</option>
                        @foreach($timKerjas as $tim)
                            <option value="{{ $tim->id }}">{{ $tim->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Perihal / Deskripsi Surat</label>
                    <textarea name="perihal" x-model="form.perihal" rows="3" required placeholder="Tuliskan perihal / uraian kegiatan surat..."
                              class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white"></textarea>
                </div>

                <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                    <button type="button" @click="openCreateModal = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-semibold cursor-pointer">Batal</button>
                    <button type="submit" :disabled="quotaInfo.is_full"
                            :class="quotaInfo.is_full ? 'bg-slate-300 cursor-not-allowed' : 'bg-slate-800 hover:bg-slate-900 cursor-pointer'"
                            class="px-5 py-2.5 rounded-xl text-white font-semibold transition">
                        Simpan &amp; Ambil Nomor
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Nomor Surat --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4 sm:p-6">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl border border-slate-100" x-if="editItem">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="text-[10px] font-bold uppercase text-indigo-600">Edit Detail Surat</span>
                    <h3 class="text-sm font-bold text-slate-800 font-mono" x-text="editItem.nomor_lengkap"></h3>
                </div>
                <button type="button" @click="editItem = null" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <form method="POST" :action="'{{ url('/administrasi/no-surat') }}/' + editItem.id" class="space-y-3 text-xs">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-semibold text-slate-700">Nomor Surat</label>
                            <button type="button" @click="editItem.canEditNomor = !editItem.canEditNomor"
                                class="text-[10px] font-bold px-2 py-0.5 rounded-md cursor-pointer transition"
                                :class="editItem.canEditNomor ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200'">
                                <span x-text="editItem.canEditNomor ? 'Kunci' : 'Edit'"></span>
                            </button>
                        </div>
                        <input type="text" name="nomor_lengkap" x-model="editItem.nomor_lengkap" :readonly="!editItem.canEditNomor" required
                            :class="editItem.canEditNomor ? 'bg-white text-slate-800' : 'bg-slate-100 text-slate-600 cursor-not-allowed'"
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" x-model="editItem.tanggal_surat" required
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white font-semibold">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kaitkan ke Tahapan Kegiatan (Opsional)</label>
                    <select name="sub_kegiatan_id" x-model="editItem.sub_kegiatan_id" class="w-full border border-slate-200 rounded-xl px-3.5 py-2 bg-white">
                        <option value="">- Tidak dikaitkan ke tahapan -</option>
                        @foreach($tahapans as $tahap)
                            <option value="{{ $tahap->id }}">
                                {{ $tahap->periodeKegiatan?->masterKegiatan?->nama ?? '-' }} ({{ $tahap->periodeKegiatan?->nama_periode ?? '-' }}) &mdash; {{ $tahap->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Penerima / Tujuan</label>
                    <input type="text" name="tujuan_penerima" x-model="editItem.tujuan_penerima" class="w-full border border-slate-200 rounded-xl px-3.5 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Perihal / Uraian</label>
                    <textarea name="perihal" x-model="editItem.perihal" rows="3" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2"></textarea>
                </div>
                @if($jenis === 'surat_tugas')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">No. SPD</label>
                            <input type="text" name="no_spd" x-model="editItem.no_spd" class="w-full border border-slate-200 rounded-xl px-3.5 py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Jadwal ST</label>
                            <input type="text" name="jadwal_st" x-model="editItem.jadwal_st" class="w-full border border-slate-200 rounded-xl px-3.5 py-2">
                        </div>
                    </div>
                @endif
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" x-model="editItem.keterangan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="editItem = null" class="px-4 py-2 rounded-xl border border-slate-200 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 text-white font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Pengaturan Kuota Per Tanggal (Admin) --}}
    @if(auth()->user()->hasRole('admin'))
    <div x-show="openQuotaModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-100">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">Pengaturan Kuota Harian ({{ $catalog[$jenis]['label'] }})</h3>
                <button type="button" @click="openQuotaModal = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('administrasi.no-surat.quota') }}" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Maksimal Nomor per Tanggal</label>
                    <input type="number" name="kuota_per_tanggal" value="{{ $quotaPerTanggal }}" min="1" max="500" required
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 font-bold text-slate-800">
                    <p class="text-[11px] text-slate-400 mt-1">Standar default adalah 20 nomor per hari kerja.</p>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="openQuotaModal = false" class="px-4 py-2 rounded-xl border border-slate-200 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 text-white font-semibold cursor-pointer">Simpan Kuota</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
window.noSuratPage = function () {
    const jenis = @js($jenis);
    const defaultKode = jenis === 'surat_tugas'
        ? 'KP.200'
        : (jenis === 'permintaan_bos' ? 'UPH' : (jenis === 'pengadaan' ? 'PL.714' : ''));
    const tahapMap = @json($tahapans->mapWithKeys(fn ($t) => [
        $t->id => [
            'label' => ($t->periodeKegiatan?->masterKegiatan?->nama ?? '') . ' - ' . $t->nama,
            'tim_kerja_id' => $t->tim_kerja_id ?: ($t->periodeKegiatan?->masterKegiatan?->tim_kerja_id ?? ''),
        ]
    ]));

    return {
        openCreateModal: false,
        openQuotaModal: false,
        editItem: null,
        copiedId: null,
        arsipOpen: false,
        arsipSuggestions: [],
        arsipTimer: null,
        quotaInfo: {
            used: {{ $todayUsed }},
            quota: {{ $quotaPerTanggal }},
            remaining: {{ max(0, $quotaPerTanggal - $todayUsed) }},
            is_full: {{ $todayUsed >= $quotaPerTanggal ? 'true' : 'false' }},
            next_urut: 1,
            preview_nomor: '',
        },
        form: {
            tanggal_surat: @js($today),
            kode_arsip: defaultKode,
            tipe_dokumen: jenis === 'pengadaan' ? 'BAST' : '',
            tujuan_penerima: '',
            no_spd: '',
            jadwal_st: '',
            tim_kerja_id: '',
            sub_kegiatan_id: '',
            perihal: '',
        },
        onSelectTahapan() {
            const info = tahapMap[this.form.sub_kegiatan_id];
            if (!info) return;
            if (info.tim_kerja_id && !this.form.tim_kerja_id) {
                this.form.tim_kerja_id = String(info.tim_kerja_id);
            }
            if (!this.form.perihal.trim() && info.label) {
                this.form.perihal = info.label;
            }
        },
        openCreate() {
            this.openCreateModal = true;
            this.checkQuota();
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        openEdit(item) {
            this.editItem = {
                id: item.id,
                nomor_lengkap: item.nomor_lengkap,
                canEditNomor: false,
                tanggal_surat: item.tanggal_surat ? String(item.tanggal_surat).substring(0, 10) : '',
                tujuan_penerima: item.tujuan_penerima || '',
                perihal: item.perihal || '',
                no_spd: item.no_spd || '',
                jadwal_st: item.jadwal_st || '',
                sub_kegiatan_id: item.sub_kegiatan_id ? String(item.sub_kegiatan_id) : '',
                keterangan: item.keterangan || '',
            };
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        selectKodePreset(kode, desc) {
            this.form.kode_arsip = kode;
            this.arsipOpen = false;
            this.checkQuota();
        },
        searchKodeArsip() {
            clearTimeout(this.arsipTimer);
            const q = (this.form.kode_arsip || '').trim();
            this.arsipTimer = setTimeout(() => {
                const url = '{{ route('administrasi.no-surat.kode-arsip') }}?q=' + encodeURIComponent(q);
                fetch(url)
                    .then(r => r.json())
                    .then(data => {
                        this.arsipSuggestions = data;
                        this.arsipOpen = true;
                    })
                    .catch(() => {});
            }, 200);
        },
        pickKodeArsip(sug) {
            this.form.kode_arsip = sug.kode;
            this.arsipOpen = false;
            this.checkQuota();
        },
        checkQuota() {
            const params = new URLSearchParams({
                jenis: jenis,
                tanggal: this.form.tanggal_surat || @js($today),
                kode_arsip: this.form.kode_arsip || '',
                tipe_dokumen: this.form.tipe_dokumen || '',
            });
            fetch('{{ route('administrasi.no-surat.quota-check') }}?' + params.toString())
                .then(r => r.json())
                .then(data => {
                    this.quotaInfo = data;
                })
                .catch(() => {});
        },
        copyNomor(text, id) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            }
            this.copiedId = id;
            setTimeout(() => {
                if (this.copiedId === id) this.copiedId = null;
            }, 1500);
        },
    };
};
</script>
@endpush
