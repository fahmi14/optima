<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanPerjadinItem extends Model
{
    protected $fillable = [
        'laporan_perjadin_id',
        'penugasan_id',
        'alokasi_transport_id',
        'nama_kegiatan',
        'kecamatan_tujuan',
        'desa_tujuan',
        'pejabat_ditemui',
        'rincian_kegiatan',
        'status',
        'waktu_mulai',
        'waktu_selesai',
        'lat',
        'lng',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function laporanPerjadin(): BelongsTo
    {
        return $this->belongsTo(LaporanPerjadin::class, 'laporan_perjadin_id');
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_id');
    }

    public function alokasiTransport(): BelongsTo
    {
        return $this->belongsTo(AlokasiTransport::class, 'alokasi_transport_id');
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(LaporanPerjadinFoto::class, 'laporan_perjadin_item_id');
    }
}
