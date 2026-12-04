<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Landasan extends Model
{
    protected $fillable = [
        'tahun',
        'no_kepka',
        'tgl_kepka',
        'no_kepka_kpa',
        'tgl_kepka_kpa',
        'no_dipa',
        'tgl_dipa',
        'kpa',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tgl_kepka' => 'date',
            'tgl_kepka_kpa' => 'date',
            'tgl_dipa' => 'date',
        ];
    }
}
