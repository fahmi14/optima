<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LaporanKunjungan extends Model
{
    protected $fillable = [
        'uuid',
        'laporan_kegiatan_id',
        'kegiatan_id',
        'urutan',
        'nama_kegiatan',
        'kecamatan_nama',
        'desa_nama',
        'pejabat_nama',
        'responden_nama',
        'catatan',
        'status',
        'waktu',
        'lat',
        'lng',
        'akurasi',
        'alamat',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanKegiatan::class, 'laporan_kegiatan_id');
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(LaporanFoto::class)->orderBy('taken_at');
    }
}
