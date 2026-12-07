<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pok_versions', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun')->index();
            $table->date('tanggal_revisi')->index();
            $table->string('keterangan')->nullable();
            $table->string('nama_file')->nullable();
            $table->decimal('total_pagu', 16, 2)->default(0);
            $table->unsignedInteger('total_items')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pok_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pok_version_id')->constrained('pok_versions')->cascadeOnDelete();
            $table->string('program_kode', 30)->nullable();
            $table->string('program_nama')->nullable();
            $table->string('kegiatan_kode', 30)->nullable();
            $table->string('kegiatan_nama')->nullable();
            $table->string('kro_kode', 30)->nullable();
            $table->string('kro_nama')->nullable();
            $table->string('ro_kode', 30)->nullable();
            $table->string('ro_nama')->nullable();
            $table->string('komponen_kode', 30)->nullable();
            $table->string('komponen_nama')->nullable();
            $table->string('subkomponen_kode', 30)->nullable();
            $table->string('subkomponen_nama')->nullable();
            $table->string('akun_kode', 30)->nullable()->index();
            $table->string('akun_nama')->nullable();
            $table->text('uraian');
            $table->decimal('volume', 12, 2)->default(0);
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 16, 2)->default(0);
            $table->decimal('jumlah', 16, 2)->default(0);
            $table->string('sumber_dana', 30)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::table('periode_kegiatans', function (Blueprint $table) {
            $table->foreignId('pok_item_id')->nullable()->after('pagu_honor')->constrained('pok_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('periode_kegiatans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pok_item_id');
        });
        Schema::dropIfExists('pok_items');
        Schema::dropIfExists('pok_versions');
    }
};
