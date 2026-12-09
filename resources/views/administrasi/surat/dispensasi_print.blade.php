@php
    $logoPath = public_path('images/bps_logo_kop.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Permohonan Dispensasi</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2.2cm 2.5cm 2.2cm 2.5cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11pt;
            line-height: 1.28;
            color: #000;
            margin: 0;
        }
        .page-break {
            page-break-before: always;
        }
        .kop-wrap {
            margin-bottom: 22px;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo {
            width: 72px;
            vertical-align: top;
            padding-top: 2px;
        }
        .kop-text {
            vertical-align: top;
            padding-left: 10px;
        }
        .kop-title {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14pt;
            font-weight: bold;
            font-style: italic;
            letter-spacing: 1px;
            line-height: 1.15;
            color: #000;
        }
        .kop-addr {
            font-size: 9pt;
            line-height: 1.25;
            color: #000;
            margin-top: 2px;
        }
        .kop-addr a {
            color: #0563c1;
            text-decoration: underline;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
            margin-bottom: 28px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 1px 0;
        }
        .meta-label { width: 88px; }
        .meta-colon { width: 12px; }
        .meta-date {
            text-align: right;
            white-space: nowrap;
        }

        .kepada-block {
            margin-bottom: 24px;
            line-height: 1.3;
        }
        .tempat-indent {
            padding-left: 36px;
            font-weight: bold;
        }

        .body-p {
            text-align: justify;
            margin: 0 0 8px 0;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 14px 0;
            font-size: 11pt;
        }
        .detail-table td {
            vertical-align: top;
            padding: 1.5px 0;
        }
        .detail-label { width: 110px; }
        .detail-colon { width: 14px; }

        .closing-p {
            text-align: justify;
            margin: 8px 0 28px 0;
        }

        .ttd-wrap {
            width: 100%;
            margin-top: 12px;
            margin-bottom: 24px;
        }
        .ttd-box {
            width: 46%;
            margin-left: 54%;
            text-align: center;
            line-height: 1.25;
        }
        .ttd-space {
            height: 62px;
        }

        .tembusan {
            margin-top: 16px;
            font-size: 11pt;
            line-height: 1.3;
        }
        .tembusan-title {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
@foreach($officers as $idx => $officer)
    @if($idx > 0)
        <div class="page-break"></div>
    @endif

    <div class="kop-wrap">
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo BPS" style="width: 68px; height: auto;">
                    @endif
                </td>
                <td class="kop-text">
                    <div class="kop-title">BADAN PUSAT STATISTIK</div>
                    <div class="kop-title">KABUPATEN WONOSOBO</div>
                    <div class="kop-addr">Jl. Mayjend Bambang Sugeng Km 2,2 Wonosobo</div>
                    <div class="kop-addr">
                        Telp. 0286-324270 Homepage:
                        <a href="https://wonosobokab.bps.go.id">https://wonosobokab.bps.go.id</a>
                        E-mail: bps3307@bps.go.id
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nomor</td>
            <td class="meta-colon">:</td>
            <td>{{ $vars['no_surat'] }}</td>
            <td class="meta-date">Wonosobo, {{ $vars['tgl_surat'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">Lampiran</td>
            <td class="meta-colon">:</td>
            <td colspan="2">{{ $vars['lampiran'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">Perihal</td>
            <td class="meta-colon">:</td>
            <td colspan="2">{{ $vars['perihal'] }}</td>
        </tr>
    </table>

    <div class="kepada-block">
        <div>Kepada yang terhormat</div>
        <div>{{ $officer['kepala_unit'] }}</div>
        <div>di</div>
        <div class="tempat-indent">Tempat</div>
    </div>

    <p class="body-p">
        Sehubungan dengan pelaksanaan {{ $vars['tujuan_kegiatan'] }} yang akan dilaksanakan pada:
    </p>

    <table class="detail-table">
        <tr>
            <td class="detail-label">Hari/Tanggal</td>
            <td class="detail-colon">:</td>
            <td>{{ $vars['hari_tanggal'] }}</td>
        </tr>
        <tr>
            <td class="detail-label">Tempat</td>
            <td class="detail-colon">:</td>
            <td>{{ $vars['tempat'] }}</td>
        </tr>
    </table>

    <p class="body-p">
        Maka kami mohon bantuan Saudara untuk memberikan dispensasi selama {{ $vars['jumlah_hari'] }} ({{ $vars['terbilang_hari'] }}) hari pada hari/tanggal seperti tersebut di atas untuk mengikuti kegiatan dimaksud kepada:
    </p>

    <table class="detail-table">
        <tr>
            <td class="detail-label">Nama</td>
            <td class="detail-colon">:</td>
            <td>{{ $officer['nama'] }}</td>
        </tr>
        <tr>
            <td class="detail-label">Unit Kerja</td>
            <td class="detail-colon">:</td>
            <td>{{ $officer['unit_kerja'] }}</td>
        </tr>
        <tr>
            <td class="detail-label">Alamat</td>
            <td class="detail-colon">:</td>
            <td>{{ $officer['alamat'] }}</td>
        </tr>
    </table>

    <p class="closing-p">
        Demikian untuk menjadikan maklum dan atas kerjasamanya kami ucapkan terimakasih
    </p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>KEPALA BPS KAB.WONOSOBO</div>
            <div class="ttd-space"></div>
            <div>{{ $vars['kepala_nama'] }}</div>
            <div>NIP {{ $vars['kepala_nip'] }}</div>
        </div>
    </div>

    <div class="tembusan">
        <div><span class="tembusan-title">Tembusan disampaikan kepada Yth</span>:</div>
        <div>A r s i p</div>
    </div>
@endforeach
</body>
</html>
