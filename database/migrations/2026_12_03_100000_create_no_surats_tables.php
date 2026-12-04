<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kode_arsips', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('prefix', 15)->index();
            $table->string('kategori', 255)->nullable();
            $table->string('uraian', 500);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('no_surat_settings', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 40)->unique();
            $table->string('label', 100);
            $table->unsignedInteger('kuota_per_tanggal')->default(25);
            $table->string('kode_instansi', 20)->default('33070');
            $table->timestamps();
        });

        Schema::create('no_surats', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 40)->index();
            $table->unsignedSmallInteger('tahun')->index();
            $table->date('tanggal_surat')->index();
            $table->unsignedInteger('nomor_urut')->index();
            $table->unsignedInteger('sub_urut')->nullable();
            $table->string('nomor_lengkap', 120)->index();
            $table->string('kode_arsip', 50)->nullable();
            $table->string('tipe_dokumen', 60)->nullable();
            $table->string('tujuan_penerima', 255)->nullable();
            $table->text('perihal');
            $table->string('no_spd', 120)->nullable();
            $table->string('jadwal_st', 120)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tim_kerja_id')->nullable()->constrained('tim_kerjas')->nullOnDelete();
            $table->timestamps();

            $table->index(['jenis', 'tahun', 'tanggal_surat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('no_surats');
        Schema::dropIfExists('no_surat_settings');
        Schema::dropIfExists('kode_arsips');
    }
};
