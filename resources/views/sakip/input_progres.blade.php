@extends('layouts.app')

@section('title', 'SAKIP — Input Progres')
@section('breadcrumb', 'SAKIP / Input Progres')

@section('content')
<div class="max-w-7xl mx-auto space-y-6" x-data="sakipInputPage()" x-init="init()">
    {{-- Header & Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[11px] font-bold uppercase tracking-wider">SAKIP</span>
                    <span class="text-xs text-slate-400">Tahun {{ $selectedTahun }}</span>
                </div>
                <h1 class="text-xl font-bold text-slate-900 mt-1">Input Progres &amp; Manajemen Risiko (Per Periode)</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pilih periode kegiatan untuk mengisi kendala, solusi, bukti dukung, serta identifikasi risiko dan mitigasi.</p>
            </div>
            <a href="{{ route('sakip.monitoring', ['tahun' => $selectedTahun]) }}"
               class="inline-flex items-center justify-center gap-2 h-9 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition self-start lg:self-auto">
                <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i>
                <span>Lihat Monitoring</span>
            </a>
        </div>

        <form method="GET" action="{{ route('sakip.input-progres') }}" class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <select name="tahun" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                @foreach($years as $y)
                    <option value="{{ $y }}" {{ (int) $selectedTahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endforeach
            </select>
            <select name="tim_kerja_id" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <option value="">Semua Tim Kerja</option>
                @foreach($timKerjas as $tk)
                    <option value="{{ $tk->id }}" {{ request('tim_kerja_id') == $tk->id ? 'selected' : '' }}>
                        {{ $tk->nama }} {{ $tk->kode ? '(' . $tk->kode . ')' : '' }}
                    </option>
                @endforeach
            </select>
            <select name="status" class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <option value="">Semua Status</option>
                <option value="Belum" {{ request('status') === 'Belum' ? 'selected' : '' }}>Belum</option>
                <option value="Sedang" {{ request('status') === 'Sedang' ? 'selected' : '' }}>Sedang</option>
                <option value="Sudah" {{ request('status') === 'Sudah' ? 'selected' : '' }}>Sudah</option>
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kegiatan..."
                   class="h-9 px-3 rounded-xl border border-slate-200 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition cursor-pointer">
                    Filter
                </button>
                @if(request()->hasAny(['tim_kerja_id', 'status', 'search']))
                    <a href="{{ route('sakip.input-progres', ['tahun' => $selectedTahun]) }}"
                       class="h-9 px-3 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 inline-flex items-center">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Periode Kegiatan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5 min-w-[230px]">Kegiatan &amp; Periode</th>
                        <th class="py-3.5 px-4 min-w-[250px]">Progres Otomatis</th>
                        <th class="py-3.5 px-4 w-24">Status</th>
                        <th class="py-3.5 px-4 min-w-[160px]">Risiko &amp; Mitigasi</th>
                        <th class="py-3.5 px-5 w-40 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        @php
                            $stBadge = match($item['status']) {
                                'Sudah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'Sedang' => 'bg-sky-50 text-sky-700 border-sky-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                            $mitBadge = match($item['status_mitigasi']) {
                                'sudah' => ['Sudah', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'sedang' => ['Sedang', 'bg-amber-50 text-amber-700 border-amber-200'],
                                default => ['Belum', 'bg-slate-100 text-slate-600 border-slate-200'],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            <td class="py-4 px-5">
                                <div class="font-bold text-slate-800">{{ $item['nama_singkat'] }} &middot; {{ $item['nama_periode'] }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $item['tim_nama'] }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $item['rentang_tanggal'] }}</div>
                            </td>
                            <td class="py-4 px-4 space-y-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $item['progres_persen'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                                             style="width: {{ min(100, max(0, $item['progres_persen'])) }}%"></div>
                                    </div>
                                    <span class="font-bold text-slate-700 w-11 text-right">{{ $item['progres_persen'] }}%</span>
                                </div>
                                @if(!empty($item['breakdown']))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($item['breakdown'] as $bd)
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium">
                                                {{ $bd['jenis'] }}: {{ $bd['done'] }}/{{ $bd['total'] }} ({{ $bd['contrib'] }}%)
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-semibold {{ $stBadge }}">
                                    {{ $item['status'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 space-y-1">
                                @if($item['has_risiko'])
                                    @if($item['level_risiko'])
                                        <span class="inline-flex px-2 py-0.5 rounded-md border text-[10px] font-semibold {{ $item['level_risiko']['badge'] }}">
                                            Skor: {{ $item['skor_risiko'] }} ({{ $item['level_risiko']['label'] }})
                                        </span>
                                    @endif
                                    <div>
                                        <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $mitBadge[1] }}">
                                            Mitigasi: {{ $mitBadge[0] }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">Belum ada risiko</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-right">
                                <button type="button" @click="openModal({{ $item['periode_id'] }})"
                                        class="inline-flex items-center gap-1.5 h-8 px-3.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-semibold transition cursor-pointer">
                                    <i data-lucide="edit-3" class="w-3 h-3"></i>
                                    <span>{{ $item['sakip'] ? 'Edit Progres' : 'Input Progres' }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-6 text-center text-xs text-slate-400">
                                Tidak ada periode kegiatan ditemukan untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Input Progres & Manajemen Risiko --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-slate-900/50 backdrop-blur-[2px]"
         @keydown.escape.window="modalOpen = false">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden"
             @click.outside="modalOpen = false">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70 shrink-0">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600">Input Progres &amp; Risiko SAKIP</span>
                    <h3 class="text-base font-bold text-slate-900" x-text="form.title"></h3>
                </div>
                <button type="button" @click="modalOpen = false"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center cursor-pointer">
                    &times;
                </button>
            </div>

            <form :action="form.action" method="POST" novalidate @submit.prevent="submitForm($event)" x-ref="sakipForm" class="flex-1 overflow-y-auto p-6 space-y-5">
                @csrf

                {{-- Alert Validasi --}}
                <template x-if="validationErrors.length > 0">
                    <div x-ref="errorBox" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                            <span>Mohon lengkapi semua kolom wajib sebelum menyimpan:</span>
                        </div>
                        <ul class="list-disc list-inside text-[11px] space-y-0.5">
                            <template x-for="(err, eIdx) in validationErrors" :key="eIdx">
                                <li x-text="err"></li>
                            </template>
                        </ul>
                    </div>
                </template>

                {{-- Informasi Periode & Progres Otomatis (Non-Editable) --}}
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-3 border-b border-slate-200/70">
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Rentang Tanggal Periode</span>
                            <span class="text-xs font-semibold text-slate-800 mt-0.5 block" x-text="form.rentang_tanggal"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Status Kegiatan</span>
                            <div class="mt-0.5 flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                      :class="form.status === 'Sudah' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (form.status === 'Sedang' ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-slate-100 text-slate-600 border-slate-200')"
                                      x-text="form.status"></span>
                                <span class="text-xs font-bold text-indigo-700" x-text="form.progres_persen + '%'"></span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(bd, idx) in form.breakdown" :key="idx">
                            <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600 text-[10px] font-medium"
                                  x-text="`${bd.jenis}: ${bd.done}/${bd.total} (${bd.contrib}%)`"></span>
                        </template>
                    </div>
                </div>

                {{-- Kendala, Solusi, Link Bukti --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kendala <span class="text-rose-500">*</span></label>
                    <textarea name="kendala" rows="3" x-model="form.kendala" @input="clearFieldError('kendala')"
                              :class="fieldClass('kendala')"
                              placeholder="Contoh: Penyesuaian jadwal OPD dan kelengkapan metadata."
                              class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Solusi / Tindak Lanjut <span class="text-rose-500">*</span></label>
                    <textarea name="solusi" rows="3" x-model="form.solusi" @input="clearFieldError('solusi')"
                              :class="fieldClass('solusi')"
                              placeholder="Contoh: Koordinasi ulang dengan OPD; verifikasi metadata dan dokumentasi pembinaan."
                              class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Link Bukti Dukung <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="link_bukti_dukung" x-model="form.link_bukti_dukung" placeholder="https://..."
                           class="w-full h-10 px-3.5 rounded-xl border border-slate-200 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                </div>

                {{-- Manajemen Risiko dan Mitigasi --}}
                <div class="pt-3 border-t border-slate-200 space-y-4">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">Manajemen Risiko dan Mitigasi</h4>
                        <p class="text-[11px] text-slate-500">Identifikasi risiko yang dapat menghambat pencapaian target kegiatan, nilai tingkat risikonya, dan tetapkan pengendalian.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Uraian Risiko <span class="text-rose-500">*</span></label>
                        <textarea name="uraian_risiko" rows="2" x-model="form.uraian_risiko" @input="clearFieldError('uraian_risiko')"
                                  :class="fieldClass('uraian_risiko')"
                                  placeholder="Contoh: Keterlambatan penyampaian data menyebabkan proses validasi dan publikasi tidak sesuai jadwal."
                                  class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Penyebab Risiko <span class="text-rose-500">*</span></label>
                            <textarea name="penyebab_risiko" rows="2" x-model="form.penyebab_risiko" @input="clearFieldError('penyebab_risiko')"
                                      :class="fieldClass('penyebab_risiko')"
                                      placeholder="Contoh: Koordinasi belum optimal; PIC berubah."
                                      class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Dampak Risiko <span class="text-rose-500">*</span></label>
                            <textarea name="dampak_risiko" rows="2" x-model="form.dampak_risiko" @input="clearFieldError('dampak_risiko')"
                                      :class="fieldClass('dampak_risiko')"
                                      placeholder="Contoh: Target waktu penyelesaian kegiatan tidak tercapai."
                                      class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Kemungkinan (1–5) <span class="text-rose-500">*</span></label>
                            <select name="kemungkinan" x-model.number="form.kemungkinan" @change="clearFieldError('kemungkinan')"
                                    :class="fieldClass('kemungkinan')"
                                    class="w-full h-10 px-3 rounded-xl border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2">
                                <option value="">Pilih Kemungkinan...</option>
                                @foreach($skalaLabels as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Dampak (1–5) <span class="text-rose-500">*</span></label>
                            <select name="dampak" x-model.number="form.dampak" @change="clearFieldError('dampak')"
                                    :class="fieldClass('dampak')"
                                    class="w-full h-10 px-3 rounded-xl border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2">
                                <option value="">Pilih Dampak...</option>
                                @foreach($skalaLabels as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <template x-if="inherentInfo">
                        <div class="text-xs flex items-center gap-2">
                            <span class="text-slate-500 font-medium">Skor Risiko Inheren:</span>
                            <span class="px-2.5 py-0.5 rounded-md border font-semibold" :class="inherentInfo.badge" x-text="inherentInfo.text"></span>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Mitigasi / Rencana Pengendalian <span class="text-rose-500">*</span></label>
                            <textarea name="rencana_mitigasi" rows="3" x-model="form.rencana_mitigasi" @input="clearFieldError('rencana_mitigasi')"
                                      :class="fieldClass('rencana_mitigasi')"
                                      placeholder="Contoh: Menetapkan batas waktu penyampaian, melakukan pengingat berkala, dan eskalasi bila terlambat."
                                      class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                        </div>
                        <div class="relative">
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">PIC Mitigasi (Tim Kerja) <span class="text-rose-500">*</span></label>
                            <input type="text" name="pic_mitigasi" x-model="form.pic_mitigasi" autocomplete="off"
                                   @focus="showPicList = true"
                                   @input="showPicList = true; clearFieldError('pic_mitigasi')"
                                   @click.away="showPicList = false"
                                   :class="fieldClass('pic_mitigasi')"
                                   placeholder="Ketik atau pilih Tim Kerja..."
                                   class="w-full h-10 px-3.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2">
                            <div x-show="showPicList && filteredTimKerja.length > 0" x-cloak
                                 class="absolute z-30 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-44 overflow-y-auto divide-y divide-slate-100">
                                <template x-for="tk in filteredTimKerja" :key="tk.id">
                                    <button type="button"
                                            @mousedown.prevent="form.pic_mitigasi = tk.nama; showPicList = false; clearFieldError('pic_mitigasi')"
                                            class="w-full text-left px-3.5 py-2 hover:bg-indigo-50 text-xs text-slate-700 flex items-center justify-between cursor-pointer">
                                        <span class="font-medium" x-text="tk.nama"></span>
                                        <span class="text-[10px] text-slate-400 font-semibold" x-show="tk.kode" x-text="tk.kode"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Batas Waktu Mitigasi <span class="text-rose-500">*</span></label>
                            <input type="date" name="batas_waktu_mitigasi" x-model="form.batas_waktu_mitigasi" @change="clearFieldError('batas_waktu_mitigasi')"
                                   :class="fieldClass('batas_waktu_mitigasi')"
                                   class="w-full h-10 px-3.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Status Mitigasi <span class="text-rose-500">*</span></label>
                            <select name="status_mitigasi" x-model="form.status_mitigasi" @change="clearFieldError('status_mitigasi')"
                                    :class="fieldClass('status_mitigasi')"
                                    class="w-full h-10 px-3 rounded-xl border text-xs text-slate-800 bg-white focus:outline-none focus:ring-2">
                                @foreach($statusMitigasiLabels as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Risiko Setelah Mitigasi (Otomatis dari Kemungkinan x Dampak) --}}
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold text-slate-700 block">Risiko Setelah Mitigasi (Kemungkinan &times; Dampak)</span>
                            <span class="text-[11px] text-slate-400">Dihitung otomatis dari Kemungkinan &amp; Dampak yang dipilih di atas.</span>
                        </div>
                        <template x-if="inherentInfo">
                            <span class="px-2.5 py-1 rounded-md border text-xs font-semibold self-start sm:self-auto" :class="inherentInfo.badge" x-text="inherentInfo.text"></span>
                        </template>
                        <template x-if="!inherentInfo">
                            <span class="text-[11px] text-slate-400 italic">Pilih Kemungkinan &amp; Dampak terlebih dahulu</span>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Realisasi Pengendalian / Bukti Mitigasi <span class="text-rose-500">*</span></label>
                        <textarea name="realisasi_mitigasi" rows="2" x-model="form.realisasi_mitigasi" @input="clearFieldError('realisasi_mitigasi')"
                                  :class="fieldClass('realisasi_mitigasi')"
                                  placeholder="Catat tindakan pengendalian yang sudah dilakukan dan bukti dukungnya."
                                  class="w-full px-3.5 py-2.5 rounded-xl border text-xs text-slate-800 focus:outline-none focus:ring-2"></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" @click="modalOpen = false"
                            class="h-9 px-4 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-9 px-5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        Simpan Progres
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@php
    $periodePayloads = $items->mapWithKeys(function ($item) {
        $sp = $item['sakip'];
        return [
            $item['periode_id'] => [
                'periode_id' => $item['periode_id'],
                'title' => $item['nama_singkat'] . ' — ' . $item['nama_periode'],
                'action' => route('sakip.save-progres', $item['periode_id']),
                'rentang_tanggal' => $item['rentang_tanggal'],
                'progres_persen' => $item['progres_persen'],
                'status' => $item['status'],
                'breakdown' => $item['breakdown'],
                'kendala' => $sp?->kendala ?? '',
                'solusi' => $sp?->solusi ?? '',
                'link_bukti_dukung' => $sp?->link_bukti_dukung ?? '',
                'uraian_risiko' => $sp?->uraian_risiko ?? '',
                'penyebab_risiko' => $sp?->penyebab_risiko ?? '',
                'dampak_risiko' => $sp?->dampak_risiko ?? '',
                'kemungkinan' => $sp?->kemungkinan ?? '',
                'dampak' => $sp?->dampak ?? '',
                'rencana_mitigasi' => $sp?->rencana_mitigasi ?? '',
                'pic_mitigasi' => ($sp && trim((string) $sp->pic_mitigasi) !== '') ? $sp->pic_mitigasi : ($item['tim_nama_raw'] ?? ''),
                'batas_waktu_mitigasi' => $sp?->batas_waktu_mitigasi ? $sp->batas_waktu_mitigasi->format('Y-m-d') : ($item['tgl_selesai_raw'] ?? ''),
                'status_mitigasi' => $sp?->status_mitigasi ?? 'belum',
                'realisasi_mitigasi' => $sp?->realisasi_mitigasi ?? '',
            ],
        ];
    });
@endphp

@push('scripts')
<script>
function sakipInputPage() {
    const payloads = @json($periodePayloads);
    const timList = @json($timKerjas);
    const autoOpenId = @json($selectedPeriodeId);

    const requiredFields = [
        { key: 'kendala', label: 'Kendala' },
        { key: 'solusi', label: 'Solusi / Tindak Lanjut' },
        { key: 'uraian_risiko', label: 'Uraian Risiko' },
        { key: 'penyebab_risiko', label: 'Penyebab Risiko' },
        { key: 'dampak_risiko', label: 'Dampak Risiko' },
        { key: 'kemungkinan', label: 'Kemungkinan (1–5)' },
        { key: 'dampak', label: 'Dampak (1–5)' },
        { key: 'rencana_mitigasi', label: 'Mitigasi / Rencana Pengendalian' },
        { key: 'pic_mitigasi', label: 'PIC Mitigasi (Tim Kerja)' },
        { key: 'batas_waktu_mitigasi', label: 'Batas Waktu Mitigasi' },
        { key: 'status_mitigasi', label: 'Status Mitigasi' },
        { key: 'realisasi_mitigasi', label: 'Realisasi Pengendalian / Bukti Mitigasi' },
    ];

    const scoreInfo = (k, d) => {
        const kv = Number(k);
        const dv = Number(d);
        if (!kv || !dv) return null;
        const score = kv * dv;
        if (score >= 16) return { text: `Ekstrem (${kv} × ${dv} = ${score})`, badge: 'bg-rose-100 text-rose-800 border-rose-200' };
        if (score >= 10) return { text: `Tinggi (${kv} × ${dv} = ${score})`, badge: 'bg-orange-100 text-orange-800 border-orange-200' };
        if (score >= 5) return { text: `Sedang (${kv} × ${dv} = ${score})`, badge: 'bg-amber-100 text-amber-800 border-amber-200' };
        return { text: `Rendah (${kv} × ${dv} = ${score})`, badge: 'bg-emerald-100 text-emerald-800 border-emerald-200' };
    };

    return {
        modalOpen: false,
        showPicList: false,
        invalidFields: {},
        validationErrors: [],
        form: {
            title: '',
            action: '',
            rentang_tanggal: '',
            progres_persen: 0,
            status: 'Belum',
            breakdown: [],
            kendala: '',
            solusi: '',
            link_bukti_dukung: '',
            uraian_risiko: '',
            penyebab_risiko: '',
            dampak_risiko: '',
            kemungkinan: '',
            dampak: '',
            rencana_mitigasi: '',
            pic_mitigasi: '',
            batas_waktu_mitigasi: '',
            status_mitigasi: 'belum',
            kemungkinan_setelah: '',
            dampak_setelah: '',
            realisasi_mitigasi: '',
        },

        init() {
            if (autoOpenId && payloads[autoOpenId]) {
                this.openModal(autoOpenId);
            }
        },

        get filteredTimKerja() {
            const q = String(this.form.pic_mitigasi || '').trim().toLowerCase();
            if (!q) return timList;
            const exact = timList.some(t => t.nama.toLowerCase() === q);
            if (exact) return timList;
            return timList.filter(t =>
                t.nama.toLowerCase().includes(q) ||
                (t.kode && t.kode.toLowerCase().includes(q))
            );
        },

        get inherentInfo() {
            return scoreInfo(this.form.kemungkinan, this.form.dampak);
        },

        get residualInfo() {
            return scoreInfo(this.form.kemungkinan_setelah, this.form.dampak_setelah);
        },

        fieldClass(key) {
            return this.invalidFields[key]
                ? 'border-rose-400 bg-rose-50/40 focus:ring-rose-400'
                : 'border-slate-200 focus:ring-indigo-400';
        },

        clearFieldError(key) {
            if (this.invalidFields[key]) {
                delete this.invalidFields[key];
            }
        },

        openModal(periodeId) {
            const p = payloads[periodeId];
            if (!p) return;
            this.form = { ...p };
            this.invalidFields = {};
            this.validationErrors = [];
            this.showPicList = false;
            this.modalOpen = true;
        },

        submitForm(e) {
            const missing = [];
            const bad = {};
            for (const f of requiredFields) {
                const v = this.form[f.key];
                if (v === null || v === undefined || String(v).trim() === '') {
                    missing.push(`${f.label} wajib diisi.`);
                    bad[f.key] = true;
                }
            }
            this.invalidFields = bad;
            this.validationErrors = missing;

            if (missing.length > 0) {
                this.$nextTick(() => {
                    if (this.$refs.errorBox) {
                        this.$refs.errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
                return;
            }

            e.target.submit();
        },
    };
}
</script>
@endpush
@endsection
