<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Dukung Gabungan KIPAPP - OPTIMA 3307</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen py-8 px-4 text-slate-800">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs p-6 space-y-3">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Data Dukung Gabungan KIPAPP &middot; OPTIMA 3307</span>
            <h1 class="text-lg font-bold text-slate-900">{{ $penugasan->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }} &mdash; {{ $penugasan->subKegiatan?->nama }}</h1>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs bg-slate-50 p-4 rounded-xl">
                <p><strong>Pegawai:</strong> {{ $penugasan->user?->name }}</p>
                <p><strong>NIP / ID:</strong> {{ $penugasan->user?->nip ?: ($penugasan->user?->id_sobat ?: '-') }}</p>
                <p><strong>Periode Bulan:</strong> {{ $bulan ?: 'Semua' }}</p>
            </div>
        </div>

        @if($rencanas->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">1. Bukti Kegiatan Kantor / Pemeriksaan Dokumen</h2>
            @foreach($rencanas as $r)
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                    <div class="flex justify-between font-semibold">
                        <span>Tanggal: {{ $r->tanggal->format('d M Y') }}</span>
                        <span class="text-emerald-700">{{ $r->status }} ({{ $r->progres_persen }}%)</span>
                    </div>
                    <p class="text-slate-700">{{ $r->capaian ?: '-' }}</p>
                    @if($r->file_bukti)
                        @php
                            $ext = strtolower(pathinfo($r->file_bukti, PATHINFO_EXTENSION));
                            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                        @endphp
                        @if($isImg)
                            <img src="{{ asset($r->file_bukti) }}" alt="Bukti" class="max-h-72 rounded-xl border border-slate-200">
                        @endif
                        <a href="{{ asset($r->file_bukti) }}" target="_blank" class="inline-block px-3 py-1.5 bg-slate-800 text-white font-semibold rounded-lg">Unduh / Buka Bukti ({{ strtoupper($ext) }})</a>
                    @endif
                </div>
            @endforeach
        </div>
        @endif

        @if($perjadins->isNotEmpty())
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">2. Laporan Perjalanan Dinas &amp; Foto Lapangan</h2>
            @foreach($perjadins as $pj)
                <div class="p-4 rounded-xl bg-sky-50/40 border border-sky-200/80 space-y-3 text-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-bold text-slate-800">Tanggal: {{ $pj->tanggal->format('d M Y') }}</p>
                            <p class="text-[11px] text-slate-500">Waktu: {{ $pj->waktu_berangkat?->format('H:i') ?? '-' }} s/d {{ $pj->waktu_pulang?->format('H:i') ?? '-' }} WIB</p>
                        </div>
                        @if($pj->pdfUrl())
                            <a href="{{ $pj->pdfUrl() }}" target="_blank" class="px-3 py-1.5 bg-sky-600 text-white font-semibold rounded-lg">Buka PDF Perjadin</a>
                        @endif
                    </div>

                    @foreach($pj->items as $it)
                        <div class="p-3 bg-white rounded-lg border border-slate-200 space-y-1">
                            <p class="font-semibold text-slate-800">{{ $it->nama_kegiatan }} ({{ $it->desa_tujuan ? "Desa {$it->desa_tujuan}, " : '' }}Kec. {{ $it->kecamatan_tujuan ?? '-' }})</p>
                            @if($it->pejabat_ditemui)
                                <p class="text-[11px] text-slate-500">Pejabat ditemui: {{ $it->pejabat_ditemui }}</p>
                            @endif
                            <p class="text-slate-700">{{ $it->rincian_kegiatan ?: '-' }}</p>
                        </div>
                    @endforeach

                    @if($pj->fotos->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            @foreach($pj->fotos as $foto)
                                <div class="bg-white p-2 rounded-xl border border-slate-200">
                                    <img src="{{ asset($foto->file_path) }}" alt="Foto Perjadin" class="w-full h-44 object-cover rounded-lg">
                                    <p class="text-[10px] text-slate-500 mt-1">{{ $foto->taken_at?->format('d/m/Y H:i') }} @if($foto->lat && $foto->lng) &middot; {{ $foto->lat }}, {{ $foto->lng }} @endif</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        @endif
    </div>
</body>
</html>
