<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MisiLapanganItem extends Model
{
    protected $fillable = [
        'misi_lapangan_id',
        'penugasan_id',
        'sub_kegiatan_id',
        'desa_iddesa',
        'desa_nama',
        'kecamatan_nama',
        'jumlah_satuan',
        'estimasi_jam_per_satuan',
        'total_jam_kerja',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_satuan' => 'integer',
            'estimasi_jam_per_satuan' => 'decimal:2',
            'total_jam_kerja' => 'decimal:2',
            'urutan' => 'integer',
        ];
    }

    public function misiLapangan(): BelongsTo
    {
        return $this->belongsTo(MisiLapangan::class, 'misi_lapangan_id');
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}
