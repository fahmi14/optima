<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perjalanan Dinas - {{ $perjadin->user?->name }}</title>
    <style>
        @page { margin: 22mm 18mm 18mm 18mm; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #111827;
            line-height: 1.45;
        }
        .title {
            text-align: center;
            font-weight: bold;
            font-size: 13pt;
            margin-bottom: 14px;
            letter-spacing: 0.3px;
        }
        table.box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.box th, table.box td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.box th.section-header {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
            font-size: 10.5pt;
        }
        .label-col { width: 19%; }
        .val-col { width: 31%; }
        .photo-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .photo-cell {
            width: 50%;
            padding: 6px;
            vertical-align: top;
            text-align: center;
        }
        .photo-wrap {
            position: relative;
            border: 1px solid #cbd5e1;
        }
        .photo-wrap {
            text-align: center;
        }
        .photo-wrap img {
            width: auto;
            max-width: 100%;
            height: 215px;
            object-fit: cover;
            display: block;
        }
        .photo-meta {
            font-size: 8pt;
            color: #334155;
            margin-top: 4px;
            text-align: right;
        }
        .page-break {
            page-break-before: always;
        }
        table.identitas {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 18px 0;
        }
        table.identitas td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .ttd-wrap {
            width: 100%;
            margin-top: 36px;
        }
        .ttd-box {
            width: 45%;
            margin-left: 55%;
            text-align: left;
        }
    </style>
</head>
<body>
    @php
        $tujuanList = $perjadin->items->map(function ($it) {
            $parts = [];
            if ($it->desa_tujuan) $parts[] = 'Desa ' . $it->desa_tujuan;
            if ($it->kecamatan_tujuan) $parts[] = 'Kec. ' . $it->kecamatan_tujuan;
            return implode(', ', $parts);
        })->filter()->unique()->implode('; ');
        \Carbon\Carbon::setLocale('id');
        $tujuanText = $tujuanList ?: 'Kabupaten Wonosobo';
        $jadwalText = $perjadin->tanggal->locale('id')->translatedFormat('l, d F Y');
        $waktuMulai = $perjadin->waktu_berangkat ? $perjadin->waktu_berangkat->format('H.i') : '-';
        $waktuPulang = $perjadin->waktu_pulang ? $perjadin->waktu_pulang->format('H.i') : '-';
    @endphp

    <!-- HALAMAN 1: LAPORAN PERJALANAN DINAS -->
    <div class="title">LAPORAN PERJALANAN DINAS</div>

    <table class="box">
        <tr>
            <th colspan="4" class="section-header">A. UMUM</th>
        </tr>
        <tr>
            <td class="label-col">1. Nama<br>&nbsp;&nbsp;&nbsp;Petugas</td>
            <td class="val-col">{{ $perjadin->user?->name }}</td>
            <td class="label-col">4. Anggaran / Kegiatan Yang<br>&nbsp;&nbsp;&nbsp;Membiayai</td>
            <td class="val-col" style="text-align:center;">{{ $perjadin->anggaran_membiayai ?: '054' }}</td>
        </tr>
        <tr>
            <td class="label-col">2. Tujuan</td>
            <td class="val-col">{{ $tujuanText }}</td>
            <td class="label-col">5. Anggaran / Kegiatan Yang<br>&nbsp;&nbsp;&nbsp;Diperiksa</td>
            <td class="val-col" style="text-align:center;">{{ $perjadin->anggaran_diperiksa ?: '054' }}</td>
        </tr>
        <tr>
            <td class="label-col">3. Jadwal</td>
            <td class="val-col">{{ $jadwalText }}</td>
            <td class="label-col">6. Tanda Tangan Petugas</td>
            <td class="val-col">&nbsp;</td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <th class="section-header">B. URUTAN KEGIATAN (RINGKASAN HASIL)</th>
        </tr>
        <tr>
            <td style="padding: 10px;">
                <p style="margin: 0 0 8px 0;">Melakukan perjalanan dari BPS Kab. Wonosobo ke {{ $tujuanText }}</p>
                <p style="margin: 0 0 10px 0;"><strong>Waktu: {{ $waktuMulai }} - {{ $waktuPulang }} WIB</strong></p>

                @foreach($perjadin->items as $idx => $item)
                    @php
                        $lokasiItem = trim(($item->desa_tujuan ? 'Desa ' . $item->desa_tujuan . ', ' : '') . ($item->kecamatan_tujuan ? 'Kec. ' . $item->kecamatan_tujuan : ''), ', ');
                    @endphp
                    <p style="margin: 0 0 8px 0; text-align: justify;">
                        <strong>{{ $idx + 1 }}. {{ $item->nama_kegiatan }}</strong>
                        @if($lokasiItem)
                            &mdash; {{ $lokasiItem }}
                        @endif
                        @if($item->waktu_mulai || $item->waktu_selesai)
                            ({{ $item->waktu_mulai?->format('H.i') ?? '-' }} - {{ $item->waktu_selesai?->format('H.i') ?? '-' }} WIB)
                        @endif
                        @if($item->lat && $item->lng)
                            <span style="font-size: 9pt; color: #334155;">[Geotag: {{ $item->lat }}, {{ $item->lng }}]</span>
                        @endif
                        <br>
                        {!! nl2br(e($item->rincian_kegiatan ?: 'Kegiatan telah dilaksanakan sesuai ketentuan.')) !!}
                    </p>
                @endforeach

                @if($perjadin->ringkasan_hasil)
                    <p style="margin: 8px 0 0 0; text-align: justify;">{!! nl2br(e($perjadin->ringkasan_hasil)) !!}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <th class="section-header">C. PEJABAT DAN TEMPAT YANG DIKUNJUNGI</th>
        </tr>
        <tr>
            <td style="padding: 8px 10px;">
                @php
                    $pejabatItems = $perjadin->items->filter(fn ($it) => !empty($it->pejabat_ditemui))->values();
                @endphp
                @if($pejabatItems->isNotEmpty())
                    @foreach($pejabatItems as $i => $it)
                        @php
                            $lok = trim(($it->desa_tujuan ? 'Desa ' . $it->desa_tujuan . ', ' : '') . ($it->kecamatan_tujuan ? 'Kec. ' . $it->kecamatan_tujuan : ''), ', ');
                        @endphp
                        {{ $i + 1 }}. {{ $it->pejabat_ditemui }}@if($lok) ({{ $lok }})@endif<br>
                    @endforeach
                @elseif($perjadin->pejabat_dikunjungi)
                    {!! nl2br(e($perjadin->pejabat_dikunjungi)) !!}
                @else
                    1. Perangkat Desa / Petugas Lapangan Setempat
                @endif
            </td>
        </tr>
    </table>

    <table class="box">
        <tr>
            <th class="section-header">D. FOTO - FOTO KEGIATAN</th>
        </tr>
        <tr>
            <td style="padding: 6px;">
                <table class="photo-grid">
                    @foreach($perjadin->fotos->chunk(2) as $pair)
                        <tr>
                            @foreach($pair as $foto)
                                @php
                                    $absPath = public_path($foto->file_path);
                                    $imgSrc = file_exists($absPath) ? 'data:image/' . pathinfo($absPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($absPath)) : '';
                                @endphp
                                <td class="photo-cell">
                                    <div class="photo-wrap">
                                        @if($imgSrc)
                                            <img src="{{ $imgSrc }}" alt="Foto Kegiatan">
                                        @endif
                                    </div>
                                    @php
                                        $itemFoto = $perjadin->items->firstWhere('id', $foto->laporan_perjadin_item_id);
                                        $respondenFoto = $itemFoto?->pejabat_ditemui ?: ($perjadin->pejabat_dikunjungi ?: null);
                                    @endphp
                                    <div class="photo-meta">
                                        @if($respondenFoto)
                                            <strong>Responden / Pejabat: {{ $respondenFoto }}</strong><br>
                                        @endif
                                        {{ $foto->taken_at?->locale('id')->translatedFormat('l, d F Y H:i') ?? $jadwalText }}
                                        @if($foto->lat && $foto->lng)
                                            <br>{{ $foto->lat }}, {{ $foto->lng }}
                                        @endif
                                        @if($foto->caption)
                                            <br>{{ $foto->caption }}
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                            @if($pair->count() === 1)
                                <td class="photo-cell">&nbsp;</td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    <!-- HALAMAN 2: SURAT PERNYATAAN -->
    <div class="page-break"></div>
    <div class="title" style="margin-bottom: 24px;">SURAT PERNYATAAN</div>

    <p style="margin-bottom: 8px;">Yang bertanda tangan di bawah ini :</p>

    <table class="identitas">
        <tr>
            <td style="width: 28%;">Nama</td>
            <td style="width: 3%;">:</td>
            <td>{{ $perjadin->user?->name }}</td>
        </tr>
        <tr>
            <td>NIP</td>
            <td>:</td>
            <td>{{ $perjadin->user?->nip ?: ($perjadin->user?->id_sobat ?: '-') }}</td>
        </tr>
        <tr>
            <td>Pangkat/Golongan</td>
            <td>:</td>
            <td>{{ $perjadin->user?->pangkat_golongan ?: '-' }}</td>
        </tr>
        <tr>
            <td>Jabatan</td>
            <td>:</td>
            <td>{{ $perjadin->user?->jabatan ?: $perjadin->user?->roleLabel() }}</td>
        </tr>
        <tr>
            <td>Unit Kerja</td>
            <td>:</td>
            <td>BPS Kabupaten Wonosobo</td>
        </tr>
    </table>

    <p style="text-align: justify; margin-bottom: 14px;">
        Menerangkan bahwa dalam rangka melaksanakan perjalanan dinas dalam kota di Kabupaten Wonosobo
        untuk melaksanakan tugas kedinasan sesuai Surat Tugas Nomor:
        <strong>{{ $perjadin->no_surat_tugas ?: 'B-..../33070/KP.200/' . $perjadin->tanggal->format('Y') }}</strong>
        tanggal <strong>{{ $perjadin->tgl_surat_tugas ? $perjadin->tgl_surat_tugas->translatedFormat('d F Y') : $jadwalText }}</strong>,
        saya benar-benar tidak menggunakan kendaraan dinas pada tanggal <strong>{{ $jadwalText }}</strong>.
    </p>

    <p style="text-align: justify;">
        Demikian pernyataan ini saya buat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya.
        Apabila terdapat kekeliruan dalam pertanggungjawaban SPD dan mengakibatkan kerugian Negara, saya
        bersedia dituntut sesuai peraturan yang berlaku dan mengembalikan biaya transport yang sudah terlanjur
        saya terima ke kas Negara.
    </p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <p style="margin: 0;">Wonosobo, {{ $jadwalText }}</p>
            <p style="margin: 0 0 60px 0;">Pelaksana Perjalanan Dinas,</p>
            <p style="margin: 0; font-weight: bold;">{{ $perjadin->user?->name }}</p>
            <p style="margin: 0;">NIP. {{ $perjadin->user?->nip ?: ($perjadin->user?->id_sobat ?: '-') }}</p>
        </div>
    </div>
</body>
</html>
