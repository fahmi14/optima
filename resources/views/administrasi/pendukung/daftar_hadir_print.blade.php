<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir - {{ $vars['acara'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 1.8cm 1.8cm 1.8cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.3;
            color: #000;
            margin: 0;
        }
        .title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
        }
        .meta-table {
            width: 80%;
            margin: 0 auto 18px auto;
            border-collapse: collapse;
            font-size: 10pt;
        }
        .meta-table td {
            padding: 1.5px 4px;
            vertical-align: top;
        }
        .meta-label { width: 90px; }
        .meta-colon { width: 14px; text-align: center; }

        .hadir-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }
        .hadir-table th, .hadir-table td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            padding: 6px 8px;
            vertical-align: middle;
        }
        .hadir-table thead tr.hdr-main th {
            border-top: 3px double #000;
            border-bottom: 1px solid #000;
            text-align: center;
            font-weight: normal;
            padding: 7px 6px;
        }
        .hadir-table thead tr.hdr-num th {
            border-bottom: 1px solid #000;
            text-align: center;
            font-weight: normal;
            font-size: 9pt;
            padding: 2px 4px;
        }
        .hadir-table tbody tr td {
            border-bottom: 1px dotted #444;
        }
        .hadir-table tbody tr:last-child td {
            border-bottom: 1px solid #000;
        }
        .col-no {
            width: 34px;
            text-align: center;
        }
        .col-ttd {
            width: 230px;
            padding: 6px 10px !important;
        }
        .ttd-inner {
            width: 100%;
            border-collapse: collapse;
        }
        .ttd-inner td {
            border: none !important;
            padding: 0 !important;
            width: 50%;
            font-size: 9.5pt;
        }
        .ttd-left { text-align: left; }
        .ttd-right { text-align: left; padding-left: 14px !important; }

        .sig-wrap {
            width: 100%;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .sig-box {
            width: 44%;
            margin-left: 56%;
            text-align: center;
            font-size: 10pt;
            line-height: 1.35;
        }
        .sig-space {
            height: 58px;
        }
        .sig-name {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="title">DAFTAR HADIR</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">HARI</td>
            <td class="meta-colon">:</td>
            <td>{{ $vars['hari'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">TEMPAT</td>
            <td class="meta-colon">:</td>
            <td>{{ $vars['tempat'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">PUKUL</td>
            <td class="meta-colon">:</td>
            <td>{{ $vars['pukul'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">ACARA</td>
            <td class="meta-colon">:</td>
            <td>{{ $vars['acara'] }}</td>
        </tr>
    </table>

    <table class="hadir-table">
        <thead>
            <tr class="hdr-main">
                <th class="col-no">NO</th>
                <th>N A M A</th>
                @foreach($columns as $col)
                    <th>{{ mb_strtoupper((string) ($col['label'] ?? 'KETERANGAN'), 'UTF-8') }}</th>
                @endforeach
                <th class="col-ttd">TANDA &nbsp; TANGAN</th>
            </tr>
            <tr class="hdr-num">
                <th>1</th>
                <th>2</th>
                @foreach($columns as $cIdx => $col)
                    <th>{{ 3 + $cIdx }}</th>
                @endforeach
                <th>{{ 3 + count($columns) }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                @php $no = $idx + 1; @endphp
                <tr>
                    <td class="col-no">{{ $no }}</td>
                    <td>{{ $row['nama'] ?? '' }}</td>
                    @foreach($columns as $col)
                        @php $cKey = (string) ($col['key'] ?? ''); @endphp
                        <td>{{ $row['custom'][$cKey] ?? ($row[$cKey] ?? '') }}</td>
                    @endforeach
                    <td class="col-ttd">
                        <table class="ttd-inner">
                            <tr>
                                <td class="ttd-left">
                                    @if($no % 2 === 1)
                                        {{ $no }} &nbsp; ....................
                                    @endif
                                </td>
                                <td class="ttd-right">
                                    @if($no % 2 === 0)
                                        {{ $no }} &nbsp; ....................
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 3 + count($columns) }}" style="text-align: center; padding: 14px;">Belum ada peserta.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="sig-wrap">
        <div class="sig-box">
            <div>Wonosobo, {{ $vars['tanggal_indo'] }}</div>
            <div style="margin-top: 8px;">{!! nl2br(e($vars['ttd_jabatan'])) !!}</div>
            <div class="sig-space"></div>
            <div class="sig-name">{{ $vars['ttd_nama'] }}</div>
            @if(!empty($vars['ttd_nip']))
                <div>NIP. {{ $vars['ttd_nip'] }}</div>
            @endif
        </div>
    </div>
</body>
</html>
