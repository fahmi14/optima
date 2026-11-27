<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sub_kegiatans', 'kategori_sbml')) {
            Schema::table('sub_kegiatans', function (Blueprint $table) {
                $table->string('kategori_sbml', 30)->default('pendataan')->after('jenis_tahapan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sub_kegiatans', 'kategori_sbml')) {
            Schema::table('sub_kegiatans', function (Blueprint $table) {
                $table->dropColumn('kategori_sbml');
            });
        }
    }
};
