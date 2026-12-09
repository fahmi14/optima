<?php

namespace App\Services;

use App\Models\DokumenDaftarHadir;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DaftarHadirExportService
{
    /**
     * @return array{
     *   vars: array<string, string>,
     *   columns: array<int, array{key: string, label: string}>,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function buildPayload(DokumenDaftarHadir $doc): array
    {
        $doc->loadMissing(['subKegiatan.periodeKegiatan.masterKegiatan']);

        $tgl = $doc->tanggal ? Carbon::parse($doc->tanggal)->locale('id') : now()->locale('id');
        $hariTanggal = $tgl->translatedFormat('l, j F Y');
        $tanggalIndo = $tgl->translatedFormat('j F Y');

        $columns = is_array($doc->columns_json) && !empty($doc->columns_json)
            ? array_values($doc->columns_json)
            : [['key' => 'jabatan', 'label' => 'JABATAN']];

        $rows = is_array($doc->rows_json) ? array_values($doc->rows_json) : [];

        return [
            'vars' => [
                'hari' => $hariTanggal,
                'tanggal_indo' => $tanggalIndo,
                'tempat' => trim((string) ($doc->tempat ?: 'BPS Kabupaten Wonosobo')),
                'pukul' => trim((string) ($doc->pukul ?: '08.30 - selesai')),
                'acara' => trim((string) ($doc->acara ?: '-')),
                'ttd_jabatan' => trim((string) ($doc->ttd_jabatan ?: "Kepala Badan Pusat Statistik\nKabupaten Wonosobo")),
                'ttd_nama' => trim((string) ($doc->ttd_nama ?: '-')),
                'ttd_nip' => trim((string) ($doc->ttd_nip ?? '')),
            ],
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    public function downloadExcel(DokumenDaftarHadir $doc): StreamedResponse
    {
        $payload = $this->buildPayload($doc);
        $vars = $payload['vars'];
        $columns = $payload['columns'];
        $rows = $payload['rows'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Hadir');
        $sheet->getDefaultColumnDimension()->setWidth(18);
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        // Columns: A = NO, B = NAMA, C.. = custom columns, last 2 cols = TANDA TANGAN (left & right zig-zag)
        $customCount = count($columns);
        $ttdStartIdx = 3 + $customCount; // 1-based: 1=NO, 2=NAMA
        $totalCols = $ttdStartIdx + 1;
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);
        $ttdStartCol = Coordinate::stringFromColumnIndex($ttdStartIdx);
        $ttdEndCol = Coordinate::stringFromColumnIndex($totalCols);

        // Column widths
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(30);
        foreach ($columns as $cIdx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex(3 + $cIdx);
            $sheet->getColumnDimension($colLetter)->setWidth(26);
        }
        $sheet->getColumnDimension($ttdStartCol)->setWidth(18);
        $sheet->getColumnDimension($ttdEndCol)->setWidth(18);

        // Title
        $sheet->setCellValue('A1', 'DAFTAR HADIR');
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Meta info
        $meta = [
            ['HARI', $vars['hari']],
            ['TEMPAT', $vars['tempat']],
            ['PUKUL', $vars['pukul']],
            ['ACARA', $vars['acara']],
        ];
        $r = 3;
        foreach ($meta as [$label, $val]) {
            $sheet->setCellValue("B{$r}", $label);
            $sheet->setCellValue("C{$r}", ': ' . $val);
            if ($totalCols > 3) {
                $sheet->mergeCells("C{$r}:{$lastCol}{$r}");
            }
            $sheet->getRowDimension($r)->setRowHeight(18);
            $r++;
        }

        // Table Header
        $headerRow = $r + 1;
        $subHeaderRow = $headerRow + 1;

        $sheet->setCellValue("A{$headerRow}", 'NO');
        $sheet->setCellValue("B{$headerRow}", 'N A M A');
        foreach ($columns as $cIdx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex(3 + $cIdx);
            $sheet->setCellValue("{$colLetter}{$headerRow}", mb_strtoupper((string) ($col['label'] ?? 'KETERANGAN'), 'UTF-8'));
        }
        $sheet->setCellValue("{$ttdStartCol}{$headerRow}", 'TANDA  TANGAN');
        $sheet->mergeCells("{$ttdStartCol}{$headerRow}:{$ttdEndCol}{$headerRow}");

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_DOUBLE],
                'bottom' => ['borderStyle' => Border::BORDER_THIN],
                'left' => ['borderStyle' => Border::BORDER_THIN],
                'right' => ['borderStyle' => Border::BORDER_THIN],
                'inside' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        // Numbered sub-header (1, 2, 3, ...)
        $sheet->setCellValue("A{$subHeaderRow}", 1);
        $sheet->setCellValue("B{$subHeaderRow}", 2);
        for ($cIdx = 0; $cIdx < $customCount; $cIdx++) {
            $colLetter = Coordinate::stringFromColumnIndex(3 + $cIdx);
            $sheet->setCellValue("{$colLetter}{$subHeaderRow}", 3 + $cIdx);
        }
        $sheet->setCellValue("{$ttdStartCol}{$subHeaderRow}", 3 + $customCount);
        $sheet->mergeCells("{$ttdStartCol}{$subHeaderRow}:{$ttdEndCol}{$subHeaderRow}");

        $sheet->getStyle("A{$subHeaderRow}:{$lastCol}{$subHeaderRow}")->applyFromArray([
            'font' => ['size' => 9],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);
        $sheet->getRowDimension($subHeaderRow)->setRowHeight(17);

        // Data rows
        $dataStart = $subHeaderRow + 1;
        $curr = $dataStart;
        foreach ($rows as $idx => $row) {
            $no = $idx + 1;
            $sheet->setCellValue("A{$curr}", $no);
            $sheet->setCellValue("B{$curr}", (string) ($row['nama'] ?? ''));

            foreach ($columns as $cIdx => $col) {
                $colKey = (string) ($col['key'] ?? '');
                $colLetter = Coordinate::stringFromColumnIndex(3 + $cIdx);
                $val = $row['custom'][$colKey] ?? ($row[$colKey] ?? '');
                $sheet->setCellValue("{$colLetter}{$curr}", (string) $val);
            }

            if ($no % 2 === 1) {
                $sheet->setCellValue("{$ttdStartCol}{$curr}", "{$no}   ..................");
            } else {
                $sheet->setCellValue("{$ttdEndCol}{$curr}", "{$no}   ..................");
            }

            $sheet->getRowDimension($curr)->setRowHeight(24);
            $curr++;
        }
        $dataEnd = max($dataStart, $curr - 1);

        if (!empty($rows)) {
            $sheet->getStyle("A{$dataStart}:{$lastCol}{$dataEnd}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'left' => ['borderStyle' => Border::BORDER_THIN],
                    'right' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN],
                    'horizontal' => ['borderStyle' => Border::BORDER_DOTTED],
                    'vertical' => ['borderStyle' => Border::BORDER_THIN],
                ],
            ]);
            // Keep Tanda Tangan left/right cells seamless inside
            $sheet->getStyle("{$ttdStartCol}{$dataStart}:{$ttdEndCol}{$dataEnd}")->getBorders()->getVertical()->setBorderStyle(Border::BORDER_NONE);
            $sheet->getStyle("A{$dataStart}:A{$dataEnd}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Signature block bottom right
        $sigRow = $dataEnd + 3;
        $sheet->setCellValue("{$ttdStartCol}{$sigRow}", 'Wonosobo, ' . $vars['tanggal_indo']);
        $sheet->mergeCells("{$ttdStartCol}{$sigRow}:{$ttdEndCol}{$sigRow}");

        $jabLines = explode("\n", str_replace("\r\n", "\n", $vars['ttd_jabatan']));
        $jabRow = $sigRow + 1;
        foreach ($jabLines as $line) {
            $sheet->setCellValue("{$ttdStartCol}{$jabRow}", trim($line));
            $sheet->mergeCells("{$ttdStartCol}{$jabRow}:{$ttdEndCol}{$jabRow}");
            $jabRow++;
        }

        $nameRow = $jabRow + 3;
        $sheet->setCellValue("{$ttdStartCol}{$nameRow}", $vars['ttd_nama']);
        $sheet->mergeCells("{$ttdStartCol}{$nameRow}:{$ttdEndCol}{$nameRow}");
        $sheet->getStyle("{$ttdStartCol}{$nameRow}")->getFont()->setUnderline(true);

        if ($vars['ttd_nip'] !== '') {
            $nipRow = $nameRow + 1;
            $sheet->setCellValue("{$ttdStartCol}{$nipRow}", 'NIP. ' . $vars['ttd_nip']);
            $sheet->mergeCells("{$ttdStartCol}{$nipRow}:{$ttdEndCol}{$nipRow}");
            $lastSigRow = $nipRow;
        } else {
            $lastSigRow = $nameRow;
        }

        $sheet->getStyle("{$ttdStartCol}{$sigRow}:{$ttdEndCol}{$lastSigRow}")
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $doc->subKegiatan?->nama ?: 'Daftar_Hadir');
        $filename = "Daftar_Hadir_{$safeName}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
