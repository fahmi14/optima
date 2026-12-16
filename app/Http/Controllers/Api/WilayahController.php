<?php

namespace App\Http\Controllers\Api;

use App\Models\Desa;
use App\Models\Kecamatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WilayahController extends ApiController
{
    public function kecamatan(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));

        $items = Kecamatan::query()
            ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama])
            ->values();

        return $this->ok(['kecamatan' => $items]);
    }

    public function desa(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));

        $items = Desa::query()
            ->when($request->filled('kecamatan_id'), fn ($query) => $query->where('id_kec', (int) $request->input('kecamatan_id')))
            ->when($q !== '', fn ($query) => $query->where('desa', 'like', "%{$q}%"))
            ->orderBy('desa')
            ->limit(200)
            ->get(['id', 'id_kec', 'desa'])
            ->map(fn ($d) => ['id' => $d->id, 'kecamatan_id' => $d->id_kec, 'nama' => $d->desa])
            ->values();

        return $this->ok(['desa' => $items]);
    }
}
