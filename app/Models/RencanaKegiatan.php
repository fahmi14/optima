<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RencanaKegiatan extends Model
{
    protected $fillable = [
        'nama_kegiatan',
        'nama_lengkap',
        'tahun',
        'bulan_mulai',
        'bulan_selesai',
        'tim_kerja_id',
        'master_kegiatan_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan_mulai' => 'integer',
            'bulan_selesai' => 'integer',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rencana_kegiatan_user')->withTimestamps();
    }

    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function masterKegiatan(): BelongsTo
    {
        return $this->belongsTo(MasterKegiatan::class, 'master_kegiatan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getPeriodeLabelAttribute(): string
    {
        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $start = $bulan[$this->bulan_mulai] ?? $this->bulan_mulai;
        $end = $bulan[$this->bulan_selesai] ?? $this->bulan_selesai;

        if ($this->bulan_mulai === $this->bulan_selesai) {
            return "{$start} {$this->tahun}";
        }

        return "{$start}–{$end} {$this->tahun}";
    }
}
