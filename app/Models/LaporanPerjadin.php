<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanPerjadin extends Model
{
    protected $fillable = [
        'user_id',
        'tanggal',
        'anggaran_membiayai',
        'anggaran_diperiksa',
        'no_surat_tugas',
        'tgl_surat_tugas',
        'waktu_berangkat',
        'lat_berangkat',
        'lng_berangkat',
        'waktu_pulang',
        'lat_pulang',
        'lng_pulang',
        'pejabat_dikunjungi',
        'ringkasan_hasil',
        'status',
        'pdf_token',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tgl_surat_tugas' => 'date',
            'waktu_berangkat' => 'datetime',
            'waktu_pulang' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LaporanPerjadinItem::class, 'laporan_perjadin_id')->orderBy('id');
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(LaporanPerjadinFoto::class, 'laporan_perjadin_id')->orderBy('id');
    }

    public function pdfUrl(): ?string
    {
        if (!$this->pdf_token) {
            return null;
        }
        return route('perjadin.pdf.public', ['token' => $this->pdf_token]);
    }
}
