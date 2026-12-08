@php
    $logoPath = public_path('images/bps_logo_kop.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Dinas - {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 2.65cm 1.65cm 1.95cm 1.65cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.32;
            color: #000;
            margin: 0;
        }

        /* Kop Surat & Footer pada setiap halaman */
        .pdf-header {
            position: fixed;
            top: -2.05cm;
            left: 0;
            right: 0;
            height: 1.75cm;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-logo {
            width: 68px;
            vertical-align: middle;
        }
        .kop-text {
            vertical-align: middle;
            padding-left: 6px;
        }
        .kop-title {
            font-family: "Times New Roman", Georgia, serif;
            font-size: 13pt;
            font-weight: bold;
            font-style: italic;
            color: #000;
            line-height: 1.15;
            letter-spacing: 0.2px;
        }
        .kop-sub {
            font-size: 7.5pt;
            color: #111;
            margin-top: 2px;
        }

        .pdf-footer {
            position: fixed;
            bottom: -1.35cm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8pt;
            color: #222;
            line-height: 1.35;
        }
        .pdf-footer a {
            color: #1f5ca8;
            text-decoration: underline;
        }

        .title {
            text-align: center;
            font-weight: normal;
            font-size: 13.5pt;
            letter-spacing: 0.4px;
            margin: 2px 0 12px;
            text-decoration: underline;
        }

        /* Meta Table (Tanpa Border, sesuai DOCX) */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9pt;
        }
        .meta-table td {
            border: none;
            padding: 1.5px 2px;
            vertical-align: top;
        }
        .meta-label { width: 108px; }
        .meta-colon { width: 16px; text-align: center; }

        /* 2 Kotak Terpisah: ISI NOTA DINAS & TANGGAPAN/TINDAK LANJUT */
        .nd-wrap {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        .nd-box-header {
            border: 1px solid #000;
            padding: 3.5px 7px;
            font-weight: bold;
            font-size: 9.2pt;
        }
        .nd-box-body {
            border: 1px solid #000;
            vertical-align: top;
        }
        .nd-gap-col {
            width: 3%;
            border: none;
        }
        .nd-left-body {
            width: 56%;
            padding: 10px 10px 12px;
        }
        .nd-right-body {
            width: 41%;
            padding: 0;
        }

        .tanggapan-checks {
            border-collapse: collapse;
            margin: 0;
        }
        .tanggapan-checks td {
            width: 20px;
            height: 16px;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
        }

        .rekap-table {
            border-collapse: collapse;
            margin: 8px 0 10px 6px;
            font-size: 8.8pt;
        }
        .rekap-table td {
            padding: 1.5px 4px;
            border: none;
            vertical-align: top;
        }

        .mata-anggaran-table {
            border-collapse: collapse;
            margin: 4px 0 10px 6px;
            width: 97%;
            font-size: 8.5pt;
        }
        .mata-anggaran-table td {
            border: none;
            padding: 1.5px 2px;
            vertical-align: top;
        }

        .ttd-block {
            text-align: center;
            margin-top: 16px;
            font-size: 8.8pt;
            line-height: 1.3;
        }
        .ttd-space {
            height: 44px;
        }

        .page-break {
            page-break-before: always;
        }
        .lampiran-title {
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 10pt;
        }
        .peserta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .peserta-table th,
        .peserta-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .peserta-table th {
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
    {{-- Header Kop Surat --}}
    <div class="pdf-header">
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
                    <div class="kop-sub">Jl. Mayjend. Bambang Sugeng Km 2,2 Wonosobo</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Footer --}}
    <div class="pdf-footer">
        <div>Jl. Mayjend. Bambang Sugeng Km 2,2 Wonosobo</div>
        <div>Telp. 0286-324270 e-mail: <a href="mailto:bps3307@bps.go.id">bps3307@bps.go.id</a> Web: http://wonosobokab.bps.go.id</div>
    </div>

    {{-- Halaman 1: Nota Dinas --}}
    <div class="title">NOTA DINAS</div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Tanggal</td>
            <td class="meta-colon">:</td>
            <td>{{ $vars['$tgl_surat'] }}</td>
        </tr>
        <tr>
            <td class="meta-label">Kepada</td>
            <td class="meta-colon">:</td>
            <td>Yth Kepala BPS Kabupaten Wonosobo</td>
        </tr>
        <tr>
            <td class="meta-label">Tembusan</td>
            <td class="meta-colon">:</td>
            <td>Yth Pejabat Pembuat Komitmen BPS Kabupaten Wonosobo</td>
        </tr>
        <tr>
            <td class="meta-label">Dari</td>
            <td class="meta-colon">:</td>
            <td>Koordinator Tim {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }} BPS Kabupaten Wonosobo</td>
        </tr>
    </table>

    <table class="nd-wrap">
        <thead>
            <tr>
                <th class="nd-box-header" style="width: 56%; text-align: left;">ISI NOTA DINAS</th>
                <th class="nd-gap-col"></th>
                <th class="nd-box-header" style="width: 41%; text-align: center;">TANGGAPAN/TINDAK LANJUT</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="nd-box-body nd-left-body">
                    <p style="text-align: justify; margin: 0 0 10px 0;">
                        Dalam rangka Pendataan {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }}, dengan ini mohon diperkenankan
                        {{ $vars['$tujuan'] }} kegiatan tersebut pada hari {{ $vars['$hari'] }} tanggal {{ $vars['$tgl'] }},
                        pukul {{ $vars['$jam_mulai'] }} s.d {{ $vars['$jam_selesai'] }} WIB di {{ $vars['$tempat'] }} Kantor BPS Kabupaten Wonosobo.
                        Adapun rinciannya peserta sebagai berikut:
                    </p>

                    <table class="rekap-table">
                        @foreach($rekapRows as $idx => $r)
                            <tr>
                                <td style="width: 22px;">{{ $idx + 1 }}.</td>
                                <td style="min-width: 112px;">{{ $r['role'] ?? '-' }}</td>
                                <td style="width: 16px; text-align: center;">:</td>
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

                    <p style="margin: 10px 0 4px 0;">
                        Anggaran kegiatan tersebut di atas dibebankan pada POK Satker BPS Kab. Wonosobo tahun anggaran {{ $vars['$tahun'] }}, dengan mata anggaran :
                    </p>

                    <table class="mata-anggaran-table">
                        @foreach(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $vars['$mata_anggaran']) ?: [])) as $line)
                            @if(preg_match('/^([A-Za-z0-9.]+)\s*:\s*(.+)$/', $line, $m))
                                <tr>
                                    <td style="width: 48px;">{{ trim($m[1]) }}</td>
                                    <td style="width: 16px; text-align: center;">:</td>
                                    <td>{{ trim($m[2]) }}</td>
                                </tr>
                            @else
                                <tr>
                                    <td colspan="3">{{ $line }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </table>

                    <p style="margin: 10px 0 6px 0;">Demikian atas perhatiannya disampaikan terima kasih.</p>

                    <div class="ttd-block">
                        <div>Koordinator Tim {{ $vars['$kegiatan'] }} {{ $vars['$tahun'] }}</div>
                        <div>BPS Kabupaten Wonosobo</div>
                        <div class="ttd-space"></div>
                        <div style="text-decoration: underline;">{{ $vars['$ketuatim'] }}</div>
                        <div>NIP {{ $vars['$nip'] }}</div>
                    </div>
                </td>
                <td class="nd-gap-col"></td>
                <td class="nd-box-body nd-right-body">
                    <table class="tanggapan-checks">
                        <tr><td></td></tr>
                        <tr><td></td></tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Halaman 2: Lampiran Daftar Nama Peserta --}}
    <div class="page-break"></div>

    <div class="lampiran-title">Daftar Nama Peserta</div>
    <table class="peserta-table">
        <thead>
            <tr>
                <th style="width: 36px;">No.</th>
                <th>Nama</th>
                <th style="width: 120px;">Kecamatan</th>
                <th style="width: 145px;">Keterangan</th>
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
