<?php

namespace App\Http\Controllers;

use App\Models\AlokasiKepka;
use App\Models\MasterKegiatan;
use App\Models\RencanaKegiatan;
use App\Models\TimKerja;
use App\Models\User;
use App\Services\RencanaSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class RencanaKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $defaultYear = max(2027, (int) now()->year);
        $tahun = (int) $request->input('tahun', $defaultYear);
        $tipe = $request->input('tipe', 'all');
        if (! in_array($tipe, ['all', 'organik', 'mitra'], true)) {
            $tipe = 'all';
        }
        $bulanInput = $request->input('bulan');
        $bulan = ($bulanInput !== null && $bulanInput !== '') ? (int) $bulanInput : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $timInput = $request->input('tim_kerja_id');
        $timKerjaId = ($timInput !== null && $timInput !== '') ? (int) $timInput : null;
        if ($timKerjaId !== null && $timKerjaId <= 0) {
            $timKerjaId = null;
        }

        $availableYears = collect([2027, max(2028, now()->year + 1)])
            ->merge(RencanaKegiatan::query()->distinct()->pluck('tahun'))
            ->merge(AlokasiKepka::query()->distinct()->pluck('tahun'))
            ->map(fn ($y) => (int) $y)
            ->filter(fn ($y) => $y >= 2027)
            ->unique()
            ->sortDesc()
            ->values();

        // Urutkan berdasarkan Tim Kerja terlebih dahulu, lalu kronologis bulan Januari ke Desember
        $rencanasQuery = RencanaKegiatan::query()
            ->leftJoin('tim_kerjas', 'rencana_kegiatans.tim_kerja_id', '=', 'tim_kerjas.id')
            ->select('rencana_kegiatans.*')
            ->withCount('users')
            ->with('timKerja:id,nama');
        $this->applyRencanaFilters($rencanasQuery, $tahun, $bulan, $timKerjaId, 'rencana_kegiatans.');

        $rencanas = $rencanasQuery
            ->orderByRaw('CASE WHEN tim_kerjas.nama IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tim_kerjas.nama')
            ->orderBy('rencana_kegiatans.bulan_mulai')
            ->orderBy('rencana_kegiatans.bulan_selesai')
            ->orderBy('rencana_kegiatans.id')
            ->get();

        $matchingRencanaIds = $rencanas->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Hitung total petugas yang sudah teralokasi (query agregat langsung tanpa whereHas)
        $totalPetugasCount = empty($matchingRencanaIds)
            ? 0
            : $this->buildAllocatedPetugasQuery($tahun, $tipe, $bulan, $timKerjaId, $matchingRencanaIds)->count();
        $editableRencanaIds = $rencanas
            ->filter(fn (RencanaKegiatan $r) => $this->canManageRencana($r))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $cloneableRencanas = RencanaKegiatan::query()
            ->leftJoin('tim_kerjas', 'rencana_kegiatans.tim_kerja_id', '=', 'tim_kerjas.id')
            ->select('rencana_kegiatans.*')
            ->withCount('users')
            ->with('timKerja:id,nama')
            ->orderByDesc('rencana_kegiatans.tahun')
            ->orderByRaw('CASE WHEN tim_kerjas.nama IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tim_kerjas.nama')
            ->orderBy('rencana_kegiatans.bulan_mulai')
            ->orderBy('rencana_kegiatans.id')
            ->get()
            ->filter(fn (RencanaKegiatan $r) => $this->canManageRencana($r))
            ->map(fn (RencanaKegiatan $r) => [
                'id' => (int) $r->id,
                'nama_kegiatan' => $r->nama_kegiatan,
                'tahun' => (int) $r->tahun,
                'periode_label' => $r->periode_label,
                'tim_kerja' => $r->timKerja?->nama ?? 'Lintas Tim',
                'users_count' => (int) $r->users_count,
            ])
            ->values()
            ->all();

        $cloneTargetYears = collect(range(2027, max(2029, now()->year + 3)))
            ->merge($availableYears)
            ->map(fn ($y) => (int) $y)
            ->filter(fn ($y) => $y >= 2027)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $timKerjas = TimKerja::query()->orderBy('nama')->get(['id', 'nama']);

        return view('rencana-kegiatan.index', [
            'tahun' => $tahun,
            'tipe' => $tipe,
            'bulan' => $bulan,
            'timKerjaId' => $timKerjaId,
            'timKerjas' => $timKerjas,
            'availableYears' => $availableYears,
            'rencanas' => $rencanas,
            'totalPetugasCount' => $totalPetugasCount,
            'editableRencanaIds' => $editableRencanaIds,
            'cloneableRencanas' => $cloneableRencanas,
            'cloneTargetYears' => $cloneTargetYears,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', max(2027, (int) now()->year));
        $tipe = $request->input('tipe', 'all');
        if (! in_array($tipe, ['all', 'organik', 'mitra'], true)) {
            $tipe = 'all';
        }
        $bulanInput = $request->input('bulan');
        $bulan = ($bulanInput !== null && $bulanInput !== '') ? (int) $bulanInput : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $timInput = $request->input('tim_kerja_id');
        $timKerjaId = ($timInput !== null && $timInput !== '') ? (int) $timInput : null;
        if ($timKerjaId !== null && $timKerjaId <= 0) {
            $timKerjaId = null;
        }

        $matchingRencanaIds = $this->applyRencanaFilters(RencanaKegiatan::query(), $tahun, $bulan, $timKerjaId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($matchingRencanaIds)) {
            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        $aggSub = DB::table('rencana_kegiatan_user')
            ->selectRaw('user_id, COUNT(DISTINCT rencana_kegiatan_id) as total_kegiatan, GROUP_CONCAT(DISTINCT rencana_kegiatan_id) as involved_csv')
            ->whereIn('rencana_kegiatan_id', $matchingRencanaIds)
            ->groupBy('user_id');

        $query = DB::table('users')
            ->joinSub($aggSub, 'rku_agg', fn ($join) => $join->on('users.id', '=', 'rku_agg.user_id'))
            ->leftJoin('tim_kerjas', 'users.tim_kerja_id', '=', 'tim_kerjas.id')
            ->leftJoin('master_mitras', 'users.id', '=', 'master_mitras.user_id')
            ->select([
                'users.id',
                'users.name',
                'users.tipe',
                'users.nip',
                'tim_kerjas.nama as tim_nama',
                'master_mitras.sobat_id',
                'rku_agg.total_kegiatan',
                'rku_agg.involved_csv',
            ]);

        if ($tipe === 'organik') {
            $query->where('users.tipe', 'organik');
        } elseif ($tipe === 'mitra') {
            $query->where('users.tipe', 'mitra');
        }

        return DataTables::query($query)
            ->escapeColumns([])
            ->filter(function ($q) use ($request) {
                $search = trim((string) $request->input('search.value', ''));
                if ($search !== '') {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('users.name', 'like', "%{$search}%")
                            ->orWhere('users.nip', 'like', "%{$search}%")
                            ->orWhere('master_mitras.sobat_id', 'like', "%{$search}%")
                            ->orWhere('tim_kerjas.nama', 'like', "%{$search}%");
                    });
                }
            })
            ->orderColumn('name', 'users.name $1')
            ->orderColumn('total_kegiatan', 'rku_agg.total_kegiatan $1')
            ->editColumn('name', fn ($row) => $this->properPersonName((string) $row->name))
            ->addColumn('sub_label', function ($row) {
                if ($row->tipe === 'organik') {
                    return $row->tim_nama ?: 'Organik BPS';
                }

                return 'SOBAT: ' . ($row->sobat_id ?: '-');
            })
            ->addColumn('involved_ids', function ($row) {
                if (empty($row->involved_csv)) {
                    return [];
                }

                return array_values(array_unique(array_map('intval', explode(',', (string) $row->involved_csv))));
            })
            ->only(['id', 'name', 'tipe', 'sub_label', 'total_kegiatan', 'involved_ids'])
            ->toJson();
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $tahun = (int) $request->input('tahun', max(2027, (int) now()->year));
        $tipe = $request->input('tipe', 'all');
        if (! in_array($tipe, ['all', 'organik', 'mitra'], true)) {
            $tipe = 'all';
        }
        $bulanInput = $request->input('bulan');
        $bulan = ($bulanInput !== null && $bulanInput !== '') ? (int) $bulanInput : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $timInput = $request->input('tim_kerja_id');
        $timKerjaId = ($timInput !== null && $timInput !== '') ? (int) $timInput : null;
        if ($timKerjaId !== null && $timKerjaId <= 0) {
            $timKerjaId = null;
        }

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $rencanasQuery = RencanaKegiatan::query()
            ->leftJoin('tim_kerjas', 'rencana_kegiatans.tim_kerja_id', '=', 'tim_kerjas.id')
            ->select('rencana_kegiatans.*')
            ->withCount('users')
            ->with('timKerja:id,nama');
        $this->applyRencanaFilters($rencanasQuery, $tahun, $bulan, $timKerjaId, 'rencana_kegiatans.');

        $rencanas = $rencanasQuery
            ->orderByRaw('CASE WHEN tim_kerjas.nama IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tim_kerjas.nama')
            ->orderBy('rencana_kegiatans.bulan_mulai')
            ->orderBy('rencana_kegiatans.bulan_selesai')
            ->orderBy('rencana_kegiatans.id')
            ->get();

        $users = $this->buildAllocatedPetugasQuery($tahun, $tipe, $bulan, $timKerjaId)
            ->select(['users.id', 'users.name', 'users.email', 'users.tipe', 'users.nip', 'users.tim_kerja_id'])
            ->with([
                'timKerja:id,nama',
                'masterMitra:id,user_id,sobat_id,email',
                'rencanaKegiatans' => function ($q) use ($tahun, $bulan, $timKerjaId) {
                    $this->applyRencanaFilters($q, $tahun, $bulan, $timKerjaId, 'rencana_kegiatans.');
                    $q->select('rencana_kegiatans.id');
                },
            ])
            ->withCount([
                'rencanaKegiatans as total_kegiatan' => fn ($q) => $this->applyRencanaFilters($q, $tahun, $bulan, $timKerjaId, 'rencana_kegiatans.'),
            ])
            ->orderBy('users.name')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rencana Kegiatan ' . $tahun);

        $totalCols = 3 + $rencanas->count();
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

        // Baris 1-3 Header persis seperti tabel matriks di menu Rencana Kegiatan
        $sheet->setCellValue('A1', 'Email');
        $sheet->mergeCells('A1:A3');
        $sheet->setCellValue('B1', 'Petugas');
        $sheet->mergeCells('B1:B3');
        $sheet->setCellValue('C1', 'Total Kegiatan');
        $sheet->mergeCells('C1:C3');

        // Merge Tim Kerja pada baris 1
        $timGroups = [];
        foreach ($rencanas as $rencana) {
            $timLabel = $rencana->timKerja?->nama ?? 'Lintas Tim';
            $lastIdx = count($timGroups) - 1;
            if ($lastIdx >= 0 && $timGroups[$lastIdx]['label'] === $timLabel) {
                $timGroups[$lastIdx]['count']++;
            } else {
                $timGroups[] = ['label' => $timLabel, 'count' => 1];
            }
        }

        $colCursor = 4;
        foreach ($timGroups as $tg) {
            $startCol = Coordinate::stringFromColumnIndex($colCursor);
            $endCol = Coordinate::stringFromColumnIndex($colCursor + $tg['count'] - 1);
            $sheet->setCellValue("{$startCol}1", $tg['label']);
            if ($tg['count'] > 1) {
                $sheet->mergeCells("{$startCol}1:{$endCol}1");
            }
            $colCursor += $tg['count'];
        }

        // Baris 2: Bulan & Baris 3: Nama Kegiatan
        foreach ($rencanas as $idx => $rencana) {
            $colLetter = Coordinate::stringFromColumnIndex(4 + $idx);
            $bMulai = $bulanNames[$rencana->bulan_mulai] ?? $rencana->bulan_mulai;
            $bSelesai = $bulanNames[$rencana->bulan_selesai] ?? $rencana->bulan_selesai;
            $bulanHeader = $rencana->bulan_mulai === $rencana->bulan_selesai ? $bMulai : "{$bMulai} – {$bSelesai}";

            $sheet->setCellValue("{$colLetter}2", $bulanHeader);
            $sheet->setCellValue("{$colLetter}3", $rencana->nama_kegiatan);
        }

        // Body rows
        $rowNum = 4;
        $colTotals = array_fill(0, $rencanas->count(), 0);

        foreach ($users as $user) {
            $subLabel = $user->tipe === 'organik'
                ? ($user->timKerja?->nama ?? 'Organik BPS')
                : ('SOBAT: ' . ($user->masterMitra?->sobat_id ?? '-'));
            $involvedSet = $user->rencanaKegiatans->pluck('id')->map(fn ($id) => (int) $id)->flip();
            $email = $user->email ?: ($user->masterMitra?->email ?? '-');

            $sheet->setCellValue("A{$rowNum}", $email);
            $sheet->setCellValue("B{$rowNum}", $this->properPersonName((string) $user->name) . " ({$subLabel})");
            $sheet->setCellValue("C{$rowNum}", (int) $user->total_kegiatan);

            foreach ($rencanas as $idx => $rencana) {
                $colLetter = Coordinate::stringFromColumnIndex(4 + $idx);
                if (isset($involvedSet[(int) $rencana->id])) {
                    $sheet->setCellValue("{$colLetter}{$rowNum}", '✓');
                    $colTotals[$idx]++;
                }
            }
            $rowNum++;
        }

        // Footer Total Petugas
        $sheet->setCellValue("A{$rowNum}", '');
        $sheet->setCellValue("B{$rowNum}", 'Total Petugas');
        $sheet->setCellValue("C{$rowNum}", $users->count());
        foreach ($rencanas as $idx => $rencana) {
            $colLetter = Coordinate::stringFromColumnIndex(4 + $idx);
            $sheet->setCellValue("{$colLetter}{$rowNum}", $colTotals[$idx]);
        }

        // Styling
        $sheet->getStyle("A1:{$lastColLetter}3")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle('A1:C3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
        if ($totalCols > 3) {
            $sheet->getStyle("D1:{$lastColLetter}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFEEF2FF');
            $sheet->getStyle("D2:{$lastColLetter}2")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF0F9FF');
            $sheet->getStyle("D3:{$lastColLetter}3")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF8FAFC');
        }

        if ($rowNum > 4) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("C4:{$lastColLetter}{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("A{$rowNum}:{$lastColLetter}{$rowNum}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['ARGB' => 'FFF1F5F9']],
        ]);
        $sheet->getStyle("C{$rowNum}:{$lastColLetter}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle("A1:{$lastColLetter}{$rowNum}")->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setARGB('FFE2E8F0');

        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(36);
        $sheet->getColumnDimension('C')->setWidth(15);
        for ($c = 4; $c <= $totalCols; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth(20);
        }
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(34);
        $sheet->freezePane('D4');

        $fileName = "Rencana_Kegiatan_{$tahun}.xlsx";
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function wizard(Request $request): View
    {
        $defaultYear = max(2027, (int) now()->year);
        $tahun = (int) $request->input('tahun', $defaultYear);
        $editRencana = null;

        if ($request->filled('edit')) {
            $editRencana = RencanaKegiatan::with('users:id,tipe')->findOrFail($request->integer('edit'));
            abort_unless($this->canManageRencana($editRencana), 403, 'Anda hanya dapat mengedit rencana kegiatan milik tim Anda.');
            $tahun = $editRencana->tahun;
        }

        $auth = Auth::user();
        $isAdmin = (bool) ($auth && $auth->hasRole('admin'));
        $isKatim = (bool) ($auth && $auth->hasRole('katim'));
        $managedTimIds = $auth ? $auth->managedTimKerjaIds() : [];
        $defaultTimKerjaId = $isAdmin
            ? null
            : ($managedTimIds[0] ?? $auth?->tim_kerja_id);

        $availableYears = collect([2027, max(2028, now()->year + 1)])
            ->merge(RencanaKegiatan::query()->distinct()->pluck('tahun'))
            ->merge(AlokasiKepka::query()->distinct()->pluck('tahun'))
            ->map(fn ($y) => (int) $y)
            ->filter(fn ($y) => $y >= 2027)
            ->unique()
            ->sortDesc()
            ->values();

        $existingRencanas = RencanaKegiatan::query()
            ->with('users:id,tipe')
            ->orderByDesc('tahun')
            ->orderBy('bulan_mulai')
            ->orderBy('nama_kegiatan')
            ->get()
            ->map(fn (RencanaKegiatan $r) => [
                'key' => 'rencana-' . $r->id,
                'source_type' => 'rencana',
                'nama_kegiatan' => $r->nama_kegiatan,
                'tahun' => $r->tahun,
                'bulan_mulai' => $r->bulan_mulai,
                'bulan_selesai' => $r->bulan_selesai,
                'periode_label' => $r->periode_label,
                'tim_kerja_id' => $r->tim_kerja_id,
                'mitra_ids' => $r->users->where('tipe', 'mitra')->pluck('id')->values()->all(),
                'organik_ids' => $r->users->where('tipe', 'organik')->pluck('id')->values()->all(),
                'petugas_count' => $r->users->count(),
            ]);

        $masterKegiatans = MasterKegiatan::query()
            ->with(['periodes' => fn ($q) => $q->orderBy('tgl_mulai')])
            ->orderByDesc('tahun')
            ->orderBy('nama')
            ->get()
            ->map(function (MasterKegiatan $mk) {
                $firstPeriode = $mk->periodes->first();
                $lastPeriode = $mk->periodes->last();
                $bulanMulai = $firstPeriode?->tgl_mulai ? (int) $firstPeriode->tgl_mulai->month : 1;
                $bulanSelesai = $lastPeriode?->tgl_selesai ? (int) $lastPeriode->tgl_selesai->month : $bulanMulai;
                if ($bulanSelesai < $bulanMulai) {
                    $bulanSelesai = $bulanMulai;
                }

                return [
                    'key' => 'master-' . $mk->id,
                    'source_type' => 'master',
                    'nama_kegiatan' => $mk->nama,
                    'tahun' => (int) $mk->tahun,
                    'bulan_mulai' => $bulanMulai,
                    'bulan_selesai' => $bulanSelesai,
                    'periode_label' => "Master {$mk->tahun}",
                    'tim_kerja_id' => $mk->tim_kerja_id,
                    'mitra_ids' => [],
                    'organik_ids' => [],
                    'petugas_count' => 0,
                ];
            });

        $copySources = $existingRencanas->concat($masterKegiatans)->values();
        $timKerjas = TimKerja::query()->orderBy('nama')->get(['id', 'nama']);
        $canChooseTimKerja = $isAdmin || count($managedTimIds) > 1;
        $selectableTimKerjas = $isAdmin
            ? $timKerjas
            : $timKerjas->whereIn('id', $managedTimIds)->values();

        return view('rencana-kegiatan.wizard', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'editRencana' => $editRencana,
            'copySources' => $copySources,
            'timKerjas' => $timKerjas,
            'selectableTimKerjas' => $selectableTimKerjas,
            'canChooseTimKerja' => $canChooseTimKerja,
            'isAdminUser' => $isAdmin,
            'defaultTimKerjaId' => $defaultTimKerjaId,
            'isKatim' => $isKatim,
        ]);
    }

    public function wizardPetugasData(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $tipe = $request->input('tipe', 'mitra');
        if (! in_array($tipe, ['mitra', 'organik'], true)) {
            $tipe = 'mitra';
        }

        $selectedIds = collect($request->input('selected_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $query = $this->buildPetugasBaseQuery($tahun, $tipe)
            ->select([
                'users.id',
                'users.name',
                'users.tipe',
                'users.nip',
                'users.id_sobat',
                'users.email',
                'users.no_hp',
                'users.jabatan',
                'users.pangkat_golongan',
                'users.alamat',
                'users.tim_kerja_id',
            ])
            ->with([
                'timKerja:id,nama',
                'masterMitra:id,user_id,sobat_id,email,no_telp,alamat_kecamatan,alamat_desa,alamat_detail',
            ]);

        if (! empty($selectedIds)) {
            $idList = implode(',', $selectedIds);
            $query->orderByRaw("CASE WHEN users.id IN ({$idList}) THEN 0 ELSE 1 END");
        }

        return DataTables::eloquent($query)
            ->filter(function ($q) use ($request, $tipe) {
                $search = trim((string) $request->input('search.value', ''));
                if ($search !== '') {
                    $q->where(function ($sq) use ($search, $tipe) {
                        $sq->where('users.name', 'like', "%{$search}%")
                            ->orWhere('users.email', 'like', "%{$search}%")
                            ->orWhere('users.no_hp', 'like', "%{$search}%");

                        if ($tipe === 'organik') {
                            $sq->orWhere('users.nip', 'like', "%{$search}%")
                                ->orWhere('users.jabatan', 'like', "%{$search}%")
                                ->orWhere('users.pangkat_golongan', 'like', "%{$search}%")
                                ->orWhere('users.alamat', 'like', "%{$search}%")
                                ->orWhereHas('timKerja', fn ($tq) => $tq->where('nama', 'like', "%{$search}%"));
                        } else {
                            $sq->orWhere('users.id_sobat', 'like', "%{$search}%")
                                ->orWhereHas('masterMitra', function ($mq) use ($search) {
                                    $mq->where('sobat_id', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%")
                                        ->orWhere('no_telp', 'like', "%{$search}%")
                                        ->orWhere('alamat_kecamatan', 'like', "%{$search}%")
                                        ->orWhere('alamat_desa', 'like', "%{$search}%");
                                });
                        }
                    });
                }
            })
            ->orderColumn('name', 'users.name $1')
            ->addColumn('sobat_id', fn (User $u) => $u->masterMitra?->sobat_id ?? $u->id_sobat ?? '-')
            ->addColumn('kontak_email', fn (User $u) => $u->tipe === 'mitra' ? ($u->masterMitra?->email ?? $u->email ?? '-') : ($u->email ?? '-'))
            ->addColumn('kontak_hp', fn (User $u) => $u->tipe === 'mitra' ? ($u->masterMitra?->no_telp ?? $u->no_hp ?? '-') : ($u->no_hp ?? '-'))
            ->addColumn('domisili_kecamatan', fn (User $u) => $u->kecamatanAsalNama())
            ->addColumn('domisili_desa', fn (User $u) => $u->masterMitra?->alamat_desa ?? '-')
            ->addColumn('domisili_detail', fn (User $u) => $u->masterMitra?->alamat_detail ?? '')
            ->addColumn('tim_kerja', fn (User $u) => $u->timKerja?->nama ?? '-')
            ->only([
                'id',
                'name',
                'tipe',
                'nip',
                'jabatan',
                'pangkat_golongan',
                'alamat',
                'sobat_id',
                'kontak_email',
                'kontak_hp',
                'domisili_kecamatan',
                'domisili_desa',
                'domisili_detail',
                'tim_kerja',
            ])
            ->toJson();
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $timKerjaId = $this->resolveTimKerjaIdForActor($validated['tim_kerja_id'] ?? null);

        $rencana = RencanaKegiatan::create([
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'nama_lengkap' => $validated['nama_lengkap'] ?? null,
            'tahun' => $validated['tahun'],
            'bulan_mulai' => $validated['bulan_mulai'],
            'bulan_selesai' => $validated['bulan_selesai'],
            'tim_kerja_id' => $timKerjaId,
            'created_by' => Auth::id(),
        ]);

        $userIds = collect($validated['mitra_ids'] ?? [])
            ->merge($validated['organik_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $rencana->users()->sync($userIds);

        if ($rencana->master_kegiatan_id) {
            MasterKegiatan::where('id', $rencana->master_kegiatan_id)->update([
                'nama' => $rencana->nama_kegiatan,
                'nama_lengkap' => $rencana->nama_lengkap,
                'tahun' => $rencana->tahun,
                'tim_kerja_id' => $rencana->tim_kerja_id,
            ]);
        }

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $rencana->tahun])
            ->with('success', "Rencana kegiatan \"{$rencana->nama_kegiatan}\" berhasil disimpan.");
    }

    public function update(Request $request, RencanaKegiatan $rencana): RedirectResponse
    {
        abort_unless($this->canManageRencana($rencana), 403, 'Anda hanya dapat mengubah rencana kegiatan milik tim Anda.');
        $validated = $this->validatePayload($request);
        $timKerjaId = $this->resolveTimKerjaIdForActor($validated['tim_kerja_id'] ?? null);

        $rencana->update([
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'nama_lengkap' => $validated['nama_lengkap'] ?? null,
            'tahun' => $validated['tahun'],
            'bulan_mulai' => $validated['bulan_mulai'],
            'bulan_selesai' => $validated['bulan_selesai'],
            'tim_kerja_id' => $timKerjaId,
        ]);

        $userIds = collect($validated['mitra_ids'] ?? [])
            ->merge($validated['organik_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $rencana->users()->sync($userIds);

        if ($rencana->master_kegiatan_id) {
            MasterKegiatan::where('id', $rencana->master_kegiatan_id)->update([
                'nama' => $rencana->nama_kegiatan,
                'nama_lengkap' => $rencana->nama_lengkap,
                'tahun' => $rencana->tahun,
                'tim_kerja_id' => $rencana->tim_kerja_id,
            ]);
        }

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $rencana->tahun])
            ->with('success', "Rencana kegiatan \"{$rencana->nama_kegiatan}\" berhasil diperbarui.");
    }

    public function destroy(RencanaKegiatan $rencana): RedirectResponse
    {
        abort_unless($this->canManageRencana($rencana), 403, 'Anda hanya dapat menghapus rencana kegiatan milik tim Anda.');
        $tahun = $rencana->tahun;
        $nama = $rencana->nama_kegiatan;
        $rencana->delete();

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $tahun])
            ->with('success', "Rencana kegiatan \"{$nama}\" berhasil dihapus.");
    }

    public function cloneRencana(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rencana_ids' => ['required', 'array', 'min:1'],
            'rencana_ids.*' => ['integer', 'exists:rencana_kegiatans,id'],
            'target_tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
        ], [
            'rencana_ids.required' => 'Pilih minimal 1 rencana kegiatan untuk dicloning.',
            'rencana_ids.min' => 'Pilih minimal 1 rencana kegiatan untuk dicloning.',
            'target_tahun.required' => 'Tahun tujuan wajib dipilih.',
        ]);

        $targetTahun = (int) $validated['target_tahun'];
        $sources = RencanaKegiatan::with('users:id')
            ->whereIn('id', $validated['rencana_ids'])
            ->orderBy('bulan_mulai')
            ->orderBy('id')
            ->get();

        foreach ($sources as $source) {
            abort_unless(
                $this->canManageRencana($source),
                403,
                "Anda tidak memiliki izin untuk meng-cloning rencana kegiatan \"{$source->nama_kegiatan}\"."
            );
        }

        $totalPetugas = 0;
        DB::transaction(function () use ($sources, $targetTahun, &$totalPetugas) {
            $actorId = Auth::id();
            foreach ($sources as $source) {
                $clone = RencanaKegiatan::create([
                    'nama_kegiatan' => $source->nama_kegiatan,
                    'tahun' => $targetTahun,
                    'bulan_mulai' => $source->bulan_mulai,
                    'bulan_selesai' => $source->bulan_selesai,
                    'tim_kerja_id' => $source->tim_kerja_id,
                    'master_kegiatan_id' => null,
                    'created_by' => $actorId,
                ]);

                $userIds = $source->users->pluck('id')->all();
                if (! empty($userIds)) {
                    $clone->users()->sync($userIds);
                    $totalPetugas += count($userIds);
                }
            }
        });

        $count = $sources->count();

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $targetTahun])
            ->with('success', "Berhasil meng-cloning {$count} rencana kegiatan beserta {$totalPetugas} alokasi petugas ke tahun {$targetTahun}.");
    }

    public function syncToKegiatan(RencanaKegiatan $rencana, RencanaSyncService $syncService): RedirectResponse
    {
        abort_unless($this->canManageRencana($rencana), 403, 'Anda hanya dapat menyinkronkan rencana kegiatan milik tim Anda.');

        $result = $syncService->syncRencanaToKegiatan($rencana);
        $statusLabel = $result['master_created'] ? 'dibuat baru' : 'diperbarui';

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $rencana->tahun])
            ->with('success', "Sync ke Kegiatan & Penugasan selesai: \"{$rencana->nama_kegiatan}\" {$statusLabel} (tahapan dikosongkan, silakan lengkapi pagu/tanggal & tambah tahapan).");
    }

    public function syncAllToKegiatan(Request $request, RencanaSyncService $syncService): RedirectResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $rencanas = RencanaKegiatan::query()
            ->where('tahun', $tahun)
            ->get()
            ->filter(fn (RencanaKegiatan $r) => $this->canManageRencana($r));

        if ($rencanas->isEmpty()) {
            return back()->with('error', "Tidak ada rencana kegiatan yang dapat disinkronkan pada tahun {$tahun}.");
        }

        $syncedCount = 0;
        foreach ($rencanas as $rencana) {
            $syncService->syncRencanaToKegiatan($rencana);
            $syncedCount++;
        }

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $tahun])
            ->with('success', "Sync selesai: {$syncedCount} rencana kegiatan disinkronkan ke Kegiatan & Penugasan (tahapan dikosongkan).");
    }

    public function downloadTemplate(Request $request): StreamedResponse
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $tahun = (int) $request->input('tahun', now()->year);
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Rencana_Kegiatan
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rencana_Kegiatan');
        $headers = [
            'nama_kegiatan',
            'tahun',
            'bulan_mulai',
            'bulan_selesai',
            'tim_kerja_id',
            'mitra_sobat_ids',
            'organik_nips',
        ];
        $firstTimId = TimKerja::query()->orderBy('id')->value('id') ?? 1;
        $samples = [
            ['Pendataan Sakernas Februari', $tahun, 2, 2, $firstTimId, '330722010001, 330722010002', '199001012015031001'],
            ['Survei Ekonomi Pertanian (SEP)', $tahun, 6, 7, $firstTimId, '', '199001012015031001, 199205122018022002'],
        ];
        $this->populateSheet($sheet, $headers, $samples, 'FFE0F2FE', 'FF0369A1');

        // Sheet 2: Master_Tim_Kerja
        $timSheet = $spreadsheet->createSheet();
        $timSheet->setTitle('Master_Tim_Kerja');
        $timRows = TimKerja::query()
            ->orderBy('id')
            ->get(['id', 'nama', 'ketua_tim'])
            ->map(fn (TimKerja $t) => [$t->id, $t->nama, $t->ketua_tim ?? '-'])
            ->all();
        $this->populateSheet($timSheet, ['tim_kerja_id', 'nama_tim_kerja', 'ketua_tim'], $timRows, 'FFD1FAE5', 'FF047857');

        // Sheet 3: Referensi_Petugas
        $petugasSheet = $spreadsheet->createSheet();
        $petugasSheet->setTitle('Referensi_Petugas');
        $organikRows = User::query()
            ->where('tipe', 'organik')
            ->with('timKerja:id,nama')
            ->orderBy('name')
            ->get(['name', 'nip', 'tim_kerja_id'])
            ->map(fn (User $u) => ['organik', $u->nip ?: '-', $u->name, $u->timKerja?->nama ?? 'Organik BPS']);
        $mitraRows = User::query()
            ->where('tipe', 'mitra')
            ->with('masterMitra:id,user_id,sobat_id,alamat_kecamatan')
            ->orderBy('name')
            ->get(['name', 'id_sobat'])
            ->map(fn (User $u) => ['mitra', $u->masterMitra?->sobat_id ?? $u->id_sobat ?? '-', $u->name, $u->masterMitra?->alamat_kecamatan ?? '-']);
        $this->populateSheet(
            $petugasSheet,
            ['tipe', 'kode_identitas (SOBAT_ID / NIP)', 'nama_petugas', 'keterangan'],
            $organikRows->concat($mitraRows)->values()->all(),
            'FFE0E7FF',
            'FF4338CA'
        );

        $spreadsheet->setActiveSheetIndex(0);
        $filename = "template_rencana_kegiatan_{$tahun}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'override_tahun' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx / .xls) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx atau .xls.',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        $sheet = $spreadsheet->getSheetByName('Rencana_Kegiatan') ?? $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        if (count($rows) < 2) {
            return back()->with('error', 'File Excel kosong atau tidak memiliki baris data.');
        }

        $headerRow = array_shift($rows);
        $colMap = [];
        foreach ($headerRow as $col => $val) {
            $key = strtolower(trim((string) $val));
            if ($key !== '') {
                $colMap[$key] = $col;
            }
        }

        if (! isset($colMap['nama_kegiatan'])) {
            return back()->with('error', 'Kolom "nama_kegiatan" tidak ditemukan pada baris header.');
        }

        $timById = TimKerja::query()->pluck('id', 'id')->all();
        $timByName = TimKerja::query()->get(['id', 'nama'])->mapWithKeys(fn ($t) => [strtolower(trim($t->nama)) => (int) $t->id])->all();

        $mitraUsers = User::query()->where('tipe', 'mitra')->with('masterMitra:id,user_id,sobat_id')->get(['id', 'name', 'id_sobat']);
        $mitraLookup = [];
        foreach ($mitraUsers as $u) {
            if ($u->masterMitra?->sobat_id) {
                $mitraLookup[strtolower(trim((string) $u->masterMitra->sobat_id))] = (int) $u->id;
            }
            if ($u->id_sobat) {
                $mitraLookup[strtolower(trim((string) $u->id_sobat))] = (int) $u->id;
            }
            $mitraLookup[strtolower(trim((string) $u->name))] = (int) $u->id;
        }

        $organikUsers = User::query()->where('tipe', 'organik')->get(['id', 'name', 'nip', 'nip_lama']);
        $organikLookup = [];
        foreach ($organikUsers as $u) {
            if ($u->nip) {
                $organikLookup[strtolower(trim((string) $u->nip))] = (int) $u->id;
            }
            if ($u->nip_lama) {
                $organikLookup[strtolower(trim((string) $u->nip_lama))] = (int) $u->id;
            }
            $organikLookup[strtolower(trim((string) $u->name))] = (int) $u->id;
        }

        $importedCount = 0;
        $totalAssignedUsers = 0;
        $selectedTahun = (int) $request->input('tahun', now()->year);
        $overrideTahun = $request->boolean('override_tahun');
        $targetTahun = $selectedTahun;

        DB::transaction(function () use (
            $rows,
            $colMap,
            $timById,
            $timByName,
            $mitraLookup,
            $organikLookup,
            $selectedTahun,
            $overrideTahun,
            &$importedCount,
            &$totalAssignedUsers,
            &$targetTahun
        ) {
            foreach ($rows as $row) {
                $nama = trim((string) ($row[$colMap['nama_kegiatan']] ?? ''));
                if ($nama === '') {
                    continue;
                }

                $tahun = $overrideTahun
                    ? $selectedTahun
                    : ((isset($colMap['tahun']) && is_numeric($row[$colMap['tahun']] ?? null))
                        ? (int) $row[$colMap['tahun']]
                        : $selectedTahun);
                $bulanMulai = isset($colMap['bulan_mulai']) && is_numeric($row[$colMap['bulan_mulai']] ?? null)
                    ? max(1, min(12, (int) $row[$colMap['bulan_mulai']]))
                    : 1;
                $bulanSelesai = isset($colMap['bulan_selesai']) && is_numeric($row[$colMap['bulan_selesai']] ?? null)
                    ? max($bulanMulai, min(12, (int) $row[$colMap['bulan_selesai']]))
                    : $bulanMulai;

                $timKerjaId = null;
                if (isset($colMap['tim_kerja_id'])) {
                    $rawTim = trim((string) ($row[$colMap['tim_kerja_id']] ?? ''));
                    if ($rawTim !== '') {
                        if (is_numeric($rawTim) && isset($timById[(int) $rawTim])) {
                            $timKerjaId = (int) $rawTim;
                        } elseif (isset($timByName[strtolower($rawTim)])) {
                            $timKerjaId = $timByName[strtolower($rawTim)];
                        }
                    }
                }

                $rencana = RencanaKegiatan::updateOrCreate(
                    ['nama_kegiatan' => $nama, 'tahun' => $tahun],
                    [
                        'bulan_mulai' => $bulanMulai,
                        'bulan_selesai' => $bulanSelesai,
                        'tim_kerja_id' => $timKerjaId,
                        'created_by' => Auth::id(),
                    ]
                );

                $userIds = [];
                if (isset($colMap['mitra_sobat_ids'])) {
                    $tokens = preg_split('/[,;\r\n]+/', (string) ($row[$colMap['mitra_sobat_ids']] ?? '')) ?: [];
                    foreach ($tokens as $tok) {
                        $key = strtolower(trim($tok));
                        if ($key !== '' && isset($mitraLookup[$key])) {
                            $userIds[] = $mitraLookup[$key];
                        }
                    }
                }

                if (isset($colMap['organik_nips'])) {
                    $tokens = preg_split('/[,;\r\n]+/', (string) ($row[$colMap['organik_nips']] ?? '')) ?: [];
                    foreach ($tokens as $tok) {
                        $key = strtolower(trim($tok));
                        if ($key !== '' && isset($organikLookup[$key])) {
                            $userIds[] = $organikLookup[$key];
                        }
                    }
                }

                $userIds = array_values(array_unique($userIds));
                $rencana->users()->sync($userIds);

                $importedCount++;
                $totalAssignedUsers += count($userIds);
                $targetTahun = $tahun;
            }
        });

        if ($importedCount === 0) {
            return back()->with('error', 'Tidak ada baris rencana kegiatan yang valid untuk diimpor.');
        }

        return redirect()
            ->route('rencana-kegiatan.index', ['tahun' => $targetTahun])
            ->with('success', "Berhasil mengimpor {$importedCount} rencana kegiatan dengan {$totalAssignedUsers} alokasi petugas.");
    }

    private function populateSheet($sheet, array $headers, array $rows, string $headerFillHex, string $headerFontHex): void
    {
        foreach ($headers as $idx => $header) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $header);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => $headerFontHex], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $headerFillHex]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $rowNum = 2;
        foreach ($rows as $row) {
            foreach ($row as $idx => $val) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue("{$col}{$rowNum}", $val);
            }
            $rowNum++;
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function resolveTimKerjaIdForActor(?int $requestedTimId): ?int
    {
        $user = Auth::user();
        if ($user && $user->hasRole('katim')) {
            $managedIds = $user->managedTimKerjaIds();
            if ($requestedTimId && in_array($requestedTimId, $managedIds, true)) {
                return $requestedTimId;
            }

            return $managedIds[0] ?? ($user->tim_kerja_id ? (int) $user->tim_kerja_id : null);
        }

        return $requestedTimId;
    }

    private function canManageRencana(RencanaKegiatan $rencana, ?User $user = null): bool
    {
        $user ??= Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('katim')) {
            $managedIds = $user->managedTimKerjaIds();
            if ($rencana->tim_kerja_id !== null) {
                return in_array((int) $rencana->tim_kerja_id, $managedIds, true);
            }

            return (int) $rencana->created_by === (int) $user->id;
        }

        return false;
    }

    private function applyRencanaFilters($query, int $tahun, ?int $bulan = null, ?int $timKerjaId = null, string $prefix = '')
    {
        $query->where("{$prefix}tahun", $tahun);

        if ($bulan !== null) {
            $query->where("{$prefix}bulan_mulai", '<=', $bulan)
                ->where("{$prefix}bulan_selesai", '>=', $bulan);
        }

        if ($timKerjaId !== null) {
            $query->where("{$prefix}tim_kerja_id", $timKerjaId);
        }

        return $query;
    }

    private function buildAllocatedPetugasQuery(int $tahun, string $tipe, ?int $bulan = null, ?int $timKerjaId = null, ?array $matchingRencanaIds = null)
    {
        if ($matchingRencanaIds === null) {
            $matchingRencanaIds = $this->applyRencanaFilters(RencanaKegiatan::query(), $tahun, $bulan, $timKerjaId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if (empty($matchingRencanaIds)) {
            return User::query()->whereRaw('1 = 0');
        }

        $aggSub = DB::table('rencana_kegiatan_user')
            ->selectRaw('user_id, COUNT(DISTINCT rencana_kegiatan_id) as total_kegiatan')
            ->whereIn('rencana_kegiatan_id', $matchingRencanaIds)
            ->groupBy('user_id');

        $query = User::query()
            ->joinSub($aggSub, 'rku_agg', fn ($join) => $join->on('users.id', '=', 'rku_agg.user_id'));

        if ($tipe === 'organik') {
            $query->where('users.tipe', 'organik');
        } elseif ($tipe === 'mitra') {
            $query->where('users.tipe', 'mitra');
        }

        return $query;
    }

    private function buildPetugasBaseQuery(int $tahun, string $tipe)
    {
        $hasKepkaForYear = AlokasiKepka::query()->where('tahun', $tahun)->exists();

        $usersQuery = User::query();

        if ($tipe === 'organik') {
            $usersQuery->where('users.tipe', 'organik');
        } elseif ($tipe === 'mitra') {
            $usersQuery->where('users.tipe', 'mitra');
            if ($hasKepkaForYear) {
                $usersQuery->where(function ($q) use ($tahun) {
                    $q->whereHas('masterMitra.alokasiKepkas', fn ($aq) => $aq->where('tahun', $tahun))
                        ->orWhereHas('rencanaKegiatans', fn ($rq) => $rq->where('tahun', $tahun));
                });
            }
        } else {
            $usersQuery->where(function ($q) use ($tahun, $hasKepkaForYear) {
                $q->where('users.tipe', 'organik')
                    ->orWhere(function ($mq) use ($tahun, $hasKepkaForYear) {
                        $mq->where('users.tipe', 'mitra');
                        if ($hasKepkaForYear) {
                            $mq->where(function ($sub) use ($tahun) {
                                $sub->whereHas('masterMitra.alokasiKepkas', fn ($aq) => $aq->where('tahun', $tahun))
                                    ->orWhereHas('rencanaKegiatans', fn ($rq) => $rq->where('tahun', $tahun));
                            });
                        }
                    });
            });
        }

        return $usersQuery;
    }

    private function properPersonName(string $raw): string
    {
        $decoded = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($decoded === '') {
            return '';
        }

        $parts = explode(',', $decoded, 2);
        $namePart = preg_replace('/\s+/', ' ', trim($parts[0])) ?? trim($parts[0]);
        $lower = mb_strtolower($namePart, 'UTF-8');
        $proper = preg_replace_callback(
            '/(?:^|[\s\-\.])\p{L}/u',
            fn ($m) => mb_strtoupper($m[0], 'UTF-8'),
            $lower
        ) ?? $lower;

        if (isset($parts[1]) && trim($parts[1]) !== '') {
            return $proper . ', ' . trim($parts[1]);
        }

        return $proper;
    }

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'nama_lengkap' => ['nullable', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan_mulai' => ['required', 'integer', 'min:1', 'max:12'],
            'bulan_selesai' => ['required', 'integer', 'min:1', 'max:12', 'gte:bulan_mulai'],
            'tim_kerja_id' => ['nullable', 'integer', 'exists:tim_kerjas,id'],
            'mitra_ids' => ['nullable', 'array'],
            'mitra_ids.*' => ['integer', 'exists:users,id'],
            'organik_ids' => ['nullable', 'array'],
            'organik_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'bulan_selesai.gte' => 'Bulan selesai tidak boleh lebih awal dari bulan mulai.',
        ]);
    }
}
