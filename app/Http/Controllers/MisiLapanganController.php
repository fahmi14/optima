<?php

namespace App\Http\Controllers;

use App\Models\AlokasiTransport;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MatriksJarakWaktu;
use App\Models\MisiLapangan;
use App\Models\MisiLapanganItem;
use App\Models\Pengaturan;
use App\Models\Penugasan;
use App\Models\PokItem;
use App\Models\SubKegiatan;
use App\Services\MisiLapanganService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MisiLapanganController extends Controller
{
    public const OFFICE_IDDESA = '3307090011';
    public const OFFICE_LABEL = 'Kantor BPS Kab. Wonosobo (Rojoimo, Kec. Wonosobo)';

    public function index(): View
    {
        $auth = auth()->user();

        $myMisis = MisiLapangan::with([
            'items.penugasan.subKegiatan.periodeKegiatan.masterKegiatan',
            'pokItem',
            'subKegiatan.pokTransportItem',
            'subKegiatan.periodeKegiatan.masterKegiatan',
            'approverTimKerja',
            'approver:id,name',
        ])
            ->where('user_id', $auth->id)
            ->orderByDesc('tanggal_misi')
            ->orderByDesc('id')
            ->get();

        $canApprove = $auth->isAdmin() || $auth->hasRole('katim');
        $pendingApprovals = collect();
        if ($canApprove) {
            $approvalQuery = MisiLapangan::with([
                'user:id,name,nip,role',
                'items.penugasan.subKegiatan.periodeKegiatan.masterKegiatan',
                'pokItem',
                'subKegiatan.pokTransportItem',
                'subKegiatan.periodeKegiatan.masterKegiatan',
                'approverTimKerja',
            ])->orderByRaw("CASE WHEN status = 'Menunggu Persetujuan' THEN 0 ELSE 1 END")
              ->orderByDesc('tanggal_misi')
              ->orderByDesc('id');

            if (!$auth->isAdmin()) {
                $managedIds = $auth->managedTimKerjaIds();
                $approvalQuery->whereIn('approver_tim_kerja_id', empty($managedIds) ? [0] : $managedIds);
            }

            $pendingApprovals = $approvalQuery->get();
        }

        $tarifTransport = (float) Pengaturan::get('tarif_transport_misi_lapangan', 170000);
        $minJam = (float) Pengaturan::get('min_jam_misi_lapangan', 5);

        return view('misi-lapangan.index', compact(
            'myMisis',
            'pendingApprovals',
            'canApprove',
            'tarifTransport',
            'minJam'
        ));
    }

    public function formOptions(Request $request, MisiLapanganService $misiService): JsonResponse
    {
        $auth = auth()->user();
        $tanggal = $request->input('tanggal_misi');
        $targetDate = $tanggal ? Carbon::parse($tanggal)->format('Y-m-d') : null;

        return response()->json([
            'ok' => true,
            'office' => [
                'iddesa' => MisiLapanganService::OFFICE_IDDESA,
                'label' => MisiLapanganService::OFFICE_LABEL,
            ],
            'tasks' => $misiService->buildTaskFormOptions($auth->id, $targetDate),
        ]);
    }

    public function calculate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.penugasan_id' => ['required', 'integer', 'exists:penugasans,id'],
            'items.*.desa_iddesa' => ['required', 'string', 'max:15'],
            'items.*.jumlah_satuan' => ['required', 'integer', 'min:1'],
        ]);

        $calc = $this->computeMissionChain($data['items'], auth()->id());

        return response()->json($calc);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_misi' => ['required', 'date'],
            'sumber_anggaran_key' => ['required', 'string'], // format: "{sub_kegiatan_id}:{pok_item_id}"
            'items' => ['required', 'array', 'min:1'],
            'items.*.penugasan_id' => ['required', 'integer', 'exists:penugasans,id'],
            'items.*.desa_iddesa' => ['required', 'string', 'max:15'],
            'items.*.jumlah_satuan' => ['required', 'integer', 'min:1'],
        ]);

        $auth = auth()->user();
        $tanggal = Carbon::parse($data['tanggal_misi'])->format('Y-m-d');

        // Cek double SPJ pada tanggal yang sama
        $conflict = AlokasiTransport::where('user_id', $auth->id)
            ->whereDate('tgl_tugas', $tanggal)
            ->where('status_spj', '!=', 'Ditolak')
            ->exists();
        if ($conflict) {
            return response()->json([
                'ok' => false,
                'message' => 'Anda sudah memiliki alokasi transport/SPJ pada tanggal ' . Carbon::parse($tanggal)->format('d/m/Y') . '.',
            ], 422);
        }

        $res = app(MisiLapanganService::class)->saveMission($auth->id, $tanggal, $data['sumber_anggaran_key'], $data['items']);
        if (!$res['ok']) {
            return response()->json(['ok' => false, 'message' => $res['message']], $res['status'] ?? 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Pengajuan Misi Lapangan berhasil dikirim dan menunggu persetujuan Ketua Tim.',
        ]);
    }

    public function approve(Request $request, MisiLapangan $misi): RedirectResponse
    {
        $auth = auth()->user();
        if (!$auth->isAdmin()) {
            $managedIds = $auth->managedTimKerjaIds();
            abort_unless($auth->hasRole('katim') && in_array((int) $misi->approver_tim_kerja_id, $managedIds, true), 403);
        }

        if ($misi->status !== 'Menunggu Persetujuan') {
            return back()->with('error', 'Misi Lapangan ini sudah diproses sebelumnya.');
        }

        $misi->load(['items', 'subKegiatan.periodeKegiatan']);
        $sub = $misi->subKegiatan;
        $periode = $sub?->periodeKegiatan;
        $primaryItem = $misi->items->firstWhere('sub_kegiatan_id', $misi->sumber_anggaran_sub_kegiatan_id) ?? $misi->items->first();

        if (!$sub || !$periode || !$primaryItem) {
            return back()->with('error', 'Data tahapan atau periode anggaran tidak ditemukan.');
        }

        $misiDate = $misi->tanggal_misi->format('Y-m-d');
        $claimedAlokasiIds = MisiLapangan::where('id', '!=', $misi->id)
            ->whereNotNull('alokasi_transport_id')
            ->pluck('alokasi_transport_id')
            ->all();

        $existingSlot = AlokasiTransport::where('penugasan_id', $primaryItem->penugasan_id)
            ->where('user_id', $misi->user_id)
            ->where('status_spj', '!=', 'Ditolak')
            ->when(!empty($claimedAlokasiIds), fn ($q) => $q->whereNotIn('id', $claimedAlokasiIds))
            ->orderByRaw('CASE WHEN DATE(tgl_tugas) = ? THEN 0 WHEN tgl_tugas IS NULL THEN 1 ELSE 2 END', [$misiDate])
            ->orderBy('hari_ke')
            ->first();

        $conflict = AlokasiTransport::where('user_id', $misi->user_id)
            ->whereDate('tgl_tugas', $misiDate)
            ->where('status_spj', '!=', 'Ditolak')
            ->when($existingSlot, fn ($q) => $q->where('id', '!=', $existingSlot->id))
            ->exists();
        if ($conflict) {
            return back()->with('error', 'Petugas sudah memiliki alokasi transport pada tanggal tersebut.');
        }

        $terpakai = (float) AlokasiTransport::where('periode_kegiatan_id', $periode->id)
            ->where('status_spj', '!=', 'Ditolak')
            ->when($existingSlot, fn ($q) => $q->where('id', '!=', $existingSlot->id))
            ->sum('nominal');
        $pagu = (float) $periode->pagu_transport;
        if ($pagu > 0 && ($terpakai + (float) $misi->nominal_transport) > $pagu) {
            $sisa = max(0, $pagu - $terpakai);
            return back()->with(
                'error',
                sprintf(
                    'Melebihi pagu transport periode %s. Sisa pagu: Rp %s, dibutuhkan: Rp %s.',
                    $periode->nama_periode,
                    number_format($sisa, 0, ',', '.'),
                    number_format((float) $misi->nominal_transport, 0, ',', '.')
                )
            );
        }

        $firstDesa = Desa::where('kd_desa', $primaryItem->desa_iddesa)->first();

        DB::transaction(function () use ($misi, $auth, $periode, $primaryItem, $firstDesa, $request, $existingSlot, $misiDate) {
            if ($existingSlot) {
                $existingSlot->update([
                    'kecamatan_id' => $firstDesa?->id_kec ?? $existingSlot->kecamatan_id,
                    'jenis_perjalanan' => 'dalam_kab',
                    'asal_perjalanan' => self::OFFICE_LABEL,
                    'tujuan_terisi' => true,
                    'tgl_tugas' => $misiDate,
                    'nominal' => $misi->nominal_transport,
                    'status_spj' => 'Disetujui',
                    'catatan_spj' => 'Misi Lapangan #' . $misi->id,
                ]);
                $alokasi = $existingSlot;
            } else {
                $alokasi = AlokasiTransport::create([
                    'penugasan_id' => $primaryItem->penugasan_id,
                    'periode_kegiatan_id' => $periode->id,
                    'user_id' => $misi->user_id,
                    'kecamatan_id' => $firstDesa?->id_kec,
                    'hari_ke' => 1,
                    'jenis_perjalanan' => 'dalam_kab',
                    'asal_perjalanan' => self::OFFICE_LABEL,
                    'tujuan_terisi' => true,
                    'tgl_tugas' => $misiDate,
                    'nominal' => $misi->nominal_transport,
                    'status_spj' => 'Disetujui',
                    'catatan_spj' => 'Misi Lapangan #' . $misi->id,
                ]);
            }

            $misi->update([
                'status' => 'Disetujui',
                'approved_by' => $auth->id,
                'approved_at' => now(),
                'catatan_approval' => $request->input('catatan_approval'),
                'alokasi_transport_id' => $alokasi->id,
            ]);
        });

        return back()->with('success', 'Misi Lapangan disetujui dan alokasi transport Rp ' . number_format((float) $misi->nominal_transport, 0, ',', '.') . ' berhasil dibuat.');
    }

    public function reject(Request $request, MisiLapangan $misi): RedirectResponse
    {
        $auth = auth()->user();
        if (!$auth->isAdmin()) {
            $managedIds = $auth->managedTimKerjaIds();
            abort_unless($auth->hasRole('katim') && in_array((int) $misi->approver_tim_kerja_id, $managedIds, true), 403);
        }

        if ($misi->status === 'Ditolak') {
            return back()->with('error', 'Misi Lapangan ini sudah berstatus Ditolak.');
        }

        DB::transaction(function () use ($misi, $auth, $request) {
            if ($misi->alokasi_transport_id) {
                $alokasi = AlokasiTransport::with('penugasan')->find($misi->alokasi_transport_id);
                if ($alokasi && ($alokasi->penugasan?->jumlah_hari_transport ?? 0) > 0) {
                    $alokasi->update([
                        'status_spj' => 'Draft',
                        'tgl_tugas' => null,
                        'tujuan_terisi' => false,
                        'catatan_spj' => null,
                    ]);
                } elseif ($alokasi) {
                    $alokasi->delete();
                }
            }

            $misi->update([
                'status' => 'Ditolak',
                'approved_by' => $auth->id,
                'approved_at' => now(),
                'catatan_approval' => $request->input('catatan_approval', 'Ditolak oleh Ketua Tim.'),
                'alokasi_transport_id' => null,
            ]);
        });

        return back()->with('success', 'Status Misi Lapangan diubah menjadi Ditolak (alokasi transport dibatalkan jika ada).');
    }

    public function destroy(MisiLapangan $misi): RedirectResponse
    {
        $auth = auth()->user();
        abort_unless((int) $misi->user_id === (int) $auth->id || $auth->isAdmin(), 403);

        if ($misi->status === 'Disetujui' && !$auth->isAdmin()) {
            return back()->with('error', 'Misi Lapangan yang sudah disetujui tidak dapat dihapus.');
        }

        DB::transaction(function () use ($misi) {
            if ($misi->alokasi_transport_id) {
                $alokasi = AlokasiTransport::with('penugasan')->find($misi->alokasi_transport_id);
                if ($alokasi && ($alokasi->penugasan?->jumlah_hari_transport ?? 0) > 0) {
                    $alokasi->update([
                        'status_spj' => 'Draft',
                        'tgl_tugas' => null,
                        'tujuan_terisi' => false,
                        'catatan_spj' => null,
                    ]);
                } elseif ($alokasi) {
                    $alokasi->delete();
                }
            }
            $misi->delete();
        });

        return back()->with('success', 'Riwayat pengajuan Misi Lapangan berhasil dihapus.');
    }

    private function resolveDesasForPenugasan(Penugasan $p, $allDesas, $allKecamatans): array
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

    private function penugasanOverlapsDate(Penugasan $p, ?string $targetDate): bool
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

    private function computeMissionChain(array $items, int $userId, ?string $targetDate = null): array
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

        // Leg pulang ke Kantor BPS (Rojoimo)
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
}
