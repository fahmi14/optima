<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MisiLapangan extends Model
{
    protected $fillable = [
        'user_id',
        'tanggal_misi',
        'sumber_anggaran_pok_item_id',
        'sumber_anggaran_sub_kegiatan_id',
        'approver_tim_kerja_id',
        'asal_iddesa',
        'asal_label',
        'total_jarak_km',
        'total_waktu_perjalanan_jam',
        'total_waktu_pekerjaan_jam',
        'total_waktu_jam',
        'memenuhi_syarat',
        'nominal_transport',
        'status',
        'approved_by',
        'approved_at',
        'catatan_approval',
        'alokasi_transport_id',
        'rute_ringkasan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_misi' => 'date',
            'total_jarak_km' => 'decimal:2',
            'total_waktu_perjalanan_jam' => 'decimal:2',
            'total_waktu_pekerjaan_jam' => 'decimal:2',
            'total_waktu_jam' => 'decimal:2',
            'memenuhi_syarat' => 'boolean',
            'nominal_transport' => 'decimal:2',
            'approved_at' => 'datetime',
            'rute_ringkasan' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MisiLapanganItem::class, 'misi_lapangan_id')->orderBy('urutan');
    }

    public function pokItem(): BelongsTo
    {
        return $this->belongsTo(PokItem::class, 'sumber_anggaran_pok_item_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sumber_anggaran_sub_kegiatan_id');
    }

    public function formatSumberAnggaranLabel(): string
    {
        $pokUraian = trim((string) ($this->pokItem?->uraian_rincian ?: ($this->subKegiatan?->pokTransportItem?->uraian_rincian ?? '')));
        $master = $this->subKegiatan?->periodeKegiatan?->masterKegiatan;
        $kegNama = trim((string) ($master?->nama_lengkap ?: ($master?->nama ?? '')));
        $tahapanNama = trim((string) ($this->subKegiatan?->nama ?? ''));
        $kegLabel = $kegNama !== ''
            ? ($tahapanNama !== '' ? "{$kegNama} ({$tahapanNama})" : $kegNama)
            : $tahapanNama;

        if ($pokUraian !== '' && $kegLabel !== '') {
            return "{$pokUraian} — {$kegLabel}";
        }

        return $kegLabel !== '' ? $kegLabel : ($pokUraian !== '' ? $pokUraian : '-');
    }

    public function approverTimKerja(): BelongsTo
    {
        return $this->belongsTo(TimKerja::class, 'approver_tim_kerja_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function alokasiTransport(): BelongsTo
    {
        return $this->belongsTo(AlokasiTransport::class, 'alokasi_transport_id');
    }

    public function hasSuratTugas(): bool
    {
        if (!empty(trim((string) ($this->subKegiatan?->no_surat_tugas ?? '')))) {
            return true;
        }
        foreach ($this->items as $it) {
            if (!empty(trim((string) ($it->penugasan?->subKegiatan?->no_surat_tugas ?? '')))) {
                return true;
            }
        }
        return false;
    }
}
