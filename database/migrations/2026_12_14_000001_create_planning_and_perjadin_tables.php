<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 80)->unique();
            $table->string('device_name', 100)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('rencana_harians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penugasan_id')->constrained('penugasans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['Direncanakan', 'Berjalan', 'Selesai'])->default('Direncanakan');
            $table->unsignedTinyInteger('progres_persen')->default(0);
            $table->text('capaian')->nullable();
            $table->string('file_bukti')->nullable();
            $table->string('bukti_token', 64)->nullable()->unique();
            $table->timestamps();

            $table->unique(['user_id', 'penugasan_id', 'tanggal'], 'rencana_user_tugas_tgl_unique');
        });

        Schema::create('laporan_perjadins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('anggaran_membiayai', 50)->default('054');
            $table->string('anggaran_diperiksa', 50)->default('054');
            $table->string('no_surat_tugas', 120)->nullable();
            $table->date('tgl_surat_tugas')->nullable();
            $table->dateTime('waktu_berangkat')->nullable();
            $table->decimal('lat_berangkat', 10, 7)->nullable();
            $table->decimal('lng_berangkat', 10, 7)->nullable();
            $table->dateTime('waktu_pulang')->nullable();
            $table->decimal('lat_pulang', 10, 7)->nullable();
            $table->decimal('lng_pulang', 10, 7)->nullable();
            $table->text('pejabat_dikunjungi')->nullable();
            $table->longText('ringkasan_hasil')->nullable();
            $table->enum('status', ['Draft', 'Berjalan', 'Selesai'])->default('Draft');
            $table->string('pdf_token', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('laporan_perjadin_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_perjadin_id')->constrained('laporan_perjadins')->cascadeOnDelete();
            $table->foreignId('penugasan_id')->nullable()->constrained('penugasans')->nullOnDelete();
            $table->foreignId('alokasi_transport_id')->nullable()->constrained('alokasi_transports')->nullOnDelete();
            $table->string('nama_kegiatan');
            $table->string('kecamatan_tujuan')->nullable();
            $table->string('desa_tujuan')->nullable();
            $table->string('pejabat_ditemui')->nullable();
            $table->text('rincian_kegiatan')->nullable();
            $table->enum('status', ['Belum Mulai', 'Berjalan', 'Selesai'])->default('Belum Mulai');
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('laporan_perjadin_fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_perjadin_id')->constrained('laporan_perjadins')->cascadeOnDelete();
            $table->foreignId('laporan_perjadin_item_id')->nullable()->constrained('laporan_perjadin_items')->nullOnDelete();
            $table->string('file_path');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->dateTime('taken_at')->nullable();
            $table->string('caption')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_perjadin_fotos');
        Schema::dropIfExists('laporan_perjadin_items');
        Schema::dropIfExists('laporan_perjadins');
        Schema::dropIfExists('rencana_harians');
        Schema::dropIfExists('api_tokens');
    }
};
