<?php

namespace Database\Seeders;

use App\Models\TimKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

class TimKerjaSeeder extends Seeder
{
    public function run(): void
    {
        $teams = [
            ['kode' => 'DISEMINASI',  'nama' => 'Tim Diseminasi dan Pembinaan Statistik Sektoral', 'ketua_tim' => 'Anggit Mustika Rani SST'],
            ['kode' => 'IT',          'nama' => 'Tim IT dan Pengolahan',                           'ketua_tim' => 'Novi Hardianto SST'],
            ['kode' => 'DIST_HARGA',  'nama' => 'Tim Distribusi Harga',                            'ketua_tim' => 'Wahyu Setiadi S.ST, M.Ec.Dev'],
            ['kode' => 'DIST_KTIP',   'nama' => 'Tim Distribusi KTIP',                             'ketua_tim' => 'Astri Hardini SST'],
            ['kode' => 'PROD_INPEK',  'nama' => 'Tim Produksi Inpek',                              'ketua_tim' => 'Mujib Darmawan S.P'],
            ['kode' => 'PROD_TANI',   'nama' => 'Tim Produksi Pertanian',                          'ketua_tim' => 'Agus Raharjo SST'],
            ['kode' => 'SOS_NAKER',   'nama' => 'Tim Sosial Naker dan Kependudukan',               'ketua_tim' => 'Arif Priyono S.ST'],
            ['kode' => 'SOS_KESRA',   'nama' => 'Tim Sosial Kesra dan Hansos',                     'ketua_tim' => 'Wulandari S.ST, M.Stat'],
            ['kode' => 'NERWILIS',    'nama' => 'Tim Neraca Wilayah dan Analisis Statistik',       'ketua_tim' => 'Edi Trisnanto SST'],
            ['kode' => 'UMUM',        'nama' => 'Tim Administrasi Umum',                           'ketua_tim' => 'Agus Priyono SST'],
            ['kode' => 'KOLABORASI',  'nama' => 'Tim Kerja Kolaborasi',                            'ketua_tim' => 'Wahyu Setiadi S.ST, M.Ec.Dev'],
            ['kode' => 'SE2026',      'nama' => 'Tim Pelaksana Sensus Ekonomi 2026',               'ketua_tim' => 'Wahyu Setiadi S.ST, M.Ec.Dev'],
            ['kode' => 'SAKIP',       'nama' => 'Tim SAKIP',                                       'ketua_tim' => 'Agus Priyono SST'],
            ['kode' => 'ZI_WBBM',     'nama' => 'Tim ZI WBBK WBBM',                                'ketua_tim' => 'Astri Hardini SST'],
            ['kode' => 'DESA_CANTIK', 'nama' => 'Tim Desa Cantik',                                 'ketua_tim' => 'Wulandari S.ST, M.Stat'],
            ['kode' => 'HUMAS',       'nama' => 'Tim Humas',                                       'ketua_tim' => 'Satriyo Andro Wastoto A.Md'],
        ];

        $normalize = static function (string $name): string {
            $clean = strtolower(str_replace([',', '.'], ' ', $name));
            $clean = preg_replace('/\b(s\s*st|sst|s\s*p|sp|s\s*m|sm|s\s*si|ssi|s\s*kom|skom|s\s*e|se|a\s*md|amd|m\s*ec\s*dev|m\s*stat|m\s*si|m\s*m|drs)\b/i', ' ', $clean) ?? $clean;
            return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
        };

        $usersByNorm = User::where('tipe', 'organik')->get()->keyBy(fn (User $u) => $normalize($u->name));

        $synced = 0;
        foreach ($teams as $item) {
            $tim = TimKerja::updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama'], 'ketua_tim' => $item['ketua_tim']]
            );

            $ketuaUser = $usersByNorm->get($normalize($item['ketua_tim']));
            if ($ketuaUser) {
                $updates = ['tim_kerja_id' => $ketuaUser->tim_kerja_id ?? $tim->id];
                if ($ketuaUser->role !== 'admin') {
                    $updates['role'] = 'katim';
                }
                $ketuaUser->update($updates);
            }

            $synced++;
        }

        $this->command?->info("TimKerjaSeeder selesai: {$synced} tim kerja disinkronkan.");
    }
}
