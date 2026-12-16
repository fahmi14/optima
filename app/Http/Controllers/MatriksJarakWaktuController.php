<?php

namespace App\Http\Controllers;

use App\Models\MatriksJarakWaktu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class MatriksJarakWaktuController extends Controller
{
    public function index(): View
    {
        $kecamatans = MatriksJarakWaktu::query()
            ->select('asal_kecamatan')
            ->distinct()
            ->orderBy('asal_kecamatan')
            ->pluck('asal_kecamatan');

        return view('master.matriks-jarak.index', compact('kecamatans'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = MatriksJarakWaktu::query();

        if ($request->filled('asal_kecamatan')) {
            $query->where('asal_kecamatan', $request->string('asal_kecamatan'));
        }
        if ($request->filled('tujuan_kecamatan')) {
            $query->where('tujuan_kecamatan', $request->string('tujuan_kecamatan'));
        }

        $isAdmin = auth()->user()?->isAdmin() ?? false;

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('asal_label', fn (MatriksJarakWaktu $r) => e($r->asal_desa) . ' <span class="text-[10px] text-slate-400">(' . e($r->asal_kecamatan) . ')</span>')
            ->addColumn('tujuan_label', fn (MatriksJarakWaktu $r) => e($r->tujuan_desa) . ' <span class="text-[10px] text-slate-400">(' . e($r->tujuan_kecamatan) . ')</span>')
            ->editColumn('jarak_km', fn (MatriksJarakWaktu $r) => number_format((float) $r->jarak_km, 2, ',', '.') . ' km')
            ->editColumn('waktu_tempuh_jam', fn (MatriksJarakWaktu $r) => number_format((float) $r->waktu_tempuh_jam, 2, ',', '.') . ' jam')
            ->addColumn('aksi', function (MatriksJarakWaktu $r) use ($isAdmin): string {
                if (!$isAdmin) {
                    return '<span class="text-[11px] text-slate-400">-</span>';
                }

                $payload = htmlspecialchars(json_encode([
                    'id' => $r->id,
                    'asal_desa' => $r->asal_desa,
                    'asal_kecamatan' => $r->asal_kecamatan,
                    'tujuan_desa' => $r->tujuan_desa,
                    'tujuan_kecamatan' => $r->tujuan_kecamatan,
                    'jarak_km' => (float) $r->jarak_km,
                    'waktu_tempuh_jam' => (float) $r->waktu_tempuh_jam,
                ]), ENT_QUOTES, 'UTF-8');

                return '<button type="button" onclick="window.openEditJarak(' . $payload . ')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold cursor-pointer">Edit</button>';
            })
            ->rawColumns(['asal_label', 'tujuan_label', 'aksi'])
            ->toJson();
    }

    public function update(Request $request, MatriksJarakWaktu $matriksJarak): JsonResponse
    {
        $data = $request->validate([
            'jarak_km' => ['required', 'numeric', 'min:0', 'max:9999'],
            'waktu_tempuh_jam' => ['required', 'numeric', 'min:0', 'max:999'],
        ]);

        $matriksJarak->update($data);

        return response()->json([
            'ok' => true,
            'message' => 'Jarak & waktu tempuh berhasil diperbarui.',
        ]);
    }
}
