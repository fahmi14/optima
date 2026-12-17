<?php

namespace App\Services;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MatriksJarakWaktu;
use App\Models\MisiLapangan;
use App\Models\MisiLapanganItem;
use App\Models\Pengaturan;
use App\Models\Penugasan;
use App\Models\PokItem;
use App\Models\SubKegiatan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MisiLapanganService
{
    public const OFFICE_IDDESA = '3307090011';
    public const OFFICE_LABEL = 'Kantor BPS Kab. Wonosobo (Rojoimo, Kec. Wonosobo)';

    public function penugasanOverlapsDate(Penugasan $p, ?string $targetDate): bool
    {
        if (!$targetDate) {
            return true;
        }
        $sub = $p->subKegiatan;
        $periode = $sub?->periodeKegiatan;
        $start = $sub?->tgl_mulai_tahapan?->format('Y-m-d') ?? $periode?->tgl_mulai?->format('Y-m-d');
        $end = $sub?->deadline_tahapan?->format('Y-m-d') ?? $p->deadline_tugas?->format('Y-m-d') ?? $periode?->tgl_selesai?->format('Y-m-d');

        if ($start && $targetDate < $start) {
            return false;
        }
        if ($end && $targetDate > $end) {
            return false;
        }

        return true;
    }

    public function resolveDesasForPenugasan(Penugasan $p, $allDesas, $allKecamatans): array
    {
        $level = strtolower((string) ($p->subKegiatan?->level_wilayah ?: $p->level_wilayah ?: 'kecamatan'));
        $labels = is_array($p->wilayah_tugas) ? $p->wilayah_tugas : [];

        $matchedDesas = collect();
        if ($level !== 'kecamatan' && !empty($labels)) {
            foreach ($labels as $lbl) {
                $lw = strtolower(trim((string) $lbl));
                if ($lw === '') {
                    continue;
                }
                foreach ($allDesas as $d) {
                    $dn = strtolower((string) $d->desa);
                    $kn = strtolower((string) ($d->kecamatan?->nama ?? ''));
                    if ($dn !== '' && str_contains($lw, $dn)) {
                        if ($kn === '' || str_contains($lw, $kn) || !str_contains($lw, 'kec')) {
                            $matchedDesas->push($d);
                        }
                    }
                }
            }
            $matchedDesas = $matchedDesas->unique('id')->values();
        }

        $needsConfirmation = ($level === 'kecamatan') || $matchedDesas->isEmpty();

        if ($needsConfirmation) {
            $kecIds = [];
            if ($p->kecamatan_id) {
                $kecIds[] = (int) $p->kecamatan_id;
            }
            foreach ($labels as $lbl) {
                $lw = strtolower((string) $lbl);
                foreach ($allKecamatans as $k) {
                    if (str_contains($lw, strtolower((string) $k->nama))) {
                        $kecIds[] = (int) $k->id;
                    }
                }
            }
            $kecIds = array_values(array_unique($kecIds));
            if (!empty($kecIds)) {
                $matchedDesas = $allDesas->whereIn('id_kec', $kecIds)->values();
            } else {
                $matchedDesas = $allDesas;
            }
        }

        return [
            'needs_confirmation' => $needsConfirmation,
            'desas' => $matchedDesas->map(fn (Desa $d) => [
                'iddesa' => $d->kd_desa,
                'nama' => $d->desa,
                'kecamatan' => $d->kecamatan?->nama ?? '-',
            ])->values()->all(),
        ];
    }

    public function buildTaskFormOptions(int $userId, ?string $targetDate = null): array
    {
        $penugasans = Penugasan::with([
            'kecamatan:id,kode,nama',
            'subKegiatan:id,periode_kegiatan_id,tim_kerja_id,nama,jenis_tahapan,level_wilayah,estimasi_jam_per_satuan,tgl_mulai_tahapan,deadline_tahapan,pok_transport_item_id',
            'subKegiatan.timKerja:id,nama,ketua_tim',
            'subKegiatan.pokTransportItem:id,kode_item,uraian_rincian,pagu',
            'subKegiatan.periodeKegiatan:id,master_kegiatan_id,nama_periode,tgl_mulai,tgl_selesai,pok_transport_item_id,translok_pok_item_ids',
            'subKegiatan.periodeKegiatan.masterKegiatan:id,nama,nama_lengkap,tim_kerja_id,tahun',
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja:id,nama,ketua_tim',
        ])
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        $allDesas = Desa::with('kecamatan:id,kode,nama')->orderBy('desa')->get();
        $allKecamatans = Kecamatan::all()->keyBy('id');

        $tasks = [];
        foreach ($penugasans as $p) {
            $sub = $p->subKegiatan;
            if (!$sub) {
                continue;
            }

            $wilayahList = array_values(array_filter(
                is_array($p->wilayah_tugas) ? $p->wilayah_tugas : [],
                fn ($w) => trim((string) $w) !== ''
            ));
            $isAllocated = ((int) $p->target_volume > 0) && ($p->kecamatan_id !== null || !empty($wilayahList));
            if (!$isAllocated) {
                continue;
            }

            if ((int) $p->jumlah_hari_transport <= 0) {
                continue;
            }

            if ($targetDate && !$this->penugasanOverlapsDate($p, $targetDate)) {
                continue;
            }

            $periode = $sub->periodeKegiatan;
            $master = $periode?->masterKegiatan;
            $timKerja = $sub->timKerja ?: $master?->timKerja;

            $budgetOptions = $this->resolveBudgetOptionsForSub($sub, $periode, $master, $timKerja, $p, $userId);
            if (empty($budgetOptions)) {
                continue;
            }

            $desaInfo = $this->resolveDesasForPenugasan($p, $allDesas, $allKecamatans);

            $tasks[] = [
                'penugasan_id' => $p->id,
                'sub_kegiatan_id' => $sub->id,
                'kegiatan_nama' => $master?->nama_lengkap ?: ($master?->nama ?? '-'),
                'periode_nama' => $periode?->nama_periode ?? '-',
                'tahapan_nama' => $sub->nama,
                'jenis_tahapan' => $sub->jenis_tahapan,
                'level_wilayah' => $sub->level_wilayah ?: $p->level_wilayah ?: 'kecamatan',
                'target_volume' => (int) $p->target_volume,
                'satuan_volume' => $p->satuan_volume ?: 'Dokumen',
                'estimasi_jam_per_satuan' => (float) ($sub->estimasi_jam_per_satuan ?: 1),
                'tgl_mulai' => $sub->tgl_mulai_tahapan?->format('Y-m-d') ?? $periode?->tgl_mulai?->format('Y-m-d') ?? '',
                'tgl_selesai' => $sub->deadline_tahapan?->format('Y-m-d') ?? $p->deadline_tugas?->format('Y-m-d') ?? $periode?->tgl_selesai?->format('Y-m-d') ?? '',
                'overlaps_date' => true,
                'tim_kerja_id' => $timKerja?->id,
                'tim_kerja_nama' => $timKerja?->nama ?? '-',
                'ketua_tim' => $timKerja?->ketua_tim ?: '-',
                'needs_desa_confirmation' => $desaInfo['needs_confirmation'],
                'desas' => $desaInfo['desas'],
                'budget_options' => $budgetOptions,
            ];
        }

        return $tasks;
    }

    public function resolveBudgetOptionsForSub(SubKegiatan $sub, $periode, $master, $timKerja, ?Penugasan $penugasan = null, ?int $userId = null): array
    {
        $budgetOptions = [];
        $pokIds = [];
        if ($sub->pok_transport_item_id) {
            $pokIds[] = (int) $sub->pok_transport_item_id;
        }
        if ($periode && is_array($periode->translok_pok_item_ids)) {
            foreach ($periode->translok_pok_item_ids as $pid) {
                $pokIds[] = (int) $pid;
            }
        }
        if ($periode && $periode->pok_transport_item_id) {
            $pokIds[] = (int) $periode->pok_transport_item_id;
        }
        $pokIds = array_values(array_unique(array_filter($pokIds)));

        $kuotaHari = (int) ($penugasan?->jumlah_hari_transport ?? 0);
        $terpakaiHari = 0;
        if ($userId) {
            $terpakaiHari = MisiLapangan::where('user_id', $userId)
                ->where('sumber_anggaran_sub_kegiatan_id', $sub->id)
                ->whereIn('status', ['Menunggu Persetujuan', 'Disetujui'])
                ->count();
        }
        $sisaKuota = max(0, $kuotaHari - $terpakaiHari);

        if (!empty($pokIds)) {
            $pokModels = PokItem::whereIn('id', $pokIds)->get();
            foreach ($pokModels as $pok) {
                $budgetOptions[] = [
                    'key' => $sub->id . ':' . $pok->id,
                    'pok_item_id' => $pok->id,
                    'sub_kegiatan_id' => $sub->id,
                    'tim_kerja_id' => $timKerja?->id,
                    'tim_kerja_nama' => $timKerja?->nama ?? '-',
                    'ketua_tim' => $timKerja?->ketua_tim ?: '-',
                    'kuota_hari' => $kuotaHari,
                    'terpakai_hari' => $terpakaiHari,
                    'sisa_kuota_hari' => $sisaKuota,
                    'label' => "{$pok->uraian_rincian} — " . ($master?->nama_lengkap ?: $master?->nama) . " ({$sub->nama}) • Sisa Kuota: {$sisaKuota}/{$kuotaHari} hr",
                ];
            }
        }

        return $budgetOptions;
    }

    public function computeMissionChain(array $items, int $userId, ?string $targetDate = null): array
    {
        $penugasanIds = collect($items)->pluck('penugasan_id')->map(fn ($id) => (int) $id)->unique()->all();
        $penugasanMap = Penugasan::with(['subKegiatan.periodeKegiatan.masterKegiatan'])
            ->where('user_id', $userId)
            ->whereIn('id', $penugasanIds)
            ->get()
            ->keyBy('id');

        $desaCodes = collect($items)->pluck('desa_iddesa')->push(self::OFFICE_IDDESA)->unique()->values()->all();
        $desasMap = Desa::with('kecamatan')->whereIn('kd_desa', $desaCodes)->get()->keyBy('kd_desa');

        $legs = [];
        $resolvedItems = [];
        $totalJarak = 0.0;
        $totalTravelTime = 0.0;
        $totalWorkTime = 0.0;
        $prevId = self::OFFICE_IDDESA;
        $prevLabel = self::OFFICE_LABEL;

        foreach ($items as $idx => $item) {
            $p = $penugasanMap->get((int) $item['penugasan_id']);
            if (!$p || !$p->subKegiatan) {
                return ['ok' => false, 'message' => 'Penugasan tidak ditemukan atau bukan milik Anda.'];
            }
            if ($targetDate && !$this->penugasanOverlapsDate($p, $targetDate)) {
                return ['ok' => false, 'message' => 'Terdapat kegiatan yang di luar rentang tanggal Misi Lapangan.'];
            }

            $desaId = trim((string) $item['desa_iddesa']);
            $desaModel = $desasMap->get($desaId);
            $desaLabel = $desaModel
                ? "Desa {$desaModel->desa}, Kec. " . ($desaModel->kecamatan?->nama ?? '-')
                : $desaId;

            $dist = 0.0;
            $time = 0.0;
            if ($prevId !== $desaId) {
                $pair = MatriksJarakWaktu::where('asal_iddesa', $prevId)
                    ->where('tujuan_iddesa', $desaId)
                    ->first();
                $dist = $pair ? (float) $pair->jarak_km : 0.0;
                $time = $pair ? (float) $pair->waktu_tempuh_jam : 0.0;
            }

            $sub = $p->subKegiatan;
            $master = $sub->periodeKegiatan?->masterKegiatan;
            $jumlahSatuan = max(1, (int) $item['jumlah_satuan']);
            $estPerSatuan = (float) ($sub->estimasi_jam_per_satuan ?: 1);
            $workTime = round($jumlahSatuan * $estPerSatuan, 2);

            $totalJarak += $dist;
            $totalTravelTime += $time;
            $totalWorkTime += $workTime;

            $legs[] = [
                'urutan' => $idx + 1,
                'tipe' => 'perjalanan_dan_kerja',
                'dari' => $prevLabel,
                'ke' => $desaLabel,
                'kegiatan' => ($master?->nama_lengkap ?: $master?->nama) . ' — ' . $sub->nama,
                'jarak_km' => round($dist, 2),
                'waktu_perjalanan_jam' => round($time, 2),
                'jumlah_satuan' => $jumlahSatuan,
                'estimasi_jam_per_satuan' => $estPerSatuan,
                'waktu_kerja_jam' => $workTime,
            ];

            $resolvedItems[] = [
                'penugasan_id' => $p->id,
                'sub_kegiatan_id' => $sub->id,
                'desa_iddesa' => $desaId,
                'desa_nama' => $desaModel?->desa ?? $desaId,
                'kecamatan_nama' => $desaModel?->kecamatan?->nama ?? '-',
                'jumlah_satuan' => $jumlahSatuan,
                'estimasi_jam_per_satuan' => $estPerSatuan,
                'total_jam_kerja' => $workTime,
            ];

            $prevId = $desaId;
            $prevLabel = $desaLabel;
        }

        $retDist = 0.0;
        $retTime = 0.0;
        if ($prevId !== self::OFFICE_IDDESA) {
            $retPair = MatriksJarakWaktu::where('asal_iddesa', $prevId)
                ->where('tujuan_iddesa', self::OFFICE_IDDESA)
                ->first();
            $retDist = $retPair ? (float) $retPair->jarak_km : 0.0;
            $retTime = $retPair ? (float) $retPair->waktu_tempuh_jam : 0.0;
        }

        $totalJarak += $retDist;
        $totalTravelTime += $retTime;

        $legs[] = [
            'urutan' => count($legs) + 1,
            'tipe' => 'pulang',
            'dari' => $prevLabel,
            'ke' => self::OFFICE_LABEL,
            'kegiatan' => 'Kembali ke Kantor',
            'jarak_km' => round($retDist, 2),
            'waktu_perjalanan_jam' => round($retTime, 2),
            'jumlah_satuan' => 0,
            'estimasi_jam_per_satuan' => 0,
            'waktu_kerja_jam' => 0,
        ];

        $totalWaktu = round($totalTravelTime + $totalWorkTime, 2);
        $minJam = (float) Pengaturan::get('min_jam_misi_lapangan', 5);
        $tarif = (float) Pengaturan::get('tarif_transport_misi_lapangan', 170000);

        return [
            'ok' => true,
            'total_jarak_km' => round($totalJarak, 2),
            'total_waktu_perjalanan_jam' => round($totalTravelTime, 2),
            'total_waktu_pekerjaan_jam' => round($totalWorkTime, 2),
            'total_waktu_jam' => $totalWaktu,
            'min_jam' => $minJam,
            'tarif_transport' => $tarif,
            'memenuhi_syarat' => $totalWaktu >= $minJam,
            'legs' => $legs,
            'resolved_items' => $resolvedItems,
        ];
    }

    public function saveMission(int $userId, string $tanggal, string $sumberAnggaranKey, array $items, ?MisiLapangan $existing = null): array
    {
        $tanggalNorm = Carbon::parse($tanggal)->format('Y-m-d');

        if ($existing && $existing->status === 'Disetujui') {
            return ['ok' => false, 'status' => 422, 'message' => 'Misi Lapangan yang sudah disetujui tidak dapat diubah.'];
        }

        $calc = $this->computeMissionChain($items, $userId, $tanggalNorm);
        if (!$calc['ok']) {
            return ['ok' => false, 'status' => 422, 'message' => $calc['message'] ?? 'Perhitungan gagal.'];
        }
        if (!$calc['memenuhi_syarat']) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => sprintf('Total waktu misi (%.2f jam) belum memenuhi syarat minimal %.1f jam.', $calc['total_waktu_jam'], $calc['min_jam']),
            ];
        }

        $parts = explode(':', $sumberAnggaranKey);
        $budgetSubId = (int) ($parts[0] ?? 0);
        $budgetPokId = (int) ($parts[1] ?? 0);
        $budgetSub = SubKegiatan::with(['periodeKegiatan.masterKegiatan'])->find($budgetSubId);
        $budgetPok = PokItem::find($budgetPokId);
        if (!$budgetSub || !$budgetPok) {
            return ['ok' => false, 'status' => 422, 'message' => 'Sumber anggaran tidak valid atau belum disandingkan pada tahapan.'];
        }

        // Validasi kuota hari translok pada penugasan tahapan sumber anggaran
        $budgetPenugasan = Penugasan::where('user_id', $userId)
            ->where('sub_kegiatan_id', $budgetSub->id)
            ->first();
        $kuotaHari = (int) ($budgetPenugasan?->jumlah_hari_transport ?? 0);
        $terpakaiHari = MisiLapangan::where('user_id', $userId)
            ->where('sumber_anggaran_sub_kegiatan_id', $budgetSub->id)
            ->whereIn('status', ['Menunggu Persetujuan', 'Disetujui'])
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->count();

        if ($kuotaHari <= 0 || $terpakaiHari >= $kuotaHari) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => "Kuota translok Anda pada tahapan {$budgetSub->nama} sudah habis ({$terpakaiHari}/{$kuotaHari} hari).",
            ];
        }

        $approverTimId = $budgetSub->tim_kerja_id ?: $budgetSub->periodeKegiatan?->masterKegiatan?->tim_kerja_id;

        $saved = DB::transaction(function () use ($existing, $userId, $tanggalNorm, $budgetPok, $budgetSub, $approverTimId, $calc) {
            $payload = [
                'user_id' => $userId,
                'tanggal_misi' => $tanggalNorm,
                'sumber_anggaran_pok_item_id' => $budgetPok->id,
                'sumber_anggaran_sub_kegiatan_id' => $budgetSub->id,
                'approver_tim_kerja_id' => $approverTimId,
                'asal_iddesa' => self::OFFICE_IDDESA,
                'asal_label' => self::OFFICE_LABEL,
                'total_jarak_km' => $calc['total_jarak_km'],
                'total_waktu_perjalanan_jam' => $calc['total_waktu_perjalanan_jam'],
                'total_waktu_pekerjaan_jam' => $calc['total_waktu_pekerjaan_jam'],
                'total_waktu_jam' => $calc['total_waktu_jam'],
                'memenuhi_syarat' => $calc['memenuhi_syarat'],
                'nominal_transport' => $calc['tarif_transport'],
                'status' => 'Menunggu Persetujuan',
                'approved_by' => null,
                'approved_at' => null,
                'catatan_approval' => null,
                'rute_ringkasan' => $calc['legs'],
            ];

            if ($existing) {
                $existing->update($payload);
                $existing->items()->delete();
                $misi = $existing;
            } else {
                $misi = MisiLapangan::create($payload);
            }

            foreach ($calc['resolved_items'] as $idx => $item) {
                MisiLapanganItem::create([
                    'misi_lapangan_id' => $misi->id,
                    'penugasan_id' => $item['penugasan_id'],
                    'sub_kegiatan_id' => $item['sub_kegiatan_id'],
                    'desa_iddesa' => $item['desa_iddesa'],
                    'desa_nama' => $item['desa_nama'],
                    'kecamatan_nama' => $item['kecamatan_nama'],
                    'jumlah_satuan' => $item['jumlah_satuan'],
                    'estimasi_jam_per_satuan' => $item['estimasi_jam_per_satuan'],
                    'total_jam_kerja' => $item['total_jam_kerja'],
                    'urutan' => $idx + 1,
                ]);
            }

            return $misi->load(['items.penugasan.subKegiatan.periodeKegiatan.masterKegiatan', 'pokItem', 'approverTimKerja']);
        });

        return ['ok' => true, 'misi' => $saved];
    }
}
