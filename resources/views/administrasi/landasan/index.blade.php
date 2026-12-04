@extends('layouts.app')

@section('title', 'Landasan Hukum - Administrasi')

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200/70 shrink-0">
                <i data-lucide="scale" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Landasan Hukum Tahun {{ $tahun }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Dasar hukum (Kepka BPS RI, Kepka KPA, DIPA, &amp; KPA) per tahun sebagai acuan otomatis pembuatan SK &amp; Surat.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('administrasi.landasan.index') }}">
                <select name="tahun" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold text-slate-700">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>
            </form>

            @if($prevLandasan)
                <form method="POST" action="{{ route('administrasi.landasan.copy-prev') }}">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button type="submit"
                            title="Salin Nomor & Tanggal Kepka KPA serta Nama KPA dari tahun {{ $tahun - 1 }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 border border-violet-200/80 rounded-xl transition cursor-pointer">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        <span>Salin KPA dari {{ $tahun - 1 }}</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('administrasi.landasan.store') }}" class="reveal-on-scroll bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-6 sm:p-7 space-y-6 text-xs">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">

        {{-- Bagian 1: Keputusan Kepala BPS RI --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-sky-50/40 border border-sky-200/70 space-y-3">
            <h2 class="text-xs font-bold text-sky-900 uppercase tracking-wider">1. Keputusan Kepala BPS RI</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nomor Keputusan Kepala BPS RI (<code>no_kepka</code>)</label>
                    <input type="text" name="no_kepka" value="{{ old('no_kepka', $landasan->no_kepka) }}" placeholder="Contoh: 112 Tahun {{ $tahun }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Keputusan Kepala BPS RI (<code>tgl_kepka</code>)</label>
                    <input type="date" name="tgl_kepka" value="{{ old('tgl_kepka', $landasan->tgl_kepka?->format('Y-m-d')) }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                </div>
            </div>
        </div>

        {{-- Bagian 2: Keputusan Kepala BPS RI tentang KPA --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-violet-50/40 border border-violet-200/70 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-violet-900 uppercase tracking-wider">2. Keputusan Kepala BPS RI tentang KPA</h2>
                <span class="text-[11px] text-violet-600">Dapat disalin dari tahun {{ $tahun - 1 }}</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nomor Kepka KPA (<code>no_kepka_kpa</code>)</label>
                    <input type="text" name="no_kepka_kpa" value="{{ old('no_kepka_kpa', $landasan->no_kepka_kpa) }}" placeholder="Contoh: 260"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal Kepka KPA (<code>tgl_kepka_kpa</code>)</label>
                    <input type="date" name="tgl_kepka_kpa" value="{{ old('tgl_kepka_kpa', $landasan->tgl_kepka_kpa?->format('Y-m-d')) }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1.5">Nama Kuasa Pengguna Anggaran (<code>kpa</code>)</label>
                <input type="text" name="kpa" value="{{ old('kpa', $landasan->kpa) }}" placeholder="Contoh: Nama Kepala BPS / KPA Kab. Wonosobo"
                       class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
            </div>
        </div>

        {{-- Bagian 3: DIPA --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-emerald-50/40 border border-emerald-200/70 space-y-3">
            <h2 class="text-xs font-bold text-emerald-900 uppercase tracking-wider">3. Daftar Isian Pelaksanaan Anggaran (DIPA)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nomor DIPA (<code>no_dipa</code>)</label>
                    <input type="text" name="no_dipa" value="{{ old('no_dipa', $landasan->no_dipa) }}" placeholder="Contoh: 054.01.2.019060/{{ $tahun }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Tanggal DIPA (<code>tgl_dipa</code>)</label>
                    <input type="date" name="tgl_dipa" value="{{ old('tgl_dipa', $landasan->tgl_dipa?->format('Y-m-d')) }}"
                           class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-2 border-t border-slate-100">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-semibold shadow-xs transition cursor-pointer">
                Simpan Landasan {{ $tahun }}
            </button>
        </div>
    </form>
</div>
@endsection
