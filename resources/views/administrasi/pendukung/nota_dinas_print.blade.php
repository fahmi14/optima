<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Dinas - {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }}</title>
    <style>
        @page { margin: 2cm 2.2cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.45; color: #111; }
        .title { text-align: center; font-weight: bold; font-size: 13pt; letter-spacing: 0.5px; margin-bottom: 14px; text-decoration: underline; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 3px 4px; vertical-align: top; }
        .meta-label { width: 110px; }
        .meta-colon { width: 14px; text-align: center; }
        .section-bar { width: 100%; border-collapse: collapse; border-top: 2px solid #000; border-bottom: 2px solid #000; margin: 10px 0 14px; }
        .section-bar td { padding: 5px 4px; font-weight: bold; font-size: 10.5pt; }
        .rekap-table { border-collapse: collapse; margin: 10px 0 12px 16px; }
        .rekap-table td { padding: 2px 6px; border: none; }
        .mata-anggaran { margin: 6px 0 14px 16px; white-space: pre-line; font-weight: 500; }
        .ttd-wrap { width: 100%; margin-top: 24px; }
        .ttd-box { width: 48%; margin-left: 52%; }
        .ttd-space { height: 56px; }
        .page-break { page-break-before: always; }
        .lampiran-title { font-weight: bold; margin-bottom: 10px; font-size: 11pt; }
        .peserta-table { width: 100%; border-collapse: collapse; font-size: 10pt; }
        .peserta-table th, .peserta-table td { border: 1px solid #000; padding: 5px 7px; }
        .peserta-table th { background: #f3f4f6; text-align: center; font-weight: bold; }
    </style>
</head>
<body>
    <div class="title">NOTA DINAS</div>

    <table class="meta-table">
        <tr><td class="meta-label">Tanggal</td><td class="meta-colon">:</td><td>{{ $vars['$tgl_surat'] }}</td></tr>
        <tr><td class="meta-label">Kepada</td><td class="meta-colon">:</td><td>Yth Kepala BPS Kabupaten Wonosobo</td></tr>
        <tr><td class="meta-label">Tembusan</td><td class="meta-colon">:</td><td>Yth Pejabat Pembuat Komitmen BPS Kabupaten Wonosobo</td></tr>
        <tr><td class="meta-label">Dari</td><td class="meta-colon">:</td><td>Koordinator Tim {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }} BPS Kabupaten Wonosobo</td></tr>
    </table>

    <table class="section-bar">
        <tr>
            <td style="width: 55%;">ISI NOTA DINAS</td>
            <td style="width: 45%; text-align: right;">TANGGAPAN/TINDAK LANJUT</td>
        </tr>
    </table>

    <p style="text-align: justify;">
        Dalam rangka Pendataan {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }}, dengan ini mohon diperkenankan
        {{ $vars['$tujuan'] }} kegiatan tersebut pada hari {{ $vars['$hari'] }} tanggal {{ $vars['$tgl'] }},
        pukul {{ $vars['$jam_mulai'] }} s.d {{ $vars['$jam_selesai'] }} WIB di {{ $vars['$tempat'] }} Kantor BPS Kabupaten Wonosobo.
        Adapun rinciannya peserta sebagai berikut:
    </p>

    <table class="rekap-table">
        @foreach($rekapRows as $idx => $r)
            <tr>
                <td style="width: 24px;">{{ $idx + 1 }}.</td>
                <td style="min-width: 170px;">{{ $r['role'] ?? '-' }}</td>
                <td style="width: 14px; text-align: center;">:</td>
                <td>{{ (int) ($r['jumlah'] ?? 0) }} orang</td>
            </tr>
        @endforeach
        <tr style="font-weight: bold;">
            <td></td>
            <td>Jumlah</td>
            <td style="text-align: center;">:</td>
            <td>{{ $totalPeserta }} orang</td>
        </tr>
    </table>

    <p>
        Anggaran kegiatan tersebut di atas dibebankan pada POK Satker BPS Kab. Wonosobo tahun anggaran {{ $vars['$tahun'] }}, dengan mata anggaran :
    </p>
    <table style="border-collapse: collapse; margin: 6px 0 14px 16px; width: 95%;">
        @foreach(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $vars['$mata_anggaran']) ?: [])) as $line)
            @if(preg_match('/^([A-Za-z0-9.]+)\s*:\s*(.+)$/', $line, $m))
                <tr>
                    <td style="width: 72px; vertical-align: top; padding: 2px 4px;">{{ trim($m[1]) }}</td>
                    <td style="width: 14px; vertical-align: top; text-align: center; padding: 2px 4px;">:</td>
                    <td style="vertical-align: top; padding: 2px 4px;">{{ trim($m[2]) }}</td>
                </tr>
            @else
                <tr>
                    <td colspan="3" style="padding: 2px 4px;">{{ $line }}</td>
                </tr>
            @endif
        @endforeach
    </table>

    <p>Demikian atas perhatiannya disampaikan terima kasih.</p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Koordinator Tim {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }}</div>
            <div>BPS Kabupaten Wonosobo</div>
            <div class="ttd-space"></div>
            <div style="font-weight: bold;">{{ $vars['$ketuatim'] }}</div>
            <div>NIP {{ $vars['$nip'] }}</div>
        </div>
    </div>

    <div class="page-break"></div>

    <div class="lampiran-title">Daftar Nama Peserta</div>
    <table class="peserta-table">
        <thead>
            <tr>
                <th style="width: 42px;">No.</th>
                <th>Nama</th>
                <th style="width: 140px;">Kecamatan</th>
                <th style="width: 160px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pesertaRows as $idx => $p)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $p['nama'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $p['kecamatan'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $p['keterangan'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
