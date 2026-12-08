@php
    $logoPath = public_path('images/bps_logo_kop.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SP3 - {{ $vars['kegiatan'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2.3cm 1.65cm 1.6cm 1.65cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            line-height: 1.35;
            color: #000;
            margin: 0;
        }
        .pdf-header {
            position: fixed;
            top: -1.75cm;
            left: 0;
            right: 0;
            height: 1.45cm;
        }
        .kop-table { width: 100%; border-collapse: collapse; }
        .kop-logo { width: 58px; vertical-align: middle; }
        .kop-text { vertical-align: middle; padding-left: 6px; }
        .kop-title {
            font-family: "Times New Roman", Georgia, serif;
            font-size: 12pt;
            font-weight: bold;
            font-style: italic;
            color: #000;
            line-height: 1.15;
        }
        .kop-sub { font-size: 7.5pt; color: #222; margin-top: 1px; }

        .top-row { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .top-left { width: 64%; vertical-align: top; text-align: center; }
        .top-right { width: 36%; vertical-align: top; padding-left: 10px; }
        .doc-title {
            font-weight: bold;
            font-size: 10.5pt;
            text-decoration: underline;
            margin-bottom: 2px;
        }
        .doc-no { font-size: 9.5pt; font-weight: bold; }
        .memo-box {
            border: 1px solid #000;
            padding: 4px 6px;
            min-height: 52px;
            font-size: 8.5pt;
            font-weight: bold;
        }

        .meta-table { border-collapse: collapse; margin: 6px 0 8px 18px; width: 92%; font-size: 9.5pt; }
        .meta-table td { padding: 1.5px 3px; vertical-align: top; }

        .pok-block { margin: 4px 0 6px 18px; font-size: 9pt; line-height: 1.35; }

        .rincian-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin: 6px 0 10px;
        }
        .rincian-table th,
        .rincian-table td {
            border: 1px solid #000;
            padding: 3.5px 5px;
            vertical-align: middle;
        }
        .rincian-table th { text-align: center; font-weight: bold; }

        .ttd-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 9pt; }
        .ttd-table td { width: 50%; vertical-align: top; text-align: center; }
        .ttd-space { height: 48px; }

        .catatan-box {
            border: 1px solid #000;
            padding: 5px 8px;
            min-height: 36px;
            margin-top: 12px;
            font-size: 8.5pt;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="pdf-header">
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="BPS" style="width: 52px; height: auto;">
                    @endif
                </td>
                <td class="kop-text">
                    <div class="kop-title">BADAN PUSAT STATISTIK</div>
                    <div class="kop-title">KABUPATEN WONOSOBO</div>
                    <div class="kop-sub">Jl. Mayjend. Bambang Sugeng Km 2,2 Wonosobo</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="top-row">
        <tr>
            <td class="top-left">
                <div class="doc-title">SURAT PERNYATAAN PENYELESAIAN PEKERJAAN (SP3)</div>
                <div class="doc-no">{{ $vars['no_sp3'] }}</div>
            </td>
            <td class="top-right">
                <div class="memo-box">MEMO PPK:</div>
            </td>
        </tr>
    </table>

    <div style="margin-bottom: 8px;">
        <div>Kepada Yth</div>
        <div>Pejabat Pembuat Komitmen</div>
        <div>BPS Kabupaten Wonosobo</div>
        <div>Di Tempat</div>
    </div>

    <div>Yang bertanda tangan dibawah ini:</div>
    <table class="meta-table">
        <tr><td style="width: 70px;">Nama</td><td style="width: 12px;">:</td><td>{{ $vars['ketuatim'] }}</td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $vars['nip'] }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ $vars['jabatan_ketua'] }}</td></tr>
    </table>

    <p style="text-align: justify; margin: 6px 0;">
        Menyatakan bahwa kegiatan {{ $vars['kegiatan'] }} dengan volume kegiatan sebanyak {{ $vars['total_volume'] }} {{ $vars['satuan'] }}
        dengan jadwal pelaksanaan pada tanggal {{ $vars['jadwal'] }} telah selesai dilaksanakan.
    </p>
    <p style="margin: 6px 0 4px;">
        Untuk itu kami mengajukan pembayaran untuk kegiatan dimaksud diatas, yang dibebankan pada:
    </p>

    <div class="pok-block">
        @foreach(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $vars['mata_anggaran']) ?: [])) as $line)
            <div>{{ $line }}</div>
        @endforeach
    </div>

    <p style="margin: 4px 0 6px;">
        berupa {{ $vars['uraian_pembayaran'] }}, dengan rincian sebagai berikut:
    </p>

    <table class="rincian-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 28px;">No</th>
                <th rowspan="2">Nama</th>
                <th rowspan="2" style="width: 36px;">Gol</th>
                <th colspan="2">Volume Output</th>
                <th colspan="2">Volume Dibayar</th>
                <th rowspan="2" style="width: 75px;">Keterangan</th>
            </tr>
            <tr>
                <th style="width: 48px;">Satuan</th>
                <th style="width: 46px;">Jumlah</th>
                <th style="width: 68px;">Satuan</th>
                <th style="width: 78px;">Jumlah</th>
            </tr>
            <tr>
                <th>(1)</th><th>(2)</th><th>(3)</th><th>(4)</th><th>(5)</th><th>(6)</th><th>(7)</th><th>(8)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $idx => $r)
                @php
                    $vol = (int) ($r['vol_jumlah'] ?? 0);
                    $harga = (float) ($r['harga_satuan'] ?? 0);
                    $total = (float) ($r['total_dibayar'] ?? ($vol * $harga));
                @endphp
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td>{{ $r['nama'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $r['gol'] ?? '-' }}</td>
                    <td style="text-align: center;">{{ $r['satuan'] ?? $vars['satuan'] }}</td>
                    <td style="text-align: center;">{{ $vol }}</td>
                    <td style="text-align: right;">{{ number_format($harga, 0, ',', '.') }}</td>
                    <td style="text-align: right;">{{ number_format($total, 0, ',', '.') }}</td>
                    <td>{{ $r['keterangan'] ?? '' }}</td>
                </tr>
            @endforeach
            <tr style="font-weight: bold;">
                <td colspan="4" style="text-align: center;">Jumlah</td>
                <td style="text-align: center;">{{ $totalVolume }}</td>
                <td></td>
                <td style="text-align: right;">{{ number_format($totalDibayar, 0, ',', '.') }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <p style="margin: 6px 0 8px;">Demikian kami sampaikan dan terimakasih atas perhatiannya.</p>

    <table class="ttd-table">
        <tr>
            <td>
                <div>Mengetahui</div>
                <div>Kepala BPS Kab. Wonosobo</div>
                <div class="ttd-space"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $vars['kepala_nama'] }}</div>
                <div>NIP. {{ $vars['kepala_nip'] }}</div>
            </td>
            <td>
                <div>Wonosobo, {{ $vars['tgl_sp3'] }}</div>
                <div>{{ $vars['jabatan_ketua'] }}</div>
                <div class="ttd-space"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $vars['ketuatim'] }}</div>
                <div>NIP. {{ $vars['nip'] }}</div>
            </td>
        </tr>
    </table>

    <div class="catatan-box">Catatan Permasalahan :</div>
</body>
</html>
