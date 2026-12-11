<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sakip_progres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_kegiatan_id')->unique()->constrained('periode_kegiatans')->cascadeOnDelete();
            $table->text('kendala')->nullable();
            $table->text('solusi')->nullable();
            $table->string('link_bukti_dukung', 500)->nullable();
            $table->text('uraian_risiko')->nullable();
            $table->text('penyebab_risiko')->nullable();
            $table->text('dampak_risiko')->nullable();
            $table->unsignedTinyInteger('kemungkinan')->nullable();
            $table->unsignedTinyInteger('dampak')->nullable();
            $table->unsignedTinyInteger('skor_risiko')->nullable();
            $table->text('rencana_mitigasi')->nullable();
            $table->string('pic_mitigasi', 150)->nullable();
            $table->date('batas_waktu_mitigasi')->nullable();
            $table->string('status_mitigasi', 20)->default('belum');
            $table->unsignedTinyInteger('kemungkinan_setelah')->nullable();
            $table->unsignedTinyInteger('dampak_setelah')->nullable();
            $table->unsignedTinyInteger('skor_setelah_mitigasi')->nullable();
            $table->text('realisasi_mitigasi')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sakip_progres');
    }
};
