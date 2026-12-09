<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pengisian Surat Dispensasi - BPS Kab. Wonosobo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50/40 to-sky-50 text-slate-800 py-8 px-4">
    <div class="max-w-xl mx-auto space-y-5" x-data="{
        officers: @js($officers),
        selectedUserId: '{{ old('user_id', '') }}',
        unitKerja: @js(old('unit_kerja', '')),
        alamat: @js(old('alamat', '')),
        onSelectOfficer() {
            const found = this.officers.find(o => String(o.user_id) === String(this.selectedUserId));
            if (found) {
                this.unitKerja = found.unit_kerja || '';
                this.alamat = found.alamat || '';
            } else {
                this.unitKerja = '';
                this.alamat = '';
            }
        }
    }">
        <!-- Header Card -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                <img src="{{ asset('images/bps_logo_kop.png') }}" alt="BPS" class="w-11 h-11 object-contain shrink-0">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">BPS Kabupaten Wonosobo</p>
                    <h1 class="text-lg font-extrabold text-slate-900">Form Permohonan Surat Dispensasi</h1>
                </div>
            </div>

            <div class="mt-4 space-y-2 text-xs">
                <div class="p-3.5 rounded-2xl bg-indigo-50/60 border border-indigo-100 space-y-1.5">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-500">Tujuan / Kegiatan</span>
                        <p class="font-bold text-slate-800 text-sm">{{ $doc->tujuan_kegiatan ?: '-' }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                        <div>
                            <span class="text-[10px] font-semibold text-slate-500">Hari / Tanggal</span>
                            <p class="font-semibold text-slate-800">{{ $hariTanggal }}</p>
                        </div>
                        <div>
                            <span class="text-[10px] font-semibold text-slate-500">Tempat</span>
                            <p class="font-semibold text-slate-800">{{ $doc->tempat ?: '-' }}</p>
                        </div>
                    </div>
                    @if($doc->no_surat)
                        <div class="pt-1">
                            <span class="text-[10px] font-semibold text-slate-500">Nomor Surat</span>
                            <p class="font-mono font-semibold text-slate-700">{{ $doc->no_surat }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-4 text-xs font-semibold shadow-xs">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-xs font-semibold shadow-xs">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-4 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <p class="font-semibold">• {{ $err }}</p>
                @endforeach
            </div>
        @endif

        <!-- Form Card -->
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/80 p-6">
            @if(empty($officers))
                <div class="text-center py-6 text-xs text-slate-500">
                    Daftar petugas untuk kegiatan ini belum dialokasikan oleh admin / ketua tim.
                </div>
            @else
                <form method="POST" action="{{ route('dispensasi.public.submit', $doc->share_token) }}" class="space-y-4 text-xs">
                    @csrf

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Nama Petugas <span class="text-rose-500">*</span></label>
                        <select name="user_id" x-model="selectedUserId" @change="onSelectOfficer()" required class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white text-slate-800 font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-200">
                            <option value="">-- Pilih Nama Anda --</option>
                            <template x-for="off in officers" :key="off.user_id">
                                <option :value="off.user_id" x-text="off.nama + (off.role ? ' (' + off.role + ')' : '') + (off.is_filled ? ' ✓ Sudah Terisi' : '')"></option>
                            </template>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Hanya petugas yang membutuhkan surat dispensasi yang perlu mengisi form ini.</p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Unit Kerja / Instansi <span class="text-rose-500">*</span></label>
                        <input type="text" name="unit_kerja" x-model="unitKerja" required placeholder="Contoh: MI Ma'arif Karangluhur" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <p class="text-[11px] text-slate-400 mt-1">Akan tertulis pada tujuan surat: "Kepada yang terhormat Kepala [Unit Kerja]".</p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Alamat Unit Kerja <span class="text-rose-500">*</span></label>
                        <textarea name="alamat" x-model="alamat" rows="2" required placeholder="Contoh: Marong Karangluhur Kertek" class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                            Simpan Data Dispensasi
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</body>
</html>
