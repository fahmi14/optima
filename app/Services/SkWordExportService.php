<?php

namespace App\Services;

use App\Models\DokumenSk;
use App\Models\Landasan;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class SkWordExportService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * Susun data placeholder & baris tabel dari DokumenSk + Landasan + Penugasans.
     *
     * @return array{vars: array<string, string>, rows: array<int, array<string, mixed>>}
     */
    public function buildPayload(DokumenSk $sk): array
    {
        $sk->loadMissing([
            'subKegiatan.periodeKegiatan.masterKegiatan',
            'subKegiatan.penugasans.user',
        ]);

        $landasan = Landasan::where('tahun', $sk->tahun)->first();

        $tglKepka = $this->formatTanggalIndo($landasan?->tgl_kepka);
        $tglKepkaKpa = $this->formatTanggalIndo($landasan?->tgl_kepka_kpa);
        $tglDipa = $this->formatTanggalIndo($landasan?->tgl_dipa);
        $tglSk = $this->formatTanggalIndo($sk->tgl_sk);

        $periode = $sk->subKegiatan?->periodeKegiatan;
        $master = $periode?->masterKegiatan;
        $defaultKegiatan = trim(implode(' ', array_filter([
            trim((string) ($master?->nama_lengkap ?: $master?->nama ?: '')),
            trim((string) ($periode?->nama_periode ?? '')),
        ])));
        $kegiatanVal = trim((string) $sk->kegiatan);
        if ($defaultKegiatan !== '' && ($kegiatanVal === '' || str_contains($kegiatanVal, 'Disinkronkan dari Rencana Kegiatan'))) {
            $kegiatanVal = $defaultKegiatan;
        }

        $vars = [
            '$no_sk' => (string) $sk->no_sk,
            '$ROLE' => mb_strtoupper(trim($sk->role), 'UTF-8'),
            '$role' => mb_convert_case(trim($sk->role), MB_CASE_TITLE, 'UTF-8'),
            '$KEGIATAN' => mb_strtoupper($kegiatanVal, 'UTF-8'),
            '$kegiatan' => $kegiatanVal,
            '$tahun' => (string) $sk->tahun,
            '$no_kepka_kpa' => (string) ($landasan?->no_kepka_kpa ?: '-'),
            '$tgl_kepka_kpa' => $tglKepkaKpa,
            '$no_kepka' => (string) ($landasan?->no_kepka ?: '-'),
            '$tgl_kepka' => $tglKepka,
            '$no_dipa' => (string) ($landasan?->no_dipa ?: '-'),
            '$tgl_dipa' => $tglDipa,
            '$tgl_sk' => $tglSk,
            '$kpa' => (string) ($sk->kpa ?: ($landasan?->kpa ?: '-')),
        ];

        $rows = [];
        if (is_array($sk->rows_json) && !empty($sk->rows_json)) {
            $rows = $sk->rows_json;
        } elseif ($sk->subKegiatan) {
            $sub = $sk->subKegiatan;
            foreach ($sub->penugasans as $tugas) {
                $tipe = strtolower((string) ($tugas->user?->tipe ?? $tugas->user?->role ?? 'organik'));
                $hargaSatuan = (float) ($tugas->honor_satuan ?: ($sub->honor_per_satuan ?? 0));
                $vol = (int) ($tugas->target_volume ?: 1);
                $satuan = trim((string) ($tugas->satuan_volume ?: 'OJP'));

                $rows[] = [
                    'nama' => mb_strtoupper((string) ($tugas->user?->name ?? '-'), 'UTF-8'),
                    'role' => mb_strtoupper(trim($sk->role), 'UTF-8'),
                    'tipe' => $tipe === 'mitra' ? 'Mitra' : 'Organik',
                    'volume' => "{$vol} {$satuan}",
                    'harga_satuan' => number_format($hargaSatuan, 0, ',', '.'),
                ];
            }
        }

        return [
            'vars' => $vars,
            'rows' => $rows,
        ];
    }

    public function downloadDocx(DokumenSk $sk): BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/SK.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template SK.docx tidak ditemukan di storage/app/templates/SK.docx.');
        }

        $payload = $this->buildPayload($sk);
        $vars = $payload['vars'];
        $rows = $payload['rows'];

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'sk_' . $sk->id . '_' . time() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template SK.docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip SK.docx.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di SK.docx.');
        }

        $updatedXml = $this->renderDocumentXml($xml, $vars, $rows);
        $zip->addFromString('word/document.xml', $updatedXml);
        $zip->close();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $sk->subKegiatan?->nama ?: 'SK');
        $downloadName = "SK_{$safeName}_{$sk->tahun}.docx";

        return response()->download($outPath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * @param array<string, string> $vars
     * @param array<int, array<string, mixed>> $rows
     */
    private function renderDocumentXml(string $xml, array $vars, array $rows): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $paragraphs = iterator_to_array($xpath->query('//w:p'));
        foreach ($paragraphs as $p) {
            if (!$p instanceof DOMElement) {
                continue;
            }

            $fullText = $p->textContent;
            if (!str_contains($fullText, '$')) {
                continue;
            }

            if (str_contains($fullText, '$table_role')) {
                $tbl = $this->buildWordTable(
                    $dom,
                    ['No', 'Nama', 'Bertugas Sebagai', 'Mitra/Organik'],
                    ['(1)', '(2)', '(3)', '(4)'],
                    array_map(fn ($r, $i) => [
                        (string) ($i + 1),
                        (string) ($r['nama'] ?? '-'),
                        (string) ($r['role'] ?? '-'),
                        (string) ($r['tipe'] ?? 'Organik'),
                    ], $rows, array_keys($rows)),
                    [700, 3800, 2600, 2000],
                    ['center', 'left', 'center', 'center']
                );
                $p->parentNode?->replaceChild($tbl, $p);
                continue;
            }

            if (str_contains($fullText, '$table_honor')) {
                $tbl = $this->buildWordTable(
                    $dom,
                    ['NO', 'JENIS SURVEI', 'VOLUME', 'HARGA SATUAN'],
                    ['(1)', '(2)', '(3)', '(4)'],
                    array_map(fn ($r, $i) => [
                        (string) ($i + 1),
                        (string) ($r['nama'] ?? '-'),
                        (string) ($r['volume'] ?? '-'),
                        (string) ($r['harga_satuan'] ?? '0'),
                    ], $rows, array_keys($rows)),
                    [700, 3800, 2100, 2500],
                    ['center', 'left', 'center', 'right']
                );
                $p->parentNode?->replaceChild($tbl, $p);
                continue;
            }

            // Ganti seluruh placeholder pada paragraf sambil mempertahankan gaya teks run pertama
            $localVars = $vars;
            if (str_contains($fullText, 'KEPUTUSAN KUASA PENGGUNA ANGGARAN') || trim($fullText) === '$kegiatan') {
                $localVars['$kegiatan'] = $vars['$KEGIATAN'];
                $localVars['$role'] = $vars['$ROLE'];
            }
            $replaced = strtr($fullText, $localVars);
            $runs = iterator_to_array($xpath->query('./w:r', $p));
            if (empty($runs)) {
                continue;
            }

            $firstRun = $runs[0];
            for ($i = 1; $i < count($runs); $i++) {
                $p->removeChild($runs[$i]);
            }

            // Hapus isi text lama di firstRun lalu isi teks hasil replace
            foreach (iterator_to_array($xpath->query('./w:t', $firstRun)) as $tNode) {
                $firstRun->removeChild($tNode);
            }
            $newT = $dom->createElementNS(self::W_NS, 'w:t');
            $newT->setAttribute('xml:space', 'preserve');
            $newT->appendChild($dom->createTextNode($replaced));
            $firstRun->appendChild($newT);
        }

        return (string) $dom->saveXML();
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, string> $subHeaders
     * @param array<int, array<int, string>> $dataRows
     * @param array<int, int> $colWidths
     * @param array<int, string> $alignments
     */
    private function buildWordTable(
        DOMDocument $dom,
        array $headers,
        array $subHeaders,
        array $dataRows,
        array $colWidths,
        array $alignments
    ): DOMElement {
        $tbl = $dom->createElementNS(self::W_NS, 'w:tbl');

        // Properti tabel + border penuh
        $tblPr = $dom->createElementNS(self::W_NS, 'w:tblPr');
        $tblW = $dom->createElementNS(self::W_NS, 'w:tblW');
        $tblW->setAttribute('w:w', '5000');
        $tblW->setAttribute('w:type', 'pct');
        $tblPr->appendChild($tblW);

        $borders = $dom->createElementNS(self::W_NS, 'w:tblBorders');
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
            $b = $dom->createElementNS(self::W_NS, "w:{$side}");
            $b->setAttribute('w:val', 'single');
            $b->setAttribute('w:sz', '6');
            $b->setAttribute('w:space', '0');
            $b->setAttribute('w:color', '000000');
            $borders->appendChild($b);
        }
        $tblPr->appendChild($borders);
        $tbl->appendChild($tblPr);

        $tblGrid = $dom->createElementNS(self::W_NS, 'w:tblGrid');
        foreach ($colWidths as $w) {
            $gc = $dom->createElementNS(self::W_NS, 'w:gridCol');
            $gc->setAttribute('w:w', (string) $w);
            $tblGrid->appendChild($gc);
        }
        $tbl->appendChild($tblGrid);

        // Baris header
        $tbl->appendChild($this->createWordRow($dom, $headers, $colWidths, array_fill(0, count($headers), 'center'), true));
        // Baris nomor kolom (1), (2), (3), (4)
        $tbl->appendChild($this->createWordRow($dom, $subHeaders, $colWidths, array_fill(0, count($subHeaders), 'center'), false));

        if (empty($dataRows)) {
            $empty = array_fill(0, count($headers), '-');
            $tbl->appendChild($this->createWordRow($dom, $empty, $colWidths, $alignments, false));
        } else {
            foreach ($dataRows as $r) {
                $tbl->appendChild($this->createWordRow($dom, $r, $colWidths, $alignments, false));
            }
        }

        return $tbl;
    }

    /**
     * @param array<int, string> $cells
     * @param array<int, int> $colWidths
     * @param array<int, string> $alignments
     */
    private function createWordRow(DOMDocument $dom, array $cells, array $colWidths, array $alignments, bool $bold): DOMElement
    {
        $tr = $dom->createElementNS(self::W_NS, 'w:tr');
        foreach ($cells as $idx => $text) {
            $tc = $dom->createElementNS(self::W_NS, 'w:tc');
            $tcPr = $dom->createElementNS(self::W_NS, 'w:tcPr');
            $tcW = $dom->createElementNS(self::W_NS, 'w:tcW');
            $tcW->setAttribute('w:w', (string) ($colWidths[$idx] ?? 2000));
            $tcW->setAttribute('w:type', 'dxa');
            $tcPr->appendChild($tcW);
            $vAlign = $dom->createElementNS(self::W_NS, 'w:vAlign');
            $vAlign->setAttribute('w:val', 'center');
            $tcPr->appendChild($vAlign);
            $tc->appendChild($tcPr);

            $p = $dom->createElementNS(self::W_NS, 'w:p');
            $pPr = $dom->createElementNS(self::W_NS, 'w:pPr');
            $jc = $dom->createElementNS(self::W_NS, 'w:jc');
            $jc->setAttribute('w:val', $alignments[$idx] ?? 'left');
            $pPr->appendChild($jc);
            $spacing = $dom->createElementNS(self::W_NS, 'w:spacing');
            $spacing->setAttribute('w:before', '40');
            $spacing->setAttribute('w:after', '40');
            $pPr->appendChild($spacing);
            $p->appendChild($pPr);

            $r = $dom->createElementNS(self::W_NS, 'w:r');
            $rPr = $dom->createElementNS(self::W_NS, 'w:rPr');
            $sz = $dom->createElementNS(self::W_NS, 'w:sz');
            $sz->setAttribute('w:val', '20'); // 10pt
            $rPr->appendChild($sz);
            if ($bold) {
                $rPr->appendChild($dom->createElementNS(self::W_NS, 'w:b'));
            }
            $r->appendChild($rPr);

            $t = $dom->createElementNS(self::W_NS, 'w:t');
            $t->setAttribute('xml:space', 'preserve');
            $t->appendChild($dom->createTextNode($text));
            $r->appendChild($t);
            $p->appendChild($r);
            $tc->appendChild($p);
            $tr->appendChild($tc);
        }

        return $tr;
    }

    private function formatTanggalIndo(mixed $date): string
    {
        if (!$date) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $c = Carbon::parse($date);

        return $c->day . ' ' . ($bulan[$c->month] ?? $c->format('F')) . ' ' . $c->year;
    }
}
