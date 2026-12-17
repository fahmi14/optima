@extends('layouts.app')

@section('title', 'Kegiatan Saya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Kegiatan Saya</h1>
            <p class="text-xs text-slate-500">Daftar penugasan kegiatan yang dialokasikan kepada Anda beserta keterkaitannya dengan pengajuan Misi Lapangan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('misi-lapangan.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 rounded-xl shadow-xs transition">
                <i data-lucide="compass" class="w-4 h-4"></i>
                <span>Kelola Misi Lapangan</span>
            </a>
        </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Daftar Kegiatan Anda</h2>
                    <p class="text-[11px] text-slate-400">Menampilkan kegiatan dalam periode sesuai filter (Tahun, Rentang Tanggal, &amp; Status)</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $baseFilterQuery = array_filter([
                            'tahun' => $tahun,
                            'tgl_mulai' => $tglMulai,
                            'tgl_selesai' => $tglSelesai,
                            'search' => $search,
                        ]);
                    @endphp
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'aktif'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'aktif' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Aktif ({{ $countAktif }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'mendatang'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'mendatang' ? 'bg-amber-600 text-white border-amber-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Mendatang ({{ $countMendatang }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'selesai'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'selesai' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Selesai ({{ $countSelesai }})
                    </a>
                    <a href="{{ route('kegiatan-saya.index', array_merge($baseFilterQuery, ['filter' => 'semua'])) }}" class="px-3 py-1.5 text-xs font-semibold rounded-xl border transition {{ $filter === 'semua' ? 'bg-slate-700 text-white border-slate-700' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        Semua
                    </a>
                    <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl">
                        Transport: Rp {{ number_format($totalHakTransport, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <form method="GET" action="{{ route('kegiatan-saya.index') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-center text-xs bg-slate-50/70 p-3 rounded-2xl border border-slate-200/70">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <div class="lg:col-span-4">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama kegiatan, periode, atau kecamatan..." class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                </div>
                <div class="lg:col-span-2">
                    <select name="tahun" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-3 py-2">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $th)
                            <option value="{{ $th }}" @selected((string)$tahun === (string)$th)>{{ $th }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-4 flex items-center gap-1.5">
                    <input type="date" name="tgl_mulai" value="{{ $tglMulai }}" title="Periode Tanggal Awal" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                    <span class="text-slate-400 text-[11px] shrink-0">s/d</span>
                    <input type="date" name="tgl_selesai" value="{{ $tglSelesai }}" title="Periode Tanggal Akhir" class="w-full text-xs bg-white border border-slate-200 rounded-xl px-2.5 py-2">
                </div>
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit" class="flex-1 px-3 py-2 text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 rounded-xl transition cursor-pointer">Filter</button>
                    @if($tahun || $tglMulai || $tglSelesai || $search)
                        <a href="{{ route('kegiatan-saya.index', ['filter' => $filter]) }}" class="px-2.5 py-2 text-xs font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 rounded-xl transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3 px-4">Kegiatan &amp; Tahapan</th>
                        <th class="py-3 px-4">Wilayah Tugas</th>
                        <th class="py-3 px-4">Target &amp; Kuota</th>
                        <th class="py-3 px-4">Misi Lapangan Terhubung</th>
                        <th class="py-3 px-4">Informasi Deadline</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tugasAktif as $tugas)
                        @php
                            $deadline = $tugas->deadline_tugas;
                            $daysLeft = $deadline ? (int) now()->startOfDay()->diffInDays($deadline->startOfDay(), false) : null;
                            $linkedMisis = $misiByPenugasan->get($tugas->id, collect());
                            $kuotaHari = (int) ($tugas->jumlah_hari_transport ?? 0);
                        @endphp
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $tugas->subKegiatan?->nama }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $tugas->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama }}
                                    &middot; {{ $tugas->subKegiatan?->periodeKegiatan?->nama_periode }}
                                </p>
                                <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-medium rounded-md bg-slate-100 text-slate-600">
                                    {{ $tugas->subKegiatan?->periodeKegiatan?->masterKegiatan?->timKerja?->nama }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400"></i>
                                    Kec. {{ $tugas->kecamatan?->nama ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 min-w-[140px]">
                                <p class="font-semibold text-slate-700">{{ $tugas->realisasi_volume }} / {{ $tugas->target_volume }} {{ $tugas->satuan_volume }}</p>
                                @if($kuotaHari > 0)
                                    <p class="text-[10px] text-sky-700 bg-sky-50 border border-sky-200 inline-block px-1.5 py-0.5 rounded-md mt-1 font-medium">
                                        Kuota Translok: {{ $kuotaHari }} hari
                                    </p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 min-w-[190px]">
                                @if($linkedMisis->isNotEmpty())
                                    <div class="space-y-1.5">
                                        @foreach($linkedMisis as $misi)
                                            @php
                                                $misiBadge = match($misi->status) {
                                                    'Disetujui' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                                    'Ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                                                };
                                            @endphp
                                            <a href="{{ route('misi-lapangan.index') }}" class="block p-2 rounded-xl bg-slate-50 hover:bg-emerald-50/50 border border-slate-200/80 transition">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-semibold text-slate-700">{{ optional($misi->tanggal_misi)->format('d M Y') }}</span>
                                                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full border {{ $misiBadge }}">{{ $misi->status }}</span>
                                                </div>
                                                <p class="text-[10px] text-slate-500 mt-0.5">
                                                    {{ number_format((float)$misi->total_jarak_km, 2, ',', '.') }} km &middot; {{ number_format((float)$misi->total_waktu_jam, 2, ',', '.') }} jam
                                                </p>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400 italic">Belum ada misi lapangan</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($deadline)
                                    <p class="font-semibold text-slate-800">{{ $deadline->format('d M Y') }}</p>
                                    @if($daysLeft < 0)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                                            Terlambat {{ abs($daysLeft) }} hari
                                        </span>
                                    @elseif($daysLeft === 0)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            Deadline Hari Ini!
                                        </span>
                                    @elseif($daysLeft <= 3)
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            H-{{ $daysLeft }} ({{ $daysLeft }} hari lagi)
                                        </span>
                                    @else
                                        <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            {{ $daysLeft }} hari lagi
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @php
                                    $stClass = match($tugas->status) {
                                        'Revisi' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'Menunggu Verifikasi' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        'Berjalan' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'Selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 text-[10px] font-semibold rounded-full border {{ $stClass }}">{{ $tugas->status }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('misi-lapangan.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-[11px] font-semibold {{ $linkedMisis->isNotEmpty() ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-800 hover:bg-slate-900' }} text-white rounded-lg transition">
                                    <i data-lucide="compass" class="w-3 h-3"></i>
                                    <span>{{ $linkedMisis->isNotEmpty() ? 'Lihat Misi' : 'Buat Misi' }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">
                                Tidak ada kegiatan pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
