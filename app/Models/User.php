<?php

namespace App\Models;

use App\Support\NameFormatter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'tipe',
        'nip',
        'nip_lama',
        'id_sobat',
        'jabatan',
        'pangkat_golongan',
        'no_hp',
        'alamat',
        'kapasitas_maks',
        'tim_kerja_id',
        'kecamatan_id',
        'kintra_officer_id',
        'kintra_grade',
        'kintra_score',
        'kintra_recommendation',
        'kintra_is_recommended',
        'kintra_is_blacklisted',
        'kintra_history_json',
        'kintra_synced_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'kapasitas_maks' => 'integer',
            'kintra_score' => 'decimal:2',
            'kintra_is_recommended' => 'boolean',
            'kintra_is_blacklisted' => 'boolean',
            'kintra_history_json' => 'array',
            'kintra_synced_at' => 'datetime',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => NameFormatter::proper($value),
        );
    }

    public function timKerja(): BelongsTo
    {
        return $this->belongsTo(TimKerja::class, 'tim_kerja_id');
    }

    public function timKerjas(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(TimKerja::class, 'tim_kerja_user')->withTimestamps();
    }

    /**
     * Simpan daftar tim kerja (mendukung > 1 tim) dan jaga kolom tim_kerja_id sebagai tim utama.
     *
     * @param  array<int|string>  $timKerjaIds
     */
    public function syncTimKerjas(array $timKerjaIds): void
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $timKerjaIds),
            fn (int $id) => $id > 0
        )));

        $this->timKerjas()->sync($ids);

        $primaryId = $ids[0] ?? null;
        if ($this->tim_kerja_id !== $primaryId) {
            $this->forceFill(['tim_kerja_id' => $primaryId])->saveQuietly();
        }
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function kecamatanAsalNama(string $fallback = '-'): string
    {
        if ($this->tipe === 'organik') {
            return 'Wonosobo';
        }

        return $this->kecamatan?->nama
            ?: ($this->masterMitra?->alamat_kecamatan ?: $fallback);
    }

    public function penugasans(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'user_id');
    }

    public function alokasiTransports(): HasMany
    {
        return $this->hasMany(AlokasiTransport::class, 'user_id');
    }

    public function mitraKepkas(): HasMany
    {
        return $this->hasMany(MitraKepka::class, 'user_id');
    }

    public function masterMitra(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MasterMitra::class, 'user_id');
    }

    protected ?bool $cachedIsKatimIt = null;

    public function roleLabel(): string
    {
        if ($this->isKatimIt()) {
            return 'Ketua Tim IT (Admin)';
        }

        return match ($this->role) {
            'admin' => 'Admin (IPDS)',
            'pimpinan' => 'Pimpinan (Kepala BPS)',
            'katim' => 'Ketua Tim',
            'keuangan' => 'Subbagian Umum / Keuangan',
            'organik' => 'Pegawai Organik',
            'mitra' => 'Mitra Statistik',
            default => ucfirst($this->role),
        };
    }

    public function isKatimIt(): bool
    {
        if ($this->cachedIsKatimIt !== null) {
            return $this->cachedIsKatimIt;
        }
        if ($this->role !== 'katim') {
            return $this->cachedIsKatimIt = false;
        }

        $tims = collect();
        if ($this->timKerja) {
            $tims->push($this->timKerja);
        }
        $managedIds = $this->managedTimKerjaIds();
        if (!empty($managedIds)) {
            $tims = $tims->merge(TimKerja::whereIn('id', $managedIds)->get(['id', 'nama', 'inisial']));
        }

        foreach ($tims as $tim) {
            $haystack = trim((string) ($tim->nama ?? '') . ' ' . (string) ($tim->inisial ?? ''));
            if ($haystack !== '' && preg_match('/\b(IT|IPDS)\b/i', $haystack)) {
                return $this->cachedIsKatimIt = true;
            }
        }

        return $this->cachedIsKatimIt = false;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || $this->isKatimIt();
    }

    public function hasRole(string $role): bool
    {
        if ($role === 'admin') {
            return $this->isAdmin();
        }
        return $this->role === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        if (in_array('admin', $roles, true) && $this->isAdmin()) {
            return true;
        }
        return in_array($this->role, $roles, true);
    }

    public function rencanaKegiatans(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(RencanaKegiatan::class, 'rencana_kegiatan_user')->withTimestamps();
    }

    /**
     * Daftar ID Tim Kerja yang dipimpin/dimiliki oleh user (termasuk jika memimpin >1 tim).
     *
     * @return array<int>
     */
    public function managedTimKerjaIds(): array
    {
        $ids = [];
        if ($this->tim_kerja_id) {
            $ids[] = (int) $this->tim_kerja_id;
        }
        $pivotIds = $this->relationLoaded('timKerjas')
            ? $this->timKerjas->pluck('id')->all()
            : $this->timKerjas()->pluck('tim_kerjas.id')->all();
        foreach ($pivotIds as $pid) {
            $ids[] = (int) $pid;
        }

        $normalize = static function (?string $name): string {
            $clean = strtolower(str_replace([',', '.'], ' ', (string) $name));
            $clean = preg_replace('/\b(s\s*st|sst|s\s*p|sp|s\s*m|sm|s\s*si|ssi|s\s*kom|skom|s\s*e|se|a\s*md|amd|m\s*ec\s*dev|m\s*stat|m\s*si|m\s*m|drs)\b/i', ' ', $clean) ?? $clean;
            return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
        };

        $myNorm = $normalize($this->name);
        if ($myNorm !== '') {
            foreach (TimKerja::all(['id', 'ketua_tim']) as $tim) {
                if ($normalize($tim->ketua_tim) === $myNorm) {
                    $ids[] = (int) $tim->id;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
