<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPerjadinFoto extends Model
{
    protected $fillable = [
        'laporan_perjadin_id',
        'laporan_perjadin_item_id',
        'file_path',
        'lat',
        'lng',
        'taken_at',
        'caption',
    ];

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
        ];
    }

    public function laporanPerjadin(): BelongsTo
    {
        return $this->belongsTo(LaporanPerjadin::class, 'laporan_perjadin_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(LaporanPerjadinItem::class, 'laporan_perjadin_item_id');
    }
}
