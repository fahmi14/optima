<!DOCTYPE html>
@if($isWord ?? false)
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
@else
<html lang="id">
@endif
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
            width: 100%;
            max-width: 245px;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .photo-meta {
            font-size: 9pt;
            font-weight: bold;
            color: #1e293b;
            margin: 6px 0 2px 0;
            text-align: center !important;
            width: 100%;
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
        $tujuanItems = $perjadin->items->map(function ($it) {
            $parts = [];
            if ($it->desa_tujuan) $parts[] = 'Desa ' . $it->desa_tujuan;
            if ($it->kecamatan_tujuan) $parts[] = 'Kec. ' . $it->kecamatan_tujuan;
            return implode(', ', $parts);
        })->filter()->unique()->values();
        $tujuanText = $tujuanItems->isNotEmpty() ? $tujuanItems->implode("\n") : 'Kabupaten Wonosobo';
        $tujuanInlineText = $tujuanItems->isNotEmpty() ? $tujuanItems->implode('; ') : 'Kabupaten Wonosobo';
        \Carbon\Carbon::setLocale('id');
        $jadwalText = $perjadin->tanggal->locale('id')->translatedFormat('d F Y');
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
            <td class="val-col">{!! nl2br(e($tujuanText)) !!}</td>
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
                <p style="margin: 0 0 8px 0;">Melakukan perjalanan dari BPS Kab. Wonosobo ke {{ $tujuanInlineText }}</p>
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

    @if($perjadin->fotos->isNotEmpty())
        @foreach($perjadin->fotos->chunk(4) as $pageIdx => $photoPage)
            @if($isWord ?? false)
                <br clear="all" style="page-break-before: always;" />
            @else
                <div class="page-break"></div>
            @endif
            <table class="box" style="page-break-inside: avoid;">
                <tr>
                    <th class="section-header">D. FOTO - FOTO KEGIATAN{{ $pageIdx > 0 ? ' (' . ($pageIdx + 1) . ')' : '' }}</th>
                </tr>
                <tr>
                    <td style="padding: 6px;">
                        <table class="photo-grid">
                            @foreach($photoPage->chunk(2) as $pair)
                                <tr>
                                    @foreach($pair as $foto)
                                        @php
                                            $absPath = public_path($foto->file_path);
                                            $imgSrc = file_exists($absPath) ? 'data:image/' . pathinfo($absPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($absPath)) : '';
                                        @endphp
                                        <td class="photo-cell" align="center" style="text-align: center;">
                                            <div class="photo-wrap" align="center" style="text-align: center;">
                                                @if($imgSrc)
                                                    @if($isWord ?? false)
                                                        <img src="{{ $imgSrc }}" width="230" style="width: 230px; height: auto;" alt="Foto Kegiatan">
                                                    @else
                                                        <img src="{{ $imgSrc }}" style="width: 100%; max-width: 230px; height: auto; display: block; margin: 0 auto;" alt="Foto Kegiatan">
                                                    @endif
                                                @endif
                                            </div>
                                            <p class="photo-meta" align="center" style="text-align: center; margin: 6px 0 2px 0;">
                                                {{ $foto->caption ?: 'Dokumentasi Kegiatan Lapangan' }}
                                            </p>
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
        @endforeach
    @endif

    <!-- HALAMAN 2: SURAT PERNYATAAN -->
    @if($isWord ?? false)
        <br clear="all" style="page-break-before: always;" />
    @else
        <div class="page-break"></div>
    @endif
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
        tanggal <strong>{{ $perjadin->tgl_surat_tugas ? $perjadin->tgl_surat_tugas->locale('id')->translatedFormat('d F Y') : $jadwalText }}</strong>,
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
