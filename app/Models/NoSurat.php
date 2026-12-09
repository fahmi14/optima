<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NoSurat extends Model
{
    public const JENIS_SURAT_TUGAS = 'surat_tugas';
    public const JENIS_SURAT_KELUAR = 'surat_keluar';
    public const JENIS_SK = 'sk';
    public const JENIS_PERMINTAAN_BOS = 'permintaan_bos';
    public const JENIS_PENGADAAN = 'pengadaan';

    protected $fillable = [
        'jenis',
        'tahun',
        'tanggal_surat',
        'nomor_urut',
        'sub_urut',
        'nomor_lengkap',
        'kode_arsip',
        'tipe_dokumen',
        'tujuan_penerima',
        'perihal',
        'no_spd',
        'jadwal_st',
        'keterangan',
        'user_id',
        'tim_kerja_id',
        'sub_kegiatan_id',
        'is_unused',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_surat' => 'date',
            'nomor_urut' => 'integer',
            'sub_urut' => 'integer',
            'is_unused' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    /**
     * Daftar 5 kategori nomor surat beserta label dan deskripsi formatnya.
     *
     * @return array<string, array<string, string>>
     */
    public static function jenisCatalog(): array
    {
        return [
            self::JENIS_SURAT_TUGAS => [
                'label' => 'No Surat Tugas',
                'short' => 'Surat Tugas',
                'format' => 'B-XXX/33070/KODE_ARSIP/TAHUN',
                'contoh' => 'B-001/33070/KP.200/2026',
            ],
            self::JENIS_SURAT_KELUAR => [
                'label' => 'No Surat Keluar',
                'short' => 'Surat Keluar',
                'format' => 'B-X/33070/KODE_ARSIP/TAHUN',
                'contoh' => 'B-1/33070/PR.700/2026',
            ],
            self::JENIS_SK => [
                'label' => 'No SK',
                'short' => 'SK',
                'format' => 'X Tahun TAHUN',
                'contoh' => '1 Tahun 2026',
            ],
            self::JENIS_PERMINTAAN_BOS => [
                'label' => 'No Permintaan BOS',
                'short' => 'Permintaan BOS',
                'format' => 'B-X/33070/TIPE_FORM/TAHUN',
                'contoh' => 'B-18/33070/UPH/2026',
            ],
            self::JENIS_PENGADAAN => [
                'label' => 'No Pengadaan & BAST',
                'short' => 'Pengadaan & BAST',
                'format' => 'B-X/33070/KODE_ARSIP/TAHUN atau X/SPK-MB/TAHUN',
                'contoh' => 'B-1/33070/PL.714/2026',
            ],
        ];
    }

    /**
     * Kamus Tipe Form BOS sesuai sheet KAMUS pada no surat.xlsx.
     *
     * @return array<string, string>
     */
    public static function tipeFormBos(): array
    {
        return [
            'JLN' => 'FORM - JLN (Perjalanan Dinas)',
            'UPH' => 'FORM - HONOR',
            'TRANSLOK' => 'FORM - TRANSLOK',
            'BHN' => 'FORM - BAHAN',
            'PERSEDIAAN' => 'FORM - PERSEDIAAN',
            'PMLH' => 'FORM - PEMELIHARAAN',
            'MDL' => 'FORM - MODAL',
            'SEWA' => 'FORM - SEWA',
            'JS' => 'FORM - JASA PROFESI',
            'JS-KONSLTN' => 'FORM - JASA KONSULTAN',
            'JS-LAINNYA' => 'FORM - JASA LAINNYA',
            'FD-HD' => 'FORM - FULLDAY / HALFDAY',
            'KONSI-DK' => 'FORM - FULLBOARD DALAM KOTA',
            'KONSI-LK' => 'FORM - FULLBOARD LUAR KOTA',
            'KPRL-KANTOR' => 'FORM - PERKANTORAN',
            'PLT' => 'FORM - PAKET MEETING LAINNYA',
            'OPR' => 'FORM - OPERASIONAL',
            'NONOPR' => 'FORM - NON OPR',
            'LANGGANAN' => 'FORM - BELANJA LANGGANAN',
            'LEMBUR' => 'FORM - LEMBUR',
            'UANGMAKAN' => 'FORM - UANG MAKAN',
            'RPT-BIASA' => 'FORM - RAPAT BIASA',
            'RPT-LUAR-JAM-KRJ' => 'FORM - RAPAT DI LUAR JAM KERJA',
            'PENGHASILAN' => 'FORM - PENGHASILAN',
        ];
    }

    /**
     * Sinkronkan no_surat_tugas pada SubKegiatan ketika NoSurat (Surat Tugas) dibuat/diubah.
     */
    public static function syncSubKegiatanFromNoSurat(self $noSurat, ?int $oldSubId = null): void
    {
        if ($noSurat->jenis !== self::JENIS_SURAT_TUGAS) {
            return;
        }

        if ($oldSubId && (int) $oldSubId !== (int) $noSurat->sub_kegiatan_id) {
            $fallback = self::query()
                ->where('jenis', self::JENIS_SURAT_TUGAS)
                ->where('sub_kegiatan_id', $oldSubId)
                ->where('id', '!=', $noSurat->id)
                ->orderByDesc('id')
                ->value('nomor_lengkap');

            SubKegiatan::where('id', $oldSubId)->update(['no_surat_tugas' => $fallback]);
        }

        if ($noSurat->sub_kegiatan_id) {
            SubKegiatan::where('id', $noSurat->sub_kegiatan_id)
                ->update(['no_surat_tugas' => $noSurat->nomor_lengkap]);
        }
    }

    /**
     * Sinkronkan no_surat_tugas pada SubKegiatan ketika NoSurat dihapus.
     */
    public static function syncSubKegiatanOnDelete(self $noSurat): void
    {
        if ($noSurat->jenis !== self::JENIS_SURAT_TUGAS || !$noSurat->sub_kegiatan_id) {
            return;
        }

        $fallback = self::query()
            ->where('jenis', self::JENIS_SURAT_TUGAS)
            ->where('sub_kegiatan_id', $noSurat->sub_kegiatan_id)
            ->where('id', '!=', $noSurat->id)
            ->orderByDesc('id')
            ->value('nomor_lengkap');

        SubKegiatan::where('id', $noSurat->sub_kegiatan_id)
            ->where('no_surat_tugas', $noSurat->nomor_lengkap)
            ->update(['no_surat_tugas' => $fallback]);
    }

    /**
     * Sinkronkan NoSurat ketika Tahapan Kegiatan (SubKegiatan) dibuat atau diperbarui.
     */
    public static function syncFromSubKegiatan(SubKegiatan $sub, ?string $oldNomor = null, ?string $oldSubNama = null, ?string $tanggalSurat = null, ?string $kodeArsip = null): void
    {
        if ($oldNomor && $oldNomor !== $sub->no_surat_tugas) {
            self::query()
                ->where('jenis', self::JENIS_SURAT_TUGAS)
                ->where('sub_kegiatan_id', $sub->id)
                ->where('nomor_lengkap', $oldNomor)
                ->update(['sub_kegiatan_id' => null]);
        }

        $sub->loadMissing('periodeKegiatan.masterKegiatan');
        $masterNama = $sub->periodeKegiatan?->masterKegiatan?->nama ?? '';
        $newAutoPerihal = trim(($masterNama !== '' ? "{$masterNama} - " : '') . $sub->nama);
        $oldAutoPerihal = $oldSubNama !== null
            ? trim(($masterNama !== '' ? "{$masterNama} - " : '') . $oldSubNama)
            : null;

        if (!empty($sub->no_surat_tugas)) {
            $matched = self::query()
                ->where('jenis', self::JENIS_SURAT_TUGAS)
                ->where('nomor_lengkap', $sub->no_surat_tugas)
                ->first();

            if ($matched) {
                $updates = [
                    'sub_kegiatan_id' => $sub->id,
                    'tim_kerja_id' => $sub->tim_kerja_id,
                ];
                if ($oldAutoPerihal !== null && $matched->perihal === $oldAutoPerihal) {
                    $updates['perihal'] = $newAutoPerihal;
                }
                $matched->update($updates);
            } else {
                $parsedDate = $tanggalSurat ? \Carbon\Carbon::parse($tanggalSurat) : now();
                $parsedUrut = 1;
                $parsedKode = trim((string) ($kodeArsip ?? ''));
                if (preg_match('/^\s*[A-Z]-(\d+)\/[^\/]+\/([^\/]+)\/(\d{4})/i', $sub->no_surat_tugas, $m)) {
                    $parsedUrut = (int) $m[1];
                    if ($parsedKode === '') {
                        $parsedKode = trim($m[2]);
                    }
                }
                self::create([
                    'jenis' => self::JENIS_SURAT_TUGAS,
                    'tahun' => $parsedDate->year,
                    'tanggal_surat' => $parsedDate->format('Y-m-d'),
                    'nomor_urut' => $parsedUrut,
                    'sub_urut' => 0,
                    'nomor_lengkap' => $sub->no_surat_tugas,
                    'kode_arsip' => $parsedKode ?: 'KP.200',
                    'perihal' => $newAutoPerihal,
                    'user_id' => \Illuminate\Support\Facades\Auth::id(),
                    'tim_kerja_id' => $sub->tim_kerja_id,
                    'sub_kegiatan_id' => $sub->id,
                ]);
            }
        }

        $linked = self::query()
            ->where('jenis', self::JENIS_SURAT_TUGAS)
            ->where('sub_kegiatan_id', $sub->id)
            ->get();

        foreach ($linked as $row) {
            $updates = ['tim_kerja_id' => $sub->tim_kerja_id];
            if ($oldAutoPerihal !== null && $row->perihal === $oldAutoPerihal) {
                $updates['perihal'] = $newAutoPerihal;
            }
            $row->update($updates);
        }
    }
}
