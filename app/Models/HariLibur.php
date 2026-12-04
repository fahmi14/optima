<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    protected $fillable = [
        'tanggal',
        'nama',
        'jenis',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /**
     * Peta tanggal merah ['Y-m-d' => ['nama' => ..., 'jenis' => ...]].
     *
     * @return array<string, array{nama: string, jenis: string}>
     */
    public static function mapByDate(?int $year = null): array
    {
        return self::query()
            ->when($year !== null, fn ($q) => $q->whereYear('tanggal', $year))
            ->orderBy('tanggal')
            ->get(['tanggal', 'nama', 'jenis'])
            ->mapWithKeys(fn (self $h) => [
                $h->tanggal->format('Y-m-d') => [
                    'nama' => $h->nama,
                    'jenis' => $h->jenis,
                ],
            ])
            ->all();
    }

    public static function holidayLabel(Carbon|string $date, ?array $holidayMap = null): ?string
    {
        $c = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);
        $key = $c->format('Y-m-d');

        if ($holidayMap !== null) {
            if (isset($holidayMap[$key])) {
                $prefix = $holidayMap[$key]['jenis'] === 'cuti_bersama' ? 'Cuti Bersama' : 'Libur Nasional';
                return "{$prefix}: {$holidayMap[$key]['nama']}";
            }
        } else {
            $row = self::whereDate('tanggal', $key)->first();
            if ($row) {
                $prefix = $row->jenis === 'cuti_bersama' ? 'Cuti Bersama' : 'Libur Nasional';
                return "{$prefix}: {$row->nama}";
            }
        }

        if ($c->isSaturday()) {
            return 'Hari Libur (Sabtu)';
        }
        if ($c->isSunday()) {
            return 'Hari Libur (Minggu)';
        }

        return null;
    }

    public static function isHoliday(Carbon|string $date, ?array $holidayMap = null): bool
    {
        return self::holidayLabel($date, $holidayMap) !== null;
    }
}
