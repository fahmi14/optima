<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\DokumenNotaDinas;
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
use App\Services\NotaDinasExportService;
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
        private readonly Sp3ExportService $sp3ExportService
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

        return view('administrasi.surat.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'landasan' => $landasan,
            'prevLandasan' => $prevLandasan,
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
                'dokumenSk',
                'dokumenSp3',
                'penugasans.user',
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
                    return $s->tgl_mulai_tahapan->format('d M Y') . ' – ' . $s->deadline_tahapan->format('d M Y');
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
                ];
            })
            ->only(['id', 'nama_kegiatan', 'nama_tahapan', 'jenis_tahapan', 'periode_label', 'sk_info', 'sp3_info'])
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
            ->get(['id', 'name', 'tipe', 'kecamatan_id'])
            ->map(fn (User $u) => [
                'nama' => $u->name,
                'kecamatan' => $u->kecamatanAsalNama('Wonosobo'),
                'tipe' => $u->tipe ?? ($u->role === 'mitra' ? 'mitra' : 'organik'),
            ])
            ->values();

        return view('administrasi.pendukung.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'pesertaCandidates' => $pesertaCandidates,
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
                'penugasans:id,sub_kegiatan_id,wilayah_tugas',
                'dokumenNotaDinas',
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
            ->first(['id', 'name', 'kecamatan_id']);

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
                    return $s->tgl_mulai_tahapan->format('d M Y') . ' – ' . $s->deadline_tahapan->format('d M Y');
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
                ];
            })
            ->only(['id', 'nama_kegiatan', 'nama_tahapan', 'periode_label', 'fasih_info', 'nota_dinas_info'])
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
}
