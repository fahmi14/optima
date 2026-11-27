<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('penugasans', 'link_perjadin')) {
            Schema::table('penugasans', function (Blueprint $table) {
                $table->string('link_perjadin')->nullable()->after('catatan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penugasans', 'link_perjadin')) {
            Schema::table('penugasans', function (Blueprint $table) {
                $table->dropColumn('link_perjadin');
            });
        }
    }
};
