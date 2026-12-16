@extends('layouts.app')

@section('title', 'Satuan Pekerjaan')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div>
        <h1 class="text-lg font-bold text-slate-800">Satuan Pekerjaan (Administrasi, SBML &amp; Jam Kerja)</h1>
        <p class="text-xs text-slate-500">Konfigurasi batas maksimal honor (SBML), standar jam kerja, dan tarif transport Misi Lapangan.</p>
    </div>

    @if(session('success'))
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-xs">
        <form method="POST" action="{{ route('pengaturan.update') }}" class="space-y-5 text-xs">
            @csrf
            @method('PUT')

            @php
                $legacySbml = \App\Models\Pengaturan::get('sbml_mitra_per_bulan', 4000000);
            @endphp

            <!-- 6 Input SBML: 2 Kategori (Organik & Mitra) x 3 Jenis (Pendataan, Pengawasan, Pengolahan) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- SBML ORGANIK -->
                <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-200/80 space-y-3">
                    <div class="flex items-center gap-2 pb-2 border-b border-sky-200/60">
                        <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
                        <h2 class="text-xs font-bold text-sky-900 uppercase tracking-wider">SBML Pegawai Organik</h2>
                    </div>
                    @foreach(['pendataan' => 'Pendataan', 'pengawasan' => 'Pengawasan', 'pengolahan' => 'Pengolahan'] as $k => $lbl)
                        @php $field = "sbml_organik_{$k}"; @endphp
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">SBML Organik &mdash; {{ $lbl }} (Rp)</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2 text-slate-400 font-bold">Rp</span>
                                <input
                                    type="number"
                                    step="10000"
                                    min="0"
                                    name="{{ $field }}"
                                    value="{{ old($field, \App\Models\Pengaturan::get($field, $legacySbml)) }}"
                                    required
                                    class="w-full border border-slate-200 rounded-xl pl-10 pr-3 py-2 text-xs font-semibold text-slate-800 bg-white focus:outline-none focus:ring-1 focus:ring-sky-400"
                                >
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- SBML MITRA -->
                <div class="p-4 rounded-2xl bg-emerald-50/50 border border-emerald-200/80 space-y-3">
                    <div class="flex items-center gap-2 pb-2 border-b border-emerald-200/60">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <h2 class="text-xs font-bold text-emerald-900 uppercase tracking-wider">SBML Mitra Statistik</h2>
                    </div>
                    @foreach(['pendataan' => 'Pendataan', 'pengawasan' => 'Pengawasan', 'pengolahan' => 'Pengolahan'] as $k => $lbl)
                        @php $field = "sbml_mitra_{$k}"; @endphp
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">SBML Mitra &mdash; {{ $lbl }} (Rp)</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2 text-slate-400 font-bold">Rp</span>
                                <input
                                    type="number"
                                    step="10000"
                                    min="0"
                                    name="{{ $field }}"
                                    value="{{ old($field, \App\Models\Pengaturan::get($field, $legacySbml)) }}"
                                    required
                                    class="w-full border border-slate-200 rounded-xl pl-10 pr-3 py-2 text-xs font-semibold text-slate-800 bg-white focus:outline-none focus:ring-1 focus:ring-emerald-400"
                                >
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200/80 space-y-3">
                <div class="flex items-center gap-2 pb-2 border-b border-amber-200/60">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <h2 class="text-xs font-bold text-amber-900 uppercase tracking-wider">Pengaturan Administrasi &amp; Misi Lapangan</h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tarif Transport Misi Lapangan (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-2 text-slate-400 font-bold">Rp</span>
                            <input
                                type="number"
                                step="1000"
                                min="0"
                                name="tarif_transport_misi_lapangan"
                                value="{{ old('tarif_transport_misi_lapangan', \App\Models\Pengaturan::get('tarif_transport_misi_lapangan', 170000)) }}"
                                required
                                class="w-full border border-slate-200 rounded-xl pl-10 pr-3 py-2 text-xs font-semibold text-slate-800 bg-white focus:outline-none focus:ring-1 focus:ring-amber-400"
                            >
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Minimal Jam Kerja Misi Lapangan (Jam)</label>
                        <input
                            type="number"
                            step="0.5"
                            min="1"
                            max="24"
                            name="min_jam_misi_lapangan"
                            value="{{ old('min_jam_misi_lapangan', \App\Models\Pengaturan::get('min_jam_misi_lapangan', 5)) }}"
                            required
                            class="w-full border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 bg-white focus:outline-none focus:ring-1 focus:ring-amber-400"
                        >
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Standar Jam Kerja per Hari</label>
                <div class="relative">
                    <input
                        type="number"
                        step="0.5"
                        min="1"
                        max="24"
                        name="jam_kerja_per_hari"
                        value="{{ old('jam_kerja_per_hari', \App\Models\Pengaturan::get('jam_kerja_per_hari', 8)) }}"
                        required
                        class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-1 focus:ring-slate-400"
                    >
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Total jam kerja per bulan dihitung otomatis berdasarkan rumus: <strong>(Jam Kerja per Hari x Hari Kerja dalam Bulan berjalan)</strong>.</p>
            </div>

            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
                <span class="font-bold text-slate-700 text-xs flex items-center gap-1.5">
                    <i data-lucide="info" class="w-4 h-4 text-sky-600"></i>
                    Simulasi Kuota Bulan Ini:
                </span>
                @php
                    $workloadService = app(\App\Services\WorkloadService::class);
                    $hk = $workloadService->getHariKerjaBulan(now());
                    $totalK = $workloadService->getTotalJamKerjaBulan(now());
                @endphp
                <p class="text-slate-600 text-[11px]">
                    Bulan saat ini ({{ now()->translatedFormat('F Y') }}): <strong>{{ $hk }} hari kerja</strong> (Senin-Jumat).<br>
                    Kuota maksimal waktu kerja: <strong>{{ $totalK }} Jam</strong>.
                </p>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900 cursor-pointer transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
