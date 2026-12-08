<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'kintra_officer_id')) {
                $table->string('kintra_officer_id', 64)->nullable()->after('kecamatan_id');
                $table->string('kintra_grade', 10)->nullable()->after('kintra_officer_id');
                $table->decimal('kintra_score', 6, 2)->nullable()->after('kintra_grade');
                $table->string('kintra_recommendation')->nullable()->after('kintra_score');
                $table->boolean('kintra_is_recommended')->default(false)->after('kintra_recommendation');
                $table->boolean('kintra_is_blacklisted')->default(false)->after('kintra_is_recommended');
                $table->json('kintra_history_json')->nullable()->after('kintra_is_blacklisted');
                $table->timestamp('kintra_synced_at')->nullable()->after('kintra_history_json');
            }
        });

        Schema::table('master_kegiatans', function (Blueprint $table) {
            if (!Schema::hasColumn('master_kegiatans', 'kintra_activity_id')) {
                $table->string('kintra_activity_id', 64)->nullable()->after('deskripsi');
                $table->string('kintra_activity_name')->nullable()->after('kintra_activity_id');
                $table->json('kintra_summary_json')->nullable()->after('kintra_activity_name');
                $table->timestamp('kintra_synced_at')->nullable()->after('kintra_summary_json');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                'kintra_officer_id',
                'kintra_grade',
                'kintra_score',
                'kintra_recommendation',
                'kintra_is_recommended',
                'kintra_is_blacklisted',
                'kintra_history_json',
                'kintra_synced_at',
            ], fn ($c) => Schema::hasColumn('users', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('master_kegiatans', function (Blueprint $table) {
            $cols = array_filter([
                'kintra_activity_id',
                'kintra_activity_name',
                'kintra_summary_json',
                'kintra_synced_at',
            ], fn ($c) => Schema::hasColumn('master_kegiatans', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
