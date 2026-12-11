<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\DokumenDaftarHadir;
use App\Models\DokumenDispensasi;
use App\Models\DokumenKak;
use App\Models\DokumenNotaDinas;
use App\Models\DokumenPemberitahuanDesa;
use App\Models\DokumenSk;
use App\Models\DokumenSp3;
use App\Models\Kecamatan;
use App\Models\Landasan;
use App\Models\Nks;
use App\Models\NoSurat;
use App\Models\NoSuratSetting;
use App\Models\Penugasan;
use App\Models\Sls;
use App\Models\SubKegiatan;
use App\Models\SubSls;
use App\Models\User;
use App\Services\DaftarHadirExportService;
use App\Services\DispensasiExportService;
use App\Services\KakExportService;
use App\Services\NotaDinasExportService;
use App\Services\PemberitahuanDesaExportService;
use App\Services\SkWordExportService;
use App\Services\Sp3ExportService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class SuratController extends Controller
{
    public function __construct(
        private readonly SkWordExportService $skExportService,
        private readonly NotaDinasExportService $notaDinasExportService,
        private readonly Sp3ExportService $sp3ExportService,
        private readonly PemberitahuanDesaExportService $pemberitahuanDesaExportService,
        private readonly DispensasiExportService $dispensasiExportService,
        private readonly DaftarHadirExportService $daftarHadirExportService,
        private readonly KakExportService $kakExportService
    ) {}

    public function index(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1, 2027])
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $landasan = Landasan::where('tahun', $tahun)->first();
        $prevLandasan = Landasan::where('tahun', $tahun - 1)->first();

        $allDesas = Desa::with('kecamatan:id,kode,nama')
            ->get(['id', 'id_kec', 'kd_desa', 'desa'])
            ->map(function (Desa $d) {
                $kodeKecRaw = preg_replace('/\D/', '', (string) ($d->kecamatan?->kode ?? ''));
                $kodeDesaRaw = preg_replace('/\D/', '', (string) ($d->kd_desa ?? ''));
                return [
                    'kode_kec' => $kodeKecRaw !== '' ? str_pad(substr($kodeKecRaw, -3), 3, '0', STR_PAD_LEFT) : '-',
                    'kecamatan' => mb_strtoupper((string) ($d->kecamatan?->nama ?? '-'), 'UTF-8'),
                    'kode_desa' => $kodeDesaRaw !== '' ? str_pad(substr($kodeDesaRaw, -3), 3, '0', STR_PAD_LEFT) : '-',
                    'desa' => mb_strtoupper((string) ($d->desa ?? '-'), 'UTF-8'),
                ];
            })
            ->sortBy([['kode_kec', 'asc'], ['kode_desa', 'asc'], ['desa', 'asc']])
            ->values();

        return view('administrasi.surat.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'landasan' => $landasan,
            'prevLandasan' => $prevLandasan,
            'allDesas' => $allDesas,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);

        $query = SubKegiatan::query()
            ->select('sub_kegiatans.*')
            ->join('periode_kegiatans', 'sub_kegiatans.periode_kegiatan_id', '=', 'periode_kegiatans.id')
            ->join('master_kegiatans', 'periode_kegiatans.master_kegiatan_id', '=', 'master_kegiatans.id')
            ->with([
                'timKerja:id,nama,ketua_tim',
                'periodeKegiatan.masterKegiatan.timKerja:id,nama,ketua_tim',
                'periodeKegiatan.pokItem',
                'periodeKegiatan.subKegiatans.penugasans.user.kecamatan',
                'dokumenSk',
                'dokumenSp3',
                'dokumenPemberitahuanDesa',
                'dokumenDispensasi',
                'penugasans.user.kecamatan',
            ])
            ->where('master_kegiatans.tahun', $tahun);

        $ketuaNipMap = [];
        foreach (User::where(fn ($q) => $q->where('tipe', 'organik')->orWhere('role', 'pegawai'))->get(['name', 'nip']) as $orgUser) {
            $norm = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $orgUser->name, 'UTF-8')) ?? '';
            if ($norm !== '' && $orgUser->nip) {
                $ketuaNipMap[$norm] = $orgUser->nip;
            }
        }
        $kepalaUser = User::where('role', 'pimpinan')
            ->orWhere('jabatan', 'like', '%Kepala BPS%')
            ->first(['id', 'name', 'nip']);

        return DataTables::eloquent($query)
            ->orderColumn('nama_kegiatan', 'master_kegiatans.nama $1, periode_kegiatans.nama_periode $1, sub_kegiatans.id asc')
            ->filter(function ($q) use ($request) {
                $search = trim((string) $request->input('search.value', ''));
                if ($search !== '') {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('sub_kegiatans.nama', 'like', "%{$search}%")
                            ->orWhere('sub_kegiatans.jenis_tahapan', 'like', "%{$search}%")
                            ->orWhereHas('periodeKegiatan', fn ($pq) => $pq->where('nama_periode', 'like', "%{$search}%"))
                            ->orWhereHas('periodeKegiatan.masterKegiatan', fn ($mq) => $mq->where('nama', 'like', "%{$search}%"));
                    });
                }
            })
            ->addColumn('nama_kegiatan', fn (SubKegiatan $s) => $s->periodeKegiatan?->masterKegiatan?->nama ?? '-')
            ->addColumn('nama_tahapan', fn (SubKegiatan $s) => $s->nama)
            ->addColumn('jenis_tahapan', fn (SubKegiatan $s) => $s->jenis_tahapan ?: '-')
            ->addColumn('periode_label', function (SubKegiatan $s) {
                if ($s->tgl_mulai_tahapan && $s->deadline_tahapan) {
                    return $s->tgl_mulai_tahapan->format('d M Y') . ' - ' . $s->deadline_tahapan->format('d M Y');
                }
                return $s->periodeKegiatan?->nama_periode ?? '-';
            })
            ->addColumn('sk_info', function (SubKegiatan $s) {
                $sk = $s->dokumenSk;
                $masterObj = $s->periodeKegiatan?->masterKegiatan;
        $masterNama = trim((string) ($masterObj?->nama_lengkap ?: $masterObj?->nama ?: ''));
                $periodeNama = trim((string) ($s->periodeKegiatan?->nama_periode ?? ''));
                $tahunKeg = $s->periodeKegiatan?->masterKegiatan?->tahun ?? now()->year;
                $defaultRole = $s->kategori_sbml === 'pengawasan' ? 'Pengawas' : 'Petugas';
                $defaultDetailKegiatan = trim(implode(' ', array_filter([$masterNama, $periodeNama])));
                $savedKegiatan = trim((string) ($sk?->kegiatan ?? ''));
                $kegiatanVal = ($savedKegiatan !== '' && !str_contains($savedKegiatan, 'Disinkronkan dari Rencana Kegiatan'))
                    ? $savedKegiatan
                    : $defaultDetailKegiatan;

                $linkedSt = NoSurat::where('jenis', NoSurat::JENIS_SURAT_TUGAS)
                    ->where('sub_kegiatan_id', $s->id)
                    ->orderByDesc('id')
                    ->first();

                $rows = $this->buildSkRows($s, $sk?->role ?: $defaultRole);

                return [
                    'exists' => (bool) $sk,
                    'id' => $sk?->id,
                    'sub_kegiatan_id' => $s->id,
                    'no_sk' => $sk?->no_sk ?? '',
                    'tgl_sk' => $sk?->tgl_sk ? $sk->tgl_sk->format('Y-m-d') : ($linkedSt?->tanggal_surat?->format('Y-m-d') ?? ($s->tgl_mulai_tahapan?->format('Y-m-d') ?? now()->format('Y-m-d'))),
                    'role' => $sk?->role ?? $defaultRole,
                    'kegiatan' => $kegiatanVal,
                    'tahun' => $sk?->tahun ?? $tahunKeg,
                    'kpa' => $sk?->kpa ?? '',
                    'linked_st_nomor' => $s->no_surat_tugas ?: ($linkedSt?->nomor_lengkap ?? ''),
                    'linked_st_tgl' => $linkedSt?->tanggal_surat?->format('Y-m-d') ?? '',
                    'rows' => is_array($sk?->rows_json) && !empty($sk->rows_json) ? $sk->rows_json : $rows,
                    'sync_url' => $sk ? route('administrasi.surat.sk.sync', $sk) : null,
                    'word_url' => $sk ? route('administrasi.surat.sk.word', $sk) : null,
                    'pdf_url' => $sk ? route('administrasi.surat.sk.pdf', $sk) : null,
                    'delete_url' => $sk ? route('administrasi.surat.sk.destroy', $sk) : null,
                ];
            })
            ->addColumn('sp3_info', function (SubKegiatan $s) use ($ketuaNipMap, $kepalaUser) {
                $sp3 = $s->dokumenSp3;
                $periode = $s->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $masterNama = trim((string) ($master?->nama_lengkap ?: $master?->nama ?: ''));
                $periodeNama = trim((string) ($periode?->nama_periode ?? ''));
                $defaultKegiatan = trim(implode(' ', array_filter([$s->nama, $masterNama, $periodeNama])));
                $tahunKeg = (int) ($master?->tahun ?? now()->year);

                $timNama = $s->timKerja?->nama ?: ($master?->timKerja?->nama ?: '');
                $defaultKetua = $s->timKerja?->ketua_tim ?: ($master?->timKerja?->ketua_tim ?: '');
                $normKetua = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $defaultKetua, 'UTF-8')) ?? '';
                $defaultNip = $normKetua !== '' ? ($ketuaNipMap[$normKetua] ?? '') : '';
                $defaultJabatanKetua = $timNama !== '' ? "Ketua Tim {$timNama}" : 'Ketua Tim';

                $defaultJadwal = $this->formatJadwalRange($s->tgl_mulai_tahapan, $s->deadline_tahapan);
                $defaultSatuan = $s->satuan_volume ?: ($s->penugasans->first()?->satuan_volume ?: 'O-B');

                $defaultMataAnggaran = '';
                $defaultUraian = $s->nama . ($masterNama ? " {$masterNama}" : '');
                if ($pok = $periode?->pokItem) {
                    $roRaw = trim((string) ($pok->ro_nama ?: $pok->kro_nama ?: '-'));
                    $roShort = str_contains($roRaw, ':') ? trim(substr($roRaw, strpos($roRaw, ':') + 1)) : $roRaw;
                    $defaultMataAnggaran = implode("\n", [
                        trim(($pok->ro_kode ?: '-') . " ({$roShort}),"),
                        trim(($pok->komponen_kode ?: '-') . ' (' . ($pok->komponen_nama ?: '-') . '),'),
                        'A (Tanpa Sub Komponen),',
                        trim(($pok->akun_kode ?: '-') . ' (' . ($pok->akun_nama ?: '-') . ')'),
                    ]);
                    if (!empty($pok->uraian)) {
                        $defaultUraian = $pok->uraian;
                    }
                }

                $rows = is_array($sp3?->rows_json) && !empty($sp3->rows_json)
                    ? $sp3->rows_json
                    : $this->buildSp3Rows($s, $defaultSatuan);

                return [
                    'exists' => (bool) $sp3,
                    'id' => $sp3?->id,
                    'sub_kegiatan_id' => $s->id,
                    'no_sp3' => $sp3?->no_sp3 ?? '',
                    'tgl_sp3' => $sp3?->tgl_sp3?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'kegiatan' => $sp3?->kegiatan ?? $defaultKegiatan,
                    'tahun' => $sp3?->tahun ?? $tahunKeg,
                    'jadwal' => $sp3?->jadwal ?? $defaultJadwal,
                    'satuan' => $sp3?->satuan ?? $defaultSatuan,
                    'uraian_pembayaran' => $sp3?->uraian_pembayaran ?? $defaultUraian,
                    'pok_item_id' => $sp3?->pok_item_id ?? $periode?->pok_item_id,
                    'mata_anggaran' => $sp3?->mata_anggaran ?? $defaultMataAnggaran,
                    'ketuatim' => $sp3?->ketuatim ?? $defaultKetua,
                    'nip' => $sp3?->nip ?? $defaultNip,
                    'jabatan_ketua' => $sp3?->jabatan_ketua ?? $defaultJabatanKetua,
                    'kepala_nama' => $sp3?->kepala_nama ?? ($kepalaUser?->name ?? ''),
                    'kepala_nip' => $sp3?->kepala_nip ?? ($kepalaUser?->nip ?? ''),
                    'rows' => $rows,
                    'sync_url' => $sp3 ? route('administrasi.surat.sp3.sync', $sp3) : null,
                    'word_url' => $sp3 ? route('administrasi.surat.sp3.word', $sp3) : null,
                    'pdf_url' => $sp3 ? route('administrasi.surat.sp3.pdf', $sp3) : null,
                    'delete_url' => $sp3 ? route('administrasi.surat.sp3.destroy', $sp3) : null,
                ];
            })
            ->addColumn('pemberitahuan_desa_info', function (SubKegiatan $s) use ($kepalaUser) {
                $pd = $s->dokumenPemberitahuanDesa;
                $periode = $s->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $masterNama = trim((string) ($master?->nama_lengkap ?: $master?->nama ?: ''));
                $periodeNama = trim((string) ($periode?->nama_periode ?? ''));
                $defaultKegiatan = trim(implode(' ', array_filter([$masterNama, $periodeNama])));
                $tahunKeg = (int) ($master?->tahun ?? now()->year);

                $pelStages = ($periode?->subKegiatans ?? collect())
                    ->filter(fn ($sub) => mb_strtolower(trim((string) $sub->jenis_tahapan), 'UTF-8') === 'pelaksanaan');
                $targetStages = $pelStages->isNotEmpty() ? $pelStages : collect([$s]);
                $firstPel = $targetStages->first() ?? $s;

                $rows = is_array($pd?->rows_json) && !empty($pd->rows_json)
                    ? $pd->rows_json
                    : $this->buildPemberitahuanDesaRows($s);

                $kecCount = collect($rows)->pluck('kecamatan')->filter()->unique()->count();
                $desaCount = collect($rows)->pluck('desa')->filter(fn ($d) => $d && $d !== '-')->unique()->count();
                $totalSample = (int) $targetStages->sum(fn ($st) => $st->penugasans->sum('target_volume'));
                $jadwal = $this->formatJadwalRange($firstPel->tgl_mulai_tahapan, $firstPel->deadline_tahapan);

                $defaultPembuka = "{$defaultKegiatan} adalah survei yang diselenggarakan oleh Badan Pusat Statistik (BPS) yang dirancang khusus untuk mengumpulkan data XXXXX.";
                $defaultPengantar = "Pada {$periodeNama} {$tahunKeg} BPS kembali melaksanakan kegiatan {$defaultKegiatan} sebagai upaya menjaga kesinambungan ketersediaan dan kualitas data. Kegiatan {$defaultKegiatan} di Kabupaten Wonosobo disampaikan sebagai berikut :";
                $defaultPoin1 = "1. Jadwal kegiatan {$s->nama} dilaksanakan pada tanggal {$jadwal}.";
                $defaultPoin2 = "2. Pendataan dilaksanakan di {$totalSample} unit sampel yang tersebar di {$kecCount} Kecamatan dan {$desaCount} Desa/Kelurahan.";
                $defaultPoin3 = "3. Standar baku pelaksanaan kegiatan {$defaultKegiatan} petugas mengunjungi satu per satu responden/sampel dan melakukan wawancara menggunakan moda CAPI (aplikasi FASIH Pendataan).";

                return [
                    'exists' => (bool) $pd,
                    'id' => $pd?->id,
                    'sub_kegiatan_id' => $s->id,
                    'no_surat' => $pd?->no_surat ?? '',
                    'tgl_surat' => $pd?->tgl_surat?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'lampiran' => $pd?->lampiran ?? '1 (satu) lembar',
                    'perihal' => $pd?->perihal ?? "Pemberitahuan Pelaksanaan Pendataan {$defaultKegiatan}",
                    'kegiatan' => $pd?->kegiatan ?? $defaultKegiatan,
                    'tahun' => $pd?->tahun ?? $tahunKeg,
                    'paragraf_pembuka' => $pd?->paragraf_pembuka ?? $defaultPembuka,
                    'paragraf_pengantar' => $pd?->paragraf_pengantar ?? $defaultPengantar,
                    'poin_1' => $pd?->poin_1 ?? $defaultPoin1,
                    'poin_2' => $pd?->poin_2 ?? $defaultPoin2,
                    'poin_3' => $pd?->poin_3 ?? $defaultPoin3,
                    'kepala_nama' => $pd?->kepala_nama ?? ($kepalaUser?->name ?? ''),
                    'kepala_nip' => $pd?->kepala_nip ?? ($kepalaUser?->nip ?? ''),
                    'rows' => $rows,
                    'sync_url' => $pd ? route('administrasi.surat.pemberitahuan-desa.sync', $pd) : null,
                    'word_url' => $pd ? route('administrasi.surat.pemberitahuan-desa.word', $pd) : null,
                    'pdf_url' => $pd ? route('administrasi.surat.pemberitahuan-desa.pdf', $pd) : null,
                    'delete_url' => $pd ? route('administrasi.surat.pemberitahuan-desa.destroy', $pd) : null,
                ];
            })
            ->addColumn('dispensasi_info', function (SubKegiatan $s) use ($kepalaUser) {
                $disp = $s->dokumenDispensasi;
                $periode = $s->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $masterNama = trim((string) ($master?->nama_lengkap ?: $master?->nama ?: ''));
                $periodeNama = trim((string) ($periode?->nama_periode ?? ''));
                $defaultKegiatan = trim(implode(' ', array_filter([$masterNama, $periodeNama])));
                $tahunKeg = (int) ($master?->tahun ?? now()->year);

                $allSubs = $periode?->subKegiatans ?? collect([$s]);
                $persiapanStages = $allSubs
                    ->filter(fn ($st) => mb_strtolower(trim((string) $st->jenis_tahapan), 'UTF-8') === 'persiapan')
                    ->values()
                    ->map(fn ($st) => [
                        'id' => $st->id,
                        'nama' => $st->nama,
                        'tgl_mulai' => $st->tgl_mulai_tahapan?->format('Y-m-d') ?? '',
                        'tgl_selesai' => $st->deadline_tahapan?->format('Y-m-d') ?? ($st->tgl_mulai_tahapan?->format('Y-m-d') ?? ''),
                        'officers' => $this->buildDispensasiOfficersList($st),
                    ])->all();

                $pelaksanaanStages = $allSubs
                    ->filter(fn ($st) => mb_strtolower(trim((string) $st->jenis_tahapan), 'UTF-8') === 'pelaksanaan')
                    ->values()
                    ->map(fn ($st) => [
                        'id' => $st->id,
                        'nama' => $st->nama,
                        'tgl_mulai' => $st->tgl_mulai_tahapan?->format('Y-m-d') ?? '',
                        'tgl_selesai' => $st->deadline_tahapan?->format('Y-m-d') ?? ($st->tgl_mulai_tahapan?->format('Y-m-d') ?? ''),
                        'officers' => $this->buildDispensasiOfficersList($st),
                    ])->all();

                $currentOfficers = $this->buildDispensasiOfficersList($s);
                $savedRows = is_array($disp?->rows_json) && !empty($disp->rows_json)
                    ? $disp->rows_json
                    : $currentOfficers;

                $filledCount = collect($savedRows)->filter(fn ($r) => !empty($r['is_filled']))->count();
                $defaultMulai = $s->tgl_mulai_tahapan?->format('Y-m-d') ?? now()->format('Y-m-d');
                $defaultSelesai = $s->deadline_tahapan?->format('Y-m-d') ?? $defaultMulai;

                return [
                    'exists' => (bool) $disp,
                    'id' => $disp?->id,
                    'sub_kegiatan_id' => $s->id,
                    'tahun' => $tahunKeg,
                    'kegiatan_label' => $defaultKegiatan,
                    'no_surat' => $disp?->no_surat ?? '',
                    'tgl_surat' => $disp?->tgl_surat?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'lampiran' => $disp?->lampiran ?? '-',
                    'perihal' => $disp?->perihal ?? 'Permohonan Dispensasi',
                    'tujuan_kegiatan' => $disp?->tujuan_kegiatan ?? "Pelatihan Petugas {$defaultKegiatan} Kab. Wonosobo",
                    'tgl_mulai' => $disp?->tgl_mulai?->format('Y-m-d') ?? $defaultMulai,
                    'tgl_selesai' => $disp?->tgl_selesai?->format('Y-m-d') ?? $defaultSelesai,
                    'tempat' => $disp?->tempat ?? 'Aula BPS Kabupaten Wonosobo',
                    'kepala_nama' => $disp?->kepala_nama ?? ($kepalaUser?->name ?? ''),
                    'kepala_nip' => $disp?->kepala_nip ?? ($kepalaUser?->nip ?? ''),
                    'synced_sub_kegiatan_id' => $disp?->synced_sub_kegiatan_id,
                    'rows' => $savedRows,
                    'filled_count' => $filledCount,
                    'current_officers' => $currentOfficers,
                    'persiapan_stages' => $persiapanStages,
                    'pelaksanaan_stages' => $pelaksanaanStages,
                    'share_url' => ($disp && $disp->share_token) ? route('dispensasi.public.form', $disp->share_token) : null,
                    'word_url' => $disp ? route('administrasi.surat.dispensasi.word', $disp) : null,
                    'pdf_url' => $disp ? route('administrasi.surat.dispensasi.pdf', $disp) : null,
                    'delete_url' => $disp ? route('administrasi.surat.dispensasi.destroy', $disp) : null,
                ];
            })
            ->only(['id', 'nama_kegiatan', 'nama_tahapan', 'jenis_tahapan', 'periode_label', 'sk_info', 'sp3_info', 'pemberitahuan_desa_info', 'dispensasi_info'])
            ->toJson();
    }

    public function generateNoSk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'tanggal_surat' => ['required', 'date'],
            'perihal' => ['required', 'string', 'max:1000'],
        ]);

        $sub = SubKegiatan::with('periodeKegiatan.masterKegiatan')->findOrFail($data['sub_kegiatan_id']);
        $tgl = Carbon::parse($data['tanggal_surat'])->format('Y-m-d');
        $tahun = Carbon::parse($data['tanggal_surat'])->year;

        NoSuratSetting::firstOrCreate(
            ['jenis' => NoSurat::JENIS_SK],
            ['label' => 'No SK', 'kuota_per_tanggal' => 20, 'kode_instansi' => '33070']
        );

        $created = null;
        DB::transaction(function () use ($sub, $data, $tgl, $tahun, &$created) {
            $nextUrut = (int) NoSurat::query()
                ->where('jenis', NoSurat::JENIS_SK)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->max('nomor_urut') + 1;

            $nomorLengkap = "{$nextUrut} Tahun {$tahun}";
            $created = NoSurat::create([
                'jenis' => NoSurat::JENIS_SK,
                'tahun' => $tahun,
                'tanggal_surat' => $tgl,
                'nomor_urut' => $nextUrut,
                'nomor_lengkap' => $nomorLengkap,
                'perihal' => $data['perihal'],
                'user_id' => Auth::id(),
                'tim_kerja_id' => $sub->tim_kerja_id ?: $sub->periodeKegiatan?->masterKegiatan?->tim_kerja_id,
                'sub_kegiatan_id' => $sub->id,
            ]);
        });

        return response()->json([
            'ok' => true,
            'no_surat_id' => $created->id,
            'no_sk' => $created->nomor_lengkap,
            'tgl_sk' => $tgl,
        ]);
    }

    public function saveSk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'no_surat_id' => ['nullable', 'exists:no_surats,id'],
            'no_sk' => ['required', 'string', 'max:150'],
            'tgl_sk' => ['required', 'date'],
            'role' => ['required', 'string', 'max:120'],
            'kegiatan' => ['required', 'string', 'max:500'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'kpa' => ['required', 'string', 'max:255'],
            'rows_json' => ['nullable', 'string'],
        ]);

        $rows = null;
        if (!empty($data['rows_json'])) {
            $decoded = json_decode($data['rows_json'], true);
            if (is_array($decoded)) {
                $rows = $decoded;
            }
        }

        DokumenSk::updateOrCreate(
            ['sub_kegiatan_id' => (int) $data['sub_kegiatan_id']],
            [
                'no_surat_id' => $data['no_surat_id'] ?? null,
                'no_sk' => $data['no_sk'],
                'tgl_sk' => $data['tgl_sk'],
                'role' => $data['role'],
                'kegiatan' => $data['kegiatan'],
                'tahun' => (int) $data['tahun'],
                'kpa' => $data['kpa'],
                'rows_json' => $rows,
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', "Data SK ({$data['no_sk']}) berhasil disimpan dan siap diexport ke Word / PDF.");
    }

    public function syncSk(DokumenSk $dokumenSk): JsonResponse
    {
        $s = $dokumenSk->subKegiatan()
            ->with(['periodeKegiatan.masterKegiatan', 'penugasans.user'])
            ->firstOrFail();

        $masterObj = $s->periodeKegiatan?->masterKegiatan;
        $masterNama = trim((string) ($masterObj?->nama_lengkap ?: $masterObj?->nama ?: ''));
        $periodeNama = trim((string) ($s->periodeKegiatan?->nama_periode ?? ''));
        $tahunKeg = (int) ($s->periodeKegiatan?->masterKegiatan?->tahun ?? $dokumenSk->tahun ?? now()->year);
        $defaultRole = $s->kategori_sbml === 'pengawasan' ? 'Pengawas' : 'Petugas';
        $role = $dokumenSk->role ?: $defaultRole;
        $kegiatan = trim(implode(' ', array_filter([$masterNama, $periodeNama])));
        $rows = $this->buildSkRows($s, $role);

        $dokumenSk->update([
            'kegiatan' => $kegiatan ?: $dokumenSk->kegiatan,
            'tahun' => $tahunKeg,
            'role' => $role,
            'rows_json' => $rows,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Isian SK ({$dokumenSk->no_sk}) berhasil disinkronkan dari data kegiatan & tahapan terbaru.",
        ]);
    }

    private function buildSkRows(SubKegiatan $s, string $role): array
    {
        return $s->penugasans->map(function ($t) use ($s, $role) {
            $tipe = strtolower((string) ($t->user?->tipe ?? $t->user?->role ?? 'organik'));
            $harga = (float) ($t->honor_satuan ?: ($s->honor_per_satuan ?? 0));
            return [
                'nama' => mb_strtoupper((string) ($t->user?->name ?? '-'), 'UTF-8'),
                'role' => mb_strtoupper($role, 'UTF-8'),
                'tipe' => $tipe === 'mitra' ? 'Mitra' : 'Organik',
                'volume' => ((int) ($t->target_volume ?: 1)) . ' ' . ($t->satuan_volume ?: 'OJP'),
                'harga_satuan' => number_format($harga, 0, ',', '.'),
            ];
        })->values()->all();
    }

    public function exportSkWord(DokumenSk $dokumenSk): BinaryFileResponse
    {
        return $this->skExportService->downloadDocx($dokumenSk);
    }

    public function exportSkPdf(DokumenSk $dokumenSk): Response
    {
        $payload = $this->skExportService->buildPayload($dokumenSk);
        $html = view('administrasi.surat.sk_print', [
            'sk' => $dokumenSk,
            'vars' => $payload['vars'],
            'rows' => $payload['rows'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenSk->subKegiatan?->nama ?: 'SK');
        $filename = "SK_{$safeName}_{$dokumenSk->tahun}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function generateNoPemberitahuanDesa(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'tanggal_surat' => ['required', 'date'],
            'perihal' => ['required', 'string', 'max:1000'],
            'kode_arsip' => ['nullable', 'string', 'max:50'],
        ]);

        $tgl = Carbon::parse($data['tanggal_surat'])->format('Y-m-d');
        $tahun = Carbon::parse($data['tanggal_surat'])->year;
        $kodeArsip = trim((string) ($data['kode_arsip'] ?: 'VS.220'));

        $noSuratCtrl = app(NoSuratController::class);
        $noSuratCtrl->ensureDefaultSettings();

        $setting = NoSuratSetting::where('jenis', NoSurat::JENIS_SURAT_KELUAR)->first();
        $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
        $instansi = $setting?->kode_instansi ?? '33070';

        $parsedDate = Carbon::parse($tgl);
        $seq = $noSuratCtrl->resolveNextSequence(NoSurat::JENIS_SURAT_KELUAR, $parsedDate, $quota, false);

        if ($seq['error']) {
            return response()->json(['ok' => false, 'message' => $seq['error']], 422);
        }
        if ($seq['is_full'] || !$seq['next_urut']) {
            $tglLabel = $parsedDate->format('d/m/Y');
            return response()->json([
                'ok' => false,
                'message' => "Kuota nomor surat keluar untuk tanggal {$tglLabel} sudah penuh ({$seq['used']}/{$quota}).",
            ], 422);
        }

        $nomorLengkap = $noSuratCtrl->formatNomorLengkap(
            NoSurat::JENIS_SURAT_KELUAR,
            (int) $seq['next_urut'],
            $tahun,
            $instansi,
            $kodeArsip,
            ''
        );

        return response()->json([
            'ok' => true,
            'no_surat' => $nomorLengkap,
            'tgl_surat' => $tgl,
            'kode_arsip' => $kodeArsip,
        ]);
    }

    public function savePemberitahuanDesa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'no_surat' => ['required', 'string', 'max:255'],
            'kode_arsip' => ['nullable', 'string', 'max:50'],
            'tgl_surat' => ['required', 'date'],
            'lampiran' => ['nullable', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:500'],
            'kegiatan' => ['required', 'string', 'max:500'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'paragraf_pembuka' => ['nullable', 'string'],
            'paragraf_pengantar' => ['nullable', 'string'],
            'poin_1' => ['nullable', 'string'],
            'poin_2' => ['nullable', 'string'],
            'poin_3' => ['nullable', 'string'],
            'kepala_nama' => ['nullable', 'string', 'max:255'],
            'kepala_nip' => ['nullable', 'string', 'max:50'],
            'rows_json' => ['nullable', 'string'],
        ]);

        $rows = json_decode((string) ($data['rows_json'] ?? '[]'), true);
        if (!is_array($rows)) {
            $rows = [];
        }

        $sub = SubKegiatan::with('periodeKegiatan.masterKegiatan')->findOrFail((int) $data['sub_kegiatan_id']);

        DB::transaction(function () use ($data, $rows, $sub) {
            DokumenPemberitahuanDesa::updateOrCreate(
                ['sub_kegiatan_id' => $sub->id],
                [
                    'no_surat' => $data['no_surat'],
                    'tgl_surat' => $data['tgl_surat'],
                    'lampiran' => $data['lampiran'] ?? '1 (satu) lembar',
                    'perihal' => $data['perihal'],
                    'kegiatan' => $data['kegiatan'],
                    'tahun' => (int) $data['tahun'],
                    'paragraf_pembuka' => $data['paragraf_pembuka'] ?? null,
                    'paragraf_pengantar' => $data['paragraf_pengantar'] ?? null,
                    'poin_1' => $data['poin_1'] ?? null,
                    'poin_2' => $data['poin_2'] ?? null,
                    'poin_3' => $data['poin_3'] ?? null,
                    'kepala_nama' => $data['kepala_nama'] ?? null,
                    'kepala_nip' => $data['kepala_nip'] ?? null,
                    'rows_json' => $rows,
                    'created_by' => Auth::id(),
                ]
            );

            // Daftarkan ke menu No Surat hanya saat surat benar-benar disimpan
            $noSuratStr = trim($data['no_surat']);
            $alreadyExists = NoSurat::query()
                ->where('jenis', NoSurat::JENIS_SURAT_KELUAR)
                ->where('nomor_lengkap', $noSuratStr)
                ->exists();

            if (!$alreadyExists) {
                $noSuratCtrl = app(NoSuratController::class);
                $noSuratCtrl->ensureDefaultSettings();
                $parsedDate = Carbon::parse($data['tgl_surat']);
                $tahunSurat = $parsedDate->year;
                $kodeArsip = trim((string) ($data['kode_arsip'] ?: 'VS.220'));

                $urut = null;
                if (preg_match('/^[A-Za-z]-?\s*(\d+)\//', $noSuratStr, $m)) {
                    $urut = (int) $m[1];
                } else {
                    $setting = NoSuratSetting::where('jenis', NoSurat::JENIS_SURAT_KELUAR)->lockForUpdate()->first();
                    $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
                    $seq = $noSuratCtrl->resolveNextSequence(NoSurat::JENIS_SURAT_KELUAR, $parsedDate, $quota, true);
                    $urut = (int) ($seq['next_urut'] ?? 1);
                }

                NoSurat::create([
                    'jenis' => NoSurat::JENIS_SURAT_KELUAR,
                    'tahun' => $tahunSurat,
                    'tanggal_surat' => $parsedDate->format('Y-m-d'),
                    'nomor_urut' => $urut,
                    'nomor_lengkap' => $noSuratStr,
                    'kode_arsip' => $kodeArsip,
                    'tujuan_penerima' => 'Lurah/Kades se-Kabupaten Wonosobo',
                    'perihal' => $data['perihal'],
                    'user_id' => Auth::id(),
                    'tim_kerja_id' => $sub->tim_kerja_id ?: $sub->periodeKegiatan?->masterKegiatan?->tim_kerja_id,
                    'sub_kegiatan_id' => $sub->id,
                ]);
            }
        });

        return back()->with('success', "Surat Pemberitahuan Desa ({$data['no_surat']}) berhasil disimpan & tercatat di menu No Surat.");
    }

    public function syncPemberitahuanDesa(DokumenPemberitahuanDesa $dokumenPemberitahuanDesa): JsonResponse
    {
        $s = $dokumenPemberitahuanDesa->subKegiatan()
            ->with(['periodeKegiatan.masterKegiatan', 'penugasans'])
            ->firstOrFail();

        $rows = $this->buildPemberitahuanDesaRows($s);
        $dokumenPemberitahuanDesa->update([
            'rows_json' => $rows,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Daftar Desa/Kelurahan pada Surat Pemberitahuan Desa ({$dokumenPemberitahuanDesa->no_surat}) berhasil disinkronkan (" . count($rows) . " desa).",
        ]);
    }

    public function exportPemberitahuanDesaWord(DokumenPemberitahuanDesa $dokumenPemberitahuanDesa): BinaryFileResponse
    {
        return $this->pemberitahuanDesaExportService->downloadDocx($dokumenPemberitahuanDesa);
    }

    public function exportPemberitahuanDesaPdf(DokumenPemberitahuanDesa $dokumenPemberitahuanDesa): Response
    {
        $payload = $this->pemberitahuanDesaExportService->buildPayload($dokumenPemberitahuanDesa);
        $html = view('administrasi.surat.pemberitahuan_desa_print', [
            'doc' => $dokumenPemberitahuanDesa,
            'vars' => $payload['vars'],
            'rows' => $payload['rows'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenPemberitahuanDesa->subKegiatan?->nama ?: 'Pemberitahuan_Desa');
        $filename = "Pemberitahuan_Desa_{$safeName}_{$dokumenPemberitahuanDesa->tahun}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    private function buildPemberitahuanDesaRows(SubKegiatan $s): array
    {
        $s->loadMissing('periodeKegiatan.subKegiatans.penugasans');

        // Default ambil dari tahapan berjenis = Pelaksanaan pada periode yang sama
        $pelStages = ($s->periodeKegiatan?->subKegiatans ?? collect())
            ->filter(fn ($sub) => mb_strtolower(trim((string) $sub->jenis_tahapan), 'UTF-8') === 'pelaksanaan');
        $stages = $pelStages->isNotEmpty() ? $pelStages : collect([$s]);

        $desasById = [];
        $desasByCode10 = [];
        $desasByName = [];
        foreach (Desa::with('kecamatan:id,kode,nama')->get(['id', 'id_kec', 'kd_desa', 'desa']) as $d) {
            $desasById[$d->id] = $d;
            $kec3 = str_pad(substr(preg_replace('/\D/', '', (string) ($d->kecamatan?->kode ?? '')), -3), 3, '0', STR_PAD_LEFT);
            $desa3 = str_pad(substr(preg_replace('/\D/', '', (string) ($d->kd_desa ?? '')), -3), 3, '0', STR_PAD_LEFT);
            $desasByCode10['3307' . $kec3 . $desa3] = $d;
            $desasByCode10[$kec3 . $desa3] = $d;
            $kName = mb_strtolower(trim((string) ($d->kecamatan?->nama ?? '')), 'UTF-8');
            $dName = mb_strtolower(trim((string) ($d->desa ?? '')), 'UTF-8');
            if ($kName !== '' && $dName !== '') {
                $desasByName[$kName . '|' . $dName] = $d;
            }
        }

        $slsById = [];
        $subSlsById = [];
        $nksByKey = [];
        $kecById = Kecamatan::get(['id', 'kode', 'nama'])->keyBy('id');

        $neededLevels = $stages->map(fn ($st) => $st->level_wilayah ?: 'kecamatan')->unique()->all();
        if (in_array('sls', $neededLevels, true)) {
            $slsById = Sls::with(['kecamatan:id,kode,nama', 'desa:id,kd_desa,desa'])
                ->get(['id', 'id_kec', 'id_desa', 'id_sls', 'sls'])
                ->keyBy('id');
        }
        if (in_array('sub_sls', $neededLevels, true)) {
            $subSlsById = SubSls::with(['kecamatan:id,kode,nama', 'desa:id,kd_desa,desa'])
                ->get(['id', 'id_kec', 'id_desa', 'id_subsls', 'id_sls', 'subsls'])
                ->keyBy('id');
        }
        if (in_array('nks', $neededLevels, true)) {
            foreach (Nks::with(['kecamatan:id,kode,nama', 'desa:id,kd_desa,desa'])->get(['id', 'id_kec', 'id_desa', 'nks', 'sls']) as $n) {
                $slsText = $n->sls ? " - {$n->sls}" : '';
                $label = "NKS {$n->nks}{$slsText} (Kec " . ($n->kecamatan?->nama ?? '-') . ", Desa " . ($n->desa?->desa ?? '-') . ")";
                $nksByKey[mb_strtolower($label, 'UTF-8')] = $n;
            }
        }

        $unique = [];
        foreach ($stages as $stage) {
            $level = $stage->level_wilayah ?: 'kecamatan';
            foreach ($stage->penugasans as $t) {
                $desaObj = null;
                $kecObj = null;
                $wId = (int) ($t->wilayah_id ?? 0);

                if ($level === 'desa') {
                    $desaObj = $desasById[$wId] ?? null;
                } elseif ($level === 'sls') {
                    $sl = $slsById[$wId] ?? null;
                    if ($sl) {
                        $desaObj = $sl->desa;
                        if (!$desaObj && !empty($sl->id_sls)) {
                            $id10 = substr(preg_replace('/\D/', '', (string) $sl->id_sls), 0, 10);
                            $desaObj = $desasByCode10[$id10] ?? null;
                        }
                        $kecObj = $sl->kecamatan;
                    }
                } elseif ($level === 'sub_sls') {
                    $ss = $subSlsById[$wId] ?? null;
                    if ($ss) {
                        $desaObj = $ss->desa;
                        if (!$desaObj) {
                            $rawCode = (string) ($ss->id_subsls ?: $ss->id_sls ?: '');
                            $id10 = substr(preg_replace('/\D/', '', $rawCode), 0, 10);
                            $desaObj = $desasByCode10[$id10] ?? null;
                        }
                        $kecObj = $ss->kecamatan;
                    }
                } elseif ($level === 'nks') {
                    $wilayahText = is_array($t->wilayah_tugas)
                        ? implode(', ', array_filter(array_map('strval', $t->wilayah_tugas)))
                        : (string) ($t->wilayah_tugas ?? '');
                    $nKey = mb_strtolower(trim($wilayahText), 'UTF-8');
                    if (isset($nksByKey[$nKey])) {
                        $n = $nksByKey[$nKey];
                        $desaObj = $n->desa;
                        $kecObj = $n->kecamatan;
                    }
                } else {
                    $kecObj = $kecById[$t->kecamatan_id ?? $wId] ?? null;
                }

                // Fallback: ekstrak nama Kecamatan & Desa dari teks wilayah_tugas (misal "... (Kec Wadaslintang, Desa Kaligowong)")
                $wilayahTextFallback = is_array($t->wilayah_tugas)
                    ? implode(', ', array_filter(array_map('strval', $t->wilayah_tugas)))
                    : (string) ($t->wilayah_tugas ?? '');
                if (!$desaObj && $level !== 'kecamatan' && $wilayahTextFallback !== '') {
                    if (preg_match('/Kec\.?\s*([^,)]+)\s*,\s*Desa\s*([^,)]+)/i', $wilayahTextFallback, $m)) {
                        $kKey = mb_strtolower(trim($m[1]), 'UTF-8');
                        $dKey = mb_strtolower(trim($m[2]), 'UTF-8');
                        $desaObj = $desasByName[$kKey . '|' . $dKey] ?? null;
                    }
                }

                $kodeKec = '-';
                $namaKec = '-';
                $kodeDesa = '-';
                $namaDesa = '-';

                if ($desaObj) {
                    $kecModel = $desaObj->kecamatan ?? $kecObj;
                    $kodeKec = substr(preg_replace('/\D/', '', (string) ($kecModel?->kode ?? '')), -3) ?: '-';
                    $namaKec = $kecModel?->nama ?? '-';
                    $kodeDesa = substr(preg_replace('/\D/', '', (string) ($desaObj->kd_desa ?? '')), -3) ?: '-';
                    $namaDesa = $desaObj->desa ?? '-';
                } elseif ($kecObj) {
                    $kodeKec = substr(preg_replace('/\D/', '', (string) ($kecObj->kode ?? '')), -3) ?: '-';
                    $namaKec = $kecObj->nama ?? '-';
                }

                if ($namaKec === '-' && $namaDesa === '-') {
                    continue;
                }

                $kPad = $kodeKec !== '-' ? str_pad($kodeKec, 3, '0', STR_PAD_LEFT) : '-';
                $dPad = $kodeDesa !== '-' ? str_pad($kodeDesa, 3, '0', STR_PAD_LEFT) : '-';
                $key = $kPad . '|' . $dPad . '|' . mb_strtoupper($namaDesa, 'UTF-8');

                $unique[$key] = [
                    'kode_kec' => $kPad,
                    'kecamatan' => mb_strtoupper($namaKec, 'UTF-8'),
                    'kode_desa' => $dPad,
                    'desa' => mb_strtoupper($namaDesa, 'UTF-8'),
                ];
            }
        }

        return collect($unique)
            ->sortBy([['kode_kec', 'asc'], ['kode_desa', 'asc'], ['desa', 'asc']])
            ->values()
            ->all();
    }

    public function saveSp3(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'no_sp3' => ['required', 'string', 'max:255'],
            'tgl_sp3' => ['required', 'date'],
            'kegiatan' => ['required', 'string', 'max:500'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'jadwal' => ['nullable', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'uraian_pembayaran' => ['nullable', 'string', 'max:500'],
            'pok_item_id' => ['nullable', 'exists:pok_items,id'],
            'mata_anggaran' => ['nullable', 'string'],
            'ketuatim' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'jabatan_ketua' => ['nullable', 'string', 'max:255'],
            'kepala_nama' => ['nullable', 'string', 'max:255'],
            'kepala_nip' => ['nullable', 'string', 'max:50'],
            'rows_json' => ['nullable', 'string'],
        ]);

        $rows = json_decode((string) ($data['rows_json'] ?? '[]'), true);
        if (!is_array($rows)) {
            $rows = [];
        }

        DokumenSp3::updateOrCreate(
            ['sub_kegiatan_id' => (int) $data['sub_kegiatan_id']],
            [
                'no_sp3' => $data['no_sp3'],
                'tgl_sp3' => $data['tgl_sp3'],
                'kegiatan' => $data['kegiatan'],
                'tahun' => (int) $data['tahun'],
                'jadwal' => $data['jadwal'] ?? null,
                'satuan' => $data['satuan'] ?? 'O-B',
                'uraian_pembayaran' => $data['uraian_pembayaran'] ?? null,
                'pok_item_id' => $data['pok_item_id'] ?: null,
                'mata_anggaran' => $data['mata_anggaran'] ?? '',
                'ketuatim' => $data['ketuatim'],
                'nip' => $data['nip'] ?? null,
                'jabatan_ketua' => $data['jabatan_ketua'] ?? null,
                'kepala_nama' => $data['kepala_nama'] ?? null,
                'kepala_nip' => $data['kepala_nip'] ?? null,
                'rows_json' => $rows,
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', "Data SP3 ({$data['no_sp3']}) berhasil disimpan dan siap diexport ke Word / PDF.");
    }

    public function syncSp3(DokumenSp3 $dokumenSp3): JsonResponse
    {
        $s = $dokumenSp3->subKegiatan()
            ->with(['periodeKegiatan.masterKegiatan', 'penugasans.user'])
            ->firstOrFail();

        $satuan = $dokumenSp3->satuan ?: ($s->satuan_volume ?: 'O-B');
        $dokumenSp3->update([
            'jadwal' => $this->formatJadwalRange($s->tgl_mulai_tahapan, $s->deadline_tahapan),
            'satuan' => $satuan,
            'rows_json' => $this->buildSp3Rows($s, $satuan),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Isian SP3 ({$dokumenSp3->no_sp3}) berhasil disinkronkan dari data tahapan terbaru.",
        ]);
    }

    public function exportSp3Word(DokumenSp3 $dokumenSp3): BinaryFileResponse
    {
        return $this->sp3ExportService->downloadDocx($dokumenSp3);
    }

    public function exportSp3Pdf(DokumenSp3 $dokumenSp3): Response
    {
        $payload = $this->sp3ExportService->buildPayload($dokumenSp3);
        $html = view('administrasi.surat.sp3_print', [
            'sp3' => $dokumenSp3,
            'vars' => $payload['vars'],
            'rows' => $payload['rows'],
            'totalVolume' => $payload['total_volume'],
            'totalDibayar' => $payload['total_dibayar'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenSp3->subKegiatan?->nama ?: 'SP3');
        $filename = "SP3_{$safeName}_{$dokumenSp3->tahun}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    private function buildSp3Rows(SubKegiatan $s, string $defaultSatuan): array
    {
        return $s->penugasans->map(function ($t) use ($s, $defaultSatuan) {
            $vol = (int) ($t->target_volume ?: 1);
            $harga = (float) ($t->honor_satuan ?: ($s->honor_per_satuan ?? 0));
            $total = (float) ($t->honor_total ?: ($vol * $harga));
            $pangkatRaw = trim((string) ($t->user?->pangkat_golongan ?? ''));
            $gol = '-';
            if ($pangkatRaw !== '') {
                if (preg_match('/\b(IV|III|II|I)\b/i', $pangkatRaw, $m)) {
                    $gol = strtoupper($m[1]);
                } else {
                    $gol = $pangkatRaw;
                }
            }
            return [
                'nama' => $t->user?->name ?? '-',
                'gol' => $gol,
                'satuan' => $t->satuan_volume ?: $defaultSatuan,
                'vol_jumlah' => $vol,
                'harga_satuan' => $harga,
                'total_dibayar' => $total,
                'keterangan' => '',
            ];
        })->values()->all();
    }

    private function formatJadwalRange(mixed $mulai, mixed $selesai): string
    {
        if (!$mulai && !$selesai) {
            return '-';
        }
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $c1 = $mulai ? ($mulai instanceof Carbon ? $mulai : Carbon::parse($mulai)) : null;
        $c2 = $selesai ? ($selesai instanceof Carbon ? $selesai : Carbon::parse($selesai)) : null;
        if ($c1 && $c2) {
            if ($c1->year === $c2->year && $c1->month === $c2->month) {
                if ($c1->day === $c2->day) {
                    return $c1->day . ' ' . ($bulan[$c1->month] ?? '') . ' ' . $c1->year;
                }
                return $c1->day . '-' . $c2->day . ' ' . ($bulan[$c1->month] ?? '') . ' ' . $c1->year;
            }
            return $c1->day . ' ' . ($bulan[$c1->month] ?? '') . ' - ' . $c2->day . ' ' . ($bulan[$c2->month] ?? '') . ' ' . $c2->year;
        }
        $c = $c1 ?? $c2;
        return $c->day . ' ' . ($bulan[$c->month] ?? '') . ' ' . $c->year;
    }

    public function pendukung(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1, 2027])
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $pesertaCandidates = User::query()
            ->with(['kecamatan:id,nama', 'masterMitra:id,user_id,alamat_kecamatan'])
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'jabatan', 'golongan', 'tipe', 'role', 'kecamatan_id'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'nip' => $u->nip ?? '',
                'jabatan' => $u->jabatan ?? '',
                'golongan' => $u->golongan ?? '',
                'kecamatan' => $u->kecamatanAsalNama('Wonosobo'),
                'tipe' => $u->tipe ?? ($u->role === 'mitra' ? 'mitra' : 'organik'),
            ])
            ->values();

        $landasansByYear = Landasan::orderByDesc('tahun')
            ->get(['tahun', 'no_dipa', 'tgl_dipa'])
            ->mapWithKeys(fn (Landasan $l) => [
                (int) $l->tahun => [
                    'tahun' => (int) $l->tahun,
                    'no_dipa' => $l->no_dipa ?? '',
                    'tgl_dipa' => $l->tgl_dipa?->format('Y-m-d') ?? '',
                ],
            ]);

        $existingKaks = DokumenKak::with(['subKegiatan.periodeKegiatan.masterKegiatan'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get()
            ->map(function (DokumenKak $k) {
                $sub = $k->subKegiatan;
                $periode = $sub?->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $masterNama = trim((string) ($master?->nama_lengkap ?: $master?->nama ?: ''));
                $periodeNama = trim((string) ($periode?->nama_periode ?? ''));
                $kegName = trim(implode(' ', array_filter([$masterNama, $periodeNama])));
                $subNama = trim((string) ($sub?->nama ?? ''));
                return [
                    'id' => $k->id,
                    'tahun' => (int) $k->tahun,
                    'label' => trim(($kegName ?: '-') . ($subNama ? " — {$subNama}" : '')),
                    'source_keg_name' => $kegName,
                    'source_sub_name' => $subNama,
                    'judul_1' => $k->judul_1,
                    'judul_2' => $k->judul_2,
                    'judul_3' => $k->judul_3,
                    'program_kode' => $k->program_kode,
                    'program_nama' => $k->program_nama,
                    'kegiatan_kode' => $k->kegiatan_kode,
                    'kegiatan_nama' => $k->kegiatan_nama,
                    'kro_kode' => $k->kro_kode,
                    'kro_nama' => $k->kro_nama,
                    'ro_kode' => $k->ro_kode,
                    'ro_nama' => $k->ro_nama,
                    'komponen_kode' => $k->komponen_kode,
                    'komponen_nama' => $k->komponen_nama,
                    'pok_item_id' => $k->pok_item_id,
                    'latar_belakang' => $k->latar_belakang,
                    'dasar_hukum' => $k->dasar_hukum_json ?? [],
                    'tujuan_pengantar' => $k->tujuan_pengantar,
                    'tujuan_poin' => $k->tujuan_poin_json ?? [],
                    'peserta' => $k->peserta,
                    'jadwal_lokasi' => $k->jadwal_lokasi,
                    'no_dipa' => $k->no_dipa,
                    'tgl_dipa' => $k->tgl_dipa?->format('Y-m-d') ?? '',
                    'rab_rows' => $k->rab_rows_json ?? [],
                    'keluaran' => $k->keluaran,
                    'ppk_nama' => $k->ppk_nama,
                ];
            })
            ->values();

        return view('administrasi.pendukung.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'pesertaCandidates' => $pesertaCandidates,
            'landasansByYear' => $landasansByYear,
            'existingKaks' => $existingKaks,
        ]);
    }

    public function pendukungData(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);

        $query = SubKegiatan::query()
            ->select('sub_kegiatans.*')
            ->join('periode_kegiatans', 'sub_kegiatans.periode_kegiatan_id', '=', 'periode_kegiatans.id')
            ->join('master_kegiatans', 'periode_kegiatans.master_kegiatan_id', '=', 'master_kegiatans.id')
            ->with([
                'timKerja:id,nama,ketua_tim',
                'periodeKegiatan.masterKegiatan.timKerja:id,nama,ketua_tim',
                'periodeKegiatan.pokItem',
                'periodeKegiatan.subKegiatans.penugasans.user.kecamatan:id,nama',
                'periodeKegiatan.subKegiatans.penugasans.user.masterMitra:id,user_id,alamat_kecamatan',
                'penugasans.user.kecamatan:id,nama',
                'penugasans.user.masterMitra:id,user_id,alamat_kecamatan',
                'dokumenNotaDinas',
                'dokumenDaftarHadir',
                'dokumenKak',
            ])
            ->where('master_kegiatans.tahun', $tahun);

        $ketuaNipMap = [];
        foreach (User::where(fn ($q) => $q->where('tipe', 'organik')->orWhere('role', 'pegawai'))->get(['name', 'nip']) as $orgUser) {
            $norm = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $orgUser->name, 'UTF-8')) ?? '';
            if ($norm !== '' && $orgUser->nip) {
                $ketuaNipMap[$norm] = $orgUser->nip;
            }
        }

        $kepalaUser = User::where('role', 'pimpinan')
            ->orWhere('jabatan', 'like', '%Kepala BPS%')
            ->first(['id', 'name', 'nip', 'jabatan', 'kecamatan_id']);

        $landasansMap = Landasan::get(['tahun', 'no_dipa', 'tgl_dipa'])->keyBy('tahun');

        return DataTables::eloquent($query)
            ->orderColumn('nama_kegiatan', 'master_kegiatans.nama $1, periode_kegiatans.nama_periode $1, sub_kegiatans.id asc')
            ->filter(function ($q) use ($request) {
                $search = trim((string) $request->input('search.value', ''));
                if ($search !== '') {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('sub_kegiatans.nama', 'like', "%{$search}%")
                            ->orWhereHas('periodeKegiatan', fn ($pq) => $pq->where('nama_periode', 'like', "%{$search}%"))
                            ->orWhereHas('periodeKegiatan.masterKegiatan', fn ($mq) => $mq->where('nama', 'like', "%{$search}%"));
                    });
                }
            })
            ->addColumn('nama_kegiatan', fn (SubKegiatan $s) => $s->periodeKegiatan?->masterKegiatan?->nama ?? '-')
            ->addColumn('nama_tahapan', fn (SubKegiatan $s) => $s->nama)
            ->addColumn('periode_label', function (SubKegiatan $s) {
                if ($s->tgl_mulai_tahapan && $s->deadline_tahapan) {
                    return $s->tgl_mulai_tahapan->format('d M Y') . ' - ' . $s->deadline_tahapan->format('d M Y');
                }
                return $s->periodeKegiatan?->nama_periode ?? '-';
            })
            ->addColumn('fasih_info', function (SubKegiatan $s) {
                $ready = $s->penugasans->contains(fn ($p) => !empty($p->wilayah_tugas));
                return [
                    'ready' => $ready,
                    'export_url' => $ready ? route('administrasi.pendukung.fasih.export', $s) : null,
                    'wizard_url' => route('penugasan.wizard', $s),
                    'tahapan_nama' => $s->nama,
                ];
            })
            ->addColumn('nota_dinas_info', function (SubKegiatan $s) use ($ketuaNipMap, $kepalaUser) {
                $nd = $s->dokumenNotaDinas;
                $periode = $s->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $defaultKegiatan = trim(implode(' ', array_filter([
                    trim((string) ($master?->nama_lengkap ?: $master?->nama ?: '')),
                    trim((string) ($periode?->nama_periode ?? '')),
                ])));
                $defaultTahun = (int) ($master?->tahun ?? now()->year);
                $defaultKetua = $s->timKerja?->ketua_tim ?: ($master?->timKerja?->ketua_tim ?: '');
                $normKetua = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $defaultKetua, 'UTF-8')) ?? '';
                $defaultNip = $normKetua !== '' ? ($ketuaNipMap[$normKetua] ?? '') : '';

                // Kumpulkan peserta dari semua tahapan dalam periode ini
                $pesertaMap = [];
                if ($kepalaUser) {
                    $pesertaMap['kepala_' . $kepalaUser->id] = [
                        'nama' => $kepalaUser->name,
                        'kecamatan' => 'Wonosobo',
                        'keterangan' => 'Kepala BPS Kab. Wonosobo',
                        'role_group' => 'Kepala',
                    ];
                }
                foreach (($periode?->subKegiatans ?? collect()) as $subStage) {
                    $roleLabel = $subStage->kategori_sbml === 'pengawasan' ? 'PML' : 'PPL';
                    foreach ($subStage->penugasans as $t) {
                        if (!$t->user) {
                            continue;
                        }
                        $key = $t->user_id . '_' . $roleLabel;
                        if (isset($pesertaMap[$key])) {
                            continue;
                        }
                        $kec = $t->user->kecamatanAsalNama('Wonosobo');
                        $pesertaMap[$key] = [
                            'nama' => $t->user->name,
                            'kecamatan' => $kec,
                            'keterangan' => $roleLabel,
                            'role_group' => $roleLabel,
                        ];
                    }
                }
                $defaultPeserta = array_values($pesertaMap);

                $rekapCounts = [];
                foreach ($defaultPeserta as $p) {
                    $rg = $p['role_group'] ?? $p['keterangan'];
                    $rekapCounts[$rg] = ($rekapCounts[$rg] ?? 0) + 1;
                }
                $defaultRekap = [];
                foreach ($rekapCounts as $roleName => $cnt) {
                    $defaultRekap[] = ['role' => $roleName, 'jumlah' => $cnt];
                }

                $defaultMataAnggaran = '';
                if ($pok = $periode?->pokItem) {
                    $kroSuffix = $pok->kro_kode && str_contains($pok->kro_kode, '.') ? substr($pok->kro_kode, strpos($pok->kro_kode, '.') + 1) : ($pok->kro_kode ?: '-');
                    $roSuffix = $pok->ro_kode && str_contains($pok->ro_kode, '.') ? substr($pok->ro_kode, strrpos($pok->ro_kode, '.') + 1) : ($pok->ro_kode ?: '-');
                    $roRaw = trim((string) ($pok->ro_nama ?: ''));
                    if (str_contains($roRaw, ':')) {
                        [$bmaPart, $roPart] = array_map('trim', explode(':', $roRaw, 2));
                        $roTitle = mb_convert_case(mb_strtolower($roPart, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
                    } else {
                        $bmaPart = trim((string) ($pok->kro_nama ?: '-'));
                        $roTitle = $roRaw !== '' ? mb_convert_case(mb_strtolower($roRaw, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : '-';
                    }
                    $defaultMataAnggaran = implode("\n", [
                        ($pok->kegiatan_kode ?: '-') . ' : ' . ($pok->kegiatan_nama ?: '-'),
                        $kroSuffix . ' : ' . $bmaPart,
                        $roSuffix . ' : ' . $roTitle,
                        ($pok->akun_kode ?: '-') . ' : ' . ($pok->akun_nama ?: '-'),
                    ]);
                }

                $savedKegiatan = trim((string) ($nd?->kegiatan ?? ''));
                $kegiatanVal = ($savedKegiatan !== '' && !str_contains($savedKegiatan, 'Disinkronkan dari Rencana Kegiatan'))
                    ? $savedKegiatan
                    : $defaultKegiatan;
                $savedTujuan = trim((string) ($nd?->tujuan ?? ''));
                $tujuanVal = $savedTujuan !== ''
                    ? str_replace('Disinkronkan dari Rencana Kegiatan', $defaultKegiatan, $savedTujuan)
                    : ('pelaksanaan pelatihan/briefing ' . $defaultKegiatan);

                return [
                    'exists' => (bool) $nd,
                    'id' => $nd?->id,
                    'sub_kegiatan_id' => $s->id,
                    'tgl_surat' => $nd?->tgl_surat?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'kegiatan' => $kegiatanVal,
                    'tahun' => $nd?->tahun ?? $defaultTahun,
                    'tgl' => $nd?->tgl?->format('Y-m-d') ?? ($s->tgl_mulai_tahapan?->format('Y-m-d') ?? now()->format('Y-m-d')),
                    'hari' => $nd?->hari ?? '',
                    'jam_mulai' => $nd?->jam_mulai ?? '08.30',
                    'jam_selesai' => $nd?->jam_selesai ?? '16.00',
                    'tujuan' => $tujuanVal,
                    'tempat' => $nd?->tempat ?? 'Aula',
                    'pok_item_id' => $nd?->pok_item_id ?? $periode?->pok_item_id,
                    'mata_anggaran' => $nd?->mata_anggaran ?? $defaultMataAnggaran,
                    'ketuatim' => $nd?->ketuatim ?? $defaultKetua,
                    'nip' => $nd?->nip ?? $defaultNip,
                    'rekap_peserta' => is_array($nd?->rekap_peserta_json) && !empty($nd->rekap_peserta_json) ? $nd->rekap_peserta_json : $defaultRekap,
                    'peserta' => is_array($nd?->peserta_json) && !empty($nd->peserta_json) ? $nd->peserta_json : array_map(fn ($p) => [
                        'nama' => $p['nama'],
                        'kecamatan' => $p['kecamatan'],
                        'keterangan' => $p['keterangan'],
                    ], $defaultPeserta),
                    'word_url' => $nd ? route('administrasi.pendukung.nota-dinas.word', $nd) : null,
                    'pdf_url' => $nd ? route('administrasi.pendukung.nota-dinas.pdf', $nd) : null,
                    'delete_url' => $nd ? route('administrasi.pendukung.nota-dinas.destroy', $nd) : null,
                ];
            })
            ->addColumn('daftar_hadir_info', function (SubKegiatan $s) use ($kepalaUser) {
                $dh = $s->dokumenDaftarHadir;
                $periode = $s->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $defaultKegiatan = trim(implode(' ', array_filter([
                    trim((string) ($master?->nama_lengkap ?: $master?->nama ?: '')),
                    trim((string) ($periode?->nama_periode ?? '')),
                ])));

                $sourceTasks = $s->penugasans->isNotEmpty()
                    ? $s->penugasans
                    : ($periode?->subKegiatans?->flatMap->penugasans ?? collect());

                $seen = [];
                $autoRows = [];
                foreach ($sourceTasks as $t) {
                    $u = $t->user;
                    if (!$u || isset($seen[$u->id])) {
                        continue;
                    }
                    $seen[$u->id] = true;
                    $tipe = $u->tipe ?? ($u->role === 'mitra' ? 'mitra' : 'organik');
                    $roleKeg = trim((string) ($t->catatan ?: $t->role_di_kegiatan ?: ($s->kategori_sbml === 'pengawasan' ? 'PML' : 'PPL')));
                    $jabatan = trim((string) ($t->catatan ?: ($u->jabatan ?: ($tipe === 'organik' ? 'Pegawai Organik' : $roleKeg))));
                    $asal = $u->kecamatanAsalNama('Wonosobo');
                    $autoRows[] = [
                        'user_id' => $u->id,
                        'nama' => $u->name,
                        'tipe' => $tipe,
                        'jabatan' => $jabatan,
                        'role_di_kegiatan' => $roleKeg,
                        'golongan' => $u->golongan ?? '',
                        'asal' => $asal,
                        'custom' => [
                            'jabatan' => $tipe === 'organik' ? $jabatan : $roleKeg,
                            'asal' => $asal,
                        ],
                    ];
                }
                usort($autoRows, fn ($a, $b) => strcmp((string) $a['nama'], (string) $b['nama']));

                $defaultCols = [['key' => 'jabatan', 'label' => 'JABATAN']];
                $savedCols = is_array($dh?->columns_json) && !empty($dh->columns_json) ? $dh->columns_json : $defaultCols;
                $savedRows = is_array($dh?->rows_json) && !empty($dh->rows_json) ? $dh->rows_json : $autoRows;

                return [
                    'exists' => (bool) $dh,
                    'id' => $dh?->id,
                    'sub_kegiatan_id' => $s->id,
                    'kegiatan_label' => $defaultKegiatan,
                    'tanggal' => $dh?->tanggal?->format('Y-m-d') ?? ($s->tgl_mulai_tahapan?->format('Y-m-d') ?? now()->format('Y-m-d')),
                    'tempat' => $dh?->tempat ?? 'BPS Kabupaten Wonosobo',
                    'pukul' => $dh?->pukul ?? '08.30 - selesai',
                    'acara' => $dh?->acara ?? trim("{$s->nama} {$defaultKegiatan}"),
                    'columns' => $savedCols,
                    'organik_jabatan_source' => $dh?->organik_jabatan_source ?? 'jabatan',
                    'mitra_jabatan_source' => $dh?->mitra_jabatan_source ?? 'role',
                    'rows' => $savedRows,
                    'auto_rows' => $autoRows,
                    'ttd_jabatan' => $dh?->ttd_jabatan ?? "Kepala Badan Pusat Statistik\nKabupaten Wonosobo",
                    'ttd_nama' => $dh?->ttd_nama ?? ($kepalaUser?->name ?? ''),
                    'ttd_nip' => $dh?->ttd_nip ?? ($kepalaUser?->nip ?? ''),
                    'excel_url' => $dh ? route('administrasi.pendukung.daftar-hadir.excel', $dh) : null,
                    'pdf_url' => $dh ? route('administrasi.pendukung.daftar-hadir.pdf', $dh) : null,
                    'delete_url' => $dh ? route('administrasi.pendukung.daftar-hadir.destroy', $dh) : null,
                ];
            })
            ->addColumn('kak_info', function (SubKegiatan $s) use ($landasansMap, $tahun) {
                $kak = $s->dokumenKak;
                $periode = $s->periodeKegiatan;
                $master = $periode?->masterKegiatan;
                $pok = $periode?->pokItem;
                $defaultKegiatan = trim(implode(' ', array_filter([
                    trim((string) ($master?->nama_lengkap ?: $master?->nama ?: '')),
                    trim((string) ($periode?->nama_periode ?? '')),
                ])));
                $tahunKeg = (int) ($master?->tahun ?? $tahun);
                $landasanTahun = $landasansMap->get($tahunKeg);
                $jadwalStr = $this->formatJadwalRange($s->tgl_mulai_tahapan, $s->deadline_tahapan);

                $ppkUser = User::where('jabatan', 'like', '%Pejabat Pembuat Komitmen%')
                    ->orWhere('jabatan', 'like', '%PPK%')
                    ->first(['name']);

                $defaultDasarHukum = [
                    'Undang-Undang Nomor 16 Tahun 1997 tentang Statistik;',
                    'Peraturan Pemerintah RI Nomor 51 Tahun 1999 tentang Penyelenggaraan Statistik;',
                    'Peraturan Presiden RI Nomor 86 Tahun 2007 tentang Badan Pusat Statistik;',
                    'Peraturan Kepala Badan Pusat Statistik Nomor 7 Tahun 2008 tentang Organisasi dan Tata Kerja Badan Pusat Statistik;',
                ];

                $defaultTujuanPoin = [
                    "Terselenggaranya {$s->nama} {$defaultKegiatan} sesuai pedoman yang berlaku.",
                    'Tercapainya target cakupan dan ketepatan waktu pelaksanaan kegiatan.',
                    'Meningkatnya kualitas data statistik di Kabupaten Wonosobo.',
                ];

                $defaultRab = [];
                if ($pok) {
                    $vol = (float) ($s->penugasans->sum('target_volume') ?: $pok->volume ?: 1);
                    $harga = (float) ($s->honor_per_satuan ?: $pok->harga_satuan ?: 0);
                    $defaultRab[] = [
                        'akun' => $pok->akun_kode ?: '521213',
                        'akun_nama' => $pok->akun_nama ?: 'Belanja Honor Output Kegiatan',
                        'uraian' => $pok->uraian ?: "{$s->nama} {$defaultKegiatan}",
                        'volume' => $vol,
                        'satuan' => $s->satuan_volume ?: ($pok->satuan ?: 'O-K'),
                        'harga_satuan' => $harga,
                        'jumlah' => round($vol * $harga),
                    ];
                }

                $petugasCount = $s->penugasans->pluck('user_id')->unique()->count();
                $defaultPeserta = $petugasCount > 0
                    ? "Petugas {$s->nama} {$defaultKegiatan} sebanyak {$petugasCount} orang di Kabupaten Wonosobo."
                    : "Peserta {$s->nama} {$defaultKegiatan} Kabupaten Wonosobo.";

                $roRaw = trim((string) ($pok?->ro_nama ?? ''));
                $roShort = str_contains($roRaw, ':') ? trim(substr($roRaw, strpos($roRaw, ':') + 1)) : $roRaw;
                $roProper = $roShort !== '' ? mb_convert_case(mb_strtolower($roShort, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : '-';

                return [
                    'exists' => (bool) $kak,
                    'id' => $kak?->id,
                    'sub_kegiatan_id' => $s->id,
                    'tahun' => $kak?->tahun ?? $tahunKeg,
                    'kegiatan_label' => $defaultKegiatan,
                    'tahapan_nama' => $s->nama,
                    'judul_1' => $kak?->judul_1 ?? mb_strtoupper((string) $s->nama, 'UTF-8'),
                    'judul_2' => $kak?->judul_2 ?? mb_strtoupper($defaultKegiatan, 'UTF-8'),
                    'judul_3' => $kak?->judul_3 ?? 'BPS KABUPATEN WONOSOBO',
                    'program_kode' => $kak?->program_kode ?? ($pok?->program_kode ?: '054.01.GG'),
                    'program_nama' => $kak?->program_nama ?? ($pok?->program_nama ?: 'Program Penyediaan dan Pelayanan Informasi Statistik'),
                    'kegiatan_kode' => $kak?->kegiatan_kode ?? ($pok?->kegiatan_kode ?: '-'),
                    'kegiatan_nama' => $kak?->kegiatan_nama ?? ($pok?->kegiatan_nama ?: '-'),
                    'kro_kode' => $kak?->kro_kode ?? ($pok?->kro_kode ?: '-'),
                    'kro_nama' => $kak?->kro_nama ?? ($pok?->kro_nama ?: '-'),
                    'ro_kode' => $kak?->ro_kode ?? ($pok?->ro_kode ?: '-'),
                    'ro_nama' => $kak?->ro_nama ?? $roProper,
                    'komponen_kode' => $kak?->komponen_kode ?? ($pok?->komponen_kode ?: '-'),
                    'komponen_nama' => $kak?->komponen_nama ?? ($pok?->komponen_nama ?: '-'),
                    'pok_item_id' => $kak?->pok_item_id ?? $periode?->pok_item_id,
                    'latar_belakang' => $kak?->latar_belakang ?? "Badan Pusat Statistik (BPS) sebagai lembaga pemerintah yang bertugas melakukan kegiatan statistik dasar melaksanakan {$defaultKegiatan} Tahun {$tahunKeg}. Untuk kelancaran pelaksanaan tahapan {$s->nama}, disusun Kerangka Acuan Kerja (KAK) sebagai pedoman pelaksanaan.",
                    'dasar_hukum' => is_array($kak?->dasar_hukum_json) && !empty($kak->dasar_hukum_json) ? $kak->dasar_hukum_json : $defaultDasarHukum,
                    'tujuan_pengantar' => $kak?->tujuan_pengantar ?? "Tujuan dari kegiatan {$s->nama} {$defaultKegiatan} antara lain:",
                    'tujuan_poin' => is_array($kak?->tujuan_poin_json) && !empty($kak->tujuan_poin_json) ? $kak->tujuan_poin_json : $defaultTujuanPoin,
                    'peserta' => $kak?->peserta ?? $defaultPeserta,
                    'jadwal_lokasi' => $kak?->jadwal_lokasi ?? "Tanggal {$jadwalStr} di Kabupaten Wonosobo.",
                    'no_dipa' => $kak?->no_dipa ?? ($landasanTahun?->no_dipa ?: ''),
                    'tgl_dipa' => $kak?->tgl_dipa?->format('Y-m-d') ?? ($landasanTahun?->tgl_dipa?->format('Y-m-d') ?? ''),
                    'rab_rows' => is_array($kak?->rab_rows_json) && !empty($kak->rab_rows_json) ? $kak->rab_rows_json : $defaultRab,
                    'keluaran' => $kak?->keluaran ?? "Hasil yang diharapkan dari pelaksanaan {$s->nama} ini adalah terlaksananya {$defaultKegiatan} dengan baik dan tepat waktu.",
                    'tgl_kak' => $kak?->tgl_kak?->format('Y-m-d') ?? ($s->tgl_mulai_tahapan?->format('Y-m-d') ?? now()->format('Y-m-d')),
                    'ppk_nama' => $kak?->ppk_nama ?? ($ppkUser?->name ?? ''),
                    'word_url' => $kak ? route('administrasi.pendukung.kak.word', $kak) : null,
                    'pdf_url' => $kak ? route('administrasi.pendukung.kak.pdf', $kak) : null,
                    'delete_url' => $kak ? route('administrasi.pendukung.kak.destroy', $kak) : null,
                ];
            })
            ->only(['id', 'nama_kegiatan', 'nama_tahapan', 'periode_label', 'fasih_info', 'nota_dinas_info', 'daftar_hadir_info', 'kak_info'])
            ->toJson();
    }

    public function saveNotaDinas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'tgl_surat' => ['required', 'date'],
            'kegiatan' => ['required', 'string', 'max:500'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tgl' => ['required', 'date'],
            'hari' => ['nullable', 'string', 'max:30'],
            'jam_mulai' => ['required', 'string', 'max:20'],
            'jam_selesai' => ['required', 'string', 'max:20'],
            'tujuan' => ['required', 'string', 'max:500'],
            'tempat' => ['required', 'string', 'max:255'],
            'pok_item_id' => ['nullable', 'exists:pok_items,id'],
            'mata_anggaran' => ['required', 'string'],
            'ketuatim' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'rekap_peserta_json' => ['nullable', 'string'],
            'peserta_json' => ['nullable', 'string'],
        ]);

        $hariMap = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        $hari = trim((string) ($data['hari'] ?? ''));
        if ($hari === '') {
            $hari = $hariMap[Carbon::parse($data['tgl'])->dayOfWeek] ?? 'Senin';
        }

        $rekap = json_decode((string) ($data['rekap_peserta_json'] ?? '[]'), true);
        $peserta = json_decode((string) ($data['peserta_json'] ?? '[]'), true);

        DokumenNotaDinas::updateOrCreate(
            ['sub_kegiatan_id' => (int) $data['sub_kegiatan_id']],
            [
                'tgl_surat' => $data['tgl_surat'],
                'kegiatan' => $data['kegiatan'],
                'tahun' => (int) $data['tahun'],
                'hari' => $hari,
                'tgl' => $data['tgl'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'tujuan' => $data['tujuan'],
                'tempat' => $data['tempat'],
                'pok_item_id' => $data['pok_item_id'] ?: null,
                'mata_anggaran' => $data['mata_anggaran'],
                'ketuatim' => $data['ketuatim'],
                'nip' => $data['nip'] ?: '-',
                'rekap_peserta_json' => is_array($rekap) ? $rekap : [],
                'peserta_json' => is_array($peserta) ? $peserta : [],
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Nota Dinas berhasil disimpan dan siap diexport ke Word / PDF.');
    }

    public function exportNotaDinasWord(DokumenNotaDinas $dokumenNotaDinas): BinaryFileResponse
    {
        return $this->notaDinasExportService->downloadDocx($dokumenNotaDinas);
    }

    public function exportNotaDinasPdf(DokumenNotaDinas $dokumenNotaDinas): Response
    {
        $payload = $this->notaDinasExportService->buildPayload($dokumenNotaDinas);
        $html = view('administrasi.pendukung.nota_dinas_print', [
            'nd' => $dokumenNotaDinas,
            'vars' => $payload['vars'],
            'rekapRows' => $payload['rekap_rows'],
            'totalPeserta' => $payload['total_peserta'],
            'pesertaRows' => $payload['peserta_rows'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenNotaDinas->subKegiatan?->nama ?: 'NotaDinas');
        $filename = "Nota_Dinas_{$safeName}_{$dokumenNotaDinas->tahun}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function exportTemplateFasih(SubKegiatan $sub): StreamedResponse
    {
        $sub->load([
            'periodeKegiatan.masterKegiatan',
            'penugasans.user:id,name,email',
            'penugasans.pengawas:id,name,email',
        ]);

        $level = $sub->level_wilayah ?: 'kecamatan';

        // Map label wilayah -> kode wilayah sesuai level
        $codeMap = [];
        if ($level === 'sub_sls') {
            foreach (SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'id_subsls', 'subsls']) as $ss) {
                $label = "{$ss->subsls} (Kec " . ($ss->kecamatan?->nama ?? '-') . ", Desa " . ($ss->desa?->desa ?? '-') . ")";
                $codeMap[$label] = (string) $ss->id_subsls;
            }
        } elseif ($level === 'sls') {
            foreach (Sls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'id_sls', 'sls']) as $s) {
                $label = "{$s->sls} (Kec " . ($s->kecamatan?->nama ?? '-') . ", Desa " . ($s->desa?->desa ?? '-') . ")";
                $codeMap[$label] = (string) $s->id_sls;
            }
        } elseif ($level === 'desa') {
            foreach (Desa::with('kecamatan:id,nama')->get(['id', 'id_kec', 'kd_desa', 'desa']) as $d) {
                $label = "{$d->desa} (Kec " . ($d->kecamatan?->nama ?? '-') . ")";
                $codeMap[$label] = (string) $d->kd_desa;
            }
        } elseif ($level === 'kecamatan') {
            foreach (Kecamatan::get(['id', 'kode', 'nama']) as $k) {
                $codeMap["Kec. {$k->nama}"] = (string) $k->kode;
            }
        } elseif ($level === 'nks') {
            foreach (Nks::with(['kecamatan:id,kode,nama', 'desa:id,kd_desa,desa'])->get(['id', 'id_kec', 'id_desa', 'nks', 'sls']) as $n) {
                $slsText = $n->sls ? " - {$n->sls}" : '';
                $label = "NKS {$n->nks}{$slsText} (Kec " . ($n->kecamatan?->nama ?? '-') . ", Desa " . ($n->desa?->desa ?? '-') . ")";
                $codeMap[$label] = [
                    'desa_kode' => (string) ($n->desa?->kd_desa ?: $n->kecamatan?->kode ?: ''),
                    'nks' => (string) $n->nks,
                ];
            }
        }

        // Fallback pengawas dari tahapan Pengawasan pada periode yang sama (jika kolom pengawas_id kosong)
        $pengawasanByWilayah = [];
        if ($sub->periode_kegiatan_id) {
            $pmlTasks = Penugasan::with('user:id,email')
                ->whereHas('subKegiatan', fn ($q) => $q->where('periode_kegiatan_id', $sub->periode_kegiatan_id)->where('kategori_sbml', 'pengawasan'))
                ->get();
            foreach ($pmlTasks as $pt) {
                foreach ((array) $pt->wilayah_tugas as $pw) {
                    $pengawasanByWilayah[trim((string) $pw)] = $pt->user?->email ?? '';
                }
            }
        }

        $headers = match ($level) {
            'sub_sls' => ['PROVINSI', 'KABUPATEN/KOTA', 'KECAMATAN', 'DESA', 'SLS', 'SUBSLS', 'Email Pengawas', 'Email Pencacah'],
            'sls' => ['PROVINSI', 'KABUPATEN/KOTA', 'KECAMATAN', 'DESA', 'SLS', 'Email Pengawas', 'Email Pencacah'],
            'desa' => ['PROVINSI', 'KABUPATEN/KOTA', 'KECAMATAN', 'DESA', 'Email Pengawas', 'Email Pencacah'],
            'nks' => ['PROVINSI', 'KABUPATEN/KOTA', 'KECAMATAN', 'DESA', 'NKS', 'Email Pengawas', 'Email Pencacah'],
            default => ['PROVINSI', 'KABUPATEN/KOTA', 'KECAMATAN', 'Email Pengawas', 'Email Pencacah'],
        };

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Fasih');

        foreach ($headers as $cIdx => $h) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
            $sheet->setCellValue("{$colLetter}1", $h);
            $sheet->getStyle("{$colLetter}1")->getFont()->setBold(true);
            $sheet->getStyle("{$colLetter}1")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFE2E8F0');
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $rowNum = 2;
        foreach ($sub->penugasans as $p) {
            $emailPencacah = $p->user?->email ?? '';
            $emailPengawasDefault = $p->pengawas?->email ?? '';

            foreach ((array) $p->wilayah_tugas as $wLabel) {
                $wLabel = trim((string) $wLabel);
                if ($wLabel === '') {
                    continue;
                }

                $emailPengawas = $emailPengawasDefault ?: ($pengawasanByWilayah[$wLabel] ?? '');
                $rawCode = $codeMap[$wLabel] ?? '';

                if ($level === 'nks' && is_array($rawCode)) {
                    $kd = $rawCode['desa_kode'];
                    $cells = [
                        substr($kd, 0, 2),
                        substr($kd, 2, 2),
                        substr($kd, 4, 3),
                        substr($kd, 7, 3),
                        $rawCode['nks'],
                        $emailPengawas,
                        $emailPencacah,
                    ];
                } else {
                    $code = is_string($rawCode) ? $rawCode : '';
                    $cells = match ($level) {
                        'sub_sls' => [substr($code, 0, 2), substr($code, 2, 2), substr($code, 4, 3), substr($code, 7, 3), substr($code, 10, 4), substr($code, 14, 2), $emailPengawas, $emailPencacah],
                        'sls' => [substr($code, 0, 2), substr($code, 2, 2), substr($code, 4, 3), substr($code, 7, 3), substr($code, 10, 4), $emailPengawas, $emailPencacah],
                        'desa' => [substr($code, 0, 2), substr($code, 2, 2), substr($code, 4, 3), substr($code, 7, 3), $emailPengawas, $emailPencacah],
                        default => [substr($code, 0, 2), substr($code, 2, 2), substr($code, 4, 3), $emailPengawas, $emailPencacah],
                    };
                }

                foreach ($cells as $cIdx => $val) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", (string) $val, DataType::TYPE_STRING);
                }
                $rowNum++;
            }
        }

        $safeNama = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $sub->periodeKegiatan?->masterKegiatan?->nama ?: 'Fasih');
        $safeTahapan = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $sub->nama ?: 'Tahapan');
        $filename = "Template_Fasih_{$safeNama}_{$safeTahapan}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildDispensasiOfficersList(SubKegiatan $sub): array
    {
        $sub->loadMissing('penugasans.user.kecamatan');
        $seen = [];
        $list = [];
        foreach ($sub->penugasans as $tugas) {
            $user = $tugas->user;
            if (!$user || isset($seen[$user->id])) {
                continue;
            }
            $seen[$user->id] = true;
            $kec = $user->tipe === 'organik'
                ? 'Wonosobo'
                : ($user->kecamatan?->nama ?: ($tugas->kecamatan?->nama ?: '-'));
            $list[] = [
                'user_id' => $user->id,
                'nama' => $user->name,
                'role' => $tugas->role_di_kegiatan ?: ($sub->kategori_sbml === 'pengawasan' ? 'PML' : 'PPL'),
                'kecamatan' => $kec,
                'unit_kerja' => '',
                'alamat' => '',
                'is_filled' => false,
                'filled_via' => null,
                'filled_at' => null,
            ];
        }
        usort($list, fn ($a, $b) => strcmp((string) $a['nama'], (string) $b['nama']));
        return $list;
    }

    public function generateNoDispensasi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'tanggal_surat' => ['required', 'date'],
            'perihal' => ['required', 'string', 'max:1000'],
            'kode_arsip' => ['nullable', 'string', 'max:50'],
        ]);

        $tgl = Carbon::parse($data['tanggal_surat'])->format('Y-m-d');
        $tahun = Carbon::parse($data['tanggal_surat'])->year;
        $kodeArsip = trim((string) ($data['kode_arsip'] ?: 'VS.330'));

        $noSuratCtrl = app(NoSuratController::class);
        $noSuratCtrl->ensureDefaultSettings();

        $setting = NoSuratSetting::where('jenis', NoSurat::JENIS_SURAT_KELUAR)->first();
        $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
        $instansi = $setting?->kode_instansi ?? '33070';

        $parsedDate = Carbon::parse($tgl);
        $seq = $noSuratCtrl->resolveNextSequence(NoSurat::JENIS_SURAT_KELUAR, $parsedDate, $quota, false);

        if ($seq['error']) {
            return response()->json(['ok' => false, 'message' => $seq['error']], 422);
        }
        if ($seq['is_full'] || !$seq['next_urut']) {
            $tglLabel = $parsedDate->format('d/m/Y');
            return response()->json([
                'ok' => false,
                'message' => "Kuota nomor surat keluar untuk tanggal {$tglLabel} sudah penuh ({$seq['used']}/{$quota}).",
            ], 422);
        }

        $nomorLengkap = $noSuratCtrl->formatNomorLengkap(
            NoSurat::JENIS_SURAT_KELUAR,
            (int) $seq['next_urut'],
            $tahun,
            $instansi,
            $kodeArsip,
            ''
        );

        return response()->json([
            'ok' => true,
            'no_surat' => $nomorLengkap,
            'tgl_surat' => $tgl,
            'kode_arsip' => $kodeArsip,
        ]);
    }

    public function saveDispensasi(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'no_surat' => ['nullable', 'string', 'max:255'],
            'kode_arsip' => ['nullable', 'string', 'max:50'],
            'tgl_surat' => ['required', 'date'],
            'lampiran' => ['nullable', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:500'],
            'tujuan_kegiatan' => ['required', 'string', 'max:2000'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            'tempat' => ['required', 'string', 'max:500'],
            'synced_sub_kegiatan_id' => ['nullable', 'integer'],
            'rows_json' => ['nullable'],
        ], [
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $sub = SubKegiatan::with(['timKerja', 'periodeKegiatan.masterKegiatan.timKerja'])->findOrFail($data['sub_kegiatan_id']);
        $kepalaUser = User::where('role', 'pimpinan')->orWhere('jabatan', 'like', '%Kepala BPS%')->first(['name', 'nip']);

        $rawRows = $request->input('rows_json');
        if (is_string($rawRows)) {
            $decoded = json_decode($rawRows, true);
            $rows = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawRows)) {
            $rows = $rawRows;
        } else {
            $rows = $this->buildDispensasiOfficersList($sub);
        }

        $cleanRows = collect($rows)->map(function ($r) {
            $unit = trim((string) ($r['unit_kerja'] ?? ''));
            $alamat = trim((string) ($r['alamat'] ?? ''));
            $isFilled = !empty($r['is_filled']) || ($unit !== '' && $alamat !== '');
            return [
                'user_id' => (int) ($r['user_id'] ?? 0),
                'nama' => trim((string) ($r['nama'] ?? '-')),
                'role' => trim((string) ($r['role'] ?? 'Petugas')),
                'kecamatan' => trim((string) ($r['kecamatan'] ?? '-')),
                'unit_kerja' => $unit,
                'alamat' => $alamat,
                'is_filled' => $isFilled,
                'filled_via' => $isFilled ? ($r['filled_via'] ?? 'manual') : null,
                'filled_at' => $isFilled ? ($r['filled_at'] ?? now()->toDateTimeString()) : null,
            ];
        })->values()->all();

        $existing = DokumenDispensasi::where('sub_kegiatan_id', $sub->id)->first();
        $shareToken = $existing?->share_token ?: Str::random(32);

        $doc = DB::transaction(function () use ($sub, $data, $kepalaUser, $cleanRows, $shareToken, $existing) {
            $saved = DokumenDispensasi::updateOrCreate(
                ['sub_kegiatan_id' => $sub->id],
                [
                    'share_token' => $shareToken,
                    'no_surat' => trim((string) ($data['no_surat'] ?? '')),
                    'tgl_surat' => $data['tgl_surat'],
                    'lampiran' => trim((string) ($data['lampiran'] ?? '')) ?: '-',
                    'perihal' => trim((string) $data['perihal']),
                    'tujuan_kegiatan' => trim((string) $data['tujuan_kegiatan']),
                    'tgl_mulai' => $data['tgl_mulai'],
                    'tgl_selesai' => $data['tgl_selesai'],
                    'tempat' => trim((string) $data['tempat']),
                    'kepala_nama' => $existing?->kepala_nama ?: ($kepalaUser?->name ?? ''),
                    'kepala_nip' => $existing?->kepala_nip ?: ($kepalaUser?->nip ?? ''),
                    'synced_sub_kegiatan_id' => $data['synced_sub_kegiatan_id'] ?? null,
                    'rows_json' => $cleanRows,
                    'created_by' => $existing?->created_by ?? Auth::id(),
                ]
            );

            $noSuratVal = trim((string) ($data['no_surat'] ?? ''));
            if ($noSuratVal !== '') {
                $noSuratCtrl = app(NoSuratController::class);
                $noSuratCtrl->ensureDefaultSettings();
                $parsedDate = Carbon::parse($data['tgl_surat']);
                $tahun = $parsedDate->year;
                $existsNo = NoSurat::where('jenis', NoSurat::JENIS_SURAT_KELUAR)
                    ->where('tahun', $tahun)
                    ->where('nomor_lengkap', $noSuratVal)
                    ->first();

                if (!$existsNo) {
                    $setting = NoSuratSetting::where('jenis', NoSurat::JENIS_SURAT_KELUAR)->first();
                    $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
                    $seq = $noSuratCtrl->resolveNextSequence(NoSurat::JENIS_SURAT_KELUAR, $parsedDate, $quota, false);

                    $kodeArsip = trim((string) ($data['kode_arsip'] ?? ''));
                    if ($kodeArsip === '' && preg_match('/^\s*[A-Z]-\d+\/[^\/]+\/([^\/]+)\/\d{4}/i', $noSuratVal, $m)) {
                        $kodeArsip = trim($m[1]);
                    }
                    $timId = $sub->tim_kerja_id ?? $sub->periodeKegiatan?->masterKegiatan?->tim_kerja_id;

                    NoSurat::create([
                        'jenis' => NoSurat::JENIS_SURAT_KELUAR,
                        'tahun' => $tahun,
                        'tanggal_surat' => $parsedDate->format('Y-m-d'),
                        'nomor_urut' => (int) ($seq['next_urut'] ?: 1),
                        'sub_urut' => 0,
                        'nomor_lengkap' => $noSuratVal,
                        'kode_arsip' => $kodeArsip ?: 'VS.330',
                        'tujuan_penerima' => 'Unit Kerja Petugas (Dispensasi)',
                        'perihal' => trim((string) $data['perihal']),
                        'user_id' => Auth::id(),
                        'tim_kerja_id' => $timId,
                        'sub_kegiatan_id' => $sub->id,
                    ]);
                }
            }

            return $saved;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Data Surat Dispensasi berhasil disimpan & link share siap digunakan.',
                'id' => $doc->id,
                'share_url' => route('dispensasi.public.form', $doc->share_token),
                'word_url' => route('administrasi.surat.dispensasi.word', $doc),
                'pdf_url' => route('administrasi.surat.dispensasi.pdf', $doc),
                'rows' => $doc->rows_json,
            ]);
        }

        return back()->with('success', 'Surat Dispensasi berhasil disimpan.');
    }

    public function exportDispensasiWord(Request $request, DokumenDispensasi $dokumenDispensasi): BinaryFileResponse
    {
        $onlyUserId = $request->filled('user_id') ? $request->integer('user_id') : null;
        return $this->dispensasiExportService->downloadDocx($dokumenDispensasi, $onlyUserId);
    }

    public function exportDispensasiPdf(Request $request, DokumenDispensasi $dokumenDispensasi): Response
    {
        $onlyUserId = $request->filled('user_id') ? $request->integer('user_id') : null;
        $payload = $this->dispensasiExportService->buildPayload($dokumenDispensasi, $onlyUserId);

        if (empty($payload['officers'])) {
            abort(422, 'Belum ada petugas yang mengisi Unit Kerja dan Alamat untuk dicetak.');
        }

        $html = view('administrasi.surat.dispensasi_print', [
            'doc' => $dokumenDispensasi,
            'vars' => $payload['vars'],
            'officers' => $payload['officers'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeSub = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenDispensasi->subKegiatan?->nama ?: 'Dispensasi');
        $filename = ($onlyUserId && count($payload['officers']) === 1)
            ? 'Surat_Dispensasi_' . preg_replace('/[^a-zA-Z0-9_-]+/', '_', $payload['officers'][0]['nama']) . '.pdf'
            : "Surat_Dispensasi_{$safeSub}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function publicDispensasiForm(string $token): View
    {
        $doc = DokumenDispensasi::where('share_token', $token)
            ->with(['subKegiatan.periodeKegiatan.masterKegiatan'])
            ->firstOrFail();

        $tglMulai = $doc->tgl_mulai ? Carbon::parse($doc->tgl_mulai) : null;
        $tglSelesai = $doc->tgl_selesai ? Carbon::parse($doc->tgl_selesai) : $tglMulai;
        $hariTanggal = $tglMulai
            ? $this->dispensasiExportService->formatHariTanggalRange($tglMulai, $tglSelesai ?? $tglMulai)
            : '-';

        $officers = is_array($doc->rows_json) ? $doc->rows_json : [];
        if (empty($officers) && $doc->subKegiatan) {
            $officers = $this->buildDispensasiOfficersList($doc->subKegiatan);
        }

        return view('administrasi.surat.dispensasi_public', [
            'doc' => $doc,
            'hariTanggal' => $hariTanggal,
            'officers' => $officers,
        ]);
    }

    public function publicDispensasiSubmit(Request $request, string $token): RedirectResponse
    {
        $doc = DokumenDispensasi::where('share_token', $token)->firstOrFail();

        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'unit_kerja' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Silakan pilih nama petugas terlebih dahulu.',
            'unit_kerja.required' => 'Unit kerja wajib diisi.',
            'alamat.required' => 'Alamat unit kerja wajib diisi.',
        ]);

        $rows = is_array($doc->rows_json) ? $doc->rows_json : [];
        $found = false;
        $selectedName = '';

        foreach ($rows as $idx => $row) {
            if ((int) ($row['user_id'] ?? 0) === (int) $data['user_id']) {
                $rows[$idx]['unit_kerja'] = trim($data['unit_kerja']);
                $rows[$idx]['alamat'] = trim($data['alamat']);
                $rows[$idx]['is_filled'] = true;
                $rows[$idx]['filled_via'] = 'link';
                $rows[$idx]['filled_at'] = now()->toDateTimeString();
                $selectedName = (string) ($row['nama'] ?? 'Petugas');
                $found = true;
                break;
            }
        }

        if (!$found) {
            return back()->withInput()->with('error', 'Nama petugas tidak ditemukan dalam daftar alokasi kegiatan ini.');
        }

        $doc->update(['rows_json' => array_values($rows)]);

        return back()->with('success', "Data dispensasi untuk {$selectedName} berhasil disimpan. Terima kasih!");
    }

    public function destroySk(DokumenSk $dokumenSk): JsonResponse
    {
        if ($dokumenSk->no_sk) {
            NoSurat::where('jenis', NoSurat::JENIS_SK)
                ->where('nomor_lengkap', $dokumenSk->no_sk)
                ->update(['is_unused' => true]);
        }
        $dokumenSk->delete();
        return response()->json(['ok' => true, 'message' => 'Dokumen SK berhasil dihapus.']);
    }

    public function destroySp3(DokumenSp3 $dokumenSp3): JsonResponse
    {
        $dokumenSp3->delete();
        return response()->json(['ok' => true, 'message' => 'Dokumen SP3 berhasil dihapus.']);
    }

    public function destroyPemberitahuanDesa(DokumenPemberitahuanDesa $dokumenPemberitahuanDesa): JsonResponse
    {
        if ($dokumenPemberitahuanDesa->no_surat) {
            NoSurat::where('jenis', NoSurat::JENIS_SURAT_KELUAR)
                ->where('nomor_lengkap', $dokumenPemberitahuanDesa->no_surat)
                ->update(['is_unused' => true]);
        }
        $dokumenPemberitahuanDesa->delete();
        return response()->json(['ok' => true, 'message' => 'Surat Pemberitahuan Desa berhasil dihapus.']);
    }

    public function destroyDispensasi(DokumenDispensasi $dokumenDispensasi): JsonResponse
    {
        if ($dokumenDispensasi->no_surat) {
            NoSurat::where('jenis', NoSurat::JENIS_SURAT_KELUAR)
                ->where('nomor_lengkap', $dokumenDispensasi->no_surat)
                ->update(['is_unused' => true]);
        }
        $dokumenDispensasi->delete();
        return response()->json(['ok' => true, 'message' => 'Surat Dispensasi berhasil dihapus.']);
    }

    public function destroyNotaDinas(DokumenNotaDinas $dokumenNotaDinas): JsonResponse
    {
        $dokumenNotaDinas->delete();
        return response()->json(['ok' => true, 'message' => 'Dokumen Nota Dinas berhasil dihapus.']);
    }

    public function saveDaftarHadir(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'tanggal' => ['required', 'date'],
            'tempat' => ['required', 'string', 'max:255'],
            'pukul' => ['required', 'string', 'max:100'],
            'acara' => ['required', 'string', 'max:1000'],
            'organik_jabatan_source' => ['required', 'in:jabatan,role,golongan,organik'],
            'mitra_jabatan_source' => ['required', 'in:role,mitra,jabatan'],
            'columns_json' => ['required', 'string'],
            'rows_json' => ['required', 'string'],
            'ttd_jabatan' => ['required', 'string', 'max:255'],
            'ttd_nama' => ['required', 'string', 'max:255'],
            'ttd_nip' => ['nullable', 'string', 'max:50'],
        ]);

        $columns = json_decode($data['columns_json'], true);
        if (!is_array($columns) || empty($columns)) {
            $columns = [['key' => 'jabatan', 'label' => 'JABATAN']];
        }
        $cleanColumns = collect($columns)->map(function ($c, $idx) {
            $label = trim((string) ($c['label'] ?? 'KETERANGAN'));
            $key = trim((string) ($c['key'] ?? ''));
            if ($key === '') {
                $key = 'col_' . ($idx + 1);
            }
            return ['key' => $key, 'label' => $label ?: 'KETERANGAN'];
        })->values()->all();

        $rows = json_decode($data['rows_json'], true);
        $cleanRows = is_array($rows) ? array_values($rows) : [];

        DokumenDaftarHadir::updateOrCreate(
            ['sub_kegiatan_id' => $data['sub_kegiatan_id']],
            [
                'tanggal' => $data['tanggal'],
                'tempat' => trim($data['tempat']),
                'pukul' => trim($data['pukul']),
                'acara' => trim($data['acara']),
                'columns_json' => $cleanColumns,
                'organik_jabatan_source' => $data['organik_jabatan_source'],
                'mitra_jabatan_source' => $data['mitra_jabatan_source'],
                'rows_json' => $cleanRows,
                'ttd_jabatan' => trim($data['ttd_jabatan']),
                'ttd_nama' => trim($data['ttd_nama']),
                'ttd_nip' => trim((string) ($data['ttd_nip'] ?? '')),
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Daftar Hadir berhasil disimpan.');
    }

    public function exportDaftarHadirExcel(DokumenDaftarHadir $dokumenDaftarHadir): StreamedResponse
    {
        return $this->daftarHadirExportService->downloadExcel($dokumenDaftarHadir);
    }

    public function exportDaftarHadirPdf(DokumenDaftarHadir $dokumenDaftarHadir): Response
    {
        $payload = $this->daftarHadirExportService->buildPayload($dokumenDaftarHadir);
        $html = view('administrasi.pendukung.daftar_hadir_print', [
            'doc' => $dokumenDaftarHadir,
            'vars' => $payload['vars'],
            'columns' => $payload['columns'],
            'rows' => $payload['rows'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenDaftarHadir->subKegiatan?->nama ?: 'Daftar_Hadir');
        $filename = "Daftar_Hadir_{$safeName}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function destroyDaftarHadir(DokumenDaftarHadir $dokumenDaftarHadir): JsonResponse
    {
        $dokumenDaftarHadir->delete();
        return response()->json(['ok' => true, 'message' => 'Daftar Hadir berhasil dihapus.']);
    }

    public function saveKak(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatans,id'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'judul_1' => ['required', 'string', 'max:255'],
            'judul_2' => ['required', 'string', 'max:255'],
            'judul_3' => ['required', 'string', 'max:255'],
            'program_kode' => ['nullable', 'string', 'max:100'],
            'program_nama' => ['nullable', 'string', 'max:500'],
            'kegiatan_kode' => ['nullable', 'string', 'max:100'],
            'kegiatan_nama' => ['nullable', 'string', 'max:500'],
            'kro_kode' => ['nullable', 'string', 'max:100'],
            'kro_nama' => ['nullable', 'string', 'max:500'],
            'ro_kode' => ['nullable', 'string', 'max:100'],
            'ro_nama' => ['nullable', 'string', 'max:500'],
            'komponen_kode' => ['nullable', 'string', 'max:100'],
            'komponen_nama' => ['nullable', 'string', 'max:500'],
            'pok_item_id' => ['nullable', 'integer'],
            'latar_belakang' => ['required', 'string'],
            'dasar_hukum_json' => ['required', 'string'],
            'tujuan_pengantar' => ['required', 'string'],
            'tujuan_poin_json' => ['required', 'string'],
            'peserta' => ['required', 'string'],
            'jadwal_lokasi' => ['required', 'string'],
            'no_dipa' => ['nullable', 'string', 'max:255'],
            'tgl_dipa' => ['nullable', 'date'],
            'rab_rows_json' => ['required', 'string'],
            'keluaran' => ['required', 'string'],
            'tgl_kak' => ['required', 'date'],
            'ppk_nama' => ['required', 'string', 'max:255'],
        ]);

        $dasarHukum = json_decode($data['dasar_hukum_json'], true);
        $tujuanPoin = json_decode($data['tujuan_poin_json'], true);
        $rabRows = json_decode($data['rab_rows_json'], true);

        DokumenKak::updateOrCreate(
            ['sub_kegiatan_id' => $data['sub_kegiatan_id']],
            [
                'tahun' => $data['tahun'],
                'judul_1' => trim($data['judul_1']),
                'judul_2' => trim($data['judul_2']),
                'judul_3' => trim($data['judul_3']),
                'program_kode' => trim((string) ($data['program_kode'] ?? '')),
                'program_nama' => trim((string) ($data['program_nama'] ?? '')),
                'kegiatan_kode' => trim((string) ($data['kegiatan_kode'] ?? '')),
                'kegiatan_nama' => trim((string) ($data['kegiatan_nama'] ?? '')),
                'kro_kode' => trim((string) ($data['kro_kode'] ?? '')),
                'kro_nama' => trim((string) ($data['kro_nama'] ?? '')),
                'ro_kode' => trim((string) ($data['ro_kode'] ?? '')),
                'ro_nama' => trim((string) ($data['ro_nama'] ?? '')),
                'komponen_kode' => trim((string) ($data['komponen_kode'] ?? '')),
                'komponen_nama' => trim((string) ($data['komponen_nama'] ?? '')),
                'pok_item_id' => $data['pok_item_id'] ?? null,
                'latar_belakang' => trim($data['latar_belakang']),
                'dasar_hukum_json' => is_array($dasarHukum) ? array_values($dasarHukum) : [],
                'tujuan_pengantar' => trim($data['tujuan_pengantar']),
                'tujuan_poin_json' => is_array($tujuanPoin) ? array_values($tujuanPoin) : [],
                'peserta' => trim($data['peserta']),
                'jadwal_lokasi' => trim($data['jadwal_lokasi']),
                'no_dipa' => trim((string) ($data['no_dipa'] ?? '')),
                'tgl_dipa' => $data['tgl_dipa'] ?? null,
                'rab_rows_json' => is_array($rabRows) ? array_values($rabRows) : [],
                'keluaran' => trim($data['keluaran']),
                'tgl_kak' => $data['tgl_kak'],
                'ppk_nama' => trim($data['ppk_nama']),
                'created_by' => Auth::id(),
            ]
        );

        return back()->with('success', 'Dokumen KAK berhasil disimpan.');
    }

    public function exportKakWord(DokumenKak $dokumenKak): BinaryFileResponse
    {
        return $this->kakExportService->downloadDocx($dokumenKak);
    }

    public function exportKakPdf(DokumenKak $dokumenKak): Response
    {
        $payload = $this->kakExportService->buildPayload($dokumenKak);
        $html = view('administrasi.pendukung.kak_print', [
            'doc' => $dokumenKak,
            'vars' => $payload['vars'],
            'dasar_hukum' => $payload['dasar_hukum'],
            'tujuan_poin' => $payload['tujuan_poin'],
            'rab_rows' => $payload['rab_rows'],
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $dokumenKak->subKegiatan?->nama ?: 'KAK');
        $filename = "KAK_{$safeName}_{$dokumenKak->tahun}.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function destroyKak(DokumenKak $dokumenKak): JsonResponse
    {
        $dokumenKak->delete();
        return response()->json(['ok' => true, 'message' => 'Dokumen KAK berhasil dihapus.']);
    }
}
