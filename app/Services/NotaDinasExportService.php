<?php

namespace App\Services;

use App\Models\DokumenNotaDinas;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class NotaDinasExportService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    /**
     * @return array{
     *   vars: array<string, string>,
     *   rekap_rows: array<int, array<string, mixed>>,
     *   total_peserta: int,
     *   peserta_rows: array<int, array<string, mixed>>
     * }
     */
    public function buildPayload(DokumenNotaDinas $nd): array
    {
        $nd->loadMissing(['pokItem', 'subKegiatan.periodeKegiatan.masterKegiatan']);
        $rekapRows = is_array($nd->rekap_peserta_json) ? $nd->rekap_peserta_json : [];
        $pesertaRows = is_array($nd->peserta_json) ? $nd->peserta_json : [];

        $totalPeserta = 0;
        foreach ($rekapRows as $r) {
            $totalPeserta += (int) ($r['jumlah'] ?? 0);
        }
        if ($totalPeserta === 0 && !empty($pesertaRows)) {
            $totalPeserta = count($pesertaRows);
        }

        $mataAnggaran = trim((string) $nd->mata_anggaran);
        // Jika masih tersimpan format lama "... (2896)", konversi ke "kode : uraian"
        if (!preg_match('/^[A-Za-z0-9.]+\s*:/m', $mataAnggaran)) {
            if ($nd->pokItem) {
                $pok = $nd->pokItem;
                $kroSuffix = $pok->kro_kode && str_contains($pok->kro_kode, '.') ? substr($pok->kro_kode, strpos($pok->kro_kode, '.') + 1) : ($pok->kro_kode ?: '-');
                $roSuffix = $pok->ro_kode && str_contains($pok->ro_kode, '.') ? substr($pok->ro_kode, strrpos($pok->ro_kode, '.') + 1) : ($pok->ro_kode ?: '-');
                $roRaw = trim((string) ($pok->ro_nama ?: ''));
                if (str_contains($roRaw, ':')) {
                    [$bmaPart, $roPart] = array_map('trim', explode(':', $roRaw, 2));
                    $roTitle = mb_convert_case(mb_strtolower($roPart, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
                } else {
                    $bmaPart = trim((string) ($pok->kro_nama ?: '-'));
                    $roTitle = $roRaw !== '' ? mb_convert_case(mb_strtolower($roRaw, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : '-';
                }
                $mataAnggaran = implode("\n", [
                    ($pok->kegiatan_kode ?: '-') . ' : ' . ($pok->kegiatan_nama ?: '-'),
                    $kroSuffix . ' : ' . $bmaPart,
                    $roSuffix . ' : ' . $roTitle,
                    ($pok->akun_kode ?: '-') . ' : ' . ($pok->akun_nama ?: '-'),
                ]);
            } else {
                $mataAnggaran = $this->convertLegacyMataAnggaran($mataAnggaran);
            }
        }

        $periode = $nd->subKegiatan?->periodeKegiatan;
        $master = $periode?->masterKegiatan;
        $defaultKegiatan = trim(implode(' ', array_filter([
            trim((string) ($master?->nama_lengkap ?: $master?->nama ?: '')),
            trim((string) ($periode?->nama_periode ?? '')),
        ])));

        $kegiatanVal = trim((string) $nd->kegiatan);
        if ($defaultKegiatan !== '' && ($kegiatanVal === '' || str_contains($kegiatanVal, 'Disinkronkan dari Rencana Kegiatan'))) {
            $kegiatanVal = $defaultKegiatan;
        }

        $tujuanVal = trim((string) $nd->tujuan);
        if ($defaultKegiatan !== '' && str_contains($tujuanVal, 'Disinkronkan dari Rencana Kegiatan')) {
            $tujuanVal = str_replace('Disinkronkan dari Rencana Kegiatan', $defaultKegiatan, $tujuanVal);
        }

        $vars = [
            '$tgl_surat' => $this->formatTanggalIndo($nd->tgl_surat),
            '$kegiatan' => $kegiatanVal,
            '$tahun' => (string) $nd->tahun,
            '$hari' => trim((string) $nd->hari),
            '$tgl' => $this->formatTanggalIndo($nd->tgl),
            '$jam_mulai' => trim((string) $nd->jam_mulai),
            '$jam_selesai' => trim((string) $nd->jam_selesai),
            '$tujuan' => $tujuanVal,
            '$tempat' => trim((string) $nd->tempat),
            '$mata_anggaran' => $mataAnggaran,
            '$ketuatim' => trim((string) $nd->ketuatim),
            '$nip' => trim((string) ($nd->nip ?: '-')),
        ];

        return [
            'vars' => $vars,
            'rekap_rows' => $rekapRows,
            'total_peserta' => $totalPeserta,
            'peserta_rows' => $pesertaRows,
        ];
    }

    public function downloadDocx(DokumenNotaDinas $nd): BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/NOTADINAS.docx');
        if (!file_exists($templatePath)) {
            throw new RuntimeException('Template NOTADINAS.docx tidak ditemukan di storage/app/templates/NOTADINAS.docx.');
        }

        $payload = $this->buildPayload($nd);

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $outPath = $tmpDir . DIRECTORY_SEPARATOR . 'notadinas_' . $nd->id . '_' . time() . '.docx';
        if (!copy($templatePath, $outPath)) {
            throw new RuntimeException('Gagal menyalin template NOTADINAS.docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath) !== true) {
            throw new RuntimeException('Gagal membuka arsip NOTADINAS.docx.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('word/document.xml tidak ditemukan di NOTADINAS.docx.');
        }

        $updatedXml = $this->renderDocumentXml(
            $xml,
            $payload['vars'],
            $payload['rekap_rows'],
            $payload['total_peserta'],
            $payload['peserta_rows']
        );
        $zip->addFromString('word/document.xml', $updatedXml);
        $zip->close();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $nd->subKegiatan?->nama ?: 'NotaDinas');
        $downloadName = "Nota_Dinas_{$safeName}_{$nd->tahun}.docx";

        return response()->download($outPath, $downloadName)->deleteFileAfterSend(true);
    }

    private function renderDocumentXml(
        string $xml,
        array $vars,
        array $rekapRows,
        int $totalPeserta,
        array $pesertaRows
    ): string {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        // Hapus baris kosong di akhir tabel ISI NOTA DINAS agar tidak membuat halaman 2 kosong
        $bodyTables = iterator_to_array($xpath->query('//w:body/w:tbl'));
        foreach ($bodyTables as $bt) {
            if (!$bt instanceof DOMElement) {
                continue;
            }
            $trList = iterator_to_array($xpath->query('./w:tr', $bt));
            if (count($trList) >= 3) {
                $lastTr = end($trList);
                if ($lastTr instanceof DOMElement && trim($lastTr->textContent) === '') {
                    $bt->removeChild($lastTr);
                }
            }
        }

        $paragraphs = iterator_to_array($xpath->query('//w:p'));
        foreach ($paragraphs as $p) {
            if (!$p instanceof DOMElement) {
                continue;
            }

            $fullText = $p->textContent;
            if (!str_contains($fullText, '$')) {
                continue;
            }

            if (str_contains($fullText, '$table_rekap_peserta')) {
                $tbl = $this->buildBorderlessRekapTable($dom, $rekapRows, $totalPeserta);
                $p->parentNode?->replaceChild($tbl, $p);
                continue;
            }

            if (str_contains($fullText, '$mata_anggaran')) {
                $tbl = $this->buildBorderlessMataAnggaranTable($dom, $vars['$mata_anggaran'] ?? '');
                $p->parentNode?->replaceChild($tbl, $p);
                continue;
            }

            if (str_contains($fullText, '$table_peserta')) {
                $tbl = $this->buildBorderedPesertaTable($dom, $pesertaRows);
                $p->parentNode?->replaceChild($tbl, $p);
                continue;
            }

            $replaced = strtr($fullText, $vars);
            $this->replaceParagraphText($dom, $xpath, $p, $replaced);
        }

        return $dom->saveXML() ?: $xml;
    }

    private function replaceParagraphText(DOMDocument $dom, DOMXPath $xpath, DOMElement $p, string $newText): void
    {
        $runs = $xpath->query('./w:r', $p);
        $firstRPr = null;
        if ($runs->length > 0 && $runs->item(0) instanceof DOMElement) {
            $rPr = $xpath->query('./w:rPr', $runs->item(0))->item(0);
            if ($rPr instanceof DOMElement) {
                $firstRPr = $rPr->cloneNode(true);
            }
        }

        $pPr = $xpath->query('./w:pPr', $p)->item(0);
        $children = iterator_to_array($p->childNodes);
        foreach ($children as $child) {
            if ($pPr && $child->isSameNode($pPr)) {
                continue;
            }
            $p->removeChild($child);
        }

        $lines = preg_split('/\r\n|\r|\n/', $newText) ?: [$newText];
        $r = $dom->createElementNS(self::W_NS, 'w:r');
        if ($firstRPr) {
            $r->appendChild($firstRPr);
        }

        foreach ($lines as $idx => $line) {
            if ($idx > 0) {
                $r->appendChild($dom->createElementNS(self::W_NS, 'w:br'));
            }
            $t = $dom->createElementNS(self::W_NS, 'w:t');
            $t->setAttribute('xml:space', 'preserve');
            $t->appendChild($dom->createTextNode($line));
            $r->appendChild($t);
        }

        $p->appendChild($r);
    }

    private function buildBorderlessRekapTable(DOMDocument $dom, array $rekapRows, int $totalPeserta): DOMElement
    {
        $tbl = $dom->createElementNS(self::W_NS, 'w:tbl');
        $tblPr = $dom->createElementNS(self::W_NS, 'w:tblPr');

        $tblW = $dom->createElementNS(self::W_NS, 'w:tblW');
        $tblW->setAttributeNS(self::W_NS, 'w:w', '4400');
        $tblW->setAttributeNS(self::W_NS, 'w:type', 'dxa');
        $tblPr->appendChild($tblW);

        $tblBorders = $dom->createElementNS(self::W_NS, 'w:tblBorders');
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
            $b = $dom->createElementNS(self::W_NS, "w:{$side}");
            $b->setAttributeNS(self::W_NS, 'w:val', 'none');
            $tblBorders->appendChild($b);
        }
        $tblPr->appendChild($tblBorders);
        $tbl->appendChild($tblPr);

        $widths = [400, 2200, 250, 1550];
        $aligns = ['left', 'left', 'center', 'left'];

        foreach ($rekapRows as $idx => $row) {
            $role = trim((string) ($row['role'] ?? '-'));
            $jumlah = (int) ($row['jumlah'] ?? 0);
            $tbl->appendChild($this->createRow(
                $dom,
                [($idx + 1) . '.', $role, ':', "{$jumlah} orang"],
                $widths,
                $aligns,
                false,
                '20'
            ));
        }

        $tbl->appendChild($this->createRow(
            $dom,
            ['', 'Jumlah', ':', "{$totalPeserta} orang"],
            $widths,
            $aligns,
            true,
            '20'
        ));

        return $tbl;
    }

    private function buildBorderlessMataAnggaranTable(DOMDocument $dom, string $rawMataAnggaran): DOMElement
    {
        $tbl = $dom->createElementNS(self::W_NS, 'w:tbl');
        $tblPr = $dom->createElementNS(self::W_NS, 'w:tblPr');

        $tblW = $dom->createElementNS(self::W_NS, 'w:tblW');
        $tblW->setAttributeNS(self::W_NS, 'w:w', '5200');
        $tblW->setAttributeNS(self::W_NS, 'w:type', 'dxa');
        $tblPr->appendChild($tblW);

        $tblBorders = $dom->createElementNS(self::W_NS, 'w:tblBorders');
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
            $b = $dom->createElementNS(self::W_NS, "w:{$side}");
            $b->setAttributeNS(self::W_NS, 'w:val', 'none');
            $tblBorders->appendChild($b);
        }
        $tblPr->appendChild($tblBorders);
        $tbl->appendChild($tblPr);

        $widths = [850, 220, 4130];
        $aligns = ['left', 'center', 'left'];
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawMataAnggaran) ?: [])));

        foreach ($lines as $line) {
            if (preg_match('/^([A-Za-z0-9.]+)\s*:\s*(.+)$/', $line, $m)) {
                $tbl->appendChild($this->createRow($dom, [trim($m[1]), ':', trim($m[2])], $widths, $aligns, false, '20'));
            } else {
                $tbl->appendChild($this->createRow($dom, ['', '', $line], $widths, $aligns, false, '20'));
            }
        }

        return $tbl;
    }

    private function buildBorderedPesertaTable(DOMDocument $dom, array $pesertaRows): DOMElement
    {
        $tbl = $dom->createElementNS(self::W_NS, 'w:tbl');
        $tblPr = $dom->createElementNS(self::W_NS, 'w:tblPr');

        $tblW = $dom->createElementNS(self::W_NS, 'w:tblW');
        $tblW->setAttributeNS(self::W_NS, 'w:w', '9000');
        $tblW->setAttributeNS(self::W_NS, 'w:type', 'dxa');
        $tblPr->appendChild($tblW);

        $tblBorders = $dom->createElementNS(self::W_NS, 'w:tblBorders');
        foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
            $b = $dom->createElementNS(self::W_NS, "w:{$side}");
            $b->setAttributeNS(self::W_NS, 'w:val', 'single');
            $b->setAttributeNS(self::W_NS, 'w:sz', '4');
            $b->setAttributeNS(self::W_NS, 'w:space', '0');
            $b->setAttributeNS(self::W_NS, 'w:color', '000000');
            $tblBorders->appendChild($b);
        }
        $tblPr->appendChild($tblBorders);
        $tbl->appendChild($tblPr);

        $widths = [700, 3600, 2200, 2500];
        $aligns = ['center', 'left', 'center', 'center'];

        $tbl->appendChild($this->createRow($dom, ['No.', 'Nama', 'Kecamatan', 'Keterangan'], $widths, ['center', 'left', 'center', 'center'], true));

        foreach ($pesertaRows as $idx => $row) {
            $tbl->appendChild($this->createRow(
                $dom,
                [
                    (string) ($idx + 1),
                    (string) ($row['nama'] ?? '-'),
                    (string) ($row['kecamatan'] ?? '-'),
                    (string) ($row['keterangan'] ?? '-'),
                ],
                $widths,
                $aligns,
                false
            ));
        }

        return $tbl;
    }

    private function convertLegacyMataAnggaran(string $raw): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));
        $out = [];
        foreach ($lines as $idx => $line) {
            if (preg_match('/^(.+?)\s*\(([A-Za-z0-9.]+)\)\s*$/', $line, $m)) {
                $text = trim($m[1]);
                $code = trim($m[2]);
                if (str_contains($code, '.')) {
                    $parts = explode('.', $code);
                    $kroCode = $parts[1] ?? $code;
                    $roCode = end($parts) ?: $code;
                    if (str_contains($text, ':')) {
                        [$bmaPart, $roPart] = array_map('trim', explode(':', $text, 2));
                        $out[] = "{$kroCode} : {$bmaPart}";
                        $out[] = "{$roCode} : " . mb_convert_case(mb_strtolower($roPart, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
                    } else {
                        $out[] = "{$roCode} : {$text}";
                    }
                    continue;
                }
                // Lewati baris komponen (baris ke-3 dengan kode 3 digit seperti 005)
                if ($idx === 2 && preg_match('/^\d{3}$/', $code)) {
                    continue;
                }
                $out[] = "{$code} : {$text}";
            } else {
                $out[] = $line;
            }
        }
        return !empty($out) ? implode("\n", $out) : $raw;
    }

    private function createRow(DOMDocument $dom, array $cells, array $widths, array $aligns, bool $bold, string $fontSize = '22'): DOMElement
    {
        $tr = $dom->createElementNS(self::W_NS, 'w:tr');
        foreach ($cells as $idx => $text) {
            $tc = $dom->createElementNS(self::W_NS, 'w:tc');
            $tcPr = $dom->createElementNS(self::W_NS, 'w:tcPr');

            $tcW = $dom->createElementNS(self::W_NS, 'w:tcW');
            $tcW->setAttributeNS(self::W_NS, 'w:w', (string) ($widths[$idx] ?? 2000));
            $tcW->setAttributeNS(self::W_NS, 'w:type', 'dxa');
            $tcPr->appendChild($tcW);
            $tc->appendChild($tcPr);

            $p = $dom->createElementNS(self::W_NS, 'w:p');
            $pPr = $dom->createElementNS(self::W_NS, 'w:pPr');
            $jc = $dom->createElementNS(self::W_NS, 'w:jc');
            $jc->setAttributeNS(self::W_NS, 'w:val', $aligns[$idx] ?? 'left');
            $pPr->appendChild($jc);

            $spacing = $dom->createElementNS(self::W_NS, 'w:spacing');
            $spacing->setAttributeNS(self::W_NS, 'w:before', '40');
            $spacing->setAttributeNS(self::W_NS, 'w:after', '40');
            $pPr->appendChild($spacing);
            $p->appendChild($pPr);

            $r = $dom->createElementNS(self::W_NS, 'w:r');
            $rPr = $dom->createElementNS(self::W_NS, 'w:rPr');
            $rFonts = $dom->createElementNS(self::W_NS, 'w:rFonts');
            $rFonts->setAttributeNS(self::W_NS, 'w:ascii', 'Arial');
            $rFonts->setAttributeNS(self::W_NS, 'w:hAnsi', 'Arial');
            $rPr->appendChild($rFonts);
            $sz = $dom->createElementNS(self::W_NS, 'w:sz');
            $sz->setAttributeNS(self::W_NS, 'w:val', $fontSize);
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
