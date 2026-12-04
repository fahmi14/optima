<?php

namespace Database\Seeders;

use App\Models\HariLibur;
use Illuminate\Database\Seeder;

class HariLiburSeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            // 2026 (Libur Nasional & Cuti Bersama)
            ['2026-01-01', 'Tahun Baru 2026 Masehi', 'nasional'],
            ['2026-01-16', 'Isra Mikraj Nabi Muhammad SAW', 'nasional'],
            ['2026-02-16', 'Cuti Bersama Tahun Baru Imlek 2577', 'cuti_bersama'],
            ['2026-02-17', 'Tahun Baru Imlek 2577 Kongzili', 'nasional'],
            ['2026-03-18', 'Cuti Bersama Hari Suci Nyepi', 'cuti_bersama'],
            ['2026-03-19', 'Hari Suci Nyepi Tahun Baru Saka 1948', 'nasional'],
            ['2026-03-20', 'Cuti Bersama Hari Raya Idulfitri 1447 H', 'cuti_bersama'],
            ['2026-03-21', 'Hari Raya Idulfitri 1447 H', 'nasional'],
            ['2026-03-22', 'Hari Raya Idulfitri 1447 H', 'nasional'],
            ['2026-03-23', 'Cuti Bersama Hari Raya Idulfitri 1447 H', 'cuti_bersama'],
            ['2026-03-24', 'Cuti Bersama Hari Raya Idulfitri 1447 H', 'cuti_bersama'],
            ['2026-04-03', 'Wafat Yesus Kristus', 'nasional'],
            ['2026-04-05', 'Kebangkitan Yesus Kristus (Paskah)', 'nasional'],
            ['2026-05-01', 'Hari Buruh Internasional', 'nasional'],
            ['2026-05-14', 'Kenaikan Yesus Kristus', 'nasional'],
            ['2026-05-15', 'Cuti Bersama Kenaikan Yesus Kristus', 'cuti_bersama'],
            ['2026-05-27', 'Hari Raya Iduladha 1447 H', 'nasional'],
            ['2026-05-28', 'Cuti Bersama Hari Raya Iduladha 1447 H', 'cuti_bersama'],
            ['2026-05-31', 'Hari Raya Waisak 2570 BE', 'nasional'],
            ['2026-06-01', 'Hari Lahir Pancasila', 'nasional'],
            ['2026-06-16', 'Tahun Baru Islam 1448 H', 'nasional'],
            ['2026-08-17', 'Hari Proklamasi Kemerdekaan RI', 'nasional'],
            ['2026-08-25', 'Maulid Nabi Muhammad SAW', 'nasional'],
            ['2026-12-24', 'Cuti Bersama Hari Raya Natal', 'cuti_bersama'],
            ['2026-12-25', 'Hari Raya Natal', 'nasional'],

            // 2027 (Libur Nasional)
            ['2027-01-01', 'Tahun Baru 2027 Masehi', 'nasional'],
            ['2027-01-05', 'Isra Mikraj Nabi Muhammad SAW', 'nasional'],
            ['2027-02-06', 'Tahun Baru Imlek 2578 Kongzili', 'nasional'],
            ['2027-03-09', 'Hari Suci Nyepi Tahun Baru Saka 1949', 'nasional'],
            ['2027-03-10', 'Hari Raya Idulfitri 1448 H', 'nasional'],
            ['2027-03-11', 'Hari Raya Idulfitri 1448 H', 'nasional'],
            ['2027-03-26', 'Wafat Yesus Kristus', 'nasional'],
            ['2027-05-01', 'Hari Buruh Internasional', 'nasional'],
            ['2027-05-06', 'Kenaikan Yesus Kristus', 'nasional'],
            ['2027-05-17', 'Hari Raya Iduladha 1448 H', 'nasional'],
            ['2027-05-20', 'Hari Raya Waisak 2571 BE', 'nasional'],
            ['2027-06-01', 'Hari Lahir Pancasila', 'nasional'],
            ['2027-06-06', 'Tahun Baru Islam 1449 H', 'nasional'],
            ['2027-08-15', 'Maulid Nabi Muhammad SAW', 'nasional'],
            ['2027-08-17', 'Hari Proklamasi Kemerdekaan RI', 'nasional'],
            ['2027-12-25', 'Hari Raya Natal', 'nasional'],
        ];

        foreach ($holidays as [$tgl, $nama, $jenis]) {
            HariLibur::updateOrCreate(
                ['tanggal' => $tgl],
                ['nama' => $nama, 'jenis' => $jenis]
            );
        }
    }
}
