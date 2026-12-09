<?php

namespace App\Services;

use App\Models\DokumenPemberitahuanDesa;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class PemberitahuanDesaExportService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * @return array{
     *   vars: array<string, string>,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function buildPayload(DokumenPemberitahuanDesa $doc): array
    {
        $doc->loadMissing(['subKegiatan.periodeKegiatan.masterKegiatan']);
        $rows = is_array($doc->rows_json) ? $doc->rows_json : [];

        $vars = [
            'no_surat' => trim((string) $doc->no_surat),
            'tgl_surat' => $this->formatTanggalIndo($doc->tgl_surat),
            'lampiran' => trim((string) ($doc->lampiran ?: '1 (satu) lembar')),
            'perihal' => trim((string) $doc->perihal),
            'kegiatan' => trim((string) $doc->kegiatan),
            'tahun' => (string) $doc->tahun,
            'paragraf_pembuka' => trim((string) ($doc->paragraf_pembuka ?? '')),
            'paragraf_pengantar' => trim((string) ($doc->paragraf_pengantar ?? '')),
            'poin_1' => trim((string) ($doc->poin_1 ?? '')),
            'poin_2' => trim((string) ($doc->poin_2 ?? '')),
            'poin_3' => trim((string) ($doc->poin_3 ?? '')),
            'kepala_nama' => trim((string) ($doc->kepala_nama ?: '-')),
            'kepala_nip' => trim((string) ($doc->kepala_nip ?: '-')),
        ];

        return [
            'vars' => $vars,
            'rows' => $rows,
        ];
    }

    public function downloadDocx(DokumenPemberitahuanDesa $doc): BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/PEMBERITAHUAN_DESA.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template PEMBERITAHUAN_DESA.docx tidak ditemukan di storage/app/templates/PEMBERITAHUAN_DESA.docx.');
        }

        $payload = $this->buildPayload($doc);

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'pemberitahuan_desa_' . $doc->id . '_' . time() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template PEMBERITAHUAN_DESA.docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip PEMBERITAHUAN_DESA.docx.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di PEMBERITAHUAN_DESA.docx.');
        }

        $updatedXml = $this->renderDocumentXml($xml, $payload['vars'], $payload['rows']);
        $zip->addFromString('word/document.xml', $updatedXml);
        $zip->close();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $doc->subKegiatan?->nama ?: 'Pemberitahuan_Desa');
        $downloadName = "Pemberitahuan_Desa_{$safeName}_{$doc->tahun}.docx";

        return response()->download($outPath, $downloadName)->deleteFileAfterSend(true);
    }

    private function renderDocumentXml(string $xml, array $vars, array $rows): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $replacements = [
            'B- 958/33070/VS.220/2026' => $vars['no_surat'],
            'B-547/33070/VS.220/2026' => $vars['no_surat'],
            '15 Agustus 2026' => $vars['tgl_surat'],
            '11 Agustus 2026' => $vars['tgl_surat'],
            '1 (satu) lembar' => $vars['lampiran'],
            'Auisius Abrianta, SST, MA' => $vars['kepala_nama'],
            'Aluisius Abrianta, SST, MA' => $vars['kepala_nama'],
            '197910052002121003' => $vars['kepala_nip'],
        ];

        $paragraphs = iterator_to_array($xpath->query('//w:body/w:p'));
        foreach ($paragraphs as $p) {
            if (!$p instanceof DOMElement) {
                continue;
            }
            $text = $p->textContent;
            $trimmed = trim($text);
            if ($trimmed === '') {
                continue;
            }

            // Perihal (P[7]..P[9] pada template)
            if (str_contains($text, 'Pemberitahuan Pelaksanaan')) {
                $this->replaceInParagraphPreservingTabs($xpath, $p, 'Pemberitahuan Pelaksanaan', $vars['perihal']);
                continue;
            }
            if (str_contains($text, 'Pendataan Survei Angkatan Kerja Nasional')) {
                $this->clearParagraphText($xpath, $p);
                continue;
            }
            if ($trimmed === '(SAKERNAS) Agustus 2026') {
                $this->clearParagraphText($xpath, $p);
                continue;
            }

            // Isi paragraf pembuka, pengantar, dan poin 1-3
            if (str_contains($text, 'adalah survei yang diselenggarakan oleh Badan Pusat Statistik')) {
                $this->setParagraphTextPreservingStyle($dom, $xpath, $p, $vars['paragraf_pembuka']);
                continue;
            }
            if (str_contains($text, 'kembali melaksanakan kegiatan Sakernas')) {
                $this->setParagraphTextPreservingStyle($dom, $xpath, $p, $vars['paragraf_pengantar']);
                continue;
            }
            if (str_contains($text, 'Jadwal kegiatan diawali dengan')) {
                $this->setParagraphTextPreservingStyle($dom, $xpath, $p, $vars['poin_1']);
                continue;
            }
            if (str_contains($text, 'Pendataan dilaksanakan di 640 rumah tangga')) {
                $this->setParagraphTextPreservingStyle($dom, $xpath, $p, $vars['poin_2']);
                continue;
            }
            if (str_contains($text, 'Standar baku pelaksanaan kegiatan pencacahan')) {
                $this->setParagraphTextPreservingStyle($dom, $xpath, $p, $vars['poin_3']);
                continue;
            }

            // Judul Lampiran Daftar Desa/Kelurahan Sampel
            if (str_contains($text, 'Daftar Desa/Kelurahan Sampel')) {
                $this->setParagraphTextPreservingStyle($dom, $xpath, $p, 'Daftar Desa/Kelurahan Sampel ' . $vars['kegiatan']);
                continue;
            }
            if ($trimmed === '(Sakernas) Agustus 2026') {
                $this->clearParagraphText($xpath, $p);
                continue;
            }

            foreach ($replacements as $search => $replace) {
                $this->replaceInParagraphPreservingTabs($xpath, $p, $search, $replace);
            }
        }

        // Isi Tabel 0 (5 kolom: NO, KODE, KECAMATAN, KODE, DESA/KELURAHAN)
        $tables = iterator_to_array($xpath->query('//w:body/w:tbl'));
        if (isset($tables[0]) && $tables[0] instanceof DOMElement) {
            $tbl = $tables[0];
            $trList = iterator_to_array($xpath->query('./w:tr', $tbl));
            if (count($trList) >= 2) {
                $sampleRow = $trList[1];
                foreach ($rows as $idx => $r) {
                    $cloned = $sampleRow->cloneNode(true);
                    if ($cloned instanceof DOMElement) {
                        $this->fillTableRowCells($dom, $xpath, $cloned, [
                            (string) ($idx + 1),
                            (string) ($r['kode_kec'] ?? '-'),
                            mb_strtoupper((string) ($r['kecamatan'] ?? '-'), 'UTF-8'),
                            (string) ($r['kode_desa'] ?? '-'),
                            mb_strtoupper((string) ($r['desa'] ?? '-'), 'UTF-8'),
                        ]);
                        $tbl->insertBefore($cloned, $sampleRow);
                    }
                }

                for ($i = 1; $i < count($trList); $i++) {
                    if ($trList[$i] instanceof DOMElement && $trList[$i]->parentNode === $tbl) {
                        $tbl->removeChild($trList[$i]);
                    }
                }
            }
        }

        return $dom->saveXML() ?: $xml;
    }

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

    private function clearParagraphText(DOMXPath $xpath, DOMElement $p): void
    {
        foreach ($xpath->query('.//w:r/w:t', $p) as $t) {
            if ($t instanceof DOMElement) {
                while ($t->firstChild) {
                    $t->removeChild($t->firstChild);
                }
            }
        }
    }

    private function setParagraphTextPreservingStyle(DOMDocument $dom, DOMXPath $xpath, DOMElement $p, string $value): void
    {
        $runs = iterator_to_array($xpath->query('./w:r', $p));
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

    private function fillTableRowCells(DOMDocument $dom, DOMXPath $xpath, DOMElement $tr, array $values): void
    {
        $cells = iterator_to_array($xpath->query('./w:tc', $tr));
        foreach ($values as $idx => $val) {
            if (isset($cells[$idx]) && $cells[$idx] instanceof DOMElement) {
                $p = $xpath->query('./w:p', $cells[$idx])->item(0);
                if ($p instanceof DOMElement) {
                    $this->setParagraphTextPreservingStyle($dom, $xpath, $p, $val);
                }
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
