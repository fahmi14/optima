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

        $rencanaCounts = RencanaKegiatan::query()
            ->where('tahun', $tahun)
            ->selectRaw('tim_kerja_id, COUNT(*) as total')
            ->groupBy('tim_kerja_id')
            ->pluck('total', 'tim_kerja_id');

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
                'mitra_ids' => [],
                'organik_ids' => [],
                'total_penugasan' => 0,
            ];
        }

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
                $timStats[$timId]['mitra_ids'][$p->user_id] = true;
            } else {
                $timStats[$timId]['organik_ids'][$p->user_id] = true;
            }
        }

        $rekapRows = $tims->map(function (TimKerja $tim) use ($rencanaCounts, $kegiatanCounts, $timStats) {
            $stat = $timStats[$tim->id] ?? ['mitra_ids' => [], 'organik_ids' => [], 'total_penugasan' => 0];
            $jumlahRencana = (int) ($rencanaCounts[$tim->id] ?? 0);
            $jumlahKegiatan = (int) ($kegiatanCounts[$tim->id] ?? 0);
            $jumlahMitra = count($stat['mitra_ids']);
            $jumlahOrganik = count($stat['organik_ids']);

            return [
                'id' => $tim->id,
                'kode' => $tim->kode,
                'nama_tim' => $tim->nama,
                'ketua_tim' => $tim->ketua_tim ?: '-',
                'jumlah_rencana' => $jumlahRencana,
                'jumlah_kegiatan' => $jumlahKegiatan,
                'jumlah_penugasan' => $stat['total_penugasan'],
                'jumlah_mitra' => $jumlahMitra,
                'jumlah_organik' => $jumlahOrganik,
            ];
        })->values();

        $summary = [
            'total_tim' => $rekapRows->count(),
            'total_rencana' => $rekapRows->sum('jumlah_rencana'),
            'total_kegiatan' => $rekapRows->sum('jumlah_kegiatan'),
            'total_penugasan' => $rekapRows->sum('jumlah_penugasan'),
            'total_mitra' => $rekapRows->sum('jumlah_mitra'),
            'total_organik' => $rekapRows->sum('jumlah_organik'),
        ];

        return view('rekap-kegiatan.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'rekapRows' => $rekapRows,
            'summary' => $summary,
        ]);
    }
}
