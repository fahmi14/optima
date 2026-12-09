<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class HariLiburController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $jenisFilter = (string) $request->input('jenis', '');

        $holidayYears = HariLibur::query()
            ->pluck('tanggal')
            ->map(fn ($d) => $d?->year)
            ->filter();

        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1, 2027])
            ->merge($holidayYears)
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $holidays = HariLibur::query()
            ->whereYear('tanggal', $tahun)
            ->when(in_array($jenisFilter, ['nasional', 'cuti_bersama', 'lainnya'], true), fn ($q) => $q->where('jenis', $jenisFilter))
            ->orderBy('tanggal')
            ->get();

        return view('master.hari-libur.index', [
            'tahun' => $tahun,
            'jenisFilter' => $jenisFilter,
            'availableYears' => $availableYears,
            'holidays' => $holidays,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'unique:hari_liburs,tanggal'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:nasional,cuti_bersama,lainnya'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.unique' => 'Tanggal libur tersebut sudah terdaftar.',
        ]);

        HariLibur::create($data);

        return back()->with('success', "Hari libur \"{$data['nama']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, HariLibur $hariLibur): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'unique:hari_liburs,tanggal,' . $hariLibur->id],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:nasional,cuti_bersama,lainnya'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $hariLibur->update($data);

        return back()->with('success', "Hari libur \"{$data['nama']}\" berhasil diperbarui.");
    }

    public function sync(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2035'],
            'jenis_filter' => ['nullable', 'in:semua,nasional,cuti_bersama,lainnya'],
        ]);

        $tahun = (int) $data['tahun'];
        $jenisFilter = $data['jenis_filter'] ?? 'semua';

        $items = $this->fetchHolidaysFromExternal($tahun);
        if ($items === null) {
            return back()->with('error', "Gagal menghubungi layanan kalender hari libur untuk tahun {$tahun}. Periksa koneksi internet server atau tambah secara manual.");
        }

        if (empty($items)) {
            return back()->with('error', "Data tanggal merah untuk tahun {$tahun} belum tersedia dari sumber eksternal.");
        }

        $synced = 0;
        foreach ($items as $item) {
            if ($jenisFilter !== 'semua' && $item['jenis'] !== $jenisFilter) {
                continue;
            }

            HariLibur::updateOrCreate(
                ['tanggal' => $item['tanggal']],
                [
                    'nama' => $item['nama'],
                    'jenis' => $item['jenis'],
                    'keterangan' => 'Sinkronisasi otomatis tanggal merah',
                ]
            );
            $synced++;
        }

        return redirect()
            ->route('hari-libur.index', ['tahun' => $tahun])
            ->with('success', "Berhasil menyinkronkan {$synced} tanggal merah (Nasional / Cuti Bersama / Lainnya) untuk tahun {$tahun}.");
    }

    /**
     * @return array<int, array{tanggal: string, nama: string, jenis: string}>|null
     */
    private function fetchHolidaysFromExternal(int $tahun): ?array
    {
        $sources = [
            "https://api-harilibur.vercel.app/api?year={$tahun}",
            "https://dayoffapi.vercel.app/api?year={$tahun}",
        ];

        $anyReachable = false;
        foreach ($sources as $url) {
            try {
                $res = Http::acceptJson()->connectTimeout(6)->timeout(10)->get($url);
                if (!$res->successful()) {
                    continue;
                }
                $anyReachable = true;
                $raw = $res->json();
                if (!is_array($raw) || empty($raw)) {
                    continue;
                }

                $parsed = [];
                foreach ($raw as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $tglRaw = $row['holiday_date'] ?? $row['tanggal'] ?? null;
                    $nama = trim((string) ($row['holiday_name'] ?? $row['keterangan'] ?? ''));
                    if (!$tglRaw || $nama === '') {
                        continue;
                    }
                    try {
                        $tgl = Carbon::parse($tglRaw)->format('Y-m-d');
                    } catch (Throwable) {
                        continue;
                    }

                    $lower = mb_strtolower($nama, 'UTF-8');
                    $isCuti = (bool) ($row['is_cuti'] ?? false) || str_contains($lower, 'cuti bersama');
                    $isNasional = (bool) ($row['is_national_holiday'] ?? (!$isCuti));

                    $jenis = $isCuti ? 'cuti_bersama' : ($isNasional ? 'nasional' : 'lainnya');

                    $parsed[] = [
                        'tanggal' => $tgl,
                        'nama' => $nama,
                        'jenis' => $jenis,
                    ];
                }

                if (!empty($parsed)) {
                    return $parsed;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $anyReachable ? [] : null;
    }

    public function destroy(HariLibur $hariLibur): RedirectResponse
    {
        $nama = $hariLibur->nama;
        $hariLibur->delete();

        return back()->with('success', "Hari libur \"{$nama}\" berhasil dihapus.");
    }
}
