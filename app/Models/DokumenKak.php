<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenKak extends Model
{
    protected $table = 'dokumen_kaks';

    protected $fillable = [
        'sub_kegiatan_id',
        'tahun',
        'judul_1',
        'judul_2',
        'judul_3',
        'program_kode',
        'program_nama',
        'kegiatan_kode',
        'kegiatan_nama',
        'kro_kode',
        'kro_nama',
        'ro_kode',
        'ro_nama',
        'komponen_kode',
        'komponen_nama',
        'pok_item_id',
        'latar_belakang',
        'dasar_hukum_json',
        'tujuan_pengantar',
        'tujuan_poin_json',
        'peserta',
        'jadwal_lokasi',
        'no_dipa',
        'tgl_dipa',
        'rab_rows_json',
        'keluaran',
        'tgl_kak',
        'ppk_nama',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tgl_dipa' => 'date',
            'tgl_kak' => 'date',
            'dasar_hukum_json' => 'array',
            'tujuan_poin_json' => 'array',
            'rab_rows_json' => 'array',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}
