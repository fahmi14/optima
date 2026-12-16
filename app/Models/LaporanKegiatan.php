<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LaporanKegiatan extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'penugasan_id',
        'jenis',
        'tanggal',
        'status',
        'progres_persen',
        'capaian',
        'catatan',
        'berangkat_at',
        'berangkat_lat',
        'berangkat_lng',
        'berangkat_akurasi',
        'berangkat_alamat',
        'kembali_at',
        'kembali_lat',
        'kembali_lng',
        'kembali_akurasi',
        'kembali_alamat',
        'total_kegiatan',
        'total_foto',
        'dikirim_at',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'berangkat_at' => 'datetime',
            'kembali_at' => 'datetime',
            'dikirim_at' => 'datetime',
            'verified_at' => 'datetime',
            'progres_persen' => 'integer',
            'total_kegiatan' => 'integer',
            'total_foto' => 'integer',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function kunjungans(): HasMany
    {
        return $this->hasMany(LaporanKunjungan::class)->orderBy('urutan');
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(LaporanFoto::class)->orderBy('taken_at');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function recalculateTotals(): void
    {
        $this->total_kegiatan = $this->kunjungans()->count();
        $this->total_foto = $this->fotos()->count();
        $this->saveQuietly();
    }
}
