<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MasterKegiatan;
use App\Models\Nks;
use App\Models\Penugasan;
use App\Models\PeriodeKegiatan;
use App\Models\PokItem;
use App\Models\PokVersion;
use App\Models\RencanaKegiatan;
use App\Models\Sls;
use App\Models\SubKegiatan;
use App\Models\SubSls;
use App\Models\TimKerja;
use App\Models\User;
use App\Services\RencanaSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InputSatuPintuController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        $rencanaQuery = RencanaKegiatan::query()
            ->with(['timKerja:id,nama', 'masterKegiatan:id,nama,nama_lengkap,tahun,tim_kerja_id'])
            ->orderByDesc('tahun')
            ->orderByDesc('id');

        if (!$isAdmin) {
            $timIds = $user->allTimKerjaIds();
            if (!empty($timIds)) {
                $rencanaQuery->whereIn('tim_kerja_id', $timIds);
            } else {
                $rencanaQuery->where('created_by', $user->id);
            }
        }

        $rencanas = $rencanaQuery->get();
        $timKerjas = TimKerja::orderBy('nama')->get();
        $users = User::query()
            ->select('id', 'name', 'tipe', 'nip')
            ->orderBy('name')
            ->get();

        $latestPokVersion = PokVersion::query()->orderByDesc('tahun')->orderByDesc('tanggal_revisi')->first();

        return view('input-satu-pintu.index', [
            'rencanas' => $rencanas,
            'timKerjas' => $timKerjas,
            'users' => $users,
            'latestPokVersion' => $latestPokVersion,
        ]);
    }

    public function storeOrSyncRencana(Request $request, RencanaSyncService $syncService): JsonResponse
    {
        if ($request->filled('rencana_id')) {
            $rencana = RencanaKegiatan::findOrFail((int) $request->input('rencana_id'));
        } else {
            $data = $request->validate([
                'nama_kegiatan' => ['required', 'string', 'max:255'],
                'nama_lengkap' => ['nullable', 'string', 'max:255'],
                'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
                'bulan_mulai' => ['required', 'integer', 'min:1', 'max:12'],
                'bulan_selesai' => ['required', 'integer', 'min:1', 'max:12', 'gte:bulan_mulai'],
                'tim_kerja_id' => ['required', 'exists:tim_kerjas,id'],
            ]);

            $rencana = RencanaKegiatan::create([
                'nama_kegiatan' => trim($data['nama_kegiatan']),
                'nama_lengkap' => trim((string) ($data['nama_lengkap'] ?? '')) ?: null,
                'tahun' => (int) $data['tahun'],
                'bulan_mulai' => (int) $data['bulan_mulai'],
                'bulan_selesai' => (int) $data['bulan_selesai'],
                'tim_kerja_id' => (int) $data['tim_kerja_id'],
                'created_by' => Auth::id(),
            ]);
        }

        $syncResult = $syncService->syncRencanaToKegiatan($rencana);
        $master = $syncResult['master']->load('timKerja:id,nama');
        $periodes = $master->periodes()->orderBy('id')->get();

        return response()->json([
            'ok' => true,
            'synced_now' => $syncResult['master_created'],
            'rencana' => $rencana->fresh(),
            'master' => $master,
            'periodes' => $periodes,
        ]);
    }

    public function updateMaster(Request $request, MasterKegiatan $master): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nama_lengkap' => ['nullable', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tim_kerja_id' => ['required', 'exists:tim_kerjas,id'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ]);

        $master->update($data);

        RencanaKegiatan::where('master_kegiatan_id', $master->id)->update([
            'nama_kegiatan' => $data['nama'],
            'nama_lengkap' => $data['nama_lengkap'] ?? null,
            'tahun' => $data['tahun'],
            'tim_kerja_id' => $data['tim_kerja_id'],
        ]);

        return response()->json([
            'ok' => true,
            'master' => $master->fresh('timKerja:id,nama'),
            'periodes' => $master->periodes()->orderBy('id')->get(),
        ]);
    }

    public function getPeriodeDetails(PeriodeKegiatan $periode): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'periode' => $periode,
            'sub_kegiatans' => $periode->subKegiatans()->orderBy('urutan')->orderBy('id')->get(),
            'honor_pok_items' => $this->loadPokItemsByIds($periode->honor_pok_item_ids ?? ($periode->pok_item_id ? [$periode->pok_item_id] : [])),
            'translok_pok_items' => $this->loadPokItemsByIds($periode->translok_pok_item_ids ?? ($periode->pok_transport_item_id ? [$periode->pok_transport_item_id] : [])),
        ]);
    }

    public function storeOrUpdatePeriode(Request $request, MasterKegiatan $master): JsonResponse
    {
        $data = $request->validate([
            'periode_id' => ['nullable', 'integer', 'exists:periode_kegiatans,id'],
            'nama_periode' => ['required', 'string', 'max:255'],
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_selesai' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'honor_pok_item_ids' => ['nullable', 'array'],
            'honor_pok_item_ids.*' => ['integer', 'exists:pok_items,id'],
            'translok_pok_item_ids' => ['nullable', 'array'],
            'translok_pok_item_ids.*' => ['integer', 'exists:pok_items,id'],
        ]);

        $honorIds = array_values(array_unique(array_map('intval', $data['honor_pok_item_ids'] ?? [])));
        $translokIds = array_values(array_unique(array_map('intval', $data['translok_pok_item_ids'] ?? [])));

        $paguHonor = !empty($honorIds) ? (float) PokItem::whereIn('id', $honorIds)->sum('jumlah') : 0.0;
        $paguTransport = !empty($translokIds) ? (float) PokItem::whereIn('id', $translokIds)->sum('jumlah') : 0.0;

        $payload = [
            'nama_periode' => trim($data['nama_periode']),
            'tgl_mulai' => $data['tgl_mulai'] ?? null,
            'tgl_selesai' => $data['tgl_selesai'] ?? null,
            'pagu_honor' => $paguHonor,
            'pagu_transport' => $paguTransport,
            'honor_pok_item_ids' => $honorIds,
            'translok_pok_item_ids' => $translokIds,
            'pok_item_id' => $honorIds[0] ?? null,
            'pok_transport_item_id' => $translokIds[0] ?? null,
        ];

        if (!empty($data['periode_id'])) {
            $periode = PeriodeKegiatan::where('master_kegiatan_id', $master->id)
                ->findOrFail((int) $data['periode_id']);
            $periode->update($payload);
        } else {
            $periode = $master->periodes()->create($payload);
        }

        return response()->json([
            'ok' => true,
            'periode' => $periode->fresh(),
            'sub_kegiatans' => $periode->subKegiatans()->orderBy('urutan')->orderBy('id')->get(),
            'honor_pok_items' => $this->loadPokItemsByIds($honorIds),
            'translok_pok_items' => $this->loadPokItemsByIds($translokIds),
        ]);
    }

    public function storeSubKegiatan(Request $request, PeriodeKegiatan $periode): JsonResponse
    {
        $data = $request->validate([
            'sub_id' => ['nullable', 'integer', 'exists:sub_kegiatans,id'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_tahapan' => ['required', 'in:Persiapan,Pelaksanaan,Monev,Pengolahan,Diseminasi'],
            'kategori_sbml' => ['required', 'in:pendataan,pengawasan,pengolahan'],
            'level_wilayah' => ['required', 'in:kecamatan,desa,sls,sub_sls,nks'],
            'tgl_mulai_tahapan' => ['nullable', 'date'],
            'deadline_tahapan' => ['nullable', 'date', 'after_or_equal:tgl_mulai_tahapan'],
            'estimasi_jam_per_satuan' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $payload = [
            'tim_kerja_id' => $periode->masterKegiatan?->tim_kerja_id,
            'nama' => trim($data['nama']),
            'jenis_tahapan' => $data['jenis_tahapan'],
            'kategori_sbml' => $data['kategori_sbml'],
            'level_wilayah' => $data['level_wilayah'],
            'tgl_mulai_tahapan' => $data['tgl_mulai_tahapan'] ?? null,
            'deadline_tahapan' => $data['deadline_tahapan'] ?? null,
            'estimasi_jam_per_satuan' => $data['estimasi_jam_per_satuan'] ?? 1.0,
        ];

        if (!empty($data['sub_id'])) {
            $sub = SubKegiatan::where('periode_kegiatan_id', $periode->id)
                ->findOrFail((int) $data['sub_id']);
            $sub->update($payload);
        } else {
            $payload['urutan'] = $periode->subKegiatans()->count() + 1;
            $payload['honor_per_satuan'] = 0;
            $sub = $periode->subKegiatans()->create($payload);
        }

        return response()->json([
            'ok' => true,
            'sub' => $sub->fresh(),
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Petugas_Wilayah');

        $headers = ['A1' => 'nama_petugas', 'B1' => 'nama_pengawas', 'C1' => 'id_wilayah'];
        foreach ($headers as $coord => $title) {
            $cell = $sheet->getCell($coord);
            $cell->setValue($title);
            $cell->getStyle()->getFont()->setBold(true);
        }

        $samples = [
            ['Budi Santoso', 'Siti Aminah', '3307010'],
            ['Ani Wijaya', 'Siti Aminah', '3307020, 3307030'],
        ];
        $cols = ['A', 'B', 'C'];
        foreach ($samples as $rIdx => $row) {
            foreach ($row as $cIdx => $val) {
                $sheet->getCell($cols[$cIdx] . ($rIdx + 2))
                    ->setValueExplicit((string) $val, DataType::TYPE_STRING);
            }
        }

        foreach (['A' => 28, 'B' => 28, 'C' => 26] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template_input_1_pintu.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function parseSpreadsheet(Request $request): JsonResponse
    {
        $request->validate([
            'level_wilayah' => ['required', 'in:kecamatan,desa,sls,sub_sls,nks'],
            'file' => ['nullable', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'pasted_text' => ['nullable', 'string'],
            'rows' => ['nullable', 'array'],
        ]);

        $rawRows = [];

        if ($request->filled('rows')) {
            foreach ($request->input('rows', []) as $r) {
                $rawRows[] = [
                    trim((string) ($r['raw_petugas'] ?? '')),
                    trim((string) ($r['raw_pengawas'] ?? '')),
                    trim((string) ($r['raw_id_wilayah'] ?? '')),
                ];
            }
        } elseif ($request->hasFile('file')) {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $arr = $sheet->toArray(null, true, true, false);
            foreach ($arr as $idx => $r) {
                $c0 = trim((string) ($r[0] ?? ''));
                $c1 = trim((string) ($r[1] ?? ''));
                $c2 = trim((string) ($r[2] ?? ''));
                if ($idx === 0 && str_contains(strtolower($c0), 'nama_petugas')) {
                    continue;
                }
                if ($c0 === '' && $c1 === '' && $c2 === '') {
                    continue;
                }
                $rawRows[] = [$c0, $c1, $c2];
            }
        } elseif ($request->filled('pasted_text')) {
            $lines = preg_split('/\r\n|\r|\n/', trim((string) $request->input('pasted_text')));
            foreach ($lines as $idx => $line) {
                if (trim($line) === '') {
                    continue;
                }
                $cols = explode("\t", $line);
                $c0 = trim((string) ($cols[0] ?? ''));
                $c1 = trim((string) ($cols[1] ?? ''));
                $c2 = trim((string) ($cols[2] ?? ''));
                if ($idx === 0 && str_contains(strtolower($c0), 'nama_petugas')) {
                    continue;
                }
                $rawRows[] = [$c0, $c1, $c2];
            }
        } else {
            return response()->json(['ok' => false, 'message' => 'Upload file Excel atau tempel data spreadsheet terlebih dahulu.'], 422);
        }

        $users = User::with(['kecamatan:id,nama', 'masterMitra:id,user_id,alamat_kecamatan,alamat_desa'])
            ->select('id', 'name', 'tipe', 'email', 'kecamatan_id')
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $kec = $u->masterMitra?->alamat_kecamatan ?: ($u->kecamatan?->nama ?? '-');
                $desa = $u->masterMitra?->alamat_desa ?: '';
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'tipe' => $u->tipe ?: 'organik',
                    'email' => $u->email ?: '-',
                    'domisili' => trim($kec . ($desa ? ", {$desa}" : '')),
                    'norm' => $this->normalizeNameForMatch($u->name),
                ];
            })
            ->values()
            ->all();

        $level = (string) $request->input('level_wilayah');
        $wilayahLookup = $this->buildWilayahCodeLookup($level);

        $parsed = [];
        $allInvalidTokens = [];
        foreach ($rawRows as $i => [$namaPetugas, $namaPengawas, $rawWilayah]) {
            if (in_array(mb_strtolower(trim($namaPengawas)), ['null', '-', 'tanpa pengawas', 'tidak ada'], true)) {
                $namaPengawas = '';
            }
            $pplCheck = $this->matchUserWithSuggestions($namaPetugas, $users, true);
            $pmlCheck = $this->matchUserWithSuggestions($namaPengawas, $users, false);

            $kodeTokens = array_values(array_filter(array_map('trim', preg_split('/[;,]+/', $rawWilayah))));
            $wilayahLabels = [];
            $invalidCodes = [];
            $kecamatanId = null;

            foreach ($kodeTokens as $tok) {
                $digits = preg_replace('/\D/', '', $tok);
                $match = $wilayahLookup[$digits] ?? $wilayahLookup[mb_strtolower($tok)] ?? null;
                if ($match) {
                    $wilayahLabels[] = $match['label'];
                    if ($kecamatanId === null && !empty($match['kecamatan_id'])) {
                        $kecamatanId = (int) $match['kecamatan_id'];
                    }
                } else {
                    $invalidCodes[] = $tok;
                    $allInvalidTokens[] = $tok;
                }
            }

            $parsed[] = [
                'row_no' => $i + 1,
                'raw_petugas' => $namaPetugas,
                'user_id' => $pplCheck['selected']['id'] ?? null,
                'user_name' => $pplCheck['selected']['name'] ?? $namaPetugas,
                'user_tipe' => $pplCheck['selected']['tipe'] ?? '',
                'pendata_check' => $pplCheck,
                'raw_pengawas' => $namaPengawas,
                'pengawas_id' => $pmlCheck['selected']['id'] ?? null,
                'pengawas_name' => $pmlCheck['selected']['name'] ?? $namaPengawas,
                'pengawas_check' => $pmlCheck,
                'raw_id_wilayah' => $rawWilayah,
                'kecamatan_id' => $kecamatanId,
                'wilayah_tugas' => array_values(array_unique($wilayahLabels)),
                'invalid_wilayah' => $invalidCodes,
                'target_volume' => 1,
            ];
        }

        $mismatch = !empty($allInvalidTokens) ? $this->detectBetterWilayahLevel($level, $allInvalidTokens) : null;

        return response()->json([
            'ok' => true,
            'rows' => $parsed,
            'level_mismatch' => $mismatch,
        ]);
    }

    private function detectBetterWilayahLevel(string $currentLevel, array $invalidTokens): ?array
    {
        $labels = [
            'kecamatan' => 'Kecamatan (7 digit)',
            'desa' => 'Desa/Kelurahan (10 digit)',
            'sls' => 'SLS (14 digit)',
            'sub_sls' => 'Sub-SLS (16 digit)',
            'nks' => 'NKS',
        ];

        $bestLevel = null;
        $bestCount = 0;

        foreach (array_keys($labels) as $candLevel) {
            if ($candLevel === $currentLevel) {
                continue;
            }
            $lookup = $this->buildWilayahCodeLookup($candLevel);
            $matched = 0;
            foreach ($invalidTokens as $tok) {
                $digits = preg_replace('/\D/', '', $tok);
                if (isset($lookup[$digits]) || isset($lookup[mb_strtolower($tok)])) {
                    $matched++;
                }
            }
            if ($matched > $bestCount) {
                $bestCount = $matched;
                $bestLevel = $candLevel;
            }
        }

        if ($bestLevel === null || $bestCount === 0) {
            return null;
        }

        return [
            'current_level' => $currentLevel,
            'current_label' => $labels[$currentLevel] ?? $currentLevel,
            'detected_level' => $bestLevel,
            'detected_label' => $labels[$bestLevel] ?? $bestLevel,
            'matched_count' => $bestCount,
        ];
    }

    public function storeFinal(Request $request, SubKegiatan $sub): JsonResponse
    {
        $data = $request->validate([
            'ppl_komponen' => ['required', 'in:honor,translok,keduanya,tanpa'],
            'ppl_pok_honor_id' => ['nullable', 'integer', 'exists:pok_items,id'],
            'ppl_pok_translok_id' => ['nullable', 'integer', 'exists:pok_items,id'],
            'ppl_satuan' => ['required', 'string', 'max:50'],
            'ppl_honor_satuan' => ['required', 'numeric', 'min:0'],
            'ppl_rows' => ['required', 'array', 'min:1'],
            'ppl_rows.*.user_id' => ['required', 'integer', 'exists:users,id'],
            'ppl_rows.*.pengawas_id' => ['nullable', 'integer', 'exists:users,id'],
            'ppl_rows.*.kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'ppl_rows.*.wilayah_tugas' => ['nullable', 'array'],
            'ppl_rows.*.target_volume' => ['required', 'integer', 'min:1'],

            'pml_komponen' => ['nullable', 'in:honor,translok,keduanya,tanpa'],
            'pml_pok_honor_id' => ['nullable', 'integer', 'exists:pok_items,id'],
            'pml_pok_translok_id' => ['nullable', 'integer', 'exists:pok_items,id'],
            'pml_satuan' => ['nullable', 'string', 'max:50'],
            'pml_honor_satuan' => ['nullable', 'numeric', 'min:0'],
            'pml_rows' => ['nullable', 'array'],
            'pml_rows.*.user_id' => ['required_with:pml_rows', 'integer', 'exists:users,id'],
            'pml_rows.*.target_volume' => ['required_with:pml_rows', 'integer', 'min:1'],
            'pml_rows.*.wilayah_tugas' => ['nullable', 'array'],
            'pml_rows.*.kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
        ]);

        $pplRows = $data['ppl_rows'];
        $pmlRows = $data['pml_rows'] ?? [];
        $adaPengawas = !empty($pmlRows);

        DB::transaction(function () use ($sub, $data, $pplRows, $pmlRows, $adaPengawas) {
            $pplHonorSatuan = in_array($data['ppl_komponen'], ['honor', 'keduanya'], true)
                ? (float) $data['ppl_honor_satuan']
                : 0.0;

            $sub->update([
                'ada_pengawas' => $adaPengawas,
                'pok_item_id' => in_array($data['ppl_komponen'], ['honor', 'keduanya'], true) ? ($data['ppl_pok_honor_id'] ?? null) : null,
                'pok_transport_item_id' => in_array($data['ppl_komponen'], ['translok', 'keduanya'], true) ? ($data['ppl_pok_translok_id'] ?? null) : null,
                'honor_per_satuan' => $pplHonorSatuan,
            ]);

            $jamPerSatuan = (float) ($sub->estimasi_jam_per_satuan ?: 1.0);
            $allUserIds = [];

            foreach ($pplRows as $idx => $row) {
                $vol = (int) $row['target_volume'];
                $jamTotal = round($vol * $jamPerSatuan, 2);
                $honorTotal = round($vol * $pplHonorSatuan, 2);
                $allUserIds[] = (int) $row['user_id'];
                if (!empty($row['pengawas_id'])) {
                    $allUserIds[] = (int) $row['pengawas_id'];
                }

                Penugasan::create([
                    'sub_kegiatan_id' => $sub->id,
                    'user_id' => (int) $row['user_id'],
                    'pengawas_id' => $adaPengawas ? ($row['pengawas_id'] ?? null) : null,
                    'kecamatan_id' => $row['kecamatan_id'] ?? null,
                    'level_wilayah' => $sub->level_wilayah ?? 'kecamatan',
                    'wilayah_tugas' => array_values(array_filter((array) ($row['wilayah_tugas'] ?? []))),
                    'target_volume' => $vol,
                    'satuan_volume' => $data['ppl_satuan'],
                    'bobot_poin' => (int) round($jamTotal),
                    'estimasi_jam_total' => $jamTotal,
                    'honor_satuan' => $pplHonorSatuan,
                    'honor_total' => $honorTotal,
                    'deadline_tugas' => $sub->deadline_tahapan,
                    'status' => 'Belum Mulai',
                    'urutan' => $idx + 1,
                ]);
            }

            if ($adaPengawas) {
                $pmlKomp = $data['pml_komponen'] ?? 'tanpa';
                $pmlHonorSatuan = in_array($pmlKomp, ['honor', 'keduanya'], true)
                    ? (float) ($data['pml_honor_satuan'] ?? 0)
                    : 0.0;
                $pmlSatuan = $data['pml_satuan'] ?: $data['ppl_satuan'];

                $pengawasanSub = SubKegiatan::updateOrCreate(
                    [
                        'periode_kegiatan_id' => $sub->periode_kegiatan_id,
                        'nama' => 'Pengawasan - ' . $sub->nama,
                    ],
                    [
                        'tim_kerja_id' => $sub->tim_kerja_id,
                        'jenis_tahapan' => $sub->jenis_tahapan,
                        'kategori_sbml' => 'pengawasan',
                        'level_wilayah' => $sub->level_wilayah ?? 'kecamatan',
                        'ada_pengawas' => false,
                        'tgl_mulai_tahapan' => $sub->tgl_mulai_tahapan,
                        'deadline_tahapan' => $sub->deadline_tahapan,
                        'urutan' => ($sub->urutan ?? 1) + 1,
                        'estimasi_jam_per_satuan' => $jamPerSatuan,
                        'honor_per_satuan' => $pmlHonorSatuan,
                        'pok_item_id' => in_array($pmlKomp, ['honor', 'keduanya'], true) ? ($data['pml_pok_honor_id'] ?? null) : null,
                        'pok_transport_item_id' => in_array($pmlKomp, ['translok', 'keduanya'], true) ? ($data['pml_pok_translok_id'] ?? null) : null,
                    ]
                );

                foreach ($pmlRows as $pIdx => $pml) {
                    $pVol = (int) $pml['target_volume'];
                    $pJamTotal = round($pVol * $jamPerSatuan, 2);
                    $pHonorTotal = round($pVol * $pmlHonorSatuan, 2);
                    $allUserIds[] = (int) $pml['user_id'];

                    Penugasan::create([
                        'sub_kegiatan_id' => $pengawasanSub->id,
                        'user_id' => (int) $pml['user_id'],
                        'kecamatan_id' => $pml['kecamatan_id'] ?? null,
                        'level_wilayah' => $sub->level_wilayah ?? 'kecamatan',
                        'wilayah_tugas' => array_values(array_filter((array) ($pml['wilayah_tugas'] ?? []))),
                        'target_volume' => $pVol,
                        'satuan_volume' => $pmlSatuan,
                        'bobot_poin' => (int) round($pJamTotal),
                        'estimasi_jam_total' => $pJamTotal,
                        'honor_satuan' => $pmlHonorSatuan,
                        'honor_total' => $pHonorTotal,
                        'deadline_tugas' => $sub->deadline_tahapan,
                        'status' => 'Belum Mulai',
                        'urutan' => $pIdx + 1,
                    ]);
                }
            }

            // Sinkronkan petugas ke RencanaKegiatan terkait jika ada
            $masterId = $sub->periodeKegiatan?->master_kegiatan_id;
            if ($masterId) {
                $rencana = RencanaKegiatan::where('master_kegiatan_id', $masterId)->first();
                if ($rencana) {
                    $rencana->users()->syncWithoutDetaching(array_values(array_unique($allUserIds)));
                }
            }
        });

        return response()->json([
            'ok' => true,
            'message' => 'Seluruh penugasan PPL dan PML berhasil disimpan ke database.',
            'redirect_url' => route('kegiatan.periode.show', $sub->periode_kegiatan_id),
        ]);
    }

    private function loadPokItemsByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($cleanIds)) {
            return [];
        }

        return PokItem::query()
            ->whereIn('id', $cleanIds)
            ->get(['id', 'ro_kode', 'ro_nama', 'uraian', 'akun_kode', 'komponen_kode', 'volume', 'satuan', 'harga_satuan', 'jumlah'])
            ->toArray();
    }

    public function searchUsers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $query = User::with(['kecamatan:id,nama', 'masterMitra:id,user_id,alamat_kecamatan,alamat_desa'])
            ->select('id', 'name', 'tipe', 'email', 'nip', 'sobat_id', 'kecamatan_id')
            ->orderBy('name');

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('nip', 'like', "%{$q}%")
                    ->orWhere('sobat_id', 'like', "%{$q}%")
                    ->orWhereHas('kecamatan', fn ($kq) => $kq->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('masterMitra', function ($mq) use ($q) {
                        $mq->where('alamat_kecamatan', 'like', "%{$q}%")
                            ->orWhere('alamat_desa', 'like', "%{$q}%");
                    });
            });
        }

        $users = $query->limit(30)->get()->map(function (User $u) {
            $kec = $u->masterMitra?->alamat_kecamatan ?: ($u->kecamatan?->nama ?? '-');
            $desa = $u->masterMitra?->alamat_desa ?: '';
            return [
                'id' => $u->id,
                'name' => $u->name,
                'tipe' => $u->tipe ?: 'organik',
                'email' => $u->email ?: '-',
                'domisili' => trim($kec . ($desa ? ", {$desa}" : '')),
            ];
        });

        return response()->json(['ok' => true, 'users' => $users]);
    }

    private function normalizeNameForMatch(string $name): string
    {
        $clean = mb_strtolower(trim($name), 'UTF-8');
        $clean = preg_replace('/[.,\'"]+/', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;
        return trim($clean);
    }

    private function matchUserWithSuggestions(string $inputName, array $users, bool $required): array
    {
        if ($inputName === '' || in_array(mb_strtolower(trim($inputName)), ['null', '-', 'tanpa pengawas', 'tidak ada'], true)) {
            return [
                'status' => $required ? 'empty_error' : 'empty',
                'selected' => null,
                'candidates' => [],
                'message' => $required ? 'Nama petugas wajib diisi.' : 'Tidak ada pengawas',
            ];
        }

        $normInput = $this->normalizeNameForMatch($inputName);
        $exactMatches = [];
        $highMatches = [];

        foreach ($users as $u) {
            if ($u['norm'] === $normInput) {
                $uCopy = $u;
                $uCopy['similarity'] = 100.0;
                $exactMatches[] = $uCopy;
                continue;
            }
            similar_text($normInput, $u['norm'], $percent);
            if ($percent > 95.0) {
                $uCopy = $u;
                $uCopy['similarity'] = round($percent, 1);
                $highMatches[] = $uCopy;
            }
        }

        $pool = !empty($exactMatches) ? $exactMatches : $highMatches;
        usort($pool, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);

        if (count($pool) === 1) {
            return [
                'status' => 'matched',
                'selected' => $pool[0],
                'candidates' => $pool,
                'message' => "Cocok ({$pool[0]['similarity']}%)",
            ];
        }

        if (count($pool) > 1) {
            return [
                'status' => 'ambiguous',
                'selected' => null,
                'candidates' => $pool,
                'message' => count($pool) . ' kandidat mirip (>95%), klik pilih',
            ];
        }

        $suggestions = [];
        foreach ($users as $u) {
            similar_text($normInput, $u['norm'], $percent);
            if ($percent >= 65.0 || str_contains($u['norm'], $normInput) || str_contains($normInput, $u['norm'])) {
                $uCopy = $u;
                $uCopy['similarity'] = str_contains($u['norm'], $normInput) ? max(round($percent, 1), 85.0) : round($percent, 1);
                $suggestions[] = $uCopy;
            }
        }
        usort($suggestions, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);
        $suggestions = array_slice($suggestions, 0, 10);

        return [
            'status' => 'not_found',
            'selected' => null,
            'candidates' => $suggestions,
            'message' => !empty($suggestions) ? count($suggestions) . ' saran nama mirip' : 'Tidak ditemukan',
        ];
    }

    private function buildWilayahCodeLookup(string $level): array
    {
        $map = [];
        if ($level === 'kecamatan') {
            foreach (Kecamatan::query()->get(['id', 'kode', 'nama']) as $k) {
                $entry = ['label' => "Kec. {$k->nama}", 'kecamatan_id' => $k->id];
                $map[preg_replace('/\D/', '', (string) $k->kode)] = $entry;
                $map[mb_strtolower("kec. {$k->nama}")] = $entry;
                $map[mb_strtolower($k->nama)] = $entry;
            }
        } elseif ($level === 'desa') {
            foreach (Desa::with('kecamatan:id,nama')->get(['id', 'id_kec', 'kd_desa', 'desa']) as $d) {
                $kecNama = $d->kecamatan?->nama ?? '-';
                $entry = ['label' => "{$d->desa} (Kec {$kecNama})", 'kecamatan_id' => $d->id_kec];
                $map[preg_replace('/\D/', '', (string) $d->kd_desa)] = $entry;
                $map[mb_strtolower($d->desa)] = $entry;
            }
        } elseif ($level === 'sls') {
            foreach (Sls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'id_sls', 'sls']) as $s) {
                $kecNama = $s->kecamatan?->nama ?? '-';
                $desaNama = $s->desa?->desa ?? '-';
                $entry = ['label' => "{$s->sls} (Kec {$kecNama}, Desa {$desaNama})", 'kecamatan_id' => $s->id_kec];
                $map[preg_replace('/\D/', '', (string) $s->id_sls)] = $entry;
            }
        } elseif ($level === 'sub_sls') {
            foreach (SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'id_subsls', 'subsls']) as $ss) {
                $kecNama = $ss->kecamatan?->nama ?? '-';
                $desaNama = $ss->desa?->desa ?? '-';
                $entry = ['label' => "{$ss->subsls} (Kec {$kecNama}, Desa {$desaNama})", 'kecamatan_id' => $ss->id_kec];
                $map[preg_replace('/\D/', '', (string) $ss->id_subsls)] = $entry;
            }
        } elseif ($level === 'nks') {
            foreach (Nks::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'nks', 'sls']) as $n) {
                $kecNama = $n->kecamatan?->nama ?? '-';
                $desaNama = $n->desa?->desa ?? '-';
                $slsText = $n->sls ? " - {$n->sls}" : '';
                $entry = ['label' => "NKS {$n->nks}{$slsText} (Kec {$kecNama}, Desa {$desaNama})", 'kecamatan_id' => $n->id_kec];
                $map[preg_replace('/\D/', '', (string) $n->nks)] = $entry;
            }
        }

        return $map;
    }
}
