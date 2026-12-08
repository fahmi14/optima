<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_sp3s', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->string('no_sp3');
            $table->date('tgl_sp3');
            $table->string('kegiatan', 500);
            $table->integer('tahun');
            $table->string('jadwal')->nullable();
            $table->string('satuan', 50)->nullable();
            $table->string('uraian_pembayaran', 500)->nullable();
            $table->foreignId('pok_item_id')->nullable()->constrained('pok_items')->nullOnDelete();
            $table->text('mata_anggaran')->nullable();
            $table->string('ketuatim');
            $table->string('nip', 50)->nullable();
            $table->string('jabatan_ketua')->nullable();
            $table->string('kepala_nama')->nullable();
            $table->string('kepala_nip', 50)->nullable();
            $table->json('rows_json')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_sp3s');
    }
};
