<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenDispensasi extends Model
{
    protected $table = 'dokumen_dispensasis';

    protected $fillable = [
        'sub_kegiatan_id',
        'share_token',
        'no_surat',
        'tgl_surat',
        'lampiran',
        'perihal',
        'tujuan_kegiatan',
        'tgl_mulai',
        'tgl_selesai',
        'tempat',
        'kepala_nama',
        'kepala_nip',
        'synced_sub_kegiatan_id',
        'rows_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tgl_surat' => 'date',
            'tgl_mulai' => 'date',
            'tgl_selesai' => 'date',
            'synced_sub_kegiatan_id' => 'integer',
            'rows_json' => 'array',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}
