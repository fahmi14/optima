<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HariLiburController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);

        $holidayYears = HariLibur::query()
            ->pluck('tanggal')
            ->map(fn ($d) => $d?->year)
            ->filter();

        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1])
            ->merge($holidayYears)
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $holidays = HariLibur::query()
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal')
            ->get();

        return view('master.hari-libur.index', [
            'tahun' => $tahun,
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

    public function destroy(HariLibur $hariLibur): RedirectResponse
    {
        $nama = $hariLibur->nama;
        $hariLibur->delete();

        return back()->with('success', "Hari libur \"{$nama}\" berhasil dihapus.");
    }
}
