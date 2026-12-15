<?php

namespace App\Http\Controllers;

use App\Models\LaporanPerjadin;
use App\Models\LaporanPerjadinItem;
use App\Models\Penugasan;
use App\Models\RencanaHarian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlanningController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $tanggal = $request->input('tanggal', today()->format('Y-m-d'));
        $bulan = $request->input('bulan', Carbon::parse($tanggal)->format('Y-m'));

        $penugasans = Penugasan::with([
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'kecamatan',
        ])
            ->where('user_id', $user->id)
            ->orderByRaw("CASE status WHEN 'Selesai' THEN 2 ELSE 1 END")
            ->orderBy('deadline_tugas')
            ->get();

        $existingToday = RencanaHarian::where('user_id', $user->id)
            ->whereDate('tanggal', $tanggal)
            ->get()
            ->keyBy('penugasan_id');

        $parts = explode('-', $bulan);
        $year = (int) ($parts[0] ?? now()->year);
        $month = (int) ($parts[1] ?? now()->month);

        $mergedKipapp = $this->buildMergedKipappRows($user, $year, $month, $bulan);

        return view('planning.index', compact(
            'tanggal',
            'bulan',
            'penugasans',
            'existingToday',
            'mergedKipapp'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'selected_ids' => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['integer', 'exists:penugasans,id'],
            'items' => ['required', 'array'],
            'items.*.status' => ['required', 'in:Direncanakan,Berjalan,Selesai'],
            'items.*.progres_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'items.*.capaian' => ['nullable', 'string', 'max:2000'],
            'items.*.file_bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx', 'max:10240'],
        ], [
            'selected_ids.required' => 'Centang minimal satu kegiatan yang akan direncanakan.',
            'selected_ids.min' => 'Centang minimal satu kegiatan yang akan direncanakan.',
        ]);

        // Validasi 1 hari hanya boleh edit entri yang sudah ada jika tanggal sudah pernah dientri
        $existingOnDateIds = RencanaHarian::where('user_id', $user->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->pluck('penugasan_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (!empty($existingOnDateIds)) {
            foreach ($data['selected_ids'] as $pid) {
                if (!in_array((int) $pid, $existingOnDateIds, true)) {
                    return back()->withInput()->with('error', 'Tanggal ' . \Carbon\Carbon::parse($data['tanggal'])->format('d M Y') . ' sudah memiliki entri Planning. Anda hanya dapat mengedit kegiatan yang sudah dientri pada tanggal tersebut.');
                }
            }
        }

        // Validasi wajib bukti jika status Selesai
        foreach ($data['selected_ids'] as $penugasanId) {
            $item = $data['items'][$penugasanId] ?? null;
            if (!$item) {
                continue;
            }
            $existing = RencanaHarian::where('user_id', $user->id)
                ->where('penugasan_id', $penugasanId)
                ->whereDate('tanggal', $data['tanggal'])
                ->first();

            $hasUploaded = $request->hasFile("items.{$penugasanId}.file_bukti");
            if ($item['status'] === 'Selesai' && !$hasUploaded && !$existing?->file_bukti) {
                $p = Penugasan::with('subKegiatan')->find($penugasanId);
                $nama = $p?->subKegiatan?->nama ?? "Tugas #{$penugasanId}";
                return back()->withInput()->with('error', "Kegiatan '{$nama}' berstatus Selesai sehingga wajib mengunggah bukti (gambar atau file).");
            }
        }

        DB::transaction(function () use ($request, $data, $user) {
            $uploadDir = public_path('uploads/bukti');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            foreach ($data['selected_ids'] as $penugasanId) {
                $penugasan = Penugasan::where('id', $penugasanId)->where('user_id', $user->id)->first();
                if (!$penugasan) {
                    continue;
                }

                $item = $data['items'][$penugasanId] ?? [];
                $status = $item['status'] ?? 'Direncanakan';
                $progres = $status === 'Selesai' ? 100 : (int) ($item['progres_persen'] ?? 0);

                $existing = RencanaHarian::where('user_id', $user->id)
                    ->where('penugasan_id', $penugasanId)
                    ->whereDate('tanggal', $data['tanggal'])
                    ->first();

                $filePath = $existing?->file_bukti;
                if ($request->hasFile("items.{$penugasanId}.file_bukti")) {
                    $file = $request->file("items.{$penugasanId}.file_bukti");
                    $filename = 'planning_' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
                    $file->move($uploadDir, $filename);
                    $filePath = 'uploads/bukti/' . $filename;
                }

                $token = $existing?->bukti_token ?: Str::random(32);

                RencanaHarian::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'penugasan_id' => $penugasanId,
                        'tanggal' => $data['tanggal'],
                    ],
                    [
                        'status' => $status,
                        'progres_persen' => $progres,
                        'capaian' => $item['capaian'] ?? $existing?->capaian,
                        'file_bukti' => $filePath,
                        'bukti_token' => $filePath ? $token : $existing?->bukti_token,
                    ]
                );

                // Sinkronkan progres penugasan jika lebih tinggi atau selesai
                if ($status === 'Selesai') {
                    $penugasan->update([
                        'progres_persen' => 100,
                        'realisasi_volume' => $penugasan->target_volume,
                        'status' => 'Menunggu Verifikasi',
                        'file_bukti' => $filePath ?: $penugasan->file_bukti,
                    ]);
                } elseif ($status === 'Berjalan' && $penugasan->status === 'Belum Mulai') {
                    $penugasan->update([
                        'progres_persen' => max($penugasan->progres_persen, $progres),
                        'status' => 'Berjalan',
                    ]);
                }
            }
        });

        return redirect()->route('planning.index', ['tanggal' => $data['tanggal']])
            ->with('success', 'Planning kegiatan harian berhasil disimpan.');
    }

    public function destroy(RencanaHarian $rencana): RedirectResponse
    {
        if ($rencana->user_id !== auth()->id()) {
            abort(403);
        }
        $rencana->delete();

        return back()->with('success', 'Item planning berhasil dihapus.');
    }

    public function exportKipapp(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $bulan = $request->input('bulan', now()->format('Y-m'));
        $parts = explode('-', $bulan);
        $year = (int) ($parts[0] ?? now()->year);
        $month = (int) ($parts[1] ?? now()->month);

        $merged = $this->buildMergedKipappRows($user, $year, $month, $bulan);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap KIPAPP');

        $headers = ['Tanggal', 'Kegiatan', 'Progres (%)', 'Capaian', 'Data Dukung (Link)'];
        foreach ($headers as $colIdx => $h) {
            $col = Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        foreach ($merged as $idx => $r) {
            $rowNum = $idx + 2;
            $sheet->setCellValue("A{$rowNum}", $r['tanggal']);
            $sheet->setCellValue("B{$rowNum}", $r['kegiatan']);
            $sheet->setCellValue("C{$rowNum}", $r['progres']);
            $sheet->setCellValue("D{$rowNum}", $r['capaian']);
            $sheet->setCellValue("E{$rowNum}", $r['link']);
        }

        $filename = "rekap_kipapp_" . ($user->username ?: $user->id) . "_{$bulan}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildMergedKipappRows(User $user, int $year, int $month, string $bulan): array
    {
        $rencanas = RencanaHarian::with(['penugasan.subKegiatan.periodeKegiatan.masterKegiatan'])
            ->where('user_id', $user->id)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->orderBy('tanggal')
            ->get();

        $perjadinItems = LaporanPerjadinItem::with(['laporanPerjadin', 'penugasan.subKegiatan.periodeKegiatan.masterKegiatan'])
            ->whereHas('laporanPerjadin', function ($q) use ($user, $year, $month) {
                $q->where('user_id', $user->id)
                    ->whereYear('tanggal', $year)
                    ->whereMonth('tanggal', $month);
            })
            ->get();

        $grouped = [];

        foreach ($rencanas as $r) {
            $pid = $r->penugasan_id;
            if (!isset($grouped[$pid])) {
                $kegNama = trim(
                    ($r->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') .
                    ' - ' . ($r->penugasan?->subKegiatan?->nama ?? 'Kegiatan'),
                    ' -'
                );
                $grouped[$pid] = [
                    'penugasan_id' => $pid,
                    'kegiatan' => $kegNama,
                    'dates' => [],
                    'progres' => 0,
                    'capaians' => [],
                    'has_kantor' => false,
                    'has_lapangan' => false,
                ];
            }
            $grouped[$pid]['dates'][] = $r->tanggal->format('Y-m-d');
            $grouped[$pid]['progres'] = max($grouped[$pid]['progres'], (int) $r->progres_persen);
            $grouped[$pid]['has_kantor'] = true;
            $cap = trim((string) ($r->capaian ?: ($r->status === 'Selesai' ? 'Pelaksanaan kegiatan kantor selesai.' : '')));
            if ($cap !== '') {
                $grouped[$pid]['capaians'][] = '[' . $r->tanggal->format('d/m') . ' Kantor] ' . $cap;
            }
        }

        foreach ($perjadinItems as $it) {
            $pid = $it->penugasan_id;
            if (!$pid) {
                continue;
            }
            $pj = $it->laporanPerjadin;
            if (!isset($grouped[$pid])) {
                $kegNama = trim(
                    ($it->penugasan?->subKegiatan?->periodeKegiatan?->masterKegiatan?->nama ?? '') .
                    ' - ' . ($it->penugasan?->subKegiatan?->nama ?? $it->nama_kegiatan),
                    ' -'
                );
                $grouped[$pid] = [
                    'penugasan_id' => $pid,
                    'kegiatan' => $kegNama,
                    'dates' => [],
                    'progres' => 0,
                    'capaians' => [],
                    'has_kantor' => false,
                    'has_lapangan' => false,
                ];
            }
            if ($pj?->tanggal) {
                $grouped[$pid]['dates'][] = $pj->tanggal->format('Y-m-d');
            }
            if ($it->status === 'Selesai' || $pj?->status === 'Selesai') {
                $grouped[$pid]['progres'] = 100;
            }
            $grouped[$pid]['has_lapangan'] = true;
            $lok = trim(($it->desa_tujuan ? "Desa {$it->desa_tujuan}, " : '') . ($it->kecamatan_tujuan ? "Kec. {$it->kecamatan_tujuan}" : ''), ', ');
            $rincian = trim((string) ($it->rincian_kegiatan ?: 'Kegiatan lapangan selesai dilaksanakan.'));
            $tglLbl = $pj?->tanggal ? $pj->tanggal->format('d/m') : '';
            $grouped[$pid]['capaians'][] = "[{$tglLbl} Lapangan" . ($lok ? " - {$lok}" : '') . '] ' . $rincian;
        }

        $result = [];
        foreach ($grouped as $pid => $g) {
            $dates = array_values(array_unique(array_filter($g['dates'])));
            sort($dates);
            $tglStr = count($dates) > 1
                ? $dates[0] . ' s/d ' . end($dates)
                : ($dates[0] ?? $bulan);

            $result[] = [
                'penugasan_id' => $pid,
                'tanggal' => $tglStr,
                'kegiatan' => $g['kegiatan'],
                'progres' => $g['progres'],
                'capaian' => implode("\n", array_unique($g['capaians'])) ?: 'Telah dilaksanakan sesuai target.',
                'has_kantor' => $g['has_kantor'],
                'has_lapangan' => $g['has_lapangan'],
                'link' => URL::signedRoute('kipapp.bukti', ['penugasan' => $pid, 'bulan' => $bulan]),
            ];
        }

        usort($result, fn ($a, $b) => strcmp($a['tanggal'], $b['tanggal']));

        return $result;
    }

    public function showKipappBukti(Request $request, Penugasan $penugasan): Response
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Tautan bukti KIPAPP tidak valid.');
        }

        $penugasan->load(['user', 'subKegiatan.periodeKegiatan.masterKegiatan', 'kecamatan']);
        $bulan = $request->query('bulan');

        $rencanasQuery = RencanaHarian::where('penugasan_id', $penugasan->id)->orderBy('tanggal');
        $perjadinQuery = LaporanPerjadin::with(['items' => fn ($q) => $q->where('penugasan_id', $penugasan->id), 'fotos'])
            ->whereHas('items', fn ($q) => $q->where('penugasan_id', $penugasan->id))
            ->orderBy('tanggal');

        if ($bulan && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            [$y, $m] = explode('-', $bulan);
            $rencanasQuery->whereYear('tanggal', (int) $y)->whereMonth('tanggal', (int) $m);
            $perjadinQuery->whereYear('tanggal', (int) $y)->whereMonth('tanggal', (int) $m);
        }

        $rencanas = $rencanasQuery->get();
        $perjadins = $perjadinQuery->get();

        return response()->view('planning.kipapp-bukti', compact('penugasan', 'rencanas', 'perjadins', 'bulan'));
    }

    public function showPublicBukti(string $token): Response
    {
        $rencana = RencanaHarian::with(['user', 'penugasan.subKegiatan.periodeKegiatan.masterKegiatan'])
            ->where('bukti_token', $token)
            ->firstOrFail();

        return response()->view('planning.bukti-public', compact('rencana'));
    }
}
