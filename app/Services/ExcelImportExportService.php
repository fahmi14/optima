<?php

namespace App\Services;

use App\Models\AlokasiKepka;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MasterKegiatan;
use App\Models\MasterMitra;
use App\Models\MitraKepka;
use App\Models\Nks;
use App\Models\Penugasan;
use App\Models\PeriodeKegiatan;
use App\Models\Sls;
use App\Models\SubKegiatan;
use App\Models\SubSls;
use App\Models\TimKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExcelImportExportService
{
    public function __construct(
        private readonly TransportValidationService $transportService
    ) {}

    public function downloadTemplateOrganik(): StreamedResponse
    {
        $timKerjaRows = TimKerja::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (TimKerja $t) => [$t->id, $t->kode ?? '-', $t->nama, $t->ketua_tim ?? '-'])
            ->all();
        $sampleTimId = $timKerjaRows[0][0] ?? 1;

        $headers = [
            'nip', 'nama_lengkap', 'email', 'jabatan', 'pangkat_golongan',
            'no_hp', 'alamat', 'id_tim_kerja', 'kapasitas_maks_poin', 'password_default',
        ];
        $samples = [
            ['199001012015011001', 'Andi Pratama, S.ST', 'andi.pratama@bps.go.id', 'Statistisi Ahli Pertama', 'Penata Muda Tk. I / III/b', '081234567890', 'Jl. Jend. Sudirman No. 12, Wonosobo', $sampleTimId, 100, 'bps3307'],
            ['199205122018022002', 'Siti Nurhaliza, S.Tr.Stat', 'siti.nur@bps.go.id', 'Pranata Komputer Ahli Pertama', 'Penata Muda / III/a', '085612345678', 'Perum Purnamandala, Kertek', $sampleTimId, 100, 'bps3307'],
        ];

        return $this->streamMultiSheetExcel('template_pegawai_organik.xlsx', [
            [
                'title' => 'Template Organik',
                'headers' => $headers,
                'rows' => $samples,
                'headerRgb' => '1E293B',
            ],
            [
                'title' => 'Info_Tim_Kerja',
                'headers' => ['id_tim_kerja', 'kode_tim', 'nama_tim_kerja', 'ketua_tim'],
                'rows' => $timKerjaRows,
                'headerRgb' => '047857',
            ],
        ]);
    }

    public function downloadTemplateMitra(): StreamedResponse
    {
        $headers = [
            'Nama Lengkap', 'Alamat Detail', 'Alamat Provinsi', 'Alamat Kab/Kota',
            'Alamat Kecamatan', 'Alamat Desa/Kel', 'Tempat, Tanggal Lahir', 'Umur',
            'Jenis Kelamin', 'Status Kawin', 'Pendidikan', 'Pekerjaan',
            'Deskripsi Pekerjaan Lain', 'Terikat Kontrak KLDI Lain', 'Nama KLDI',
            'Keterangan KLDI', 'No Telp', 'SOBAT ID', 'Email',
        ];
        $samples = [
            [
                'Ratna Susanti', 'Gosono 02/07', '(33) JAWA TENGAH', '(07) WONOSOBO',
                '(080) KERTEK', '(007) KARANGLUHUR', 'WONOSOBO, 04 Mei 2001', 25,
                'Pr', '(1) Belum Kawin', 'Tamat SMA/Sederajat', 'Wiraswasta',
                '', 'Tidak', '', '', '+62 838-4381-3542', '330723110171', 'ratnarizqyana24@gmail.com',
            ],
        ];

        return $this->streamExcel('template_mitra_kepka.xlsx', 'Template Mitra KEPKA', $headers, $samples);
    }

    public function downloadTemplateKegiatan(): StreamedResponse
    {
        $timKerjaRows = TimKerja::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (TimKerja $t) => [$t->id, $t->kode ?? '-', $t->nama, $t->ketua_tim ?? '-'])
            ->all();
        $sampleTimId = $timKerjaRows[0][0] ?? 1;

        $headers = [
            'id_tim_kerja', 'nama_master_kegiatan', 'tahun', 'nama_periode',
            'tgl_mulai_periode', 'tgl_selesai_periode', 'pagu_transport',
            'nama_sub_kegiatan', 'jenis_tahapan', 'deadline_tahapan',
        ];
        $samples = [
            [$sampleTimId, 'Susenas 2027', 2027, 'Periode Maret', '2027-03-01', '2027-03-31', 25000000, 'Updating Rumah Tangga', 'Persiapan', '2027-03-10'],
            [$sampleTimId, 'Susenas 2027', 2027, 'Periode Maret', '2027-03-01', '2027-03-31', 25000000, 'Pendataan Lapangan', 'Pelaksanaan', '2027-03-25'],
            [$sampleTimId, 'Susenas 2027', 2027, 'Periode Maret', '2027-03-01', '2027-03-31', 25000000, 'Pengolahan & Anomali', 'Pengolahan', '2027-03-30'],
        ];

        $jenisTahapanRows = [
            ['Persiapan', 'Tahapan persiapan kegiatan, rekrutmen, pelatihan, atau perlengkapan'],
            ['Pelaksanaan', 'Tahapan pelaksanaan pendataan lapangan atau pengawasan'],
            ['Monev', 'Tahapan monitoring dan evaluasi kegiatan'],
            ['Pengolahan', 'Tahapan entri, editing, coding, dan pengolahan data'],
            ['Diseminasi', 'Tahapan diseminasi hasil dan penyusunan laporan'],
            ['Lapangan', 'Alias tahapan lapangan (legacy)'],
            ['Teknis', 'Alias tahapan teknis (legacy)'],
            ['Administrasi', 'Alias tahapan administrasi (legacy)'],
        ];

        return $this->streamMultiSheetExcel('template_kegiatan_tahapan.xlsx', [
            [
                'title' => 'Template Kegiatan',
                'headers' => $headers,
                'rows' => $samples,
                'headerRgb' => '1E293B',
            ],
            [
                'title' => 'Info_Jenis_Tahapan',
                'headers' => ['jenis_tahapan', 'keterangan'],
                'rows' => $jenisTahapanRows,
                'headerRgb' => '0369A1',
            ],
            [
                'title' => 'Info_Tim_Kerja',
                'headers' => ['id_tim_kerja', 'kode_tim', 'nama_tim_kerja', 'ketua_tim'],
                'rows' => $timKerjaRows,
                'headerRgb' => '047857',
            ],
        ]);
    }

    public function downloadTemplatePenugasan(string $level = 'kecamatan', ?PeriodeKegiatan $periode = null): StreamedResponse
    {
        if (!in_array($level, ['kecamatan', 'desa', 'sls', 'sub_sls', 'nks'], true)) {
            $level = 'kecamatan';
        }

        $headers = [
            'id_mitra',
            'id_pegawai',
            'id_wilayah',
            'target_volume',
            'satuan_volume',
        ];

        $mitraRows = User::query()
            ->where('tipe', 'mitra')
            ->with('masterMitra:id,user_id,sobat_id,alamat_kecamatan')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                $u->id,
                $u->masterMitra?->sobat_id ?? $u->id_sobat ?? '-',
                $u->name,
                $u->masterMitra?->alamat_kecamatan ?? '-',
            ])
            ->all();

        $pegawaiRows = User::query()
            ->where('tipe', 'organik')
            ->with('timKerja:id,nama')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                $u->id,
                $u->nip ?? '-',
                $u->name,
                $u->timKerja?->nama ?? '-',
            ])
            ->all();

        [$wilayahHeaders, $wilayahRows] = $this->buildWilayahSheetData($level);

        $sampleMitraId = $mitraRows[0][0] ?? 1;
        $samplePegawaiId = $pegawaiRows[0][0] ?? 2;
        $sampleWilayahId = $wilayahRows[0][0] ?? 1;

        $samples = [
            [$sampleMitraId, '', $sampleWilayahId, 10, 'Dokumen'],
            ['', $samplePegawaiId, $sampleWilayahId, 5, 'Ruta'],
        ];

        $sheets = [
            [
                'title' => 'Template Penugasan',
                'headers' => $headers,
                'rows' => $samples,
                'headerRgb' => '1E293B',
            ],
            [
                'title' => 'Master_Wilayah',
                'headers' => $wilayahHeaders,
                'rows' => $wilayahRows,
                'headerRgb' => '4F46E5',
            ],
            [
                'title' => 'Info_Mitra',
                'headers' => ['id_mitra', 'sobat_id', 'nama_mitra', 'kecamatan_domisili'],
                'rows' => $mitraRows,
                'headerRgb' => '0369A1',
            ],
            [
                'title' => 'Info_Pegawai',
                'headers' => ['id_pegawai', 'nip', 'nama_pegawai', 'tim_kerja'],
                'rows' => $pegawaiRows,
                'headerRgb' => '047857',
            ],
        ];

        return $this->streamMultiSheetExcel("template_penugasan_{$level}.xlsx", $sheets);
    }

    public function importOrganik(UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $allTims = TimKerja::all();
        $timById = $allTims->keyBy('id');
        $timByName = $allTims->keyBy(fn ($t) => mb_strtolower(trim($t->nama)));

        $success = 0;
        $errors = [];

        foreach ($rows as $rowNum => $row) {
            $nip = trim((string) ($row['nip'] ?? ''));
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));
            $jabatan = trim((string) ($row['jabatan'] ?? ''));
            $pangkat = trim((string) ($row['pangkat_golongan'] ?? ''));
            $noHp = trim((string) ($row['no_hp'] ?? ''));
            $alamat = trim((string) ($row['alamat'] ?? ''));
            $idTimRaw = trim((string) ($row['id_tim_kerja'] ?? ''));
            $namaTim = trim((string) ($row['nama_tim_kerja'] ?? ''));
            $kapasitas = (int) ($row['kapasitas_maks_poin'] ?? 100);
            $password = trim((string) ($row['password_default'] ?? 'bps3307'));

            if ($nama === '' || $email === '' || $nip === '') {
                $errors[] = "Baris {$rowNum}: NIP, nama_lengkap, dan email wajib diisi.";
                continue;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Baris {$rowNum}: Format email '{$email}' tidak valid.";
                continue;
            }

            $tim = $this->resolveTimKerja($idTimRaw, $namaTim, $timById, $timByName);
            if (($idTimRaw !== '' || $namaTim !== '') && !$tim) {
                $label = $idTimRaw !== '' ? "ID {$idTimRaw}" : "'{$namaTim}'";
                $errors[] = "Baris {$rowNum}: Tim Kerja {$label} tidak ditemukan.";
                continue;
            }

            try {
                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $nama,
                        'username' => $nip,
                        'password' => Hash::make($password ?: 'bps3307'),
                        'role' => 'organik',
                        'tipe' => 'organik',
                        'nip' => $nip,
                        'jabatan' => $jabatan ?: null,
                        'pangkat_golongan' => $pangkat ?: null,
                        'no_hp' => $noHp ?: null,
                        'alamat' => $alamat ?: null,
                        'tim_kerja_id' => $tim?->id,
                        'kapasitas_maks' => $kapasitas > 0 ? $kapasitas : 100,
                    ]
                );
                $success++;
            } catch (Throwable $e) {
                $errors[] = "Baris {$rowNum}: Gagal menyimpan ({$e->getMessage()}).";
            }
        }

        return ['success_count' => $success, 'errors' => $errors];
    }

    public function importMitra(UploadedFile $file, ?int $tahun = null): array
    {
        @ini_set('max_execution_time', '300');
        $tahun = $tahun ?: (int) date('Y');

        $rows = $this->readRows($file);
        $kecMap = Kecamatan::all()->keyBy(fn ($k) => mb_strtolower(trim($k->nama)));
        $defaultPasswordHash = Hash::make('bps3307');

        $success = 0;
        $errors = [];

        foreach ($rows as $rowNum => $row) {
            $nama = trim((string) ($row['nama lengkap'] ?? $row['nama_mitra'] ?? ''));
            $sobatId = trim((string) ($row['sobat id'] ?? $row['id_sobat'] ?? ''));
            $emailRaw = trim((string) ($row['email'] ?? $row['email_atau_username'] ?? ''));
            $noTelp = trim((string) ($row['no telp'] ?? $row['no_hp'] ?? ''));
            $kecRaw = trim((string) ($row['alamat kecamatan'] ?? $row['kecamatan_domisili'] ?? ''));

            if ($nama === '') {
                $errors[] = "Baris {$rowNum}: Nama Lengkap wajib diisi.";
                continue;
            }

            if ($emailRaw === '' && $sobatId === '') {
                $errors[] = "Baris {$rowNum} ({$nama}): Email atau SOBAT ID harus terisi salah satu.";
                continue;
            }

            // Normalisasi format "(080) KERTEK" -> "kertek"
            $kecClean = trim((string) preg_replace('/^\(\d+\)\s*/', '', $kecRaw));
            $kec = $kecClean !== '' ? $kecMap->get(mb_strtolower($kecClean)) : null;

            $isEmail = filter_var($emailRaw, FILTER_VALIDATE_EMAIL) !== false;
            $email = $isEmail ? mb_strtolower($emailRaw) : ($sobatId !== '' ? "{$sobatId}@mitra.bps3307.local" : mb_strtolower(preg_replace('/[^a-z0-9]/i', '', $nama)) . "{$rowNum}@mitra.bps3307.local");

            try {
                $user = User::where('email', $email)->first();
                if (!$user && $sobatId !== '') {
                    $user = User::where('id_sobat', $sobatId)->first();
                }

                if (!$user) {
                    $user = new User();
                    $user->email = $email;
                    $user->password = $defaultPasswordHash;
                    $user->role = 'mitra';
                    $user->tipe = 'mitra';
                    $user->kapasitas_maks = 100;
                }

                $user->name = $nama;
                $user->id_sobat = $sobatId !== '' ? $sobatId : $user->id_sobat;
                $user->no_hp = $noTelp !== '' ? $noTelp : $user->no_hp;
                $user->alamat = trim((string) ($row['alamat detail'] ?? '')) ?: $user->alamat;
                $user->kecamatan_id = $kec?->id ?? $user->kecamatan_id;
                $user->username = $user->username ?: ($sobatId !== '' ? $sobatId : null);
                $user->save();

                $umurRaw = trim((string) ($row['umur'] ?? ''));

                $mitraPayload = [
                    'user_id' => $user->id,
                    'sobat_id' => $sobatId !== '' ? $sobatId : null,
                    'nama_lengkap' => $nama,
                    'posisi' => trim((string) ($row['posisi'] ?? '')) ?: null,
                    'status_seleksi' => trim((string) ($row['status seleksi'] ?? '')) ?: null,
                    'alamat_detail' => trim((string) ($row['alamat detail'] ?? '')) ?: null,
                    'alamat_provinsi' => trim((string) ($row['alamat provinsi'] ?? '')) ?: null,
                    'alamat_kab' => trim((string) ($row['alamat kab/kota'] ?? '')) ?: null,
                    'alamat_kecamatan' => $kecRaw !== '' ? $kecRaw : null,
                    'alamat_desa' => trim((string) ($row['alamat desa/kel'] ?? '')) ?: null,
                    'ttl' => trim((string) ($row['tempat, tanggal lahir'] ?? '')) ?: null,
                    'umur' => is_numeric($umurRaw) ? (int) $umurRaw : null,
                    'jenis_kelamin' => trim((string) ($row['jenis kelamin'] ?? '')) ?: null,
                    'status_kawin' => trim((string) ($row['status kawin'] ?? '')) ?: null,
                    'pendidikan' => trim((string) ($row['pendidikan'] ?? '')) ?: null,
                    'pekerjaan' => trim((string) ($row['pekerjaan'] ?? '')) ?: null,
                    'deskripsi_pekerjaan_lain' => trim((string) ($row['deskripsi pekerjaan lain'] ?? '')) ?: null,
                    'terikat_kldi' => trim((string) ($row['terikat kontrak kldi lain'] ?? '')) ?: null,
                    'nama_kldi' => trim((string) ($row['nama kldi'] ?? '')) ?: null,
                    'keterangan_kldi' => trim((string) ($row['keterangan kldi'] ?? '')) ?: null,
                    'no_telp' => $noTelp !== '' ? $noTelp : null,
                    'email' => $emailRaw !== '' ? $emailRaw : $email,
                ];

                // Normalisasi: jika sobat_id sama, cukup update/pakai 1 record di master_mitras
                $masterMitra = $sobatId !== ''
                    ? MasterMitra::updateOrCreate(['sobat_id' => $sobatId], $mitraPayload)
                    : MasterMitra::updateOrCreate(['user_id' => $user->id], $mitraPayload);

                // Hubungkan ke alokasi_kepkas (id_mitra & tahun) tanpa duplikasi
                AlokasiKepka::firstOrCreate([
                    'id_mitra' => $masterMitra->id,
                    'tahun' => $tahun,
                ]);

                $success++;
            } catch (Throwable $e) {
                $errors[] = "Baris {$rowNum} ({$nama}): Gagal menyimpan ({$e->getMessage()}).";
            }
        }

        return ['success_count' => $success, 'errors' => $errors];
    }

    public function importKegiatan(UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $allTims = TimKerja::all();
        $timById = $allTims->keyBy('id');
        $timByName = $allTims->keyBy(fn ($t) => mb_strtolower(trim($t->nama)));

        $success = 0;
        $errors = [];

        foreach ($rows as $rowNum => $row) {
            $idTimRaw = trim((string) ($row['id_tim_kerja'] ?? ''));
            $namaTim = trim((string) ($row['nama_tim_kerja'] ?? ''));
            $namaMaster = trim((string) ($row['nama_master_kegiatan'] ?? ''));
            $tahun = (int) ($row['tahun'] ?? date('Y'));
            $namaPeriode = trim((string) ($row['nama_periode'] ?? ''));
            $tglMulai = $this->parseDate($row['tgl_mulai_periode'] ?? null);
            $tglSelesai = $this->parseDate($row['tgl_selesai_periode'] ?? null);
            $pagu = (float) ($row['pagu_transport'] ?? 0);
            $namaSub = trim((string) ($row['nama_sub_kegiatan'] ?? ''));
            $jenis = trim((string) ($row['jenis_tahapan'] ?? 'Pelaksanaan'));
            $deadline = $this->parseDate($row['deadline_tahapan'] ?? null);

            $tim = $this->resolveTimKerja($idTimRaw, $namaTim, $timById, $timByName);
            if (!$tim) {
                $label = $idTimRaw !== '' ? "ID {$idTimRaw}" : "'{$namaTim}'";
                $errors[] = "Baris {$rowNum}: Tim Kerja {$label} tidak ditemukan.";
                continue;
            }

            if ($namaMaster === '' || $namaPeriode === '' || $namaSub === '' || !$tglMulai || !$tglSelesai) {
                $errors[] = "Baris {$rowNum}: Master kegiatan, periode, tanggal periode, dan nama sub-kegiatan wajib diisi.";
                continue;
            }

            $validJenis = ['Persiapan', 'Pelaksanaan', 'Monev', 'Pengolahan', 'Diseminasi', 'Teknis', 'Lapangan', 'Administrasi'];
            if (!in_array($jenis, $validJenis, true)) {
                $errors[] = "Baris {$rowNum}: jenis_tahapan '{$jenis}' harus salah satu dari: " . implode(', ', $validJenis) . '.';
                continue;
            }

            try {
                DB::transaction(function () use ($tim, $namaMaster, $tahun, $namaPeriode, $tglMulai, $tglSelesai, $pagu, $namaSub, $jenis, $deadline) {
                    $master = MasterKegiatan::firstOrCreate(
                        [
                            'tim_kerja_id' => $tim->id,
                            'nama' => $namaMaster,
                            'tahun' => $tahun,
                        ]
                    );

                    $periode = PeriodeKegiatan::firstOrCreate(
                        [
                            'master_kegiatan_id' => $master->id,
                            'nama_periode' => $namaPeriode,
                        ],
                        [
                            'tgl_mulai' => $tglMulai,
                            'tgl_selesai' => $tglSelesai,
                            'pagu_transport' => $pagu,
                        ]
                    );

                    $urutan = $periode->subKegiatans()->count() + 1;
                    SubKegiatan::firstOrCreate(
                        [
                            'periode_kegiatan_id' => $periode->id,
                            'nama' => $namaSub,
                        ],
                        [
                            'jenis_tahapan' => $jenis,
                            'deadline_tahapan' => $deadline,
                            'urutan' => $urutan,
                        ]
                    );
                });
                $success++;
            } catch (Throwable $e) {
                $errors[] = "Baris {$rowNum}: Gagal menyimpan ({$e->getMessage()}).";
            }
        }

        return ['success_count' => $success, 'errors' => $errors];
    }

    public function importPenugasan(UploadedFile $file, PeriodeKegiatan $periode, ?int $defaultSubId = null, ?string $defaultLevel = null): array
    {
        $rows = $this->readRows($file);
        $subsById = $periode->subKegiatans()->get()->keyBy('id');
        $subsByName = $subsById->keyBy(fn ($s) => mb_strtolower(trim($s->nama)));
        $defaultSub = $defaultSubId ? $subsById->get($defaultSubId) : null;
        $kecMap = Kecamatan::all()->keyBy(fn ($k) => mb_strtolower(trim($k->nama)));

        $success = 0;
        $errors = [];

        foreach ($rows as $rowNum => $row) {
            $idSubRaw = trim((string) ($row['id_sub_kegiatan'] ?? ''));
            $namaSub = trim((string) ($row['nama_sub_kegiatan'] ?? ''));

            $sub = null;
            if ($idSubRaw !== '' && is_numeric($idSubRaw)) {
                $sub = $subsById->get((int) $idSubRaw);
            } elseif ($namaSub !== '') {
                $sub = $subsByName->get(mb_strtolower($namaSub));
            } elseif ($defaultSub) {
                $sub = $defaultSub;
            }

            if (!$sub) {
                $errors[] = "Baris {$rowNum}: Tahapan (id_sub_kegiatan / nama_sub_kegiatan) tidak ditemukan pada periode {$periode->nama_periode}.";
                continue;
            }

            $idMitraRaw = trim((string) ($row['id_mitra'] ?? ''));
            $idPegawaiRaw = trim((string) ($row['id_pegawai'] ?? ''));
            $identitas = trim((string) ($row['nip_atau_id_sobat'] ?? ''));

            $user = null;
            if ($idMitraRaw !== '') {
                $user = User::where('tipe', 'mitra')
                    ->where(function ($q) use ($idMitraRaw) {
                        if (is_numeric($idMitraRaw)) {
                            $q->where('id', (int) $idMitraRaw)->orWhere('id_sobat', $idMitraRaw);
                        } else {
                            $q->where('id_sobat', $idMitraRaw);
                        }
                        $q->orWhereHas('masterMitra', fn ($mq) => $mq->where('sobat_id', $idMitraRaw));
                    })
                    ->first();
            } elseif ($idPegawaiRaw !== '') {
                $user = User::where('tipe', 'organik')
                    ->where(function ($q) use ($idPegawaiRaw) {
                        if (is_numeric($idPegawaiRaw)) {
                            $q->where('id', (int) $idPegawaiRaw)->orWhere('nip', $idPegawaiRaw);
                        } else {
                            $q->where('nip', $idPegawaiRaw);
                        }
                    })
                    ->first();
            } elseif ($identitas !== '') {
                $user = User::where('nip', $identitas)
                    ->orWhere('id_sobat', $identitas)
                    ->orWhere('email', $identitas)
                    ->orWhere('username', $identitas)
                    ->first();
            }

            if (!$user) {
                $errors[] = "Baris {$rowNum}: Petugas tidak ditemukan (isi id_mitra atau id_pegawai sesuai sheet Info_Mitra / Info_Pegawai).";
                continue;
            }

            $targetVol = max(1, (int) ($row['target_volume'] ?? 1));
            $satuan = trim((string) ($row['satuan_volume'] ?? 'Dokumen')) ?: 'Dokumen';
            $jamPerSatuan = isset($row['estimasi_jam_per_satuan']) && is_numeric($row['estimasi_jam_per_satuan'])
                ? (float) $row['estimasi_jam_per_satuan']
                : ((float) ($sub->estimasi_jam_per_satuan ?: 1));
            $honorSatuan = (float) ($sub->honor_per_satuan ?: 0);
            $estimasiJamTotal = round($jamPerSatuan * $targetVol, 2);
            $honorTotal = round($honorSatuan * $targetVol, 2);

            $level = $defaultLevel ?: ($sub->level_wilayah ?: 'kecamatan');
            $idWilayahRaw = trim((string) ($row['id_wilayah'] ?? ''));
            $wilayahList = [];
            $resolvedKecId = null;

            if ($idWilayahRaw !== '') {
                $resolved = $this->resolveWilayahByIdOrCode($level, $idWilayahRaw);
                if (!$resolved) {
                    $errors[] = "Baris {$rowNum}: id_wilayah '{$idWilayahRaw}' tidak ditemukan pada Master Wilayah ({$level}).";
                    continue;
                }
                $wilayahList[] = $resolved['value'];
                $resolvedKecId = $resolved['kecamatan_id'];
            }

            $deadline = $this->parseDate($row['deadline_tugas'] ?? null);
            $dapatTransport = mb_strtolower(trim((string) ($row['dapat_transport'] ?? 'tidak')));
            $kecNama = trim((string) ($row['kecamatan_tujuan'] ?? ''));
            $tglRaw = trim((string) ($row['tgl_tugas_transport'] ?? ''));
            $nominal = (float) ($row['nominal_transport_per_hari'] ?? 0);

            $kec = $kecNama !== '' ? $kecMap->get(mb_strtolower($kecNama)) : null;
            if ($kecNama !== '' && !$kec) {
                $errors[] = "Baris {$rowNum}: Kecamatan '{$kecNama}' tidak ditemukan.";
                continue;
            }

            $bobot = (int) round($estimasiJamTotal);

            $needTransport = in_array($dapatTransport, ['ya', 'yes', '1', 'true'], true);
            $dates = [];
            if ($needTransport) {
                if ($tglRaw === '') {
                    $errors[] = "Baris {$rowNum}: tgl_tugas_transport wajib diisi jika dapat_transport = Ya.";
                    continue;
                }
                foreach (explode(',', $tglRaw) as $part) {
                    $parsed = $this->parseDate(trim($part));
                    if (!$parsed) {
                        $errors[] = "Baris {$rowNum}: Format tanggal transport '{$part}' tidak valid (gunakan YYYY-MM-DD).";
                        continue 2;
                    }
                    $dates[] = $parsed;
                }
            }

            try {
                DB::transaction(function () use ($sub, $user, $kec, $resolvedKecId, $level, $wilayahList, $targetVol, $satuan, $bobot, $estimasiJamTotal, $honorSatuan, $honorTotal, $deadline, $needTransport, $dates, $nominal) {
                    $finalKecId = $resolvedKecId ?? $kec?->id ?? $user->kecamatan_id;
                    $penugasan = Penugasan::create([
                        'sub_kegiatan_id' => $sub->id,
                        'user_id' => $user->id,
                        'kecamatan_id' => $finalKecId,
                        'level_wilayah' => $level,
                        'wilayah_tugas' => $wilayahList,
                        'target_volume' => $targetVol,
                        'satuan_volume' => $satuan,
                        'bobot_poin' => $bobot,
                        'estimasi_jam_total' => $estimasiJamTotal,
                        'honor_satuan' => $honorSatuan,
                        'honor_total' => $honorTotal,
                        'deadline_tugas' => $deadline ?? $sub->deadline_tahapan,
                        'status' => 'Belum Mulai',
                    ]);

                    if ($needTransport) {
                        $this->transportService->allocateForPenugasan(
                            $penugasan,
                            $dates,
                            $nominal,
                            $finalKecId
                        );
                    }
                });
                $success++;
            } catch (Throwable $e) {
                $errors[] = "Baris {$rowNum}: {$e->getMessage()}";
            }
        }

        return ['success_count' => $success, 'errors' => $errors];
    }

    private function resolveTimKerja(string $idRaw, string $namaRaw, Collection $timById, Collection $timByName): ?TimKerja
    {
        if ($idRaw !== '' && is_numeric($idRaw)) {
            $found = $timById->get((int) $idRaw);
            if ($found) {
                return $found;
            }
        }

        if ($namaRaw !== '') {
            return $timByName->get(mb_strtolower($namaRaw));
        }

        return null;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function buildWilayahSheetData(string $level): array
    {
        if ($level === 'desa') {
            $headers = ['id_wilayah', 'kode_desa', 'nama_desa', 'nama_kecamatan'];
            $rows = Desa::with('kecamatan:id,nama')->orderBy('id')->get()->map(fn (Desa $d) => [
                $d->id,
                $d->kode ?? '-',
                $d->desa,
                $d->kecamatan?->nama ?? '-',
            ])->all();

            return [$headers, $rows];
        }

        if ($level === 'sls') {
            $headers = ['id_wilayah', 'id_sls', 'nama_sls', 'nama_desa', 'nama_kecamatan'];
            $rows = Sls::with(['kecamatan:id,nama', 'desa:id,desa'])->orderBy('id')->get()->map(fn (Sls $s) => [
                $s->id,
                $s->id_sls ?? '-',
                $s->sls,
                $s->desa?->desa ?? '-',
                $s->kecamatan?->nama ?? '-',
            ])->all();

            return [$headers, $rows];
        }

        if ($level === 'sub_sls') {
            $headers = ['id_wilayah', 'id_sls', 'nama_sub_sls', 'nama_desa', 'nama_kecamatan'];
            $rows = SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])->orderBy('id')->get()->map(fn (SubSls $sub) => [
                $sub->id,
                $sub->id_sls ?? '-',
                $sub->subsls,
                $sub->desa?->desa ?? '-',
                $sub->kecamatan?->nama ?? '-',
            ])->all();

            return [$headers, $rows];
        }

        if ($level === 'nks') {
            $headers = ['id_wilayah', 'kode_nks', 'nama_sls', 'nama_desa', 'nama_kecamatan'];
            $rows = Nks::with(['kecamatan:id,nama', 'desa:id,desa'])->orderBy('id')->get()->map(fn (Nks $n) => [
                $n->id,
                $n->nks,
                $n->sls ?? '-',
                $n->desa?->desa ?? '-',
                $n->kecamatan?->nama ?? '-',
            ])->all();

            return [$headers, $rows];
        }

        $headers = ['id_wilayah', 'kode', 'nama_kecamatan'];
        $rows = Kecamatan::query()->orderBy('id')->get()->map(fn (Kecamatan $k) => [
            $k->id,
            $k->kode ?? '-',
            $k->nama,
        ])->all();

        return [$headers, $rows];
    }

    /**
     * @return array{value: string, kecamatan_id: ?int}|null
     */
    private function resolveWilayahByIdOrCode(string $level, string $idOrCode): ?array
    {
        if ($level === 'desa') {
            $d = Desa::with('kecamatan:id,nama')
                ->when(is_numeric($idOrCode), fn ($q) => $q->where('id', (int) $idOrCode), fn ($q) => $q->where('kode', $idOrCode))
                ->first();
            if (!$d) return null;
            $kecNama = $d->kecamatan?->nama ?? '-';

            return ['value' => "{$d->desa} (Kec {$kecNama})", 'kecamatan_id' => $d->id_kec];
        }

        if ($level === 'sls') {
            $s = Sls::with(['kecamatan:id,nama', 'desa:id,desa'])
                ->when(is_numeric($idOrCode), fn ($q) => $q->where('id', (int) $idOrCode)->orWhere('id_sls', $idOrCode), fn ($q) => $q->where('id_sls', $idOrCode))
                ->first();
            if (!$s) return null;
            $kecNama = $s->kecamatan?->nama ?? '-';
            $desaNama = $s->desa?->desa ?? '-';

            return ['value' => "{$s->sls} (Kec {$kecNama}, Desa {$desaNama})", 'kecamatan_id' => $s->id_kec];
        }

        if ($level === 'sub_sls') {
            $sub = SubSls::with(['kecamatan:id,nama', 'desa:id,desa'])
                ->when(is_numeric($idOrCode), fn ($q) => $q->where('id', (int) $idOrCode)->orWhere('id_sls', $idOrCode), fn ($q) => $q->where('id_sls', $idOrCode))
                ->first();
            if (!$sub) return null;
            $kecNama = $sub->kecamatan?->nama ?? '-';
            $desaNama = $sub->desa?->desa ?? '-';

            return ['value' => "{$sub->subsls} (Kec {$kecNama}, Desa {$desaNama})", 'kecamatan_id' => $sub->id_kec];
        }

        if ($level === 'nks') {
            $n = Nks::with(['kecamatan:id,nama', 'desa:id,desa'])
                ->when(is_numeric($idOrCode), fn ($q) => $q->where('id', (int) $idOrCode)->orWhere('nks', $idOrCode), fn ($q) => $q->where('nks', $idOrCode))
                ->first();
            if (!$n) return null;
            $kecNama = $n->kecamatan?->nama ?? '-';
            $desaNama = $n->desa?->desa ?? '-';
            $slsText = $n->sls ? " - {$n->sls}" : '';

            return ['value' => "NKS {$n->nks}{$slsText} (Kec {$kecNama}, Desa {$desaNama})", 'kecamatan_id' => $n->id_kec];
        }

        $k = Kecamatan::query()
            ->when(is_numeric($idOrCode), fn ($q) => $q->where('id', (int) $idOrCode)->orWhere('kode', $idOrCode), fn ($q) => $q->where('kode', $idOrCode)->orWhere('nama', $idOrCode))
            ->first();
        if (!$k) return null;

        return ['value' => "Kec. {$k->nama}", 'kecamatan_id' => $k->id];
    }

    public function exportRekapTransport(Collection $alokasis, string $filename = 'rekap_spj_transport_optima.xlsx'): StreamedResponse
    {
        $headers = [
            'No',
            'Nama Petugas',
            'NIP / ID SOBAT',
            'Tipe',
            'Tim Kerja',
            'Master Kegiatan',
            'Periode',
            'Sub-Kegiatan',
            'Kecamatan Tujuan',
            'Tanggal Tugas',
            'Nominal Transport (Rp)',
            'Status SPJ',
            'Catatan SPJ',
        ];

        $rows = [];
        foreach ($alokasis as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item->user?->name ?? '-',
                $item->user?->nip ?: ($item->user?->id_sobat ?: '-'),
                ucfirst($item->user?->tipe ?? '-'),
                $item->periodeKegiatan?->masterKegiatan?->timKerja?->nama ?? '-',
                $item->periodeKegiatan?->masterKegiatan?->nama ?? '-',
                $item->periodeKegiatan?->nama_periode ?? '-',
                $item->penugasan?->subKegiatan?->nama ?? '-',
                $item->kecamatan?->nama ?? '-',
                $item->tgl_tugas?->format('Y-m-d') ?? '-',
                (float) $item->nominal,
                $item->status_spj,
                $item->catatan_spj ?? '',
            ];
        }

        return $this->streamExcel($filename, 'Rekap SPJ Transport', $headers, $rows);
    }

    private function readRows(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $raw = $sheet->toArray(null, true, true, false);

        if (count($raw) < 2) {
            return [];
        }

        $headerRow = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $raw[0]);
        $result = [];

        for ($i = 1; $i < count($raw); $i++) {
            $line = $raw[$i];
            $nonEmpty = array_filter($line, fn ($v) => $v !== null && trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $assoc = [];
            foreach ($headerRow as $colIdx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $line[$colIdx] ?? null;
                }
            }
            $result[$i + 1] = $assoc;
        }

        return $result;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse(trim((string) $value))->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function streamExcel(string $filename, string $sheetTitle, array $headers, array $rows): StreamedResponse
    {
        return $this->streamMultiSheetExcel($filename, [
            [
                'title' => $sheetTitle,
                'headers' => $headers,
                'rows' => $rows,
                'headerRgb' => '1E293B',
            ],
        ]);
    }

    /**
     * @param array<int, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, headerRgb?: string}> $sheets
     */
    private function streamMultiSheetExcel(string $filename, array $sheets): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();

        foreach ($sheets as $idx => $def) {
            $sheet = $idx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle(mb_substr($def['title'], 0, 31));
            $headers = $def['headers'];
            $rows = $def['rows'];
            $headerRgb = $def['headerRgb'] ?? '1E293B';

            foreach ($headers as $colIdx => $header) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$colLetter}1", $header);
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            if (!empty($headers)) {
                $lastCol = Coordinate::stringFromColumnIndex(count($headers));
                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $headerRgb],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);
            }

            foreach ($rows as $rowIdx => $row) {
                $excelRow = $rowIdx + 2;
                foreach (array_values($row) as $colIdx => $val) {
                    $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$colLetter}{$excelRow}", $val);
                }
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
