<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'nip_lama')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nip_lama', 30)->nullable()->after('nip')->index();
            });
        }

        if (!Schema::hasColumn('sub_sls', 'id_subsls')) {
            Schema::table('sub_sls', function (Blueprint $table) {
                $table->string('id_subsls', 50)->nullable()->after('id_sls')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'nip_lama')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('nip_lama');
            });
        }

        if (Schema::hasColumn('sub_sls', 'id_subsls')) {
            Schema::table('sub_sls', function (Blueprint $table) {
                $table->dropColumn('id_subsls');
            });
        }
    }
};
