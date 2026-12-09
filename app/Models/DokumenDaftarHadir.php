<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenDaftarHadir extends Model
{
    protected $table = 'dokumen_daftar_hadirs';

    protected $fillable = [
        'sub_kegiatan_id',
        'tanggal',
        'tempat',
        'pukul',
        'acara',
        'columns_json',
        'organik_jabatan_source',
        'mitra_jabatan_source',
        'rows_json',
        'ttd_jabatan',
        'ttd_nama',
        'ttd_nip',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'columns_json' => 'array',
            'rows_json' => 'array',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}
