<?php

namespace App\Http\Controllers;

use App\Models\AlokasiTransport;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\LaporanPerjadin;
use App\Models\LaporanPerjadinFoto;
use App\Models\LaporanPerjadinItem;
use App\Models\Penugasan;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PerjadinController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $tanggal = $request->input('tanggal', today()->format('Y-m-d'));

        $allKecamatans = Kecamatan::orderBy('nama')->get()->keyBy('id');
        $allDesas = Desa::orderBy('desa')->get(['id', 'id_kec', 'desa']);

        $penugasans = Penugasan::with([
            'subKegiatan.periodeKegiatan.masterKegiatan',
            'kecamatan',
            'alokasiTransports',
        ])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get()
            ->map(function (Penugasan $p) use ($allKecamatans, $allDesas) {
                $alloc = self::extractAllocatedWilayah($p, $allKecamatans, $allDesas);
                $p->setAttribute('allocated_kecamatans', $alloc['kecamatans']);
                $p->setAttribute('allocated_desas', $alloc['desas']);
                $p->setAttribute('allocated_desas_by_kecamatan', $alloc['desas_by_kecamatan']);
                return $p;
            });

        $riwayatPerjadin = LaporanPerjadin::with(['items', 'fotos'])
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $existingPerjadinOnDate = $riwayatPerjadin->first(
            fn (LaporanPerjadin $lp) => $lp->tanggal?->format('Y-m-d') === $tanggal
        );

        return view('perjadin.index', compact(
            'tanggal',
            'penugasans',
            'riwayatPerjadin',
            'existingPerjadinOnDate'
        ));
    }

    public static function extractAllocatedWilayah(Penugasan $p, $allKecamatans, $allDesas): array
    {
        $kecIds = [];
        $kecNames = [];
        $desasByKec = [];

        if ($p->kecamatan_id && $allKecamatans->has($p->kecamatan_id)) {
            $kObj = $allKecamatans->get($p->kecamatan_id);
            $kecIds[] = $p->kecamatan_id;
            $kecNames[] = $kObj->nama;
        }

        if (is_array($p->rute_transport)) {
            foreach ($p->rute_transport as $rkId) {
                $rkId = (int) $rkId;
                if ($rkId > 0 && $allKecamatans->has($rkId)) {
                    $kecIds[] = $rkId;
                    $kecNames[] = $allKecamatans->get($rkId)->nama;
                }
            }
        }

        $desaNames = [];
        $wilayahList = is_array($p->wilayah_tugas) ? $p->wilayah_tugas : [];
        foreach ($wilayahList as $wStr) {
            $wStr = trim((string) $wStr);
            if ($wStr === '') {
                continue;
            }
            $rowKecName = null;
            if (preg_match('/Kec\.?\s*([^,)]+)/i', $wStr, $m)) {
                $kName = trim($m[1]);
                $matchedKec = $allKecamatans->first(fn ($k) => mb_strtolower($k->nama) === mb_strtolower($kName));
                if ($matchedKec) {
                    $kecIds[] = $matchedKec->id;
                    $kecNames[] = $matchedKec->nama;
                    $rowKecName = $matchedKec->nama;
                }
            }
            $rowDesaName = null;
            if (preg_match('/Desa\s+([^,)]+)/i', $wStr, $dm)) {
                $rowDesaName = trim($dm[1]);
            } elseif ($p->level_wilayah === 'desa' && preg_match('/^([^\(]+)/', $wStr, $dm2)) {
                $rowDesaName = trim($dm2[1]);
            }

            if ($rowDesaName) {
                $desaNames[] = $rowDesaName;
                $targetKec = $rowKecName ?: ($kecNames[0] ?? null);
                if ($targetKec) {
                    $desasByKec[$targetKec][] = $rowDesaName;
                }
            }
        }

        $kecIds = array_values(array_unique($kecIds));
        $kecNames = array_values(array_unique($kecNames));
        $desaNames = array_values(array_unique($desaNames));

        foreach ($kecIds as $kId) {
            $kName = $allKecamatans->get($kId)?->nama;
            if (!$kName) {
                continue;
            }
            if (!isset($desasByKec[$kName])) {
                $desasByKec[$kName] = [];
            } else {
                $desasByKec[$kName] = array_values(array_unique($desasByKec[$kName]));
            }
        }

        return [
            'kecamatans' => $kecNames,
            'desas' => $desaNames,
            'desas_by_kecamatan' => $desasByKec,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'anggaran_membiayai' => ['nullable', 'string', 'max:50'],
            'anggaran_diperiksa' => ['nullable', 'string', 'max:50'],
            'no_surat_tugas' => ['nullable', 'string', 'max:120'],
            'tgl_surat_tugas' => ['nullable', 'date'],
            'waktu_berangkat' => ['nullable', 'string', 'max:30'],
            'waktu_pulang' => ['nullable', 'string', 'max:30'],
            'pejabat_dikunjungi' => ['nullable', 'string', 'max:1000'],
            'ringkasan_hasil' => ['nullable', 'string'],
            'status' => ['required', 'in:Draft,Berjalan,Selesai'],
            'selected_penugasan_ids' => ['required', 'array', 'min:1'],
            'selected_penugasan_ids.*' => ['integer', 'exists:penugasans,id'],
            'items' => ['required', 'array'],
            'items.*.kecamatan_tujuan' => ['nullable', 'string', 'max:150'],
            'items.*.desa_tujuan' => ['nullable', 'string', 'max:150'],
            'items.*.pejabat_ditemui' => ['nullable', 'string', 'max:255'],
            'items.*.rincian_kegiatan' => ['nullable', 'string'],
            'items.*.waktu_mulai' => ['nullable', 'string', 'max:30'],
            'items.*.waktu_selesai' => ['nullable', 'string', 'max:30'],
            'items.*.status' => ['nullable', 'in:Belum Mulai,Berjalan,Selesai'],
            'items.*.fotos' => ['nullable', 'array'],
            'items.*.fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'fotos' => ['nullable', 'array'],
            'fotos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'selected_penugasan_ids.required' => 'Centang minimal 1 kegiatan lapangan.',
        ]);

        $existingOnDate = LaporanPerjadin::where('user_id', $user->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();
        if ($existingOnDate) {
            return redirect()->route('perjadin.edit', $existingOnDate)
                ->with('error', 'Tanggal ' . \Carbon\Carbon::parse($data['tanggal'])->format('d M Y') . ' sudah memiliki Laporan Perjalanan Dinas. Dalam 1 hari hanya diperbolehkan 1 entri; silakan edit laporan yang sudah ada.');
        }

        $uploadedFotos = $request->file('fotos', []);
        $perItemFotosCount = 0;
        foreach ($data['selected_penugasan_ids'] as $pid) {
            $perItemFotosCount += count($request->file("items.{$pid}.fotos", []));
        }
        $totalFotosCount = count($uploadedFotos) + $perItemFotosCount;

        if ($data['status'] === 'Selesai' && $totalFotosCount < 2) {
            return back()->withInput()->with('error', 'Untuk menyelesaikan Laporan Perjalanan Dinas, wajib mengunggah minimal 2 foto bukti kegiatan.');
        }

        DB::transaction(function () use ($request, $data, $uploadedFotos, $user) {
            $tgl = $data['tanggal'];

            $firstPid = $data['selected_penugasan_ids'][0] ?? null;
            $firstPenugasan = $firstPid ? Penugasan::with('subKegiatan')->find($firstPid) : null;
            $noSurat = !empty($data['no_surat_tugas'])
                ? $data['no_surat_tugas']
                : ($firstPenugasan?->subKegiatan?->no_surat_tugas ?: null);

            $perjadin = LaporanPerjadin::create([
                'user_id' => $user->id,
                'tanggal' => $tgl,
                'anggaran_membiayai' => $data['anggaran_membiayai'] ?? '054',
                'anggaran_diperiksa' => $data['anggaran_diperiksa'] ?? '054',
                'no_surat_tugas' => $noSurat,
                'tgl_surat_tugas' => $data['tgl_surat_tugas'] ?? null,
                'waktu_berangkat' => !empty($data['waktu_berangkat']) ? "{$tgl} {$data['waktu_berangkat']}" : null,
                'waktu_pulang' => !empty($data['waktu_pulang']) ? "{$tgl} {$data['waktu_pulang']}" : null,
                'pejabat_dikunjungi' => $data['pejabat_dikunjungi'] ?? null,
                'ringkasan_hasil' => $data['ringkasan_hasil'] ?? null,
                'status' => $data['status'],
                'pdf_token' => Str::random(32),
            ]);

            $uploadDir = public_path('uploads/bukti');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            foreach ($data['selected_penugasan_ids'] as $pid) {
                $p = Penugasan::with('subKegiatan.periodeKegiatan.masterKegiatan')->where('id', $pid)->where('user_id', $user->id)->first();
                if (!$p) {
                    continue;
                }
                $itemData = $data['items'][$pid] ?? [];

                $alokasi = AlokasiTransport::where('penugasan_id', $p->id)
                    ->whereDate('tgl_tugas', $tgl)
                    ->first();

                $itemModel = LaporanPerjadinItem::create([
                    'laporan_perjadin_id' => $perjadin->id,
                    'penugasan_id' => $p->id,
                    'alokasi_transport_id' => $alokasi?->id,
                    'nama_kegiatan' => ($p->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') . ' - ' . ($p->subKegiatan?->nama ?? 'Kegiatan Lapangan'),
                    'kecamatan_tujuan' => $itemData['kecamatan_tujuan'] ?? $p->kecamatan?->nama,
                    'desa_tujuan' => $itemData['desa_tujuan'] ?? null,
                    'pejabat_ditemui' => $itemData['pejabat_ditemui'] ?? null,
                    'rincian_kegiatan' => $itemData['rincian_kegiatan'] ?? null,
                    'status' => $itemData['status'] ?? ($data['status'] === 'Selesai' ? 'Selesai' : 'Berjalan'),
                    'waktu_mulai' => !empty($itemData['waktu_mulai']) ? "{$tgl} {$itemData['waktu_mulai']}" : null,
                    'waktu_selesai' => !empty($itemData['waktu_selesai']) ? "{$tgl} {$itemData['waktu_selesai']}" : null,
                ]);

                $itemFotos = $request->file("items.{$pid}.fotos", []);
                foreach ($itemFotos as $foto) {
                    $filename = 'perjadin_' . $perjadin->id . '_item' . $itemModel->id . '_' . time() . '_' . Str::random(5) . '.' . $foto->getClientOriginalExtension();
                    $foto->move($uploadDir, $filename);

                    LaporanPerjadinFoto::create([
                        'laporan_perjadin_id' => $perjadin->id,
                        'laporan_perjadin_item_id' => $itemModel->id,
                        'file_path' => 'uploads/bukti/' . $filename,
                        'taken_at' => now(),
                        'caption' => $itemModel->nama_kegiatan . ($itemModel->desa_tujuan ? " (Desa {$itemModel->desa_tujuan})" : ''),
                    ]);
                }
            }

            if (!empty($uploadedFotos)) {
                foreach ($uploadedFotos as $foto) {
                    $filename = 'perjadin_' . $perjadin->id . '_' . time() . '_' . Str::random(6) . '.' . $foto->getClientOriginalExtension();
                    $foto->move($uploadDir, $filename);

                    LaporanPerjadinFoto::create([
                        'laporan_perjadin_id' => $perjadin->id,
                        'file_path' => 'uploads/bukti/' . $filename,
                        'taken_at' => now(),
                    ]);
                }
            }
        });

        return redirect()->route('perjadin.index', ['tanggal' => $data['tanggal']])
            ->with('success', 'Laporan Perjalanan Dinas berhasil disimpan.');
    }

    public function edit(LaporanPerjadin $perjadin): View
    {
        if ($perjadin->user_id !== auth()->id()) {
            abort(403);
        }

        $perjadin->load(['items', 'fotos']);
        $allKecamatans = Kecamatan::orderBy('nama')->get()->keyBy('id');
        $allDesas = Desa::orderBy('desa')->get(['id', 'id_kec', 'desa']);

        $penugasansById = Penugasan::where('user_id', auth()->id())
            ->whereIn('id', $perjadin->items->pluck('penugasan_id')->filter()->all())
            ->get()
            ->mapWithKeys(function (Penugasan $p) use ($allKecamatans, $allDesas) {
                $alloc = self::extractAllocatedWilayah($p, $allKecamatans, $allDesas);
                return [$p->id => $alloc];
            });

        return view('perjadin.edit', compact('perjadin', 'penugasansById'));
    }

    public function update(Request $request, LaporanPerjadin $perjadin): RedirectResponse
    {
        if ($perjadin->user_id !== auth()->id()) {
            abort(403);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'waktu_berangkat' => ['nullable', 'string', 'max:20'],
            'waktu_pulang' => ['nullable', 'string', 'max:20'],
            'anggaran_membiayai' => ['nullable', 'string', 'max:100'],
            'no_surat_tugas' => ['nullable', 'string', 'max:120'],
            'tgl_surat_tugas' => ['nullable', 'date'],
            'status' => ['required', 'in:Berjalan,Selesai'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kecamatan_tujuan' => ['nullable', 'string', 'max:100'],
            'items.*.desa_tujuan' => ['nullable', 'string', 'max:100'],
            'items.*.pejabat_ditemui' => ['nullable', 'string', 'max:255'],
            'items.*.rincian_kegiatan' => ['nullable', 'string', 'max:3000'],
            'items.*.waktu_mulai' => ['nullable', 'string', 'max:20'],
            'items.*.waktu_selesai' => ['nullable', 'string', 'max:20'],
            'items.*.status' => ['required', 'in:Berjalan,Selesai'],
            'hapus_foto_ids' => ['nullable', 'array'],
            'hapus_foto_ids.*' => ['integer'],
            'fotos_baru' => ['nullable', 'array'],
            'fotos_baru.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $perjadin->load(['items', 'fotos']);
        $hapusIds = array_map('intval', $data['hapus_foto_ids'] ?? []);
        $remainingCount = $perjadin->fotos->whereNotIn('id', $hapusIds)->count();
        $newFiles = $request->file('fotos_baru', []);
        if ($data['status'] === 'Selesai' && ($remainingCount + count($newFiles)) < 2) {
            return back()->withInput()->with('error', 'Status Selesai wajib memiliki minimal 2 foto bukti.');
        }

        DB::transaction(function () use ($perjadin, $data, $hapusIds, $newFiles) {
            $waktuBerangkat = !empty($data['waktu_berangkat']) ? $data['tanggal'] . ' ' . $data['waktu_berangkat'] : null;
            $waktuPulang = !empty($data['waktu_pulang']) ? $data['tanggal'] . ' ' . $data['waktu_pulang'] : null;

            $perjadin->update([
                'tanggal' => $data['tanggal'],
                'anggaran_membiayai' => $data['anggaran_membiayai'] ?: '054',
                'anggaran_diperiksa' => $data['anggaran_membiayai'] ?: '054',
                'no_surat_tugas' => $data['no_surat_tugas'] ?: null,
                'tgl_surat_tugas' => $data['tgl_surat_tugas'] ?: null,
                'waktu_berangkat' => $waktuBerangkat,
                'waktu_pulang' => $waktuPulang,
                'status' => $data['status'],
            ]);

            foreach ($perjadin->items as $item) {
                $row = $data['items'][$item->id] ?? null;
                if (!$row) {
                    continue;
                }
                $item->update([
                    'kecamatan_tujuan' => $row['kecamatan_tujuan'] ?? $item->kecamatan_tujuan,
                    'desa_tujuan' => $row['desa_tujuan'] ?? $item->desa_tujuan,
                    'pejabat_ditemui' => $row['pejabat_ditemui'] ?? null,
                    'rincian_kegiatan' => $row['rincian_kegiatan'] ?? null,
                    'waktu_mulai' => !empty($row['waktu_mulai']) ? $data['tanggal'] . ' ' . $row['waktu_mulai'] : null,
                    'waktu_selesai' => !empty($row['waktu_selesai']) ? $data['tanggal'] . ' ' . $row['waktu_selesai'] : null,
                    'status' => $row['status'] ?? $item->status,
                ]);
            }

            if (!empty($hapusIds)) {
                $toDelete = $perjadin->fotos()->whereIn('id', $hapusIds)->get();
                foreach ($toDelete as $foto) {
                    $fullPath = public_path($foto->file_path);
                    if (is_file($fullPath)) {
                        @unlink($fullPath);
                    }
                    $foto->delete();
                }
            }

            if (!empty($newFiles)) {
                $uploadDir = public_path('uploads/bukti/perjadin');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $firstItem = $perjadin->items->first();
                foreach ($newFiles as $idx => $file) {
                    $ext = $file->getClientOriginalExtension() ?: 'jpg';
                    $filename = 'perjadin_' . auth()->id() . '_' . time() . '_' . $idx . '_' . Str::random(5) . '.' . $ext;
                    $file->move($uploadDir, $filename);
                    LaporanPerjadinFoto::create([
                        'laporan_perjadin_id' => $perjadin->id,
                        'laporan_perjadin_item_id' => $firstItem?->id,
                        'file_path' => 'uploads/bukti/perjadin/' . $filename,
                        'caption' => $firstItem?->nama_kegiatan,
                        'taken_at' => now(),
                    ]);
                }
            }
        });

        if ($request->input('from') === 'kegiatan-saya') {
            return redirect()->route('kegiatan-saya.index')
                ->with('success', 'Laporan kunjungan berhasil diperbarui.');
        }

        return redirect()->route('perjadin.index', ['tanggal' => $data['tanggal']])
            ->with('success', 'Laporan Perjalanan Dinas berhasil diperbarui.');
    }

    public function destroy(Request $request, LaporanPerjadin $perjadin): RedirectResponse
    {
        if ($perjadin->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            abort(403);
        }

        $perjadin->load('fotos');
        DB::transaction(function () use ($perjadin) {
            foreach ($perjadin->fotos as $foto) {
                $fullPath = public_path($foto->file_path);
                if (is_file($fullPath)) {
                    @unlink($fullPath);
                }
            }
            $perjadin->fotos()->delete();
            $perjadin->items()->delete();
            $perjadin->delete();
        });

        if ($request->input('redirect_to') === 'kegiatan-saya' || str_contains((string) url()->previous(), 'kegiatan-saya')) {
            return redirect()->route('kegiatan-saya.index')
                ->with('success', 'Laporan kunjungan berhasil dihapus.');
        }

        return redirect()->route('perjadin.index')
            ->with('success', 'Laporan Perjalanan Dinas berhasil dihapus.');
    }

    private function meetsReportRequirements(LaporanPerjadin $perjadin): bool
    {
        if (!$perjadin->waktu_berangkat || !$perjadin->waktu_pulang) {
            return false;
        }
        $minutes = $perjadin->waktu_berangkat->diffInMinutes($perjadin->waktu_pulang, false);
        $fotoCount = $perjadin->relationLoaded('fotos')
            ? $perjadin->fotos->count()
            : $perjadin->fotos()->count();

        return $minutes >= 300 && $fotoCount >= 2;
    }

    public function exportWord(LaporanPerjadin $perjadin)
    {
        if ($perjadin->user_id !== auth()->id() && !auth()->user()->hasAnyRole(['admin', 'katim', 'keuangan', 'pimpinan'])) {
            abort(403);
        }

        if (!$this->meetsReportRequirements($perjadin)) {
            abort(403, 'Laporan belum memenuhi syarat (minimal durasi 5 jam dan 2 foto bukti).');
        }

        Carbon::setLocale('id');
        $perjadin->load(['user', 'items', 'fotos.item']);

        $safeName = preg_replace('/[^A-Za-z0-9_\- ]/', '', $perjadin->user?->name ?? 'Petugas');
        $tglStr = $perjadin->tanggal?->format('Y-m-d') ?? date('Y-m-d');
        $filename = "{$safeName} {$tglStr} Laporan_Perjadin.doc";

        $rowsHtml = '';
        foreach ($perjadin->items as $idx => $it) {
            $lokasi = trim(($it->desa_tujuan ? 'Desa ' . $it->desa_tujuan . ', ' : '') . ($it->kecamatan_tujuan ? 'Kec. ' . $it->kecamatan_tujuan : '-'));
            $rowsHtml .= '<tr>'
                . '<td style="text-align:center;">' . ($idx + 1) . '</td>'
                . '<td>' . e($it->nama_kegiatan ?: '-') . '</td>'
                . '<td>' . e($lokasi) . '</td>'
                . '<td>' . e($it->pejabat_ditemui ?: '-') . '</td>'
                . '<td>' . e($it->rincian_kegiatan ?: '-') . '</td>'
                . '<td style="text-align:center;">' . e($it->status ?: '-') . '</td>'
                . '</tr>';
        }

        $fotosHtml = '';
        if ($perjadin->fotos->isNotEmpty()) {
            $fotosHtml .= '<h4 style="margin-top:18px;">Dokumentasi Foto Lapangan</h4><table style="width:100%; border-collapse:collapse;" border="1" cellpadding="6">';
            foreach ($perjadin->fotos->chunk(2) as $pair) {
                $fotosHtml .= '<tr>';
                foreach ($pair as $foto) {
                    $absPath = public_path($foto->file_path);
                    $imgTag = '';
                    if (is_file($absPath)) {
                        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION) ?: 'jpeg');
                        if ($ext === 'jpg') {
                            $ext = 'jpeg';
                        }
                        $b64 = base64_encode((string) file_get_contents($absPath));
                        $imgTag = '<img src="data:image/' . $ext . ';base64,' . $b64 . '" width="225" style="height:auto;" />';
                    }
                    $responden = $foto->item?->pejabat_ditemui ?: ($perjadin->pejabat_dikunjungi ?: '-');
                    $fotosHtml .= '<td style="width:50%; text-align:center; vertical-align:top;">'
                        . $imgTag
                        . '<div style="margin-top:6px; font-size:10pt;"><strong>Responden / Pejabat Ditemui: ' . e($responden) . '</strong></div>'
                        . ($foto->caption ? '<div style="font-size:9pt; color:#475569;">' . e($foto->caption) . '</div>' : '')
                        . '</td>';
                }
                if ($pair->count() === 1) {
                    $fotosHtml .= '<td style="width:50%;"></td>';
                }
                $fotosHtml .= '</tr>';
            }
            $fotosHtml .= '</table>';
        }

        $html = '<!DOCTYPE html><html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
            . '<head><meta charset="utf-8"><title>Laporan Perjalanan Dinas</title>'
            . '<style>body{font-family:Calibri,Arial,sans-serif;font-size:11pt;} table{border-collapse:collapse;width:100%;} th,td{border:1px solid #cbd5e1;padding:6px;vertical-align:top;font-size:10pt;} th{background:#f1f5f9;}</style>'
            . '</head><body>'
            . '<h3 style="text-align:center;margin-bottom:2px;">LAPORAN PERJALANAN DINAS / KUNJUNGAN LAPANGAN</h3>'
            . '<p style="text-align:center;margin-top:0;color:#64748b;">BPS Kabupaten Wonosobo</p>'
            . '<table style="margin-bottom:14px;">'
            . '<tr><td style="width:28%;font-weight:bold;">Nama Petugas</td><td>' . e($perjadin->user?->name ?? '-') . '</td></tr>'
            . '<tr><td style="font-weight:bold;">Tanggal Kunjungan</td><td>' . e($perjadin->tanggal?->locale('id')->translatedFormat('l, d F Y') ?? '-') . '</td></tr>'
            . '<tr><td style="font-weight:bold;">Waktu Berangkat</td><td>' . e($perjadin->waktu_berangkat?->format('H:i') ?? '-') . '</td></tr>'
            . '<tr><td style="font-weight:bold;">Waktu Pulang</td><td>' . e($perjadin->waktu_pulang?->format('H:i') ?? '-') . '</td></tr>'
            . '<tr><td style="font-weight:bold;">Status</td><td>' . e($perjadin->status ?: 'Draft') . '</td></tr>'
            . '</table>'
            . '<h4>Rincian Kegiatan Lapangan</h4>'
            . '<table><thead><tr><th>No</th><th>Kegiatan</th><th>Lokasi</th><th>Pejabat / Responden</th><th>Temuan / Rincian</th><th>Status</th></tr></thead><tbody>'
            . $rowsHtml
            . '</tbody></table>'
            . $fotosHtml
            . '</body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function downloadPdf(LaporanPerjadin $perjadin): Response
    {
        if ($perjadin->user_id !== auth()->id() && !auth()->user()->hasAnyRole(['admin', 'katim', 'keuangan', 'pimpinan'])) {
            abort(403);
        }

        if (!$this->meetsReportRequirements($perjadin)) {
            abort(403, 'Laporan belum memenuhi syarat (minimal durasi 5 jam dan 2 foto bukti).');
        }

        return $this->renderPdfResponse($perjadin);
    }

    public function publicPdf(string $token): Response
    {
        $perjadin = LaporanPerjadin::where('pdf_token', $token)->firstOrFail();

        if (!$this->meetsReportRequirements($perjadin)) {
            abort(403, 'Laporan belum memenuhi syarat (minimal durasi 5 jam dan 2 foto bukti).');
        }

        return $this->renderPdfResponse($perjadin);
    }

    private function renderPdfResponse(LaporanPerjadin $perjadin): Response
    {
        Carbon::setLocale('id');
        $perjadin->load(['user', 'items', 'fotos']);

        $html = view('perjadin.pdf', compact('perjadin'))->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $safeName = preg_replace('/[^A-Za-z0-9_\- ]/', '', $perjadin->user?->name ?? 'Petugas');
        $tglStr = $perjadin->tanggal->format('Y-m-d');
        $filename = "{$safeName} {$tglStr} Laporan_Perjadin.pdf";

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
