<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodeArsip extends Model
{
    protected $fillable = [
        'kode',
        'prefix',
        'kategori',
        'uraian',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
