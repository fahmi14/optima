<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sub_kegiatans', 'tim_kerja_id')) {
            Schema::table('sub_kegiatans', function (Blueprint $table) {
                $table->foreignId('tim_kerja_id')->nullable()->after('periode_kegiatan_id')->constrained('tim_kerjas')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sub_kegiatans', 'tim_kerja_id')) {
            Schema::table('sub_kegiatans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('tim_kerja_id');
            });
        }
    }
};
