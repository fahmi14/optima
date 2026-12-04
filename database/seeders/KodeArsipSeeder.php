<?php

namespace Database\Seeders;

use App\Models\KodeArsip;
use App\Models\NoSurat;
use App\Models\NoSuratSetting;
use Illuminate\Database\Seeder;

class KodeArsipSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/kode_arsip.json');
        if (file_exists($jsonPath)) {
            $items = json_decode((string) file_get_contents($jsonPath), true) ?: [];
            foreach ($items as $item) {
                KodeArsip::updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'prefix' => $item['prefix'],
                        'kategori' => $item['kategori'] ?? null,
                        'uraian' => $item['uraian'],
                        'is_active' => true,
                    ]
                );
            }
        }

        // Pastikan kode arsip umum yang dipakai di Excel tersedia
        $extra = [
            ['kode' => 'PL.714', 'prefix' => 'PL', 'kategori' => 'PERLENGKAPAN', 'uraian' => 'Berita Acara Serah Terima (BAST) Barang / Perlengkapan'],
        ];
        foreach ($extra as $ex) {
            KodeArsip::firstOrCreate(['kode' => $ex['kode']], $ex + ['is_active' => true]);
        }

        // Pastikan 5 kategori No Surat memiliki pengaturan kuota default 25 per tanggal
        foreach (NoSurat::jenisCatalog() as $jenis => $meta) {
            NoSuratSetting::firstOrCreate(
                ['jenis' => $jenis],
                [
                    'label' => $meta['label'],
                    'kuota_per_tanggal' => 20,
                    'kode_instansi' => '33070',
                ]
            );
        }
    }
}
