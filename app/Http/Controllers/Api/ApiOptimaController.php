<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PerjadinController;
use App\Models\AlokasiTransport;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\LaporanPerjadin;
use App\Models\LaporanPerjadinFoto;
use App\Models\LaporanPerjadinItem;
use App\Models\MisiLapangan;
use App\Models\Penugasan;
use App\Models\RencanaHarian;
use App\Services\MisiLapanganService;
use App\Services\WorkloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiOptimaController extends Controller
{
    public function __construct(
        private readonly WorkloadService $workloadService,
        private readonly MisiLapanganService $misiService
    ) {}

    public function appVersion(): JsonResponse
    {
        $versionCode = (int) \App\Models\Pengaturan::get('android_apk_version_code', 1);
        $versionName = (string) \App\Models\Pengaturan::get('android_apk_version_name', '1.0.0');
        $notes = (string) \App\Models\Pengaturan::get('android_apk_notes', '');
        $apkRelPath = (string) \App\Models\Pengaturan::get('android_apk_path', '');
        $hasApk = $apkRelPath !== '' && is_file(public_path($apkRelPath));

        return response()->json([
            'ok' => true,
            'version_code' => $versionCode,
            'version_name' => $versionName,
            'notes' => $notes,
            'has_apk' => $hasApk,
            'download_url' => route('aplikasi-android.download'),
        ]);
    }

    /**
     * Ambil daftar tugas petugas + kecamatan + desa untuk cache offline Android
     */
    public function bootstrapData(Request $request): JsonResponse
    {
        $user = $request->user();

        $allKecamatans = Kecamatan::orderBy('nama')->get()->keyBy('id');
        $allDesas = Desa::orderBy('desa')->get(['id', 'id_kec', 'desa']);

        $penugasans = Penugasan::with([
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'kecamatan',
            'alokasiTransports',
        ])
            ->where('user_id', $user->id)
            ->orderByRaw('deadline_tugas IS NULL, deadline_tugas ASC')
            ->get()
            ->filter(fn (Penugasan $p) => (int) $p->jumlah_hari_transport > 0 || $p->alokasiTransports->isNotEmpty())
            ->values()
            ->map(function (Penugasan $p) use ($allKecamatans, $allDesas) {
                $tglMulai = $p->subKegiatan?->periodeKegiatan?->tgl_mulai;
                $kategori = 'aktif';
                if ($p->status === 'Selesai') {
                    $kategori = 'selesai';
                } elseif ($p->status === 'Belum Mulai' || ($tglMulai && $tglMulai->gt(today()))) {
                    $kategori = 'mendatang';
                }

                $alloc = PerjadinController::extractAllocatedWilayah($p, $allKecamatans, $allDesas);

                return [
                    'id' => $p->id,
                    'nama_kegiatan' => $p->subKegiatan?->nama ?? 'Tugas',
                    'master_kegiatan' => $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-',
                    'tahun' => (string) ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->tahun ?? ''),
                    'periode' => $p->subKegiatan?->periodeKegiatan?->nama_periode ?? '-',
                    'tgl_mulai_periode' => $p->subKegiatan?->periodeKegiatan?->tgl_mulai?->format('Y-m-d') ?? '',
                    'tgl_selesai_periode' => $p->subKegiatan?->periodeKegiatan?->tgl_selesai?->format('Y-m-d') ?? '',
                    'tim_kerja' => $p->subKegiatan?->periodeKegiatan?->masterKegiatan?->timKerja?->nama ?? '-',
                    'jenis_tahapan' => $p->subKegiatan?->jenis_tahapan ?? 'Teknis',
                    'no_surat_tugas' => $p->subKegiatan?->no_surat_tugas ?? '',
                    'kecamatan' => $p->kecamatan?->nama ?? '-',
                    'allocated_kecamatans' => $alloc['kecamatans'],
                    'allocated_desas' => $alloc['desas'],
                    'allocated_desas_by_kecamatan' => $alloc['desas_by_kecamatan'],
                    'target_volume' => $p->target_volume,
                    'realisasi_volume' => $p->realisasi_volume,
                    'satuan_volume' => $p->satuan_volume,
                    'progres_persen' => $p->progres_persen,
                    'status' => $p->status,
                    'kategori' => $kategori,
                    'deadline' => $p->deadline_tugas?->format('Y-m-d'),
                    'has_transport' => ((int) $p->jumlah_hari_transport > 0) || $p->alokasiTransports->isNotEmpty(),
                ];
            });

        $workload = $this->workloadService->calculateUserWorkload($user);
        $kecamatans = Kecamatan::orderBy('nama')->get(['id', 'nama']);
        $desas = Desa::orderBy('desa')->get(['id', 'id_kec', 'desa']);

        $recordedPerjadin = LaporanPerjadin::with('items')
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->get()
            ->map(function (LaporanPerjadin $lp) {
                return [
                    'id' => $lp->id,
                    'tanggal' => $lp->tanggal?->format('Y-m-d') ?? '',
                    'status' => $lp->status,
                    'no_surat_tugas' => $lp->no_surat_tugas ?? '',
                    'items' => $lp->items->map(fn ($it) => [
                        'penugasan_id' => $it->penugasan_id,
                        'nama_kegiatan' => $it->nama_kegiatan,
                        'kecamatan_tujuan' => $it->kecamatan_tujuan ?? '',
                        'desa_tujuan' => $it->desa_tujuan ?? '',
                        'pejabat_ditemui' => $it->pejabat_ditemui ?? '',
                        'rincian_kegiatan' => $it->rincian_kegiatan ?? '',
                        'status' => $it->status ?? 'Selesai',
                    ])->values(),
                ];
            })->values();

        $recordedPlanning = RencanaHarian::where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->get()
            ->map(fn (RencanaHarian $rh) => [
                'tanggal' => \Carbon\Carbon::parse($rh->tanggal)->format('Y-m-d'),
                'penugasan_id' => $rh->penugasan_id,
                'status' => $rh->status,
                'progres_persen' => (int) $rh->progres_persen,
                'capaian' => $rh->capaian ?? '',
            ])->values();

        $misiLapangans = MisiLapangan::with([
            'items.penugasan.subKegiatan.periodeKegiatan.masterKegiatan',
            'pokItem:id,uraian_rincian',
            'subKegiatan.pokTransportItem:id,uraian_rincian',
            'subKegiatan.periodeKegiatan.masterKegiatan',
            'approverTimKerja:id,nama,ketua_tim',
        ])
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal_misi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (MisiLapangan $m) => $this->formatMisiForApi($m))
            ->values();

        $misiTasks = $this->misiService->buildTaskFormOptions($user->id, null);

        $canApprove = $user->isAdmin() || $user->hasRole('katim');
        $pendingApprovals = collect();
        if ($canApprove) {
            $apQuery = MisiLapangan::with([
                'user:id,name',
                'items.penugasan.subKegiatan.periodeKegiatan.masterKegiatan',
                'pokItem:id,uraian_rincian',
                'subKegiatan.pokTransportItem:id,uraian_rincian',
                'approverTimKerja:id,nama,ketua_tim',
            ])
                ->where('status', 'Menunggu Persetujuan')
                ->orderBy('tanggal_misi')
                ->orderBy('id');
            if (!$user->isAdmin()) {
                $managedIds = $user->managedTimKerjaIds();
                $apQuery->whereIn('approver_tim_kerja_id', !empty($managedIds) ? $managedIds : [0]);
            }
            $pendingApprovals = $apQuery->get()->map(function (MisiLapangan $m) {
                return array_merge($this->formatMisiForApi($m), [
                    'petugas_nama' => $m->user?->name ?? '-',
                ]);
            })->values();
        }

        return response()->json([
            'can_approve' => $canApprove,
            'workload' => $workload,
            'tasks' => $penugasans,
            'kecamatans' => $kecamatans,
            'desas' => $desas,
            'recorded_perjadin' => $recordedPerjadin,
            'recorded_planning' => $recordedPlanning,
            'misi_lapangans' => $misiLapangans,
            'misi_tasks' => $misiTasks,
            'pending_approvals' => $pendingApprovals,
        ]);
    }

    public function approveMisiLapangan(Request $request, MisiLapangan $misi): JsonResponse
    {
        $auth = $request->user();
        if (!$auth->isAdmin()) {
            $managedIds = $auth->managedTimKerjaIds();
            if (!($auth->hasRole('katim') && in_array((int) $misi->approver_tim_kerja_id, $managedIds, true))) {
                return response()->json(['ok' => false, 'message' => 'Anda tidak berwenang menyetujui misi ini.'], 403);
            }
        }
        if ($misi->status === 'Disetujui') {
            return response()->json(['ok' => false, 'message' => 'Misi Lapangan sudah berstatus Disetujui.'], 422);
        }

        $misi->load(['items', 'subKegiatan.periodeKegiatan']);
        $sub = $misi->subKegiatan;
        $periode = $sub?->periodeKegiatan;
        $primaryItem = $misi->items->firstWhere('sub_kegiatan_id', $misi->sumber_anggaran_sub_kegiatan_id) ?? $misi->items->first();
        if (!$sub || !$periode || !$primaryItem) {
            return response()->json(['ok' => false, 'message' => 'Data tahapan atau periode anggaran tidak ditemukan.'], 422);
        }

        $misiDate = $misi->tanggal_misi->format('Y-m-d');
        $claimedAlokasiIds = MisiLapangan::where('id', '!=', $misi->id)
            ->whereNotNull('alokasi_transport_id')
            ->pluck('alokasi_transport_id')
            ->all();

        $existingSlot = \App\Models\AlokasiTransport::where('penugasan_id', $primaryItem->penugasan_id)
            ->where('user_id', $misi->user_id)
            ->where('status_spj', '!=', 'Ditolak')
            ->when(!empty($claimedAlokasiIds), fn ($q) => $q->whereNotIn('id', $claimedAlokasiIds))
            ->orderByRaw('CASE WHEN DATE(tgl_tugas) = ? THEN 0 WHEN tgl_tugas IS NULL THEN 1 ELSE 2 END', [$misiDate])
            ->orderBy('hari_ke')
            ->first();

        $conflict = \App\Models\AlokasiTransport::where('user_id', $misi->user_id)
            ->whereDate('tgl_tugas', $misiDate)
            ->where('status_spj', '!=', 'Ditolak')
            ->when($existingSlot, fn ($q) => $q->where('id', '!=', $existingSlot->id))
            ->exists();
        if ($conflict) {
            return response()->json(['ok' => false, 'message' => 'Petugas sudah memiliki alokasi transport pada tanggal tersebut.'], 422);
        }

        $terpakai = (float) \App\Models\AlokasiTransport::where('periode_kegiatan_id', $periode->id)
            ->where('status_spj', '!=', 'Ditolak')
            ->when($existingSlot, fn ($q) => $q->where('id', '!=', $existingSlot->id))
            ->sum('nominal');
        $pagu = (float) $periode->pagu_transport;
        if ($pagu > 0 && ($terpakai + (float) $misi->nominal_transport) > $pagu) {
            $sisa = max(0, $pagu - $terpakai);
            return response()->json([
                'ok' => false,
                'message' => sprintf(
                    'Melebihi pagu transport periode %s. Sisa pagu: Rp %s, dibutuhkan: Rp %s.',
                    $periode->nama_periode,
                    number_format($sisa, 0, ',', '.'),
                    number_format((float) $misi->nominal_transport, 0, ',', '.')
                ),
            ], 422);
        }

        $firstDesa = \App\Models\Desa::where('kd_desa', $primaryItem->desa_iddesa)->first();

        DB::transaction(function () use ($misi, $auth, $periode, $primaryItem, $firstDesa, $request, $existingSlot, $misiDate) {
            if ($existingSlot) {
                $existingSlot->update([
                    'kecamatan_id' => $firstDesa?->id_kec ?? $existingSlot->kecamatan_id,
                    'jenis_perjalanan' => 'dalam_kab',
                    'asal_perjalanan' => \App\Services\MisiLapanganService::OFFICE_LABEL,
                    'tujuan_terisi' => true,
                    'tgl_tugas' => $misiDate,
                    'nominal' => $misi->nominal_transport,
                    'status_spj' => 'Disetujui',
                    'catatan_spj' => 'Misi Lapangan #' . $misi->id,
                ]);
                $alokasi = $existingSlot;
            } else {
                $alokasi = \App\Models\AlokasiTransport::create([
                    'penugasan_id' => $primaryItem->penugasan_id,
                    'periode_kegiatan_id' => $periode->id,
                    'user_id' => $misi->user_id,
                    'kecamatan_id' => $firstDesa?->id_kec,
                    'hari_ke' => 1,
                    'jenis_perjalanan' => 'dalam_kab',
                    'asal_perjalanan' => \App\Services\MisiLapanganService::OFFICE_LABEL,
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

        return response()->json(['ok' => true, 'message' => 'Misi Lapangan disetujui.']);
    }

    public function rejectMisiLapangan(Request $request, MisiLapangan $misi): JsonResponse
    {
        $auth = $request->user();
        if (!$auth->isAdmin()) {
            $managedIds = $auth->managedTimKerjaIds();
            if (!($auth->hasRole('katim') && in_array((int) $misi->approver_tim_kerja_id, $managedIds, true))) {
                return response()->json(['ok' => false, 'message' => 'Anda tidak berwenang menolak misi ini.'], 403);
            }
        }
        if ($misi->status === 'Ditolak') {
            return response()->json(['ok' => false, 'message' => 'Misi Lapangan sudah berstatus Ditolak.'], 422);
        }

        DB::transaction(function () use ($misi, $auth, $request) {
            if ($misi->alokasi_transport_id) {
                $alokasi = \App\Models\AlokasiTransport::with('penugasan')->find($misi->alokasi_transport_id);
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

        return response()->json(['ok' => true, 'message' => 'Misi Lapangan ditolak.']);
    }

    public function calculateMisiLapangan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_misi' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.penugasan_id' => ['required', 'integer', 'exists:penugasans,id'],
            'items.*.desa_iddesa' => ['required', 'string', 'max:15'],
            'items.*.jumlah_satuan' => ['required', 'integer', 'min:1'],
        ]);

        $tgl = !empty($data['tanggal_misi']) ? \Carbon\Carbon::parse($data['tanggal_misi'])->format('Y-m-d') : null;
        $calc = $this->misiService->computeMissionChain($data['items'], $request->user()->id, $tgl);

        return response()->json($calc, $calc['ok'] ? 200 : 422);
    }

    public function storeMisiLapangan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_misi' => ['required', 'date'],
            'sumber_anggaran_key' => ['required', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.penugasan_id' => ['required', 'integer', 'exists:penugasans,id'],
            'items.*.desa_iddesa' => ['required', 'string', 'max:15'],
            'items.*.jumlah_satuan' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $tanggal = \Carbon\Carbon::parse($data['tanggal_misi'])->format('Y-m-d');
        $conflict = AlokasiTransport::where('user_id', $user->id)
            ->whereDate('tgl_tugas', $tanggal)
            ->where('status_spj', '!=', 'Ditolak')
            ->exists();
        if ($conflict) {
            return response()->json([
                'ok' => false,
                'message' => 'Anda sudah memiliki alokasi transport pada tanggal ' . \Carbon\Carbon::parse($tanggal)->format('d/m/Y') . '.',
            ], 422);
        }

        $res = $this->misiService->saveMission($user->id, $tanggal, $data['sumber_anggaran_key'], $data['items']);
        if (!$res['ok']) {
            return response()->json(['ok' => false, 'message' => $res['message']], $res['status'] ?? 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Misi Lapangan berhasil diajukan.',
            'misi' => $this->formatMisiForApi($res['misi']),
        ]);
    }

    public function updateMisiLapangan(Request $request, MisiLapangan $misi): JsonResponse
    {
        $user = $request->user();
        abort_unless((int) $misi->user_id === (int) $user->id, 403);

        $data = $request->validate([
            'tanggal_misi' => ['required', 'date'],
            'sumber_anggaran_key' => ['required', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.penugasan_id' => ['required', 'integer', 'exists:penugasans,id'],
            'items.*.desa_iddesa' => ['required', 'string', 'max:15'],
            'items.*.jumlah_satuan' => ['required', 'integer', 'min:1'],
        ]);

        $res = $this->misiService->saveMission($user->id, $data['tanggal_misi'], $data['sumber_anggaran_key'], $data['items'], $misi);
        if (!$res['ok']) {
            return response()->json(['ok' => false, 'message' => $res['message']], $res['status'] ?? 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Misi Lapangan berhasil diperbarui.',
            'misi' => $this->formatMisiForApi($res['misi']),
        ]);
    }

    public function destroyMisiLapangan(Request $request, MisiLapangan $misi): JsonResponse
    {
        $user = $request->user();
        abort_unless((int) $misi->user_id === (int) $user->id, 403);

        if ($misi->status === 'Disetujui') {
            return response()->json(['ok' => false, 'message' => 'Misi Lapangan yang sudah disetujui tidak dapat dihapus.'], 422);
        }

        $misi->delete();

        return response()->json(['ok' => true, 'message' => 'Misi Lapangan berhasil dihapus.']);
    }

    private function formatMisiForApi(MisiLapangan $m): array
    {
        return [
            'id' => $m->id,
            'tanggal_misi' => $m->tanggal_misi?->format('Y-m-d') ?? '',
            'sumber_anggaran_key' => ($m->sumber_anggaran_sub_kegiatan_id && $m->sumber_anggaran_pok_item_id)
                ? "{$m->sumber_anggaran_sub_kegiatan_id}:{$m->sumber_anggaran_pok_item_id}"
                : '',
            'sumber_anggaran_label' => $m->formatSumberAnggaranLabel(),
            'has_surat_tugas' => $m->hasSuratTugas(),
            'approver_nama' => $m->approverTimKerja?->ketua_tim ?: ($m->approverTimKerja?->nama ?? '-'),
            'total_jarak_km' => (float) $m->total_jarak_km,
            'total_waktu_perjalanan_jam' => (float) $m->total_waktu_perjalanan_jam,
            'total_waktu_pekerjaan_jam' => (float) $m->total_waktu_pekerjaan_jam,
            'total_waktu_jam' => (float) $m->total_waktu_jam,
            'nominal_transport' => (float) $m->nominal_transport,
            'status' => $m->status,
            'items' => $m->items->map(fn ($it) => [
                'penugasan_id' => $it->penugasan_id,
                'sub_kegiatan_id' => $it->sub_kegiatan_id,
                'kegiatan_nama' => ($it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama_lengkap ?: $it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '-') . ' — ' . ($it->penugasan?->subKegiatan?->nama ?? '-'),
                'desa_iddesa' => $it->desa_iddesa,
                'desa_nama' => $it->desa_nama,
                'kecamatan_nama' => $it->kecamatan_nama,
                'jumlah_satuan' => (int) $it->jumlah_satuan,
                'estimasi_jam_per_satuan' => (float) $it->estimasi_jam_per_satuan,
                'total_jam_kerja' => (float) $it->total_jam_kerja,
            ])->values(),
        ];
    }

    /**
     * Sinkronisasi Planning Harian + Upload Bukti dari Android
     */
    public function syncPlanning(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'penugasan_id' => ['required', 'integer', 'exists:penugasans,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'in:Direncanakan,Berjalan,Selesai'],
            'progres_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'capaian' => ['nullable', 'string', 'max:2000'],
            'file_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        $penugasan = Penugasan::where('id', $data['penugasan_id'])->where('user_id', $user->id)->firstOrFail();

        $existingOnDateIds = RencanaHarian::where('user_id', $user->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->pluck('penugasan_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        if (!empty($existingOnDateIds) && !in_array((int) $penugasan->id, $existingOnDateIds, true)) {
            return response()->json([
                'message' => 'Tanggal ini sudah memiliki entri Planning. Anda hanya dapat mengedit entri yang sudah ada.',
            ], 422);
        }

        $existing = RencanaHarian::where('user_id', $user->id)
            ->where('penugasan_id', $penugasan->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();

        if ($data['status'] === 'Selesai' && !$request->hasFile('file_bukti') && !$existing?->file_bukti) {
            return response()->json(['message' => 'Status Selesai wajib melampirkan foto atau file bukti.'], 422);
        }

        $filePath = $existing?->file_bukti;
        if ($request->hasFile('file_bukti')) {
            $uploadDir = public_path('uploads/bukti');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $file = $request->file('file_bukti');
            $filename = 'android_plan_' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $filePath = 'uploads/bukti/' . $filename;
        }

        $token = $existing?->bukti_token ?: Str::random(32);

        $rencana = RencanaHarian::updateOrCreate(
            [
                'user_id' => $user->id,
                'penugasan_id' => $penugasan->id,
                'tanggal' => $data['tanggal'],
            ],
            [
                'status' => $data['status'],
                'progres_persen' => $data['status'] === 'Selesai' ? 100 : $data['progres_persen'],
                'capaian' => $data['capaian'] ?? $existing?->capaian,
                'file_bukti' => $filePath,
                'bukti_token' => $filePath ? $token : $existing?->bukti_token,
            ]
        );

        if ($data['status'] === 'Selesai') {
            $penugasan->update([
                'progres_persen' => 100,
                'realisasi_volume' => $penugasan->target_volume,
                'status' => 'Menunggu Verifikasi',
                'file_bukti' => $filePath ?: $penugasan->file_bukti,
            ]);
        }

        return response()->json([
            'message' => 'Planning berhasil disinkronkan.',
            'share_url' => $rencana->shareUrl(),
        ]);
    }

    /**
     * Sinkronisasi Laporan Perjalanan Dinas (Offline Queue -> Online Sync)
     * Menerima JSON payload + multiple foto bukti dengan geotag & timestamp
     */
    public function syncPerjadin(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'no_surat_tugas' => ['nullable', 'string', 'max:120'],
            'waktu_berangkat' => ['nullable', 'string'],
            'lat_berangkat' => ['nullable', 'numeric'],
            'lng_berangkat' => ['nullable', 'numeric'],
            'waktu_pulang' => ['nullable', 'string'],
            'lat_pulang' => ['nullable', 'numeric'],
            'lng_pulang' => ['nullable', 'numeric'],
            'pejabat_dikunjungi' => ['nullable', 'string'],
            'ringkasan_hasil' => ['nullable', 'string'],
            'status' => ['required', 'in:Draft,Berjalan,Selesai'],
            'items_json' => ['required', 'string'],
            'fotos_meta_json' => ['nullable', 'string'],
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $items = json_decode($data['items_json'], true) ?: [];
        $fotosMeta = json_decode($data['fotos_meta_json'] ?? '[]', true) ?: [];
        $uploadedFotos = $request->file('fotos', []);

        $existingPerjadin = LaporanPerjadin::with('fotos')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();
        $existingFotoCount = $existingPerjadin ? $existingPerjadin->fotos->count() : 0;
        $effectiveFotoCount = !empty($uploadedFotos) ? count($uploadedFotos) : $existingFotoCount;

        if ($data['status'] === 'Selesai' && $effectiveFotoCount < 2) {
            return response()->json(['message' => 'Laporan Perjadin Selesai wajib minimal 2 foto bukti.'], 422);
        }

        $perjadin = DB::transaction(function () use ($data, $items, $fotosMeta, $uploadedFotos, $user, $existingPerjadin) {
            $firstPid = $items[0]['penugasan_id'] ?? null;
            $firstPenugasan = $firstPid ? Penugasan::with('subKegiatan')->find($firstPid) : null;
            $noSurat = !empty($data['no_surat_tugas'])
                ? $data['no_surat_tugas']
                : ($firstPenugasan?->subKegiatan?->no_surat_tugas ?: null);

            if ($existingPerjadin) {
                $existingPerjadin->update([
                    'no_surat_tugas' => $noSurat ?: $existingPerjadin->no_surat_tugas,
                    'waktu_berangkat' => $data['waktu_berangkat'] ?? $existingPerjadin->waktu_berangkat,
                    'lat_berangkat' => $data['lat_berangkat'] ?? $existingPerjadin->lat_berangkat,
                    'lng_berangkat' => $data['lng_berangkat'] ?? $existingPerjadin->lng_berangkat,
                    'waktu_pulang' => $data['waktu_pulang'] ?? $existingPerjadin->waktu_pulang,
                    'lat_pulang' => $data['lat_pulang'] ?? $existingPerjadin->lat_pulang,
                    'lng_pulang' => $data['lng_pulang'] ?? $existingPerjadin->lng_pulang,
                    'pejabat_dikunjungi' => $data['pejabat_dikunjungi'] ?? $existingPerjadin->pejabat_dikunjungi,
                    'ringkasan_hasil' => $data['ringkasan_hasil'] ?? $existingPerjadin->ringkasan_hasil,
                    'status' => $data['status'],
                ]);
                $existingPerjadin->items()->delete();
                if (!empty($uploadedFotos)) {
                    foreach ($existingPerjadin->fotos as $oldFoto) {
                        $oldPath = public_path($oldFoto->file_path);
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $existingPerjadin->fotos()->delete();
                }
                $perjadin = $existingPerjadin;
            } else {
                $perjadin = LaporanPerjadin::create([
                    'user_id' => $user->id,
                    'tanggal' => $data['tanggal'],
                    'no_surat_tugas' => $noSurat,
                    'waktu_berangkat' => $data['waktu_berangkat'] ?? null,
                    'lat_berangkat' => $data['lat_berangkat'] ?? null,
                    'lng_berangkat' => $data['lng_berangkat'] ?? null,
                    'waktu_pulang' => $data['waktu_pulang'] ?? null,
                    'lat_pulang' => $data['lat_pulang'] ?? null,
                    'lng_pulang' => $data['lng_pulang'] ?? null,
                    'pejabat_dikunjungi' => $data['pejabat_dikunjungi'] ?? null,
                    'ringkasan_hasil' => $data['ringkasan_hasil'] ?? null,
                    'status' => $data['status'],
                    'pdf_token' => Str::random(32),
                ]);
            }

            $itemModels = [];
            foreach ($items as $idx => $it) {
                $itemModels[$idx] = LaporanPerjadinItem::create([
                    'laporan_perjadin_id' => $perjadin->id,
                    'penugasan_id' => $it['penugasan_id'] ?? null,
                    'nama_kegiatan' => $it['nama_kegiatan'] ?? 'Kegiatan Lapangan',
                    'kecamatan_tujuan' => $it['kecamatan_tujuan'] ?? null,
                    'desa_tujuan' => $it['desa_tujuan'] ?? null,
                    'pejabat_ditemui' => $it['pejabat_ditemui'] ?? null,
                    'rincian_kegiatan' => $it['rincian_kegiatan'] ?? null,
                    'status' => $it['status'] ?? 'Selesai',
                    'waktu_mulai' => $it['waktu_mulai'] ?? null,
                    'waktu_selesai' => $it['waktu_selesai'] ?? null,
                    'lat' => $it['lat'] ?? null,
                    'lng' => $it['lng'] ?? null,
                ]);
            }

            if (!empty($uploadedFotos)) {
                $uploadDir = public_path('uploads/bukti');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                foreach ($uploadedFotos as $idx => $foto) {
                    $meta = $fotosMeta[$idx] ?? [];
                    $filename = 'android_pj_' . $perjadin->id . '_' . time() . '_' . Str::random(5) . '.' . $foto->getClientOriginalExtension();
                    $foto->move($uploadDir, $filename);

                    $itemIdx = $meta['item_index'] ?? null;
                    $savedPath = 'uploads/bukti/' . $filename;
                    LaporanPerjadinFoto::create([
                        'laporan_perjadin_id' => $perjadin->id,
                        'laporan_perjadin_item_id' => ($itemIdx !== null && isset($itemModels[$itemIdx])) ? $itemModels[$itemIdx]->id : null,
                        'file_path' => $savedPath,
                        'lat' => $meta['lat'] ?? null,
                        'lng' => $meta['lng'] ?? null,
                        'taken_at' => $meta['taken_at'] ?? now(),
                        'caption' => $meta['caption'] ?? null,
                    ]);

                    if ($itemIdx !== null && isset($items[$itemIdx]['penugasan_id'])) {
                        Penugasan::where('id', (int) $items[$itemIdx]['penugasan_id'])
                            ->where('user_id', $user->id)
                            ->whereNull('file_bukti')
                            ->update(['file_bukti' => $savedPath]);
                    }
                }
            }

            foreach ($items as $it) {
                if (!empty($it['penugasan_id'])) {
                    Penugasan::where('id', (int) $it['penugasan_id'])
                        ->where('user_id', $user->id)
                        ->where('status', 'Belum Mulai')
                        ->update(['status' => 'Berjalan']);
                }
            }

            return $perjadin;
        });

        return response()->json([
            'message' => 'Laporan Perjalanan Dinas berhasil disinkronkan.',
            'perjadin_id' => $perjadin->id,
            'pdf_url' => $perjadin->pdfUrl(),
        ]);
    }
}
