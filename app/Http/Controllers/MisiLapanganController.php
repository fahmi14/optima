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

    public function formOptions(Request $request): JsonResponse
    {
        $auth = auth()->user();
        $tanggal = $request->input('tanggal_misi');
        $targetDate = $tanggal ? Carbon::parse($tanggal)->format('Y-m-d') : null;

        $penugasans = Penugasan::with([
            'kecamatan:id,kode,nama',
            'subKegiatan:id,periode_kegiatan_id,tim_kerja_id,nama,jenis_tahapan,level_wilayah,estimasi_jam_per_satuan,tgl_mulai_tahapan,deadline_tahapan,pok_transport_item_id',
            'subKegiatan.timKerja:id,nama,ketua_tim',
            'subKegiatan.pokTransportItem:id,kode_item,uraian_rincian,pagu',
            'subKegiatan.periodeKegiatan:id,master_kegiatan_id,nama_periode,tgl_mulai,tgl_selesai,pok_transport_item_id,translok_pok_item_ids',
            'subKegiatan.periodeKegiatan.masterKegiatan:id,nama,nama_lengkap,tim_kerja_id,tahun',
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja:id,nama,ketua_tim',
        ])
            ->where('user_id', $auth->id)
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
            $periode = $sub->periodeKegiatan;
            $master = $periode?->masterKegiatan;

            $overlapsDate = $this->penugasanOverlapsDate($p, $targetDate);
            if (!$overlapsDate) {
                continue;
            }

            $desaInfo = $this->resolveDesasForPenugasan($p, $allDesas, $allKecamatans);
            $timKerja = $sub->timKerja ?: $master?->timKerja;

            // Kumpulkan opsi anggaran translok pada tahapan/periode ini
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

            if (!empty($pokIds)) {
                $pokModels = PokItem::whereIn('id', $pokIds)->get();
                foreach ($pokModels as $pok) {
                    $budgetOptions[] = [
                        'pok_item_id' => $pok->id,
                        'sub_kegiatan_id' => $sub->id,
                        'tim_kerja_id' => $timKerja?->id,
                        'tim_kerja_nama' => $timKerja?->nama ?? '-',
                        'ketua_tim' => $timKerja?->ketua_tim ?: '-',
                        'label' => "{$pok->uraian_rincian} — " . ($master?->nama_lengkap ?: $master?->nama) . " ({$sub->nama})",
                    ];
                }
            }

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
                'tim_kerja_id' => $timKerja?->id,
                'tim_kerja_nama' => $timKerja?->nama ?? '-',
                'ketua_tim' => $timKerja?->ketua_tim ?: '-',
                'overlaps_date' => $overlapsDate,
                'needs_desa_confirmation' => $desaInfo['needs_confirmation'],
                'desas' => $desaInfo['desas'],
                'budget_options' => $budgetOptions,
            ];
        }

        return response()->json([
            'ok' => true,
            'office' => [
                'iddesa' => self::OFFICE_IDDESA,
                'label' => self::OFFICE_LABEL,
            ],
            'tasks' => $tasks,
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

        $calc = $this->computeMissionChain($data['items'], $auth->id, $tanggal);
        if (!$calc['ok']) {
            return response()->json($calc, 422);
        }

        if (!$calc['memenuhi_syarat']) {
            return response()->json([
                'ok' => false,
                'message' => sprintf(
                    'Total waktu misi (%.2f jam) belum memenuhi syarat minimal %.1f jam.',
                    $calc['total_waktu_jam'],
                    $calc['min_jam']
                ),
            ], 422);
        }

        $parts = explode(':', $data['sumber_anggaran_key']);
        $budgetSubId = (int) ($parts[0] ?? 0);
        $budgetPokId = (int) ($parts[1] ?? 0);

        $budgetSub = SubKegiatan::with(['periodeKegiatan.masterKegiatan'])->find($budgetSubId);
        $budgetPok = PokItem::find($budgetPokId);
        if (!$budgetSub || !$budgetPok) {
            return response()->json([
                'ok' => false,
                'message' => 'Sumber anggaran tidak valid atau belum disandingkan pada tahapan.',
            ], 422);
        }

        $approverTimId = $budgetSub->tim_kerja_id ?: $budgetSub->periodeKegiatan?->masterKegiatan?->tim_kerja_id;

        DB::transaction(function () use ($auth, $tanggal, $budgetSub, $budgetPok, $approverTimId, $calc) {
            $misi = MisiLapangan::create([
                'user_id' => $auth->id,
                'tanggal_misi' => $tanggal,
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
                'rute_ringkasan' => $calc['legs'],
            ]);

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
        });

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

        $conflict = AlokasiTransport::where('user_id', $misi->user_id)
            ->whereDate('tgl_tugas', $misi->tanggal_misi->format('Y-m-d'))
            ->where('status_spj', '!=', 'Ditolak')
            ->exists();
        if ($conflict) {
            return back()->with('error', 'Petugas sudah memiliki alokasi transport pada tanggal tersebut.');
        }

        $terpakai = (float) AlokasiTransport::where('periode_kegiatan_id', $periode->id)
            ->where('status_spj', '!=', 'Ditolak')
            ->sum('nominal');
        $pagu = (float) $periode->pagu_transport;
        if ($pagu > 0 && ($terpakai + (float) $misi->nominal_transport) > $pagu) {
            return back()->with('error', 'Melebihi pagu transport periode ' . $periode->nama_periode . '.');
        }

        $firstDesa = Desa::where('kd_desa', $primaryItem->desa_iddesa)->first();

        DB::transaction(function () use ($misi, $auth, $periode, $primaryItem, $firstDesa, $request) {
            $alokasi = AlokasiTransport::create([
                'penugasan_id' => $primaryItem->penugasan_id,
                'periode_kegiatan_id' => $periode->id,
                'user_id' => $misi->user_id,
                'kecamatan_id' => $firstDesa?->id_kec,
                'hari_ke' => 1,
                'jenis_perjalanan' => 'dalam_kab',
                'asal_perjalanan' => self::OFFICE_LABEL,
                'tujuan_terisi' => true,
                'tgl_tugas' => $misi->tanggal_misi->format('Y-m-d'),
                'nominal' => $misi->nominal_transport,
                'status_spj' => 'Disetujui',
                'catatan_spj' => 'Misi Lapangan #' . $misi->id,
            ]);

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
                AlokasiTransport::where('id', $misi->alokasi_transport_id)->delete();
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
                AlokasiTransport::where('id', $misi->alokasi_transport_id)->delete();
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
