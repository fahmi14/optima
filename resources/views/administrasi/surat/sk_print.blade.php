<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SK {{ $vars['$no_sk'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 1.5cm 2cm 1.8cm 2cm; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5pt;
            line-height: 1.3;
            color: #000;
            margin: 0;
            padding: 0;
            background: #fff;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .upper { text-transform: uppercase; }
        .page-break { page-break-before: always; }
        table.pasal { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.pasal td { vertical-align: top; padding: 2px 2px; }
        table.pasal td.lbl { width: 15%; }
        table.pasal td.sep { width: 3%; text-align: center; }
        table.pasal td.num { width: 4%; text-align: left; }
        table.pasal td.val { width: 78%; text-align: justify; }
        table.pasal td.val-full { width: 82%; text-align: justify; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 9.5pt; }
        table.data th, table.data td { border: 1px solid #000; padding: 4px 7px; }
        table.data th { text-align: center; font-weight: bold; }
        .ttd-wrap { width: 46%; margin-left: 54%; margin-top: 20px; text-align: center; }
        .lampiran-head { width: 52%; margin-left: 48%; font-size: 9.5pt; line-height: 1.28; }
        .lampiran-head table { width: 100%; border-collapse: collapse; }
        .lampiran-head td { vertical-align: top; padding: 1px 2px; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/sk_emblem_image1.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;

        $mengingatItems = [
            'Undang-Undang Nomor 16 Tahun 1997, tentang Statistik (Lembaran Negara Tahun 1997 Nomor 39, Tambahan Lembaran Negara Nomor 3683);',
            'Undang-Undang Nomor 17 Tahun 2003 tentang Keuangan Negara (Lembaran Negara Tahun 2003 Nomor 47, Tambahan Lembaran Negara Nomor 4286), sebagaimana telah diubah dengan Undang-Undang Nomor 2 Tahun 2020 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 1 Tahun 2020 tentang Kebijakan Keuangan Negara dan Stabilitas Sistem Keuangan untuk Penanganan Pandemi Corona Virus Disease 2019 (Covid-19) dan/atau dalam Rangka Menghadapi Ancaman yang Membahayakan Perekonomian Nasional dan/atau Stabilitas Sistem Keuangan menjadi Undang-Undang (Lembaran Negara Republik Indonesia Tahun 2020 Nomor 134, Tambahan Lembaran Negara Republik Indonesia Nomor 6516);',
            'Undang-Undang Nomor 1 Tahun 2004 tentang Perbendaharaan Negara (Lembaran Negara Tahun 2004 Nomor 5, Tambahan Lembaran Negara Republik Indonesia Nomor 4355), sebagaimana telah diubah dengan Undang-Undang Nomor 2 Tahun 2020 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 1 Tahun 2020 (Lembaran Negara Republik Indonesia Tahun 2020 Nomor 134, Tambahan Lembaran Negara Republik Indonesia Nomor 6516);',
            'Undang-undang Nomor 28 Tahun 2022 tentang Anggaran Pendapatan dan Belanja Negara Tahun 2023 (Lembaran Negara Republik Indonesia Tahun 2022 Nomor 208, Tambahan Lembaran Negara Republik Indonesia Nomor 6827);',
            'Peraturan Pemerintah Nomor 51 Tahun 1999 tentang Penyelenggaraan Statistik (Lembaran Negara Republik Indonesia Tahun 1999 Nomor 96, Tambahan Lembaran Negara Republik Indonesia Nomor 3854);',
            'Peraturan Pemerintah Nomor 45 Tahun 2013 tentang Tata Cara Pelaksanaan Anggaran Pendapatan dan Belanja Negara (Lembaran Negara Republik Indonesia Tahun 2013 Nomor 103, Tambahan Lembaran Negara Republik Indonesia Nomor 5423) sebagaimana telah diubah dengan Peraturan Pemerintah Nomor 50 Tahun 2018 tentang Perubahan atas Peraturan Pemerintah Nomor 45 Tahun 2013 tentang Tata Cara Pelaksanaan Anggaran Pendapatan dan Belanja Negara (Lembaran Negara Republik Indonesia Tahun 2018 Nomor 229, Tambahan Lembaran Negara Republik Indonesia Nomor 5423);',
            'Peraturan Presiden Republik Indonesia Nomor 86 Tahun 2007 Tentang Badan Pusat Statistik (Lembaran Negara Republik Indonesia Tahun 2007 Nomor 139);',
            'Peraturan Presiden Republik Indonesia Nomor 16 Tahun 2018 tentang Pengadaan Barang dan Jasa Pemerintah (Lembaran Negara Republik Indonesia Tahun 2018 Nomor 33), sebagaimana telah diubah dengan Peraturan Presiden Republik Indonesia Nomor 12 Tahun 2021 tentang Perubahan atas Peraturan Presiden Republik Indonesia Nomor 16 Tahun 2018 tentang Pengadaan Barang dan Jasa Pemerintah (Lembaran Negara Republik Indonesia Tahun 2021 Nomor 63);',
            'Peraturan Menteri Keuangan Nomor 190/PMK.05/2012 tentang Tata Cara Pembayaran dalam Rangka Pelaksanaan Anggaran Pendapatan dan Belanja Negara (Berita Negara Republik Indonesia Tahun 2012 Nomor 1191), sebagaimana telah diubah dengan Peraturan Menteri Keuangan Nomor 190/PMK.05/2012 tentang Tata Cara Pembayaran dalam Rangka Pelaksanaan Anggaran Pendapatan dan Belanja Negara (Berita Negara Republik Indonesia Tahun 2018 Nomor 1736);',
            'Peraturan Menteri Keuangan Nomor 208/PMK.02/2019 tentang Petunjuk Penyusunan dan Penelaahan Rencana Kerja dan Anggaran Kementerian Negara / Lembaga dan Pengesahan Daftar Isian Pelaksanaan Anggaran (Berita Negara Republik Indonesia Tahun 2019 Nomor 1703);',
            'Peraturan Badan Pusat Statistik Nomor 8 Tahun 2020 Tentang Organisasi dan Tata Kerja Badan Pusat Statistik Kabupaten / Kota (Berita Negara Republik Indonesia Tahun 2020 Nomor 1586);',
            "Keputusan Kepala Badan Pusat Statistik Nomor {$vars['$no_kepka']} tanggal {$vars['$tgl_kepka']} dan Nomor {$vars['$no_kepka_kpa']} TAHUN {$vars['$tahun']} tanggal {$vars['$tgl_kepka_kpa']}.",
        ];
    @endphp

    {{-- HALAMAN KEPUTUSAN --}}
    <div class="center">
        @if($logoBase64)
            <img src="{{ $logoBase64 }}" alt="Logo BPS" style="width: 2.92cm; height: 2.79cm; margin: 0 auto 4px; display: block;">
        @endif
        <div class="bold" style="font-size: 11pt;">BADAN PUSAT STATISTIK KABUPATEN WONOSOBO</div>
        <div class="bold" style="margin-top: 8px;">KEPUTUSAN KUASA PENGGUNA ANGGARAN</div>
        <div class="bold">BADAN PUSAT STATISTIK KABUPATEN WONOSOBO</div>
        <div class="bold">NOMOR : {{ $vars['$no_sk'] }}</div>
        <div class="bold" style="margin-top: 8px;">TENTANG</div>
        <div class="bold upper">{{ $vars['$ROLE'] }} {{ $vars['$KEGIATAN'] }}</div>
        <div class="bold">BADAN PUSAT STATISTIK KABUPATEN WONOSOBO</div>
        <div class="bold">TAHUN ANGGARAN {{ $vars['$tahun'] }}</div>
    </div>

    {{-- Menimbang & Mengingat per baris agar tidak terpisah antar halaman --}}
    <table class="pasal" style="margin-top: 12px;">
        <tr>
            <td class="lbl">Menimbang</td>
            <td class="sep">:</td>
            <td class="num">a.</td>
            <td class="val">bahwa untuk kelancaran dibidang teknis dan Administrasi Badan Pusat Statistik Kabupaten Wonosobo Tahun Anggaran {{ $vars['$tahun'] }}, dipandang perlu menetapkan {{ $vars['$role'] }} {{ $vars['$kegiatan'] }};</td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep"></td>
            <td class="num">b.</td>
            <td class="val">bahwa nama&ndash;nama tersebut pada daftar lampiran keputusan ini memenuhi syarat dan dipandang cakap untuk ditetapkan sebagai {{ $vars['$role'] }} {{ $vars['$kegiatan'] }} BPS Kabupaten Wonosobo.</td>
        </tr>
        @foreach($mengingatItems as $idx => $mText)
            <tr>
                <td class="lbl" style="{{ $idx === 0 ? 'padding-top: 6px;' : '' }}">{{ $idx === 0 ? 'Mengingat' : '' }}</td>
                <td class="sep" style="{{ $idx === 0 ? 'padding-top: 6px;' : '' }}">{{ $idx === 0 ? ':' : '' }}</td>
                <td class="num" style="{{ $idx === 0 ? 'padding-top: 6px;' : '' }}">{{ $idx + 1 }}.</td>
                <td class="val" style="{{ $idx === 0 ? 'padding-top: 6px;' : '' }}">{{ $mText }}</td>
            </tr>
        @endforeach
    </table>

    <div class="center bold" style="margin: 12px 0 6px;">MEMUTUSKAN:</div>

    <table class="pasal">
        <tr>
            <td class="lbl">Menetapkan</td>
            <td class="sep">:</td>
            <td class="val-full bold upper">KEPUTUSAN KUASA PENGGUNA ANGGARAN BADAN PUSAT STATISTIK KABUPATEN WONOSOBO TENTANG {{ $vars['$ROLE'] }} {{ $vars['$KEGIATAN'] }} BADAN PUSAT STATISTIK KABUPATEN WONOSOBO TAHUN ANGGARAN {{ $vars['$tahun'] }}.</td>
        </tr>
        <tr>
            <td class="lbl">PERTAMA</td>
            <td class="sep">:</td>
            <td class="val-full">Nama yang tersebut dalam lampiran 1 keputusan ini sebagai {{ $vars['$role'] }} {{ $vars['$kegiatan'] }} Badan Pusat Statistik Kabupaten Wonosobo Tahun Anggaran {{ $vars['$tahun'] }};</td>
        </tr>
        <tr>
            <td class="lbl">KEDUA</td>
            <td class="sep">:</td>
            <td class="val-full">Kepada {{ $vars['$role'] }} {{ $vars['$kegiatan'] }} diberikan honor sebagai tertuang pada lampiran 2 Surat Keputusan ini;</td>
        </tr>
        <tr>
            <td class="lbl">KETIGA</td>
            <td class="sep">:</td>
            <td class="val-full">Pembiayaan sebagai akibat surat keputusan ini dibebankan pada DIPA BPS Kabupaten Wonosobo Nomor : SP DIPA- {{ $vars['$no_dipa'] }} tanggal {{ $vars['$tgl_dipa'] }} sebagaimana tercantum dalam lampiran ini;</td>
        </tr>
        <tr>
            <td class="lbl">KEEMPAT</td>
            <td class="sep">:</td>
            <td class="val-full">Keputusan ini berlaku sejak tanggal ditetapkan, dengan ketentuan apabila terdapat kekeliruan akan diadakan perbaikan sebagaimana mestinya.</td>
        </tr>
    </table>

    <div class="ttd-wrap">
        <table style="border-collapse: collapse; margin: 0 auto; text-align: left;">
            <tr><td style="width: 100px;">Ditetapkan di</td><td>: Wonosobo</td></tr>
            <tr><td>Pada Tanggal</td><td>: {{ $vars['$tgl_sk'] }}</td></tr>
        </table>
        <div style="margin-top: 8px;">Kuasa Pengguna Anggaran</div>
        <div>Badan Pusat Statistik</div>
        <div>Kabupaten Wonosobo</div>
        <div style="height: 52px;"></div>
        <div class="bold">{{ $vars['$kpa'] }}</div>
    </div>

    {{-- LAMPIRAN 1 --}}
    <div class="page-break">
        <div class="lampiran-head">
            <div class="bold">LAMPIRAN 1</div>
            <div>KEPUTUSAN KUASA PENGGUNA ANGGARAN BADAN PUSAT STATISTIK</div>
            <div>KABUPATEN WONOSOBO</div>
            <table>
                <tr><td style="width: 72px;">NOMOR</td><td>: {{ $vars['$no_sk'] }}</td></tr>
                <tr><td>TANGGAL</td><td>: {{ $vars['$tgl_sk'] }}</td></tr>
            </table>
        </div>

        <div class="center bold upper" style="margin-top: 16px;">
            <div>DAFTAR NAMA {{ $vars['$ROLE'] }}</div>
            <div>{{ $vars['$KEGIATAN'] }}</div>
            <div>BADAN PUSAT STATISTIK KABUPATEN WONOSOBO</div>
            <div>TAHUN ANGGARAN {{ $vars['$tahun'] }}</div>
        </div>

        <table class="data">
            <thead>
                <tr>
                    <th style="width:7%;">No</th>
                    <th style="width:43%;">Nama</th>
                    <th style="width:28%;">Bertugas Sebagai</th>
                    <th style="width:22%;">Mitra/Organik</th>
                </tr>
                <tr>
                    <th>(1)</th><th>(2)</th><th>(3)</th><th>(4)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $idx => $r)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td>{{ $r['nama'] ?? '-' }}</td>
                        <td style="text-align:center;">{{ $r['role'] ?? '-' }}</td>
                        <td style="text-align:center;">{{ $r['tipe'] ?? 'Organik' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;">-</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="ttd-wrap">
            <div>Kuasa Pengguna Anggaran</div>
            <div>Badan Pusat Statistik</div>
            <div>Kabupaten Wonosobo</div>
            <div style="height: 52px;"></div>
            <div class="bold">{{ $vars['$kpa'] }}</div>
        </div>
    </div>

    {{-- LAMPIRAN 2 --}}
    <div class="page-break">
        <div class="lampiran-head">
            <div class="bold">LAMPIRAN 2</div>
            <div>KEPUTUSAN KUASA PENGGUNA ANGGARAN BADAN PUSAT STATISTIK</div>
            <div>KABUPATEN WONOSOBO</div>
            <table>
                <tr><td style="width: 72px;">NOMOR</td><td>: {{ $vars['$no_sk'] }}</td></tr>
                <tr><td>TANGGAL</td><td>: {{ $vars['$tgl_sk'] }}</td></tr>
            </table>
        </div>

        <div class="center bold upper" style="margin-top: 16px;">
            <div>HONORARIUM {{ $vars['$ROLE'] }}</div>
            <div>{{ $vars['$KEGIATAN'] }}</div>
            <div>BADAN PUSAT STATISTIK KABUPATEN WONOSOBO</div>
            <div>TAHUN ANGGARAN {{ $vars['$tahun'] }}</div>
        </div>

        <table class="data">
            <thead>
                <tr>
                    <th style="width:7%;">NO</th>
                    <th style="width:45%;">JENIS SURVEI</th>
                    <th style="width:22%;">VOLUME</th>
                    <th style="width:26%;">HARGA SATUAN</th>
                </tr>
                <tr>
                    <th>(1)</th><th>(2)</th><th>(3)</th><th>(4)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $idx => $r)
                    <tr>
                        <td style="text-align:center;">{{ $idx + 1 }}</td>
                        <td>{{ $r['nama'] ?? '-' }}</td>
                        <td style="text-align:center;">{{ $r['volume'] ?? '-' }}</td>
                        <td style="text-align:right;">{{ $r['harga_satuan'] ?? '0' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;">-</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="ttd-wrap">
            <div>Kuasa Pengguna Anggaran</div>
            <div>Badan Pusat Statistik</div>
            <div>Kabupaten Wonosobo</div>
            <div style="height: 52px;"></div>
            <div class="bold">{{ $vars['$kpa'] }}</div>
        </div>
    </div>
</body>
</html>
