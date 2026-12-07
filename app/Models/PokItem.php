<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PokItem extends Model
{
    protected $fillable = [
        'pok_version_id',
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
        'subkomponen_kode',
        'subkomponen_nama',
        'akun_kode',
        'akun_nama',
        'uraian',
        'volume',
        'satuan',
        'harga_satuan',
        'jumlah',
        'sumber_dana',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'volume' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'jumlah' => 'decimal:2',
            'urutan' => 'integer',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PokVersion::class, 'pok_version_id');
    }
}
