<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_nota_dinas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->date('tgl_surat');
            $table->string('kegiatan', 500);
            $table->integer('tahun');
            $table->string('hari', 30);
            $table->date('tgl');
            $table->string('jam_mulai', 20);
            $table->string('jam_selesai', 20);
            $table->string('tujuan', 500);
            $table->string('tempat', 255);
            $table->foreignId('pok_item_id')->nullable()->constrained('pok_items')->nullOnDelete();
            $table->text('mata_anggaran');
            $table->string('ketuatim', 255);
            $table->string('nip', 50)->nullable();
            $table->json('rekap_peserta_json')->nullable();
            $table->json('peserta_json')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_nota_dinas');
    }
};
