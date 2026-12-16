<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LaporanFoto extends Model
{
    protected $fillable = [
        'uuid',
        'laporan_kegiatan_id',
        'laporan_kunjungan_id',
        'path',
        'thumb_path',
        'lat',
        'lng',
        'akurasi',
        'alamat',
        'taken_at',
        'watermark',
        'mime',
        'size',
        'sha256',
    ];

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'size' => 'integer',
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

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(LaporanKunjungan::class, 'laporan_kunjungan_id');
    }

    public function getUrlAttribute(): ?string
    {
        if (! $this->path) {
            return null;
        }

        return str_starts_with($this->path, 'http')
            ? $this->path
            : url($this->path);
    }
}
