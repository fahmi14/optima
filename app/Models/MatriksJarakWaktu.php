<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatriksJarakWaktu extends Model
{
    protected $table = 'matriks_jarak_waktus';

    protected $fillable = [
        'asal_iddesa',
        'asal_desa',
        'asal_kecamatan',
        'tujuan_iddesa',
        'tujuan_desa',
        'tujuan_kecamatan',
        'jarak_km',
        'waktu_tempuh_jam',
    ];

    protected function casts(): array
    {
        return [
            'jarak_km' => 'decimal:2',
            'waktu_tempuh_jam' => 'decimal:2',
        ];
    }
}
