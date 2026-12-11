<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SakipProgres extends Model
{
    protected $table = 'sakip_progres';

    protected $fillable = [
        'periode_kegiatan_id',
        'kendala',
        'solusi',
        'link_bukti_dukung',
        'uraian_risiko',
        'penyebab_risiko',
        'dampak_risiko',
        'kemungkinan',
        'dampak',
        'skor_risiko',
        'rencana_mitigasi',
        'pic_mitigasi',
        'batas_waktu_mitigasi',
        'status_mitigasi',
        'kemungkinan_setelah',
        'dampak_setelah',
        'skor_setelah_mitigasi',
        'realisasi_mitigasi',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'kemungkinan' => 'integer',
            'dampak' => 'integer',
            'skor_risiko' => 'integer',
            'kemungkinan_setelah' => 'integer',
            'dampak_setelah' => 'integer',
            'skor_setelah_mitigasi' => 'integer',
            'batas_waktu_mitigasi' => 'date',
        ];
    }

    public const SKALA_LABELS = [
        1 => '1 – Sangat rendah',
        2 => '2 – Rendah',
        3 => '3 – Sedang',
        4 => '4 – Tinggi',
        5 => '5 – Sangat tinggi',
    ];

    public const STATUS_MITIGASI_LABELS = [
        'belum' => 'Belum',
        'sedang' => 'Sedang',
        'sudah' => 'Sudah',
    ];

    public function periodeKegiatan(): BelongsTo
    {
        return $this->belongsTo(PeriodeKegiatan::class, 'periode_kegiatan_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function levelFromScore(?int $score): ?array
    {
        if ($score === null || $score < 1) {
            return null;
        }
        if ($score >= 16) {
            return ['label' => 'Ekstrem', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200'];
        }
        if ($score >= 10) {
            return ['label' => 'Tinggi', 'badge' => 'bg-orange-100 text-orange-800 border-orange-200'];
        }
        if ($score >= 5) {
            return ['label' => 'Sedang', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200'];
        }
        return ['label' => 'Rendah', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200'];
    }
}
