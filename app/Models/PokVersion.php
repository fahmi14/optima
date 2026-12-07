<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PokVersion extends Model
{
    protected $fillable = [
        'tahun',
        'tanggal_revisi',
        'keterangan',
        'nama_file',
        'total_pagu',
        'total_items',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_revisi' => 'date',
            'total_pagu' => 'decimal:2',
            'total_items' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PokItem::class, 'pok_version_id')->orderBy('urutan')->orderBy('id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
