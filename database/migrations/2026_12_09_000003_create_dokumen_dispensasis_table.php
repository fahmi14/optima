<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_dispensasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->string('share_token', 64)->unique();
            $table->string('no_surat')->nullable();
            $table->date('tgl_surat')->nullable();
            $table->string('lampiran')->default('-');
            $table->string('perihal')->default('Permohonan Dispensasi');
            $table->text('tujuan_kegiatan')->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->string('tempat')->nullable();
            $table->string('kepala_nama')->nullable();
            $table->string('kepala_nip')->nullable();
            $table->unsignedBigInteger('synced_sub_kegiatan_id')->nullable();
            $table->json('rows_json')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_dispensasis');
    }
};
