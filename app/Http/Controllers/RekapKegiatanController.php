<?php

namespace App\Http\Controllers;

use App\Models\MasterKegiatan;
use App\Models\Penugasan;
use App\Models\RencanaKegiatan;
use App\Models\TimKerja;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->input('tahun', now()->year);

        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1, 2027])
            ->merge(MasterKegiatan::select('tahun')->distinct()->pluck('tahun'))
            ->merge(RencanaKegiatan::select('tahun')->distinct()->pluck('tahun'))
            ->map(fn ($y) => (int) $y)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $tims = TimKerja::orderBy('nama')->get();

        $rencanas = RencanaKegiatan::query()
            ->with('users:id,tipe,role')
            ->where('tahun', $tahun)
            ->get();

        $kegiatanCounts = MasterKegiatan::query()
            ->where('tahun', $tahun)
            ->selectRaw('tim_kerja_id, COUNT(*) as total')
            ->groupBy('tim_kerja_id')
            ->pluck('total', 'tim_kerja_id');

        $penugasans = Penugasan::query()
            ->with([
                'user:id,tipe,role',
                'subKegiatan:id,periode_kegiatan_id,tim_kerja_id',
                'subKegiatan.periodeKegiatan:id,master_kegiatan_id',
                'subKegiatan.periodeKegiatan.masterKegiatan:id,tim_kerja_id,tahun',
            ])
            ->whereHas('subKegiatan.periodeKegiatan.masterKegiatan', fn ($q) => $q->where('tahun', $tahun))
            ->get();

        $timStats = [];
        foreach ($tims as $tim) {
            $timStats[$tim->id] = [
                'jumlah_rencana' => 0,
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

        $rekapRows = $tims->map(function (TimKerja $tim) use ($kegiatanCounts, $timStats) {
            $stat = $timStats[$tim->id] ?? [
                'jumlah_rencana' => 0,
                'rencana_mitra_ids' => [],
                'rencana_organik_ids' => [],
                'penugasan_mitra_ids' => [],
                'penugasan_organik_ids' => [],
                'total_penugasan' => 0,
            ];

            return [
                'id' => $tim->id,
                'kode' => $tim->kode,
                'nama_tim' => $tim->nama,
                'ketua_tim' => $tim->ketua_tim ?: '-',
                'jumlah_rencana' => $stat['jumlah_rencana'],
                'jumlah_kegiatan' => (int) ($kegiatanCounts[$tim->id] ?? 0),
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
            'total_penugasan' => $rekapRows->sum('jumlah_penugasan'),
            'total_rencana_mitra' => count($globalRencanaMitra),
            'total_penugasan_mitra' => count($globalPenugasanMitra),
            'total_rencana_organik' => count($globalRencanaOrganik),
            'total_penugasan_organik' => count($globalPenugasanOrganik),
            'sum_rencana_mitra' => $rekapRows->sum('rencana_mitra'),
            'sum_penugasan_mitra' => $rekapRows->sum('penugasan_mitra'),
            'sum_rencana_organik' => $rekapRows->sum('rencana_organik'),
            'sum_penugasan_organik' => $rekapRows->sum('penugasan_organik'),
        ];

        return view('rekap-kegiatan.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'rekapRows' => $rekapRows,
            'summary' => $summary,
        ]);
    }
}
