<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rencana_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan_mulai');
            $table->unsignedTinyInteger('bulan_selesai');
            $table->foreignId('tim_kerja_id')->nullable()->constrained('tim_kerjas')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tahun', 'bulan_mulai', 'bulan_selesai']);
        });

        Schema::create('rencana_kegiatan_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rencana_kegiatan_id')->constrained('rencana_kegiatans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['rencana_kegiatan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rencana_kegiatan_user');
        Schema::dropIfExists('rencana_kegiatans');
    }
};
