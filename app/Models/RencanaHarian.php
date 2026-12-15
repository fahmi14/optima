<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RencanaHarian extends Model
{
    protected $fillable = [
        'user_id',
        'penugasan_id',
        'tanggal',
        'status',
        'progres_persen',
        'capaian',
        'file_bukti',
        'bukti_token',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'progres_persen' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class);
    }

    public function shareUrl(): ?string
    {
        if (!$this->bukti_token) {
            return null;
        }
        return route('bukti.public', ['token' => $this->bukti_token]);
    }
}
