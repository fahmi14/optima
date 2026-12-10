<?php

namespace App\Services;

use App\Models\DokumenKak;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class KakExportService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * @return array{
     *   vars: array<string, mixed>,
     *   dasar_hukum: array<int, string>,
     *   tujuan_poin: array<int, string>,
     *   rab_rows: array<int, array<string, mixed>>
     * }
     */
    public function buildPayload(DokumenKak $doc): array
    {
        $doc->loadMissing(['subKegiatan.periodeKegiatan.masterKegiatan']);

        $dasarHukum = is_array($doc->dasar_hukum_json) && !empty($doc->dasar_hukum_json)
            ? array_values(array_filter(array_map('trim', $doc->dasar_hukum_json)))
            : [
                'Undang-Undang Nomor 16 Tahun 1997 tentang Statistik;',
                'Peraturan Pemerintah RI Nomor 51 Tahun 1999 tentang Penyelenggaraan Statistik;',
                'Peraturan Presiden RI Nomor 86 Tahun 2007 tentang Badan Pusat Statistik;',
                'Peraturan Kepala Badan Pusat Statistik Nomor 7 Tahun 2008 tentang Organisasi dan Tata Kerja Badan Pusat Statistik;',
            ];

        $tujuanPoin = is_array($doc->tujuan_poin_json) && !empty($doc->tujuan_poin_json)
            ? array_values(array_filter(array_map('trim', $doc->tujuan_poin_json)))
            : ['Terselenggaranya kegiatan sesuai jadwal dan pedoman yang telah ditetapkan.'];

        $rabRows = is_array($doc->rab_rows_json) ? array_values($doc->rab_rows_json) : [];

        return [
            'vars' => [
                'tahun' => (string) ($doc->tahun ?: now()->year),
                'judul_1' => trim((string) ($doc->judul_1 ?: 'KERANGKA ACUAN KERJA')),
                'judul_2' => trim((string) ($doc->judul_2 ?: ($doc->subKegiatan?->nama ?: '-'))),
                'judul_3' => trim((string) ($doc->judul_3 ?: 'BPS KABUPATEN WONOSOBO')),
                'program_kode' => trim((string) ($doc->program_kode ?: '054.01.GG')),
                'program_nama' => trim((string) ($doc->program_nama ?: 'Program Penyediaan dan Pelayanan Informasi Statistik')),
                'kegiatan_kode' => trim((string) ($doc->kegiatan_kode ?: '-')),
                'kegiatan_nama' => trim((string) ($doc->kegiatan_nama ?: '-')),
                'kro_kode' => trim((string) ($doc->kro_kode ?: '-')),
                'kro_nama' => trim((string) ($doc->kro_nama ?: '-')),
                'ro_kode' => trim((string) ($doc->ro_kode ?: '-')),
                'ro_nama' => trim((string) ($doc->ro_nama ?: '-')),
                'komponen_kode' => trim((string) ($doc->komponen_kode ?: '-')),
                'komponen_nama' => trim((string) ($doc->komponen_nama ?: '-')),
                'latar_belakang' => trim((string) ($doc->latar_belakang ?: '-')),
                'tujuan_pengantar' => trim((string) ($doc->tujuan_pengantar ?: 'Tujuan dari kegiatan ini antara lain:')),
                'peserta' => trim((string) ($doc->peserta ?: '-')),
                'jadwal_lokasi' => trim((string) ($doc->jadwal_lokasi ?: '-')),
                'no_dipa' => trim((string) ($doc->no_dipa ?: '-')),
                'tgl_dipa' => $this->formatTanggalIndo($doc->tgl_dipa),
                'keluaran' => trim((string) ($doc->keluaran ?: '-')),
                'tgl_kak' => $this->formatTanggalIndo($doc->tgl_kak),
                'ppk_nama' => trim((string) ($doc->ppk_nama ?: '-')),
            ],
            'dasar_hukum' => $dasarHukum,
            'tujuan_poin' => $tujuanPoin,
            'rab_rows' => $rabRows,
        ];
    }

    public function downloadDocx(DokumenKak $doc): BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/KAK.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template KAK.docx tidak ditemukan di storage/app/templates/KAK.docx.');
        }

        $payload = $this->buildPayload($doc);

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'kak_' . $doc->id . '_' . time() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template KAK.docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip KAK.docx.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di KAK.docx.');
        }

        $updatedXml = $this->renderDocumentXml($xml, $payload);
        $zip->addFromString('word/document.xml', $updatedXml);
        $zip->close();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $doc->subKegiatan?->nama ?: 'KAK');
        $downloadName = "KAK_{$safeName}_{$doc->tahun}.docx";

        return response()->download($outPath, $downloadName)->deleteFileAfterSend(true);
    }

    private function renderDocumentXml(string $xml, array $payload): string
    {
        $vars = $payload['vars'];
        $dasarHukum = $payload['dasar_hukum'];
        $tujuanPoin = $payload['tujuan_poin'];
        $rabRows = $payload['rab_rows'];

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

        $dasarHukumNodes = [];
        $tujuanPoinNodes = [];
        $afterTahunAnggaran = false;

        foreach (iterator_to_array($xpath->query('./w:p', $body)) as $p) {
            if (!$p instanceof DOMElement) {
                continue;
            }
            $text = $p->textContent;
            $trimmed = trim($text);
            if ($trimmed === '') {
                continue;
            }

            if ($afterTahunAnggaran && $trimmed === '2026') {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['tahun']]]);
                $afterTahunAnggaran = false;
                continue;
            }

            if ($trimmed === 'TAHUN ANGGARAN') {
                $afterTahunAnggaran = true;
                continue;
            }

            if ($trimmed === 'PERJALANAN DINAS BIASA') {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['judul_1']]]);
            } elseif ($trimmed === 'KONSULTASI, EVALUASI DAN KOORDINASI') {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['judul_2']]]);
            } elseif ($trimmed === 'TIM DISTRIBUSI PROVINSI JAWA TENGAH') {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['judul_3']]]);
            } elseif (str_starts_with($trimmed, 'Program') && str_contains($text, '(054.01.GG)')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => 'Program'], ['tab' => true], ['text' => ':'], ['tab' => true],
                    ['text' => "({$vars['program_kode']})"], ['tab' => true], ['text' => $vars['program_nama']],
                ]);
            } elseif (str_starts_with($trimmed, 'Kegiatan') && str_contains($text, '(2903)')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => 'Kegiatan'], ['tab' => true], ['text' => ':'], ['tab' => true],
                    ['text' => "({$vars['kegiatan_kode']})"], ['tab' => true], ['text' => $vars['kegiatan_nama']],
                ]);
            } elseif (str_starts_with($trimmed, 'Klasifikasi Rincian Output')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => 'Klasifikasi Rincian Output'], ['tab' => true], ['text' => ':'], ['tab' => true],
                    ['text' => "({$vars['kro_kode']})"], ['tab' => true], ['text' => $vars['kro_nama']],
                ]);
            } elseif (str_starts_with($trimmed, 'Rincian Output')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => 'Rincian Output'], ['tab' => true], ['text' => ':'], ['tab' => true],
                    ['text' => "({$vars['ro_kode']})"], ['tab' => true], ['text' => $vars['ro_nama']],
                ]);
            } elseif (str_starts_with($trimmed, 'Komponen') && str_contains($text, '(051)')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => 'Komponen'], ['tab' => true], ['text' => ':'], ['tab' => true],
                    ['text' => "({$vars['komponen_kode']})"], ['tab' => true], ['text' => $vars['komponen_nama']],
                ]);
            } elseif (str_starts_with($trimmed, 'Tahun') && str_contains($text, '2026')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => 'Tahun'], ['tab' => true], ['text' => ':'], ['tab' => true],
                    ['text' => $vars['tahun']],
                ]);
            } elseif (str_contains($text, 'Badan Pusat Statistik (BPS) sebagai lembaga pemerintah')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['latar_belakang']]]);
            } elseif (str_contains($text, 'Undang-Undang Nomor 16') || str_contains($text, 'Peraturan Pemerintah RI') || str_contains($text, 'Peraturan Presiden RI') || str_contains($text, 'Peraturan Kepala Badan Pusat Statistik')) {
                $dasarHukumNodes[] = $p;
            } elseif (str_contains($text, 'Tujuan dari kegiatan')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['tujuan_pengantar']]]);
            } elseif (str_contains($text, 'Terselenggaranya Pertemuan') || str_contains($text, 'Terselenggaranya Evaluasi') || str_contains($text, 'Peningkatan Kualitas Statistik')) {
                $tujuanPoinNodes[] = $p;
            } elseif (str_contains($text, 'Ketua atau Staf Tim Distribusi')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['peserta']]]);
            } elseif (str_contains($text, 'Hotel Pandanaran Semarang')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['jadwal_lokasi']]]);
            } elseif (str_contains($text, 'Seluruh pembiayaan bersumber pada DIPA')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [
                    ['text' => "Seluruh pembiayaan bersumber pada DIPA BPS Kabupaten Wonosobo Nomor {$vars['no_dipa']} tanggal {$vars['tgl_dipa']}, dengan rincian sebagai berikut :"],
                ]);
            } elseif (str_contains($text, 'Hasil yang diharapkan dari pelaksanaan')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['keluaran']]]);
            } elseif (str_contains($text, 'Wonosobo, 9 November 2026')) {
                $this->replaceParagraphParts($dom, $xpath, $p, [['text' => 'Wonosobo, ' . $vars['tgl_kak']]]);
            }
        }

        // Rebuild dynamic lists (Dasar Hukum & Tujuan Poin)
        $this->rebuildListNodes($dom, $xpath, $body, $dasarHukumNodes, $dasarHukum);
        $this->rebuildListNodes($dom, $xpath, $body, $tujuanPoinNodes, $tujuanPoin);

        // Update Tables
        $tables = iterator_to_array($xpath->query('./w:tbl', $body));
        if (isset($tables[0]) && $tables[0] instanceof DOMElement) {
            $trs = iterator_to_array($xpath->query('./w:tr', $tables[0]));
            $map = [
                0 => "[{$vars['program_kode']}] {$vars['program_nama']}",
                1 => "[{$vars['kegiatan_kode']}] {$vars['kegiatan_nama']}",
                2 => "[{$vars['ro_kode']}] {$vars['ro_nama']}",
                3 => "[{$vars['komponen_kode']}] {$vars['komponen_nama']}",
            ];
            foreach ($map as $rIdx => $val) {
                if (isset($trs[$rIdx])) {
                    $tcs = $xpath->query('./w:tc', $trs[$rIdx]);
                    if ($tcs->length >= 3) {
                        $p = $xpath->query('.//w:p', $tcs->item(2))->item(0);
                        if ($p instanceof DOMElement) {
                            $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $val]]);
                        }
                    }
                }
            }
        }

        // RAB Table (Table 1)
        if (isset($tables[1]) && $tables[1] instanceof DOMElement) {
            $tbl = $tables[1];
            $trs = iterator_to_array($xpath->query('./w:tr', $tbl));
            $akunRowTpl = isset($trs[1]) ? $trs[1]->cloneNode(true) : null;
            $itemRowTpl = isset($trs[2]) ? $trs[2]->cloneNode(true) : null;
            for ($i = 1; $i < count($trs); $i++) {
                $tbl->removeChild($trs[$i]);
            }

            if ($itemRowTpl instanceof DOMElement) {
                $lastAkun = null;
                foreach ($rabRows as $row) {
                    $akun = trim((string) ($row['akun'] ?? ''));
                    $akunNama = trim((string) ($row['akun_nama'] ?? ''));
                    if ($akun !== '' && $akun !== $lastAkun && $akunRowTpl instanceof DOMElement) {
                        $akunTr = $akunRowTpl->cloneNode(true);
                        if ($akunTr instanceof DOMElement) {
                            $tcs = $xpath->query('./w:tc', $akunTr);
                            if ($tcs->length >= 2) {
                                $p0 = $xpath->query('.//w:p', $tcs->item(0))->item(0);
                                $p1 = $xpath->query('.//w:p', $tcs->item(1))->item(0);
                                if ($p0 instanceof DOMElement) $this->replaceParagraphParts($dom, $xpath, $p0, [['text' => $akun]]);
                                if ($p1 instanceof DOMElement) $this->replaceParagraphParts($dom, $xpath, $p1, [['text' => $akunNama ?: '-']]);
                            }
                            $tbl->appendChild($akunTr);
                        }
                        $lastAkun = $akun;
                    }

                    $itemTr = $itemRowTpl->cloneNode(true);
                    if ($itemTr instanceof DOMElement) {
                        $tcs = $xpath->query('./w:tc', $itemTr);
                        $vol = (float) ($row['volume'] ?? 0);
                        $harga = (float) ($row['harga_satuan'] ?? 0);
                        $jumlah = (float) ($row['jumlah'] ?? ($vol * $harga));
                        $vals = [
                            0 => '',
                            1 => (string) ($row['uraian'] ?? '-'),
                            2 => rtrim(rtrim(number_format($vol, 2, ',', '.'), '0'), ','),
                            3 => (string) ($row['satuan'] ?? '-'),
                            4 => number_format($harga, 0, ',', '.'),
                            5 => number_format($jumlah, 0, ',', '.'),
                        ];
                        foreach ($vals as $cIdx => $txt) {
                            $tc = $tcs->item($cIdx);
                            if ($tc) {
                                $p = $xpath->query('.//w:p', $tc)->item(0);
                                if ($p instanceof DOMElement) {
                                    $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $txt]]);
                                }
                            }
                        }
                        $tbl->appendChild($itemTr);
                    }
                }
            }
        }

        // Signature Table (Table 2)
        if (isset($tables[2]) && $tables[2] instanceof DOMElement) {
            foreach ($xpath->query('.//w:p', $tables[2]) as $p) {
                if ($p instanceof DOMElement && str_contains($p->textContent, 'Fara Ika Nastiti')) {
                    $this->replaceParagraphParts($dom, $xpath, $p, [['text' => $vars['ppk_nama']]]);
                }
            }
        }

        return $dom->saveXML() ?: $xml;
    }

    private function rebuildListNodes(DOMDocument $dom, DOMXPath $xpath, DOMElement $body, array $templateNodes, array $items): void
    {
        if (empty($templateNodes)) {
            return;
        }
        $anchor = $templateNodes[0];
        $proto = $anchor->cloneNode(true);

        foreach ($items as $itemText) {
            $clone = $proto->cloneNode(true);
            if ($clone instanceof DOMElement) {
                $this->replaceParagraphParts($dom, $xpath, $clone, [['text' => $itemText]]);
                $body->insertBefore($clone, $anchor);
            }
        }

        foreach ($templateNodes as $old) {
            if ($old->parentNode === $body) {
                $body->removeChild($old);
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
            return now()->locale('id')->translatedFormat('j F Y');
        }
        return Carbon::parse($date)->locale('id')->translatedFormat('j F Y');
    }
}
