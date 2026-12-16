<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimKerja extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
        'ketua_tim',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tim_kerja_id');
    }

    public function anggotaUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tim_kerja_user')->withTimestamps();
    }

    public function masterKegiatans(): HasMany
    {
        return $this->hasMany(MasterKegiatan::class, 'tim_kerja_id');
    }

    public static function normalizeKetuaName(?string $name): string
    {
        $clean = strtolower(str_replace([',', '.'], ' ', (string) $name));
        $clean = preg_replace('/\b(s\s*st|sst|s\s*p|sp|s\s*m|sm|s\s*si|ssi|s\s*kom|skom|s\s*e|se|a\s*md|amd|m\s*ec\s*dev|m\s*stat|m\s*si|m\s*m|drs)\b/i', ' ', $clean) ?? $clean;

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    /**
     * Sinkronkan kolom ketua_tim di semua TimKerja dengan daftar user ber-role katim/admin.
     * Jika tidak ada user aktif yang memegang ketua tim, ketua_tim dikosongkan (null -> tampil "-").
     */
    public static function syncKetuaFromUsers(): void
    {
        $timKerjas = self::all();
        if ($timKerjas->isEmpty()) {
            return;
        }

        $katimUsers = User::with('timKerjas:id')
            ->whereIn('role', ['katim', 'admin'])
            ->get(['id', 'name', 'role', 'tim_kerja_id']);

        $usersByTeam = [];
        $allUsersByNorm = [];
        foreach ($katimUsers as $u) {
            $norm = self::normalizeKetuaName($u->name);
            if ($norm !== '') {
                $allUsersByNorm[$norm] = $u;
            }
            $teamIds = $u->timKerjas->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($u->tim_kerja_id) {
                $teamIds[] = (int) $u->tim_kerja_id;
            }
            foreach (array_unique($teamIds) as $tid) {
                $usersByTeam[$tid][] = $u;
            }
        }

        foreach ($timKerjas as $tim) {
            $teamUsers = collect($usersByTeam[(int) $tim->id] ?? []);
            $currentNorm = self::normalizeKetuaName($tim->ketua_tim);
            $matchedCurrent = null;

            if ($currentNorm !== '') {
                $matchedCurrent = $teamUsers->first(
                    fn (User $u) => self::normalizeKetuaName($u->name) === $currentNorm
                );
            }

            if ($matchedCurrent) {
                if ($tim->ketua_tim !== $matchedCurrent->name) {
                    $tim->forceFill(['ketua_tim' => $matchedCurrent->name])->saveQuietly();
                }
                continue;
            }

            // Jika ketua_tim lama tidak lagi memegang tim ini (atau dihapus / turun role),
            // cari katim lain yang terdaftar di tim ini; jika tidak ada, kosongkan agar tampil "-".
            $replacement = $teamUsers->first(fn (User $u) => $u->role === 'katim');
            $nextKetua = $replacement?->name;

            if ($tim->ketua_tim !== $nextKetua) {
                $tim->forceFill(['ketua_tim' => $nextKetua])->saveQuietly();
            }
        }
    }

    /**
     * Saat ketua_tim diubah dari menu Master Tim Kerja, sinkronkan ke User terkait.
     */
    public function syncKetuaToUser(?string $ketuaName): void
    {
        $norm = self::normalizeKetuaName($ketuaName);
        if ($norm === '') {
            return;
        }

        $matched = User::where('tipe', 'organik')
            ->get()
            ->first(fn (User $u) => self::normalizeKetuaName($u->name) === $norm);

        if (!$matched) {
            return;
        }

        $currentIds = $matched->timKerjas()->pluck('tim_kerjas.id')->map(fn ($id) => (int) $id)->all();
        if ($matched->tim_kerja_id) {
            $currentIds[] = (int) $matched->tim_kerja_id;
        }
        $currentIds[] = (int) $this->id;
        $matched->syncTimKerjas($currentIds);

        if ($matched->role === 'organik') {
            $matched->forceFill(['role' => 'katim'])->saveQuietly();
        }
    }
}
