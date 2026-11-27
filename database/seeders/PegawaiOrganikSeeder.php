<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PegawaiOrganikSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'data_pegawai.xlsx');
        if (!is_file($path)) {
            $fallback = 'C:' . DIRECTORY_SEPARATOR . 'laragon' . DIRECTORY_SEPARATOR . 'www' . DIRECTORY_SEPARATOR . 'optima' . DIRECTORY_SEPARATOR . 'data_pegawai.xlsx';
            if (is_file($fallback)) {
                $path = $fallback;
            } else {
                $this->command?->error("File Excel tidak ditemukan di: {$path}");
                return;
            }
        }

        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        $defaultKecamatanId = Kecamatan::where('kode', '3307100')
            ->orWhere('nama', 'like', '%Wonosobo%')
            ->value('id');

        $count = 0;
        $defaultPassword = Hash::make('123456');

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 1) {
                continue; // Skip header
            }

            $nip = trim((string) ($row['B'] ?? ''));
            $name = trim((string) ($row['C'] ?? ''));
            $email = strtolower(trim((string) ($row['D'] ?? '')));
            $jabatan = trim((string) ($row['E'] ?? ''));
            $noHpRaw = trim((string) ($row['F'] ?? ''));
            $hakAkses = strtolower(trim((string) ($row['G'] ?? '')));
            $golongan = trim((string) ($row['H'] ?? ''));
            $pangkat = trim((string) ($row['I'] ?? ''));
            $nipLama = trim((string) ($row['J'] ?? ''));

            if ($name === '' || $email === '') {
                continue;
            }

            $noHp = ($noHpRaw === '' || $noHpRaw === '-') ? null : $noHpRaw;
            $nipVal = ($nip === '' || $nip === '-') ? null : $nip;
            $nipLamaVal = ($nipLama === '' || $nipLama === '-') ? null : $nipLama;

            $pangkatGolongan = null;
            if ($pangkat !== '' && $golongan !== '') {
                $pangkatGolongan = "{$pangkat} ({$golongan})";
            } elseif ($pangkat !== '') {
                $pangkatGolongan = $pangkat;
            } elseif ($golongan !== '') {
                $pangkatGolongan = $golongan;
            }

            $role = match (true) {
                str_contains($hakAkses, 'admin') => 'admin',
                str_contains($hakAkses, 'pimpinan') || str_contains($hakAkses, 'kepala') || strtolower($jabatan) === 'kepala' => 'pimpinan',
                str_contains($hakAkses, 'katim') || str_contains($hakAkses, 'ketua') => 'katim',
                str_contains($hakAkses, 'keuangan') => 'keuangan',
                default => 'organik',
            };

            $existing = User::where('email', $email)
                ->when($nipVal, fn ($q) => $q->orWhere('nip', $nipVal))
                ->first();

            if ($existing) {
                $existing->update([
                    'name' => $name,
                    'email' => $email,
                    'role' => in_array($existing->role, ['admin', 'katim', 'pimpinan', 'keuangan'], true) ? $existing->role : $role,
                    'tipe' => 'organik',
                    'nip' => $nipVal,
                    'nip_lama' => $nipLamaVal,
                    'jabatan' => $jabatan !== '' ? $jabatan : $existing->jabatan,
                    'pangkat_golongan' => $pangkatGolongan ?? $existing->pangkat_golongan,
                    'no_hp' => $noHp ?? $existing->no_hp,
                    'kecamatan_id' => $existing->kecamatan_id ?? $defaultKecamatanId,
                ]);
            } else {
                $baseUsername = Str::before($email, '@');
                $username = $baseUsername;
                $suffix = 1;
                while (User::where('username', $username)->exists()) {
                    $username = $baseUsername . $suffix;
                    $suffix++;
                }

                User::create([
                    'name' => $name,
                    'username' => $username,
                    'email' => $email,
                    'password' => $defaultPassword,
                    'role' => $role,
                    'tipe' => 'organik',
                    'nip' => $nipVal,
                    'nip_lama' => $nipLamaVal,
                    'jabatan' => $jabatan !== '' ? $jabatan : null,
                    'pangkat_golongan' => $pangkatGolongan,
                    'no_hp' => $noHp,
                    'kapasitas_maks' => 100,
                    'kecamatan_id' => $defaultKecamatanId,
                ]);
            }

            $count++;
        }

        $this->command?->info("PegawaiOrganikSeeder selesai: {$count} pegawai organik disinkronkan.");
    }
}
