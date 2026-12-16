<?php

namespace App\Http\Controllers\Api;

use App\Models\Penugasan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TugasController extends ApiController
{
    public function beranda(Request $request): JsonResponse
    {
        $user = $request->user();
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : null;
        $status = $request->input('status');
        $search = trim((string) $request->input('q'));

        [$rangeStart, $rangeEnd] = $this->range($tahun, $bulan);

        $yearPenugasans = $this->baseQuery($user->id, Carbon::create($tahun, 1, 1)->startOfYear(), Carbon::create($tahun, 12, 31)->endOfYear())
            ->get();

        $kpi = [
            'aktif' => $yearPenugasans->whereIn('status', ['Berjalan', 'Menunggu Verifikasi', 'Revisi'])->count(),
            'mendatang' => $yearPenugasans->where('status', 'Belum Mulai')->count(),
            'selesai' => $yearPenugasans->where('status', 'Selesai')->count(),
            'total' => $yearPenugasans->count(),
            'progres_rata' => $yearPenugasans->count()
                ? (int) round($yearPenugasans->avg(fn ($p) => (int) $p->progres_persen))
                : 0,
        ];

        $query = $this->baseQuery($user->id, $rangeStart, $rangeEnd);

        if ($status && $status !== 'Semua') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('subKegiatan', fn ($s) => $s->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('subKegiatan.periodeKegiatan.masterKegiatan', fn ($m) => $m
                        ->where('nama', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $penugasans = $query
            ->orderByRaw("CASE status
                WHEN 'Revisi' THEN 1
                WHEN 'Berjalan' THEN 2
                WHEN 'Belum Mulai' THEN 3
                WHEN 'Menunggu Verifikasi' THEN 4
                WHEN 'Selesai' THEN 5
                ELSE 6 END")
            ->orderBy('deadline_tugas')
            ->get();

        $laporanHariIni = \App\Models\LaporanKegiatan::query()
            ->with(['kunjungans', 'fotos'])
            ->where('user_id', $user->id)
            ->whereDate('tanggal', now()->toDateString())
            ->latest('id')
            ->first();

        return $this->ok([
            'user' => $this->userPayload($user->loadMissing(['timKerja', 'kecamatan'])),
            'kpi' => $kpi,
            'tugas' => $penugasans->map(fn (Penugasan $p) => $this->serialize($p, $user->id))->values(),
            'laporan_hari_ini' => $laporanHariIni ? $this->laporanRingkas($laporanHariIni) : null,
        ], [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'total' => $penugasans->count(),
        ]);
    }

    public function show(Request $request, Penugasan $penugasan): JsonResponse
    {
        abort_if($penugasan->user_id !== $request->user()->id, 403, 'Tugas ini bukan milik Anda.');

        $penugasan->load([
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'kecamatan',
            'alokasiTransports' => fn ($q) => $q->orderBy('hari_ke')->orderBy('tgl_tugas'),
        ]);

        $laporans = \App\Models\LaporanKegiatan::query()
            ->with(['kunjungans', 'fotos'])
            ->where('user_id', $request->user()->id)
            ->where('penugasan_id', $penugasan->id)
            ->latest('tanggal')
            ->limit(10)
            ->get();

        return $this->ok([
            'tugas' => $this->serialize($penugasan, $request->user()->id, true),
            'laporan' => $laporans->map(fn ($l) => $this->laporanRingkas($l))->values(),
        ]);
    }

    public function updateProgres(Request $request, Penugasan $penugasan): JsonResponse
    {
        abort_if($penugasan->user_id !== $request->user()->id, 403, 'Tugas ini bukan milik Anda.');

        $data = $request->validate([
            'realisasi_volume' => ['required', 'integer', 'min:0'],
            'progres_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'in:Belum Mulai,Berjalan,Menunggu Verifikasi'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $penugasan->update($data);

        return $this->ok([
            'tugas' => $this->serialize($penugasan->fresh(['subKegiatan.periodeKegiatan.masterKegiatan.timKerja', 'kecamatan', 'alokasiTransports']), $request->user()->id),
        ]);
    }

    /**
     * Daftar kegiatan (sub kegiatan) yang ditugaskan ke pengguna pada tahun tertentu.
     * Dipakai wizard "Pilih Kegiatan" di aplikasi Android.
     */
    public function kegiatan(Request $request): JsonResponse
    {
        $user = $request->user();
        $tahun = (int) $request->input('tahun', now()->year);

        $penugasans = Penugasan::with(['subKegiatan.periodeKegiatan.masterKegiatan.timKerja', 'kecamatan'])
            ->where('user_id', $user->id)
            ->where(function ($q) use ($tahun) {
                $start = Carbon::create($tahun, 1, 1)->startOfYear()->toDateString();
                $end = Carbon::create($tahun, 12, 31)->endOfYear()->toDateString();
                $q->whereBetween('deadline_tugas', [$start, $end])
                    ->orWhereHas('subKegiatan.periodeKegiatan', fn ($p) => $p
                        ->where('tgl_mulai', '<=', $end)
                        ->where('tgl_selesai', '>=', $start));
            })
            ->get();

        $grouped = $penugasans->groupBy('sub_kegiatan_id')->map(function ($rows) {
            /** @var Penugasan $first */
            $first = $rows->first();
            $sub = $first->subKegiatan;
            $periode = $sub?->periodeKegiatan;
            $master = $periode?->masterKegiatan;

            $mulai = $periode?->tgl_mulai;
            $selesai = $periode?->tgl_selesai;
            $today = now()->startOfDay();

            $status = 'Aktif';
            if ($mulai && $today->lt($mulai->copy()->startOfDay())) {
                $status = 'Mendatang';
            } elseif ($selesai && $today->gt($selesai->copy()->endOfDay())) {
                $status = 'Selesai';
            }

            return [
                'id' => $sub?->id,
                'nama' => $sub?->nama,
                'nama_kegiatan' => $master?->nama_lengkap ?: $master?->nama,
                'nama_kegiatan_singkat' => $master?->nama,
                'tim' => $master?->timKerja?->nama,
                'status' => $status,
                'penugasan_ids' => $rows->pluck('id')->values(),
                'periode' => [
                    'id' => $periode?->id,
                    'nama' => $periode?->nama_periode,
                    'mulai' => $mulai?->toDateString(),
                    'selesai' => $selesai?->toDateString(),
                ],
                'kecamatan' => $first->kecamatan?->nama,
                'wilayah' => $first->wilayah_tugas,
                'progres_persen' => (int) $rows->max('progres_persen'),
                'jumlah_penugasan' => $rows->count(),
            ];
        })->values();

        return $this->ok(['kegiatan' => $grouped], ['tahun' => $tahun, 'total' => $grouped->count()]);
    }

    private function baseQuery(int $userId, Carbon $start, Carbon $end)
    {
        $s = $start->toDateString();
        $e = $end->toDateString();

        return Penugasan::with([
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'kecamatan',
            'alokasiTransports' => fn ($q) => $q->orderBy('hari_ke')->orderBy('tgl_tugas'),
        ])
            ->where('user_id', $userId)
            ->where(function ($q) use ($s, $e) {
                $q->whereBetween('deadline_tugas', [$s, $e])
                    ->orWhereHas('subKegiatan.periodeKegiatan', fn ($pq) => $pq
                        ->where('tgl_mulai', '<=', $e)
                        ->where('tgl_selesai', '>=', $s))
                    ->orWhereHas('alokasiTransports', fn ($tq) => $tq->whereBetween('tgl_tugas', [$s, $e]));
            });
    }

    private function range(int $tahun, ?int $bulan): array
    {
        if ($bulan) {
            return [
                Carbon::create($tahun, $bulan, 1)->startOfMonth(),
                Carbon::create($tahun, $bulan, 1)->endOfMonth(),
            ];
        }

        return [
            Carbon::create($tahun, 1, 1)->startOfYear(),
            Carbon::create($tahun, 12, 31)->endOfYear(),
        ];
    }

    private function serialize(Penugasan $p, int $userId, bool $detail = false): array
    {
        $sub = $p->subKegiatan;
        $periode = $sub?->periodeKegiatan;
        $master = $periode?->masterKegiatan;
        $alokasis = $p->alokasiTransports;

        $laporanHariIni = \App\Models\LaporanKegiatan::query()
            ->where('user_id', $userId)
            ->where('penugasan_id', $p->id)
            ->whereDate('tanggal', now()->toDateString())
            ->latest('id')
            ->first();

        $jumlahHari = (int) ($p->jumlah_hari_transport ?: $alokasis->count());
        $lapangan = $jumlahHari > 0 || ! empty($p->wilayah_tugas) || $alokasis->isNotEmpty();

        $payload = [
            'id' => $p->id,
            'status' => $p->status,
            'progres_persen' => (int) $p->progres_persen,
            'target_volume' => (int) $p->target_volume,
            'realisasi_volume' => (int) $p->realisasi_volume,
            'satuan_volume' => $p->satuan_volume,
            'deadline' => $p->deadline_tugas?->toDateString(),
            'nama_kegiatan' => $master?->nama_lengkap ?: $master?->nama,
            'nama_kegiatan_singkat' => $master?->nama,
            'nama_sub_kegiatan' => $sub?->nama,
            'tim' => $master?->timKerja?->nama,
            'periode' => [
                'id' => $periode?->id,
                'nama' => $periode?->nama_periode,
                'mulai' => $periode?->tgl_mulai?->toDateString(),
                'selesai' => $periode?->tgl_selesai?->toDateString(),
            ],
            'kecamatan' => $p->kecamatan?->nama,
            'wilayah' => $p->wilayah_tugas ?: [],
            'jumlah_hari' => $jumlahHari,
            'jenis' => $lapangan ? 'lapangan' : 'kantor',
            'estimasi_jam' => $p->durasiJam(),
            'laporan_hari_ini' => $laporanHariIni ? $this->laporanRingkas($laporanHariIni) : null,
        ];

        if ($detail) {
            $payload['alokasi_transport'] = $alokasis->map(fn ($a) => [
                'id' => $a->id,
                'hari_ke' => (int) $a->hari_ke,
                'tgl_tugas' => $a->tgl_tugas?->toDateString(),
                'jenis_perjalanan' => $a->jenis_perjalanan,
                'asal' => $a->asal_perjalanan,
                'tujuan_luar_kab' => $a->tujuan_luar_kab,
                'nominal' => (float) $a->nominal,
                'status_spj' => $a->status_spj,
                'tujuan_terisi' => (bool) $a->tujuan_terisi,
            ])->values();
        }

        return $payload;
    }

    private function laporanRingkas(\App\Models\LaporanKegiatan $l): array
    {
        return [
            'id' => $l->id,
            'uuid' => $l->uuid,
            'tanggal' => $l->tanggal?->toDateString(),
            'jenis' => $l->jenis,
            'status' => $l->status,
            'progres_persen' => (int) $l->progres_persen,
            'total_kegiatan' => (int) $l->total_kegiatan,
            'total_foto' => (int) $l->total_foto,
            'dikirim_at' => $l->dikirim_at?->toIso8601String(),
        ];
    }
}
