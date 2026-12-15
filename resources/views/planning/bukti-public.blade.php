<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Dukung KIPAPP - OPTIMA 3307</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen py-10 px-4 text-slate-800">
    <div class="max-w-2xl mx-auto bg-white border border-slate-200 rounded-2xl shadow-xs p-6 space-y-4">
        <div class="border-b border-slate-100 pb-3">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Data Dukung KIPAPP &middot; OPTIMA 3307</span>
            <h1 class="text-lg font-bold text-slate-900 mt-1">{{ $rencana->penugasan?->subKegiatan?->nama }}</h1>
            <p class="text-xs text-slate-500">{{ $rencana->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }}</p>
        </div>

        <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 p-4 rounded-xl">
            <p><strong>Pegawai:</strong> {{ $rencana->user?->name }}</p>
            <p><strong>Tanggal:</strong> {{ $rencana->tanggal->format('d F Y') }}</p>
            <p><strong>Status:</strong> {{ $rencana->status }} ({{ $rencana->progres_persen }}%)</p>
            <p><strong>Capaian:</strong> {{ $rencana->capaian ?: '-' }}</p>
        </div>

        @if($rencana->file_bukti)
            @php
                $ext = strtolower(pathinfo($rencana->file_bukti, PATHINFO_EXTENSION));
                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
            @endphp
            <div class="space-y-3">
                @if($isImg)
                    <img src="{{ asset($rencana->file_bukti) }}" alt="Bukti Kegiatan" class="w-full rounded-xl border border-slate-200">
                @endif
                <a href="{{ asset($rencana->file_bukti) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold bg-slate-800 text-white rounded-xl hover:bg-slate-900">
                    Buka / Unduh File Bukti ({{ strtoupper($ext) }})
                </a>
            </div>
        @endif
    </div>
</body>
</html>
