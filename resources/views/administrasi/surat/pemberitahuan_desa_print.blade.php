@php
    $logoPath = public_path('images/bps_logo_kop.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pemberitahuan Desa - {{ $vars['kegiatan'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.6cm 1.9cm 1.8cm 2.1cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            line-height: 1.42;
            color: #000;
            margin: 0;
        }
        .kop-wrap {
            border-bottom: 2.5px solid #000;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }
        .kop-table { width: 100%; border-collapse: collapse; }
        .kop-logo { width: 68px; vertical-align: middle; }
        .kop-text { vertical-align: middle; padding-left: 8px; }
        .kop-title {
            font-family: "Times New Roman", Georgia, serif;
            font-size: 13.5pt;
            font-weight: bold;
            font-style: italic;
            color: #000;
            line-height: 1.15;
        }
        .kop-addr { font-size: 8.5pt; color: #111; margin-top: 2px; }
        .kop-addr a { color: #1d4ed8; text-decoration: underline; }

        .meta-wrap { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 10.5pt; }
        .meta-wrap td { vertical-align: top; padding: 1.5px 2px; }

        .kepada-block { margin-bottom: 14px; }
        .body-p { text-align: justify; margin: 0 0 10px 0; }
        .poin-p { text-align: justify; margin: 0 0 6px 14px; text-indent: -14px; }

        .ttd-wrap { width: 100%; margin-top: 16px; }
        .ttd-box { width: 46%; margin-left: 54%; text-align: left; }
        .ttd-space { height: 54px; }

        .tembusan { margin-top: 18px; font-size: 9.5pt; line-height: 1.35; }

        .page-break { page-break-before: always; }
        .lampiran-meta { font-size: 10pt; margin-bottom: 10px; line-height: 1.35; }
        .lampiran-title {
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
            margin-bottom: 12px;
        }
        .desa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
        }
        .desa-table th, .desa-table td {
            border: 1px solid #000;
            padding: 3.5px 6px;
            vertical-align: middle;
        }
        .desa-table th {
            text-align: center;
            font-weight: bold;
            background: #f3f4f6;
        }
    </style>
</head>
<body>
    {{-- Kop Surat --}}
    <div class="kop-wrap">
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="BPS" style="width: 62px; height: auto;">
                    @endif
                </td>
                <td class="kop-text">
                    <div class="kop-title">BADAN PUSAT STATISTIK</div>
                    <div class="kop-title">KABUPATEN WONOSOBO</div>
                    <div class="kop-addr">Jl. Mayjend Bambang Sugeng Km 2,2 Wonosobo</div>
                    <div class="kop-addr">
                        Telp. 0286-324270 Homepage: <a href="https://wonosobokab.bps.go.id">https://wonosobokab.bps.go.id</a> E-mail: bps3307@bps.go.id
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Header Nomor & Tanggal --}}
    <table class="meta-wrap">
        <tr>
            <td style="width: 72px;">Nomor</td>
            <td style="width: 12px;">:</td>
            <td style="width: 52%;">{{ $vars['no_surat'] }}</td>
            <td style="text-align: right;">Wonosobo, {{ $vars['tgl_surat'] }}</td>
        </tr>
        <tr>
            <td>Lampiran</td>
            <td>:</td>
            <td colspan="2">{{ $vars['lampiran'] }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td colspan="2">{{ $vars['perihal'] }}</td>
        </tr>
    </table>

    <div class="kepada-block">
        <div>Kepada Yth.</div>
        <div>Lurah/Kades se-Kabupaten Wonosobo (Terlampir)</div>
        <div>di</div>
        <div style="padding-left: 24px;">Tempat</div>
    </div>

    <p class="body-p">{{ $vars['paragraf_pembuka'] }}</p>
    <p class="body-p">{{ $vars['paragraf_pengantar'] }}</p>

    @if($vars['poin_1'])
        <p class="poin-p">{{ $vars['poin_1'] }}</p>
    @endif
    @if($vars['poin_2'])
        <p class="poin-p">{{ $vars['poin_2'] }}</p>
    @endif
    @if($vars['poin_3'])
        <p class="poin-p">{{ $vars['poin_3'] }}</p>
    @endif

    <p class="body-p" style="margin-top: 12px;">
        Demikian untuk menjadikan maklum, atas perhatiannya diucapkan terima kasih
    </p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Kepala Badan Pusat Statistik</div>
            <div>Kabupaten Wonosobo</div>
            <div class="ttd-space"></div>
            <div style="font-weight: bold;">{{ $vars['kepala_nama'] }}</div>
            <div>NIP. {{ $vars['kepala_nip'] }}</div>
        </div>
    </div>

    <div class="tembusan">
        <div>Tembusan YTH:</div>
        <div>1. Sekretaris Daerah Kabupaten Wonosobo.,</div>
        <div>2. Camat se-Kabupaten Wonosobo.,</div>
        <div>3. Arsip.</div>
    </div>

    {{-- Halaman 2: Lampiran Daftar Desa/Kelurahan Sampel --}}
    <div class="page-break"></div>

    <div class="lampiran-meta">
        <div><strong>Lampiran Surat</strong></div>
        <div>Nomer: {{ $vars['no_surat'] }}</div>
        <div>Tanggal: {{ $vars['tgl_surat'] }}</div>
    </div>

    <div class="lampiran-title">
        Daftar Desa/Kelurahan Sampel {{ $vars['kegiatan'] }}
    </div>

    <table class="desa-table">
        <thead>
            <tr>
                <th style="width: 36px;">NO</th>
                <th style="width: 58px;">KODE</th>
                <th>KECAMATAN</th>
                <th style="width: 58px;">KODE</th>
                <th>DESA/KELURAHAN</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $r)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="text-align: center;">{{ $r['kode_kec'] ?? '-' }}</td>
                    <td>{{ mb_strtoupper($r['kecamatan'] ?? '-', 'UTF-8') }}</td>
                    <td style="text-align: center;">{{ $r['kode_desa'] ?? '-' }}</td>
                    <td>{{ mb_strtoupper($r['desa'] ?? '-', 'UTF-8') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 12px;">Belum ada daftar desa/kelurahan terlampir.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
