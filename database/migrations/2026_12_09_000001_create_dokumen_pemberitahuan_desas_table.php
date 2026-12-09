<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_pemberitahuan_desas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->unique()->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->string('no_surat');
            $table->date('tgl_surat');
            $table->string('lampiran')->nullable();
            $table->string('perihal', 500);
            $table->string('kegiatan', 500);
            $table->integer('tahun');
            $table->text('paragraf_pembuka')->nullable();
            $table->text('paragraf_pengantar')->nullable();
            $table->text('poin_1')->nullable();
            $table->text('poin_2')->nullable();
            $table->text('poin_3')->nullable();
            $table->string('kepala_nama')->nullable();
            $table->string('kepala_nip', 50)->nullable();
            $table->json('rows_json')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_pemberitahuan_desas');
    }
};
