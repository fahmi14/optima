<?php

namespace App\Http\Controllers;

use App\Models\PokItem;
use App\Models\PokVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class PokController extends Controller
{
    public function index(Request $request): View
    {
        $availableYears = PokVersion::query()
            ->select('tahun')
            ->distinct()
            ->pluck('tahun')
            ->merge([now()->year, now()->year + 1, 2027])
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();

        $tahun = (int) $request->input('tahun', $availableYears->first() ?: now()->year);

        $versions = PokVersion::query()
            ->with('uploader:id,name')
            ->where('tahun', $tahun)
            ->orderByDesc('tanggal_revisi')
            ->orderByDesc('id')
            ->get();

        $selectedVersionId = (int) $request->input('version_id', $versions->first()?->id ?? 0);
        $selectedVersion = $versions->firstWhere('id', $selectedVersionId) ?? $versions->first();

        return view('administrasi.pok.index', [
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'versions' => $versions,
            'selectedVersion' => $selectedVersion,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $versionId = (int) $request->input('version_id', 0);
        if ($versionId <= 0) {
            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }

        $query = PokItem::query()->where('pok_version_id', $versionId);

        if ($request->filled('akun')) {
            $query->where('akun_kode', $request->input('akun'));
        }
        if ($keg = trim((string) $request->input('search_kegiatan', ''))) {
            $query->where(fn ($sq) => $sq->where('kegiatan_nama', 'like', "%{$keg}%")->orWhere('kegiatan_kode', 'like', "%{$keg}%"));
        }
        if ($ro = trim((string) $request->input('search_output', ''))) {
            $query->where(fn ($sq) => $sq->where('ro_nama', 'like', "%{$ro}%")->orWhere('ro_kode', 'like', "%{$ro}%")->orWhere('kro_nama', 'like', "%{$ro}%"));
        }
        if ($komp = trim((string) $request->input('search_komponen', ''))) {
            $query->where(fn ($sq) => $sq->where('komponen_nama', 'like', "%{$komp}%")->orWhere('komponen_kode', 'like', "%{$komp}%"));
        }
        if ($uraian = trim((string) $request->input('search_uraian', ''))) {
            $query->where('uraian', 'like', "%{$uraian}%");
        }

        return DataTables::eloquent($query)
            ->filter(function ($q) use ($request) {
                $search = trim((string) $request->input('search.value', ''));
                if ($search !== '') {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('uraian', 'like', "%{$search}%")
                            ->orWhere('kegiatan_nama', 'like', "%{$search}%")
                            ->orWhere('kegiatan_kode', 'like', "%{$search}%")
                            ->orWhere('ro_nama', 'like', "%{$search}%")
                            ->orWhere('ro_kode', 'like', "%{$search}%")
                            ->orWhere('komponen_nama', 'like', "%{$search}%")
                            ->orWhere('komponen_kode', 'like', "%{$search}%")
                            ->orWhere('akun_nama', 'like', "%{$search}%")
                            ->orWhere('akun_kode', 'like', "%{$search}%");
                    });
                }
            })
            ->addColumn('program_label', fn (PokItem $i) => trim(($i->program_nama ?: '-') . ($i->program_kode ? " ({$i->program_kode})" : '')))
            ->addColumn('kegiatan_label', fn (PokItem $i) => trim(($i->kegiatan_nama ?: '-') . ($i->kegiatan_kode ? " ({$i->kegiatan_kode})" : '')))
            ->addColumn('output_label', fn (PokItem $i) => trim(($i->ro_nama ?: $i->kro_nama ?: '-') . ($i->ro_kode ? " ({$i->ro_kode})" : '')))
            ->addColumn('komponen_label', fn (PokItem $i) => trim(($i->komponen_nama ?: '-') . ($i->komponen_kode ? " ({$i->komponen_kode})" : '')))
            ->addColumn('akun_label', fn (PokItem $i) => trim(($i->akun_nama ?: '-') . ($i->akun_kode ? " ({$i->akun_kode})" : '')))
            ->addColumn('volume_label', fn (PokItem $i) => rtrim(rtrim(number_format((float) $i->volume, 2, ',', '.'), '0'), ',') . ($i->satuan ? " {$i->satuan}" : ''))
            ->addColumn('harga_fmt', fn (PokItem $i) => 'Rp ' . number_format((float) $i->harga_satuan, 0, ',', '.'))
            ->addColumn('jumlah_fmt', fn (PokItem $i) => 'Rp ' . number_format((float) $i->jumlah, 0, ',', '.'))
            ->toJson();
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'tanggal_revisi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ]);

        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        $ctx = [
            'program_kode' => null,
            'program_nama' => null,
            'kegiatan_kode' => null,
            'kegiatan_nama' => null,
            'kro_kode' => null,
            'kro_nama' => null,
            'ro_kode' => null,
            'ro_nama' => null,
            'komponen_kode' => null,
            'komponen_nama' => null,
            'subkomponen_kode' => null,
            'subkomponen_nama' => null,
            'akun_kode' => null,
            'akun_nama' => null,
            'sumber_dana' => null,
        ];

        $items = [];
        $totalPagu = 0.0;
        $urutan = 0;

        foreach ($rows as $row) {
            $kode = trim((string) ($row[0] ?? ''));
            $col3 = trim((string) ($row[3] ?? ''));
            $col4 = trim((string) ($row[4] ?? ''));
            $col6 = trim((string) ($row[6] ?? ''));
            $col7 = trim((string) ($row[7] ?? ''));
            $col9 = trim((string) ($row[9] ?? ''));
            $col11 = trim((string) ($row[11] ?? ''));

            if ($kode !== '') {
                if (preg_match('/^\d{3}\.\d{2}\.[A-Z0-9]{2}$/', $kode)) {
                    $ctx['program_kode'] = $kode;
                    $ctx['program_nama'] = $col3;
                } elseif (preg_match('/^\d{4}$/', $kode)) {
                    $ctx['kegiatan_kode'] = $kode;
                    $ctx['kegiatan_nama'] = $col3;
                } elseif (preg_match('/^\d{4}\.[A-Z]{3}$/', $kode)) {
                    $ctx['kro_kode'] = $kode;
                    $ctx['kro_nama'] = $col3;
                } elseif (preg_match('/^\d{4}\.[A-Z]{3}\.\d{3}$/', $kode)) {
                    $ctx['ro_kode'] = $kode;
                    $ctx['ro_nama'] = $col3;
                } elseif (preg_match('/^\d{3}$/', $kode)) {
                    $ctx['komponen_kode'] = $kode;
                    $ctx['komponen_nama'] = $col3;
                } elseif (preg_match('/^[A-Z]$/', $kode)) {
                    $ctx['subkomponen_kode'] = $kode;
                    $ctx['subkomponen_nama'] = $col3;
                } elseif (preg_match('/^\d{6}$/', $kode)) {
                    $ctx['akun_kode'] = $kode;
                    $ctx['akun_nama'] = $col3;
                    $ctx['sumber_dana'] = $col11 ?: null;
                }
                continue;
            }

            if (($col3 === '-' || str_starts_with($col3, '-')) && $col4 !== '') {
                $volume = 0.0;
                $satuan = null;
                if ($col6 !== '' && preg_match('/^([\d.,]+)\s*(.*)$/', $col6, $m)) {
                    $volume = $this->parsePokNumber($m[1]);
                    $satuan = trim($m[2]) ?: null;
                }
                $harga = $this->parsePokNumber($col7);
                $jumlah = $this->parsePokNumber($col9);
                $totalPagu += $jumlah;
                $urutan++;

                $items[] = [
                    'program_kode' => $ctx['program_kode'],
                    'program_nama' => $ctx['program_nama'],
                    'kegiatan_kode' => $ctx['kegiatan_kode'],
                    'kegiatan_nama' => $ctx['kegiatan_nama'],
                    'kro_kode' => $ctx['kro_kode'],
                    'kro_nama' => $ctx['kro_nama'],
                    'ro_kode' => $ctx['ro_kode'],
                    'ro_nama' => $ctx['ro_nama'],
                    'komponen_kode' => $ctx['komponen_kode'],
                    'komponen_nama' => $ctx['komponen_nama'],
                    'subkomponen_kode' => $ctx['subkomponen_kode'],
                    'subkomponen_nama' => $ctx['subkomponen_nama'],
                    'akun_kode' => $ctx['akun_kode'],
                    'akun_nama' => $ctx['akun_nama'],
                    'uraian' => $col4,
                    'volume' => $volume,
                    'satuan' => $satuan,
                    'harga_satuan' => $harga,
                    'jumlah' => $jumlah,
                    'sumber_dana' => $ctx['sumber_dana'],
                    'urutan' => $urutan,
                ];
            }
        }

        if (empty($items)) {
            return back()->with('error', 'Tidak ada baris rincian POK yang berhasil dibaca dari file Excel tersebut.');
        }

        $version = DB::transaction(function () use ($data, $file, $items, $totalPagu) {
            $version = PokVersion::create([
                'tahun' => (int) $data['tahun'],
                'tanggal_revisi' => $data['tanggal_revisi'],
                'keterangan' => $data['keterangan'] ?: ('Revisi Tanggal ' . date('d/m/Y', strtotime($data['tanggal_revisi']))),
                'nama_file' => $file->getClientOriginalName(),
                'total_pagu' => $totalPagu,
                'total_items' => count($items),
                'uploaded_by' => Auth::id(),
            ]);

            $now = now();
            foreach (array_chunk($items, 200) as $chunk) {
                $rowsToInsert = array_map(function ($item) use ($version, $now) {
                    $item['pok_version_id'] = $version->id;
                    $item['created_at'] = $now;
                    $item['updated_at'] = $now;
                    return $item;
                }, $chunk);
                PokItem::insert($rowsToInsert);
            }

            return $version;
        });

        return redirect()
            ->route('administrasi.pok.index', ['tahun' => $version->tahun, 'version_id' => $version->id])
            ->with('success', "Berhasil mengimport {$version->total_items} rincian POK Tahun {$version->tahun} sebagai versi tanggal " . $version->tanggal_revisi->format('d M Y') . '.');
    }

    public function searchItems(Request $request): JsonResponse
    {
        $availableYears = PokVersion::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->values()
            ->all();

        $tahun = (int) $request->input('tahun', !empty($availableYears) ? $availableYears[0] : now()->year);
        $q = trim((string) $request->input('q', ''));
        $category = $request->input('category', 'all'); // 'honor' | 'translok' | 'all'
        $versionId = (int) $request->input('version_id', 0);

        $versions = PokVersion::where('tahun', $tahun)
            ->orderByDesc('tanggal_revisi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PokVersion $v) => [
                'id' => $v->id,
                'tahun' => $v->tahun,
                'tanggal_revisi' => $v->tanggal_revisi->format('d M Y'),
                'keterangan' => $v->keterangan,
            ])
            ->values()
            ->all();

        if ($versionId <= 0 || !collect($versions)->contains('id', $versionId)) {
            $versionId = $versions[0]['id'] ?? 0;
        }

        if ($versionId <= 0) {
            return response()->json([
                'ok' => true,
                'available_years' => $availableYears,
                'tahun' => $tahun,
                'versions' => $versions,
                'selected_version_id' => null,
                'version' => null,
                'items' => [],
            ]);
        }

        $version = collect($versions)->firstWhere('id', $versionId);
        $query = PokItem::where('pok_version_id', $versionId);

        if ($category === 'translok') {
            $query->whereRaw("UPPER(REPLACE(REPLACE(TRIM(COALESCE(satuan, '')), ' ', ''), '-', '')) = 'OK'");
        } elseif ($category === 'honor') {
            $query->whereRaw("UPPER(REPLACE(REPLACE(TRIM(COALESCE(satuan, '')), ' ', ''), '-', '')) != 'OK'");
        }

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('uraian', 'like', "%{$q}%")
                    ->orWhere('kegiatan_nama', 'like', "%{$q}%")
                    ->orWhere('ro_nama', 'like', "%{$q}%")
                    ->orWhere('komponen_nama', 'like', "%{$q}%")
                    ->orWhere('akun_kode', 'like', "%{$q}%")
                    ->orWhere('akun_nama', 'like', "%{$q}%");
            });
        }

        $items = $query->orderBy('urutan')->limit(40)->get()->map(fn (PokItem $i) => [
            'id' => $i->id,
            'program' => trim(($i->program_nama ?: '-') . ($i->program_kode ? " ({$i->program_kode})" : '')),
            'kegiatan' => trim(($i->kegiatan_nama ?: '-') . ($i->kegiatan_kode ? " ({$i->kegiatan_kode})" : '')),
            'kegiatan_kode' => $i->kegiatan_kode ?: '-',
            'kegiatan_nama' => $i->kegiatan_nama ?: '-',
            'kro_kode' => $i->kro_kode ?: '-',
            'kro_nama' => $i->kro_nama ?: '-',
            'ro_kode' => $i->ro_kode ?: '-',
            'ro_nama' => $i->ro_nama ?: '-',
            'output' => trim(($i->ro_nama ?: $i->kro_nama ?: '-') . ($i->ro_kode ? " ({$i->ro_kode})" : '')),
            'komponen_kode' => $i->komponen_kode ?: '-',
            'komponen_nama' => $i->komponen_nama ?: '-',
            'komponen' => trim(($i->komponen_nama ?: '-') . ($i->komponen_kode ? " ({$i->komponen_kode})" : '')),
            'akun' => trim(($i->akun_nama ?: '-') . ($i->akun_kode ? " ({$i->akun_kode})" : '')),
            'akun_kode' => $i->akun_kode ?: '-',
            'akun_nama' => $i->akun_nama ?: '-',
            'uraian' => $i->uraian,
            'volume' => (float) $i->volume,
            'satuan' => $i->satuan,
            'harga_satuan' => (float) $i->harga_satuan,
            'jumlah' => (float) $i->jumlah,
        ]);

        return response()->json([
            'ok' => true,
            'available_years' => $availableYears,
            'tahun' => $tahun,
            'versions' => $versions,
            'selected_version_id' => $versionId,
            'version' => $version,
            'items' => $items,
        ]);
    }

    public function destroyVersion(PokVersion $pokVersion): RedirectResponse
    {
        $tahun = (int) $pokVersion->tahun;
        $label = $pokVersion->tanggal_revisi->format('d M Y')
            . ($pokVersion->keterangan ? " ({$pokVersion->keterangan})" : '');

        DB::transaction(function () use ($pokVersion) {
            $deletedItemIds = $pokVersion->items()->pluck('id')->map(fn ($id) => (int) $id)->all();

            if (!empty($deletedItemIds)) {
                \App\Models\SubKegiatan::whereIn('pok_item_id', $deletedItemIds)->update(['pok_item_id' => null]);
                \App\Models\SubKegiatan::whereIn('pok_transport_item_id', $deletedItemIds)->update(['pok_transport_item_id' => null]);

                $periodes = \App\Models\PeriodeKegiatan::query()
                    ->whereIn('pok_item_id', $deletedItemIds)
                    ->orWhereIn('pok_transport_item_id', $deletedItemIds)
                    ->orWhereNotNull('honor_pok_item_ids')
                    ->orWhereNotNull('translok_pok_item_ids')
                    ->get();

                $deletedSet = array_flip($deletedItemIds);
                foreach ($periodes as $per) {
                    $honorIds = array_values(array_filter(
                        array_map('intval', (array) ($per->honor_pok_item_ids ?? [])),
                        fn ($id) => !isset($deletedSet[$id])
                    ));
                    $translokIds = array_values(array_filter(
                        array_map('intval', (array) ($per->translok_pok_item_ids ?? [])),
                        fn ($id) => !isset($deletedSet[$id])
                    ));
                    $newPokId = ($per->pok_item_id && !isset($deletedSet[(int) $per->pok_item_id]))
                        ? $per->pok_item_id
                        : ($honorIds[0] ?? null);
                    $newTransId = ($per->pok_transport_item_id && !isset($deletedSet[(int) $per->pok_transport_item_id]))
                        ? $per->pok_transport_item_id
                        : ($translokIds[0] ?? null);

                    $per->update([
                        'pok_item_id' => $newPokId,
                        'pok_transport_item_id' => $newTransId,
                        'honor_pok_item_ids' => $honorIds,
                        'translok_pok_item_ids' => $translokIds,
                    ]);
                }
            }

            $pokVersion->items()->delete();
            $pokVersion->delete();
        });

        return redirect()
            ->route('administrasi.pok.index', ['tahun' => $tahun])
            ->with('success', "POK versi {$label} berhasil dihapus.");
    }

    private function parsePokNumber(string $raw): float
    {
        $clean = preg_replace('/[^\d.]/', '', str_replace(',', '', $raw)) ?? '';
        return $clean !== '' ? (float) $clean : 0.0;
    }
}
