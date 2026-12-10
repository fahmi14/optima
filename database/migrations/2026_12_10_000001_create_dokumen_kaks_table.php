<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_kaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->integer('tahun');
            $table->string('judul_1')->nullable();
            $table->string('judul_2')->nullable();
            $table->string('judul_3')->nullable();
            $table->string('program_kode')->nullable();
            $table->string('program_nama')->nullable();
            $table->string('kegiatan_kode')->nullable();
            $table->string('kegiatan_nama')->nullable();
            $table->string('kro_kode')->nullable();
            $table->string('kro_nama')->nullable();
            $table->string('ro_kode')->nullable();
            $table->string('ro_nama')->nullable();
            $table->string('komponen_kode')->nullable();
            $table->string('komponen_nama')->nullable();
            $table->unsignedBigInteger('pok_item_id')->nullable();
            $table->text('latar_belakang')->nullable();
            $table->json('dasar_hukum_json')->nullable();
            $table->text('tujuan_pengantar')->nullable();
            $table->json('tujuan_poin_json')->nullable();
            $table->text('peserta')->nullable();
            $table->text('jadwal_lokasi')->nullable();
            $table->string('no_dipa')->nullable();
            $table->date('tgl_dipa')->nullable();
            $table->json('rab_rows_json')->nullable();
            $table->text('keluaran')->nullable();
            $table->date('tgl_kak')->nullable();
            $table->string('ppk_nama')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_kaks');
    }
};
