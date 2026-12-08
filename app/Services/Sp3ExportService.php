<?php

namespace App\Services;

use App\Models\DokumenSp3;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class Sp3ExportService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * @return array{
     *   vars: array<string, string>,
     *   rows: array<int, array<string, mixed>>,
     *   total_volume: int,
     *   total_dibayar: float
     * }
     */
    public function buildPayload(DokumenSp3 $sp3): array
    {
        $sp3->loadMissing(['pokItem', 'subKegiatan.periodeKegiatan.masterKegiatan']);

        $rows = is_array($sp3->rows_json) ? $sp3->rows_json : [];
        $totalVolume = 0;
        $totalDibayar = 0.0;

        foreach ($rows as $r) {
            $vol = (int) ($r['vol_jumlah'] ?? 0);
            $harga = (float) ($r['harga_satuan'] ?? 0);
            $total = (float) ($r['total_dibayar'] ?? ($vol * $harga));
            $totalVolume += $vol;
            $totalDibayar += $total;
        }

        $mataAnggaran = trim((string) $sp3->mata_anggaran);
        if ($sp3->pokItem && ($mataAnggaran === '' || str_contains($mataAnggaran, ' : ') || preg_match('/^.+?\(\d{3}\),$/m', $mataAnggaran))) {
            $pok = $sp3->pokItem;
            $roRaw = trim((string) ($pok->ro_nama ?: $pok->kro_nama ?: '-'));
            $roShort = str_contains($roRaw, ':') ? trim(substr($roRaw, strpos($roRaw, ':') + 1)) : $roRaw;
            $mataAnggaran = implode("\n", [
                trim(($pok->ro_kode ?: '-') . " ({$roShort}),"),
                trim(($pok->komponen_kode ?: '-') . ' (' . ($pok->komponen_nama ?: '-') . '),'),
                'A (Tanpa Sub Komponen),',
                trim(($pok->akun_kode ?: '-') . ' (' . ($pok->akun_nama ?: '-') . ')'),
            ]);
        }

        $vars = [
            'no_sp3' => trim((string) $sp3->no_sp3),
            'tgl_sp3' => $this->formatTanggalIndo($sp3->tgl_sp3),
            'kegiatan' => trim((string) $sp3->kegiatan),
            'tahun' => (string) $sp3->tahun,
            'jadwal' => trim((string) ($sp3->jadwal ?: '-')),
            'satuan' => trim((string) ($sp3->satuan ?: 'O-B')),
            'total_volume' => (string) $totalVolume,
            'total_dibayar' => number_format($totalDibayar, 0, ',', '.'),
            'uraian_pembayaran' => trim((string) ($sp3->uraian_pembayaran ?: $sp3->kegiatan)),
            'mata_anggaran' => $mataAnggaran,
            'ketuatim' => trim((string) $sp3->ketuatim),
            'nip' => trim((string) ($sp3->nip ?: '-')),
            'jabatan_ketua' => trim((string) ($sp3->jabatan_ketua ?: 'Ketua Tim')),
            'kepala_nama' => trim((string) ($sp3->kepala_nama ?: '-')),
            'kepala_nip' => trim((string) ($sp3->kepala_nip ?: '-')),
        ];

        return [
            'vars' => $vars,
            'rows' => $rows,
            'total_volume' => $totalVolume,
            'total_dibayar' => $totalDibayar,
        ];
    }

    public function downloadDocx(DokumenSp3 $sp3): BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/SP3.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template SP3.docx tidak ditemukan di storage/app/templates/SP3.docx.');
        }

        $payload = $this->buildPayload($sp3);

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'sp3_' . $sp3->id . '_' . time() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template SP3.docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip SP3.docx.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di SP3.docx.');
        }

        $updatedXml = $this->renderDocumentXml(
            $xml,
            $payload['vars'],
            $payload['rows'],
            $payload['total_volume'],
            $payload['total_dibayar']
        );
        $zip->addFromString('word/document.xml', $updatedXml);
        $zip->close();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $sp3->subKegiatan?->nama ?: 'SP3');
        $downloadName = "SP3_{$safeName}_{$sp3->tahun}.docx";

        return response()->download($outPath, $downloadName)->deleteFileAfterSend(true);
    }

    private function renderDocumentXml(
        string $xml,
        array $vars,
        array $rows,
        int $totalVolume,
        float $totalDibayar
    ): string {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $mataLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $vars['mata_anggaran']) ?: [])));
        $mataText = implode("\n", $mataLines);

        // Pemetaan teks contoh pada SP3.docx ke nilai dinamis
        $replacements = [
            '016/33072/SP3/08/2026' => $vars['no_sp3'],
            'Arif Priyono, SST' => $vars['ketuatim'],
            'Arif Priyono, S.ST' => $vars['ketuatim'],
            '197401051997031005' => $vars['nip'],
            'Ketua Tim Statistik Ketenagakerjaan dan Kependudukan' => $vars['jabatan_ketua'],
            'Pelaksanaan Pelatihan Petugas pelatihan petugas Sakernas Agustus 2026' => $vars['kegiatan'],
            '36 JP' => $vars['total_volume'] . ' ' . $vars['satuan'],
            '6-22 Juli 2026' => $vars['jadwal'],
            'Honor pengajar pelatihan petugas Sakernas Februari 2026' => $vars['uraian_pembayaran'],
            'Aluisius Abrianta, SST, MA' => $vars['kepala_nama'],
            '197910052002121003' => $vars['kepala_nip'],
            '3 Agustus 2026' => $vars['tgl_sp3'],
        ];

        $paragraphs = iterator_to_array($xpath->query('//w:p'));
        foreach ($paragraphs as $p) {
            if (!$p instanceof DOMElement) {
                continue;
            }
            $text = $p->textContent;
            if (trim($text) === '') {
                continue;
            }

            // Blok pembebanan POK 4 baris pada template
            if (str_contains($text, '2905.BMA.004')) {
                $this->setParagraphText($dom, $xpath, $p, $mataLines[0] ?? $mataText);
                continue;
            }
            if (str_contains($text, '051 (Persiapan)')) {
                $this->setParagraphText($dom, $xpath, $p, $mataLines[1] ?? '');
                continue;
            }
            if (str_contains($text, 'A (Tanpa Sub Komponen)')) {
                $this->setParagraphText($dom, $xpath, $p, $mataLines[2] ?? '');
                continue;
            }
            if (str_contains($text, '521213 (Belanja Honor Output Kegiatan)')) {
                $this->setParagraphText($dom, $xpath, $p, $mataLines[3] ?? '');
                continue;
            }

            $didChange = false;
            foreach ($replacements as $search => $replace) {
                if ($this->replaceInParagraphPreservingTabs($xpath, $p, $search, $replace)) {
                    $didChange = true;
                }
            }
            unset($didChange);
        }

        // Isi Tabel 0 (8 kolom rincian)
        $tables = iterator_to_array($xpath->query('//w:body/w:tbl'));
        if (isset($tables[0]) && $tables[0] instanceof DOMElement) {
            $tbl = $tables[0];
            $trList = iterator_to_array($xpath->query('./w:tr', $tbl));
            // Rows 0..2 = header, 3..6 = sample data rows, 7 = total row
            if (count($trList) >= 8) {
                $sampleRow = $trList[3];
                $totalRow = $trList[7];

                // Hapus baris contoh 4..6 dan baris 3 setelah dikloning
                foreach ($rows as $idx => $r) {
                    $cloned = $sampleRow->cloneNode(true);
                    if ($cloned instanceof DOMElement) {
                        $vol = (int) ($r['vol_jumlah'] ?? 0);
                        $harga = (float) ($r['harga_satuan'] ?? 0);
                        $total = (float) ($r['total_dibayar'] ?? ($vol * $harga));
                        $this->fillTableRowCells($dom, $xpath, $cloned, [
                            (string) ($idx + 1),
                            (string) ($r['nama'] ?? '-'),
                            (string) ($r['gol'] ?? '-'),
                            (string) ($r['satuan'] ?? $vars['satuan']),
                            (string) $vol,
                            number_format($harga, 0, ',', '.'),
                            number_format($total, 0, ',', '.'),
                            (string) ($r['keterangan'] ?? ''),
                        ]);
                        $tbl->insertBefore($cloned, $totalRow);
                    }
                }

                for ($i = 3; $i <= 6; $i++) {
                    if ($trList[$i] instanceof DOMElement && $trList[$i]->parentNode === $tbl) {
                        $tbl->removeChild($trList[$i]);
                    }
                }

                // Update baris Total (row terakhir: Cell[0] gridSpan=4, Cell[1]=total_volume, Cell[2]=kosong, Cell[3]=total_dibayar)
                $totalCells = iterator_to_array($xpath->query('./w:tc', $totalRow));
                if (count($totalCells) >= 4) {
                    $this->setCellText($dom, $xpath, $totalCells[1], (string) $totalVolume);
                    $this->setCellText($dom, $xpath, $totalCells[3], number_format($totalDibayar, 0, ',', '.'));
                } elseif (count($totalCells) >= 7) {
                    $this->setCellText($dom, $xpath, $totalCells[4], (string) $totalVolume);
                    $this->setCellText($dom, $xpath, $totalCells[6], number_format($totalDibayar, 0, ',', '.'));
                }
            }
        }

        return $dom->saveXML() ?: $xml;
    }

    /**
     * Ganti teks di dalam paragraf tanpa menghapus <w:tab/>, <w:rPr>, atau elemen non-teks lainnya.
     */
    private function replaceInParagraphPreservingTabs(DOMXPath $xpath, DOMElement $p, string $search, string $replace): bool
    {
        $tNodes = [];
        foreach ($xpath->query('.//w:r/w:t', $p) as $node) {
            if ($node instanceof DOMElement) {
                $tNodes[] = $node;
            }
        }
        if (empty($tNodes)) {
            return false;
        }

        $concat = '';
        $ranges = [];
        foreach ($tNodes as $node) {
            $txt = $node->textContent;
            $len = mb_strlen($txt, 'UTF-8');
            $ranges[] = ['node' => $node, 'start' => mb_strlen($concat, 'UTF-8'), 'len' => $len, 'text' => $txt];
            $concat .= $txt;
        }

        $pos = mb_strpos($concat, $search, 0, 'UTF-8');
        if ($pos === false) {
            return false;
        }

        $searchLen = mb_strlen($search, 'UTF-8');
        $endPos = $pos + $searchLen;
        $inserted = false;

        foreach ($ranges as $r) {
            $rStart = $r['start'];
            $rEnd = $rStart + $r['len'];
            if ($rEnd <= $pos || $rStart >= $endPos) {
                continue;
            }

            $node = $r['node'];
            $txt = $r['text'];
            $localStart = max(0, $pos - $rStart);
            $localEnd = min($r['len'], $endPos - $rStart);

            $prefix = mb_substr($txt, 0, $localStart, 'UTF-8');
            $suffix = mb_substr($txt, $localEnd, null, 'UTF-8');
            $newNodeText = !$inserted ? ($prefix . $replace . $suffix) : ($prefix . $suffix);
            $inserted = true;

            while ($node->firstChild) {
                $node->removeChild($node->firstChild);
            }
            $node->setAttribute('xml:space', 'preserve');
            $node->appendChild($node->ownerDocument->createTextNode($newNodeText));
        }

        return true;
    }

    private function fillTableRowCells(DOMDocument $dom, DOMXPath $xpath, DOMElement $tr, array $values): void
    {
        $cells = iterator_to_array($xpath->query('./w:tc', $tr));
        foreach ($values as $idx => $val) {
            if (isset($cells[$idx]) && $cells[$idx] instanceof DOMElement) {
                $this->setCellText($dom, $xpath, $cells[$idx], $val);
            }
        }
    }

    private function setCellText(DOMDocument $dom, DOMXPath $xpath, DOMElement $tc, string $value): void
    {
        $p = $xpath->query('./w:p', $tc)->item(0);
        if ($p instanceof DOMElement) {
            $this->setParagraphText($dom, $xpath, $p, $value);
        }
    }

    private function setParagraphText(DOMDocument $dom, DOMXPath $xpath, DOMElement $p, string $value): void
    {
        $runs = iterator_to_array($xpath->query('.//w:r', $p));
        if (empty($runs)) {
            $r = $dom->createElementNS(self::W_NS, 'w:r');
            $t = $dom->createElementNS(self::W_NS, 'w:t');
            $t->setAttribute('xml:space', 'preserve');
            $t->appendChild($dom->createTextNode($value));
            $r->appendChild($t);
            $p->appendChild($r);
            return;
        }

        $firstRun = $runs[0];
        $firstText = $xpath->query('.//w:t', $firstRun)->item(0);
        if (!$firstText instanceof DOMElement) {
            $firstText = $dom->createElementNS(self::W_NS, 'w:t');
            $firstRun->appendChild($firstText);
        }

        while ($firstText->firstChild) {
            $firstText->removeChild($firstText->firstChild);
        }
        $firstText->setAttribute('xml:space', 'preserve');
        $firstText->appendChild($dom->createTextNode($value));

        for ($i = 1; $i < count($runs); $i++) {
            $run = $runs[$i];
            if ($run instanceof DOMElement && $run->parentNode) {
                $run->parentNode->removeChild($run);
            }
        }
    }

    private function formatTanggalIndo(mixed $date): string
    {
        if (empty($date)) {
            return '-';
        }
        $c = $date instanceof Carbon ? $date : Carbon::parse($date);
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $c->day . ' ' . ($bulan[$c->month] ?? $c->format('F')) . ' ' . $c->year;
    }
}
