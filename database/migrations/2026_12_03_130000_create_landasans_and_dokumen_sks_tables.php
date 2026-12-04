<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landasans', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('no_kepka', 255)->nullable();
            $table->date('tgl_kepka')->nullable();
            $table->string('no_kepka_kpa', 255)->nullable();
            $table->date('tgl_kepka_kpa')->nullable();
            $table->string('no_dipa', 255)->nullable();
            $table->date('tgl_dipa')->nullable();
            $table->string('kpa', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('dokumen_sks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->foreignId('no_surat_id')->nullable()->constrained('no_surats')->nullOnDelete();
            $table->string('no_sk', 150);
            $table->date('tgl_sk');
            $table->string('role', 120);
            $table->string('kegiatan', 500);
            $table->unsignedSmallInteger('tahun');
            $table->string('kpa', 255);
            $table->json('rows_json')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_sks');
        Schema::dropIfExists('landasans');
    }
};
