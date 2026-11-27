<?php

namespace App\Http\Controllers;

use App\Models\AlokasiTransport;
use App\Models\Kecamatan;
use App\Models\MasterTransport;
use App\Models\Pengaturan;
use App\Models\Penugasan;
use App\Services\TransportValidationService;
use App\Services\WorkloadService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TugasSayaController extends Controller
{
    public function __construct(
        private readonly WorkloadService $workloadService,
        private readonly TransportValidationService $transportService
    ) {}

    public function index(Request $request): View
    {
        $user = auth()->user();
        $tahun = (int) $request->input('tahun', now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        if ($bulan !== null && ($bulan < 1 || $bulan > 12)) {
            $bulan = null;
        }

        $rangeStart = $bulan
            ? Carbon::create($tahun, $bulan, 1)->startOfMonth()
            : Carbon::create($tahun, 1, 1)->startOfYear();
        $rangeEnd = $bulan
            ? Carbon::create($tahun, $bulan, 1)->endOfMonth()
            : Carbon::create($tahun, 12, 31)->endOfYear();

        $query = Penugasan::with([
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'kecamatan',
            'alokasiTransports' => fn ($q) => $q->orderBy('hari_ke')->orderBy('tgl_tugas'),
        ])
            ->where('user_id', $user->id)
            ->where(function ($q) use ($rangeStart, $rangeEnd) {
                $s = $rangeStart->format('Y-m-d');
                $e = $rangeEnd->format('Y-m-d');
                $q->whereBetween('deadline_tugas', [$s, $e])
                    ->orWhereHas('subKegiatan.periodeKegiatan', function ($pq) use ($s, $e) {
                        $pq->where('tgl_mulai', '<=', $e)->where('tgl_selesai', '>=', $s);
                    })
                    ->orWhereHas('alokasiTransports', function ($tq) use ($s, $e) {
                        $tq->whereBetween('tgl_tugas', [$s, $e]);
                    });
            });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $penugasans = $query->orderByRaw("CASE status 
                WHEN 'Revisi' THEN 1 
                WHEN 'Berjalan' THEN 2 
                WHEN 'Belum Mulai' THEN 3 
                WHEN 'Menunggu Verifikasi' THEN 4 
                WHEN 'Selesai' THEN 5 
                ELSE 6 
            END")
            ->orderBy('deadline_tugas')
            ->get();

        $workloadDate = $bulan ? Carbon::create($tahun, $bulan, 1) : now();
        $workload = $this->workloadService->calculateUserWorkload($user, $workloadDate);

        $totalHakTransport = (float) $user->alokasiTransports()
            ->where('status_spj', '!=', 'Ditolak')
            ->where(function ($q) use ($rangeStart, $rangeEnd) {
                $s = $rangeStart->format('Y-m-d');
                $e = $rangeEnd->format('Y-m-d');
                $q->whereBetween('tgl_tugas', [$s, $e])
                    ->orWhere(function ($sub) use ($s, $e) {
                        $sub->whereNull('tgl_tugas')
                            ->whereHas('periodeKegiatan', fn ($pq) => $pq->where('tgl_mulai', '<=', $e)->where('tgl_selesai', '>=', $s));
                    });
            })
            ->sum('nominal');

        // Total Agregat Per Tahun (sepanjang tahun terpilih)
        $yearStart = Carbon::create($tahun, 1, 1)->startOfYear()->format('Y-m-d');
        $yearEnd = Carbon::create($tahun, 12, 31)->endOfYear()->format('Y-m-d');

        $yearPenugasans = Penugasan::with('subKegiatan')
            ->where('user_id', $user->id)
            ->where(function ($q) use ($yearStart, $yearEnd) {
                $q->whereBetween('deadline_tugas', [$yearStart, $yearEnd])
                    ->orWhereHas('subKegiatan.periodeKegiatan', function ($pq) use ($yearStart, $yearEnd) {
                        $pq->where('tgl_mulai', '<=', $yearEnd)->where('tgl_selesai', '>=', $yearStart);
                    })
                    ->orWhereHas('alokasiTransports', function ($tq) use ($yearStart, $yearEnd) {
                        $tq->whereBetween('tgl_tugas', [$yearStart, $yearEnd]);
                    });
            })
            ->get();

        $totalHonorTahun = (float) $yearPenugasans->sum(function ($t) {
            if ($t->honor_total && (float) $t->honor_total > 0) {
                return (float) $t->honor_total;
            }
            $satuan = (float) ($t->honor_satuan ?: ($t->subKegiatan?->honor_per_satuan ?? 0));
            return $satuan * (int) $t->target_volume;
        });

        $totalTranslokTahun = (float) $user->alokasiTransports()
            ->where('status_spj', '!=', 'Ditolak')
            ->where(function ($q) use ($yearStart, $yearEnd) {
                $q->whereBetween('tgl_tugas', [$yearStart, $yearEnd])
                    ->orWhere(function ($sub) use ($yearStart, $yearEnd) {
                        $sub->whereNull('tgl_tugas')
                            ->whereHas('periodeKegiatan', fn ($pq) => $pq->where('tgl_mulai', '<=', $yearEnd)->where('tgl_selesai', '>=', $yearStart));
                    });
            })
            ->sum('nominal');

        $agregatTahun = [
            'tahun' => $tahun,
            'total_tugas' => $yearPenugasans->count(),
            'tugas_selesai' => $yearPenugasans->where('status', 'Selesai')->count(),
            'total_jam' => round((float) $yearPenugasans->sum(fn ($t) => $t->durasiJam()), 1),
            'total_honor' => $totalHonorTahun,
            'total_translok' => $totalTranslokTahun,
            'total_penerimaan' => $totalHonorTahun + $totalTranslokTahun,
        ];

        $tahunList = range(now()->year - 1, now()->year + 2);
        $bulanList = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $kecamatans = Kecamatan::orderBy('nama')->get();
        $defaultWonosoboId = $kecamatans->first(fn ($k) => strtolower(trim($k->nama)) === 'wonosobo')?->id ?? '';

        $transportMatrix = [];
        foreach (MasterTransport::all() as $mt) {
            $transportMatrix[$mt->kecamatan_asal_id][$mt->kecamatan_tujuan_id] = (float) $mt->nominal;
        }

        $maksDalamKab = (float) Pengaturan::get('maks_transport_dalam_kab', 170000);
        $tarifLuarKab = (float) Pengaturan::get('transport_luar_kab', 370000);

        // Siapkan pilihan wilayah tujuan translok per penugasan sesuai wilayah_tugas (Desa/SLS/Sub-SLS/NKS/Kecamatan)
        $kecByNormName = $kecamatans->keyBy(fn ($k) => strtolower(trim($k->nama)));
        foreach ($penugasans as $tugas) {
            $rawWilayah = $tugas->wilayah_tugas;
            $joinedRaw = is_array($rawWilayah)
                ? implode(', ', array_filter(array_map('strval', $rawWilayah)))
                : trim((string) $rawWilayah);
            $items = $joinedRaw !== ''
                ? array_values(array_filter(array_map('trim', preg_split('/,\s*(?![^()]*\))/', $joinedRaw) ?: [])))
                : [];

            $options = [];
            foreach ($items as $label) {
                $label = trim((string) $label);
                if ($label === '') {
                    continue;
                }

                $kecId = null;
                if (preg_match('/Kec\.?\s+([^,)]+)/i', $label, $m)) {
                    $kecName = strtolower(trim($m[1]));
                    $kecId = $kecByNormName->get($kecName)?->id;
                }
                if (!$kecId) {
                    foreach ($kecByNormName as $kName => $kObj) {
                        if (str_contains(strtolower($label), $kName)) {
                            $kecId = $kObj->id;
                            break;
                        }
                    }
                }
                $kecId = $kecId ?? $tugas->kecamatan_id;

                if ($kecId) {
                    $options[] = [
                        'label' => $label,
                        'kecamatan_id' => (string) $kecId,
                    ];
                }
            }

            if (empty($options)) {
                foreach ($kecamatans as $k) {
                    $options[] = [
                        'label' => 'Kec. ' . $k->nama,
                        'kecamatan_id' => (string) $k->id,
                    ];
                }
            }

            $tugas->setAttribute('wilayah_options', $options);

            $periode = $tugas->subKegiatan?->periodeKegiatan;
            $minTgl = $periode?->tgl_mulai?->format('Y-m-d');
            $maxTgl = $tugas->deadline_tugas?->format('Y-m-d') ?? $periode?->tgl_selesai?->format('Y-m-d');
            if ($minTgl && $maxTgl && $minTgl > $maxTgl) {
                $minTgl = $maxTgl;
            }
            $tugas->setAttribute('min_tgl', $minTgl);
            $tugas->setAttribute('max_tgl', $maxTgl);
            $tugas->setAttribute('rentang_tgl_label', ($minTgl && $maxTgl)
                ? Carbon::parse($minTgl)->translatedFormat('d M Y') . ' s.d. ' . Carbon::parse($maxTgl)->translatedFormat('d M Y')
                : null);
        }

        return view('tugas-saya.index', compact(
            'penugasans',
            'workload',
            'totalHakTransport',
            'agregatTahun',
            'tahun',
            'bulan',
            'tahunList',
            'bulanList',
            'kecamatans',
            'defaultWonosoboId',
            'transportMatrix',
            'maksDalamKab',
            'tarifLuarKab'
        ));
    }

    public function updateProgress(Request $request, Penugasan $penugasan): RedirectResponse
    {
        if ($penugasan->user_id !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengubah tugas ini.');
        }

        // Cek apakah masih ada alokasi translok yang wajib diisi tujuannya
        $belumIsiTranslok = $penugasan->alokasiTransports()
            ->where('status_spj', '!=', 'Ditolak')
            ->where(function ($q) {
                $q->where('tujuan_terisi', false)->orWhereNull('tgl_tugas');
            })
            ->exists();

        if ($belumIsiTranslok) {
            return back()->with('error', 'Harap lengkapi Tanggal & Lokasi Tujuan Translok terlebih dahulu sebelum memperbarui progres tugas.');
        }

        $data = $request->validate([
            'realisasi_volume' => ['required', 'integer', 'min:0'],
            'progres_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', 'in:Belum Mulai,Berjalan,Menunggu Verifikasi'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'file_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
        ]);

        $filePath = $penugasan->file_bukti;
        if ($request->hasFile('file_bukti')) {
            $uploadDir = public_path('uploads/bukti');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $file = $request->file('file_bukti');
            $filename = 'bukti_' . $penugasan->id . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $filePath = 'uploads/bukti/' . $filename;
        }

        $penugasan->update([
            'realisasi_volume' => $data['realisasi_volume'],
            'progres_persen' => $data['progres_persen'],
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? $penugasan->catatan,
            'file_bukti' => $filePath,
        ]);

        return back()->with('success', 'Progres tugas dan bukti pelaksanaan berhasil disimpan.');
    }

    /**
     * Petugas mengisi/melengkapi tujuan & tanggal translok (per hari, bisa > 1 kecamatan dalam 1 hari).
     */
    public function updateTranslok(Request $request, AlokasiTransport $alokasi): RedirectResponse
    {
        if ($alokasi->user_id !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengubah alokasi translok ini.');
        }

        $data = $request->validate([
            'tgl_tugas' => ['required', 'date'],
            'jenis_perjalanan' => ['required', 'in:dalam_kab,luar_kab'],
            'asal_kec_id' => ['nullable', 'exists:kecamatans,id'],
            'asal_perjalanan' => ['nullable', 'string', 'max:100'],
            'rute_kecamatan_ids' => ['required_if:jenis_perjalanan,dalam_kab', 'array'],
            'rute_kecamatan_ids.*' => ['nullable', 'exists:kecamatans,id'],
            'tujuan_luar_kab' => ['required_if:jenis_perjalanan,luar_kab', 'nullable', 'string', 'max:150'],
        ]);

        $tglNormalized = Carbon::parse($data['tgl_tugas'])->format('Y-m-d');

        // Cek rentang tanggal sesuai periode kegiatan / deadline tugas
        $penugasanTugas = $alokasi->penugasan;
        $periodeRef = $alokasi->periodeKegiatan ?? $penugasanTugas?->subKegiatan?->periodeKegiatan;
        $minTgl = $periodeRef?->tgl_mulai?->format('Y-m-d');
        $maxTgl = $penugasanTugas?->deadline_tugas?->format('Y-m-d') ?? $periodeRef?->tgl_selesai?->format('Y-m-d');
        if ($minTgl && $tglNormalized < $minTgl) {
            return back()->with('error', 'Tanggal tugas lapangan tidak boleh sebelum tanggal mulai kegiatan (' . Carbon::parse($minTgl)->format('d/m/Y') . ').');
        }
        if ($maxTgl && $tglNormalized > $maxTgl) {
            return back()->with('error', 'Tanggal tugas lapangan tidak boleh melewati batas akhir kegiatan (' . Carbon::parse($maxTgl)->format('d/m/Y') . ').');
        }

        // 1. Cek bentrok Anti-Double SPJ untuk tanggal tersebut (selain record ini sendiri)
        $conflict = AlokasiTransport::with('periodeKegiatan.masterKegiatan')
            ->where('user_id', auth()->id())
            ->where('id', '!=', $alokasi->id)
            ->where('status_spj', '!=', 'Ditolak')
            ->whereDate('tgl_tugas', $tglNormalized)
            ->first();

        if ($conflict) {
            $kegStr = $conflict->periodeKegiatan?->masterKegiatan?->nama ?? 'kegiatan lain';
            return back()->with('error', "Tanggal {$tglNormalized} sudah memiliki alokasi translok pada {$kegStr} (tidak boleh ada translok berbeda di tanggal yang sama).");
        }

        $ruteIds = array_values(array_filter(array_map('intval', (array) ($data['rute_kecamatan_ids'] ?? []))));
        if ($data['jenis_perjalanan'] === 'dalam_kab' && empty($ruteIds)) {
            return back()->with('error', 'Minimal pilih 1 kecamatan tujuan untuk perjalanan dalam kabupaten.');
        }

        $nominal = $this->transportService->calculateNominalFromMaster(
            $data['jenis_perjalanan'],
            !empty($data['asal_kec_id']) ? (int) $data['asal_kec_id'] : null,
            $ruteIds
        );

        // 2. Cek Sisa Pagu Periode
        $periode = $alokasi->periodeKegiatan;
        if ($periode && (float) $periode->pagu_transport > 0) {
            $terpakaiLain = (float) AlokasiTransport::where('periode_kegiatan_id', $periode->id)
                ->where('id', '!=', $alokasi->id)
                ->where('status_spj', '!=', 'Ditolak')
                ->sum('nominal');
            if (($terpakaiLain + $nominal) > (float) $periode->pagu_transport) {
                $sisa = max(0, (float) $periode->pagu_transport - $terpakaiLain);
                return back()->with('error', 'Melebihi sisa pagu transport periode (Sisa: Rp ' . number_format($sisa, 0, ',', '.') . ').');
            }
        }

        $asalText = $data['jenis_perjalanan'] === 'luar_kab'
            ? ($data['asal_perjalanan'] ?: 'Kabupaten Wonosobo')
            : ('Kec. ' . (Kecamatan::find($data['asal_kec_id'] ?? null)?->nama ?? 'Wonosobo'));

        $alokasi->update([
            'tgl_tugas' => $tglNormalized,
            'jenis_perjalanan' => $data['jenis_perjalanan'],
            'asal_perjalanan' => $asalText,
            'tujuan_luar_kab' => $data['jenis_perjalanan'] === 'luar_kab' ? $data['tujuan_luar_kab'] : null,
            'rute_kecamatan_ids' => $data['jenis_perjalanan'] === 'dalam_kab' ? $ruteIds : null,
            'kecamatan_id' => $data['jenis_perjalanan'] === 'dalam_kab' && !empty($ruteIds) ? end($ruteIds) : null,
            'nominal' => $nominal,
            'tujuan_terisi' => true,
        ]);

        return back()->with('success', 'Tujuan & tanggal translok Hari ke-' . $alokasi->hari_ke . ' berhasil disimpan (Rp ' . number_format($nominal, 0, ',', '.') . ').');
    }

    /**
     * Simpan seluruh hari translok sekaligus untuk satu penugasan.
     */
    public function updateTranslokBatch(Request $request, Penugasan $penugasan): RedirectResponse
    {
        if ($penugasan->user_id !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengubah alokasi translok ini.');
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:alokasi_transports,id'],
            'items.*.tgl_tugas' => ['required', 'date'],
            'items.*.jenis_perjalanan' => ['required', 'in:dalam_kab,luar_kab'],
            'items.*.asal_kec_id' => ['nullable', 'exists:kecamatans,id'],
            'items.*.asal_perjalanan' => ['nullable', 'string', 'max:100'],
            'items.*.rute_kecamatan_ids' => ['nullable', 'array'],
            'items.*.rute_kecamatan_ids.*' => ['nullable', 'exists:kecamatans,id'],
            'items.*.tujuan_luar_kab' => ['nullable', 'string', 'max:150'],
        ]);

        $periodeRef = $penugasan->subKegiatan?->periodeKegiatan;
        $minTgl = $periodeRef?->tgl_mulai?->format('Y-m-d');
        $maxTgl = $penugasan->deadline_tugas?->format('Y-m-d') ?? $periodeRef?->tgl_selesai?->format('Y-m-d');

        $batchIds = collect($data['items'])->pluck('id')->map(fn ($id) => (int) $id)->all();
        $usedDates = [];
        $prepared = [];
        $totalNominalBatch = 0.0;

        foreach ($data['items'] as $idx => $item) {
            $alokasi = AlokasiTransport::where('id', (int) $item['id'])
                ->where('penugasan_id', $penugasan->id)
                ->where('user_id', auth()->id())
                ->firstOrFail();

            $tglNormalized = Carbon::parse($item['tgl_tugas'])->format('Y-m-d');

            if ($minTgl && $tglNormalized < $minTgl) {
                return back()->with('error', 'Hari ke-' . $alokasi->hari_ke . ': tanggal tidak boleh sebelum ' . Carbon::parse($minTgl)->format('d/m/Y') . '.');
            }
            if ($maxTgl && $tglNormalized > $maxTgl) {
                return back()->with('error', 'Hari ke-' . $alokasi->hari_ke . ': tanggal tidak boleh melewati ' . Carbon::parse($maxTgl)->format('d/m/Y') . '.');
            }

            if (in_array($tglNormalized, $usedDates, true)) {
                return back()->with('error', "Tanggal {$tglNormalized} terduplikasi. Tidak boleh ada translok berbeda pada tanggal yang sama.");
            }
            $usedDates[] = $tglNormalized;

            $conflict = AlokasiTransport::with('periodeKegiatan.masterKegiatan')
                ->where('user_id', auth()->id())
                ->whereNotIn('id', $batchIds)
                ->where('status_spj', '!=', 'Ditolak')
                ->whereDate('tgl_tugas', $tglNormalized)
                ->first();

            if ($conflict) {
                $kegStr = $conflict->periodeKegiatan?->masterKegiatan?->nama ?? 'kegiatan lain';
                return back()->with('error', "Tanggal {$tglNormalized} sudah memiliki alokasi translok pada {$kegStr} (tidak boleh ada translok berbeda di tanggal yang sama).");
            }

            $ruteIds = array_values(array_filter(array_map('intval', (array) ($item['rute_kecamatan_ids'] ?? []))));
            if ($item['jenis_perjalanan'] === 'dalam_kab' && empty($ruteIds)) {
                return back()->with('error', 'Hari ke-' . $alokasi->hari_ke . ': minimal pilih 1 wilayah tujuan untuk perjalanan dalam kabupaten.');
            }
            if ($item['jenis_perjalanan'] === 'luar_kab' && empty(trim((string) ($item['tujuan_luar_kab'] ?? '')))) {
                return back()->with('error', 'Hari ke-' . $alokasi->hari_ke . ': kabupaten/kota tujuan luar kab wajib diisi.');
            }

            $nominal = $this->transportService->calculateNominalFromMaster(
                $item['jenis_perjalanan'],
                !empty($item['asal_kec_id']) ? (int) $item['asal_kec_id'] : null,
                $ruteIds
            );
            $totalNominalBatch += $nominal;

            $asalText = $item['jenis_perjalanan'] === 'luar_kab'
                ? ($item['asal_perjalanan'] ?: 'Kabupaten Wonosobo')
                : ('Kec. ' . (Kecamatan::find($item['asal_kec_id'] ?? null)?->nama ?? 'Wonosobo'));

            $prepared[] = [
                'model' => $alokasi,
                'payload' => [
                    'tgl_tugas' => $tglNormalized,
                    'jenis_perjalanan' => $item['jenis_perjalanan'],
                    'asal_perjalanan' => $asalText,
                    'tujuan_luar_kab' => $item['jenis_perjalanan'] === 'luar_kab' ? $item['tujuan_luar_kab'] : null,
                    'rute_kecamatan_ids' => $item['jenis_perjalanan'] === 'dalam_kab' ? $ruteIds : null,
                    'kecamatan_id' => $item['jenis_perjalanan'] === 'dalam_kab' && !empty($ruteIds) ? end($ruteIds) : null,
                    'nominal' => $nominal,
                    'tujuan_terisi' => true,
                ],
            ];
        }

        if ($periodeRef && (float) $periodeRef->pagu_transport > 0) {
            $terpakaiLain = (float) AlokasiTransport::where('periode_kegiatan_id', $periodeRef->id)
                ->whereNotIn('id', $batchIds)
                ->where('status_spj', '!=', 'Ditolak')
                ->sum('nominal');
            if (($terpakaiLain + $totalNominalBatch) > (float) $periodeRef->pagu_transport) {
                $sisa = max(0, (float) $periodeRef->pagu_transport - $terpakaiLain);
                return back()->with('error', 'Melebihi sisa pagu transport periode (Sisa: Rp ' . number_format($sisa, 0, ',', '.') . ').');
            }
        }

        DB::transaction(function () use ($prepared) {
            foreach ($prepared as $entry) {
                $entry['model']->update($entry['payload']);
            }
        });

        return back()->with('success', 'Seluruh ' . count($prepared) . ' hari translok berhasil disimpan (Total: Rp ' . number_format($totalNominalBatch, 0, ',', '.') . ').');
    }
}
