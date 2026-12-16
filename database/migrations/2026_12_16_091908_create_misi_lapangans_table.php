<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('misi_lapangans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal_misi')->index();
            $table->foreignId('sumber_anggaran_pok_item_id')->nullable()->constrained('pok_items')->nullOnDelete();
            $table->foreignId('sumber_anggaran_sub_kegiatan_id')->nullable()->constrained('sub_kegiatans')->nullOnDelete();
            $table->foreignId('approver_tim_kerja_id')->nullable()->constrained('tim_kerjas')->nullOnDelete();
            $table->string('asal_iddesa', 15)->default('3307090011');
            $table->string('asal_label', 120)->default('Kantor BPS Kab. Wonosobo (Rojoimo, Kec. Wonosobo)');
            $table->decimal('total_jarak_km', 8, 2)->default(0);
            $table->decimal('total_waktu_perjalanan_jam', 8, 2)->default(0);
            $table->decimal('total_waktu_pekerjaan_jam', 8, 2)->default(0);
            $table->decimal('total_waktu_jam', 8, 2)->default(0);
            $table->boolean('memenuhi_syarat')->default(false);
            $table->decimal('nominal_transport', 12, 2)->default(170000);
            $table->string('status', 30)->default('Menunggu Persetujuan')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('catatan_approval')->nullable();
            $table->foreignId('alokasi_transport_id')->nullable()->constrained('alokasi_transports')->nullOnDelete();
            $table->json('rute_ringkasan')->nullable();
            $table->timestamps();
        });

        Schema::create('misi_lapangan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('misi_lapangan_id')->constrained('misi_lapangans')->cascadeOnDelete();
            $table->foreignId('penugasan_id')->constrained('penugasans')->cascadeOnDelete();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->string('desa_iddesa', 15);
            $table->string('desa_nama', 100);
            $table->string('kecamatan_nama', 100);
            $table->unsignedInteger('jumlah_satuan')->default(1);
            $table->decimal('estimasi_jam_per_satuan', 8, 2)->default(1);
            $table->decimal('total_jam_kerja', 8, 2)->default(1);
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('misi_lapangan_items');
        Schema::dropIfExists('misi_lapangans');
    }
};
