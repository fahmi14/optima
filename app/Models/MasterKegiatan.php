<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterKegiatan extends Model
{
    use HasFactory;

    protected $fillable = [
        'tim_kerja_id',
        'nama',
        'nama_lengkap',
        'tahun',
        'deskripsi',
        'kintra_activity_id',
        'kintra_activity_name',
        'kintra_summary_json',
        'kintra_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'kintra_summary_json' => 'array',
            'kintra_synced_at' => 'datetime',
        ];
    }

    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(PeriodeKegiatan::class, 'master_kegiatan_id');
    }

    public function rencanaKegiatan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RencanaKegiatan::class, 'master_kegiatan_id');
    }
}
