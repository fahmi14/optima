<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_kunjungans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('laporan_kegiatan_id')->constrained('laporan_kegiatans')->cascadeOnDelete();
            $table->foreignId('kegiatan_id')->nullable();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('nama_kegiatan')->nullable();
            $table->string('kecamatan_nama')->nullable();
            $table->string('desa_nama')->nullable();
            $table->string('pejabat_nama')->nullable();
            $table->string('responden_nama')->nullable();
            $table->text('catatan')->nullable();
            $table->string('status', 30)->default('selesai');
            $table->dateTime('waktu')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->float('akurasi')->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();

            $table->index('laporan_kegiatan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_kunjungans');
    }
};
