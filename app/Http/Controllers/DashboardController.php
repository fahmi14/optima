<?php

namespace App\Http\Controllers;

use App\Models\AlokasiTransport;
use App\Models\Kecamatan;
use App\Models\MasterKegiatan;
use App\Models\MisiLapangan;
use App\Models\Penugasan;
use App\Models\PeriodeKegiatan;
use App\Models\TimKerja;
use App\Models\User;
use App\Services\WorkloadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    public function __construct(
        private readonly WorkloadService $workloadService
    ) {}

    public function index(Request $request): View
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['organik', 'mitra'])) {
            $rawUserTasks = Penugasan::with(['subKegiatan.periodeKegiatan'])
                ->where('user_id', $user->id)
                ->get(['id', 'sub_kegiatan_id', 'status', 'deadline_tugas']);

            $aktifTasks = $rawUserTasks->where('status', '!=', 'Selesai');
            $totalTugasAktif = $aktifTasks->count();
            $tugasMendekatiDeadline = $aktifTasks->filter(function ($t) {
                return $t->deadline_tugas
                    && $t->deadline_tugas->isBetween(today(), today()->addDays(3));
            })->count();
            $tugasOverdue = $aktifTasks->filter(function ($t) {
                return $t->deadline_tugas && $t->deadline_tugas->lt(today());
            })->count();

            $workload = $this->workloadService->calculateUserWorkload($user);
            $totalHakTransport = (float) $user->alokasiTransports()
                ->where('status_spj', '!=', 'Ditolak')
                ->sum('nominal');

            $bulanIniStart = now()->startOfMonth()->toDateString();
            $bulanIniEnd = now()->endOfMonth()->toDateString();
            $misiBulanIniList = MisiLapangan::with([
                'items.penugasan.subKegiatan.periodeKegiatan.masterKegiatan',
                'approverTimKerja:id,nama',
            ])
                ->where('user_id', $user->id)
                ->where('status', '!=', 'Ditolak')
                ->whereBetween('tanggal_misi', [$bulanIniStart, $bulanIniEnd])
                ->orderByDesc('tanggal_misi')
                ->orderByDesc('id')
                ->get();

            $misiBulanIniCount = $misiBulanIniList->count();
            $totalWaktuBulanIniJam = round((float) $misiBulanIniList->sum('total_waktu_jam'), 2);
            $totalJarakBulanIniKm = round((float) $misiBulanIniList->sum('total_jarak_km'), 2);
            $totalNominalMisiBulanIni = (float) $misiBulanIniList
                ->where('memenuhi_syarat', true)
                ->sum('nominal_transport');

            return view('dashboard-pegawai', [
                'totalTugasAktif' => $totalTugasAktif,
                'tugasMendekatiDeadline' => $tugasMendekatiDeadline,
                'tugasOverdue' => $tugasOverdue,
                'workload' => $workload,
                'totalHakTransport' => $totalHakTransport,
                'misiBulanIniCount' => $misiBulanIniCount,
                'totalWaktuBulanIniJam' => $totalWaktuBulanIniJam,
                'totalJarakBulanIniKm' => $totalJarakBulanIniKm,
                'totalNominalMisiBulanIni' => $totalNominalMisiBulanIni,
                'misiBulanIniList' => $misiBulanIniList,
                'bulanLabel' => now()->translatedFormat('F Y'),
            ]);
        }

        $timKerjaId = $request->filled('tim_kerja_id') ? (int) $request->tim_kerja_id : null;
        $kecamatanId = $request->filled('kecamatan_id') ? (int) $request->kecamatan_id : null;
        $bulanFilter = $request->filled('bulan') ? Carbon::createFromFormat('Y-m', $request->bulan) : now();

        $startOfMonth = $bulanFilter->copy()->startOfMonth();
        $endOfMonth = $bulanFilter->copy()->endOfMonth();

        // 4 Card Statistik Utama Bulan Ini
        $periodesBulanIni = PeriodeKegiatan::with([
            'masterKegiatan',
            'subKegiatans.penugasans.user:id,tipe',
            'alokasiTransports.user:id,tipe',
        ])
            ->whereDate('tgl_mulai', '<=', $endOfMonth->format('Y-m-d'))
            ->whereDate('tgl_selesai', '>=', $startOfMonth->format('Y-m-d'))
            ->when($timKerjaId, fn ($q) => $q->whereHas('masterKegiatan', fn ($mq) => $mq->where('tim_kerja_id', $timKerjaId)))
            ->get();

        $jumlahKegiatanBulanIni = $periodesBulanIni->pluck('master_kegiatan_id')->unique()->count();

        $allPenugasansBulan = $periodesBulanIni
            ->flatMap(fn ($p) => $p->subKegiatans)
            ->flatMap(fn ($s) => $s->penugasans);

        $totalPaguHonor = (float) $periodesBulanIni->sum('pagu_honor');
        $totalHonorTeralokasi = (float) $allPenugasansBulan->sum(function ($t) {
            if ($t->honor_total && (float) $t->honor_total > 0) {
                return (float) $t->honor_total;
            }
            $satuan = (float) ($t->honor_satuan ?: ($t->subKegiatan?->honor_per_satuan ?? 0));
            return $satuan * (int) $t->target_volume;
        });
        $persenSerapanHonor = $totalPaguHonor > 0
            ? min(100, round(($totalHonorTeralokasi / $totalPaguHonor) * 100, 1))
            : ($totalHonorTeralokasi > 0 ? 100 : 0);

        $allTransloksBulan = $periodesBulanIni
            ->flatMap(fn ($p) => $p->alokasiTransports)
            ->where('status_spj', '!=', 'Ditolak');

        $totalPaguTranslok = (float) $periodesBulanIni->sum('pagu_transport');
        $totalTranslokTeralokasi = (float) $allTransloksBulan->sum('nominal');
        $persenSerapanTranslok = $totalPaguTranslok > 0
            ? min(100, round(($totalTranslokTeralokasi / $totalPaguTranslok) * 100, 1))
            : ($totalTranslokTeralokasi > 0 ? 100 : 0);

        $petugasUsersBulan = $allPenugasansBulan->pluck('user')
            ->merge($allTransloksBulan->pluck('user'))
            ->filter()
            ->unique('id');
        $petugasOrganikBulanIni = $petugasUsersBulan->where('tipe', 'organik')->count();
        $petugasMitraBulanIni = $petugasUsersBulan->where('tipe', 'mitra')->count();

        // Card Tambahan: Pegawai Organik yang Sudah Teralokasi Translok Tetapi Belum Input Tujuan/Tanggal di Tugas Saya
        $organikBelumInputTranslok = AlokasiTransport::with([
            'user.timKerja',
            'periodeKegiatan.masterKegiatan',
            'penugasan.subKegiatan',
        ])
            ->where('status_spj', '!=', 'Ditolak')
            ->where(function ($q) {
                $q->where('tujuan_terisi', false)->orWhereNull('tgl_tugas');
            })
            ->whereHas('user', function ($uq) use ($timKerjaId) {
                $uq->where('tipe', 'organik')
                    ->when($timKerjaId, fn ($tq) => $tq->where('tim_kerja_id', $timKerjaId));
            })
            ->orderBy('user_id')
            ->orderBy('hari_ke')
            ->get()
            ->groupBy(fn ($al) => $al->user_id . '-' . ($al->penugasan_id ?? '0'))
            ->map(function ($items) {
                $first = $items->first();
                return [
                    'user_name' => $first->user?->name ?? '-',
                    'tim_kerja' => $first->user?->timKerja?->nama ?? '-',
                    'kegiatan' => $first->periodeKegiatan?->masterKegiatan?->nama ?? '-',
                    'tahapan' => $first->penugasan?->subKegiatan?->nama ?? '-',
                    'jumlah_hari' => $items->count(),
                    'hari_list' => $items->pluck('hari_ke')->filter()->implode(', '),
                ];
            })
            ->values();

        $sbmlLimit = $this->workloadService->getSbmlMitra();
        $kuotaJamBulan = $this->workloadService->getTotalJamKerjaBulan($bulanFilter);

        $organikCount = User::where('tipe', 'organik')
            ->when($timKerjaId, fn($q) => $q->where('tim_kerja_id', $timKerjaId))
            ->count();
        $mitraCount = User::where('tipe', 'mitra')->count();

        // 3. JADWAL TURUN LAPANGAN GROUPING PER KEGIATAN DENGAN INFO PETUGAS & WILAYAH
        $jadwalQuery = AlokasiTransport::with([
            'user',
            'kecamatan',
            'periodeKegiatan.masterKegiatan.timKerja',
            'penugasan.subKegiatan',
            'penugasan.pengawas:id,name',
        ])
        ->where('status_spj', '!=', 'Ditolak')
        ->whereBetween('tgl_tugas', [$startOfMonth, $endOfMonth])
        ->orderBy('tgl_tugas');

        if ($kecamatanId) {
            $jadwalQuery->where('kecamatan_id', $kecamatanId);
        }

        $allJadwal = $jadwalQuery->get();

        // Grouping per kegiatan (Master Kegiatan + Nama Tahapan)
        $groupedJadwalLapangan = $allJadwal->groupBy(function ($item) {
            $keg = $item->periodeKegiatan?->masterKegiatan?->nama ?? 'Kegiatan Lapangan';
            $tahap = $item->penugasan?->subKegiatan?->nama ?? 'Pendataan';
            return "{$keg} - {$tahap}";
        })->map(function ($items, $key) {
            return [
                'nama_group' => $key,
                'total_turlap' => $items->count(),
                'items' => $items,
            ];
        });

        $kegiatans = MasterKegiatan::with([
            'timKerja',
            'periodes.subKegiatans.penugasans',
            'periodes.alokasiTransports',
        ])->latest()->get();

        $timKerjas = TimKerja::orderBy('nama')->get();
        $kecamatans = Kecamatan::orderBy('nama')->get();

        return view('dashboard', compact(
            'jumlahKegiatanBulanIni',
            'totalPaguHonor',
            'totalHonorTeralokasi',
            'persenSerapanHonor',
            'totalPaguTranslok',
            'totalTranslokTeralokasi',
            'persenSerapanTranslok',
            'petugasOrganikBulanIni',
            'petugasMitraBulanIni',
            'organikBelumInputTranslok',
            'organikCount',
            'mitraCount',
            'groupedJadwalLapangan',
            'sbmlLimit',
            'kuotaJamBulan',
            'kegiatans',
            'timKerjas',
            'kecamatans',
            'timKerjaId',
            'kecamatanId',
            'bulanFilter'
        ));
    }

    public function bebanOrganikData(Request $request): JsonResponse
    {
        return $this->buildBebanData($request, 'organik');
    }

    public function bebanMitraData(Request $request): JsonResponse
    {
        return $this->buildBebanData($request, 'mitra');
    }

    private function buildBebanData(Request $request, string $tipe): JsonResponse
    {
        $timKerjaId = $request->filled('tim_kerja_id') ? (int) $request->tim_kerja_id : null;
        $bulanFilter = $request->filled('bulan') ? Carbon::createFromFormat('Y-m', $request->bulan) : now();

        $users = User::with(['timKerja', 'kecamatan', 'penugasans.subKegiatan.periodeKegiatan'])
            ->where('tipe', $tipe)
            ->when($tipe === 'organik' && $timKerjaId, fn ($q) => $q->where('tim_kerja_id', $timKerjaId))
            ->get();

        $rows = $users->map(function (User $u) use ($bulanFilter, $tipe) {
            $w = $this->workloadService->calculateUserWorkload($u, $bulanFilter);

            return [
                'id' => $u->id,
                'nama' => $u->name,
                'id_sobat' => $u->id_sobat ?? '-',
                'info_unit' => $tipe === 'organik'
                    ? ($u->timKerja?->nama ?? 'Lintas Tim')
                    : ('Kec. ' . ($u->kecamatan?->nama ?? '-')),
                'jumlah_tugas_aktif' => (int) $w['jumlah_tugas_aktif'],
                'total_jam' => (float) $w['total_jam'],
                'kuota_jam' => (float) $w['kuota_jam'],
                'persentase_jam' => (float) $w['persentase_jam'],
                'bar_persen' => (float) $w['bar_persen'],
                'bar_class' => $w['bar_class'],
                'badge_class' => $w['badge_class'],
                'status' => $w['status'],
            ];
        })->sortByDesc('total_jam')->values();

        return DataTables::collection($rows)->toJson();
    }

    public function alokasiHonorData(Request $request): JsonResponse
    {
        $bulanFilter = $request->filled('bulan') ? Carbon::createFromFormat('Y-m', $request->bulan) : now();
        $startOfMonth = $bulanFilter->copy()->startOfMonth();
        $endOfMonth = $bulanFilter->copy()->endOfMonth();
        $sbmlLimit = $this->workloadService->getSbmlMitra();

        $mitraUsers = User::with([
            'kecamatan',
            'penugasans.subKegiatan.periodeKegiatan.masterKegiatan',
        ])
            ->where('tipe', 'mitra')
            ->where(function ($uq) use ($startOfMonth, $endOfMonth) {
                $uq->whereHas('penugasans', function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->where(function ($subQ) use ($startOfMonth, $endOfMonth) {
                        $subQ->whereBetween('deadline_tugas', [$startOfMonth, $endOfMonth])
                            ->orWhere(function ($activeQ) {
                                $activeQ->whereNull('deadline_tugas')->where('status', '!=', 'Selesai');
                            });
                    });
                })->orWhereHas('alokasiTransports', function ($tq) use ($startOfMonth, $endOfMonth) {
                    $tq->where('status_spj', '!=', 'Ditolak')
                        ->whereBetween('tgl_tugas', [$startOfMonth, $endOfMonth]);
                });
            })
            ->get();

        $rows = $mitraUsers->map(function (User $u) use ($bulanFilter, $startOfMonth, $endOfMonth, $sbmlLimit) {
            $w = $this->workloadService->calculateUserWorkload($u, $bulanFilter);

            $tasks = $u->penugasans->filter(function ($t) use ($startOfMonth, $endOfMonth) {
                if ($t->deadline_tugas) {
                    return $t->deadline_tugas->between($startOfMonth, $endOfMonth);
                }
                return $t->status !== 'Selesai';
            })->map(function ($t) {
                $satuanHonor = (float) ($t->honor_satuan ?: ($t->subKegiatan?->honor_per_satuan ?? 0));
                $honorTotal = (float) ($t->honor_total ?: ($satuanHonor * (int) $t->target_volume));
                return [
                    'kegiatan' => $t->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? 'Kegiatan',
                    'tahapan' => $t->subKegiatan?->nama ?? 'Tahapan',
                    'target' => $t->target_volume . ' ' . $t->satuan_volume,
                    'honor' => $honorTotal,
                    'deadline' => $t->deadline_tugas ? $t->deadline_tugas->format('d/m/Y') : '-',
                    'status' => $t->status,
                ];
            })->values();

            $isOverSbml = $w['total_honor'] > $sbmlLimit;
            $isWarningSbml = !$isOverSbml && $w['persentase_honor'] >= 80;

            return [
                'id' => $u->id,
                'nama' => $u->name,
                'id_sobat' => $u->id_sobat ?? '-',
                'kecamatan_nama' => $u->kecamatanAsalNama(),
                'jumlah_tahapan' => $tasks->count(),
                'total_honor' => (float) $w['total_honor'],
                'persentase_honor' => (float) $w['persentase_honor'],
                'is_over_sbml' => $isOverSbml,
                'is_warning_sbml' => $isWarningSbml,
                'selisih_sbml' => $isOverSbml ? ($w['total_honor'] - $sbmlLimit) : 0,
                'detail_payload' => [
                    'user' => [
                        'id' => $u->id,
                        'name' => $u->name,
                        'id_sobat' => $u->id_sobat,
                        'kecamatan' => $u->tipe === 'organik'
                            ? ['nama' => 'Wonosobo']
                            : ($u->kecamatan ? ['nama' => $u->kecamatan->nama] : null),
                    ],
                    'workload' => $w,
                    'tasks' => $tasks,
                ],
            ];
        })->sortByDesc('total_honor')->values();

        return DataTables::collection($rows)->toJson();
    }

    public function kegiatanSaya(Request $request): View
    {
        $user = auth()->user();

        $filter = $request->input('filter', 'aktif');
        if (!in_array($filter, ['aktif', 'mendatang', 'selesai', 'semua'], true)) {
            $filter = 'aktif';
        }

        $tahun = $request->input('tahun');
        $tglMulaiFilter = $request->input('tgl_mulai');
        $tglSelesaiFilter = $request->input('tgl_selesai');
        $search = trim((string) $request->input('search', ''));

        $rawUserTasks = Penugasan::with([
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'kecamatan',
            'alokasiTransports',
        ])
            ->where('user_id', $user->id)
            ->orderByRaw('deadline_tugas IS NULL, deadline_tugas ASC')
            ->get();

        $tahunList = $rawUserTasks
            ->map(fn ($t) => $t->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $allUserTasks = $rawUserTasks->filter(function ($t) use ($tahun, $tglMulaiFilter, $tglSelesaiFilter, $search) {
            $kegTahun = (string) ($t->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun ?? '');
            if ($tahun && $kegTahun !== (string) $tahun) {
                return false;
            }

            $start = $t->subKegiatan?->periodeKegiatan?->tgl_mulai?->format('Y-m-d')
                ?? $t->deadline_tugas?->format('Y-m-d');
            $end = $t->subKegiatan?->periodeKegiatan?->tgl_selesai?->format('Y-m-d')
                ?? $t->deadline_tugas?->format('Y-m-d')
                ?? $start;

            if ($tglMulaiFilter || $tglSelesaiFilter) {
                if (!$start && !$end) {
                    return false;
                }
                $s = $start ?: $end;
                $e = $end ?: $start;
                if ($tglMulaiFilter && $e < $tglMulaiFilter) {
                    return false;
                }
                if ($tglSelesaiFilter && $s > $tglSelesaiFilter) {
                    return false;
                }
            }

            if ($search !== '') {
                $haystack = mb_strtolower(trim(
                    ($t->subKegiatan?->nama ?? '') . ' ' .
                    ($t->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') . ' ' .
                    ($t->subKegiatan?->periodeKegiatan?->nama_periode ?? '') . ' ' .
                    ($t->kecamatan?->nama ?? '')
                ));
                if (!str_contains($haystack, mb_strtolower($search))) {
                    return false;
                }
            }

            return true;
        })->values();

        $aktifTasks = $allUserTasks->where('status', '!=', 'Selesai');
        $mendatangTasks = $allUserTasks->filter(function ($t) {
            $tglMulai = $t->subKegiatan?->periodeKegiatan?->tgl_mulai;
            return $t->status === 'Belum Mulai' || ($tglMulai && $tglMulai->gt(today()));
        });
        $selesaiTasks = $allUserTasks->where('status', 'Selesai');

        $tugasList = match ($filter) {
            'mendatang' => $mendatangTasks->values(),
            'selesai' => $selesaiTasks->values(),
            'semua' => $allUserTasks->values(),
            default => $aktifTasks->values(),
        };

        // Link Misi Lapangan yang sudah dibuat per penugasan_id
        $misiByPenugasan = \App\Models\MisiLapanganItem::with('misiLapangan:id,user_id,tanggal_misi,status,total_jarak_km,total_waktu_jam,nominal_transport,memenuhi_syarat')
            ->whereIn('penugasan_id', $rawUserTasks->pluck('id'))
            ->whereHas('misiLapangan', fn ($q) => $q->where('user_id', $user->id))
            ->get()
            ->groupBy('penugasan_id')
            ->map(fn ($items) => $items->pluck('misiLapangan')->filter()->unique('id')->sortByDesc('tanggal_misi')->values());

        $totalHakTransport = (float) $user->alokasiTransports()
            ->where('status_spj', '!=', 'Ditolak')
            ->sum('nominal');

        return view('kegiatan-saya', [
            'tugasAktif' => $tugasList,
            'misiByPenugasan' => $misiByPenugasan,
            'filter' => $filter,
            'tahunList' => $tahunList,
            'tahun' => $tahun,
            'tglMulai' => $tglMulaiFilter,
            'tglSelesai' => $tglSelesaiFilter,
            'search' => $search,
            'countAktif' => $aktifTasks->count(),
            'countMendatang' => $mendatangTasks->count(),
            'countSelesai' => $selesaiTasks->count(),
            'totalHakTransport' => $totalHakTransport,
        ]);
    }
}
