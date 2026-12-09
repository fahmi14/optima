<?php

namespace App\Services;

use App\Models\DokumenDispensasi;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class DispensasiExportService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * @return array{
     *   vars: array<string, string|int>,
     *   officers: array<int, array<string, mixed>>
     * }
     */
    public function buildPayload(DokumenDispensasi $doc, ?int $onlyUserId = null): array
    {
        $doc->loadMissing(['subKegiatan.periodeKegiatan.masterKegiatan']);

        $tglMulai = $doc->tgl_mulai ? Carbon::parse($doc->tgl_mulai) : now();
        $tglSelesai = $doc->tgl_selesai ? Carbon::parse($doc->tgl_selesai) : $tglMulai->copy();
        if ($tglSelesai->lt($tglMulai)) {
            $tglSelesai = $tglMulai->copy();
        }

        $jumlahHari = (int) $tglMulai->diffInDays($tglSelesai) + 1;

        $vars = [
            'no_surat' => trim((string) ($doc->no_surat ?: '-')),
            'tgl_surat' => $this->formatTanggalIndo($doc->tgl_surat),
            'lampiran' => trim((string) ($doc->lampiran ?: '-')),
            'perihal' => trim((string) ($doc->perihal ?: 'Permohonan Dispensasi')),
            'tujuan_kegiatan' => trim((string) ($doc->tujuan_kegiatan ?: '-')),
            'hari_tanggal' => $this->formatHariTanggalRange($tglMulai, $tglSelesai),
            'tempat' => trim((string) ($doc->tempat ?: 'Aula BPS Kabupaten Wonosobo')),
            'jumlah_hari' => $jumlahHari,
            'terbilang_hari' => $this->terbilang($jumlahHari),
            'kepala_nama' => trim((string) ($doc->kepala_nama ?: '-')),
            'kepala_nip' => trim((string) ($doc->kepala_nip ?: '-')),
        ];

        $rows = is_array($doc->rows_json) ? $doc->rows_json : [];
        $officers = collect($rows)
            ->filter(function ($row) use ($onlyUserId) {
                $isFilled = !empty($row['is_filled']) || (trim((string) ($row['unit_kerja'] ?? '')) !== '' && trim((string) ($row['alamat'] ?? '')) !== '');
                if (!$isFilled) {
                    return false;
                }
                if ($onlyUserId !== null) {
                    return (int) ($row['user_id'] ?? 0) === $onlyUserId;
                }
                return true;
            })
            ->values()
            ->map(function ($row) {
                $unitKerja = trim((string) ($row['unit_kerja'] ?? ''));
                $kepalaUnit = preg_match('/^kepala\s+/i', $unitKerja)
                    ? $unitKerja
                    : 'Kepala ' . $unitKerja;

                return [
                    'user_id' => (int) ($row['user_id'] ?? 0),
                    'nama' => trim((string) ($row['nama'] ?? '-')),
                    'unit_kerja' => $unitKerja,
                    'kepala_unit' => $kepalaUnit,
                    'alamat' => trim((string) ($row['alamat'] ?? '')),
                ];
            })
            ->all();

        return [
            'vars' => $vars,
            'officers' => $officers,
        ];
    }

    public function downloadDocx(DokumenDispensasi $doc, ?int $onlyUserId = null): BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/DISPENSASI.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template DISPENSASI.docx tidak ditemukan di storage/app/templates/DISPENSASI.docx.');
        }

        $payload = $this->buildPayload($doc, $onlyUserId);
        if (empty($payload['officers'])) {
            throw new RuntimeException('Belum ada petugas yang mengisi Unit Kerja dan Alamat untuk dicetak.');
        }

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'dispensasi_' . $doc->id . '_' . time() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template DISPENSASI.docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip DISPENSASI.docx.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di DISPENSASI.docx.');
        }

        $updatedXml = $this->renderDocumentXml($xml, $payload['vars'], $payload['officers']);
        $zip->addFromString('word/document.xml', $updatedXml);
        $zip->close();

        $safeSub = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $doc->subKegiatan?->nama ?: 'Dispensasi');
        if ($onlyUserId !== null && count($payload['officers']) === 1) {
            $safeUser = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $payload['officers'][0]['nama']);
            $downloadName = "Surat_Dispensasi_{$safeUser}.docx";
        } else {
            $downloadName = "Surat_Dispensasi_{$safeSub}.docx";
        }

        return response()->download($outPath, $downloadName)->deleteFileAfterSend(true);
    }

    private function renderDocumentXml(string $xml, array $vars, array $officers): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $body = $xpath->query('//w:body')->item(0);
        if (!$body instanceof DOMElement) {
            return $xml;
        }

        $sectPr = $xpath->query('./w:sectPr', $body)->item(0);

        // Snapshot template children (all nodes before sectPr)
        $templateNodes = [];
        foreach (iterator_to_array($body->childNodes) as $child) {
            if ($child === $sectPr) {
                continue;
            }
            if ($child instanceof DOMElement) {
                $templateNodes[] = $child->cloneNode(true);
            }
            $body->removeChild($child);
        }

        foreach ($officers as $idx => $officer) {
            if ($idx > 0) {
                $pbP = $dom->createElementNS(self::W_NS, 'w:p');
                $pbR = $dom->createElementNS(self::W_NS, 'w:r');
                $pbBr = $dom->createElementNS(self::W_NS, 'w:br');
                $pbBr->setAttributeNS(self::W_NS, 'w:type', 'page');
                $pbR->appendChild($pbBr);
                $pbP->appendChild($pbR);
                if ($sectPr) {
                    $body->insertBefore($pbP, $sectPr);
                } else {
                    $body->appendChild($pbP);
                }
            }

            foreach ($templateNodes as $tplNode) {
                $cloned = $tplNode->cloneNode(true);
                if ($cloned instanceof DOMElement) {
                    $this->applyReplacementsToNode($dom, $xpath, $cloned, $vars, $officer);
                }
                if ($sectPr) {
                    $body->insertBefore($cloned, $sectPr);
                } else {
                    $body->appendChild($cloned);
                }
            }
        }

        return $dom->saveXML() ?: $xml;
    }

    private function applyReplacementsToNode(DOMDocument $dom, DOMXPath $xpath, DOMElement $node, array $vars, array $officer): void
    {
        if ($node->localName === 'p') {
            $text = $node->textContent;
            $trimmed = trim($text);
            if ($trimmed === '') {
                return;
            }

            if (str_contains($text, 'Nomor') && str_contains($text, 'Wonosobo,')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Nomor'],
                    ['tab' => true],
                    ['tab' => true],
                    ['text' => ': ' . $vars['no_surat']],
                    ['tab' => true],
                    ['tab' => true],
                    ['tab' => true],
                    ['text' => '        Wonosobo, ' . $vars['tgl_surat']],
                ]);
            } elseif (str_starts_with($trimmed, 'Lampiran')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Lampiran'],
                    ['tab' => true],
                    ['text' => ': ' . $vars['lampiran']],
                ]);
            } elseif (str_starts_with($trimmed, 'Perihal')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Perihal'],
                    ['tab' => true],
                    ['tab' => true],
                    ['text' => ': ' . $vars['perihal']],
                ]);
            } elseif (str_contains($text, 'Kepala MI')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => $officer['kepala_unit']],
                ]);
            } elseif (str_contains($text, 'Sehubungan dengan pelaksanaan')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => "Sehubungan dengan pelaksanaan {$vars['tujuan_kegiatan']} yang akan dilaksanakan pada:"],
                ]);
            } elseif (str_starts_with($trimmed, 'Hari/Tanggal')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Hari/Tanggal'],
                    ['tab' => true],
                    ['text' => ': ' . $vars['hari_tanggal']],
                ]);
            } elseif (str_starts_with($trimmed, 'Tempat') && str_contains($text, ':')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Tempat'],
                    ['tab' => true],
                    ['text' => ': ' . $vars['tempat']],
                ]);
            } elseif (str_contains($text, 'Maka kami mohon bantuan Saudara')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => "Maka kami mohon bantuan Saudara untuk memberikan dispensasi selama {$vars['jumlah_hari']} ({$vars['terbilang_hari']}) hari pada hari/tanggal seperti tersebut di atas untuk mengikuti kegiatan dimaksud kepada:"],
                ]);
            } elseif (str_starts_with($trimmed, 'Nama') && str_contains($text, ':')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Nama'],
                    ['tab' => true],
                    ['tab' => true],
                    ['text' => ': ' . $officer['nama']],
                ]);
            } elseif (str_starts_with($trimmed, 'Unit Kerja') && str_contains($text, ':')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Unit Kerja'],
                    ['tab' => true],
                    ['text' => ': ' . $officer['unit_kerja']],
                ]);
            } elseif (str_starts_with($trimmed, 'Alamat') && str_contains($text, ':')) {
                $this->replaceParagraphParts($dom, $xpath, $node, [
                    ['text' => 'Alamat'],
                    ['tab' => true],
                    ['tab' => true],
                    ['text' => ': ' . $officer['alamat']],
                ]);
            }
        } elseif ($node->localName === 'tbl') {
            foreach ($xpath->query('.//w:p', $node) as $p) {
                if (!$p instanceof DOMElement) {
                    continue;
                }
                $pt = trim($p->textContent);
                if (str_contains($pt, 'Aluisius Abrianta')) {
                    $this->replaceParagraphParts($dom, $xpath, $p, [
                        ['text' => (string) $vars['kepala_nama']],
                    ]);
                } elseif (str_contains($pt, 'NIP')) {
                    $this->replaceParagraphParts($dom, $xpath, $p, [
                        ['text' => 'NIP ' . $vars['kepala_nip']],
                    ]);
                }
            }
        }
    }

    /**
     * @param array<int, array{text?: string, tab?: bool}> $parts
     */
    private function replaceParagraphParts(DOMDocument $dom, DOMXPath $xpath, DOMElement $p, array $parts): void
    {
        $firstRPr = $xpath->query('./w:r/w:rPr', $p)->item(0);
        $templateRPr = $firstRPr ? $firstRPr->cloneNode(true) : null;

        foreach (iterator_to_array($p->childNodes) as $child) {
            if ($child->localName !== 'pPr') {
                $p->removeChild($child);
            }
        }

        foreach ($parts as $part) {
            $r = $dom->createElementNS(self::W_NS, 'w:r');
            if ($templateRPr) {
                $r->appendChild($templateRPr->cloneNode(true));
            }
            if (!empty($part['tab'])) {
                $r->appendChild($dom->createElementNS(self::W_NS, 'w:tab'));
            } else {
                $t = $dom->createElementNS(self::W_NS, 'w:t');
                $t->setAttribute('xml:space', 'preserve');
                $t->appendChild($dom->createTextNode((string) ($part['text'] ?? '')));
                $r->appendChild($t);
            }
            $p->appendChild($r);
        }
    }

    public function formatTanggalIndo($date): string
    {
        if (!$date) {
            return now()->locale('id')->translatedFormat('d F Y');
        }
        return Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
    }

    public function formatHariTanggalRange(Carbon $start, Carbon $end): string
    {
        $s = $start->copy()->locale('id');
        $e = $end->copy()->locale('id');

        if ($s->isSameDay($e)) {
            return $s->translatedFormat('l, j F Y');
        }
        if ($s->year === $e->year && $s->month === $e->month) {
            return $s->translatedFormat('l') . ' – ' . $e->translatedFormat('l') . ', ' . $s->day . ' – ' . $e->day . ' ' . $e->translatedFormat('F Y');
        }
        if ($s->year === $e->year) {
            return $s->translatedFormat('l') . ' – ' . $e->translatedFormat('l') . ', ' . $s->translatedFormat('j F') . ' – ' . $e->translatedFormat('j F Y');
        }

        return $s->translatedFormat('l, j F Y') . ' – ' . $e->translatedFormat('l, j F Y');
    }

    public function terbilang(int $angka): string
    {
        $angka = abs($angka);
        $baca = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if ($angka < 12) {
            return $baca[$angka];
        }
        if ($angka < 20) {
            return $this->terbilang($angka - 10) . ' belas';
        }
        if ($angka < 100) {
            return trim($this->terbilang((int) ($angka / 10)) . ' puluh ' . $this->terbilang($angka % 10));
        }
        if ($angka < 200) {
            return trim('seratus ' . $this->terbilang($angka - 100));
        }
        if ($angka < 1000) {
            return trim($this->terbilang((int) ($angka / 100)) . ' ratus ' . $this->terbilang($angka % 100));
        }
        return (string) $angka;
    }
}
