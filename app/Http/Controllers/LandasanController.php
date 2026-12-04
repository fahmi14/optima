<?php

namespace App\Http\Controllers;

use App\Models\Landasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandasanController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);

        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1, 2027])
            ->merge(Landasan::query()->pluck('tahun'))
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $landasan = Landasan::firstOrNew(['tahun' => $tahun]);
        $prevLandasan = Landasan::where('tahun', $tahun - 1)->first();

        return view('administrasi.landasan.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'landasan' => $landasan,
            'prevLandasan' => $prevLandasan,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'no_kepka' => ['nullable', 'string', 'max:255'],
            'tgl_kepka' => ['nullable', 'date'],
            'no_kepka_kpa' => ['nullable', 'string', 'max:255'],
            'tgl_kepka_kpa' => ['nullable', 'date'],
            'no_dipa' => ['nullable', 'string', 'max:255'],
            'tgl_dipa' => ['nullable', 'date'],
            'kpa' => ['nullable', 'string', 'max:255'],
        ]);

        Landasan::updateOrCreate(
            ['tahun' => (int) $data['tahun']],
            [
                'no_kepka' => $data['no_kepka'] ?? null,
                'tgl_kepka' => $data['tgl_kepka'] ?? null,
                'no_kepka_kpa' => $data['no_kepka_kpa'] ?? null,
                'tgl_kepka_kpa' => $data['tgl_kepka_kpa'] ?? null,
                'no_dipa' => $data['no_dipa'] ?? null,
                'tgl_dipa' => $data['tgl_dipa'] ?? null,
                'kpa' => $data['kpa'] ?? null,
            ]
        );

        return redirect()
            ->route('administrasi.landasan.index', ['tahun' => (int) $data['tahun']])
            ->with('success', "Data Landasan tahun {$data['tahun']} berhasil disimpan.");
    }

    public function copyFromPrev(Request $request): RedirectResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $prev = Landasan::where('tahun', $tahun - 1)->first();

        if (!$prev) {
            return back()->with('error', 'Data Landasan tahun ' . ($tahun - 1) . ' belum tersedia.');
        }

        $current = Landasan::firstOrNew(['tahun' => $tahun]);
        $current->no_kepka_kpa = $prev->no_kepka_kpa;
        $current->tgl_kepka_kpa = $prev->tgl_kepka_kpa;
        if (empty($current->kpa) && !empty($prev->kpa)) {
            $current->kpa = $prev->kpa;
        }
        $current->save();

        return redirect()
            ->route('administrasi.landasan.index', ['tahun' => $tahun])
            ->with('success', "Berhasil menyalin Kepka KPA & Nama KPA dari tahun " . ($tahun - 1) . " ke tahun {$tahun}.");
    }
}
