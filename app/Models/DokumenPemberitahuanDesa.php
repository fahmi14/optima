<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPemberitahuanDesa extends Model
{
    protected $table = 'dokumen_pemberitahuan_desas';

    protected $fillable = [
        'sub_kegiatan_id',
        'no_surat',
        'tgl_surat',
        'lampiran',
        'perihal',
        'kegiatan',
        'tahun',
        'paragraf_pembuka',
        'paragraf_pengantar',
        'poin_1',
        'poin_2',
        'poin_3',
        'kepala_nama',
        'kepala_nip',
        'rows_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tgl_surat' => 'date',
            'tahun' => 'integer',
            'rows_json' => 'array',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}
