<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            $table->foreignId('master_kegiatan_id')
                ->nullable()
                ->after('tim_kerja_id')
                ->constrained('master_kegiatans')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_kegiatan_id');
        });
    }
};
