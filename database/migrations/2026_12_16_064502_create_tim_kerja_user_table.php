<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tim_kerja_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tim_kerja_id')->constrained('tim_kerjas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'tim_kerja_id']);
        });

        // Backfill tim_kerja_id yang sudah ada pada tabel users ke pivot tim_kerja_user
        $users = DB::table('users')->whereNotNull('tim_kerja_id')->get(['id', 'tim_kerja_id']);
        $now = now();
        $rows = [];
        foreach ($users as $u) {
            $rows[] = [
                'user_id' => $u->id,
                'tim_kerja_id' => $u->tim_kerja_id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        if (!empty($rows)) {
            DB::table('tim_kerja_user')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tim_kerja_user');
    }
};
