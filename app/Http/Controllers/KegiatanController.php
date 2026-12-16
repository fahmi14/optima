<?php

namespace App\Http\Controllers;

use App\Models\Kecamatan;
use App\Models\MasterKegiatan;
use App\Models\NoSurat;
use App\Models\PeriodeKegiatan;
use App\Models\SubKegiatan;
use App\Models\TimKerja;
use App\Models\User;
use App\Services\ExcelImportExportService;
use App\Services\RencanaSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KegiatanController extends Controller
{
    public function __construct(
        private readonly ExcelImportExportService $excelService
    ) {}

    public function index(Request $request): View
    {
        $query = MasterKegiatan::with([
            'timKerja:id,nama',
            'periodes' => function ($q) use ($request) {
                if ($request->filled('periode')) {
                    $q->where('nama_periode', $request->periode);
                }
                if ($request->filled('bulan')) {
                    $parts = explode('-', $request->bulan);
                    if (count($parts) === 2) {
                        $q->where(function ($sub) use ($parts) {
                            $sub->whereYear('tgl_mulai', (int) $parts[0])
                                ->whereMonth('tgl_mulai', (int) $parts[1]);
                        })->orWhere(function ($sub) use ($parts) {
                            $sub->whereYear('tgl_selesai', (int) $parts[0])
                                ->whereMonth('tgl_selesai', (int) $parts[1]);
                        });
                    }
                }
                $q->orderBy('tgl_mulai');
            },
            'periodes.pokItem:id,uraian,akun_kode,ro_kode,jumlah',
            'periodes.pokTransportItem:id,uraian,akun_kode,ro_kode,jumlah',
        ]);

        $auth = auth()->user();
        if ($auth->hasRole('katim')) {
            $katimTeamIds = $auth->managedTimKerjaIds();
            $query->where(function ($q) use ($katimTeamIds) {
                if (empty($katimTeamIds)) {
                    $q->whereRaw('1 = 0');
                    return;
                }
                $q->whereIn('tim_kerja_id', $katimTeamIds)
                    ->orWhereHas('periodes.subKegiatans', fn ($sq) => $sq->whereIn('tim_kerja_id', $katimTeamIds));
            });
        }

        if ($request->filled('tim_kerja_id')) {
            $filterTimId = (int) $request->tim_kerja_id;
            $query->where(function ($q) use ($filterTimId) {
                $q->where('tim_kerja_id', $filterTimId)
                    ->orWhereHas('periodes.subKegiatans', fn ($sq) => $sq->where('tim_kerja_id', $filterTimId));
            });
        }

        if ($request->filled('tahun')) {
            $query->where('tahun', $request->tahun);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('periodes', fn ($pq) => $pq->where('nama_periode', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('periode') || $request->filled('bulan')) {
            $query->whereHas('periodes', function ($q) use ($request) {
                if ($request->filled('periode')) {
                    $q->where('nama_periode', $request->periode);
                }
                if ($request->filled('bulan')) {
                    $parts = explode('-', $request->bulan);
                    if (count($parts) === 2) {
                        $q->where(function ($sub) use ($parts) {
                            $sub->whereYear('tgl_mulai', (int) $parts[0])
                                ->whereMonth('tgl_mulai', (int) $parts[1]);
                        })->orWhere(function ($sub) use ($parts) {
                            $sub->whereYear('tgl_selesai', (int) $parts[0])
                                ->whereMonth('tgl_selesai', (int) $parts[1]);
                        });
                    }
                }
            });
        }

        $kegiatans = $query->orderByDesc('tahun')->orderBy('nama')->paginate(12)->withQueryString();

        // Hitung statistik per periode via agregasi SQL langsung agar tidak memuat ribuan model Penugasan/Transport
        $periodeIds = $kegiatans->getCollection()->flatMap->periodes->pluck('id')->all();
        $periodeStats = [];
        if (!empty($periodeIds)) {
            $subCounts = SubKegiatan::query()
                ->whereIn('periode_kegiatan_id', $periodeIds)
                ->selectRaw('periode_kegiatan_id, COUNT(*) as sub_count')
                ->groupBy('periode_kegiatan_id')
                ->pluck('sub_count', 'periode_kegiatan_id');

            $penugasanAgg = DB::table('penugasans')
                ->join('sub_kegiatans', 'penugasans.sub_kegiatan_id', '=', 'sub_kegiatans.id')
                ->whereIn('sub_kegiatans.periode_kegiatan_id', $periodeIds)
                ->groupBy('sub_kegiatans.periode_kegiatan_id')
                ->selectRaw('sub_kegiatans.periode_kegiatan_id as periode_id')
                ->selectRaw('COUNT(penugasans.id) as total_tasks')
                ->selectRaw("SUM(CASE WHEN penugasans.status = 'Selesai' THEN 1 ELSE 0 END) as done_tasks")
                ->selectRaw('COALESCE(SUM(CASE WHEN penugasans.honor_total > 0 THEN penugasans.honor_total ELSE (CASE WHEN penugasans.honor_satuan > 0 THEN penugasans.honor_satuan ELSE COALESCE(sub_kegiatans.honor_per_satuan, 0) END) * penugasans.target_volume END), 0) as total_honor')
                ->get()
                ->keyBy('periode_id');

            $transportAgg = DB::table('alokasi_transports')
                ->whereIn('periode_kegiatan_id', $periodeIds)
                ->where(function ($q) {
                    $q->whereNull('status_spj')->orWhere('status_spj', '!=', 'Ditolak');
                })
                ->groupBy('periode_kegiatan_id')
                ->selectRaw('periode_kegiatan_id, COALESCE(SUM(nominal), 0) as total_transport')
                ->pluck('total_transport', 'periode_kegiatan_id');

            foreach ($periodeIds as $pid) {
                $pRow = $penugasanAgg->get($pid);
                $periodeStats[$pid] = [
                    'sub_count' => (int) ($subCounts[$pid] ?? 0),
                    'total_tasks' => (int) ($pRow->total_tasks ?? 0),
                    'done_tasks' => (int) ($pRow->done_tasks ?? 0),
                    'total_honor' => (float) ($pRow->total_honor ?? 0),
                    'total_transport' => (float) ($transportAgg[$pid] ?? 0),
                ];
            }
        }

        $timKerjas = TimKerja::orderBy('nama')->get(['id', 'nama']);
        $isAdmin = $auth->hasRole('admin');
        $managedTimIds = $auth->managedTimKerjaIds();
        $canChooseTimKerja = $isAdmin || count($managedTimIds) > 1;
        $selectableTimKerjas = $isAdmin ? $timKerjas : $timKerjas->whereIn('id', $managedTimIds)->values();
        $defaultTimKerjaId = $isAdmin ? null : ($managedTimIds[0] ?? $auth->tim_kerja_id);
        $tahunList = MasterKegiatan::select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        $periodeList = PeriodeKegiatan::select('nama_periode')->distinct()->orderBy('nama_periode')->pluck('nama_periode');

        return view('kegiatan.index', compact('kegiatans', 'periodeStats', 'timKerjas', 'selectableTimKerjas', 'canChooseTimKerja', 'defaultTimKerjaId', 'tahunList', 'periodeList'));
    }

    public function storeMaster(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tim_kerja_id' => ['required', 'exists:tim_kerjas,id'],
            'nama' => ['required', 'string', 'max:255'],
            'nama_lengkap' => ['nullable', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2099'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $auth = auth()->user();
        if ($auth && !$auth->hasRole('admin') && $auth->hasRole('katim')) {
            $managedIds = $auth->managedTimKerjaIds();
            if (count($managedIds) === 1) {
                $data['tim_kerja_id'] = $managedIds[0];
            } elseif (!empty($managedIds)) {
                abort_unless(in_array((int) $data['tim_kerja_id'], $managedIds, true), 403);
            }
        }

        $master = MasterKegiatan::create($data);

        try {
            app(\App\Services\KintraService::class)->pushMasterAndAllocate($master);
        } catch (\Throwable) {
            // Jangan gagalkan pembuatan master kegiatan jika KINTRA tidak terjangkau
        }

        return back()->with('success', 'Master Kegiatan berhasil dibuat.');
    }

    public function updateMaster(Request $request, MasterKegiatan $master, RencanaSyncService $syncService): RedirectResponse
    {
        $data = $request->validate([
            'tim_kerja_id' => ['required', 'exists:tim_kerjas,id'],
            'nama' => ['required', 'string', 'max:255'],
            'nama_lengkap' => ['nullable', 'string', 'max:255'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2099'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $auth = auth()->user();
        if ($auth && !$auth->hasRole('admin') && $auth->hasRole('katim')) {
            $managedIds = $auth->managedTimKerjaIds();
            if (count($managedIds) === 1) {
                $data['tim_kerja_id'] = $managedIds[0];
            } elseif (!empty($managedIds)) {
                abort_unless(in_array((int) $data['tim_kerja_id'], $managedIds, true), 403);
            }
        }

        $master->update($data);
        $syncService->syncMasterToRencana($master, false);

        return back()->with('success', 'Master Kegiatan berhasil diperbarui dan disinkronkan ke Rencana Kegiatan.');
    }

    public function syncToRencana(Request $request, RencanaSyncService $syncService): RedirectResponse
    {
        $auth = auth()->user();
        $query = MasterKegiatan::query();

        if ($auth->hasRole('katim')) {
            $katimTeamIds = $auth->managedTimKerjaIds();
            if (empty($katimTeamIds)) {
                return back()->with('error', 'Anda belum terhubung dengan Tim Kerja mana pun.');
            }
            $query->whereIn('tim_kerja_id', $katimTeamIds);
        }

        if ($request->filled('tahun')) {
            $query->where('tahun', (int) $request->input('tahun'));
        }

        $masters = $query->get();
        if ($masters->isEmpty()) {
            return back()->with('error', 'Tidak ada Master Kegiatan yang dapat disinkronkan.');
        }

        $count = 0;
        foreach ($masters as $master) {
            $syncService->syncMasterToRencana($master, true);
            $count++;
        }

        return back()->with('success', "Berhasil menyinkronkan {$count} kegiatan beserta alokasi petugas ke Rencana Kegiatan.");
    }

    public function syncMasterToRencana(MasterKegiatan $master, RencanaSyncService $syncService): RedirectResponse
    {
        $auth = auth()->user();
        if ($auth->hasRole('katim')) {
            $katimTeamIds = $auth->managedTimKerjaIds();
            abort_unless(in_array((int) $master->tim_kerja_id, $katimTeamIds, true), 403);
        }

        $syncService->syncMasterToRencana($master, true);

        return back()->with('success', "Kegiatan \"{$master->nama}\" dan alokasi petugas berhasil disinkronkan ke Rencana Kegiatan.");
    }

    public function destroyMaster(MasterKegiatan $master): RedirectResponse
    {
        $subIds = SubKegiatan::whereHas('periodeKegiatan', fn ($q) => $q->where('master_kegiatan_id', $master->id))->pluck('id');
        if ($subIds->isNotEmpty()) {
            NoSurat::whereIn('sub_kegiatan_id', $subIds)->update(['is_unused' => true]);
        }
        $master->delete();

        return back()->with('success', 'Master Kegiatan berhasil dihapus.');
    }

    public function storePeriode(Request $request, MasterKegiatan $master): RedirectResponse
    {
        $data = $request->validate([
            'nama_periode' => ['required', 'string', 'max:255'],
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_selesai' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'pagu_transport' => ['required', 'numeric', 'min:0'],
            'pagu_honor' => ['nullable', 'numeric', 'min:0'],
            'pok_item_id' => ['nullable', 'exists:pok_items,id'],
            'pok_transport_item_id' => ['nullable', 'exists:pok_items,id'],
            'honor_pok_item_ids' => ['nullable'],
            'translok_pok_item_ids' => ['nullable'],
        ]);

        $honorIds = $this->parsePokIds($request->input('honor_pok_item_ids'), $data['pok_item_id'] ?? null);
        $translokIds = $this->parsePokIds($request->input('translok_pok_item_ids'), $data['pok_transport_item_id'] ?? null);

        $data['pagu_honor'] = $data['pagu_honor'] ?? 0;
        $data['honor_pok_item_ids'] = $honorIds;
        $data['translok_pok_item_ids'] = $translokIds;
        $data['pok_item_id'] = $honorIds[0] ?? null;
        $data['pok_transport_item_id'] = $translokIds[0] ?? null;

        $master->periodes()->create($data);

        return back()->with('success', 'Periode Kegiatan berhasil ditambahkan.');
    }

    public function updatePeriode(Request $request, PeriodeKegiatan $periode): RedirectResponse
    {
        $data = $request->validate([
            'nama_periode' => ['required', 'string', 'max:255'],
            'tgl_mulai' => ['nullable', 'date'],
            'tgl_selesai' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'pagu_transport' => ['required', 'numeric', 'min:0'],
            'pagu_honor' => ['nullable', 'numeric', 'min:0'],
            'pok_item_id' => ['nullable', 'exists:pok_items,id'],
            'pok_transport_item_id' => ['nullable', 'exists:pok_items,id'],
            'honor_pok_item_ids' => ['nullable'],
            'translok_pok_item_ids' => ['nullable'],
        ]);

        $honorIds = $this->parsePokIds($request->input('honor_pok_item_ids'), $data['pok_item_id'] ?? null);
        $translokIds = $this->parsePokIds($request->input('translok_pok_item_ids'), $data['pok_transport_item_id'] ?? null);

        $data['pagu_honor'] = $data['pagu_honor'] ?? 0;
        $data['honor_pok_item_ids'] = $honorIds;
        $data['translok_pok_item_ids'] = $translokIds;
        $data['pok_item_id'] = $honorIds[0] ?? null;
        $data['pok_transport_item_id'] = $translokIds[0] ?? null;
        $periode->update($data);

        // Sinkronkan sumber POK pada tahapan anak jika sumber POK di periode berubah/dihapus
        foreach ($periode->subKegiatans()->get() as $childSub) {
            $subUpdates = [];
            if ($childSub->pok_item_id && !in_array((int) $childSub->pok_item_id, $honorIds, true)) {
                $subUpdates['pok_item_id'] = $honorIds[0] ?? null;
            }
            if ($childSub->pok_transport_item_id && !in_array((int) $childSub->pok_transport_item_id, $translokIds, true)) {
                $subUpdates['pok_transport_item_id'] = $translokIds[0] ?? null;
            }
            if (!empty($subUpdates)) {
                $childSub->update($subUpdates);
            }
        }

        return back()->with('success', 'Periode Kegiatan berhasil diperbarui.');
    }

    private function parsePokIds($raw, $fallbackId): array
    {
        $arr = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        $ids = collect(is_array($arr) ? $arr : [])
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();
        if (empty($ids) && !empty($fallbackId)) {
            $ids = [(int) $fallbackId];
        }
        return $ids;
    }

    public function copyPeriode(Request $request, PeriodeKegiatan $periode): RedirectResponse
    {
        $data = $request->validate([
            'nama_periode' => ['required', 'string', 'max:255'],
            'copy_tahapan' => ['nullable', 'boolean'],
            'copy_petugas' => ['nullable', 'boolean'],
        ], [
            'nama_periode.required' => 'Nama periode baru wajib diisi.',
        ]);

        $copyTahapan = $request->boolean('copy_tahapan');
        $copyPetugas = $copyTahapan && $request->boolean('copy_petugas');

        $copiedSubs = 0;
        $copiedTasks = 0;

        DB::transaction(function () use ($periode, $data, $copyTahapan, $copyPetugas, &$copiedSubs, &$copiedTasks) {
            $periode->loadMissing('subKegiatans.penugasans');

            $newPeriode = $periode->replicate();
            $newPeriode->nama_periode = $data['nama_periode'];
            $newPeriode->save();

            if ($copyTahapan) {
                foreach ($periode->subKegiatans as $sub) {
                    $newSub = $sub->replicate();
                    $newSub->periode_kegiatan_id = $newPeriode->id;
                    $newSub->save();
                    $copiedSubs++;

                    if ($copyPetugas) {
                        foreach ($sub->penugasans as $tugas) {
                            $newTugas = $tugas->replicate();
                            $newTugas->sub_kegiatan_id = $newSub->id;
                            $newTugas->realisasi_volume = 0;
                            $newTugas->progres_persen = 0;
                            $newTugas->status = 'Belum Mulai';
                            $newTugas->file_bukti = null;
                            $newTugas->verified_by = null;
                            $newTugas->verified_at = null;
                            $newTugas->save();
                            $copiedTasks++;
                        }
                    }
                }
            }
        });

        $detail = $copyTahapan
            ? ($copyPetugas ? " beserta {$copiedSubs} tahapan dan {$copiedTasks} alokasi petugas" : " beserta {$copiedSubs} tahapan")
            : ' (tanpa tahapan)';

        return back()->with('success', "Periode \"{$data['nama_periode']}\" berhasil disalin dari \"{$periode->nama_periode}\"{$detail}.");
    }

    public function destroyPeriode(PeriodeKegiatan $periode, RencanaSyncService $syncService): RedirectResponse
    {
        $master = $periode->masterKegiatan;
        $subIds = $periode->subKegiatans()->pluck('id');
        if ($subIds->isNotEmpty()) {
            NoSurat::whereIn('sub_kegiatan_id', $subIds)->update(['is_unused' => true]);
        }
        $periode->delete();

        if ($master) {
            $syncService->syncMasterToRencana($master, false);
        }

        return redirect()->route('kegiatan.index')->with('success', 'Periode Kegiatan berhasil dihapus.');
    }

    public function showPeriode(PeriodeKegiatan $periode): View
    {
        $periode->load([
            'masterKegiatan.timKerja',
            'masterKegiatan.periodes',
            'pokItem',
            'pokTransportItem',
            'subKegiatans.timKerja',
            'subKegiatans.penugasans.user',
            'subKegiatans.penugasans.pengawas',
            'subKegiatans.penugasans.kecamatan',
            'subKegiatans.penugasans.alokasiTransports',
        ]);

        $auth = auth()->user();
        if ($auth->hasRole('katim')) {
            $katimTeamIds = $auth->managedTimKerjaIds();
            $isParentOwner = in_array((int) $periode->masterKegiatan?->tim_kerja_id, $katimTeamIds, true);
            if (!$isParentOwner) {
                $filteredSubs = $periode->subKegiatans
                    ->filter(fn ($sub) => in_array((int) $sub->tim_kerja_id, $katimTeamIds, true))
                    ->values();
                abort_if($filteredSubs->isEmpty(), 403, 'Anda tidak terlibat pada tahapan kegiatan ini.');
                $periode->setRelation('subKegiatans', $filteredSubs);
            }
        }

        $otherPeriodes = PeriodeKegiatan::with('masterKegiatan')
            ->where('id', '!=', $periode->id)
            ->whereHas('subKegiatans')
            ->get();

        $petugasList = User::with('timKerja')
            ->whereIn('role', ['organik', 'mitra', 'katim'])
            ->orderBy('name')
            ->get();

        $kecamatans = Kecamatan::orderBy('nama')->get();
        $timKerjas = TimKerja::orderBy('nama')->get();

        $terpakaiTransport = $periode->totalTerpakaiTransport();
        $sisaPagu = $periode->sisaPaguTransport();

        $honorPokIds = is_array($periode->honor_pok_item_ids) && !empty($periode->honor_pok_item_ids)
            ? $periode->honor_pok_item_ids
            : ($periode->pok_item_id ? [$periode->pok_item_id] : []);
        $translokPokIds = is_array($periode->translok_pok_item_ids) && !empty($periode->translok_pok_item_ids)
            ? $periode->translok_pok_item_ids
            : ($periode->pok_transport_item_id ? [$periode->pok_transport_item_id] : []);

        $periodeHonorPokItems = !empty($honorPokIds)
            ? \App\Models\PokItem::whereIn('id', $honorPokIds)->get()
            : collect();
        $periodeTranslokPokItems = !empty($translokPokIds)
            ? \App\Models\PokItem::whereIn('id', $translokPokIds)->get()
            : collect();

        return view('kegiatan.periode', compact(
            'periode',
            'otherPeriodes',
            'petugasList',
            'kecamatans',
            'timKerjas',
            'terpakaiTransport',
            'sisaPagu',
            'periodeHonorPokItems',
            'periodeTranslokPokItems'
        ));
    }

    public function storeSubKegiatan(Request $request, PeriodeKegiatan $periode): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_surat_tugas' => ['nullable', 'string', 'max:100'],
            'tim_kerja_id' => ['nullable', 'exists:tim_kerjas,id'],
            'jenis_tahapan' => ['required', 'in:Persiapan,Pelaksanaan,Monev,Pengolahan,Diseminasi,Teknis,Lapangan,Administrasi'],
            'kategori_sbml' => ['required', 'in:pendataan,pengawasan,pengolahan'],
            'level_wilayah' => ['nullable', 'in:kecamatan,desa,sls,sub_sls,nks'],
            'tgl_mulai_tahapan' => ['nullable', 'date'],
            'deadline_tahapan' => ['nullable', 'date', 'after_or_equal:tgl_mulai_tahapan'],
            'estimasi_jam_per_satuan' => ['nullable', 'numeric', 'gt:0'],
            'honor_per_satuan' => ['nullable', 'numeric', 'min:0'],
            'pok_item_id' => ['nullable', 'exists:pok_items,id'],
            'pok_transport_item_id' => ['nullable', 'exists:pok_items,id'],
        ], [
            'deadline_tahapan.after_or_equal' => 'Tanggal selesai tahapan tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $data['tim_kerja_id'] = $data['tim_kerja_id'] ?? $periode->masterKegiatan?->tim_kerja_id;
        $data['urutan'] = $periode->subKegiatans()->count() + 1;
        $data['estimasi_jam_per_satuan'] = $data['estimasi_jam_per_satuan'] ?? 1.0;
        $data['honor_per_satuan'] = $data['honor_per_satuan'] ?? 0;

        $sub = $periode->subKegiatans()->create($data);

        \App\Models\NoSurat::syncFromSubKegiatan(
            $sub,
            null,
            null,
            $request->input('st_tanggal_surat'),
            $request->input('st_kode_arsip')
        );

        return back()->with('success', 'Sub-Kegiatan / Tahapan berhasil ditambahkan.');
    }

    public function updateSubKegiatan(Request $request, SubKegiatan $sub): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'no_surat_tugas' => ['nullable', 'string', 'max:100'],
            'tim_kerja_id' => ['nullable', 'exists:tim_kerjas,id'],
            'jenis_tahapan' => ['required', 'in:Persiapan,Pelaksanaan,Monev,Pengolahan,Diseminasi,Teknis,Lapangan,Administrasi'],
            'kategori_sbml' => ['required', 'in:pendataan,pengawasan,pengolahan'],
            'level_wilayah' => ['nullable', 'in:kecamatan,desa,sls,sub_sls,nks'],
            'tgl_mulai_tahapan' => ['nullable', 'date'],
            'deadline_tahapan' => ['nullable', 'date', 'after_or_equal:tgl_mulai_tahapan'],
            'estimasi_jam_per_satuan' => ['nullable', 'numeric', 'gt:0'],
            'honor_per_satuan' => ['nullable', 'numeric', 'min:0'],
            'pok_item_id' => ['nullable', 'exists:pok_items,id'],
            'pok_transport_item_id' => ['nullable', 'exists:pok_items,id'],
        ], [
            'deadline_tahapan.after_or_equal' => 'Tanggal selesai tahapan tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $oldNomor = $sub->no_surat_tugas;
        $oldNama = $sub->nama;
        $oldDeadline = $sub->deadline_tahapan?->format('Y-m-d');

        $data['tim_kerja_id'] = $data['tim_kerja_id'] ?? $sub->periodeKegiatan?->masterKegiatan?->tim_kerja_id;
        $sub->update($data);

        $jamPerSatuan = (float) ($sub->estimasi_jam_per_satuan ?: 1);
        $honorSatuan = (float) ($sub->honor_per_satuan ?: 0);
        $newDeadline = $sub->deadline_tahapan?->format('Y-m-d');

        foreach ($sub->penugasans()->get() as $tugas) {
            $vol = (float) ($tugas->target_volume ?: 0);
            $jamTotal = round($vol * $jamPerSatuan, 2);
            $honorTotal = round($vol * $honorSatuan, 2);
            $updates = [
                'estimasi_jam_total' => $jamTotal,
                'bobot_poin' => (int) round($jamTotal),
                'honor_satuan' => $honorSatuan,
                'honor_total' => $honorTotal,
            ];
            if (!empty($data['level_wilayah'])) {
                $updates['level_wilayah'] = $data['level_wilayah'];
            }
            if ($newDeadline && (!$tugas->deadline_tugas || $tugas->deadline_tugas->format('Y-m-d') === $oldDeadline)) {
                $updates['deadline_tugas'] = $newDeadline;
            }
            $tugas->update($updates);
        }

        \App\Models\NoSurat::syncFromSubKegiatan(
            $sub,
            $oldNomor,
            $oldNama,
            $request->input('st_tanggal_surat'),
            $request->input('st_kode_arsip')
        );

        return back()->with('success', 'Tahapan berhasil diperbarui.');
    }

    public function destroySubKegiatan(SubKegiatan $sub, RencanaSyncService $syncService): RedirectResponse
    {
        $master = $sub->periodeKegiatan?->masterKegiatan;
        NoSurat::where('sub_kegiatan_id', $sub->id)->update(['is_unused' => true]);
        $sub->delete();

        if ($master) {
            $syncService->syncMasterToRencana($master, false);
        }

        return back()->with('success', 'Tahapan berhasil dihapus.');
    }

    public function cloneSubKegiatan(Request $request, PeriodeKegiatan $periode): RedirectResponse
    {
        $request->validate([
            'source_periode_id' => ['required', 'exists:periode_kegiatans,id', 'different:' . $periode->id],
        ]);

        $source = PeriodeKegiatan::with('subKegiatans')->findOrFail($request->source_periode_id);
        if ($source->subKegiatans->isEmpty()) {
            return back()->with('error', 'Periode sumber belum memiliki tahapan.');
        }

        $urutan = $periode->subKegiatans()->count();
        $cloned = 0;

        foreach ($source->subKegiatans as $sub) {
            $urutan++;
            $periode->subKegiatans()->create([
                'nama' => $sub->nama,
                'jenis_tahapan' => $sub->jenis_tahapan,
                'tgl_mulai_tahapan' => $periode->tgl_mulai,
                'deadline_tahapan' => $periode->tgl_selesai,
                'urutan' => $urutan,
            ]);
            $cloned++;
        }

        return back()->with('success', "{$cloned} tahapan berhasil disalin dari {$source->nama_periode}.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        return $this->excelService->downloadTemplateKegiatan();
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:5120'],
        ]);

        $report = $this->excelService->importKegiatan($request->file('file'));

        return back()->with('import_report', [
            'title' => 'Laporan Import Kegiatan & Tahapan',
            'success_count' => $report['success_count'],
            'errors' => $report['errors'],
        ]);
    }
}
