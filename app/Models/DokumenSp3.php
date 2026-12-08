<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenSp3 extends Model
{
    protected $table = 'dokumen_sp3s';

    protected $fillable = [
        'sub_kegiatan_id',
        'no_sp3',
        'tgl_sp3',
        'kegiatan',
        'tahun',
        'jadwal',
        'satuan',
        'uraian_pembayaran',
        'pok_item_id',
        'mata_anggaran',
        'ketuatim',
        'nip',
        'jabatan_ketua',
        'kepala_nama',
        'kepala_nip',
        'rows_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tgl_sp3' => 'date',
            'tahun' => 'integer',
            'rows_json' => 'array',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function pokItem(): BelongsTo
    {
        return $this->belongsTo(PokItem::class, 'pok_item_id');
    }
}
