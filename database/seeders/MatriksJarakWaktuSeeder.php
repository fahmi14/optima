<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class MatriksJarakWaktuSeeder extends Seeder
{
    public function run(): void
    {
        $candidates = [
            base_path('../jarak_antar_titik_osrm.xlsx'),
            database_path('seeders/data/jarak_antar_titik_osrm.xlsx'),
            'C:\\laragon\\www\\optima\\jarak_antar_titik_osrm.xlsx',
        ];

        $filePath = null;
        foreach ($candidates as $path) {
            if (is_file($path)) {
                $filePath = $path;
                break;
            }
        }

        if (!$filePath) {
            $this->command?->warn('File jarak_antar_titik_osrm.xlsx tidak ditemukan.');
            return;
        }

        @ini_set('memory_limit', '1024M');

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        if (method_exists($reader, 'setLoadSheetsOnly')) {
            $reader->setLoadSheetsOnly(['pasangan_rute']);
        }
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getSheetByName('pasangan_rute') ?? $spreadsheet->getActiveSheet();

        $now = now()->toDateTimeString();
        $batch = [];
        $batchSize = 500;
        $totalInserted = 0;

        DB::disableQueryLog();
        DB::transaction(function () use ($sheet, $now, &$batch, $batchSize, &$totalInserted) {
            DB::table('matriks_jarak_waktus')->truncate();

            foreach ($sheet->getRowIterator(2) as $row) {
                $cellIterator = $row->getCellIterator('B', 'J');
                $cellIterator->setIterateOnlyExistingCells(false);

                $vals = [];
                foreach ($cellIterator as $col => $cell) {
                    $vals[$col] = $cell->getValue();
                }

                $asalId = trim((string) ($vals['B'] ?? ''));
                $tujuanId = trim((string) ($vals['F'] ?? ''));
                if ($asalId === '' || $tujuanId === '') {
                    continue;
                }

                $batch[] = [
                    'asal_iddesa' => $asalId,
                    'asal_desa' => trim((string) ($vals['C'] ?? '')),
                    'asal_kecamatan' => trim((string) ($vals['D'] ?? '')),
                    'tujuan_iddesa' => $tujuanId,
                    'tujuan_desa' => trim((string) ($vals['G'] ?? '')),
                    'tujuan_kecamatan' => trim((string) ($vals['H'] ?? '')),
                    'jarak_km' => round((float) ($vals['I'] ?? 0), 2),
                    'waktu_tempuh_jam' => round((float) ($vals['J'] ?? 0), 2),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($batch) >= $batchSize) {
                    DB::table('matriks_jarak_waktus')->insert($batch);
                    $totalInserted += count($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                DB::table('matriks_jarak_waktus')->insert($batch);
                $totalInserted += count($batch);
            }
        });

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $this->command?->info("Berhasil mengimpor {$totalInserted} baris matriks jarak & waktu OSRM.");
    }
}
