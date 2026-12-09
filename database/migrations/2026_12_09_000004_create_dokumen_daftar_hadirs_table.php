<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_daftar_hadirs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->date('tanggal')->nullable();
            $table->string('tempat')->nullable();
            $table->string('pukul')->nullable();
            $table->text('acara')->nullable();
            $table->json('columns_json')->nullable();
            $table->string('organik_jabatan_source')->default('jabatan');
            $table->string('mitra_jabatan_source')->default('role');
            $table->json('rows_json')->nullable();
            $table->string('ttd_jabatan')->nullable();
            $table->string('ttd_nama')->nullable();
            $table->string('ttd_nip')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_daftar_hadirs');
    }
};
