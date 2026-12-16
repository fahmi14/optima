<?php

namespace App\Http\Controllers;

use App\Models\MasterKegiatan;
use App\Models\Penugasan;
use App\Models\PeriodeKegiatan;
use App\Models\RencanaKegiatan;
use App\Models\SubKegiatan;
use App\Models\TimKerja;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class RekapKegiatanController extends Controller
{
    private const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }

        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1, 2027])
            ->merge(MasterKegiatan::select('tahun')->distinct()->pluck('tahun'))
            ->merge(RencanaKegiatan::select('tahun')->distinct()->pluck('tahun'))
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        ['summary' => $summary] = $this->buildRekapDataset($tahun, $bulan);

        return view('rekap-kegiatan.index', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'months' => self::MONTH_NAMES,
            'availableYears' => $availableYears,
            'summary' => $summary,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }

        ['rekapRows' => $rekapRows] = $this->buildRekapDataset($tahun, $bulan);

        return DataTables::collection($rekapRows)
            ->addIndexColumn()
            ->addColumn('tim_html', function (array $row): string {
                return '<span class="font-semibold text-slate-700">' . e($row['nama_tim']) . '</span>';
            })
            ->addColumn('rencana_btn', fn (array $row) => $this->renderClickableCount($row, 'rencana', $row['jumlah_rencana'], 'bg-sky-50 text-sky-800 border-sky-200/70 hover:bg-sky-100'))
            ->addColumn('kegiatan_btn', fn (array $row) => $this->renderClickableCount($row, 'kegiatan', $row['jumlah_kegiatan'], 'bg-indigo-50 text-indigo-800 border-indigo-200/70 hover:bg-indigo-100'))
            ->addColumn('tahapan_btn', fn (array $row) => $this->renderClickableCount($row, 'tahapan', $row['jumlah_tahapan'], 'bg-violet-50 text-violet-800 border-violet-200/70 hover:bg-violet-100'))
            ->addColumn('rencana_mitra_btn', fn (array $row) => $this->renderClickableCount($row, 'rencana_mitra', $row['rencana_mitra'], 'bg-amber-50/70 text-amber-800 border-amber-200/60 hover:bg-amber-100'))
            ->addColumn('penugasan_mitra_btn', fn (array $row) => $this->renderClickableCount($row, 'penugasan_mitra', $row['penugasan_mitra'], 'bg-amber-100/70 text-amber-900 border-amber-300/70 hover:bg-amber-200/70'))
            ->addColumn('rencana_organik_btn', fn (array $row) => $this->renderClickableCount($row, 'rencana_organik', $row['rencana_organik'], 'bg-emerald-50/70 text-emerald-800 border-emerald-200/60 hover:bg-emerald-100'))
            ->addColumn('penugasan_organik_btn', fn (array $row) => $this->renderClickableCount($row, 'penugasan_organik', $row['penugasan_organik'], 'bg-emerald-100/70 text-emerald-900 border-emerald-300/70 hover:bg-emerald-200/70'))
            ->rawColumns([
                'tim_html',
                'rencana_btn',
                'kegiatan_btn',
                'tahapan_btn',
                'rencana_mitra_btn',
                'penugasan_mitra_btn',
                'rencana_organik_btn',
                'penugasan_organik_btn',
            ])
            ->toJson();
    }

    public function detail(Request $request): JsonResponse
    {
        $timId = (int) $request->input('tim_kerja_id');
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }
        $type = (string) $request->input('type', 'rencana');

        $tim = TimKerja::findOrFail($timId);
        $bulanLabel = $bulan ? self::MONTH_NAMES[$bulan] : 'Semua Bulan';
        $subtitle = "{$tim->nama} ({$tim->ketua_tim}) • Tahun {$tahun} • {$bulanLabel}";

        if ($type === 'rencana') {
            $items = $this->filteredRencanas($tahun, $bulan)
                ->where('tim_kerja_id', $timId)
                ->values()
                ->map(function (RencanaKegiatan $r) {
                    $mitraCount = $r->users->filter(fn ($u) => strtolower((string) ($u->tipe ?? $u->role ?? 'organik')) === 'mitra')->count();
                    $orgCount = $r->users->count() - $mitraCount;

                    return [
                        $r->nama_kegiatan,
                        $r->periode_label ?: '-',
                        $mitraCount . ' Mitra',
                        $orgCount . ' Organik',
                    ];
                })->all();

            return response()->json([
                'title' => 'Daftar Rencana Kegiatan',
                'subtitle' => $subtitle,
                'columns' => ['Nama Rencana Kegiatan', 'Periode', 'Mitra', 'Organik'],
                'rows' => $items,
            ]);
        }

        if ($type === 'kegiatan') {
            $masters = $this->filteredMasters($tahun, $bulan, $timId);
            $rows = $masters->map(function (MasterKegiatan $m) use ($tahun, $bulan) {
                $matchedPeriodes = $m->periodes->filter(fn ($p) => $this->periodeMatchesMonth($p, $tahun, $bulan));
                $tahapanCount = $matchedPeriodes->sum(fn ($p) => $p->subKegiatans->filter(fn ($s) => $this->subMatchesMonth($s, $tahun, $bulan))->count());

                return [
                    $m->nama_lengkap ?: $m->nama,
                    (string) $m->tahun,
                    $matchedPeriodes->count() . ' Periode',
                    $tahapanCount . ' Tahapan',
                ];
            })->values()->all();

            return response()->json([
                'title' => 'Daftar Kegiatan',
                'subtitle' => $subtitle,
                'columns' => ['Nama Kegiatan', 'Tahun', 'Periode', 'Tahapan'],
                'rows' => $rows,
            ]);
        }

        if ($type === 'tahapan') {
            $subs = $this->filteredSubKegiatans($tahun, $bulan, $timId);
            $rows = $subs->map(function (SubKegiatan $s) {
                $keg = $s->periodeKegiatan?->masterKegiatan?->nama_lengkap ?: ($s->periodeKegiatan?->masterKegiatan?->nama ?? '-');
                $per = $s->periodeKegiatan?->nama_periode ?? '-';
                $tgl = ($s->tgl_mulai_tahapan?->format('d/m/Y') ?? '-') . ' s/d ' . ($s->deadline_tahapan?->format('d/m/Y') ?? '-');

                return [
                    $s->nama,
                    $s->jenis_tahapan ?: '-',
                    "{$keg} ({$per})",
                    $tgl,
                    $s->penugasans->count() . ' Petugas',
                ];
            })->values()->all();

            return response()->json([
                'title' => 'Daftar Tahapan Kegiatan',
                'subtitle' => $subtitle,
                'columns' => ['Nama Tahapan', 'Jenis', 'Kegiatan / Periode', 'Rentang Tanggal', 'Petugas'],
                'rows' => $rows,
            ]);
        }

        if (in_array($type, ['rencana_mitra', 'rencana_organik'], true)) {
            $wantMitra = $type === 'rencana_mitra';
            $rencanas = $this->filteredRencanas($tahun, $bulan)->where('tim_kerja_id', $timId);
            $byUser = [];
            foreach ($rencanas as $r) {
                foreach ($r->users as $u) {
                    $isMitra = strtolower((string) ($u->tipe ?? $u->role ?? 'organik')) === 'mitra';
                    if ($isMitra !== $wantMitra) {
                        continue;
                    }
                    if (!isset($byUser[$u->id])) {
                        $byUser[$u->id] = [
                            'name' => $u->name,
                            'id_num' => $wantMitra ? ($u->id_sobat ?: '-') : ($u->nip ?: '-'),
                            'kegiatans' => [],
                        ];
                    }
                    $byUser[$u->id]['kegiatans'][] = $r->nama_kegiatan . ' (' . ($r->periode_label ?: '-') . ')';
                }
            }

            $rows = collect($byUser)->sortBy('name')->values()->map(fn (array $item) => [
                $item['name'],
                $item['id_num'],
                count($item['kegiatans']) . ' Rencana',
                implode(', ', array_unique($item['kegiatans'])),
            ])->all();

            return response()->json([
                'title' => $wantMitra ? 'Daftar Mitra (Rencana Kegiatan)' : 'Daftar Pegawai Organik (Rencana Kegiatan)',
                'subtitle' => $subtitle,
                'columns' => ['Nama Petugas', $wantMitra ? 'ID SOBAT' : 'NIP', 'Jumlah', 'Rencana Kegiatan'],
                'rows' => $rows,
            ]);
        }

        // penugasan_mitra / penugasan_organik
        $wantMitra = $type === 'penugasan_mitra';
        $penugasans = $this->filteredPenugasans($tahun, $bulan, $timId);
        $byUser = [];
        foreach ($penugasans as $p) {
            if (!$p->user_id || !$p->user) {
                continue;
            }
            $isMitra = strtolower((string) ($p->user->tipe ?? $p->user->role ?? 'organik')) === 'mitra';
            if ($isMitra !== $wantMitra) {
                continue;
            }
            if (!isset($byUser[$p->user_id])) {
                $byUser[$p->user_id] = [
                    'name' => $p->user->name,
                    'id_num' => $wantMitra ? ($p->user->id_sobat ?: '-') : ($p->user->nip ?: '-'),
                    'count' => 0,
                    'tahapans' => [],
                ];
            }
            $byUser[$p->user_id]['count']++;
            $masterName = $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama_lengkap ?: ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-');
            $subName = $p->subKegiatan?->nama ?? '-';
            $byUser[$p->user_id]['tahapans'][] = "{$masterName} — {$subName}";
        }

        $rows = collect($byUser)->sortBy('name')->values()->map(fn (array $item) => [
            $item['name'],
            $item['id_num'],
            $item['count'] . ' Tugas',
            implode(', ', array_unique($item['tahapans'])),
        ])->all();

        return response()->json([
            'title' => $wantMitra ? 'Daftar Mitra (Penugasan)' : 'Daftar Pegawai Organik (Penugasan)',
            'subtitle' => $subtitle,
            'columns' => ['Nama Petugas', $wantMitra ? 'ID SOBAT' : 'NIP', 'Jumlah Tugas', 'Kegiatan / Tahapan'],
            'rows' => $rows,
        ]);
    }

    private function renderClickableCount(array $row, string $type, int $value, string $activeClasses): string
    {
        $classes = $value > 0
            ? $activeClasses . ' cursor-pointer'
            : 'bg-slate-50 text-slate-400 border-slate-200/70 hover:bg-slate-100 cursor-pointer';

        return '<button type="button" onclick="window.openRekapDetail(' . (int) $row['id'] . ', \'' . e($type) . '\')" class="inline-flex items-center justify-center min-w-[2.25rem] px-2.5 py-1 rounded-xl border font-bold text-xs transition ' . $classes . '">' . $value . '</button>';
    }

    private function buildRekapDataset(int $tahun, ?int $bulan): array
    {
        $tims = TimKerja::orderBy('nama')->get();

        $rencanas = $this->filteredRencanas($tahun, $bulan);
        $masters = $this->filteredMasters($tahun, $bulan);
        $subs = $this->filteredSubKegiatans($tahun, $bulan);
        $penugasans = $this->filteredPenugasans($tahun, $bulan);

        $timStats = [];
        foreach ($tims as $tim) {
            $timStats[$tim->id] = [
                'jumlah_rencana' => 0,
                'jumlah_kegiatan' => 0,
                'jumlah_tahapan' => 0,
                'rencana_mitra_ids' => [],
                'rencana_organik_ids' => [],
                'penugasan_mitra_ids' => [],
                'penugasan_organik_ids' => [],
                'total_penugasan' => 0,
            ];
        }

        $globalRencanaMitra = [];
        $globalRencanaOrganik = [];
        foreach ($rencanas as $r) {
            $timId = $r->tim_kerja_id;
            if (!$timId || !isset($timStats[$timId])) {
                continue;
            }
            $timStats[$timId]['jumlah_rencana']++;

            foreach ($r->users as $u) {
                $tipe = strtolower((string) ($u->tipe ?? $u->role ?? 'organik'));
                if ($tipe === 'mitra') {
                    $timStats[$timId]['rencana_mitra_ids'][$u->id] = true;
                    $globalRencanaMitra[$u->id] = true;
                } else {
                    $timStats[$timId]['rencana_organik_ids'][$u->id] = true;
                    $globalRencanaOrganik[$u->id] = true;
                }
            }
        }

        foreach ($masters as $m) {
            if ($m->tim_kerja_id && isset($timStats[$m->tim_kerja_id])) {
                $timStats[$m->tim_kerja_id]['jumlah_kegiatan']++;
            }
        }

        foreach ($subs as $s) {
            $timId = $s->tim_kerja_id ?: $s->periodeKegiatan?->masterKegiatan?->tim_kerja_id;
            if ($timId && isset($timStats[$timId])) {
                $timStats[$timId]['jumlah_tahapan']++;
            }
        }

        $globalPenugasanMitra = [];
        $globalPenugasanOrganik = [];
        foreach ($penugasans as $p) {
            $sub = $p->subKegiatan;
            $master = $sub?->periodeKegiatan?->masterKegiatan;
            $timId = $sub?->tim_kerja_id ?: $master?->tim_kerja_id;

            if (!$timId || !isset($timStats[$timId]) || !$p->user_id) {
                continue;
            }

            $timStats[$timId]['total_penugasan']++;
            $tipe = strtolower((string) ($p->user?->tipe ?? $p->user?->role ?? 'organik'));
            if ($tipe === 'mitra') {
                $timStats[$timId]['penugasan_mitra_ids'][$p->user_id] = true;
                $globalPenugasanMitra[$p->user_id] = true;
            } else {
                $timStats[$timId]['penugasan_organik_ids'][$p->user_id] = true;
                $globalPenugasanOrganik[$p->user_id] = true;
            }
        }

        $rekapRows = $tims->map(function (TimKerja $tim) use ($timStats) {
            $stat = $timStats[$tim->id];

            return [
                'id' => $tim->id,
                'kode' => $tim->kode,
                'nama_tim' => $tim->nama,
                'ketua_tim' => $tim->ketua_tim ?: '-',
                'jumlah_rencana' => $stat['jumlah_rencana'],
                'jumlah_kegiatan' => $stat['jumlah_kegiatan'],
                'jumlah_tahapan' => $stat['jumlah_tahapan'],
                'jumlah_penugasan' => $stat['total_penugasan'],
                'rencana_mitra' => count($stat['rencana_mitra_ids']),
                'penugasan_mitra' => count($stat['penugasan_mitra_ids']),
                'rencana_organik' => count($stat['rencana_organik_ids']),
                'penugasan_organik' => count($stat['penugasan_organik_ids']),
            ];
        })->values();

        $totalTim = $rekapRows->count();
        $timSudahRencana = $rekapRows->where('jumlah_rencana', '>', 0)->count();
        $persenRencana = $totalTim > 0 ? round(($timSudahRencana / $totalTim) * 100, 1) : 0;

        $summary = [
            'total_tim' => $totalTim,
            'tim_sudah_rencana' => $timSudahRencana,
            'persen_rencana' => $persenRencana,
            'total_rencana' => $rekapRows->sum('jumlah_rencana'),
            'total_kegiatan' => $rekapRows->sum('jumlah_kegiatan'),
            'total_tahapan' => $rekapRows->sum('jumlah_tahapan'),
            'total_penugasan' => $rekapRows->sum('jumlah_penugasan'),
            'total_rencana_mitra' => count($globalRencanaMitra),
            'total_penugasan_mitra' => count($globalPenugasanMitra),
            'total_rencana_organik' => count($globalRencanaOrganik),
            'total_penugasan_organik' => count($globalPenugasanOrganik),
        ];

        return compact('rekapRows', 'summary');
    }

    private function filteredRencanas(int $tahun, ?int $bulan): Collection
    {
        return RencanaKegiatan::query()
            ->with('users:id,name,nip,id_sobat,tipe,role')
            ->where('tahun', $tahun)
            ->when($bulan !== null, fn ($q) => $q->where('bulan_mulai', '<=', $bulan)->where('bulan_selesai', '>=', $bulan))
            ->orderBy('nama_kegiatan')
            ->get();
    }

    private function filteredMasters(int $tahun, ?int $bulan, ?int $timId = null): Collection
    {
        $masters = MasterKegiatan::query()
            ->with(['periodes.subKegiatans'])
            ->where('tahun', $tahun)
            ->when($timId !== null, fn ($q) => $q->where('tim_kerja_id', $timId))
            ->orderBy('nama')
            ->get();

        if ($bulan === null) {
            return $masters;
        }

        return $masters->filter(function (MasterKegiatan $m) use ($tahun, $bulan) {
            return $m->periodes->contains(fn ($p) => $this->periodeMatchesMonth($p, $tahun, $bulan));
        })->values();
    }

    private function filteredSubKegiatans(int $tahun, ?int $bulan, ?int $timId = null): Collection
    {
        $subs = SubKegiatan::query()
            ->with([
                'periodeKegiatan:id,master_kegiatan_id,nama_periode,tgl_mulai,tgl_selesai',
                'periodeKegiatan.masterKegiatan:id,nama,nama_lengkap,tahun,tim_kerja_id',
                'penugasans:id,sub_kegiatan_id',
            ])
            ->whereHas('periodeKegiatan.masterKegiatan', fn ($q) => $q->where('tahun', $tahun))
            ->orderBy('nama')
            ->get();

        return $subs->filter(function (SubKegiatan $s) use ($tahun, $bulan, $timId) {
            if ($timId !== null) {
                $effectiveTimId = $s->tim_kerja_id ?: $s->periodeKegiatan?->masterKegiatan?->tim_kerja_id;
                if ((int) $effectiveTimId !== $timId) {
                    return false;
                }
            }

            return $this->subMatchesMonth($s, $tahun, $bulan);
        })->values();
    }

    private function filteredPenugasans(int $tahun, ?int $bulan, ?int $timId = null): Collection
    {
        $penugasans = Penugasan::query()
            ->with([
                'user:id,name,nip,id_sobat,tipe,role',
                'subKegiatan:id,periode_kegiatan_id,tim_kerja_id,nama,tgl_mulai_tahapan,deadline_tahapan',
                'subKegiatan.periodeKegiatan:id,master_kegiatan_id,nama_periode,tgl_mulai,tgl_selesai',
                'subKegiatan.periodeKegiatan.masterKegiatan:id,nama,nama_lengkap,tim_kerja_id,tahun',
            ])
            ->whereHas('subKegiatan.periodeKegiatan.masterKegiatan', fn ($q) => $q->where('tahun', $tahun))
            ->get();

        return $penugasans->filter(function (Penugasan $p) use ($tahun, $bulan, $timId) {
            $sub = $p->subKegiatan;
            if (!$sub) {
                return false;
            }
            if ($timId !== null) {
                $effectiveTimId = $sub->tim_kerja_id ?: $sub->periodeKegiatan?->masterKegiatan?->tim_kerja_id;
                if ((int) $effectiveTimId !== $timId) {
                    return false;
                }
            }

            return $this->subMatchesMonth($sub, $tahun, $bulan);
        })->values();
    }

    private function periodeMatchesMonth(PeriodeKegiatan $periode, int $tahun, ?int $bulan): bool
    {
        if ($bulan === null) {
            return true;
        }

        $monthStart = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $monthEnd = Carbon::create($tahun, $bulan, 1)->endOfMonth();

        if ($periode->tgl_mulai || $periode->tgl_selesai) {
            $start = $periode->tgl_mulai ?: $periode->tgl_selesai;
            $end = $periode->tgl_selesai ?: $periode->tgl_mulai;

            return $start <= $monthEnd && $end >= $monthStart;
        }

        $monthName = strtolower(self::MONTH_NAMES[$bulan] ?? '');
        if ($monthName !== '' && str_contains(strtolower((string) $periode->nama_periode), $monthName)) {
            return true;
        }

        return false;
    }

    private function subMatchesMonth(SubKegiatan $sub, int $tahun, ?int $bulan): bool
    {
        if ($bulan === null) {
            return true;
        }

        $monthStart = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $monthEnd = Carbon::create($tahun, $bulan, 1)->endOfMonth();

        if ($sub->tgl_mulai_tahapan || $sub->deadline_tahapan) {
            $start = $sub->tgl_mulai_tahapan ?: $sub->deadline_tahapan;
            $end = $sub->deadline_tahapan ?: $sub->tgl_mulai_tahapan;

            return $start <= $monthEnd && $end >= $monthStart;
        }

        return $sub->periodeKegiatan ? $this->periodeMatchesMonth($sub->periodeKegiatan, $tahun, $bulan) : false;
    }
}
