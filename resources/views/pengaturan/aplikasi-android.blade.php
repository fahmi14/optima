@extends('layouts.app')

@section('title', 'Aplikasi Android OPTIMA')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-emerald-50/90 via-white to-sky-50/80 border border-emerald-100 p-6 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">
                <i data-lucide="smartphone" class="w-3 h-3"></i> Mobile App
            </span>
            <h1 class="text-xl font-extrabold text-slate-800">Aplikasi Android OPTIMA 3307</h1>
            <p class="text-xs text-slate-500">Unduh aplikasi Android resmi untuk pelaporan kunjungan lapangan dan geotagging.</p>
        </div>
        @if($apkExists)
            <a href="{{ route('aplikasi-android.download') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition shrink-0">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Download APK (v{{ $versionName }})</span>
            </a>
        @else
            <span class="px-4 py-2.5 rounded-2xl bg-slate-100 text-slate-500 text-xs font-semibold shrink-0">APK Belum Tersedia</span>
        @endif
    </div>

    <div class="bg-white border border-slate-200/80 rounded-3xl p-6 shadow-2xs space-y-4 text-xs">
        <h2 class="text-sm font-bold text-slate-800">Informasi Versi Terbaru</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <p class="text-[11px] text-slate-400">Versi Aplikasi</p>
                <p class="text-base font-extrabold text-slate-800 mt-1">v{{ $versionName }} <span class="text-xs font-semibold text-slate-500">(Code {{ $versionCode }})</span></p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <p class="text-[11px] text-slate-400">Ukuran File</p>
                <p class="text-base font-extrabold text-slate-800 mt-1">{{ $apkExists ? $apkSizeMb . ' MB' : '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                <p class="text-[11px] text-slate-400">Terakhir Diperbarui</p>
                <p class="text-sm font-bold text-slate-800 mt-1">{{ $updatedAt ?: '-' }}</p>
            </div>
        </div>
        @if($notes !== '')
            <div class="p-4 rounded-2xl bg-sky-50/60 border border-sky-200/70">
                <p class="text-[11px] font-bold text-sky-800 mb-1">Catatan Pembaruan:</p>
                <p class="text-xs text-slate-700 whitespace-pre-line">{{ $notes }}</p>
            </div>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
        <div class="bg-white border border-slate-200/80 rounded-3xl p-6 shadow-2xs space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Unggah APK Baru (Admin)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Naikkan <strong>Version Code</strong> lebih besar dari versi sebelumnya agar pengguna Android mendapat notifikasi update otomatis.</p>
            </div>
            <form method="POST" action="{{ route('aplikasi-android.upload') }}" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Version Code (Angka) *</label>
                        <input type="number" name="version_code" min="1" value="{{ old('version_code', $versionCode + 1) }}" required class="w-full border border-slate-200 rounded-xl px-3 py-2.5 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Version Name *</label>
                        <input type="text" name="version_name" value="{{ old('version_name', $versionName) }}" placeholder="Contoh: 1.0.2" required class="w-full border border-slate-200 rounded-xl px-3 py-2.5 bg-white">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">File APK (.apk) *</label>
                    <input type="file" name="apk_file" accept=".apk" required class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-200 file:text-xs file:font-semibold file:bg-slate-50 hover:file:bg-slate-100">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan Rilis (Opsional)</label>
                    <textarea name="notes" rows="3" placeholder="Perbaikan bug & peningkatan performa..." class="w-full border border-slate-200 rounded-xl px-3 py-2.5 bg-white">{{ old('notes', $notes) }}</textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold shadow-xs cursor-pointer transition">
                        <i data-lucide="upload" class="w-4 h-4"></i>
                        <span>Unggah &amp; Publikasikan APK</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
