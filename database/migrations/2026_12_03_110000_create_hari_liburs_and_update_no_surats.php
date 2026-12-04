<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('nama', 255);
            $table->string('jenis', 40)->default('nasional'); // nasional | cuti_bersama | lainnya
            $table->string('keterangan', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('no_surats', function (Blueprint $table) {
            $table->foreignId('sub_kegiatan_id')
                ->nullable()
                ->after('tim_kerja_id')
                ->constrained('sub_kegiatans')
                ->nullOnDelete();
        });

        // Ubah kuota default dari 25 menjadi 20
        DB::table('no_surat_settings')
            ->where('kuota_per_tanggal', 25)
            ->update(['kuota_per_tanggal' => 20]);
    }

    public function down(): void
    {
        Schema::table('no_surats', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sub_kegiatan_id');
        });

        Schema::dropIfExists('hari_liburs');
    }
};
