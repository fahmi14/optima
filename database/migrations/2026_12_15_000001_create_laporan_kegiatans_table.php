<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('penugasan_id')->nullable()->constrained('penugasans')->nullOnDelete();
            $table->string('jenis', 20)->default('lapangan'); // lapangan | kantor
            $table->date('tanggal');
            $table->string('status', 30)->default('draft'); // draft | terkirim | diverifikasi | revisi
            $table->unsignedTinyInteger('progres_persen')->default(0);
            $table->text('capaian')->nullable();
            $table->text('catatan')->nullable();

            // Check-in / keberangkatan
            $table->dateTime('berangkat_at')->nullable();
            $table->decimal('berangkat_lat', 10, 7)->nullable();
            $table->decimal('berangkat_lng', 10, 7)->nullable();
            $table->float('berangkat_akurasi')->nullable();
            $table->text('berangkat_alamat')->nullable();

            // Check-out / kembali
            $table->dateTime('kembali_at')->nullable();
            $table->decimal('kembali_lat', 10, 7)->nullable();
            $table->decimal('kembali_lng', 10, 7)->nullable();
            $table->float('kembali_akurasi')->nullable();
            $table->text('kembali_alamat')->nullable();

            $table->unsignedSmallInteger('total_kegiatan')->default(0);
            $table->unsignedSmallInteger('total_foto')->default(0);
            $table->dateTime('dikirim_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'tanggal']);
            $table->index(['penugasan_id', 'tanggal']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_kegiatans');
    }
};
