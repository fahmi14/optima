<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('no_surats', function (Blueprint $table) {
            if (!Schema::hasColumn('no_surats', 'is_unused')) {
                $table->boolean('is_unused')->default(false)->after('sub_kegiatan_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('no_surats', function (Blueprint $table) {
            if (Schema::hasColumn('no_surats', 'is_unused')) {
                $table->dropColumn('is_unused');
            }
        });
    }
};
