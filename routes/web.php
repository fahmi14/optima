<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DaftarPekerjaanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\InputSatuPintuController;
use App\Http\Controllers\IntegrasiKintraController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KecamatanController;
use App\Http\Controllers\LandasanController;
use App\Http\Controllers\MasterWilayahController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\MasterTransportController;
use App\Http\Controllers\MatriksAlokasiController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\NoSuratController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\MatriksJarakWaktuController;
use App\Http\Controllers\MisiLapanganController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenugasanController;
use App\Http\Controllers\PenugasanWizardController;
use App\Http\Controllers\PerjadinController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\PokController;
use App\Http\Controllers\RekapKegiatanController;
use App\Http\Controllers\RencanaKegiatanController;
use App\Http\Controllers\SakipController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\TimKerjaController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\TugasSayaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Guest / Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

// Public Form Pengisian Surat Dispensasi Petugas (Tanpa Login)
Route::get('/dispensasi/{token}', [SuratController::class, 'publicDispensasiForm'])->name('dispensasi.public.form');
Route::post('/dispensasi/{token}', [SuratController::class, 'publicDispensasiSubmit'])->name('dispensasi.public.submit');

// Public Link Data Dukung KIPAPP (Bukti Planning, Gabungan KIPAPP, & PDF Perjadin)
Route::get('/bukti/{token}', [PlanningController::class, 'showPublicBukti'])->name('bukti.public');
Route::get('/kipapp/bukti/{penugasan}', [PlanningController::class, 'showKipappBukti'])->name('kipapp.bukti');
Route::get('/perjadin/pdf/{token}', [PerjadinController::class, 'publicPdf'])->name('perjadin.pdf.public');
Route::get('/download-apk', [PengaturanController::class, 'downloadApk'])->name('aplikasi-android.download');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard Utama / Eksekutif
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kegiatan-saya', [DashboardController::class, 'kegiatanSaya'])->name('kegiatan-saya.index');
    Route::get('/aplikasi-android', [PengaturanController::class, 'aplikasiAndroid'])->name('aplikasi-android.index');
    Route::post('/aplikasi-android/upload', [PengaturanController::class, 'uploadApk'])->name('aplikasi-android.upload');
    Route::get('/dashboard/beban-organik-data', [DashboardController::class, 'bebanOrganikData'])->name('dashboard.beban_organik_data');
    Route::get('/dashboard/beban-mitra-data', [DashboardController::class, 'bebanMitraData'])->name('dashboard.beban_mitra_data');
    Route::get('/dashboard/alokasi-honor-data', [DashboardController::class, 'alokasiHonorData'])->name('dashboard.alokasi_honor_data');
    Route::get('/dashboard/belum-misi-data', [DashboardController::class, 'belumMisiData'])->name('dashboard.belum_misi_data');
    Route::get('/dashboard/total-km-data', [DashboardController::class, 'totalKmData'])->name('dashboard.total_km_data');

    // Kalender Pekerjaan
    Route::get('/kalender', [KalenderController::class, 'index'])->name('kalender.index');

    // Wizard Planning Harian & Export KIPAPP
    Route::get('/planning', [PlanningController::class, 'index'])->name('planning.index');
    Route::post('/planning', [PlanningController::class, 'store'])->name('planning.store');
    Route::delete('/planning/{rencana}', [PlanningController::class, 'destroy'])->name('planning.destroy');
    Route::get('/planning/kipapp/export', [PlanningController::class, 'exportKipapp'])->name('planning.kipapp.export');

    // Wizard Kegiatan Lapangan (Laporan Perjalanan Dinas & PDF)
    Route::get('/perjadin', [PerjadinController::class, 'index'])->name('perjadin.index');
    Route::post('/perjadin', [PerjadinController::class, 'store'])->name('perjadin.store');
    Route::get('/perjadin/{perjadin}/edit', [PerjadinController::class, 'edit'])->name('perjadin.edit');
    Route::put('/perjadin/{perjadin}', [PerjadinController::class, 'update'])->name('perjadin.update');
    Route::delete('/perjadin/{perjadin}', [PerjadinController::class, 'destroy'])->name('perjadin.destroy');
    Route::get('/perjadin/{perjadin}/pdf', [PerjadinController::class, 'downloadPdf'])->name('perjadin.pdf');
    Route::get('/perjadin/{perjadin}/word', [PerjadinController::class, 'exportWord'])->name('perjadin.word');

    // Misi Lapangan (Terbuka untuk semua user login; Approval oleh Ketua Tim anggaran / Admin)
    Route::get('/misi-lapangan', [MisiLapanganController::class, 'index'])->name('misi-lapangan.index');
    Route::get('/misi-lapangan/form-options', [MisiLapanganController::class, 'formOptions'])->name('misi-lapangan.form-options');
    Route::post('/misi-lapangan/calculate', [MisiLapanganController::class, 'calculate'])->name('misi-lapangan.calculate');
    Route::post('/misi-lapangan', [MisiLapanganController::class, 'store'])->name('misi-lapangan.store');
    Route::post('/misi-lapangan/{misi}/approve', [MisiLapanganController::class, 'approve'])->name('misi-lapangan.approve');
    Route::post('/misi-lapangan/{misi}/reject', [MisiLapanganController::class, 'reject'])->name('misi-lapangan.reject');
    Route::delete('/misi-lapangan/{misi}', [MisiLapanganController::class, 'destroy'])->name('misi-lapangan.destroy');

    // Master Matriks Jarak & Waktu (View semua user, Edit admin)
    Route::get('/master/matriks-jarak', [MatriksJarakWaktuController::class, 'index'])->name('master.matriks-jarak.index');
    Route::get('/master/matriks-jarak/data', [MatriksJarakWaktuController::class, 'data'])->name('master.matriks-jarak.data');
    Route::put('/master/matriks-jarak/{matriksJarak}', [MatriksJarakWaktuController::class, 'update'])->middleware('role:admin')->name('master.matriks-jarak.update');

    // Autocomplete API Wilayah Tugas (Kecamatan, Desa, SLS, Sub-SLS, NKS)
    Route::get('/api/wilayah/search', [MasterWilayahController::class, 'search'])->name('api.wilayah.search');

    // Chat (General & Privat)
    Route::get('/chat/users', [ChatController::class, 'users'])->name('chat.users');
    Route::get('/chat/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/messages', [ChatController::class, 'store'])->name('chat.store');
    Route::post('/chat/resolve', [ChatController::class, 'resolve'])->name('chat.resolve');

    // Tugas Saya (Pegawai Organik & Mitra Statistik, juga tersedia untuk semua user)
    Route::get('/tugas-saya', [TugasSayaController::class, 'index'])->name('tugas-saya.index');
    Route::post('/tugas-saya/{penugasan}/progress', [TugasSayaController::class, 'updateProgress'])->name('tugas-saya.progress');
    Route::post('/tugas-saya/translok/{alokasi}', [TugasSayaController::class, 'updateTranslok'])->name('tugas-saya.translok.update');
    Route::post('/tugas-saya/translok-batch/{penugasan}', [TugasSayaController::class, 'updateTranslokBatch'])->name('tugas-saya.translok.batch');

    // Daftar Pekerjaan & Sinkronisasi Web Perjadin (Semua Akun)
    Route::get('/daftar-pekerjaan', [DaftarPekerjaanController::class, 'index'])->name('daftar-pekerjaan.index');
    Route::get('/daftar-pekerjaan/data', [DaftarPekerjaanController::class, 'data'])->name('daftar-pekerjaan.data');

    // Master Data (View-Only untuk Ketua Tim & Organik non-IT)
    Route::middleware('role:admin,katim,organik')->group(function () {
        Route::redirect('/user', '/pegawai');
        Route::get('/pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
        Route::get('/mitra', [MitraController::class, 'index'])->name('mitra.index');
        Route::get('/master/tim', [TimKerjaController::class, 'index'])->name('tim.index');
        Route::get('/master/wilayah', [MasterWilayahController::class, 'index'])->name('master.wilayah.index');
        Route::redirect('/master/kecamatan', '/master/wilayah')->name('kecamatan.index');
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::get('/master/transport', [MasterTransportController::class, 'index'])->name('master.transport.index');
    });

    // Master Data Write (Khusus Admin IPDS & Ketua Tim IT)
    Route::middleware('role:admin')->group(function () {
        // Master Data Pegawai Organik
        Route::post('/pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
        Route::put('/pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');
        Route::delete('/pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->name('pegawai.destroy');
        Route::get('/pegawai/template', [PegawaiController::class, 'downloadTemplate'])->name('pegawai.template');
        Route::post('/pegawai/import', [PegawaiController::class, 'import'])->name('pegawai.import');

        // Master Data Mitra Statistik (KEPKA Tahunan)
        Route::post('/mitra', [MitraController::class, 'store'])->name('mitra.store');
        Route::put('/mitra/{mitra}', [MitraController::class, 'update'])->name('mitra.update');
        Route::delete('/mitra/{mitra}', [MitraController::class, 'destroy'])->name('mitra.destroy');
        Route::get('/mitra/template', [MitraController::class, 'downloadTemplate'])->name('mitra.template');
        Route::post('/mitra/import', [MitraController::class, 'import'])->name('mitra.import');

        // Master Tim Kerja
        Route::post('/master/tim', [TimKerjaController::class, 'store'])->name('tim.store');
        Route::put('/master/tim/{tim}', [TimKerjaController::class, 'update'])->name('tim.update');
        Route::delete('/master/tim/{tim}', [TimKerjaController::class, 'destroy'])->name('tim.destroy');

        // Master Wilayah (5 Level: Kecamatan, Desa, SLS, Sub-SLS, NKS)
        Route::post('/master/wilayah', [MasterWilayahController::class, 'store'])->name('master.wilayah.store');
        Route::put('/master/wilayah/{id}', [MasterWilayahController::class, 'update'])->name('master.wilayah.update');
        Route::delete('/master/wilayah/{id}', [MasterWilayahController::class, 'destroy'])->name('master.wilayah.destroy');
        Route::get('/master/wilayah/template/{tab}', [MasterWilayahController::class, 'downloadTemplate'])->name('master.wilayah.template');
        Route::post('/master/wilayah/import', [MasterWilayahController::class, 'import'])->name('master.wilayah.import');

        // Pengaturan SBML & Jam Kerja
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

        // Master Transport (Tarif Per Kecamatan, Luar Kab & Batas Maksimal)
        Route::post('/master/transport', [MasterTransportController::class, 'store'])->name('master.transport.store');
        Route::put('/master/transport/{masterTransport}', [MasterTransportController::class, 'update'])->name('master.transport.update');
        Route::delete('/master/transport/{masterTransport}', [MasterTransportController::class, 'destroy'])->name('master.transport.destroy');
        Route::put('/master/transport-settings', [MasterTransportController::class, 'updateSettings'])->name('master.transport.settings');
        Route::get('/master/transport/template', [MasterTransportController::class, 'downloadTemplate'])->name('master.transport.template');
        Route::post('/master/transport/import', [MasterTransportController::class, 'import'])->name('master.transport.import');
    });

    // Kegiatan & Penugasan (Admin & Ketua Tim)
    Route::middleware('role:admin,katim')->group(function () {
        // Input 1 Pintu (Panduan Terintegrasi)
        Route::prefix('input-satu-pintu')->name('input-satu-pintu.')->group(function () {
            Route::get('/', [InputSatuPintuController::class, 'index'])->name('index');
            Route::post('/rencana-sync', [InputSatuPintuController::class, 'storeOrSyncRencana'])->name('rencana-sync');
            Route::put('/master/{master}', [InputSatuPintuController::class, 'updateMaster'])->name('master.update');
            Route::get('/periode/{periode}', [InputSatuPintuController::class, 'getPeriodeDetails'])->name('periode.show');
            Route::post('/master/{master}/periode', [InputSatuPintuController::class, 'storeOrUpdatePeriode'])->name('periode.store');
            Route::post('/periode/{periode}/sub', [InputSatuPintuController::class, 'storeSubKegiatan'])->name('sub.store');
            Route::get('/template-excel', [InputSatuPintuController::class, 'downloadTemplate'])->name('template');
            Route::post('/parse-spreadsheet', [InputSatuPintuController::class, 'parseSpreadsheet'])->name('parse-spreadsheet');
            Route::get('/search-users', [InputSatuPintuController::class, 'searchUsers'])->name('search-users');
            Route::post('/sub/{sub}/store-final', [InputSatuPintuController::class, 'storeFinal'])->name('store-final');
        });

        Route::get('/rencana-kegiatan', [RencanaKegiatanController::class, 'index'])->name('rencana-kegiatan.index');
        Route::get('/rencana-kegiatan/data', [RencanaKegiatanController::class, 'data'])->name('rencana-kegiatan.data');
        Route::get('/rencana-kegiatan/export', [RencanaKegiatanController::class, 'exportExcel'])->name('rencana-kegiatan.export');
        Route::post('/rencana-kegiatan/sync-all', [RencanaKegiatanController::class, 'syncAllToKegiatan'])->name('rencana-kegiatan.sync-all');
        Route::post('/rencana-kegiatan/{rencana}/sync', [RencanaKegiatanController::class, 'syncToKegiatan'])->name('rencana-kegiatan.sync');
        Route::get('/rencana-kegiatan/template', [RencanaKegiatanController::class, 'downloadTemplate'])->middleware('role:admin')->name('rencana-kegiatan.template');
        Route::post('/rencana-kegiatan/import', [RencanaKegiatanController::class, 'importExcel'])->middleware('role:admin')->name('rencana-kegiatan.import');
        Route::post('/rencana-kegiatan/clone', [RencanaKegiatanController::class, 'cloneRencana'])->name('rencana-kegiatan.clone');
        Route::get('/rencana-kegiatan/wizard', [RencanaKegiatanController::class, 'wizard'])->name('rencana-kegiatan.wizard');
        Route::get('/rencana-kegiatan/wizard-petugas-data', [RencanaKegiatanController::class, 'wizardPetugasData'])->name('rencana-kegiatan.wizard-petugas-data');
        Route::post('/rencana-kegiatan', [RencanaKegiatanController::class, 'store'])->name('rencana-kegiatan.store');
        Route::put('/rencana-kegiatan/{rencana}', [RencanaKegiatanController::class, 'update'])->name('rencana-kegiatan.update');
        Route::delete('/rencana-kegiatan/{rencana}', [RencanaKegiatanController::class, 'destroy'])->name('rencana-kegiatan.destroy');

        Route::get('/kegiatan', [KegiatanController::class, 'index'])->name('kegiatan.index');
        Route::post('/kegiatan/sync-rencana', [KegiatanController::class, 'syncToRencana'])->name('kegiatan.sync-rencana');
        Route::post('/kegiatan/master', [KegiatanController::class, 'storeMaster'])->name('kegiatan.master.store');
        Route::post('/kegiatan/master/{master}/sync-rencana', [KegiatanController::class, 'syncMasterToRencana'])->name('kegiatan.master.sync-rencana');
        Route::put('/kegiatan/master/{master}', [KegiatanController::class, 'updateMaster'])->name('kegiatan.master.update');
        Route::delete('/kegiatan/master/{master}', [KegiatanController::class, 'destroyMaster'])->name('kegiatan.master.destroy');
        Route::get('/kegiatan/template', [KegiatanController::class, 'downloadTemplate'])->name('kegiatan.template');
        Route::post('/kegiatan/import', [KegiatanController::class, 'import'])->name('kegiatan.import');

        Route::post('/kegiatan/{master}/periode', [KegiatanController::class, 'storePeriode'])->name('kegiatan.periode.store');
        Route::get('/periode/{periode}', [KegiatanController::class, 'showPeriode'])->name('kegiatan.periode.show');
        Route::put('/periode/{periode}', [KegiatanController::class, 'updatePeriode'])->name('kegiatan.periode.update');
        Route::post('/periode/{periode}/copy', [KegiatanController::class, 'copyPeriode'])->name('kegiatan.periode.copy');
        Route::delete('/periode/{periode}', [KegiatanController::class, 'destroyPeriode'])->name('kegiatan.periode.destroy');

        Route::post('/periode/{periode}/sub', [KegiatanController::class, 'storeSubKegiatan'])->name('kegiatan.sub.store');
        Route::put('/sub/{sub}', [KegiatanController::class, 'updateSubKegiatan'])->name('kegiatan.sub.update');
        Route::delete('/sub/{sub}', [KegiatanController::class, 'destroySubKegiatan'])->name('kegiatan.sub.destroy');
        Route::post('/periode/{periode}/clone-sub', [KegiatanController::class, 'cloneSubKegiatan'])->name('kegiatan.sub.clone');

        // Distribusi Penugasan & Import Massal
        Route::get('/sub/{sub}/wizard', [PenugasanWizardController::class, 'create'])->name('penugasan.wizard');
        Route::get('/sub/{sub}/wizard/copy-tahapan/{sourceSub}', [PenugasanWizardController::class, 'copyFromTahapan'])->name('penugasan.wizard.copy_tahapan');
        Route::post('/sub/{sub}/wizard/persiapan-monev', [PenugasanWizardController::class, 'storePersiapanMonev'])->name('penugasan.wizard.store_persiapan');
        Route::get('/sub/{sub}/wizard/petugas-data', [PenugasanWizardController::class, 'petugasData'])->name('penugasan.wizard.petugas_data');
        Route::post('/sub/{sub}/wizard/petugas-details', [PenugasanWizardController::class, 'selectedPetugasDetails'])->name('penugasan.wizard.petugas_details');
        Route::post('/sub/{sub}/wizard/batch', [PenugasanWizardController::class, 'storeBatch'])->name('penugasan.wizard.store');
        Route::get('/sub/{sub}/wizard/template', [PenugasanWizardController::class, 'downloadTemplate'])->name('penugasan.wizard.template');
        Route::get('/sub/{sub}/wizard/alokasi-template', [PenugasanWizardController::class, 'downloadAlokasiTemplate'])->name('penugasan.wizard.alokasi_template');
        Route::post('/sub/{sub}/wizard/alokasi-import', [PenugasanWizardController::class, 'importAlokasi'])->name('penugasan.wizard.alokasi_import');
        Route::get('/sub/{sub}/wizard/pengawas-template', [PenugasanWizardController::class, 'downloadPengawasTemplate'])->name('penugasan.wizard.pengawas_template');
        Route::post('/sub/{sub}/wizard/pengawas-import', [PenugasanWizardController::class, 'importPengawas'])->name('penugasan.wizard.pengawas_import');
        Route::post('/sub/{sub}/wizard/copas-check', [PenugasanWizardController::class, 'checkCopas'])->name('penugasan.wizard.copas_check');
        Route::get('/sub/{sub}/wizard/copas-search', [PenugasanWizardController::class, 'searchCopasUsers'])->name('penugasan.wizard.copas_search');
        Route::post('/sub/{sub}/penugasan', [PenugasanController::class, 'store'])->name('penugasan.store');
        Route::put('/penugasan/{penugasan}', [PenugasanController::class, 'update'])->name('penugasan.update');
        Route::get('/sub/{sub}/edit-massal', [PenugasanController::class, 'editMassal'])->name('penugasan.edit-massal');
        Route::post('/sub/{sub}/edit-massal/validate', [PenugasanController::class, 'validateEditMassal'])->name('penugasan.edit-massal.validate');
        Route::post('/sub/{sub}/edit-massal', [PenugasanController::class, 'saveEditMassal'])->name('penugasan.edit-massal.save');
        Route::post('/penugasan/{penugasan}/verify', [PenugasanController::class, 'verify'])->name('penugasan.verify');
        Route::delete('/penugasan/{penugasan}', [PenugasanController::class, 'destroy'])->name('penugasan.destroy');
        Route::get('/penugasan/template', [PenugasanController::class, 'downloadTemplate'])->name('penugasan.template');
        Route::post('/periode/{periode}/penugasan/import', [PenugasanController::class, 'import'])->name('penugasan.import');
    });

    // Rekap Transportasi Lokal & SPJ (Admin, Katim, Keuangan)
    Route::middleware('role:admin,katim,keuangan')->group(function () {
        Route::get('/transport', [TransportController::class, 'index'])->name('transport.index');
        Route::get('/transport/export', [TransportController::class, 'export'])->name('transport.export');
    });

    // Matriks Alokasi Petugas & Rekap Kegiatan (Admin, Katim, Keuangan, Pimpinan)
    Route::middleware('role:admin,katim,keuangan,pimpinan')->group(function () {
        Route::get('/matriks-alokasi', [MatriksAlokasiController::class, 'index'])->name('matriks.alokasi.index');
        Route::get('/rekap-kegiatan', [RekapKegiatanController::class, 'index'])->name('rekap-kegiatan.index');
        Route::get('/rekap-kegiatan/data', [RekapKegiatanController::class, 'data'])->name('rekap-kegiatan.data');
        Route::get('/rekap-kegiatan/detail', [RekapKegiatanController::class, 'detail'])->name('rekap-kegiatan.detail');
    });

    Route::middleware('role:admin,katim,keuangan')->group(function () {
        Route::post('/transport/{alokasi}/status', [TransportController::class, 'updateStatus'])->name('transport.status');
    });

    // Administrasi -> No Surat (Internal Pegawai / Tim / Admin / Keuangan / Pimpinan)
    Route::middleware('role:admin,katim,keuangan,organik,pimpinan')->prefix('administrasi')->name('administrasi.')->group(function () {
        Route::get('/no-surat', [NoSuratController::class, 'index'])->name('no-surat.index');
        Route::get('/no-surat/quota-check', [NoSuratController::class, 'quotaCheck'])->name('no-surat.quota-check');
        Route::get('/no-surat/kode-arsip', [NoSuratController::class, 'searchKodeArsip'])->name('no-surat.kode-arsip');
        Route::post('/no-surat', [NoSuratController::class, 'store'])->name('no-surat.store');
        Route::post('/no-surat/quick-generate', [NoSuratController::class, 'quickGenerate'])->name('no-surat.quick-generate');
        Route::put('/no-surat/{noSurat}', [NoSuratController::class, 'update'])->name('no-surat.update');
        Route::delete('/no-surat/{noSurat}', [NoSuratController::class, 'destroy'])->name('no-surat.destroy');
        Route::post('/no-surat/quota', [NoSuratController::class, 'updateQuota'])->middleware('role:admin')->name('no-surat.quota');

        // Landasan Hukum per Tahun
        Route::get('/landasan', [LandasanController::class, 'index'])->name('landasan.index');
        Route::post('/landasan', [LandasanController::class, 'store'])->name('landasan.store');
        Route::post('/landasan/copy-prev', [LandasanController::class, 'copyFromPrev'])->name('landasan.copy-prev');

        // Surat (Yajra DataTables & Generator SK Word/PDF)
        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/surat/data', [SuratController::class, 'data'])->name('surat.data');
        Route::post('/surat/sk/generate-no', [SuratController::class, 'generateNoSk'])->name('surat.sk.generate-no');
        Route::post('/surat/sk', [SuratController::class, 'saveSk'])->name('surat.sk.save');
        Route::post('/surat/sk/{dokumenSk}/sync', [SuratController::class, 'syncSk'])->name('surat.sk.sync');
        Route::get('/surat/sk/{dokumenSk}/word', [SuratController::class, 'exportSkWord'])->name('surat.sk.word');
        Route::get('/surat/sk/{dokumenSk}/pdf', [SuratController::class, 'exportSkPdf'])->name('surat.sk.pdf');
        Route::delete('/surat/sk/{dokumenSk}', [SuratController::class, 'destroySk'])->name('surat.sk.destroy');
        Route::post('/surat/sp3', [SuratController::class, 'saveSp3'])->name('surat.sp3.save');
        Route::post('/surat/sp3/{dokumenSp3}/sync', [SuratController::class, 'syncSp3'])->name('surat.sp3.sync');
        Route::get('/surat/sp3/{dokumenSp3}/word', [SuratController::class, 'exportSp3Word'])->name('surat.sp3.word');
        Route::get('/surat/sp3/{dokumenSp3}/pdf', [SuratController::class, 'exportSp3Pdf'])->name('surat.sp3.pdf');
        Route::delete('/surat/sp3/{dokumenSp3}', [SuratController::class, 'destroySp3'])->name('surat.sp3.destroy');
        Route::post('/surat/pemberitahuan-desa/generate-no', [SuratController::class, 'generateNoPemberitahuanDesa'])->name('surat.pemberitahuan-desa.generate-no');
        Route::post('/surat/pemberitahuan-desa', [SuratController::class, 'savePemberitahuanDesa'])->name('surat.pemberitahuan-desa.save');
        Route::post('/surat/pemberitahuan-desa/{dokumenPemberitahuanDesa}/sync', [SuratController::class, 'syncPemberitahuanDesa'])->name('surat.pemberitahuan-desa.sync');
        Route::get('/surat/pemberitahuan-desa/{dokumenPemberitahuanDesa}/word', [SuratController::class, 'exportPemberitahuanDesaWord'])->name('surat.pemberitahuan-desa.word');
        Route::get('/surat/pemberitahuan-desa/{dokumenPemberitahuanDesa}/pdf', [SuratController::class, 'exportPemberitahuanDesaPdf'])->name('surat.pemberitahuan-desa.pdf');
        Route::delete('/surat/pemberitahuan-desa/{dokumenPemberitahuanDesa}', [SuratController::class, 'destroyPemberitahuanDesa'])->name('surat.pemberitahuan-desa.destroy');
        Route::post('/surat/dispensasi/generate-no', [SuratController::class, 'generateNoDispensasi'])->name('surat.dispensasi.generate-no');
        Route::post('/surat/dispensasi', [SuratController::class, 'saveDispensasi'])->name('surat.dispensasi.save');
        Route::get('/surat/dispensasi/{dokumenDispensasi}/word', [SuratController::class, 'exportDispensasiWord'])->name('surat.dispensasi.word');
        Route::get('/surat/dispensasi/{dokumenDispensasi}/pdf', [SuratController::class, 'exportDispensasiPdf'])->name('surat.dispensasi.pdf');
        Route::delete('/surat/dispensasi/{dokumenDispensasi}', [SuratController::class, 'destroyDispensasi'])->name('surat.dispensasi.destroy');

        // Dokumen Pendukung (KAK, Template Fasih, Nota Dinas, Daftar Hadir)
        Route::get('/pendukung', [SuratController::class, 'pendukung'])->name('pendukung.index');
        Route::get('/pendukung/data', [SuratController::class, 'pendukungData'])->name('pendukung.data');
        Route::get('/pendukung/{sub}/fasih', [SuratController::class, 'exportTemplateFasih'])->name('pendukung.fasih.export');
        Route::post('/pendukung/nota-dinas', [SuratController::class, 'saveNotaDinas'])->name('pendukung.nota-dinas.save');
        Route::get('/pendukung/nota-dinas/{dokumenNotaDinas}/word', [SuratController::class, 'exportNotaDinasWord'])->name('pendukung.nota-dinas.word');
        Route::get('/pendukung/nota-dinas/{dokumenNotaDinas}/pdf', [SuratController::class, 'exportNotaDinasPdf'])->name('pendukung.nota-dinas.pdf');
        Route::delete('/pendukung/nota-dinas/{dokumenNotaDinas}', [SuratController::class, 'destroyNotaDinas'])->name('pendukung.nota-dinas.destroy');
        Route::post('/pendukung/daftar-hadir', [SuratController::class, 'saveDaftarHadir'])->name('pendukung.daftar-hadir.save');
        Route::get('/pendukung/daftar-hadir/{dokumenDaftarHadir}/excel', [SuratController::class, 'exportDaftarHadirExcel'])->name('pendukung.daftar-hadir.excel');
        Route::get('/pendukung/daftar-hadir/{dokumenDaftarHadir}/pdf', [SuratController::class, 'exportDaftarHadirPdf'])->name('pendukung.daftar-hadir.pdf');
        Route::delete('/pendukung/daftar-hadir/{dokumenDaftarHadir}', [SuratController::class, 'destroyDaftarHadir'])->name('pendukung.daftar-hadir.destroy');
        Route::post('/pendukung/kak', [SuratController::class, 'saveKak'])->name('pendukung.kak.save');
        Route::get('/pendukung/kak/{dokumenKak}/word', [SuratController::class, 'exportKakWord'])->name('pendukung.kak.word');
        Route::get('/pendukung/kak/{dokumenKak}/pdf', [SuratController::class, 'exportKakPdf'])->name('pendukung.kak.pdf');
        Route::delete('/pendukung/kak/{dokumenKak}', [SuratController::class, 'destroyKak'])->name('pendukung.kak.destroy');

        // POK (Petunjuk Operasional Kegiatan)
        Route::get('/pok', [PokController::class, 'index'])->name('pok.index');
        Route::get('/pok/data', [PokController::class, 'data'])->name('pok.data');
        Route::post('/pok/import', [PokController::class, 'import'])->name('pok.import');
        Route::delete('/pok/version/{pokVersion}', [PokController::class, 'destroyVersion'])->name('pok.version.destroy');
        Route::get('/pok/search-items', [PokController::class, 'searchItems'])->name('pok.search-items');
    });

    // SAKIP -> Monitoring & Input Progres
    Route::middleware('role:admin,katim,keuangan,pimpinan')->prefix('sakip')->name('sakip.')->group(function () {
        Route::get('/monitoring', [SakipController::class, 'monitoring'])->name('monitoring');
        Route::get('/input-progres', [SakipController::class, 'inputProgres'])->name('input-progres');
        Route::post('/input-progres/{periode}', [SakipController::class, 'saveProgres'])->name('save-progres');
    });

    // Integrasi -> KINTRA
    Route::middleware('role:admin,katim,keuangan,pimpinan')->prefix('integrasi')->name('integrasi.')->group(function () {
        Route::get('/kintra', [IntegrasiKintraController::class, 'index'])->name('kintra.index');
        Route::get('/kintra/health', [IntegrasiKintraController::class, 'health'])->name('kintra.health');
        Route::post('/kintra/sync-activities', [IntegrasiKintraController::class, 'syncActivities'])->name('kintra.sync-activities');
        Route::post('/kintra/sync-officers', [IntegrasiKintraController::class, 'syncOfficers'])->name('kintra.sync-officers');
        Route::get('/kintra/activity/{master}/scores', [IntegrasiKintraController::class, 'activityScores'])->name('kintra.activity-scores');
        Route::get('/kintra/officer/{user}', [IntegrasiKintraController::class, 'officerDetail'])->name('kintra.officer');
    });

    // Master Hari Libur & Tanggal Merah (View-Only untuk Katim & Organik; Write khusus Admin & Katim IT)
    Route::get('/master/hari-libur', [HariLiburController::class, 'index'])
        ->middleware('role:admin,katim,organik')
        ->name('hari-libur.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/master/hari-libur', [HariLiburController::class, 'store'])->name('hari-libur.store');
        Route::post('/master/hari-libur/sync', [HariLiburController::class, 'sync'])->name('hari-libur.sync');
        Route::put('/master/hari-libur/{hariLibur}', [HariLiburController::class, 'update'])->name('hari-libur.update');
        Route::delete('/master/hari-libur/{hariLibur}', [HariLiburController::class, 'destroy'])->name('hari-libur.destroy');
    });
});
