<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenSk extends Model
{
    protected $fillable = [
        'sub_kegiatan_id',
        'no_surat_id',
        'no_sk',
        'tgl_sk',
        'role',
        'kegiatan',
        'tahun',
        'kpa',
        'rows_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tgl_sk' => 'date',
            'tahun' => 'integer',
            'rows_json' => 'array',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function noSurat(): BelongsTo
    {
        return $this->belongsTo(NoSurat::class, 'no_surat_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
