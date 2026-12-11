<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubKegiatan extends Model
{
    use HasFactory;

    protected $fillable = [
        'periode_kegiatan_id',
        'tim_kerja_id',
        'nama',
        'no_surat_tugas',
        'jenis_tahapan',
        'kategori_sbml',
        'level_wilayah',
        'ada_pengawas',
        'tgl_mulai_tahapan',
        'deadline_tahapan',
        'urutan',
        'estimasi_jam_per_satuan',
        'honor_per_satuan',
        'pok_item_id',
        'pok_transport_item_id',
    ];

    protected function casts(): array
    {
        return [
            'tgl_mulai_tahapan' => 'date',
            'deadline_tahapan' => 'date',
            'ada_pengawas' => 'boolean',
            'urutan' => 'integer',
            'estimasi_jam_per_satuan' => 'decimal:2',
            'honor_per_satuan' => 'decimal:2',
        ];
    }

    public function periodeKegiatan(): BelongsTo
    {
        return $this->belongsTo(PeriodeKegiatan::class, 'periode_kegiatan_id');
    }

    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function penugasans(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'sub_kegiatan_id')
            ->orderByRaw('CASE WHEN urutan IS NULL THEN 1 ELSE 0 END')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function dokumenSk(): HasOne
    {
        return $this->hasOne(DokumenSk::class, 'sub_kegiatan_id');
    }

    public function dokumenNotaDinas(): HasOne
    {
        return $this->hasOne(DokumenNotaDinas::class, 'sub_kegiatan_id');
    }

    public function dokumenSp3(): HasOne
    {
        return $this->hasOne(DokumenSp3::class, 'sub_kegiatan_id');
    }

    public function dokumenPemberitahuanDesa(): HasOne
    {
        return $this->hasOne(DokumenPemberitahuanDesa::class, 'sub_kegiatan_id');
    }

    public function dokumenDispensasi(): HasOne
    {
        return $this->hasOne(DokumenDispensasi::class, 'sub_kegiatan_id');
    }

    public function dokumenDaftarHadir(): HasOne
    {
        return $this->hasOne(DokumenDaftarHadir::class, 'sub_kegiatan_id');
    }

    public function dokumenKak(): HasOne
    {
        return $this->hasOne(DokumenKak::class, 'sub_kegiatan_id');
    }

    public function pokItem(): BelongsTo
    {
        return $this->belongsTo(PokItem::class, 'pok_item_id');
    }

    public function pokTransportItem(): BelongsTo
    {
        return $this->belongsTo(PokItem::class, 'pok_transport_item_id');
    }
}
