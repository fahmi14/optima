<?php

namespace App\Http\Controllers;

use App\Models\HariLibur;
use App\Models\KodeArsip;
use App\Models\NoSurat;
use App\Models\NoSuratSetting;
use App\Models\SubKegiatan;
use App\Models\TimKerja;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NoSuratController extends Controller
{
    public function index(Request $request): View
    {
        $catalog = NoSurat::jenisCatalog();
        $jenis = (string) $request->input('jenis', NoSurat::JENIS_SURAT_TUGAS);
        if (!array_key_exists($jenis, $catalog)) {
            $jenis = NoSurat::JENIS_SURAT_TUGAS;
        }

        $tahun = (int) $request->input('tahun', now()->year);
        $tanggalFilter = $request->input('tanggal');
        $search = trim((string) $request->input('search', ''));

        $this->ensureDefaultSettings();

        $settings = NoSuratSetting::query()->get()->keyBy('jenis');
        $activeSetting = $settings->get($jenis);

        $availableYears = collect([now()->year - 1, now()->year, now()->year + 1])
            ->merge(NoSurat::query()->distinct()->pluck('tahun'))
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $countsByJenis = NoSurat::query()
            ->where('tahun', $tahun)
            ->selectRaw('jenis, COUNT(*) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis')
            ->all();

        $query = NoSurat::query()
            ->with(['user:id,name', 'timKerja:id,nama', 'subKegiatan.periodeKegiatan.masterKegiatan'])
            ->where('jenis', $jenis)
            ->where('tahun', $tahun)
            ->when($tanggalFilter, fn ($q) => $q->whereDate('tanggal_surat', $tanggalFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('nomor_lengkap', 'like', "%{$search}%")
                        ->orWhere('perihal', 'like', "%{$search}%")
                        ->orWhere('tujuan_penerima', 'like', "%{$search}%")
                        ->orWhere('kode_arsip', 'like', "%{$search}%")
                        ->orWhere('no_spd', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('nomor_urut')
            ->orderByDesc('id');

        $noSurats = $query->paginate(20)->withQueryString();

        $today = now()->format('Y-m-d');
        $todayUsed = NoSurat::query()
            ->where('jenis', $jenis)
            ->whereDate('tanggal_surat', $today)
            ->count();
        $quotaPerTanggal = (int) ($activeSetting?->kuota_per_tanggal ?? 20);

        $timKerjas = TimKerja::query()->orderBy('nama')->get(['id', 'nama']);
        $tahapans = SubKegiatan::query()
            ->with(['periodeKegiatan.masterKegiatan'])
            ->whereHas('periodeKegiatan.masterKegiatan', fn ($q) => $q->whereIn('tahun', [$tahun, $tahun - 1, $tahun + 1]))
            ->orderByDesc('id')
            ->get(['id', 'periode_kegiatan_id', 'tim_kerja_id', 'nama', 'jenis_tahapan']);
        $kodeArsipCount = KodeArsip::query()->where('is_active', true)->count();

        return view('administrasi.no-surat.index', [
            'catalog' => $catalog,
            'jenis' => $jenis,
            'tahun' => $tahun,
            'tanggalFilter' => $tanggalFilter,
            'search' => $search,
            'availableYears' => $availableYears,
            'settings' => $settings,
            'activeSetting' => $activeSetting,
            'countsByJenis' => $countsByJenis,
            'noSurats' => $noSurats,
            'today' => $today,
            'todayUsed' => $todayUsed,
            'quotaPerTanggal' => $quotaPerTanggal,
            'timKerjas' => $timKerjas,
            'tahapans' => $tahapans,
            'tipeFormBos' => NoSurat::tipeFormBos(),
            'kodeArsipCount' => $kodeArsipCount,
        ]);
    }

    public function quotaCheck(Request $request): JsonResponse
    {
        $jenis = (string) $request->query('jenis', NoSurat::JENIS_SURAT_TUGAS);
        $tanggal = (string) $request->query('tanggal', now()->format('Y-m-d'));
        $kodeArsip = trim((string) $request->query('kode_arsip', ''));
        $tipeDokumen = trim((string) $request->query('tipe_dokumen', ''));

        $this->ensureDefaultSettings();
        $setting = NoSuratSetting::where('jenis', $jenis)->first();
        $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
        $instansi = $setting?->kode_instansi ?? '33070';

        try {
            $parsedDate = Carbon::parse($tanggal);
        } catch (\Throwable) {
            $parsedDate = now();
        }

        $seq = $this->resolveNextSequence($jenis, $parsedDate, $quota, false);
        $preview = $seq['next_urut']
            ? $this->formatNomorLengkap($jenis, $seq['next_urut'], $parsedDate->year, $instansi, $kodeArsip, $tipeDokumen)
            : '-';

        return response()->json([
            'used' => $seq['used'],
            'quota' => $quota,
            'remaining' => $seq['remaining'],
            'is_full' => $seq['is_full'],
            'error_message' => $seq['error'],
            'range_label' => $seq['range_label'],
            'tanggal_formatted' => $parsedDate->translatedFormat('d F Y'),
            'next_urut' => $seq['next_urut'] ?? 0,
            'preview_nomor' => $preview,
        ]);
    }

    public function searchKodeArsip(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $prefix = trim((string) $request->query('prefix', ''));

        $items = KodeArsip::query()
            ->where('is_active', true)
            ->when($prefix !== '', fn ($query) => $query->where('prefix', $prefix))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sq) use ($q) {
                    $sq->where('kode', 'like', "%{$q}%")
                        ->orWhere('uraian', 'like', "%{$q}%")
                        ->orWhere('kategori', 'like', "%{$q}%");
                });
            })
            ->orderBy('kode')
            ->limit(30)
            ->get(['kode', 'prefix', 'kategori', 'uraian']);

        return response()->json($items);
    }

    public function store(Request $request): RedirectResponse
    {
        $catalog = NoSurat::jenisCatalog();
        $jenisList = implode(',', array_keys($catalog));

        $data = $request->validate([
            'jenis' => ['required', "in:{$jenisList}"],
            'tanggal_surat' => ['required', 'date'],
            'kode_arsip' => ['nullable', 'string', 'max:50'],
            'tipe_dokumen' => ['nullable', 'string', 'max:60'],
            'tujuan_penerima' => ['nullable', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:1000'],
            'no_spd' => ['nullable', 'string', 'max:120'],
            'jadwal_st' => ['nullable', 'string', 'max:120'],
            'tim_kerja_id' => ['nullable', 'exists:tim_kerjas,id'],
            'sub_kegiatan_id' => ['nullable', 'exists:sub_kegiatans,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'perihal.required' => 'Perihal / deskripsi surat wajib diisi.',
            'tanggal_surat.required' => 'Tanggal surat wajib dipilih.',
        ]);

        $jenis = $data['jenis'];
        $kodeArsip = trim((string) ($data['kode_arsip'] ?? ''));

        if (in_array($jenis, [NoSurat::JENIS_SURAT_TUGAS, NoSurat::JENIS_SURAT_KELUAR, NoSurat::JENIS_PERMINTAAN_BOS], true) && $kodeArsip === '') {
            return back()->withInput()->with('error', 'Kode Arsip / Tipe Form wajib dipilih.');
        }

        if ($jenis === NoSurat::JENIS_PENGADAAN && $kodeArsip === '' && empty($data['tipe_dokumen'])) {
            $kodeArsip = 'PL.714';
        }

        $tanggal = Carbon::parse($data['tanggal_surat'])->format('Y-m-d');
        $tahun = Carbon::parse($data['tanggal_surat'])->year;

        $this->ensureDefaultSettings();

        $created = null;
        try {
            DB::transaction(function () use ($data, $jenis, $kodeArsip, $tanggal, $tahun, &$created) {
                $setting = NoSuratSetting::where('jenis', $jenis)->lockForUpdate()->first();
                $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
                $instansi = $setting?->kode_instansi ?? '33070';

                $parsedDate = Carbon::parse($tanggal);
                $seq = $this->resolveNextSequence($jenis, $parsedDate, $quota, true);

                if ($seq['error']) {
                    throw new \InvalidArgumentException($seq['error']);
                }

                if ($seq['is_full'] || !$seq['next_urut']) {
                    $tglLabel = $parsedDate->format('d/m/Y');
                    throw new \InvalidArgumentException(
                        "Kuota nomor surat untuk tanggal {$tglLabel} sudah penuh ({$seq['used']}/{$quota}). Silakan pilih tanggal lain atau ubah kuota di Pengaturan."
                    );
                }

                $nextUrut = $seq['next_urut'];

                $nomorLengkap = $this->formatNomorLengkap(
                    $jenis,
                    $nextUrut,
                    $tahun,
                    $instansi,
                    $kodeArsip,
                    (string) ($data['tipe_dokumen'] ?? '')
                );

                $created = NoSurat::create([
                    'jenis' => $jenis,
                    'tahun' => $tahun,
                    'tanggal_surat' => $tanggal,
                    'nomor_urut' => $nextUrut,
                    'nomor_lengkap' => $nomorLengkap,
                    'kode_arsip' => $kodeArsip ?: null,
                    'tipe_dokumen' => $data['tipe_dokumen'] ?? null,
                    'tujuan_penerima' => $data['tujuan_penerima'] ?? null,
                    'perihal' => $data['perihal'],
                    'no_spd' => $data['no_spd'] ?? null,
                    'jadwal_st' => $data['jadwal_st'] ?? null,
                    'keterangan' => $data['keterangan'] ?? null,
                    'user_id' => Auth::id(),
                    'tim_kerja_id' => $data['tim_kerja_id'] ?? null,
                    'sub_kegiatan_id' => $data['sub_kegiatan_id'] ?? null,
                ]);

                NoSurat::syncSubKegiatanFromNoSurat($created);
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('administrasi.no-surat.index', ['jenis' => $jenis, 'tahun' => $tahun])
            ->with('success', "Berhasil mengambil nomor surat: {$created->nomor_lengkap}");
    }

    public function quickGenerate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal_surat' => ['required', 'date'],
            'kode_arsip' => ['required', 'string', 'max:50'],
            'perihal' => ['required', 'string', 'max:1000'],
            'tim_kerja_id' => ['nullable', 'exists:tim_kerjas,id'],
            'sub_kegiatan_id' => ['nullable', 'exists:sub_kegiatans,id'],
            'preview_only' => ['nullable', 'boolean'],
        ]);

        $tanggal = Carbon::parse($data['tanggal_surat'])->format('Y-m-d');
        $tahun = Carbon::parse($data['tanggal_surat'])->year;
        $kodeArsip = trim($data['kode_arsip']);
        $previewOnly = (bool) ($data['preview_only'] ?? false);

        $this->ensureDefaultSettings();

        if ($previewOnly) {
            $setting = NoSuratSetting::where('jenis', NoSurat::JENIS_SURAT_TUGAS)->first();
            $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
            $instansi = $setting?->kode_instansi ?? '33070';

            $parsedDate = Carbon::parse($tanggal);
            $seq = $this->resolveNextSequence(NoSurat::JENIS_SURAT_TUGAS, $parsedDate, $quota, false);

            if ($seq['error']) {
                return response()->json(['ok' => false, 'message' => $seq['error']], 422);
            }
            if (!$seq['next_urut']) {
                return response()->json(['ok' => false, 'message' => 'Tidak dapat menentukan nomor urut Surat Tugas untuk tanggal tersebut.'], 422);
            }

            $nomorLengkap = $this->formatNomorLengkap(
                NoSurat::JENIS_SURAT_TUGAS,
                (int) $seq['next_urut'],
                $tahun,
                $instansi,
                $kodeArsip
            );

            return response()->json([
                'ok' => true,
                'nomor_lengkap' => $nomorLengkap,
                'tanggal_surat' => $tanggal,
                'kode_arsip' => $kodeArsip,
            ]);
        }

        try {
            $created = null;
            DB::transaction(function () use ($data, $kodeArsip, $tanggal, $tahun, &$created) {
                $setting = NoSuratSetting::where('jenis', NoSurat::JENIS_SURAT_TUGAS)->lockForUpdate()->first();
                $quota = (int) ($setting?->kuota_per_tanggal ?? 20);
                $instansi = $setting?->kode_instansi ?? '33070';

                $parsedDate = Carbon::parse($tanggal);
                $seq = $this->resolveNextSequence(NoSurat::JENIS_SURAT_TUGAS, $parsedDate, $quota, true);

                if ($seq['error']) {
                    throw new \InvalidArgumentException($seq['error']);
                }
                if (!$seq['next_urut']) {
                    throw new \InvalidArgumentException('Tidak dapat menentukan nomor urut Surat Tugas untuk tanggal tersebut.');
                }

                $nextUrut = $seq['next_urut'];
                $nomorLengkap = $this->formatNomorLengkap(
                    NoSurat::JENIS_SURAT_TUGAS,
                    $nextUrut,
                    $tahun,
                    $instansi,
                    $kodeArsip
                );

                $created = NoSurat::create([
                    'jenis' => NoSurat::JENIS_SURAT_TUGAS,
                    'tahun' => $tahun,
                    'tanggal_surat' => $tanggal,
                    'nomor_urut' => $nextUrut,
                    'nomor_lengkap' => $nomorLengkap,
                    'kode_arsip' => $kodeArsip,
                    'perihal' => $data['perihal'],
                    'user_id' => Auth::id(),
                    'tim_kerja_id' => $data['tim_kerja_id'] ?? null,
                    'sub_kegiatan_id' => $data['sub_kegiatan_id'] ?? null,
                ]);

                NoSurat::syncSubKegiatanFromNoSurat($created);
            });

            return response()->json([
                'ok' => true,
                'id' => $created->id,
                'nomor_lengkap' => $created->nomor_lengkap,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function update(Request $request, NoSurat $noSurat): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('admin') || (int) $noSurat->user_id === (int) $user->id), 403);

        $data = $request->validate([
            'nomor_lengkap' => ['nullable', 'string', 'max:255'],
            'tanggal_surat' => ['required', 'date'],
            'tujuan_penerima' => ['nullable', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:1000'],
            'no_spd' => ['nullable', 'string', 'max:120'],
            'jadwal_st' => ['nullable', 'string', 'max:120'],
            'tim_kerja_id' => ['nullable', 'exists:tim_kerjas,id'],
            'sub_kegiatan_id' => ['nullable', 'exists:sub_kegiatans,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        if (empty($data['nomor_lengkap'])) {
            unset($data['nomor_lengkap']);
        }
        $data['tahun'] = Carbon::parse($data['tanggal_surat'])->year;
        if (!empty($data['sub_kegiatan_id'])) {
            $data['is_unused'] = false;
        }

        $oldSubId = $noSurat->sub_kegiatan_id ? (int) $noSurat->sub_kegiatan_id : null;
        $noSurat->update($data);
        NoSurat::syncSubKegiatanFromNoSurat($noSurat, $oldSubId);

        return back()->with('success', "Data nomor surat {$noSurat->nomor_lengkap} berhasil diperbarui.");
    }

    public function destroy(NoSurat $noSurat): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole('admin') || (int) $noSurat->user_id === (int) $user->id), 403);

        $nomor = $noSurat->nomor_lengkap;
        NoSurat::syncSubKegiatanOnDelete($noSurat);
        $noSurat->delete();

        return back()->with('success', "Nomor surat {$nomor} berhasil dihapus.");
    }

    public function updateQuota(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403);

        $data = $request->validate([
            'jenis' => ['required', 'string'],
            'kuota_per_tanggal' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        NoSuratSetting::where('jenis', $data['jenis'])->update([
            'kuota_per_tanggal' => (int) $data['kuota_per_tanggal'],
        ]);

        return back()->with('success', 'Kuota nomor surat per tanggal berhasil diperbarui.');
    }

    public function ensureDefaultSettings(): void
    {
        foreach (NoSurat::jenisCatalog() as $jenis => $meta) {
            NoSuratSetting::firstOrCreate(
                ['jenis' => $jenis],
                [
                    'label' => $meta['label'],
                    'kuota_per_tanggal' => 20,
                    'kode_instansi' => '33070',
                ]
            );
        }
    }

    /**
     * Menghitung nomor urut berikutnya & status kuota per tanggal.
     * Khusus Surat Tugas: no 1 dimulai dari hari kerja pertama bulan Januari tahun bersangkutan,
     * dan setiap hari kerja mendapat blok nomor sebesar $quota (mis. 001-020, 021-040, dst.).
     *
     * @return array{used: int, remaining: int, is_full: bool, next_urut: ?int, range_label: ?string, error: ?string}
     */
    public function resolveNextSequence(string $jenis, Carbon $date, int $quota, bool $lock = false): array
    {
        $tglStr = $date->format('Y-m-d');
        $tahun = $date->year;
        $stepPerDay = ($jenis === NoSurat::JENIS_SK && $date->month === 1) ? 10 : 5;

        $usedQuery = NoSurat::query()
            ->where('jenis', $jenis)
            ->whereDate('tanggal_surat', $tglStr);
        if ($lock) {
            $usedQuery->lockForUpdate();
        }
        $used = $usedQuery->count();

        if (in_array($jenis, [NoSurat::JENIS_SURAT_TUGAS, NoSurat::JENIS_SK], true)) {
            $holidayMap = HariLibur::mapByDate($tahun);
            $targetDay = $date->copy()->startOfDay();
            $holLabel = HariLibur::holidayLabel($targetDay, $holidayMap);

            if ($holLabel !== null) {
                return [
                    'used' => $used,
                    'remaining' => 0,
                    'is_full' => true,
                    'next_urut' => null,
                    'range_label' => null,
                    'error' => "Tanggal yang dipilih adalah {$holLabel}. " . ($jenis === NoSurat::JENIS_SK ? 'Nomor SK' : 'Nomor Surat Tugas') . ' hanya dialokasikan pada hari kerja.',
                ];
            }

            $maxOnDateQuery = NoSurat::query()
                ->where('jenis', $jenis)
                ->where('tahun', $tahun)
                ->whereDate('tanggal_surat', $tglStr);
            if ($lock) {
                $maxOnDateQuery->lockForUpdate();
            }
            $maxOnDate = $maxOnDateQuery->max('nomor_urut');

            $nextMinQuery = NoSurat::query()
                ->where('jenis', $jenis)
                ->where('tahun', $tahun)
                ->whereDate('tanggal_surat', '>', $tglStr);
            if ($lock) {
                $nextMinQuery->lockForUpdate();
            }
            $nextMinUrut = $nextMinQuery->min('nomor_urut');

            if ($maxOnDate) {
                $candidate = (int) $maxOnDate + 1;
            } else {
                $prevQuery = NoSurat::query()
                    ->where('jenis', $jenis)
                    ->where('tahun', $tahun)
                    ->whereDate('tanggal_surat', '<', $tglStr)
                    ->orderByDesc('tanggal_surat')
                    ->orderByDesc('nomor_urut');
                if ($lock) {
                    $prevQuery->lockForUpdate();
                }
                $prevRow = $prevQuery->first();

                if ($prevRow) {
                    $gapDays = $this->countWorkingDaysBetween($prevRow->tanggal_surat, $targetDay, $holidayMap);
                    $candidate = (int) $prevRow->nomor_urut + ($gapDays * $stepPerDay);
                    if ($nextMinUrut && $candidate >= (int) $nextMinUrut) {
                        $mid = (int) $prevRow->nomor_urut + 1;
                        $candidate = $mid < (int) $nextMinUrut ? $mid : $candidate;
                    }
                } else {
                    $workingDayIndex = $this->countWorkingDaysFromJanFirst($targetDay, $holidayMap);
                    $candidate = ($workingDayIndex * $stepPerDay) + 1;
                    if ($nextMinUrut && $candidate >= (int) $nextMinUrut && (int) $nextMinUrut > 1) {
                        $candidate = 1;
                    }
                }
            }

            // Pastikan tidak bentrok dengan nomor yang sudah ada di tahun yang sama
            $existingQuery = NoSurat::query()
                ->where('jenis', $jenis)
                ->where('tahun', $tahun);
            if ($lock) {
                $existingQuery->lockForUpdate();
            }
            $existingMap = $existingQuery->pluck('nomor_urut')->flip()->all();

            if (isset($existingMap[$candidate])) {
                while (isset($existingMap[$candidate])) {
                    $candidate++;
                }
            }

            return [
                'used' => $used,
                'remaining' => 999,
                'is_full' => false,
                'next_urut' => $candidate,
                'range_label' => "Jarak +{$stepPerDay}/hari kerja (tanpa kuota)",
                'error' => null,
            ];
        }

        $maxQuery = NoSurat::query()
            ->where('jenis', $jenis)
            ->where('tahun', $tahun);
        if ($lock) {
            $maxQuery->lockForUpdate();
        }
        $nextUrut = (int) $maxQuery->max('nomor_urut') + 1;

        return [
            'used' => $used,
            'remaining' => 999,
            'is_full' => false,
            'next_urut' => $nextUrut,
            'range_label' => null,
            'error' => null,
        ];
    }

    private function countWorkingDaysBetween(Carbon $fromDate, Carbon $toDate, array $holidayMap): int
    {
        $cursor = $fromDate->copy()->startOfDay()->addDay();
        $end = $toDate->copy()->startOfDay();
        $count = 0;

        while ($cursor->lte($end)) {
            if (!HariLibur::isHoliday($cursor, $holidayMap)) {
                $count++;
            }
            $cursor->addDay();
        }

        return max(1, $count);
    }

    private function countWorkingDaysFromJanFirst(Carbon $targetDay, array $holidayMap): int
    {
        $cursor = Carbon::create($targetDay->year, 1, 1)->startOfDay();
        $workingDayIndex = -1;

        while ($cursor->lte($targetDay)) {
            if (!HariLibur::isHoliday($cursor, $holidayMap)) {
                $workingDayIndex++;
            }
            $cursor->addDay();
        }

        return max(0, $workingDayIndex);
    }

    public function formatNomorLengkap(
        string $jenis,
        int $urut,
        int $tahun,
        string $instansi,
        string $kodeArsip,
        string $tipeDokumen = ''
    ): string {
        $kode = $kodeArsip !== '' ? $kodeArsip : 'KODE';

        if ($jenis === NoSurat::JENIS_SURAT_TUGAS) {
            $padded = str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
            return "B-{$padded}/{$instansi}/{$kode}/{$tahun}";
        }

        if ($jenis === NoSurat::JENIS_SK) {
            return "{$urut} Tahun {$tahun}";
        }

        if ($jenis === NoSurat::JENIS_PENGADAAN && in_array($tipeDokumen, ['SPK-MB', 'BAPP-MB', 'BAST-MB', 'BAP-MB'], true)) {
            return "{$urut}/{$tipeDokumen}/{$tahun}";
        }

        return "B-{$urut}/{$instansi}/{$kode}/{$tahun}";
    }
}
