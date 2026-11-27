<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Sls;
use App\Models\SubSls;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterWilayahGeoJsonSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/database_wilayah.geojson');
        if (!file_exists($path)) {
            $fallback = 'C:/laragon/www/optima/database wilayah.geojson';
            if (file_exists($fallback)) {
                $path = $fallback;
            } else {
                $this->command?->error("File GeoJSON tidak ditemukan di: {$path}");
                return;
            }
        }

        $json = json_decode(file_get_contents($path), true);
        $features = $json['features'] ?? [];

        if (empty($features)) {
            $this->command?->warn('GeoJSON tidak memiliki features.');
            return;
        }

        $kecMap = [];
        $desaMap = [];
        $slsMap = [];
        $subSlsMap = [];

        foreach ($features as $feature) {
            $props = $feature['properties'] ?? [];
            $idSubSls = trim((string) ($props['idsubsls'] ?? ''));
            if (strlen($idSubSls) < 14) {
                continue;
            }

            $kodeKec = substr($idSubSls, 0, 7);   // left 7 dari idsubsls
            $kodeDesa = substr($idSubSls, 0, 10); // left 10 dari idsubsls
            $kodeSls = substr($idSubSls, 0, 14);  // left 14 dari idsubsls

            $nmKec = ucwords(strtolower(trim((string) ($props['nmkec'] ?? ''))));
            $nmDesa = ucwords(strtolower(trim((string) ($props['nmdesa'] ?? ''))));
            $nmSls = trim((string) ($props['nmsls'] ?? ''));
            $kdSubSls = trim((string) ($props['kdsubsls'] ?? ''));
            $nmSubSls = $kdSubSls !== '' ? "{$nmSls} (Sub {$kdSubSls})" : $nmSls;

            if ($nmKec !== '' && !isset($kecMap[$kodeKec])) {
                $kecMap[$kodeKec] = $nmKec;
            }

            if ($nmDesa !== '' && !isset($desaMap[$kodeDesa])) {
                $desaMap[$kodeDesa] = [
                    'kode_kec' => $kodeKec,
                    'nama' => $nmDesa,
                ];
            }

            if ($nmSls !== '' && !isset($slsMap[$kodeSls])) {
                $slsMap[$kodeSls] = [
                    'kode_kec' => $kodeKec,
                    'kode_desa' => $kodeDesa,
                    'nama' => $nmSls,
                ];
            }

            if (!isset($subSlsMap[$idSubSls])) {
                $subSlsMap[$idSubSls] = [
                    'kode_kec' => $kodeKec,
                    'kode_desa' => $kodeDesa,
                    'kode_sls' => $kodeSls,
                    'nama' => $nmSubSls,
                ];
            }
        }

        $now = now();

        // 1. Sinkronisasi Kecamatan (kode = left 7 dari idsubsls)
        $existingKecByKode = Kecamatan::pluck('id', 'kode')->all();
        $existingKecByNama = Kecamatan::all()->mapWithKeys(fn ($k) => [strtolower($k->nama) => $k->id])->all();

        foreach ($kecMap as $kode => $nama) {
            if (isset($existingKecByKode[$kode])) {
                Kecamatan::where('id', $existingKecByKode[$kode])->update(['nama' => $nama]);
            } elseif (isset($existingKecByNama[strtolower($nama)])) {
                $kecId = $existingKecByNama[strtolower($nama)];
                Kecamatan::where('id', $kecId)->update(['kode' => $kode]);
                $existingKecByKode[$kode] = $kecId;
            } else {
                $created = Kecamatan::create(['kode' => $kode, 'nama' => $nama]);
                $existingKecByKode[$kode] = $created->id;
            }
        }

        // 2. Sinkronisasi Desa (kd_desa = left 10 dari idsubsls)
        $existingDesaByKode = Desa::whereNotNull('kd_desa')->pluck('id', 'kd_desa')->all();
        $desaInserts = [];
        foreach ($desaMap as $kodeDesa => $info) {
            $idKec = $existingKecByKode[$info['kode_kec']] ?? null;
            if (!$idKec) {
                continue;
            }
            if (isset($existingDesaByKode[$kodeDesa])) {
                continue;
            }
            $desaInserts[] = [
                'id_kec' => $idKec,
                'kd_desa' => $kodeDesa,
                'desa' => $info['nama'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($desaInserts, 500) as $chunk) {
            DB::table('desas')->insert($chunk);
        }
        $existingDesaByKode = Desa::whereNotNull('kd_desa')->pluck('id', 'kd_desa')->all();

        // 3. Sinkronisasi SLS (id_sls = left 14 dari idsubsls)
        $existingSlsByKode = Sls::whereNotNull('id_sls')->pluck('id', 'id_sls')->all();
        $slsInserts = [];
        foreach ($slsMap as $kodeSls => $info) {
            $idKec = $existingKecByKode[$info['kode_kec']] ?? null;
            $idDesa = $existingDesaByKode[$info['kode_desa']] ?? null;
            if (!$idKec || !$idDesa || isset($existingSlsByKode[$kodeSls])) {
                continue;
            }
            $slsInserts[] = [
                'id_kec' => $idKec,
                'id_desa' => $idDesa,
                'id_sls' => $kodeSls,
                'sls' => $info['nama'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($slsInserts, 500) as $chunk) {
            DB::table('sls')->insert($chunk);
        }
        $existingSlsByKode = Sls::whereNotNull('id_sls')->pluck('id', 'id_sls')->all();

        // 4. Sinkronisasi Sub-SLS (id_subsls = idsubsls penuh)
        $existingSubSlsByKode = SubSls::whereNotNull('id_subsls')->pluck('id', 'id_subsls')->all();
        $subSlsInserts = [];
        foreach ($subSlsMap as $idSubSls => $info) {
            $idKec = $existingKecByKode[$info['kode_kec']] ?? null;
            $idDesa = $existingDesaByKode[$info['kode_desa']] ?? null;
            $slsId = $existingSlsByKode[$info['kode_sls']] ?? null;
            if (!$idKec || !$idDesa || isset($existingSubSlsByKode[$idSubSls])) {
                continue;
            }
            $subSlsInserts[] = [
                'id_kec' => $idKec,
                'id_desa' => $idDesa,
                'sls_id' => $slsId,
                'id_sls' => $info['kode_sls'],
                'id_subsls' => $idSubSls,
                'subsls' => $info['nama'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($subSlsInserts, 500) as $chunk) {
            DB::table('sub_sls')->insert($chunk);
        }

        $this->command?->info(sprintf(
            'MasterWilayahGeoJsonSeeder selesai: %d Kecamatan, %d Desa baru, %d SLS baru, %d Sub-SLS baru.',
            count($kecMap),
            count($desaInserts),
            count($slsInserts),
            count($subSlsInserts)
        ));
    }
}
