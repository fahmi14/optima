<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoSuratSetting extends Model
{
    protected $fillable = [
        'jenis',
        'label',
        'kuota_per_tanggal',
        'kode_instansi',
    ];

    protected function casts(): array
    {
        return [
            'kuota_per_tanggal' => 'integer',
        ];
    }
}
