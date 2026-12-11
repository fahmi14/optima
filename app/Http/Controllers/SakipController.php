<?php

namespace App\Http\Controllers;

use App\Models\MasterKegiatan;
use App\Models\PeriodeKegiatan;
use App\Models\SakipProgres;
use App\Models\TimKerja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SakipController extends Controller
{
    public function monitoring(Request $request)
    {
        $years = MasterKegiatan::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');

        $selectedTahun = $request->filled('tahun')
            ? $request->integer('tahun')
            : ($years->first() ?? (int) date('Y'));

        $timKerjas = TimKerja::orderBy('nama')->get(['id', 'nama', 'kode']);

        $viewMode = $request->input('view_mode', 'grouping') === 'tanggal' ? 'tanggal' : 'grouping';
        $sortDir = $request->input('sort_dir', 'asc') === 'desc' ? 'desc' : 'asc';
        $selectedTriwulan = $request->filled('triwulan') ? $request->integer('triwulan') : null;

        $items = $this->loadPeriodeItems($request, $selectedTahun);

        $summary = [
            'total_kegiatan' => $items->count(),
            'belum_dimulai' => $items->where('status', 'Belum')->count(),
            'sedang_berjalan' => $items->where('status', 'Sedang')->count(),
            'selesai' => $items->where('status', 'Sudah')->count(),
            'risiko_teridentifikasi' => $items->filter(fn ($i) => $i['has_risiko'])->count(),
            'risiko_tinggi_ekstrem' => $items->filter(fn ($i) => $i['has_risiko'] && ($i['skor_risiko'] ?? 0) >= 10)->count(),
            'mitigasi_belum_selesai' => $items->filter(fn ($i) => $i['has_risiko'] && $i['status_mitigasi'] !== 'sudah')->count(),
            'mitigasi_tuntas' => $items->filter(fn ($i) => $i['has_risiko'] && $i['status_mitigasi'] === 'sudah')->count(),
        ];

        $registerRisiko = $items->filter(fn ($i) => $i['has_risiko'])->values();

        if ($viewMode === 'tanggal') {
            $items = $sortDir === 'desc'
                ? $items->sortByDesc(fn ($i) => $i['sort_date'] . '|' . mb_strtolower($i['nama_singkat']))->values()
                : $items->sortBy(fn ($i) => $i['sort_date'] . '|' . mb_strtolower($i['nama_singkat']))->values();
        }

        $groupedItems = $items->groupBy('master_kegiatan_id')->values();

        return view('sakip.monitoring', compact(
            'items',
            'groupedItems',
            'registerRisiko',
            'summary',
            'years',
            'timKerjas',
            'selectedTahun',
            'selectedTriwulan',
            'viewMode',
            'sortDir'
        ));
    }

    public function inputProgres(Request $request)
    {
        $years = MasterKegiatan::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');

        $selectedTahun = $request->filled('tahun')
            ? $request->integer('tahun')
            : ($years->first() ?? (int) date('Y'));

        $timKerjas = TimKerja::orderBy('nama')->get(['id', 'nama', 'kode']);
        $items = $this->loadPeriodeItems($request, $selectedTahun);
        $skalaLabels = SakipProgres::SKALA_LABELS;
        $statusMitigasiLabels = SakipProgres::STATUS_MITIGASI_LABELS;
        $selectedPeriodeId = $request->integer('periode_id') ?: null;

        return view('sakip.input_progres', compact(
            'items',
            'years',
            'timKerjas',
            'selectedTahun',
            'skalaLabels',
            'statusMitigasiLabels',
            'selectedPeriodeId'
        ));
    }

    public function saveProgres(Request $request, PeriodeKegiatan $periode)
    {
        $data = $request->validate([
            'kendala' => ['required', 'string'],
            'solusi' => ['required', 'string'],
            'link_bukti_dukung' => ['nullable', 'string', 'max:500'],
            'uraian_risiko' => ['required', 'string'],
            'penyebab_risiko' => ['required', 'string'],
            'dampak_risiko' => ['required', 'string'],
            'kemungkinan' => ['required', 'integer', 'min:1', 'max:5'],
            'dampak' => ['required', 'integer', 'min:1', 'max:5'],
            'rencana_mitigasi' => ['required', 'string'],
            'pic_mitigasi' => ['required', 'string', 'max:150'],
            'batas_waktu_mitigasi' => ['required', 'date'],
            'status_mitigasi' => ['required', 'in:belum,sedang,sudah'],
            'kemungkinan_setelah' => ['nullable', 'integer', 'min:1', 'max:5'],
            'dampak_setelah' => ['nullable', 'integer', 'min:1', 'max:5'],
            'realisasi_mitigasi' => ['required', 'string'],
        ], [
            'required' => ':attribute wajib diisi.',
        ], [
            'kendala' => 'Kendala',
            'solusi' => 'Solusi / Tindak Lanjut',
            'uraian_risiko' => 'Uraian Risiko',
            'penyebab_risiko' => 'Penyebab Risiko',
            'dampak_risiko' => 'Dampak Risiko',
            'kemungkinan' => 'Kemungkinan (1–5)',
            'dampak' => 'Dampak (1–5)',
            'rencana_mitigasi' => 'Mitigasi / Rencana Pengendalian',
            'pic_mitigasi' => 'PIC Mitigasi',
            'batas_waktu_mitigasi' => 'Batas Waktu Mitigasi',
            'status_mitigasi' => 'Status Mitigasi',
            'realisasi_mitigasi' => 'Realisasi Pengendalian / Bukti Mitigasi',
        ]);

        $kemungkinan = isset($data['kemungkinan']) ? (int) $data['kemungkinan'] : null;
        $dampak = isset($data['dampak']) ? (int) $data['dampak'] : null;
        $skorRisiko = ($kemungkinan && $dampak) ? ($kemungkinan * $dampak) : null;

        $kemungkinanSetelah = $kemungkinan;
        $dampakSetelah = $dampak;
        $skorSetelah = $skorRisiko;

        SakipProgres::updateOrCreate(
            ['periode_kegiatan_id' => $periode->id],
            [
                'kendala' => $data['kendala'] ?? null,
                'solusi' => $data['solusi'] ?? null,
                'link_bukti_dukung' => $data['link_bukti_dukung'] ?? null,
                'uraian_risiko' => $data['uraian_risiko'] ?? null,
                'penyebab_risiko' => $data['penyebab_risiko'] ?? null,
                'dampak_risiko' => $data['dampak_risiko'] ?? null,
                'kemungkinan' => $kemungkinan,
                'dampak' => $dampak,
                'skor_risiko' => $skorRisiko,
                'rencana_mitigasi' => $data['rencana_mitigasi'] ?? null,
                'pic_mitigasi' => $data['pic_mitigasi'] ?? null,
                'batas_waktu_mitigasi' => $data['batas_waktu_mitigasi'] ?? null,
                'status_mitigasi' => $data['status_mitigasi'] ?? 'belum',
                'kemungkinan_setelah' => $kemungkinanSetelah,
                'dampak_setelah' => $dampakSetelah,
                'skor_setelah_mitigasi' => $skorSetelah,
                'realisasi_mitigasi' => $data['realisasi_mitigasi'] ?? null,
                'updated_by' => auth()->id(),
            ]
        );

        $nama = ($periode->masterKegiatan?->nama ?? 'Kegiatan') . ' - ' . $periode->nama_periode;
        return back()->with('success', "Progres & manajemen risiko SAKIP untuk {$nama} berhasil disimpan.");
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadPeriodeItems(Request $request, int $selectedTahun): Collection
    {
        $masterQuery = MasterKegiatan::query()
            ->with('timKerja:id,nama,kode')
            ->select(['id', 'tim_kerja_id', 'nama', 'nama_lengkap', 'tahun']);

        if ($selectedTahun > 0) {
            $masterQuery->where('tahun', $selectedTahun);
        }
        if ($request->filled('tim_kerja_id')) {
            $masterQuery->where('tim_kerja_id', $request->integer('tim_kerja_id'));
        }
        if ($request->filled('search')) {
            $s = '%' . trim((string) $request->input('search')) . '%';
            $masterQuery->where(function ($subQ) use ($s) {
                $subQ->where('nama', 'like', $s)
                    ->orWhere('nama_lengkap', 'like', $s);
            });
        }

        $masters = $masterQuery->get()->keyBy('id');
        if ($masters->isEmpty()) {
            return collect();
        }

        $periodes = PeriodeKegiatan::query()
            ->select(['id', 'master_kegiatan_id', 'nama_periode', 'tgl_mulai', 'tgl_selesai'])
            ->with([
                'subKegiatans:id,periode_kegiatan_id,jenis_tahapan,tgl_mulai_tahapan,deadline_tahapan',
                'sakipProgres',
            ])
            ->whereIn('master_kegiatan_id', $masters->keys()->all())
            ->get()
            ->sortBy([
                fn (PeriodeKegiatan $p) => mb_strtolower($masters->get($p->master_kegiatan_id)?->nama ?? ''),
                fn (PeriodeKegiatan $p) => $p->id,
            ])
            ->values();

        $today = Carbon::today();

        $mapped = $periodes->map(function (PeriodeKegiatan $p) use ($today, $masters) {
            $master = $masters->get($p->master_kegiatan_id);
            $calc = $this->calculatePeriodeProgress($p->subKegiatans, $today);
            $sp = $p->sakipProgres;
            $hasRisiko = $sp && trim((string) $sp->uraian_risiko) !== '';
            $skorRisiko = $sp?->skor_risiko;
            $skorSetelah = $sp?->skor_setelah_mitigasi;

            $tglMulai = $p->tgl_mulai ?: $p->subKegiatans->pluck('tgl_mulai_tahapan')->filter()->sort()->first();
            $tglSelesai = $p->tgl_selesai ?: $p->subKegiatans->pluck('deadline_tahapan')->filter()->sortDesc()->first();
            if ($tglMulai && $tglSelesai) {
                $rentangTanggal = $tglMulai->translatedFormat('d M Y') . ' – ' . $tglSelesai->translatedFormat('d M Y');
            } elseif ($tglMulai) {
                $rentangTanggal = 'Mulai ' . $tglMulai->translatedFormat('d M Y');
            } elseif ($tglSelesai) {
                $rentangTanggal = 's.d. ' . $tglSelesai->translatedFormat('d M Y');
            } else {
                $rentangTanggal = 'Rentang tanggal belum diatur';
            }

            $timNama = $master?->timKerja?->nama ?? '';
            [$twStart, $twEnd] = $this->detectTriwulanRange($tglMulai, $tglSelesai, (string) $p->nama_periode);
            $twLabel = $twStart
                ? ($twStart === $twEnd ? "TW {$twStart}" : "TW {$twStart}–{$twEnd}")
                : '-';

            return [
                'periode_id' => $p->id,
                'master_kegiatan_id' => $p->master_kegiatan_id,
                'nama_kegiatan' => $master?->nama_lengkap ?: ($master?->nama ?? '-'),
                'nama_singkat' => $master?->nama ?? '-',
                'nama_periode' => $p->nama_periode,
                'rentang_tanggal' => $rentangTanggal,
                'tgl_selesai_raw' => $tglSelesai ? $tglSelesai->format('Y-m-d') : '',
                'sort_date' => ($tglMulai ?: $tglSelesai)?->format('Y-m-d') ?? '9999-12-31',
                'triwulan_start' => $twStart,
                'triwulan_end' => $twEnd,
                'triwulan_label' => $twLabel,
                'tahun' => $master?->tahun,
                'tim_nama' => $timNama !== '' ? $timNama : '-',
                'tim_nama_raw' => $timNama,
                'tim_inisial' => $master?->timKerja?->kode ?? '',
                'progres_persen' => $calc['progres_persen'],
                'status' => $calc['status'],
                'breakdown' => $calc['breakdown'],
                'sakip' => $sp,
                'has_risiko' => $hasRisiko,
                'skor_risiko' => $skorRisiko,
                'level_risiko' => SakipProgres::levelFromScore($skorRisiko),
                'skor_setelah' => $skorSetelah,
                'level_setelah' => SakipProgres::levelFromScore($skorSetelah),
                'status_mitigasi' => $sp?->status_mitigasi ?: 'belum',
            ];
        });

        if ($request->filled('triwulan')) {
            $tw = $request->integer('triwulan');
            if ($tw >= 1 && $tw <= 4) {
                $mapped = $mapped->filter(function ($item) use ($tw) {
                    $s = $item['triwulan_start'];
                    $e = $item['triwulan_end'];
                    if ($s === null || $e === null) {
                        return false;
                    }
                    // Masuk pada triwulan N, ATAU dari triwulan sebelumnya (< N) yang sudah selesai
                    $inQuarter = ($tw >= $s && $tw <= $e);
                    $carryOverDone = ($e < $tw && $item['status'] === 'Sudah');
                    return $inQuarter || $carryOverDone;
                })->values();
            }
        }

        if ($request->filled('status')) {
            $filterStatus = (string) $request->input('status');
            $mapped = $mapped->where('status', $filterStatus)->values();
        }

        return $mapped;
    }

    /**
     * @return array{0: ?int, 1: ?int}
     */
    private function detectTriwulanRange(?Carbon $tglMulai, ?Carbon $tglSelesai, string $namaPeriode): array
    {
        if ($tglMulai || $tglSelesai) {
            $s = ($tglMulai ?: $tglSelesai)->quarter;
            $e = ($tglSelesai ?: $tglMulai)->quarter;
            if ($e < $s) {
                $e = $s;
            }
            return [$s, $e];
        }

        $lower = mb_strtolower($namaPeriode);
        if (preg_match('/(?:triwulan|tw)\s*([1-4])/i', $lower, $m)) {
            $q = (int) $m[1];
            return [$q, $q];
        }
        $monthMap = [
            'januari' => 1, 'februari' => 1, 'maret' => 1,
            'april' => 2, 'mei' => 2, 'juni' => 2,
            'juli' => 3, 'agustus' => 3, 'september' => 3,
            'oktober' => 4, 'november' => 4, 'desember' => 4,
        ];
        foreach ($monthMap as $name => $q) {
            if (str_contains($lower, $name)) {
                return [$q, $q];
            }
        }

        return [null, null];
    }

    /**
     * Hitung progres & status berdasarkan rentang tanggal tahapan yang dikelompokkan per jenis_tahapan.
     *
     * @param Collection<int, \App\Models\SubKegiatan> $subKegiatans
     * @return array{progres_persen: float, status: string, breakdown: array<int, array<string, mixed>>}
     */
    private function calculatePeriodeProgress(Collection $subKegiatans, Carbon $today): array
    {
        if ($subKegiatans->isEmpty()) {
            return [
                'progres_persen' => 0.0,
                'status' => 'Belum',
                'breakdown' => [],
            ];
        }

        $groups = $subKegiatans->groupBy(fn ($s) => trim((string) ($s->jenis_tahapan ?: 'Lainnya')));
        $groupCount = $groups->count();
        $groupWeight = 100.0 / $groupCount;

        $totalProgress = 0.0;
        $breakdown = [];
        $allDone = true;
        $allNotStarted = true;

        foreach ($groups as $jenis => $subs) {
            $totalInGroup = $subs->count();
            $doneInGroup = 0;

            foreach ($subs as $sub) {
                $start = $sub->tgl_mulai_tahapan ? $sub->tgl_mulai_tahapan->copy()->startOfDay() : null;
                $end = $sub->deadline_tahapan ? $sub->deadline_tahapan->copy()->startOfDay() : null;

                // Melewati rentang waktu (today > deadline_tahapan) -> dianggap selesai
                $isDone = $end !== null && $today->gt($end);

                // Masuk rentang waktu -> today >= start (atau start null dan end >= today)
                $hasStarted = false;
                if ($isDone) {
                    $hasStarted = true;
                } elseif ($start !== null && $today->gte($start)) {
                    $hasStarted = true;
                } elseif ($start === null && $end !== null && $today->gte($end)) {
                    $hasStarted = true;
                }

                if ($isDone) {
                    $doneInGroup++;
                } else {
                    $allDone = false;
                }

                if ($hasStarted) {
                    $allNotStarted = false;
                }
            }

            $groupContrib = ($doneInGroup / $totalInGroup) * $groupWeight;
            $totalProgress += $groupContrib;

            $breakdown[] = [
                'jenis' => $jenis,
                'done' => $doneInGroup,
                'total' => $totalInGroup,
                'weight' => round($groupWeight, 1),
                'contrib' => round($groupContrib, 1),
            ];
        }

        $status = 'Sedang';
        if ($allDone) {
            $status = 'Sudah';
        } elseif ($allNotStarted) {
            $status = 'Belum';
        }

        return [
            'progres_persen' => round($totalProgress, 1),
            'status' => $status,
            'breakdown' => $breakdown,
        ];
    }
}
