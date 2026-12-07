<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenNotaDinas extends Model
{
    protected $table = 'dokumen_nota_dinas';

    protected $fillable = [
        'sub_kegiatan_id',
        'tgl_surat',
        'kegiatan',
        'tahun',
        'hari',
        'tgl',
        'jam_mulai',
        'jam_selesai',
        'tujuan',
        'tempat',
        'pok_item_id',
        'mata_anggaran',
        'ketuatim',
        'nip',
        'rekap_peserta_json',
        'peserta_json',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tgl_surat' => 'date',
            'tgl' => 'date',
            'tahun' => 'integer',
            'rekap_peserta_json' => 'array',
            'peserta_json' => 'array',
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
