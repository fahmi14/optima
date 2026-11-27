<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Master Wilayah (Kecamatan, Desa, SLS, Sub-SLS dari GeoJSON; NKS dikosongkan)
        $this->call(MasterWilayahGeoJsonSeeder::class);

        // 2. Master Transport & Pengaturan Batas Maksimal
        $this->call(MasterTransportSeeder::class);

        // 3. Pertahankan Akun Admin Utama
        $wonosoboId = Kecamatan::where('kode', '3307090')
            ->orWhere('nama', 'like', '%Wonosobo%')
            ->value('id');

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'admin',
                'email' => 'admin@optima.local',
                'password' => Hash::make('admin'),
                'role' => 'admin',
                'tipe' => 'organik',
                'nip' => '198501012010011001',
                'jabatan' => 'Administrator Sistem (IPDS)',
                'kecamatan_id' => $wonosoboId,
                'kapasitas_maks' => 100,
            ]
        );

        // 4. Pegawai Organik dari Excel
        $this->call(PegawaiOrganikSeeder::class);

        // 5. Tim Kerja & Ketua Tim
        $this->call(TimKerjaSeeder::class);
    }
}
