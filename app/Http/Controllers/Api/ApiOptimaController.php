<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PerjadinController;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\LaporanPerjadin;
use App\Models\LaporanPerjadinFoto;
use App\Models\LaporanPerjadinItem;
use App\Models\Penugasan;
use App\Models\RencanaHarian;
use App\Services\WorkloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiOptimaController extends Controller
{
    public function __construct(
        private readonly WorkloadService $workloadService
    ) {}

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
                    'has_transport' => $p->alokasiTransports->isNotEmpty(),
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

        return response()->json([
            'workload' => $workload,
            'tasks' => $penugasans,
            'kecamatans' => $kecamatans,
            'desas' => $desas,
            'recorded_perjadin' => $recordedPerjadin,
            'recorded_planning' => $recordedPlanning,
        ]);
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

        if ($data['status'] === 'Selesai' && ($existingFotoCount + count($uploadedFotos)) < 2) {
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
                    LaporanPerjadinFoto::create([
                        'laporan_perjadin_id' => $perjadin->id,
                        'laporan_perjadin_item_id' => ($itemIdx !== null && isset($itemModels[$itemIdx])) ? $itemModels[$itemIdx]->id : null,
                        'file_path' => 'uploads/bukti/' . $filename,
                        'lat' => $meta['lat'] ?? null,
                        'lng' => $meta['lng'] ?? null,
                        'taken_at' => $meta['taken_at'] ?? now(),
                        'caption' => $meta['caption'] ?? null,
                    ]);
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
