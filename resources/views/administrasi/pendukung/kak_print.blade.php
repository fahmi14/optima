@php
    $logoPath = public_path('images/bps_logo_kop.png');
    $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>KAK - {{ $vars['judul_2'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.4cm 2.1cm 1.4cm 2.2cm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            line-height: 1.32;
            color: #000;
            margin: 0;
        }
        .page-break {
            page-break-before: always;
        }
        .kop-wrap {
            margin-bottom: 26px;
        }
        .kop-table { width: 100%; border-collapse: collapse; }
        .kop-logo { width: 72px; vertical-align: top; }
        .kop-text { vertical-align: top; padding-left: 10px; }
        .kop-title {
            font-size: 13.5pt;
            font-weight: bold;
            font-style: italic;
            line-height: 1.15;
            letter-spacing: 0.6px;
        }
        .kop-addr {
            font-size: 8.5pt;
            line-height: 1.25;
            margin-top: 2px;
        }
        .kop-addr a { color: #0563c1; text-decoration: underline; }

        .cover-title {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            line-height: 1.4;
            margin: 10px 0 28px 0;
        }
        .cover-meta {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
            margin-bottom: 90px;
        }
        .cover-meta td {
            padding: 4px 2px;
            vertical-align: top;
        }
        .cm-label { width: 195px; }
        .cm-colon { width: 14px; }
        .cm-code { width: 115px; }

        .cover-footer {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            line-height: 1.5;
            margin-top: 100px;
        }

        .sec-title {
            font-weight: bold;
            font-size: 10.5pt;
            margin: 12px 0 4px 0;
        }
        .sec-body {
            text-align: justify;
            margin: 0 0 6px 20px;
        }
        ol.sec-list {
            margin: 2px 0 6px 36px;
            padding: 0;
            text-align: justify;
        }
        ol.sec-list li { margin-bottom: 2px; }
        ul.sec-bullets {
            margin: 2px 0 6px 42px;
            padding: 0;
            text-align: justify;
        }
        ul.sec-bullets li { margin-bottom: 3px; }

        .sum-table {
            width: 92%;
            margin: 6px 0 10px 20px;
            border-collapse: collapse;
            font-size: 10pt;
        }
        .sum-table td { padding: 2px 3px; vertical-align: top; }

        .rab-table {
            width: 96%;
            margin: 6px 0 12px 20px;
            border-collapse: collapse;
            font-size: 9.5pt;
        }
        .rab-table th, .rab-table td {
            border: 1px solid #000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .rab-table th {
            text-align: center;
            font-weight: bold;
            background: #f3f4f6;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .ttd-wrap {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 44%;
            margin-left: 56%;
            text-align: center;
            line-height: 1.35;
        }
        .ttd-space { height: 58px; }
    </style>
</head>
<body>
    {{-- PAGE 1: COVER --}}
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
                    <div class="kop-addr">Jl. Mayjend. Bambang Sugeng Km 2,2 Wonosobo</div>
                    <div class="kop-addr">
                        Telp. 0286-324270 Homepage : <a href="http://wonosobokab.bps.go.id">http://wonosobokab.bps.go.id</a> E-mail: bps3307@bps.go.id
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="cover-title">
        <div>KERANGKA ACUAN KERJA (KAK)</div>
        <div>{{ $vars['judul_1'] }}</div>
        <div>{{ $vars['judul_2'] }}</div>
        <div>{{ $vars['judul_3'] }}</div>
    </div>

    <table class="cover-meta">
        <tr><td class="cm-label">Unit Organisasi</td><td class="cm-colon">:</td><td class="cm-code">(01)</td><td>Badan Pusat Statistik</td></tr>
        <tr><td class="cm-label">Unit Kerja</td><td class="cm-colon">:</td><td class="cm-code">(019060)</td><td>Badan Pusat Statistik Kabupaten Wonosobo</td></tr>
        <tr><td class="cm-label">Program</td><td class="cm-colon">:</td><td class="cm-code">({{ $vars['program_kode'] }})</td><td>{{ $vars['program_nama'] }}</td></tr>
        <tr><td class="cm-label">Kegiatan</td><td class="cm-colon">:</td><td class="cm-code">({{ $vars['kegiatan_kode'] }})</td><td>{{ $vars['kegiatan_nama'] }}</td></tr>
        <tr><td class="cm-label">Klasifikasi Rincian Output</td><td class="cm-colon">:</td><td class="cm-code">({{ $vars['kro_kode'] }})</td><td>{{ $vars['kro_nama'] }}</td></tr>
        <tr><td class="cm-label">Rincian Output</td><td class="cm-colon">:</td><td class="cm-code">({{ $vars['ro_kode'] }})</td><td>{{ $vars['ro_nama'] }}</td></tr>
        <tr><td class="cm-label">Komponen</td><td class="cm-colon">:</td><td class="cm-code">({{ $vars['komponen_kode'] }})</td><td>{{ $vars['komponen_nama'] }}</td></tr>
        <tr><td class="cm-label">Tahun</td><td class="cm-colon">:</td><td colspan="2">{{ $vars['tahun'] }}</td></tr>
    </table>

    <div class="cover-footer">
        <div>TAHUN ANGGARAN</div>
        <div>{{ $vars['tahun'] }}</div>
    </div>

    {{-- PAGE 2: CONTENT --}}
    <div class="page-break"></div>

    <div class="cover-title" style="margin-top: 0; margin-bottom: 16px;">
        <div>KERANGKA ACUAN KERJA ( KAK )</div>
        <div>{{ $vars['judul_1'] }}</div>
        <div>{{ $vars['judul_2'] }}</div>
        <div>{{ $vars['judul_3'] }}</div>
    </div>

    <div class="sec-title">A. LATAR BELAKANG</div>
    <p class="sec-body">{{ $vars['latar_belakang'] }}</p>

    <div class="sec-title">B. DASAR HUKUM</div>
    <ol class="sec-list">
        @foreach($dasar_hukum as $dhItem)
            <li>{{ $dhItem }}</li>
        @endforeach
    </ol>

    <div class="sec-title">C. TUJUAN</div>
    <p class="sec-body">{{ $vars['tujuan_pengantar'] }}</p>
    <ul class="sec-bullets">
        @foreach($tujuan_poin as $tp)
            <li>{{ $tp }}</li>
        @endforeach
    </ul>

    <div class="sec-title">D. PESERTA</div>
    <p class="sec-body">{{ $vars['peserta'] }}</p>

    <div class="sec-title">E. JADWAL DAN LOKASI PELAKSANAAN KEGIATAN</div>
    <p class="sec-body">{{ $vars['jadwal_lokasi'] }}</p>

    <div class="sec-title">F. ANGGARAN PELAKSANAAN PEKERJAAN</div>
    <p class="sec-body">
        Seluruh pembiayaan bersumber pada DIPA BPS Kabupaten Wonosobo Nomor {{ $vars['no_dipa'] }} tanggal {{ $vars['tgl_dipa'] }}, dengan rincian sebagai berikut :
    </p>

    <table class="sum-table">
        <tr><td style="width: 90px;">Program</td><td style="width: 12px;">:</td><td>[{{ $vars['program_kode'] }}] {{ $vars['program_nama'] }}</td></tr>
        <tr><td>Kegiatan</td><td>:</td><td>[{{ $vars['kegiatan_kode'] }}] {{ $vars['kegiatan_nama'] }}</td></tr>
        <tr><td>Output</td><td>:</td><td>[{{ $vars['ro_kode'] }}] {{ $vars['ro_nama'] }}</td></tr>
        <tr><td>Komponen</td><td>:</td><td>[{{ $vars['komponen_kode'] }}] {{ $vars['komponen_nama'] }}</td></tr>
    </table>

    <table class="rab-table">
        <thead>
            <tr>
                <th style="width: 65px;">Akun</th>
                <th>Item Aktivitas dalam POK</th>
                <th style="width: 55px;">Volume</th>
                <th style="width: 55px;">Satuan</th>
                <th style="width: 85px;">Harga Satuan</th>
                <th style="width: 95px;">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php $lastAkun = null; @endphp
            @forelse($rab_rows as $row)
                @php
                    $akun = trim((string) ($row['akun'] ?? ''));
                    $akunNama = trim((string) ($row['akun_nama'] ?? ''));
                    $vol = (float) ($row['volume'] ?? 0);
                    $harga = (float) ($row['harga_satuan'] ?? 0);
                    $jumlah = (float) ($row['jumlah'] ?? ($vol * $harga));
                @endphp
                @if($akun !== '' && $akun !== $lastAkun)
                    <tr>
                        <td class="text-center" style="font-weight: bold;">{{ $akun }}</td>
                        <td colspan="5" style="font-weight: bold;">{{ $akunNama ?: '-' }}</td>
                    </tr>
                    @php $lastAkun = $akun; @endphp
                @endif
                <tr>
                    <td></td>
                    <td>{{ $row['uraian'] ?? '-' }}</td>
                    <td class="text-center">{{ rtrim(rtrim(number_format($vol, 2, ',', '.'), '0'), ',') }}</td>
                    <td class="text-center">{{ $row['satuan'] ?? '-' }}</td>
                    <td class="text-right">{{ number_format($harga, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($jumlah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada rincian anggaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="sec-title">G. KELUARAN</div>
    <p class="sec-body">{{ $vars['keluaran'] }}</p>

    <div class="sec-title">H. PENUTUP</div>
    <p class="sec-body">Apabila terdapat hal-hal yang bertentangan dengan ketentuan, peraturan pedoman dan kebijaksanaan pemerintah yang berlaku, maka segala sesuatu yang termaktub di dalam Kerangka Acuan Kerja (KAK) ini akan diteliti kembali.</p>
    <p class="sec-body">Hal-hal yang belum diatur dalam KAK ini akan ditetapkan lebih lanjut.</p>
    <p class="sec-body">Demikian KAK ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Wonosobo, {{ $vars['tgl_kak'] }}</div>
            <div style="margin-top: 6px;">Pejabat Pembuat Komitmen</div>
            <div class="ttd-space"></div>
            <div>{{ $vars['ppk_nama'] }}</div>
        </div>
    </div>
</body>
</html>
