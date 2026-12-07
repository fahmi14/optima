<?php

namespace App\Services;

use App\Models\MasterKegiatan;
use App\Models\Penugasan;
use App\Models\PeriodeKegiatan;
use App\Models\RencanaKegiatan;
use App\Models\SubKegiatan;
use App\Models\TimKerja;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RencanaSyncService
{
    /**
     * Kirim satu RencanaKegiatan ke Kegiatan & Penugasan
     * (MasterKegiatan -> PeriodeKegiatan -> SubKegiatan -> Penugasan starter).
     *
     * @return array{master_created: bool, petugas_added: int, master: MasterKegiatan}
     */
    public function syncRencanaToKegiatan(RencanaKegiatan $rencana): array
    {
        $rencana->loadMissing('users:id,name,tipe');

        return DB::transaction(function () use ($rencana) {
            $masterCreated = false;
            $master = null;

            if ($rencana->master_kegiatan_id) {
                $master = MasterKegiatan::find($rencana->master_kegiatan_id);
            }

            if (! $master) {
                $master = MasterKegiatan::query()
                    ->where('nama', $rencana->nama_kegiatan)
                    ->where('tahun', $rencana->tahun)
                    ->first();
            }

            $fallbackTimId = $rencana->tim_kerja_id ?: TimKerja::query()->orderBy('id')->value('id');

            if (! $master) {
                $master = MasterKegiatan::create([
                    'tim_kerja_id' => $fallbackTimId,
                    'nama' => $rencana->nama_kegiatan,
                    'nama_lengkap' => $rencana->nama_lengkap,
                    'tahun' => $rencana->tahun,
                    'deskripsi' => null,
                ]);
                $masterCreated = true;
            } else {
                $updates = [];
                if ($master->nama !== $rencana->nama_kegiatan) {
                    $updates['nama'] = $rencana->nama_kegiatan;
                }
                if ($rencana->nama_lengkap !== null && $master->nama_lengkap !== $rencana->nama_lengkap) {
                    $updates['nama_lengkap'] = $rencana->nama_lengkap;
                }
                if ($rencana->tim_kerja_id && (int) $master->tim_kerja_id !== (int) $rencana->tim_kerja_id) {
                    $updates['tim_kerja_id'] = $rencana->tim_kerja_id;
                }
                if (! empty($updates)) {
                    $master->update($updates);
                }
            }

            if ((int) $rencana->master_kegiatan_id !== (int) $master->id) {
                $rencana->update(['master_kegiatan_id' => $master->id]);
            }

            // Pastikan minimal ada 1 PeriodeKegiatan
            $periode = $master->periodes()->orderBy('id')->first();

            if (! $periode) {
                $periode = PeriodeKegiatan::create([
                    'master_kegiatan_id' => $master->id,
                    'nama_periode' => 'Periode 1 (silahkan edit)',
                    'tgl_mulai' => null,
                    'tgl_selesai' => null,
                    'pagu_transport' => 0,
                    'pagu_honor' => 0,
                ]);
            }

            // Tahapan (SubKegiatan) dikosongkan agar user menginput tahapan terlebih dahulu sebelum distribusi petugas
            return [
                'master_created' => $masterCreated,
                'petugas_added' => 0,
                'master' => $master,
            ];
        });
    }

    /**
     * Sinkronkan perubahan dari MasterKegiatan (nama, tim, periode, dan alokasi petugas di Penugasan)
     * kembali ke RencanaKegiatan.
     */
    public function syncMasterToRencana(MasterKegiatan $master, bool $createIfMissing = false): ?RencanaKegiatan
    {
        $master->load([
            'periodes' => fn ($q) => $q->orderBy('tgl_mulai'),
            'periodes.subKegiatans.penugasans:id,sub_kegiatan_id,user_id',
        ]);

        return DB::transaction(function () use ($master, $createIfMissing) {
            $rencana = RencanaKegiatan::query()
                ->where('master_kegiatan_id', $master->id)
                ->first();

            if (! $rencana) {
                $rencana = RencanaKegiatan::query()
                    ->where('nama_kegiatan', $master->nama)
                    ->where('tahun', $master->tahun)
                    ->first();
            }

            if (! $rencana && ! $createIfMissing) {
                return null;
            }

            $firstPeriode = $master->periodes->first();
            $lastPeriode = $master->periodes->last();
            $bulanMulai = $firstPeriode?->tgl_mulai ? (int) $firstPeriode->tgl_mulai->month : ($rencana?->bulan_mulai ?? 1);
            $bulanSelesai = $lastPeriode?->tgl_selesai ? (int) $lastPeriode->tgl_selesai->month : ($rencana?->bulan_selesai ?? $bulanMulai);
            if ($bulanSelesai < $bulanMulai) {
                $bulanSelesai = $bulanMulai;
            }

            if (! $rencana) {
                $rencana = RencanaKegiatan::create([
                    'nama_kegiatan' => $master->nama,
                    'nama_lengkap' => $master->nama_lengkap,
                    'tahun' => (int) $master->tahun,
                    'bulan_mulai' => $bulanMulai,
                    'bulan_selesai' => $bulanSelesai,
                    'tim_kerja_id' => $master->tim_kerja_id,
                    'master_kegiatan_id' => $master->id,
                    'created_by' => Auth::id(),
                ]);
            } else {
                $rencana->update([
                    'nama_kegiatan' => $master->nama,
                    'nama_lengkap' => $master->nama_lengkap ?? $rencana->nama_lengkap,
                    'tahun' => (int) $master->tahun,
                    'bulan_mulai' => $bulanMulai,
                    'bulan_selesai' => $bulanSelesai,
                    'tim_kerja_id' => $master->tim_kerja_id,
                    'master_kegiatan_id' => $master->id,
                ]);
            }

            $allocatedUserIds = $master->periodes
                ->flatMap(fn ($p) => $p->subKegiatans)
                ->flatMap(fn ($s) => $s->penugasans)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            // Jika sudah ada penugasan di Kegiatan & Penugasan, sesuaikan daftar petugas di Rencana Kegiatan
            if (! empty($allocatedUserIds) || $rencana->wasRecentlyCreated === false) {
                if (! empty($allocatedUserIds)) {
                    $rencana->users()->sync($allocatedUserIds);
                } elseif ($master->periodes->flatMap(fn ($p) => $p->subKegiatans)->isNotEmpty()) {
                    // Jika sub kegiatan ada namun semua penugasan dihapus, kosongkan alokasi rencana
                    $rencana->users()->sync([]);
                }
            }

            return $rencana;
        });
    }
}
