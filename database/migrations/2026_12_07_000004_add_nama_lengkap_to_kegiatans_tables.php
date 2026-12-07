<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_kegiatans', function (Blueprint $table) {
            if (! Schema::hasColumn('master_kegiatans', 'nama_lengkap')) {
                $table->string('nama_lengkap')->nullable()->after('nama');
            }
        });

        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            if (! Schema::hasColumn('rencana_kegiatans', 'nama_lengkap')) {
                $table->string('nama_lengkap')->nullable()->after('nama_kegiatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('master_kegiatans', function (Blueprint $table) {
            if (Schema::hasColumn('master_kegiatans', 'nama_lengkap')) {
                $table->dropColumn('nama_lengkap');
            }
        });

        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            if (Schema::hasColumn('rencana_kegiatans', 'nama_lengkap')) {
                $table->dropColumn('nama_lengkap');
            }
        });
    }
};
