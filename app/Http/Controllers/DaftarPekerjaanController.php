<?php

namespace App\Http\Controllers;

use App\Models\Penugasan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class DaftarPekerjaanController extends Controller
{
    public function index(Request $request): View
    {
        $bulanDari = (int) $request->input('bulan_dari', now()->month);
        $bulanSampai = (int) $request->input('bulan_sampai', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($bulanDari < 1 || $bulanDari > 12) {
            $bulanDari = now()->month;
        }
        if ($bulanSampai < 1 || $bulanSampai > 12) {
            $bulanSampai = $bulanDari;
        }
        if ($bulanSampai < $bulanDari) {
            $bulanSampai = $bulanDari;
        }

        $bulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $tahunList = range(now()->year - 1, now()->year + 2);

        return view('daftar-pekerjaan.index', compact(
            'bulanDari',
            'bulanSampai',
            'tahun',
            'bulanList',
            'tahunList'
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $auth = auth()->user();
        $bulanDari = max(1, min(12, (int) $request->input('bulan_dari', now()->month)));
        $bulanSampai = max($bulanDari, min(12, (int) $request->input('bulan_sampai', now()->month)));
        $tahun = (int) $request->input('tahun', now()->year);

        $startDate = Carbon::create($tahun, $bulanDari, 1)->startOfMonth();
        $endDate = Carbon::create($tahun, $bulanSampai, 1)->endOfMonth();

        $query = Penugasan::with([
            'user:id,name,tipe',
            'kecamatan:id,nama',
            'subKegiatan.periodeKegiatan.masterKegiatan.timKerja',
            'alokasiTransports.kecamatan:id,nama',
        ])->where('user_id', $auth->id);

        $query->where(function ($q) use ($startDate, $endDate) {
            $q->whereBetween('deadline_tugas', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhereHas('subKegiatan.periodeKegiatan', function ($pq) use ($startDate, $endDate) {
                    $pq->where('tgl_mulai', '<=', $endDate->format('Y-m-d'))
                        ->where('tgl_selesai', '>=', $startDate->format('Y-m-d'));
                })
                ->orWhereHas('alokasiTransports', function ($tq) use ($startDate, $endDate) {
                    $tq->whereBetween('tgl_tugas', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                });
        })->orderByDesc('id');

        $kecNamesById = \App\Models\Kecamatan::pluck('nama', 'id');

        $rows = $query->get()->flatMap(function (Penugasan $p) use ($kecNamesById) {
            $sub = $p->subKegiatan;
            $periode = $sub?->periodeKegiatan;
            $master = $periode?->masterKegiatan;

            $noSurat = trim((string) ($sub?->no_surat_tugas ?? ''));
            $bebanVolume = trim(($p->target_volume ?? 0) . ' ' . ($p->satuan_volume ?? ''));
            $bebanJam = (float) ($p->estimasi_jam_total ?: $p->durasiJam());

            $baseRow = [
                'id' => $p->id,
                'kegiatan' => $master?->nama ?? '-',
                'nama_periode' => $periode?->nama_periode ?? '-',
                'tahapan' => $sub?->nama ?? '-',
                'no_surat_tugas' => $noSurat,
                'has_surat_tugas' => $noSurat !== '',
                'beban_volume' => $bebanVolume !== '' ? $bebanVolume : '-',
                'beban_jam' => $bebanJam . ' Jam',
                'link_perjadin' => $p->link_perjadin ?: '',
            ];

            // Jika sumbernya dari translok (bukan Ditolak), pecah menjadi 1 baris per tanggal/hari translok
            $transloks = $p->alokasiTransports->where('status_spj', '!=', 'Ditolak');
            if ($transloks->isNotEmpty()) {
                return $transloks->map(function ($al) use ($baseRow, $kecNamesById) {
                    $tanggalLabel = $al->tgl_tugas
                        ? $al->tgl_tugas->format('d/m/Y')
                        : ('Hari ke-' . ($al->hari_ke ?? 1) . ' (Belum diisi)');

                    if ($al->jenis_perjalanan === 'luar_kab' && $al->tujuan_luar_kab) {
                        $lokasiLabel = $al->tujuan_luar_kab;
                    } elseif (is_array($al->rute_kecamatan_ids) && !empty($al->rute_kecamatan_ids)) {
                        $ruteNames = collect($al->rute_kecamatan_ids)
                            ->map(fn ($kid) => isset($kecNamesById[$kid]) ? 'Kec. ' . $kecNamesById[$kid] : null)
                            ->filter()
                            ->unique()
                            ->values()
                            ->all();
                        $lokasiLabel = !empty($ruteNames) ? implode(', ', $ruteNames) : ($al->kecamatan?->nama ? 'Kec. ' . $al->kecamatan->nama : '-');
                    } else {
                        $lokasiLabel = $al->kecamatan?->nama ? 'Kec. ' . $al->kecamatan->nama : '-';
                    }

                    return array_merge($baseRow, [
                        'tanggal' => $tanggalLabel,
                        'lokasi' => $lokasiLabel,
                    ]);
                })->values()->all();
            }

            // Jika pakai honor (tanpa translok), tampilkan 1 baris dengan rentang tanggal
            $tglMulai = $periode?->tgl_mulai?->format('d/m/Y');
            $tglSelesai = $p->deadline_tugas?->format('d/m/Y') ?? $periode?->tgl_selesai?->format('d/m/Y');
            $tanggalLabel = ($tglMulai && $tglSelesai) ? "{$tglMulai} - {$tglSelesai}" : ($tglSelesai ?? '-');

            $lokasiParts = [];
            if (!empty($p->wilayah_tugas)) {
                $wt = is_array($p->wilayah_tugas)
                    ? implode(', ', array_filter(array_map('strval', $p->wilayah_tugas)))
                    : trim((string) $p->wilayah_tugas);
                if ($wt !== '') {
                    $lokasiParts[] = $wt;
                }
            } elseif ($p->kecamatan?->nama) {
                $lokasiParts[] = 'Kec. ' . $p->kecamatan->nama;
            }

            return [
                array_merge($baseRow, [
                    'tanggal' => $tanggalLabel,
                    'lokasi' => !empty($lokasiParts) ? implode(', ', $lokasiParts) : '-',
                ]),
            ];
        })->values();

        return DataTables::collection($rows)->addIndexColumn()->toJson();
    }
}
