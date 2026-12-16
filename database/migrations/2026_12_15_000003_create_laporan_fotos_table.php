<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_fotos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('laporan_kegiatan_id')->constrained('laporan_kegiatans')->cascadeOnDelete();
            $table->foreignId('laporan_kunjungan_id')->nullable()->constrained('laporan_kunjungans')->nullOnDelete();
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->float('akurasi')->nullable();
            $table->text('alamat')->nullable();
            $table->dateTime('taken_at')->nullable();
            $table->text('watermark')->nullable();
            $table->string('mime', 60)->default('image/jpeg');
            $table->unsignedInteger('size')->default(0);
            $table->char('sha256', 64)->nullable();
            $table->timestamps();

            $table->index('laporan_kegiatan_id');
            $table->index('sha256');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_fotos');
    }
};
