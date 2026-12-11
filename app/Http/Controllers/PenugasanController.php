<?php

namespace App\Http\Controllers;

use App\Models\AlokasiTransport;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Nks;
use App\Models\Penugasan;
use App\Models\PeriodeKegiatan;
use App\Models\Sls;
use App\Models\SubKegiatan;
use App\Models\SubSls;
use App\Services\ExcelImportExportService;
use App\Services\TransportValidationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenugasanController extends Controller
{
    public function __construct(
        private readonly TransportValidationService $transportService,
        private readonly ExcelImportExportService $excelService
    ) {}

    public function store(Request $request, SubKegiatan $sub): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'kecamatan_id' => ['nullable', 'exists:kecamatans,id'],
            'target_volume' => ['required', 'integer', 'min:1'],
            'satuan_volume' => ['required', 'string', 'max:50'],
            'bobot_poin' => ['nullable', 'integer'],
            'estimasi_jam_satuan' => ['nullable', 'numeric', 'min:0.1'],
            'honor_satuan' => ['nullable', 'numeric', 'min:0'],
            'deadline_tugas' => ['nullable', 'date'],
            'dapat_transport' => ['nullable', 'boolean'],
            'tgl_tugas_transport' => ['nullable', 'string'],
            'nominal_transport' => ['nullable', 'numeric', 'min:0'],
        ]);

        $jamPerSatuan = (float) ($request->estimasi_jam_satuan ?: ($sub->estimasi_jam_per_satuan ?: 1));
        $honorSatuan = (float) ($request->honor_satuan ?: ($sub->honor_per_satuan ?: 0));
        $targetVol = (int) $data['target_volume'];
        $estimasiJamTotal = round($jamPerSatuan * $targetVol, 2);
        $honorTotal = round($honorSatuan * $targetVol, 2);

        $needTransport = $request->boolean('dapat_transport');
        $dates = [];
        if ($needTransport) {
            $rawDates = array_filter(array_map('trim', explode(',', (string) $request->tgl_tugas_transport)));
            if (empty($rawDates)) {
                return back()->withInput()->with('error', 'Tanggal tugas transport wajib diisi jika transport diaktifkan.');
            }
            $dates = $rawDates;
        }

        try {
            DB::transaction(function () use ($sub, $data, $needTransport, $dates, $request, $estimasiJamTotal, $honorSatuan, $honorTotal) {
                $penugasan = Penugasan::create([
                    'sub_kegiatan_id' => $sub->id,
                    'user_id' => $data['user_id'],
                    'kecamatan_id' => $data['kecamatan_id'] ?? null,
                    'target_volume' => $data['target_volume'],
                    'satuan_volume' => $data['satuan_volume'],
                    'bobot_poin' => (int) round($estimasiJamTotal),
                    'estimasi_jam_total' => $estimasiJamTotal,
                    'honor_satuan' => $honorSatuan,
                    'honor_total' => $honorTotal,
                    'deadline_tugas' => $data['deadline_tugas'] ?? $sub->deadline_tahapan,
                    'status' => 'Belum Mulai',
                ]);

                if ($needTransport) {
                    $this->transportService->allocateForPenugasan(
                        $penugasan,
                        $dates,
                        (float) ($request->nominal_transport ?? 0),
                        $data['kecamatan_id'] ?? null
                    );
                }
            });

            if ($master = $sub->periodeKegiatan?->masterKegiatan) {
                app(\App\Services\RencanaSyncService::class)->syncMasterToRencana($master, false);
            }

            return back()->with('success', "Penugasan berhasil didistribusikan ({$estimasiJamTotal} jam kerja).");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, Penugasan $penugasan): RedirectResponse
    {
        $data = $request->validate([
            'kecamatan_id' => ['nullable', 'exists:kecamatans,id'],
            'target_volume' => ['required', 'integer', 'min:1'],
            'satuan_volume' => ['required', 'string', 'max:50'],
            'deadline_tugas' => ['nullable', 'date'],
            'status' => ['required', 'in:Belum Mulai,Berjalan,Menunggu Verifikasi,Selesai,Revisi'],
            'wilayah_tugas' => ['nullable'],
            'translok_items' => ['nullable', 'array'],
            'translok_items.*.id' => ['nullable', 'integer'],
            'translok_items.*.tgl_tugas' => ['nullable', 'date'],
            'translok_items.*.kecamatan_id' => ['nullable', 'exists:kecamatans,id'],
            'translok_items.*.nominal' => ['nullable', 'numeric', 'min:0'],
        ]);

        $sub = $penugasan->subKegiatan;
        $jamPerSatuan = (float) ($sub?->estimasi_jam_per_satuan ?: 1);
        $honorSatuan = (float) ($sub?->honor_per_satuan ?: 0);
        $targetVol = (int) $data['target_volume'];

        $jamTotal = round($targetVol * $jamPerSatuan, 2);
        $honorTotal = round($targetVol * $honorSatuan, 2);

        $cleanedWilayah = [];
        if (is_array($request->wilayah_tugas)) {
            $cleanedWilayah = array_values(array_filter(array_map('trim', $request->wilayah_tugas)));
        } elseif (!empty($data['wilayah_tugas'])) {
            $cleanedWilayah = array_values(array_filter(array_map('trim', preg_split('/,\s*(?![^()]*\))/', (string) $data['wilayah_tugas']) ?: [])));
        }

        $levelWilayah = $sub?->level_wilayah ?: ($penugasan->level_wilayah ?: 'kecamatan');
        if (!empty($cleanedWilayah)) {
            $validSet = $this->buildValidWilayahSet($levelWilayah);
            foreach ($cleanedWilayah as $wVal) {
                if (!isset($validSet[$wVal])) {
                    return back()->with('error', "Wilayah \"{$wVal}\" tidak ditemukan di Master Wilayah ({$levelWilayah}). Wajib memilih dari daftar autocomplete.");
                }
            }
        }

        try {
            DB::transaction(function () use ($request, $penugasan, $sub, $data, $targetVol, $jamTotal, $honorSatuan, $honorTotal, $cleanedWilayah, $levelWilayah) {
                $penugasan->update([
                    'kecamatan_id' => $data['kecamatan_id'] ?? null,
                    'level_wilayah' => $levelWilayah,
                    'target_volume' => $targetVol,
                    'satuan_volume' => $data['satuan_volume'],
                    'deadline_tugas' => $data['deadline_tugas'] ?? $penugasan->deadline_tugas,
                    'status' => $data['status'],
                    'estimasi_jam_total' => $jamTotal,
                    'bobot_poin' => (int) round($jamTotal),
                    'honor_satuan' => $honorSatuan,
                    'honor_total' => $honorTotal,
                    'wilayah_tugas' => $cleanedWilayah,
                ]);

                if ($request->has('translok_items') && is_array($request->input('translok_items'))) {
                    $this->syncTranslokItems($penugasan, $sub, $request->input('translok_items'), $data['kecamatan_id'] ?? null);
                }
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Penugasan untuk {$penugasan->user?->name} berhasil diperbarui.");
    }

    public function verify(Request $request, Penugasan $penugasan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Selesai,Revisi'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $penugasan->update([
            'status' => $data['status'],
            'catatan' => $data['catatan'] ?? $penugasan->catatan,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', "Status tugas diperbarui menjadi {$data['status']}.");
    }

    public function destroy(Penugasan $penugasan): RedirectResponse
    {
        $master = $penugasan->subKegiatan?->periodeKegiatan?->masterKegiatan;
        $penugasan->delete();

        if ($master) {
            app(\App\Services\RencanaSyncService::class)->syncMasterToRencana($master, false);
        }

        return back()->with('success', 'Penugasan berhasil dihapus.');
    }

    public function downloadTemplate(Request $request): StreamedResponse
    {
        $level = (string) $request->query('level', 'kecamatan');
        if (!in_array($level, ['kecamatan', 'desa', 'sls', 'sub_sls', 'nks'], true)) {
            $level = 'kecamatan';
        }

        $periode = $request->filled('periode_id')
            ? PeriodeKegiatan::with('subKegiatans')->find($request->integer('periode_id'))
            : null;

        return $this->excelService->downloadTemplatePenugasan($level, $periode);
    }

    public function import(Request $request, PeriodeKegiatan $periode): RedirectResponse
    {
        if ($periode->subKegiatans()->count() === 0) {
            return back()->with('error', 'Input tahapan kegiatan terlebih dahulu sebelum melakukan distribusi/import petugas.');
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:5120'],
            'sub_kegiatan_id' => ['nullable', 'integer'],
            'level_wilayah' => ['nullable', 'string', 'in:kecamatan,desa,sls,sub_sls,nks'],
        ]);

        $report = $this->excelService->importPenugasan(
            $request->file('file'),
            $periode,
            $request->filled('sub_kegiatan_id') ? $request->integer('sub_kegiatan_id') : null,
            $request->input('level_wilayah')
        );

        return back()->with('import_report', [
            'title' => "Laporan Import Penugasan ({$periode->nama_periode})",
            'success_count' => $report['success_count'],
            'errors' => $report['errors'],
        ]);
    }

    private function syncTranslokItems(Penugasan $penugasan, ?SubKegiatan $sub, array $items, $defaultKecId): void
    {
        $periodeId = $sub?->periode_kegiatan_id;
        $existingIds = $penugasan->alokasiTransports()->pluck('id')->all();
        $keptIds = [];
        $usedDates = [];

        foreach (array_values($items) as $idx => $item) {
            $tgl = !empty($item['tgl_tugas']) ? Carbon::parse($item['tgl_tugas'])->format('Y-m-d') : null;
            $kecId = !empty($item['kecamatan_id']) ? (int) $item['kecamatan_id'] : ($defaultKecId ? (int) $defaultKecId : $penugasan->kecamatan_id);
            $nominal = isset($item['nominal']) && $item['nominal'] !== '' ? (float) $item['nominal'] : 0;
            $rowId = !empty($item['id']) ? (int) $item['id'] : null;

            if ($tgl) {
                if (in_array($tgl, $usedDates, true)) {
                    throw new InvalidArgumentException("Tanggal translok {$tgl} duplikat pada penugasan ini.");
                }
                $usedDates[] = $tgl;

                $conflict = AlokasiTransport::with(['periodeKegiatan.masterKegiatan'])
                    ->where('user_id', $penugasan->user_id)
                    ->whereDate('tgl_tugas', $tgl)
                    ->when($rowId, fn ($q) => $q->where('id', '!=', $rowId))
                    ->first();

                if ($conflict) {
                    $kegName = $conflict->periodeKegiatan?->masterKegiatan?->nama ?? 'kegiatan lain';
                    throw new InvalidArgumentException("Bentrok Anti-Double SPJ: Petugas sudah tercatat transport pada tanggal {$tgl} ({$kegName}).");
                }
            }

            if ($rowId && in_array($rowId, $existingIds, true)) {
                $alokasi = AlokasiTransport::find($rowId);
                if ($alokasi) {
                    $alokasi->update([
                        'hari_ke' => $idx + 1,
                        'tgl_tugas' => $tgl,
                        'kecamatan_id' => $kecId,
                        'nominal' => $nominal,
                        'tujuan_terisi' => (bool) ($kecId || $alokasi->tujuan_luar_kab),
                    ]);
                    $keptIds[] = $rowId;
                }
            } else {
                $created = AlokasiTransport::create([
                    'penugasan_id' => $penugasan->id,
                    'periode_kegiatan_id' => $periodeId,
                    'user_id' => $penugasan->user_id,
                    'kecamatan_id' => $kecId,
                    'hari_ke' => $idx + 1,
                    'jenis_perjalanan' => $penugasan->jenis_perjalanan ?? 'dalam_kab',
                    'asal_perjalanan' => $penugasan->asal_perjalanan ?? 'Kecamatan Wonosobo',
                    'tujuan_luar_kab' => $penugasan->tujuan_luar_kab,
                    'rute_kecamatan_ids' => $kecId ? [$kecId] : null,
                    'tujuan_terisi' => (bool) $kecId,
                    'tgl_tugas' => $tgl,
                    'nominal' => $nominal,
                    'status_spj' => 'Draft',
                ]);
                $keptIds[] = $created->id;
            }
        }

        // Hapus baris Draft yang dibuang oleh user
        $toDelete = array_diff($existingIds, $keptIds);
        if (!empty($toDelete)) {
            AlokasiTransport::whereIn('id', $toDelete)
                ->where('status_spj', 'Draft')
                ->delete();
        }

        $penugasan->update([
            'jumlah_hari_transport' => $penugasan->alokasiTransports()->count(),
        ]);
    }

    /**
     * @return array<string, bool>
     */
    private function buildValidWilayahSet(string $level): array
    {
        $set = [];
        if ($level === 'kecamatan') {
            foreach (Kecamatan::query()->get(['nama']) as $k) {
                $set["Kec. {$k->nama}"] = true;
            }
        } elseif ($level === 'desa') {
            foreach (Desa::with('kecamatan:id,nama')->get(['id', 'id_kec', 'desa']) as $d) {
                $kecNama = $d->kecamatan?->nama ?? '-';
                $set["{$d->desa} (Kec {$kecNama})"] = true;
            }
        } elseif ($level === 'sls') {
            foreach (Sls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'sls']) as $s) {
                $kecNama = $s->kecamatan?->nama ?? '-';
                $desaNama = $s->desa?->desa ?? '-';
                $set["{$s->sls} (Kec {$kecNama}, Desa {$desaNama})"] = true;
            }
        } elseif ($level === 'sub_sls') {
            foreach (SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'subsls']) as $sub) {
                $kecNama = $sub->kecamatan?->nama ?? '-';
                $desaNama = $sub->desa?->desa ?? '-';
                $set["{$sub->subsls} (Kec {$kecNama}, Desa {$desaNama})"] = true;
            }
        } elseif ($level === 'nks') {
            foreach (Nks::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'nks', 'sls']) as $n) {
                $kecNama = $n->kecamatan?->nama ?? '-';
                $desaNama = $n->desa?->desa ?? '-';
                $slsText = $n->sls ? " - {$n->sls}" : '';
                $set["NKS {$n->nks}{$slsText} (Kec {$kecNama}, Desa {$desaNama})"] = true;
            }
        }

        return $set;
    }

    public function editMassal(SubKegiatan $sub)
    {
        $sub->load([
            'periodeKegiatan.masterKegiatan',
            'penugasans' => fn ($q) => $q->with(['user:id,name,nip,role', 'kecamatan:id,kode,nama']),
        ]);

        $isPersiapanOrMonev = in_array(mb_strtolower(trim((string) $sub->jenis_tahapan)), ['persiapan', 'monev'], true);
        $level = $sub->level_wilayah ?: 'kecamatan';
        $neededLabels = [];
        if (!$isPersiapanOrMonev) {
            foreach ($sub->penugasans as $p) {
                if (is_array($p->wilayah_tugas)) {
                    foreach ($p->wilayah_tugas as $lbl) {
                        $t = trim((string) $lbl);
                        if ($t !== '') {
                            $neededLabels[$t] = true;
                        }
                    }
                }
            }
        }
        $labelToCode = $isPersiapanOrMonev ? [] : $this->buildLabelToCodeMap($level, array_keys($neededLabels));

        $rows = $sub->penugasans
            ->values()
            ->map(function (Penugasan $p) use ($labelToCode, $isPersiapanOrMonev) {
                $labels = is_array($p->wilayah_tugas)
                    ? array_values(array_filter(array_map('trim', $p->wilayah_tugas)))
                    : [];

                $codes = [];
                if (!$isPersiapanOrMonev) {
                    foreach ($labels as $lbl) {
                        if (isset($labelToCode[$lbl])) {
                            $codes[] = $labelToCode[$lbl];
                        }
                    }

                    if (empty($codes) && empty($labels) && $p->kecamatan) {
                        $codes[] = (string) $p->kecamatan->kode;
                        $labels[] = "Kec. {$p->kecamatan->nama}";
                    }
                }

                return [
                    'id' => $p->id,
                    'user_name' => $p->user?->name ?? 'Tanpa Nama',
                    'user_nip' => $p->user?->nip ?: '-',
                    'user_role' => $p->user?->role ?? '-',
                    'catatan' => (string) ($p->catatan ?? ''),
                    'target_volume' => (int) $p->target_volume,
                    'satuan_volume' => (string) $p->satuan_volume,
                    'id_wilayah' => implode(', ', $codes),
                    'wilayah_labels' => $labels,
                    'wilayah_display' => implode('; ', $labels),
                    'kecamatan_id' => $p->kecamatan_id,
                    'kecamatan_nama' => $p->kecamatan?->nama ?? '',
                ];
            })
            ->all();

        return view('penugasan.edit_massal', compact('sub', 'rows', 'isPersiapanOrMonev'));
    }

    public function validateEditMassal(Request $request, SubKegiatan $sub): JsonResponse
    {
        $rows = $request->input('rows', []);
        if (!is_array($rows)) {
            return response()->json(['message' => 'Format data tidak valid.'], 422);
        }

        $isPersiapanOrMonev = in_array(mb_strtolower(trim((string) $sub->jenis_tahapan)), ['persiapan', 'monev'], true);
        $level = $sub->level_wilayah ?: 'kecamatan';
        $results = [];

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $target = $row['target_volume'] ?? null;
            $satuan = trim((string) ($row['satuan_volume'] ?? ''));
            $rawIdWilayah = trim((string) ($row['id_wilayah'] ?? ''));

            $errors = [];
            $errorFields = [];
            if (!is_numeric($target) || (int) $target < 1) {
                $errors[] = 'Target minimal 1';
                $errorFields[] = 'target_volume';
            }
            if ($satuan === '') {
                $errors[] = 'Satuan wajib diisi';
                $errorFields[] = 'satuan_volume';
            } elseif (mb_strlen($satuan) > 50) {
                $errors[] = 'Satuan maksimal 50 karakter';
                $errorFields[] = 'satuan_volume';
            }

            if ($isPersiapanOrMonev) {
                $resolved = ['valid' => true, 'error' => '', 'labels' => [], 'kecamatan_id' => null, 'code_normalized' => ''];
            } else {
                $resolved = $this->resolveWilayahIdList($rawIdWilayah, $level);
                if (!$resolved['valid']) {
                    $errors[] = $resolved['error'];
                    $errorFields[] = 'id_wilayah';
                }
            }

            $results[] = [
                'id' => $id,
                'valid' => empty($errors),
                'error' => implode('; ', $errors),
                'error_fields' => $errorFields,
                'wilayah_labels' => $resolved['labels'],
                'wilayah_display' => implode('; ', $resolved['labels']),
                'kecamatan_id' => $resolved['kecamatan_id'],
                'code_normalized' => $resolved['code_normalized'],
            ];
        }

        return response()->json(['results' => $results]);
    }

    public function saveEditMassal(Request $request, SubKegiatan $sub): JsonResponse
    {
        $rows = $request->input('rows', []);
        if (!is_array($rows) || empty($rows)) {
            return response()->json(['ok' => false, 'message' => 'Tidak ada data penugasan untuk disimpan.'], 422);
        }

        $sub->load('periodeKegiatan');
        $isPersiapanOrMonev = in_array(mb_strtolower(trim((string) $sub->jenis_tahapan)), ['persiapan', 'monev'], true);
        $level = $sub->level_wilayah ?: 'kecamatan';
        $jamPerSatuan = (float) ($sub->estimasi_jam_per_satuan ?: 1);
        $honorSatuan = (float) ($sub->honor_per_satuan ?: 0);

        $penugasanMap = $sub->penugasans()->get()->keyBy('id');
        $prepared = [];
        $errors = [];

        foreach ($rows as $idx => $row) {
            $id = (int) ($row['id'] ?? 0);
            /** @var Penugasan|null $penugasan */
            $penugasan = $penugasanMap->get($id);
            if (!$penugasan) {
                $errors[] = 'Baris ' . ($idx + 1) . ': Data penugasan tidak ditemukan pada tahapan ini.';
                continue;
            }

            $targetRaw = $row['target_volume'] ?? null;
            $satuan = trim((string) ($row['satuan_volume'] ?? ''));
            $rawIdWilayah = trim((string) ($row['id_wilayah'] ?? ''));
            $catatan = trim((string) ($row['catatan'] ?? ''));

            if (!is_numeric($targetRaw) || (int) $targetRaw < 1) {
                $errors[] = "Baris " . ($idx + 1) . " ({$penugasan->user?->name}): Target minimal 1.";
                continue;
            }
            if ($satuan === '' || mb_strlen($satuan) > 50) {
                $errors[] = "Baris " . ($idx + 1) . " ({$penugasan->user?->name}): Satuan wajib diisi (maks 50 karakter).";
                continue;
            }

            if ($isPersiapanOrMonev) {
                $resolved = [
                    'valid' => true,
                    'labels' => is_array($penugasan->wilayah_tugas) ? $penugasan->wilayah_tugas : [],
                    'kecamatan_id' => $penugasan->kecamatan_id,
                ];
            } else {
                $resolved = $this->resolveWilayahIdList($rawIdWilayah, $level);
                if (!$resolved['valid']) {
                    $errors[] = "Baris " . ($idx + 1) . " ({$penugasan->user?->name}): {$resolved['error']}";
                    continue;
                }
            }

            $targetVol = (int) $targetRaw;
            $jamTotal = round($targetVol * $jamPerSatuan, 2);
            $honorTotal = round($targetVol * $honorSatuan, 2);

            $prepared[] = [
                'model' => $penugasan,
                'urutan' => $idx + 1,
                'catatan' => $catatan !== '' ? $catatan : $penugasan->catatan,
                'target_volume' => $targetVol,
                'satuan_volume' => $satuan,
                'wilayah_tugas' => $resolved['labels'],
                'kecamatan_id' => $resolved['kecamatan_id'] ?? $penugasan->kecamatan_id,
                'estimasi_jam_total' => $jamTotal,
                'bobot_poin' => (int) round($jamTotal),
                'honor_total' => $honorTotal,
            ];
        }

        if (!empty($errors)) {
            return response()->json([
                'ok' => false,
                'message' => $errors[0],
                'errors' => $errors,
            ], 422);
        }

        DB::transaction(function () use ($prepared, $isPersiapanOrMonev) {
            foreach ($prepared as $item) {
                $updateData = [
                    'target_volume' => $item['target_volume'],
                    'satuan_volume' => $item['satuan_volume'],
                    'wilayah_tugas' => $item['wilayah_tugas'],
                    'kecamatan_id' => $item['kecamatan_id'],
                    'estimasi_jam_total' => $item['estimasi_jam_total'],
                    'bobot_poin' => $item['bobot_poin'],
                    'honor_total' => $item['honor_total'],
                ];
                if ($isPersiapanOrMonev) {
                    $updateData['urutan'] = $item['urutan'];
                    $updateData['catatan'] = $item['catatan'];
                }
                $item['model']->update($updateData);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => count($prepared) . ' penugasan berhasil diperbarui secara massal.',
            'redirect' => route('kegiatan.periode.show', $sub->periodeKegiatan),
        ]);
    }

    /**
     * @param array<int, string> $neededLabels
     * @return array<string, string>
     */
    private function buildLabelToCodeMap(string $level, array $neededLabels = []): array
    {
        $map = [];

        $loadLevel = function (string $lvl) use (&$map) {
            if ($lvl === 'kecamatan') {
                foreach (Kecamatan::query()->get(['kode', 'nama']) as $k) {
                    $map["Kec. {$k->nama}"] = (string) $k->kode;
                }
            } elseif ($lvl === 'desa') {
                foreach (Desa::with('kecamatan:id,nama')->get(['id', 'id_kec', 'kd_desa', 'desa']) as $d) {
                    $kecNama = $d->kecamatan?->nama ?? '-';
                    $map["{$d->desa} (Kec {$kecNama})"] = (string) $d->kd_desa;
                }
            } elseif ($lvl === 'sls') {
                foreach (Sls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'id_sls', 'sls']) as $s) {
                    $kecNama = $s->kecamatan?->nama ?? '-';
                    $desaNama = $s->desa?->desa ?? '-';
                    $map["{$s->sls} (Kec {$kecNama}, Desa {$desaNama})"] = (string) $s->id_sls;
                }
            } elseif ($lvl === 'sub_sls') {
                foreach (SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'id_subsls', 'subsls']) as $sub) {
                    $kecNama = $sub->kecamatan?->nama ?? '-';
                    $desaNama = $sub->desa?->desa ?? '-';
                    $map["{$sub->subsls} (Kec {$kecNama}, Desa {$desaNama})"] = (string) $sub->id_subsls;
                }
            } elseif ($lvl === 'nks') {
                foreach (Nks::with(['kecamatan:id,nama', 'desa:id,desa'])->get(['id', 'id_kec', 'id_desa', 'nks', 'sls']) as $n) {
                    $kecNama = $n->kecamatan?->nama ?? '-';
                    $desaNama = $n->desa?->desa ?? '-';
                    $slsText = $n->sls ? " - {$n->sls}" : '';
                    $map["NKS {$n->nks}{$slsText} (Kec {$kecNama}, Desa {$desaNama})"] = (string) $n->nks;
                }
            }
        };

        // Selalu muat kecamatan & desa (ringan) + level tahapan saat ini
        $loadLevel('kecamatan');
        $loadLevel('desa');
        if (!in_array($level, ['kecamatan', 'desa'], true)) {
            $loadLevel($level);
        }

        // Jika masih ada label tersimpan dari level lain (mis. habis ganti level tahapan), muat level lainnya
        if (!empty($neededLabels)) {
            $hasMissing = false;
            foreach ($neededLabels as $lbl) {
                if (!isset($map[$lbl])) {
                    $hasMissing = true;
                    break;
                }
            }
            if ($hasMissing) {
                foreach (['sls', 'sub_sls', 'nks'] as $otherLvl) {
                    if ($otherLvl !== $level) {
                        $loadLevel($otherLvl);
                    }
                }
            }
        }

        return $map;
    }

    /**
     * @return array{valid: bool, error: string, labels: array<int, string>, kecamatan_id: ?int, code_normalized: string}
     */
    private function resolveWilayahIdList(string $raw, string $level): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [
                'valid' => false,
                'error' => 'ID Wilayah wajib diisi.',
                'labels' => [],
                'kecamatan_id' => null,
                'code_normalized' => '',
            ];
        }

        $tokens = array_values(array_filter(array_map('trim', preg_split('/[\s,;|\r\n]+/', $trimmed) ?: [])));
        $labels = [];
        $codes = [];
        $firstKecId = null;

        foreach ($tokens as $token) {
            $res = $this->resolveWilayahIdToken($token, $level);
            if (!$res['valid']) {
                return [
                    'valid' => false,
                    'error' => $res['detail'],
                    'labels' => [],
                    'kecamatan_id' => null,
                    'code_normalized' => $trimmed,
                ];
            }
            $labels[] = $res['label'];
            $codes[] = $res['code'];
            if ($firstKecId === null && $res['kecamatan_id'] !== null) {
                $firstKecId = $res['kecamatan_id'];
            }
        }

        return [
            'valid' => true,
            'error' => '',
            'labels' => array_values(array_unique($labels)),
            'kecamatan_id' => $firstKecId,
            'code_normalized' => implode(', ', array_values(array_unique($codes))),
        ];
    }

    /**
     * @return array{valid: bool, code: string, label: string, detail: string, kecamatan_id: ?int}
     */
    private function resolveWilayahIdToken(string $rawCode, string $level): array
    {
        if ($level === 'nks') {
            $nks = Nks::with(['kecamatan:id,nama', 'desa:id,desa'])
                ->where('nks', trim($rawCode))
                ->first();
            if ($nks) {
                $kecNama = $nks->kecamatan?->nama ?? '-';
                $desaNama = $nks->desa?->desa ?? '-';
                $slsText = $nks->sls ? " - {$nks->sls}" : '';
                return [
                    'valid' => true,
                    'code' => (string) $nks->nks,
                    'label' => "NKS {$nks->nks}{$slsText} (Kec {$kecNama}, Desa {$desaNama})",
                    'detail' => "NKS {$nks->nks}",
                    'kecamatan_id' => $nks->id_kec,
                ];
            }
        }

        $digits = preg_replace('/\D+/', '', $rawCode);
        if ($digits === '') {
            return [
                'valid' => false,
                'code' => $rawCode,
                'label' => '',
                'detail' => "ID Wilayah \"{$rawCode}\" tidak valid.",
                'kecamatan_id' => null,
            ];
        }

        $len = strlen($digits);

        if ($len === 16) {
            $ss = SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])
                ->where('id_subsls', $digits)
                ->first();
            if ($ss) {
                $kecNama = $ss->kecamatan?->nama ?? '-';
                $desaNama = $ss->desa?->desa ?? '-';
                return [
                    'valid' => true,
                    'code' => $digits,
                    'label' => "{$ss->subsls} (Kec {$kecNama}, Desa {$desaNama})",
                    'detail' => "Sub-SLS {$digits}",
                    'kecamatan_id' => $ss->id_kec,
                ];
            }
            return [
                'valid' => false,
                'code' => $digits,
                'label' => '',
                'detail' => "ID Sub-SLS {$digits} (16 digit) tidak ditemukan.",
                'kecamatan_id' => null,
            ];
        }

        if ($len === 14) {
            $s = Sls::with(['kecamatan:id,nama', 'desa:id,desa'])
                ->where('id_sls', $digits)
                ->first();
            if ($s) {
                $kecNama = $s->kecamatan?->nama ?? '-';
                $desaNama = $s->desa?->desa ?? '-';
                return [
                    'valid' => true,
                    'code' => $digits,
                    'label' => "{$s->sls} (Kec {$kecNama}, Desa {$desaNama})",
                    'detail' => "SLS {$digits}",
                    'kecamatan_id' => $s->id_kec,
                ];
            }
            return [
                'valid' => false,
                'code' => $digits,
                'label' => '',
                'detail' => "ID SLS {$digits} (14 digit) tidak ditemukan.",
                'kecamatan_id' => null,
            ];
        }

        if ($len === 10) {
            $d = Desa::with('kecamatan:id,nama')
                ->where('kd_desa', $digits)
                ->first();
            if ($d) {
                $kecNama = $d->kecamatan?->nama ?? '-';
                return [
                    'valid' => true,
                    'code' => $digits,
                    'label' => "{$d->desa} (Kec {$kecNama})",
                    'detail' => "Desa {$digits}",
                    'kecamatan_id' => $d->id_kec,
                ];
            }
            return [
                'valid' => false,
                'code' => $digits,
                'label' => '',
                'detail' => "ID Desa {$digits} (10 digit) tidak ditemukan.",
                'kecamatan_id' => null,
            ];
        }

        if ($len === 7) {
            $k = Kecamatan::where('kode', $digits)->first();
            if ($k) {
                return [
                    'valid' => true,
                    'code' => $digits,
                    'label' => "Kec. {$k->nama}",
                    'detail' => "Kecamatan {$digits}",
                    'kecamatan_id' => $k->id,
                ];
            }
            return [
                'valid' => false,
                'code' => $digits,
                'label' => '',
                'detail' => "ID Kecamatan {$digits} (7 digit) tidak ditemukan.",
                'kecamatan_id' => null,
            ];
        }

        return [
            'valid' => false,
            'code' => $digits,
            'label' => '',
            'detail' => "Panjang ID Wilayah \"{$rawCode}\" ({$len} digit) tidak valid (harus 7, 10, 14, atau 16 digit).",
            'kecamatan_id' => null,
        ];
    }
}
