<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class WorkloadService
{
    /**
     * Hitung jumlah hari kerja (Senin - Jumat) dalam satu bulan kalender.
     */
    public function getHariKerjaBulan(?Carbon $date = null): int
    {
        $date = $date ? $date->copy() : now();
        $start = $date->copy()->startOfMonth();
        $end = $date->copy()->endOfMonth();

        $hariKerja = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            if (!$cursor->isWeekend()) {
                $hariKerja++;
            }
            $cursor->addDay();
        }

        return max(1, $hariKerja);
    }

    /**
     * Hitung total kuota jam kerja per bulan (8 jam x jumlah hari kerja per bulan).
     */
    public function getTotalJamKerjaBulan(?Carbon $date = null): float
    {
        $hariKerja = $this->getHariKerjaBulan($date);
        $jamPerHari = (float) Pengaturan::get('jam_kerja_per_hari', 8);

        return round($hariKerja * $jamPerHari, 1);
    }

    /**
     * Ambil batas SBML per bulan berdasarkan tipe petugas (organik/mitra)
     * dan kategori tahapan (pendataan/pengawasan/pengolahan).
     */
    public function getSbmlLimit(string $tipe = 'mitra', string $kategori = 'pendataan'): float
    {
        $tipe = $tipe === 'organik' ? 'organik' : 'mitra';
        $kategori = in_array($kategori, ['pendataan', 'pengawasan', 'pengolahan'], true) ? $kategori : 'pendataan';

        $fallback = Pengaturan::get('sbml_mitra_per_bulan', 4000000);

        return (float) Pengaturan::get("sbml_{$tipe}_{$kategori}", $fallback);
    }

    /**
     * Ambil batas SBML per bulan untuk mitra (dapat diupdate admin).
     */
    public function getSbmlMitra(?string $kategori = 'pendataan'): float
    {
        return $this->getSbmlLimit('mitra', $kategori ?? 'pendataan');
    }

    /**
     * Hitung beban kerja aktif seorang pegawai/mitra per bulan.
     * Menggunakan akumulasi jam kerja dan indikator SBML / Jam Kerja.
     */
    public function calculateUserWorkload(User $user, ?Carbon $month = null, ?string $kategoriSbml = null): array
    {
        $month = $month ? $month->copy() : now();
        $startOfMonth = $month->copy()->startOfMonth()->startOfDay();
        $endOfMonth = $month->copy()->endOfMonth()->startOfDay();

        $allTasks = $user->relationLoaded('penugasans')
            ? $user->penugasans
            : $user->penugasans()->with('subKegiatan.periodeKegiatan')->get();

        // Filter tugas yang overlap dengan bulan ini dan hitung proporsi hari per bulan
        $monthTasks = collect();
        $totalJam = 0.0;

        foreach ($allTasks as $task) {
            $ratio = $this->calculateTaskMonthlyRatio($task, $startOfMonth, $endOfMonth);
            if ($ratio > 0) {
                $monthTasks->push($task);
                $totalJam += $task->durasiJam() * $ratio;
            }
        }

        $totalJam = round($totalJam, 1);
        $totalHonor = (float) $monthTasks->sum(function ($t) {
            if ($t->honor_total && (float) $t->honor_total > 0) {
                return (float) $t->honor_total;
            }
            $satuanHonor = (float) ($t->honor_satuan ?: ($t->subKegiatan?->honor_per_satuan ?? 0));
            return $satuanHonor * (int) $t->target_volume;
        });

        $totalTranslok = (float) $user->alokasiTransports()
            ->where('status_spj', '!=', 'Ditolak')
            ->whereBetween('tgl_tugas', [$startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')])
            ->sum('nominal');

        $hariKerja = $this->getHariKerjaBulan($month);
        $kuotaJam = $this->getTotalJamKerjaBulan($month);
        $resolvedKategori = $kategoriSbml ?: ($monthTasks->first()?->subKegiatan?->kategori_sbml ?: 'pendataan');
        $sbml = $this->getSbmlLimit($user->tipe ?? 'mitra', $resolvedKategori);

        $persentaseJam = $kuotaJam > 0 ? round(($totalJam / $kuotaJam) * 100, 1) : 0;
        $persentaseHonor = $sbml > 0 ? round(($totalHonor / $sbml) * 100, 1) : 0;
        $persentaseTranslok = $sbml > 0 ? round(($totalTranslok / $sbml) * 100, 1) : 0;

        $isJamAman = $totalJam <= $kuotaJam;
        $isHonorAman = ($user->tipe === 'mitra') ? ($totalHonor <= $sbml) : true;

        if ($user->tipe === 'mitra') {
            if (!$isJamAman || !$isHonorAman) {
                $status = 'Overload';
                $warna = 'merah';
                $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                $barClass = 'bg-rose-500';
            } elseif ($persentaseJam > 80 || $persentaseHonor > 80) {
                $status = 'Mendekati Batas';
                $warna = 'kuning';
                $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                $barClass = 'bg-amber-500';
            } else {
                $status = 'Aman';
                $warna = 'hijau';
                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                $barClass = 'bg-emerald-500';
            }
        } else {
            // Organik: indikator utama jam kerja
            if (!$isJamAman) {
                $status = 'Overload';
                $warna = 'merah';
                $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                $barClass = 'bg-rose-500';
            } elseif ($persentaseJam > 80) {
                $status = 'Padat';
                $warna = 'kuning';
                $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                $barClass = 'bg-amber-500';
            } else {
                $status = 'Aman';
                $warna = 'hijau';
                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                $barClass = 'bg-emerald-500';
            }
        }

        return [
            'total_poin' => (int) round($totalJam), // kompatibilitas
            'total_jam' => $totalJam,
            'kuota_jam' => $kuotaJam,
            'hari_kerja' => $hariKerja,
            'persentase_jam' => $persentaseJam,
            'is_jam_aman' => $isJamAman,

            'total_honor' => $totalHonor,
            'total_translok' => $totalTranslok,
            'sbml' => $sbml,
            'persentase_honor' => $persentaseHonor,
            'persentase_translok' => $persentaseTranslok,
            'is_honor_aman' => $isHonorAman,

            'kapasitas_maks' => (int) $kuotaJam,
            'persentase' => $persentaseJam,
            'bar_persen' => min(100, $persentaseJam),
            'jumlah_tugas_aktif' => $monthTasks->where('status', '!=', 'Selesai')->count(),
            'status' => $status,
            'warna' => $warna,
            'badge_class' => $badgeClass,
            'bar_class' => $barClass,
        ];
    }

    /**
     * Hitung proporsi hari tugas pada bulan tertentu jika rentang tanggal melintasi >1 bulan.
     */
    private function calculateTaskMonthlyRatio(object $task, Carbon $startOfMonth, Carbon $endOfMonth): float
    {
        $periode = $task->subKegiatan?->periodeKegiatan;
        $deadline = $task->deadline_tugas ? Carbon::parse($task->deadline_tugas)->startOfDay() : null;

        $taskStart = $periode?->tgl_mulai
            ? Carbon::parse($periode->tgl_mulai)->startOfDay()
            : $deadline?->copy();
        $taskEnd = $deadline?->copy()
            ?? ($periode?->tgl_selesai ? Carbon::parse($periode->tgl_selesai)->startOfDay() : null);

        if (!$taskStart && !$taskEnd) {
            return $task->status !== 'Selesai' ? 1.0 : 0.0;
        }

        if (!$taskStart) {
            $taskStart = $taskEnd->copy();
        }
        if (!$taskEnd) {
            $taskEnd = $taskStart->copy();
        }
        if ($taskStart->gt($taskEnd)) {
            $taskStart = $taskEnd->copy();
        }

        $overlapStart = $taskStart->gt($startOfMonth) ? $taskStart : $startOfMonth;
        $overlapEnd = $taskEnd->lt($endOfMonth) ? $taskEnd : $endOfMonth;

        if ($overlapStart->gt($overlapEnd)) {
            return 0.0;
        }

        $totalDays = max(1, (int) $taskStart->diffInDays($taskEnd) + 1);
        $overlapDays = (int) $overlapStart->diffInDays($overlapEnd) + 1;

        return $overlapDays / $totalDays;
    }

    /**
     * Ambil peta beban kerja seluruh pegawai/mitra dengan filter opsional.
     */
    public function getWorkloadMap(?int $timKerjaId = null, ?string $tipe = null, ?Carbon $month = null): Collection
    {
        $query = User::with(['timKerja', 'kecamatan', 'penugasans.subKegiatan.periodeKegiatan'])->orderBy('name');

        if ($timKerjaId) {
            $query->where('tim_kerja_id', $timKerjaId);
        }

        if ($tipe && in_array($tipe, ['organik', 'mitra'], true)) {
            $query->where('tipe', $tipe);
        }

        return $query->get()->map(function (User $user) use ($month) {
            return [
                'user' => $user,
                'workload' => $this->calculateUserWorkload($user, $month),
            ];
        })->sortByDesc(fn ($item) => $item['workload']['persentase'])->values();
    }
}
