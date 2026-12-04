@extends('layouts.app')

@section('title', 'Master Hari Libur & Tanggal Merah')

@section('content')
<div x-data="{ openAdd: false, editItem: null }" class="max-w-full mx-auto space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-2xs p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <span class="inline-flex items-center justify-center w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200/70 shrink-0">
                <i data-lucide="calendar-off" class="w-5 h-5"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-800 tracking-tight">Hari Libur &amp; Tanggal Merah {{ $tahun }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Sabtu &amp; Minggu otomatis libur di seluruh kalender. Tambahkan atau kelola Hari Libur Nasional &amp; Cuti Bersama di sini.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('hari-libur.index') }}">
                <select name="tahun" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 font-semibold text-slate-700">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ (int) $tahun === (int) $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" @click="openAdd = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl shadow-xs cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Tanggal Merah</span>
            </button>
        </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold text-slate-500 uppercase">
                        <th class="py-3.5 px-4">Tanggal</th>
                        <th class="py-3.5 px-4">Hari</th>
                        <th class="py-3.5 px-4">Nama Hari Libur</th>
                        <th class="py-3.5 px-4">Jenis</th>
                        <th class="py-3.5 px-4">Keterangan</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($holidays as $h)
                        <tr class="hover:bg-rose-50/30 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap font-bold text-rose-700">
                                {{ $h->tanggal->translatedFormat('d F Y') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-600">
                                {{ $h->tanggal->translatedFormat('l') }}
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $h->nama }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($h->jenis === 'cuti_bersama')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/70">Cuti Bersama</span>
                                @elseif($h->jenis === 'nasional')
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/70">Libur Nasional</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700">Lainnya</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">{{ $h->keterangan ?: '-' }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1">
                                <button type="button"
                                    @click="editItem = { id: {{ $h->id }}, tanggal: '{{ $h->tanggal->format('Y-m-d') }}', nama: @js($h->nama), jenis: @js($h->jenis), keterangan: @js($h->keterangan ?? '') }"
                                    class="px-2.5 py-1 text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100 hover:bg-indigo-100 rounded-lg cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('hari-libur.destroy', $h) }}" class="inline"
                                      onsubmit="return optimaConfirm(event, 'Hapus hari libur {{ $h->nama }}?', 'Hapus Hari Libur')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 rounded-lg cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">Belum ada hari libur terdaftar untuk tahun {{ $tahun }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah --}}
    <div x-show="openAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-100">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">Tambah Tanggal Merah</h3>
                <button type="button" @click="openAdd = false" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form method="POST" action="{{ route('hari-libur.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Hari Libur</label>
                    <input type="text" name="nama" required placeholder="Contoh: Cuti Bersama Idulfitri" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis</label>
                    <select name="jenis" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                        <option value="nasional">Libur Nasional</option>
                        <option value="cuti_bersama">Cuti Bersama</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                    <input type="text" name="keterangan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="openAdd = false" class="px-4 py-2 rounded-xl border border-slate-200 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 text-white font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl border border-slate-100" x-if="editItem">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-800">Edit Tanggal Merah</h3>
                <button type="button" @click="editItem = null" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
            <form method="POST" :action="'{{ url('/master/hari-libur') }}/' + editItem.id" class="space-y-3 text-xs">
                @csrf @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" x-model="editItem.tanggal" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Hari Libur</label>
                    <input type="text" name="nama" x-model="editItem.nama" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis</label>
                    <select name="jenis" x-model="editItem.jenis" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white font-semibold">
                        <option value="nasional">Libur Nasional</option>
                        <option value="cuti_bersama">Cuti Bersama</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" x-model="editItem.keterangan" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="editItem = null" class="px-4 py-2 rounded-xl border border-slate-200 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-800 text-white font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
