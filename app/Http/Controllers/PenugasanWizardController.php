<?php

namespace App\Http\Controllers;

use App\Models\AlokasiKepka;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MasterTransport;
use App\Models\Nks;
use App\Models\Pengaturan;
use App\Models\Penugasan;
use App\Models\RencanaKegiatan;
use App\Models\Sls;
use App\Models\SubKegiatan;
use App\Models\SubSls;
use App\Models\User;
use App\Services\ExcelImportExportService;
use App\Services\TransportValidationService;
use App\Services\WorkloadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenugasanWizardController extends Controller
{
    public function __construct(
        private readonly WorkloadService $workloadService,
        private readonly TransportValidationService $transportService,
        private readonly ExcelImportExportService $excelService
    ) {}

    /**
     * Endpoint Server-Side Data Petugas (Yajra Datatables compatible)
     * Mengembalikan data petugas per halaman dengan search & filter cepat tanpa beban DOM 1000+ baris
     */
    public function petugasData(Request $request, SubKegiatan $sub): JsonResponse
    {
        $sub->load('periodeKegiatan.masterKegiatan');
        $periode = $sub->periodeKegiatan;
        $tahun = (int) ($periode->masterKegiatan?->tahun ?? date('Y'));
        $monthDate = $sub->deadline_tahapan ? Carbon::parse($sub->deadline_tahapan) : ($periode->tgl_mulai ? Carbon::parse($periode->tgl_mulai) : now());

        $tipe = $request->query('tipe', 'all');
        $search = trim((string) $request->query('search', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(5, min(100, (int) $request->query('per_page', 15)));

        $rencanaIds = $this->getRencanaPetugasIds($sub);
        $hasKepkaForYear = AlokasiKepka::query()->where('tahun', $tahun)->exists();

        $query = User::with(['timKerja', 'kecamatan'])
            ->where(function ($q) use ($tahun, $hasKepkaForYear, $rencanaIds) {
                $q->where(function ($org) {
                    $org->where('tipe', 'organik')
                        ->whereIn('role', ['organik', 'katim', 'keuangan', 'admin', 'pimpinan']);
                })->orWhere(function ($mit) use ($tahun, $hasKepkaForYear, $rencanaIds) {
                    $mit->where('tipe', 'mitra');
                    if ($hasKepkaForYear) {
                        $mit->where(function ($mq) use ($tahun, $rencanaIds) {
                            $mq->whereHas('masterMitra.alokasiKepkas', fn ($kq) => $kq->where('tahun', $tahun))
                                ->orWhereDoesntHave('masterMitra');
                            if (! empty($rencanaIds)) {
                                $mq->orWhereIn('id', $rencanaIds);
                            }
                        });
                    }
                });
            });

        if ($tipe !== 'all') {
            $query->where('tipe', $tipe);
        }

        if ($search !== '') {
            $query->where(function ($sq) use ($search) {
                $sq->where('name', 'like', "%{$search}%")
                   ->orWhere('nip', 'like', "%{$search}%")
                   ->orWhere('id_sobat', 'like', "%{$search}%")
                   ->orWhereHas('kecamatan', fn($kq) => $kq->where('nama', 'like', "%{$search}%"));
            });
        }

        $querySelectedIds = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('selected_ids', '')))));
        $priorityIds = array_values(array_unique(array_merge($rencanaIds, $querySelectedIds)));

        $totalFiltered = $query->count();
        if (! empty($priorityIds)) {
            $idList = implode(',', $priorityIds);
            $query->orderByRaw("CASE WHEN users.id IN ({$idList}) THEN 0 ELSE 1 END");
        }
        $users = $query->orderBy('name')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $users->map(function (User $u) use ($monthDate, $rencanaIds) {
            $wl = $this->workloadService->calculateUserWorkload($u, $monthDate);
            return [
                'id' => $u->id,
                'name' => $u->name,
                'tipe' => $u->tipe,
                'role' => $u->role,
                'role_label' => $u->roleLabel(),
                'nip_sobat' => $u->nip ?: ($u->id_sobat ?: '-'),
                'tim' => $u->timKerja?->nama ?? '-',
                'kecamatan_id' => $u->kecamatan_id,
                'kecamatan_nama' => $u->kecamatanAsalNama(),
                'in_rencana' => in_array((int) $u->id, $rencanaIds, true),
                'workload' => $wl,
            ];
        });

        return response()->json([
            'draw' => (int) $request->query('draw', 1),
            'recordsTotal' => $totalFiltered,
            'recordsFiltered' => $totalFiltered,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) ceil($totalFiltered / $perPage),
            'data' => $data,
        ]);
    }

    /**
     * Endpoint Fetch Detail Petugas yang Dicentang (Agar saat ke Step 3 datanya lengkap)
     */
    public function selectedPetugasDetails(Request $request, SubKegiatan $sub): JsonResponse
    {
        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return response()->json([]);
        }

        $monthDate = $sub->deadline_tahapan ? Carbon::parse($sub->deadline_tahapan) : ($sub->periodeKegiatan?->tgl_mulai ? Carbon::parse($sub->periodeKegiatan->tgl_mulai) : now());

        $users = User::with(['timKerja', 'kecamatan'])
            ->whereIn('id', $ids)
            ->get();

        $data = $users->map(function (User $u) use ($monthDate) {
            $wl = $this->workloadService->calculateUserWorkload($u, $monthDate);
            return [
                'id' => $u->id,
                'name' => $u->name,
                'tipe' => $u->tipe,
                'role' => $u->role,
                'role_label' => $u->roleLabel(),
                'nip_sobat' => $u->nip ?: ($u->id_sobat ?: '-'),
                'tim' => $u->timKerja?->nama ?? '-',
                'kecamatan_id' => $u->kecamatan_id,
                'kecamatan_nama' => $u->kecamatanAsalNama(),
                'workload' => $wl,
            ];
        });

        return response()->json($data);
    }

    public function copyFromTahapan(SubKegiatan $sub, SubKegiatan $sourceSub): JsonResponse
    {
        $wonosoboId = Kecamatan::whereRaw('LOWER(nama) = ?', ['wonosobo'])->value('id');
        $penugasans = $sourceSub->penugasans()
            ->with(['user.kecamatan:id,nama', 'pengawas.kecamatan:id,nama'])
            ->get();

        $result = [];
        $seen = [];

        foreach ($penugasans as $p) {
            if ($p->user && ! isset($seen[$p->user_id])) {
                $u = $p->user;
                $seen[$u->id] = true;
                $result[] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'tipe' => $u->tipe,
                    'role_label' => $u->roleLabel(),
                    'kecamatan_id' => $u->tipe === 'organik' ? $wonosoboId : ($u->kecamatan_id ?: $wonosoboId),
                    'kecamatan_nama' => $u->kecamatanAsalNama(),
                    'jabatan' => trim((string) ($p->catatan ?: 'PPL')),
                ];
            }
            if ($p->pengawas && ! isset($seen[$p->pengawas_id])) {
                $pw = $p->pengawas;
                $seen[$pw->id] = true;
                $result[] = [
                    'id' => $pw->id,
                    'name' => $pw->name,
                    'tipe' => $pw->tipe,
                    'role_label' => $pw->roleLabel(),
                    'kecamatan_id' => $pw->tipe === 'organik' ? $wonosoboId : ($pw->kecamatan_id ?: $wonosoboId),
                    'kecamatan_nama' => $pw->kecamatanAsalNama(),
                    'jabatan' => 'PML',
                ];
            }
        }

        return response()->json(array_values($result));
    }

    public function storePersiapanMonev(Request $request, SubKegiatan $sub): RedirectResponse
    {
        if ($request->filled('items_json')) {
            $decoded = json_decode((string) $request->input('items_json'), true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }

        $data = $request->validate([
            'lokasi_kecamatan_id' => ['nullable', 'exists:kecamatans,id'],
            'organik_dapat_translok' => ['nullable', 'boolean'],
            'tgl_pelatihan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.user_id' => ['required', 'exists:users,id'],
            'items.*.jabatan' => ['nullable', 'string', 'max:100'],
            'items.*.target_volume' => ['required', 'integer', 'min:1'],
            'items.*.satuan_volume' => ['required', 'string', 'max:50'],
        ]);

        $sub->loadMissing('periodeKegiatan.masterKegiatan');
        $periode = $sub->periodeKegiatan;
        $lokasiKecId = ! empty($data['lokasi_kecamatan_id']) ? (int) $data['lokasi_kecamatan_id'] : null;
        $lokasiKec = $lokasiKecId ? Kecamatan::find($lokasiKecId) : null;
        $organikDapatTranslok = $request->boolean('organik_dapat_translok');
        $wonosoboId = Kecamatan::whereRaw('LOWER(nama) = ?', ['wonosobo'])->value('id');

        $dates = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($data['tgl_pelatihan'] ?? ''))))));
        if ($lokasiKecId && empty($dates)) {
            $fallbackDate = $sub->tgl_mulai_tahapan?->format('Y-m-d')
                ?? $sub->deadline_tahapan?->format('Y-m-d')
                ?? now()->format('Y-m-d');
            $dates = [$fallbackDate];
        }

        $jamPerSatuan = (float) ($sub->estimasi_jam_per_satuan ?: 1);
        $honorSatuan = (float) ($sub->honor_per_satuan ?: 0);
        $defaultDeadline = $sub->deadline_tahapan ?: ($periode->tgl_selesai ?: now()->addDays(7));

        try {
            DB::transaction(function () use (
                $data,
                $sub,
                $lokasiKecId,
                $lokasiKec,
                $organikDapatTranslok,
                $wonosoboId,
                $dates,
                $jamPerSatuan,
                $honorSatuan,
                $defaultDeadline
            ) {
                $nextUrutan = ((int) Penugasan::where('sub_kegiatan_id', $sub->id)->max('urutan')) + 1;
                foreach ($data['items'] as $item) {
                    $user = User::with('kecamatan')->findOrFail($item['user_id']);
                    $asalKecId = $user->tipe === 'organik'
                        ? $wonosoboId
                        : ($user->kecamatan_id ?: $wonosoboId);

                    $nominalPerDay = 0.0;
                    if ($lokasiKecId) {
                        if ($user->tipe === 'organik' && ! $organikDapatTranslok) {
                            $nominalPerDay = 0.0;
                        } else {
                            $nominalPerDay = $this->transportService->calculateNominalFromMaster('dalam_kab', $asalKecId, [$lokasiKecId]);
                            if ($nominalPerDay <= 0 && $asalKecId && $asalKecId !== $lokasiKecId) {
                                $nominalPerDay = (float) MasterTransport::where('kecamatan_asal_id', $lokasiKecId)
                                    ->where('kecamatan_tujuan_id', $asalKecId)
                                    ->value('nominal');
                            }
                        }
                    }

                    $targetVol = (int) $item['target_volume'];
                    $jamTotal = round($targetVol * $jamPerSatuan, 2);
                    $honorTotal = round($targetVol * $honorSatuan, 2);
                    $jabatan = trim((string) ($item['jabatan'] ?? ''));

                    $penugasan = Penugasan::create([
                        'sub_kegiatan_id' => $sub->id,
                        'user_id' => $user->id,
                        'urutan' => $nextUrutan++,
                        'kecamatan_id' => $lokasiKecId ?: $asalKecId,
                        'jenis_perjalanan' => 'dalam_kab',
                        'asal_perjalanan' => $user->kecamatanAsalNama(),
                        'rute_transport' => $lokasiKecId ? [(string) $lokasiKecId] : null,
                        'jumlah_hari_transport' => ($lokasiKecId && $nominalPerDay > 0) ? count($dates) : 0,
                        'level_wilayah' => $sub->level_wilayah ?: 'kecamatan',
                        'wilayah_tugas' => $lokasiKec ? ["Kec. {$lokasiKec->nama}"] : [],
                        'target_volume' => $targetVol,
                        'satuan_volume' => trim((string) $item['satuan_volume']),
                        'estimasi_jam_total' => $jamTotal,
                        'bobot_poin' => (int) round($jamTotal),
                        'honor_satuan' => $honorSatuan,
                        'honor_total' => $honorTotal,
                        'deadline_tugas' => $defaultDeadline,
                        'status' => 'Belum Mulai',
                        'catatan' => $jabatan !== '' ? $jabatan : null,
                    ]);

                    if ($lokasiKecId && $nominalPerDay > 0) {
                        $this->transportService->allocateFlexibleForPenugasan(
                            $penugasan,
                            count($dates),
                            $dates,
                            $nominalPerDay,
                            [
                                'jenis_perjalanan' => 'dalam_kab',
                                'asal_perjalanan' => $user->kecamatanAsalNama(),
                                'rute_kecamatan_ids' => [$lokasiKecId],
                                'kecamatan_id' => $lokasiKecId,
                            ]
                        );
                    }
                }
            });
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        if ($master = $periode?->masterKegiatan) {
            app(\App\Services\RencanaSyncService::class)->syncMasterToRencana($master, false);
        }

        return redirect()
            ->route('kegiatan.periode.show', $periode)
            ->with('success', count($data['items']) . " petugas berhasil ditambahkan ke tahapan {$sub->nama}.");
    }

    /**
     * Halaman Utama Wizard Distribusi Penugasan
     */
    public function create(SubKegiatan $sub): View
    {
        $sub->load(['periodeKegiatan.masterKegiatan', 'periodeKegiatan.pokItem']);
        $periode = $sub->periodeKegiatan;
        $tahun = (int) ($periode->masterKegiatan?->tahun ?? date('Y'));
        $monthDate = $sub->deadline_tahapan ? Carbon::parse($sub->deadline_tahapan) : ($periode->tgl_mulai ? Carbon::parse($periode->tgl_mulai) : now());

        $kecamatans = Kecamatan::orderBy('nama')->get();
        $defaultWonosoboId = $kecamatans->first(fn ($k) => strtolower(trim($k->nama)) === 'wonosobo')?->id ?? '';

        $transportMatrix = [];
        foreach (MasterTransport::all() as $mt) {
            $transportMatrix[$mt->kecamatan_asal_id][$mt->kecamatan_tujuan_id] = (float) $mt->nominal;
        }

        if (in_array(mb_strtolower(trim((string) $sub->jenis_tahapan)), ['persiapan', 'monev'], true)) {
            $otherStages = SubKegiatan::where('periode_kegiatan_id', $periode->id)
                ->where('id', '!=', $sub->id)
                ->withCount('penugasans')
                ->orderBy('urutan')
                ->orderBy('id')
                ->get(['id', 'nama', 'jenis_tahapan', 'urutan']);

            $existingUserIds = $sub->penugasans()->pluck('user_id')->map(fn ($id) => (int) $id)->all();

            $allUsers = User::with('kecamatan:id,nama')
                ->orderBy('name')
                ->get(['id', 'name', 'tipe', 'role', 'nip', 'id_sobat', 'kecamatan_id'])
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'tipe' => $u->tipe,
                    'role_label' => $u->roleLabel(),
                    'nip_sobat' => $u->nip ?: ($u->id_sobat ?: '-'),
                    'kecamatan_id' => $u->tipe === 'organik' ? $defaultWonosoboId : ($u->kecamatan_id ?: $defaultWonosoboId),
                    'kecamatan_nama' => $u->kecamatanAsalNama(),
                ])
                ->values();

            return view('penugasan.wizard_persiapan', compact(
                'sub',
                'periode',
                'kecamatans',
                'defaultWonosoboId',
                'transportMatrix',
                'otherStages',
                'existingUserIds',
                'allUsers'
            ));
        }

        $maksDalamKab = (float) Pengaturan::get('maks_transport_dalam_kab', 170000);
        $tarifLuarKab = (float) Pengaturan::get('transport_luar_kab', 370000);

        $kategoriSbml = $sub->kategori_sbml ?: 'pendataan';

        $infoBulan = [
            'nama_bulan' => $monthDate->translatedFormat('F Y'),
            'hari_kerja' => $this->workloadService->getHariKerjaBulan($monthDate),
            'kuota_jam' => $this->workloadService->getTotalJamKerjaBulan($monthDate),
            'kategori_sbml' => $kategoriSbml,
            'sbml_organik' => $this->workloadService->getSbmlLimit('organik', $kategoriSbml),
            'sbml_mitra' => $this->workloadService->getSbmlLimit('mitra', $kategoriSbml),
            'sbml' => $this->workloadService->getSbmlLimit('mitra', $kategoriSbml),
        ];

        $rencanaPetugasIds = $this->getRencanaPetugasIds($sub);

        // Ambil daftar calon pengawas (pegawai organik DAN mitra KEPKA tahun kegiatan)
        $pengawasOrganik = User::with('kecamatan')
            ->where('tipe', 'organik')
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'id_sobat', 'role', 'tipe', 'kecamatan_id']);

        $pengawasMitra = User::with('kecamatan')
            ->where('tipe', 'mitra')
            ->whereHas('masterMitra.alokasiKepkas', fn ($q) => $q->where('tahun', $tahun))
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'id_sobat', 'role', 'tipe', 'kecamatan_id']);

        if ($pengawasMitra->isEmpty()) {
            $pengawasMitra = User::with('kecamatan')
                ->where('tipe', 'mitra')
                ->orderBy('name')
                ->get(['id', 'name', 'nip', 'id_sobat', 'role', 'tipe', 'kecamatan_id']);
        }

        $pengawasCandidates = $pengawasOrganik->concat($pengawasMitra)
            ->map(function (User $u) use ($rencanaPetugasIds) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'tipe' => $u->tipe,
                    'role_label' => $u->roleLabel(),
                    'kecamatan_id' => $u->kecamatan_id,
                    'kecamatan_nama' => $u->kecamatanAsalNama(),
                    'in_rencana' => in_array((int) $u->id, $rencanaPetugasIds, true),
                ];
            })
            ->sortByDesc('in_rencana')
            ->values();

        $rencanaPetugasMap = [];
        if (! empty($rencanaPetugasIds)) {
            $preUsers = User::with(['timKerja', 'kecamatan'])->whereIn('id', $rencanaPetugasIds)->get();
            foreach ($preUsers as $u) {
                $wl = $this->workloadService->calculateUserWorkload($u, $monthDate);
                $rencanaPetugasMap[$u->id] = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'tipe' => $u->tipe,
                    'role' => $u->role,
                    'role_label' => $u->roleLabel(),
                    'nip_sobat' => $u->nip ?: ($u->id_sobat ?: '-'),
                    'tim' => $u->timKerja?->nama ?? '-',
                    'kecamatan_id' => $u->kecamatan_id,
                    'kecamatan_nama' => $u->kecamatanAsalNama(),
                    'in_rencana' => true,
                    'workload' => $wl,
                ];
            }
        }

        return view('penugasan.wizard', compact(
            'sub',
            'periode',
            'pengawasCandidates',
            'kecamatans',
            'defaultWonosoboId',
            'transportMatrix',
            'maksDalamKab',
            'tarifLuarKab',
            'infoBulan',
            'tahun',
            'rencanaPetugasIds',
            'rencanaPetugasMap'
        ));
    }

    private function getRencanaPetugasIds(SubKegiatan $sub): array
    {
        $sub->loadMissing('periodeKegiatan.masterKegiatan');
        $master = $sub->periodeKegiatan?->masterKegiatan;
        if (! $master) {
            return [];
        }

        $rencana = RencanaKegiatan::query()
            ->with('users:id')
            ->where('master_kegiatan_id', $master->id)
            ->first();

        if (! $rencana) {
            $rencana = RencanaKegiatan::query()
                ->with('users:id')
                ->where('nama_kegiatan', $master->nama)
                ->where('tahun', $master->tahun)
                ->first();
        }

        return $rencana
            ? $rencana->users->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
            : [];
    }

    /**
     * Simpan distribusi tugas batch (banyak petugas sekaligus)
     */
    public function storeBatch(Request $request, SubKegiatan $sub): RedirectResponse
    {
        if ($request->filled('assignments_json')) {
            $decodedAssignments = json_decode((string) $request->input('assignments_json'), true);
            if (is_array($decodedAssignments)) {
                $request->merge(['assignments' => $decodedAssignments]);
            }
        }
        if ($request->filled('pengawas_assignments_json')) {
            $decodedPengawas = json_decode((string) $request->input('pengawas_assignments_json'), true);
            if (is_array($decodedPengawas)) {
                $request->merge(['pengawas_assignments' => $decodedPengawas]);
            }
        }

        $data = $request->validate([
            'level_wilayah' => ['nullable', 'string', 'in:kecamatan,desa,sls,sub_sls,nks'],
            'ada_pengawas' => ['nullable', 'boolean'],
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.user_id' => ['required', 'exists:users,id'],
            'assignments.*.pengawas_id' => ['nullable', 'exists:users,id'],
            'assignments.*.kecamatan_id' => ['nullable', 'exists:kecamatans,id'],
            'assignments.*.jenis_perjalanan' => ['nullable', 'string', 'in:dalam_kab,luar_kab'],
            'assignments.*.asal_perjalanan' => ['nullable', 'string', 'max:100'],
            'assignments.*.tujuan_luar_kab' => ['nullable', 'string', 'max:150'],
            'assignments.*.rute_transport' => ['nullable', 'array'],
            'assignments.*.wilayah_tugas' => ['nullable', 'array'],
            'assignments.*.wilayah_tugas.*' => ['nullable', 'string'],
            'assignments.*.target_volume' => ['required', 'integer', 'min:1'],
            'assignments.*.satuan_volume' => ['required', 'string', 'max:50'],
            'assignments.*.estimasi_jam_per_satuan' => ['required', 'numeric', 'gt:0'],
            'assignments.*.honor_per_satuan' => ['nullable', 'numeric', 'min:0'],
            'assignments.*.deadline_tugas' => ['nullable', 'date'],
            'assignments.*.dapat_transport' => ['nullable', 'boolean'],
            'assignments.*.jumlah_hari_transport' => ['nullable', 'integer', 'min:0'],
            'assignments.*.mode_tarif' => ['nullable', 'string', 'in:matriks,fix'],
            'assignments.*.transport_days' => ['nullable', 'array'],
            'assignments.*.tgl_tugas_transport' => ['nullable', 'string'],
            'assignments.*.nominal_transport' => ['nullable', 'numeric', 'min:0'],

            // Pengaturan honor & transport khusus Pengawas (Langkah 5)
            'pengawas_assignments' => ['nullable', 'array'],
            'pengawas_assignments.*.user_id' => ['required_with:pengawas_assignments', 'exists:users,id'],
            'pengawas_assignments.*.kecamatan_id' => ['nullable', 'exists:kecamatans,id'],
            'pengawas_assignments.*.target_volume' => ['nullable', 'integer', 'min:1'],
            'pengawas_assignments.*.satuan_volume' => ['nullable', 'string', 'max:50'],
            'pengawas_assignments.*.estimasi_jam_per_satuan' => ['nullable', 'numeric', 'gt:0'],
            'pengawas_assignments.*.honor_per_satuan' => ['nullable', 'numeric', 'min:0'],
            'pengawas_assignments.*.deadline_tugas' => ['nullable', 'date'],
            'pengawas_assignments.*.wilayah_tugas' => ['nullable', 'string'],
            'pengawas_assignments.*.dapat_transport' => ['nullable', 'boolean'],
            'pengawas_assignments.*.jumlah_hari_transport' => ['nullable', 'integer', 'min:0'],
            'pengawas_assignments.*.mode_tarif' => ['nullable', 'string', 'in:matriks,fix'],
            'pengawas_assignments.*.transport_days' => ['nullable', 'array'],
            'pengawas_assignments.*.jenis_perjalanan' => ['nullable', 'string', 'in:dalam_kab,luar_kab'],
            'pengawas_assignments.*.asal_perjalanan' => ['nullable', 'string', 'max:100'],
            'pengawas_assignments.*.tujuan_luar_kab' => ['nullable', 'string', 'max:150'],
            'pengawas_assignments.*.rute_transport' => ['nullable', 'array'],
            'pengawas_assignments.*.tgl_tugas_transport' => ['nullable', 'string'],
            'pengawas_assignments.*.nominal_transport' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            DB::transaction(function () use ($sub, $data) {
                $levelWilayah = $data['level_wilayah'] ?? 'kecamatan';
                $adaPengawas = !empty($data['ada_pengawas']);

                $sub->update([
                    'level_wilayah' => $levelWilayah,
                    'ada_pengawas' => $adaPengawas,
                ]);

                $validWilayahSet = $this->buildValidWilayahSet($levelWilayah);

                foreach ($data['assignments'] as $item) {
                    $targetVol = (int) $item['target_volume'];
                    $jamPerSatuan = (float) $item['estimasi_jam_per_satuan'];
                    $honorPerSatuan = (float) ($item['honor_per_satuan'] ?? 0);

                    $jamTotal = round($targetVol * $jamPerSatuan, 2);
                    $honorTotal = round($targetVol * $honorPerSatuan, 2);

                    $rawWilayah = $item['wilayah_tugas'] ?? [];
                    $cleanedWilayah = array_values(array_filter(array_map('trim', (array) $rawWilayah)));
                    foreach ($cleanedWilayah as $wVal) {
                        if (!isset($validWilayahSet[$wVal])) {
                            throw new InvalidArgumentException(
                                "Wilayah \"{$wVal}\" tidak ditemukan pada Master Wilayah ({$levelWilayah}). Wajib memilih dari daftar Master Wilayah."
                            );
                        }
                    }

                    $jenisPerjalanan = $item['jenis_perjalanan'] ?? 'dalam_kab';
                    $asalPerjalanan = $item['asal_perjalanan'] ?? ($jenisPerjalanan === 'luar_kab' ? 'Kabupaten Wonosobo' : 'Kecamatan Wonosobo');
                    $ruteTransport = array_values(array_filter((array) ($item['rute_transport'] ?? [])));

                    $jumlahHari = !empty($item['dapat_transport']) ? max(0, (int) ($item['jumlah_hari_transport'] ?? 1)) : 0;

                    $penugasan = Penugasan::create([
                        'sub_kegiatan_id' => $sub->id,
                        'user_id' => $item['user_id'],
                        'pengawas_id' => $adaPengawas ? ($item['pengawas_id'] ?? null) : null,
                        'kecamatan_id' => $item['kecamatan_id'] ?? null,
                        'jenis_perjalanan' => $jenisPerjalanan,
                        'asal_perjalanan' => $asalPerjalanan,
                        'tujuan_luar_kab' => $jenisPerjalanan === 'luar_kab' ? ($item['tujuan_luar_kab'] ?? null) : null,
                        'rute_transport' => $jenisPerjalanan === 'dalam_kab' ? $ruteTransport : null,
                        'jumlah_hari_transport' => $jumlahHari,
                        'level_wilayah' => $levelWilayah,
                        'wilayah_tugas' => $cleanedWilayah,
                        'target_volume' => $targetVol,
                        'satuan_volume' => $item['satuan_volume'] ?? 'Dokumen',
                        'bobot_poin' => (int) round($jamTotal),
                        'estimasi_jam_total' => $jamTotal,
                        'honor_satuan' => $honorPerSatuan,
                        'honor_total' => $honorTotal,
                        'deadline_tugas' => $item['deadline_tugas'] ?? $sub->deadline_tahapan,
                        'status' => 'Belum Mulai',
                    ]);

                    if (!empty($item['dapat_transport']) && $jumlahHari > 0) {
                        $dates = !empty($item['tgl_tugas_transport'])
                            ? array_filter(array_map('trim', explode(',', (string) $item['tgl_tugas_transport'])))
                            : [];
                        $this->transportService->allocateFlexibleForPenugasan(
                            $penugasan,
                            $jumlahHari,
                            $dates,
                            (float) ($item['nominal_transport'] ?? 0),
                            [
                                'jenis_perjalanan' => $jenisPerjalanan,
                                'asal_perjalanan' => $asalPerjalanan,
                                'tujuan_luar_kab' => $item['tujuan_luar_kab'] ?? null,
                                'rute_kecamatan_ids' => $ruteTransport,
                                'kecamatan_id' => $item['kecamatan_id'] ?? null,
                                'mode_tarif' => $item['mode_tarif'] ?? 'matriks',
                                'transport_days' => $item['transport_days'] ?? [],
                            ]
                        );
                    }
                }

                // Jika ada role pengawas dan pengawas_assignments dikirim (Langkah 5):
                // Otomatis tambahkan tahapan baru "Pengawasan" pada periode ini berisi para pengawas
                if ($adaPengawas && !empty($data['pengawas_assignments'])) {
                    $namaTahapanPengawasan = stripos($sub->nama, 'pengawasan') !== false
                        ? $sub->nama
                        : 'Pengawasan';

                    $subPengawasan = SubKegiatan::firstOrCreate(
                        [
                            'periode_kegiatan_id' => $sub->periode_kegiatan_id,
                            'nama' => $namaTahapanPengawasan,
                        ],
                        [
                            'jenis_tahapan' => 'Pelaksanaan',
                            'kategori_sbml' => 'pengawasan',
                            'level_wilayah' => $levelWilayah,
                            'ada_pengawas' => false,
                            'tgl_mulai_tahapan' => $sub->tgl_mulai_tahapan,
                            'deadline_tahapan' => $sub->deadline_tahapan,
                            'urutan' => $sub->periodeKegiatan->subKegiatans()->count() + 1,
                            'estimasi_jam_per_satuan' => $sub->estimasi_jam_per_satuan ?: 7,
                            'honor_per_satuan' => $sub->honor_per_satuan ?: 0,
                        ]
                    );

                    foreach ($data['pengawas_assignments'] as $pmlItem) {
                        if (empty($pmlItem['user_id'])) continue;

                        $pmlVol = max(1, (int) ($pmlItem['target_volume'] ?? 1));
                        $pmlJamSatuan = (float) ($pmlItem['estimasi_jam_per_satuan'] ?? ($sub->estimasi_jam_per_satuan ?: 7));
                        $pmlHonorSatuan = (float) ($pmlItem['honor_per_satuan'] ?? 0);
                        $pmlJamTotal = round($pmlVol * $pmlJamSatuan, 2);
                        $pmlHonorTotal = round($pmlVol * $pmlHonorSatuan, 2);

                        $pmlJenisPerjalanan = $pmlItem['jenis_perjalanan'] ?? 'dalam_kab';
                        $pmlAsal = $pmlItem['asal_perjalanan'] ?? ($pmlJenisPerjalanan === 'luar_kab' ? 'Kabupaten Wonosobo' : 'Kecamatan Wonosobo');
                        $pmlRute = array_values(array_filter((array) ($pmlItem['rute_transport'] ?? [])));

                        $pmlWilayah = !empty($pmlItem['wilayah_tugas'])
                            ? array_values(array_filter(array_map('trim', preg_split('/,\s*(?![^()]*\))/', (string) $pmlItem['wilayah_tugas']) ?: [])))
                            : [];

                        $pmlJumlahHari = !empty($pmlItem['dapat_transport']) ? max(0, (int) ($pmlItem['jumlah_hari_transport'] ?? 1)) : 0;

                        $pmlPenugasan = Penugasan::create([
                            'sub_kegiatan_id' => $subPengawasan->id,
                            'user_id' => $pmlItem['user_id'],
                            'kecamatan_id' => $pmlItem['kecamatan_id'] ?? null,
                            'jenis_perjalanan' => $pmlJenisPerjalanan,
                            'asal_perjalanan' => $pmlAsal,
                            'tujuan_luar_kab' => $pmlJenisPerjalanan === 'luar_kab' ? ($pmlItem['tujuan_luar_kab'] ?? null) : null,
                            'rute_transport' => $pmlJenisPerjalanan === 'dalam_kab' ? $pmlRute : null,
                            'jumlah_hari_transport' => $pmlJumlahHari,
                            'level_wilayah' => $levelWilayah,
                            'wilayah_tugas' => $pmlWilayah,
                            'target_volume' => $pmlVol,
                            'satuan_volume' => $pmlItem['satuan_volume'] ?? 'Petugas',
                            'bobot_poin' => (int) round($pmlJamTotal),
                            'estimasi_jam_total' => $pmlJamTotal,
                            'honor_satuan' => $pmlHonorSatuan,
                            'honor_total' => $pmlHonorTotal,
                            'deadline_tugas' => $pmlItem['deadline_tugas'] ?? $sub->deadline_tahapan,
                            'status' => 'Belum Mulai',
                        ]);

                        if (!empty($pmlItem['dapat_transport']) && $pmlJumlahHari > 0) {
                            $pmlDates = !empty($pmlItem['tgl_tugas_transport'])
                                ? array_filter(array_map('trim', explode(',', (string) $pmlItem['tgl_tugas_transport'])))
                                : [];
                            $this->transportService->allocateFlexibleForPenugasan(
                                $pmlPenugasan,
                                $pmlJumlahHari,
                                $pmlDates,
                                (float) ($pmlItem['nominal_transport'] ?? 0),
                                [
                                    'jenis_perjalanan' => $pmlJenisPerjalanan,
                                    'asal_perjalanan' => $pmlAsal,
                                    'tujuan_luar_kab' => $pmlItem['tujuan_luar_kab'] ?? null,
                                    'rute_kecamatan_ids' => $pmlRute,
                                    'kecamatan_id' => $pmlItem['kecamatan_id'] ?? null,
                                    'mode_tarif' => $pmlItem['mode_tarif'] ?? 'matriks',
                                    'transport_days' => $pmlItem['transport_days'] ?? [],
                                ]
                            );
                        }
                    }
                }
            });

            $kintraWarning = '';
            if ($master = $sub->periodeKegiatan?->masterKegiatan) {
                app(\App\Services\RencanaSyncService::class)->syncMasterToRencana($master, false);
                try {
                    $kintraRes = app(\App\Services\KintraService::class)->pushMasterAndAllocate($master);
                    if (!empty($kintraRes['not_found_emails'])) {
                        $kintraWarning = ' Peringatan KINTRA - email belum terdaftar: ' . implode(', ', $kintraRes['not_found_emails']) . '.';
                    }
                } catch (\Throwable) {
                    // Jangan gagalkan penyimpanan penugasan jika KINTRA tidak terjangkau
                }
            }

            if ($master = $sub->periodeKegiatan?->masterKegiatan) {
                app(\App\Services\RencanaSyncService::class)->syncMasterToRencana($master, false);
            }

            return redirect()->route('kegiatan.periode.show', $sub->periode_kegiatan_id)
                ->with('success', 'Berhasil mendistribusikan penugasan kepada ' . count($data['assignments']) . ' petugas.' . $kintraWarning);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Download template Excel untuk wizard
     */
    public function downloadTemplate(): StreamedResponse
    {
        return $this->excelService->downloadTemplatePenugasan();
    }

    /**
     * Download template Alokasi Wilayah berisi email, nama (sesuai petugas terpilih), dan id_wilayah (kosong)
     * + Sheet 2 berisi Referensi ID Wilayah sesuai level wilayah yang dipilih.
     */
    public function downloadAlokasiTemplate(Request $request, SubKegiatan $sub): StreamedResponse
    {
        $idsRaw = (string) $request->query('ids', '');
        $ids = array_values(array_filter(array_map('intval', explode(',', $idsRaw))));
        $level = $request->query('level', 'kecamatan');
        if (!in_array($level, ['kecamatan', 'desa', 'sls', 'sub_sls', 'nks'], true)) {
            $level = 'kecamatan';
        }

        $users = !empty($ids)
            ? User::whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // Sheet 1: Alokasi Petugas
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Alokasi Petugas');
        $headers1 = ['email', 'nama', 'id_wilayah'];
        foreach ($headers1 as $colIdx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet1->setCellValue("{$col}1", $h);
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet1->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'],
            ],
        ]);

        foreach ($users as $idx => $u) {
            $row = $idx + 2;
            $sheet1->setCellValue("A{$row}", $u->email);
            $sheet1->setCellValue("B{$row}", $u->name);
            $sheet1->setCellValue("C{$row}", '');
        }

        // Sheet 2: Referensi Wilayah sesuai level terpilih
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Referensi Wilayah');
        $headers2 = ['id_wilayah', 'kode', 'nama_wilayah', 'kecamatan', 'desa'];
        foreach ($headers2 as $colIdx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet2->setCellValue("{$col}1", $h);
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet2->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '312E81'],
            ],
        ]);

        $refRows = [];
        if ($level === 'kecamatan') {
            foreach (Kecamatan::orderBy('kode')->get() as $k) {
                $refRows[] = [$k->id, $k->kode, "Kec. {$k->nama}", $k->nama, '-'];
            }
        } elseif ($level === 'desa') {
            foreach (Desa::with('kecamatan')->orderBy('id')->get() as $d) {
                $refRows[] = [$d->id, $d->kd_desa ?? $d->id, $d->desa, $d->kecamatan?->nama ?? '-', $d->desa];
            }
        } elseif ($level === 'sls') {
            foreach (Sls::with(['kecamatan', 'desa'])->orderBy('id')->get() as $s) {
                $refRows[] = [$s->id, $s->id_sls ?? $s->id, $s->sls, $s->kecamatan?->nama ?? '-', $s->desa?->desa ?? '-'];
            }
        } elseif ($level === 'sub_sls') {
            foreach (SubSls::with(['kecamatan', 'desa'])->orderBy('id')->get() as $ss) {
                $refRows[] = [$ss->id, $ss->id_sls ?? $ss->id, $ss->subsls, $ss->kecamatan?->nama ?? '-', $ss->desa?->desa ?? '-'];
            }
        } elseif ($level === 'nks') {
            foreach (Nks::with(['kecamatan', 'desa'])->orderBy('id')->get() as $n) {
                $refRows[] = [$n->id, $n->nks, "NKS {$n->nks}" . ($n->sls ? " - {$n->sls}" : ''), $n->kecamatan?->nama ?? '-', $n->desa?->desa ?? '-'];
            }
        }

        foreach ($refRows as $idx => $r) {
            $row = $idx + 2;
            $sheet2->setCellValue("A{$row}", $r[0]);
            $sheet2->setCellValue("B{$row}", $r[1]);
            $sheet2->setCellValue("C{$row}", $r[2]);
            $sheet2->setCellValue("D{$row}", $r[3]);
            $sheet2->setCellValue("E{$row}", $r[4]);
        }

        // Sheet 3: Master Petugas (beserta penanda yang sudah dialokasikan di Rencana Kegiatan)
        $rencanaIds = $this->getRencanaPetugasIds($sub);
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Master Petugas');
        $headers3 = ['email', 'nama', 'tipe', 'sobat_id_nip', 'kecamatan_domisili', 'status_rencana_kegiatan'];
        foreach ($headers3 as $colIdx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet3->setCellValue("{$col}1", $h);
            $sheet3->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet3->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F766E'],
            ],
        ]);

        $masterPetugas = User::with(['kecamatan', 'masterMitra:id,user_id,sobat_id'])
            ->whereIn('tipe', ['organik', 'mitra'])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'tipe', 'nip', 'id_sobat', 'kecamatan_id'])
            ->sortByDesc(fn (User $u) => in_array((int) $u->id, $rencanaIds, true) ? 1 : 0)
            ->values();

        foreach ($masterPetugas as $idx => $mp) {
            $row = $idx + 2;
            $inRencana = in_array((int) $mp->id, $rencanaIds, true);
            $sheet3->setCellValue("A{$row}", $mp->email);
            $sheet3->setCellValue("B{$row}", $mp->name);
            $sheet3->setCellValue("C{$row}", $mp->tipe);
            $sheet3->setCellValue("D{$row}", $mp->tipe === 'mitra' ? ($mp->masterMitra?->sobat_id ?? $mp->id_sobat ?? '-') : ($mp->nip ?? '-'));
            $sheet3->setCellValue("E{$row}", $mp->kecamatan?->nama ?? '-');
            $sheet3->setCellValue("F{$row}", $inRencana ? 'Terdaftar di Rencana Kegiatan' : '-');
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = "template_alokasi_{$level}_sub{$sub->id}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Import Excel Alokasi Wilayah (email, nama, id_wilayah) untuk Langkah 3 Wizard
     */
    public function importAlokasi(Request $request, SubKegiatan $sub): JsonResponse
    {
        $request->validate([
            'level' => ['required', 'in:kecamatan,desa,sls,sub_sls,nks'],
            'file' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:10240'],
        ]);

        $level = $request->input('level');
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
        $raw = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($raw) < 2) {
            return response()->json([
                'matched' => [],
                'success_rows' => 0,
                'errors' => ['File Excel kosong atau tidak memiliki data.'],
            ]);
        }

        $headers = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $raw[0]);
        $matched = [];
        $successRows = 0;
        $errors = [];

        for ($i = 1; $i < count($raw); $i++) {
            $line = $raw[$i];
            $nonEmpty = array_filter($line, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $rowNum = $i + 1;
            $assoc = [];
            foreach ($headers as $colIdx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $line[$colIdx] ?? null;
                }
            }

            $email = mb_strtolower(trim((string) ($assoc['email'] ?? '')));
            $nama = trim((string) ($assoc['nama'] ?? ''));
            $idWilayah = trim((string) ($assoc['id_wilayah'] ?? ''));

            if ($email === '' && $nama === '') {
                $errors[] = "Baris {$rowNum}: Email atau nama wajib diisi.";
                continue;
            }

            if ($idWilayah === '') {
                $errors[] = "Baris {$rowNum} ({$nama}): id_wilayah masih kosong.";
                continue;
            }

            $user = $email !== '' ? User::where('email', $email)->first() : null;
            if (!$user && $nama !== '') {
                $user = User::where('name', $nama)->first();
            }

            if (!$user) {
                $errors[] = "Baris {$rowNum}: Petugas '{$email}' / '{$nama}' tidak ditemukan.";
                continue;
            }

            $wilayahValue = null;
            $kecamatanId = null;

            if ($level === 'kecamatan') {
                $k = is_numeric($idWilayah)
                    ? (Kecamatan::find((int) $idWilayah) ?? Kecamatan::where('kode', $idWilayah)->first())
                    : Kecamatan::where('kode', $idWilayah)->orWhere('nama', $idWilayah)->first();
                if ($k) {
                    $wilayahValue = "Kec. {$k->nama}";
                    $kecamatanId = $k->id;
                }
            } elseif ($level === 'desa') {
                $d = Desa::with('kecamatan')->find((int) $idWilayah);
                if ($d) {
                    $kecNama = $d->kecamatan?->nama ?? '-';
                    $wilayahValue = "{$d->desa} (Kec {$kecNama})";
                    $kecamatanId = $d->id_kec;
                }
            } elseif ($level === 'sls') {
                $s = Sls::with(['kecamatan', 'desa'])
                    ->where('id', (int) $idWilayah)
                    ->orWhere('id_sls', $idWilayah)
                    ->first();
                if ($s) {
                    $kecNama = $s->kecamatan?->nama ?? '-';
                    $desaNama = $s->desa?->desa ?? '-';
                    $wilayahValue = "{$s->sls} (Kec {$kecNama}, Desa {$desaNama})";
                    $kecamatanId = $s->id_kec;
                }
            } elseif ($level === 'sub_sls') {
                $ss = SubSls::with(['kecamatan', 'desa'])
                    ->where('id', (int) $idWilayah)
                    ->orWhere('id_sls', $idWilayah)
                    ->first();
                if ($ss) {
                    $kecNama = $ss->kecamatan?->nama ?? '-';
                    $desaNama = $ss->desa?->desa ?? '-';
                    $wilayahValue = "{$ss->subsls} (Kec {$kecNama}, Desa {$desaNama})";
                    $kecamatanId = $ss->id_kec;
                }
            } elseif ($level === 'nks') {
                $n = Nks::with(['kecamatan', 'desa'])
                    ->where('id', (int) $idWilayah)
                    ->orWhere('nks', $idWilayah)
                    ->first();
                if ($n) {
                    $kecNama = $n->kecamatan?->nama ?? '-';
                    $desaNama = $n->desa?->desa ?? '-';
                    $slsText = $n->sls ? " - {$n->sls}" : '';
                    $wilayahValue = "NKS {$n->nks}{$slsText} (Kec {$kecNama}, Desa {$desaNama})";
                    $kecamatanId = $n->id_kec;
                }
            }

            if (!$wilayahValue) {
                $errors[] = "Baris {$rowNum} ({$user->name}): id_wilayah '{$idWilayah}' tidak ditemukan pada level {$level}.";
                continue;
            }

            if (!isset($matched[$user->id])) {
                $matched[$user->id] = [
                    'kecamatan_id' => $kecamatanId,
                    'wilayah_tugas' => [],
                ];
            }
            if (!in_array($wilayahValue, $matched[$user->id]['wilayah_tugas'], true)) {
                $matched[$user->id]['wilayah_tugas'][] = $wilayahValue;
            }
            $successRows++;
        }

        return response()->json([
            'matched' => $matched,
            'success_rows' => $successRows,
            'errors' => $errors,
        ]);
    }

    /**
     * Download Template Excel Alokasi Pengawas (berisi daftar pendata terpilih + referensi pengawas).
     */
    public function downloadPengawasTemplate(Request $request, SubKegiatan $sub): StreamedResponse
    {
        $idsRaw = (string) $request->query('ids', '');
        $ids = array_values(array_filter(array_map('intval', explode(',', $idsRaw))));
        $tahun = (int) ($sub->periodeKegiatan?->tgl_mulai?->year ?? date('Y'));

        $users = !empty($ids)
            ? User::whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $pengawasList = User::with('kecamatan')
            ->where(function ($q) use ($tahun) {
                $q->where('tipe', 'organik')
                    ->orWhere(function ($mq) use ($tahun) {
                        $mq->where('tipe', 'mitra')
                            ->whereHas('masterMitra.alokasiKepkas', fn ($kq) => $kq->where('tahun', $tahun));
                    });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'tipe', 'kecamatan_id']);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // Sheet 1: Alokasi Pengawas
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Alokasi Pengawas');
        $headers1 = ['email_petugas', 'nama_petugas', 'email_atau_nama_pengawas'];
        foreach ($headers1 as $colIdx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet1->setCellValue("{$col}1", $h);
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet1->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'],
            ],
        ]);

        foreach ($users as $idx => $u) {
            $row = $idx + 2;
            $sheet1->setCellValue("A{$row}", $u->email);
            $sheet1->setCellValue("B{$row}", $u->name);
            $sheet1->setCellValue("C{$row}", '');
        }

        // Sheet 2: Referensi Pengawas
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Referensi Pengawas');
        $headers2 = ['nama', 'email', 'tipe', 'kecamatan'];
        foreach ($headers2 as $colIdx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet2->setCellValue("{$col}1", $h);
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet2->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '312E81'],
            ],
        ]);

        foreach ($pengawasList as $idx => $p) {
            $row = $idx + 2;
            $sheet2->setCellValue("A{$row}", $p->name);
            $sheet2->setCellValue("B{$row}", $p->email);
            $sheet2->setCellValue("C{$row}", $p->tipe === 'organik' ? 'Organik' : 'Mitra');
            $sheet2->setCellValue("D{$row}", $p->kecamatan?->nama ?? '-');
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'template_alokasi_pengawas_' . str($sub->nama)->slug('_') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Import Excel Alokasi Pengawas untuk dipetakan ke daftar petugas terpilih di wizard.
     */
    public function importPengawas(Request $request, SubKegiatan $sub): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:10240'],
        ]);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        $allUsers = User::get(['id', 'name', 'email']);
        $usersByEmail = $allUsers->keyBy(fn ($u) => strtolower(trim((string) $u->email)));
        $usersByName = $allUsers->keyBy(fn ($u) => strtolower(trim((string) $u->name)));

        $mappings = [];
        $errors = [];
        $successCount = 0;

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 1) {
                continue;
            }
            $emailPetugas = strtolower(trim((string) ($row['A'] ?? '')));
            $namaPetugas = strtolower(trim((string) ($row['B'] ?? '')));
            $pengawasKey = strtolower(trim((string) ($row['C'] ?? '')));

            if ($emailPetugas === '' && $namaPetugas === '') {
                continue;
            }
            if ($pengawasKey === '') {
                continue;
            }

            $petugas = $usersByEmail->get($emailPetugas) ?? $usersByName->get($namaPetugas);
            if (!$petugas) {
                $errors[] = "Baris {$rowIndex}: Petugas '{$emailPetugas}' tidak ditemukan.";
                continue;
            }

            $pengawas = $usersByEmail->get($pengawasKey) ?? $usersByName->get($pengawasKey);
            if (!$pengawas) {
                $errors[] = "Baris {$rowIndex}: Pengawas '{$row['C']}' tidak ditemukan.";
                continue;
            }

            $mappings[] = [
                'user_id' => $petugas->id,
                'pengawas_id' => $pengawas->id,
            ];
            $successCount++;
        }

        return response()->json([
            'mappings' => $mappings,
            'success_rows' => $successCount,
            'errors' => $errors,
        ]);
    }

    /**
     * Cek nama pendata, nama pengawas (organik/mitra dengan kemiripan > 95%), dan ID Wilayah (7/10/14/16 digit)
     * untuk mode Copas Langsung (Spreadsheet).
     */
    public function checkCopas(Request $request, SubKegiatan $sub): JsonResponse
    {
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:1000'],
            'rows.*.nama_pendata' => ['nullable', 'string', 'max:255'],
            'rows.*.nama_pengawas' => ['nullable', 'string', 'max:255'],
            'rows.*.id_wilayah' => ['nullable', 'string', 'max:100'],
        ]);

        $allUsers = $this->getEligibleUsersForCopas($sub);

        $results = [];
        foreach ($data['rows'] as $idx => $row) {
            $namaPendata = trim((string) ($row['nama_pendata'] ?? ''));
            $namaPengawas = trim((string) ($row['nama_pengawas'] ?? ''));
            $rawWilayah = trim((string) ($row['id_wilayah'] ?? ''));

            $results[] = [
                'index' => $idx,
                'pendata' => $this->matchUserByName($namaPendata, $allUsers, true),
                'pengawas' => $this->matchUserByName($namaPengawas, $allUsers, false),
                'wilayah' => $this->resolveWilayahByCode($rawWilayah),
            ];
        }

        return response()->json([
            'ok' => true,
            'results' => $results,
        ]);
    }

    /**
     * Autocomplete pencarian user (Organik & Mitra) beserta email, kecamatan, dan desa untuk modal Copas.
     */
    public function searchCopasUsers(Request $request, SubKegiatan $sub): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $users = $this->getEligibleUsersForCopas($sub, $q, 30);

        return response()->json([
            'ok' => true,
            'users' => $users,
        ]);
    }

    private function getEligibleUsersForCopas(SubKegiatan $sub, string $search = '', ?int $limit = null): array
    {
        $sub->loadMissing('periodeKegiatan.masterKegiatan');
        $tahun = (int) ($sub->periodeKegiatan?->masterKegiatan?->tahun ?? now()->year);
        $hasKepkaForYear = AlokasiKepka::where('tahun', $tahun)->exists();

        $query = User::with([
                'kecamatan:id,nama',
                'timKerja:id,nama',
                'masterMitra:id,user_id,alamat_kecamatan,alamat_desa,sobat_id',
            ])
            ->where(function ($q) use ($tahun, $hasKepkaForYear) {
                $q->where(function ($org) {
                    $org->where('tipe', 'organik')->orWhere('role', 'pegawai');
                })->orWhere(function ($mit) use ($tahun, $hasKepkaForYear) {
                    $mit->where('tipe', 'mitra');
                    if ($hasKepkaForYear) {
                        $mit->whereHas('alokasiKepkas', fn ($kq) => $kq->where('tahun', $tahun));
                    }
                });
            });

        if ($search !== '') {
            $query->where(function ($sq) use ($search) {
                $sq->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('sobat_id', 'like', "%{$search}%")
                    ->orWhereHas('kecamatan', fn ($kq) => $kq->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('masterMitra', function ($mq) use ($search) {
                        $mq->where('alamat_kecamatan', 'like', "%{$search}%")
                            ->orWhere('alamat_desa', 'like', "%{$search}%");
                    });
            });
        }

        $query->orderBy('name');
        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()
            ->map(function (User $u) {
                $norm = $this->normalizeNameForMatch($u->name);
                $kecNama = $u->kecamatanAsalNama();
                $desaNama = $u->masterMitra?->alamat_desa ?: '-';
                $sobatId = $u->sobat_id ?: ($u->masterMitra?->sobat_id ?: '-');
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'norm' => $norm,
                    'email' => $u->email,
                    'tipe' => $u->tipe ?? ($u->role === 'mitra' ? 'mitra' : 'organik'),
                    'nip' => $u->nip ?? '-',
                    'sobat_id' => $sobatId,
                    'jabatan' => $u->jabatan ?? '-',
                    'kecamatan_id' => $u->kecamatan_id,
                    'kecamatan_nama' => $kecNama,
                    'desa_nama' => $desaNama,
                    'tim_kerja_nama' => $u->timKerja?->nama ?? '-',
                ];
            })
            ->values()
            ->all();
    }

    private function normalizeNameForMatch(string $name): string
    {
        $clean = mb_strtolower(trim($name), 'UTF-8');
        $clean = preg_replace('/[.,\'"]+/', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;
        return trim($clean);
    }

    private function matchUserByName(string $inputName, array $users, bool $required): array
    {
        if ($inputName === '') {
            return [
                'status' => $required ? 'empty_error' : 'empty',
                'selected' => null,
                'candidates' => [],
                'message' => $required ? 'Nama pendata wajib diisi.' : 'Tanpa pengawas',
            ];
        }

        $normInput = $this->normalizeNameForMatch($inputName);
        $exactMatches = [];
        $highMatches = [];

        foreach ($users as $u) {
            if ($u['norm'] === $normInput) {
                $uCopy = $u;
                $uCopy['similarity'] = 100.0;
                $exactMatches[] = $uCopy;
                continue;
            }
            similar_text($normInput, $u['norm'], $percent);
            if ($percent > 95.0) {
                $uCopy = $u;
                $uCopy['similarity'] = round($percent, 1);
                $highMatches[] = $uCopy;
            }
        }

        $pool = !empty($exactMatches) ? $exactMatches : $highMatches;
        usort($pool, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);

        if (count($pool) === 1) {
            return [
                'status' => 'matched',
                'selected' => $pool[0],
                'candidates' => $pool,
                'message' => "Cocok ({$pool[0]['similarity']}%)",
            ];
        }

        if (count($pool) > 1) {
            return [
                'status' => 'ambiguous',
                'selected' => null,
                'candidates' => $pool,
                'message' => count($pool) . ' kandidat mirip (>95%), klik untuk pilih',
            ];
        }

        $suggestions = [];
        foreach ($users as $u) {
            similar_text($normInput, $u['norm'], $percent);
            if ($percent >= 75.0) {
                $uCopy = $u;
                $uCopy['similarity'] = round($percent, 1);
                $suggestions[] = $uCopy;
            }
        }
        usort($suggestions, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);
        $suggestions = array_slice($suggestions, 0, 10);

        return [
            'status' => 'not_found',
            'selected' => null,
            'candidates' => $suggestions,
            'message' => 'Tidak ditemukan (>95%)',
        ];
    }

    private function resolveWilayahByCode(string $rawCode): array
    {
        $digits = preg_replace('/\D+/', '', $rawCode) ?? '';
        if ($digits === '') {
            return [
                'valid' => false,
                'level' => null,
                'code' => '',
                'label' => '',
                'detail' => 'ID Wilayah kosong.',
                'kecamatan_id' => null,
            ];
        }

        $len = strlen($digits);

        if ($len === 16) {
            $ss = SubSls::with(['kecamatan:id,kode,nama', 'desa:id,kd_desa,desa'])
                ->where('id_subsls', $digits)
                ->first();
            if ($ss) {
                $kecNama = $ss->kecamatan?->nama ?? '-';
                $desaNama = $ss->desa?->desa ?? '-';
                return [
                    'valid' => true,
                    'level' => 'sub_sls',
                    'code' => $digits,
                    'label' => "{$ss->subsls} (Kec {$kecNama}, Desa {$desaNama})",
                    'detail' => "Sub-SLS (16 digit): {$ss->subsls} • Desa {$desaNama} • Kec. {$kecNama}",
                    'kecamatan_id' => $ss->id_kec,
                ];
            }
            return [
                'valid' => false,
                'level' => 'sub_sls',
                'code' => $digits,
                'label' => '',
                'detail' => "ID Sub-SLS {$digits} (16 digit) tidak ditemukan di Master Wilayah.",
                'kecamatan_id' => null,
            ];
        }

        if ($len === 14) {
            $s = Sls::with(['kecamatan:id,kode,nama', 'desa:id,kd_desa,desa'])
                ->where('id_sls', $digits)
                ->first();
            if ($s) {
                $kecNama = $s->kecamatan?->nama ?? '-';
                $desaNama = $s->desa?->desa ?? '-';
                return [
                    'valid' => true,
                    'level' => 'sls',
                    'code' => $digits,
                    'label' => "{$s->sls} (Kec {$kecNama}, Desa {$desaNama})",
                    'detail' => "SLS (14 digit): {$s->sls} • Desa {$desaNama} • Kec. {$kecNama}",
                    'kecamatan_id' => $s->id_kec,
                ];
            }
            return [
                'valid' => false,
                'level' => 'sls',
                'code' => $digits,
                'label' => '',
                'detail' => "ID SLS {$digits} (14 digit) tidak ditemukan di Master Wilayah.",
                'kecamatan_id' => null,
            ];
        }

        if ($len === 10) {
            $d = Desa::with('kecamatan:id,kode,nama')
                ->where('kd_desa', $digits)
                ->first();
            if ($d) {
                $kecNama = $d->kecamatan?->nama ?? '-';
                return [
                    'valid' => true,
                    'level' => 'desa',
                    'code' => $digits,
                    'label' => "{$d->desa} (Kec {$kecNama})",
                    'detail' => "Desa (10 digit): {$d->desa} • Kec. {$kecNama}",
                    'kecamatan_id' => $d->id_kec,
                ];
            }
            return [
                'valid' => false,
                'level' => 'desa',
                'code' => $digits,
                'label' => '',
                'detail' => "ID Desa {$digits} (10 digit) tidak ditemukan di Master Wilayah.",
                'kecamatan_id' => null,
            ];
        }

        if ($len === 7) {
            $k = Kecamatan::where('kode', $digits)->first();
            if ($k) {
                return [
                    'valid' => true,
                    'level' => 'kecamatan',
                    'code' => $digits,
                    'label' => "Kec. {$k->nama}",
                    'detail' => "Kecamatan (7 digit): Kec. {$k->nama}",
                    'kecamatan_id' => $k->id,
                ];
            }
            return [
                'valid' => false,
                'level' => 'kecamatan',
                'code' => $digits,
                'label' => '',
                'detail' => "ID Kecamatan {$digits} (7 digit) tidak ditemukan di Master Wilayah.",
                'kecamatan_id' => null,
            ];
        }

        return [
            'valid' => false,
            'level' => null,
            'code' => $digits,
            'label' => '',
            'detail' => "Panjang ID Wilayah {$len} digit tidak valid (harus 7, 10, 14, atau 16 digit).",
            'kecamatan_id' => null,
        ];
    }

    /**
     * Kumpulan nilai wilayah yang sah sesuai format MasterWilayahController::search().
     *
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
}
