<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode_kegiatans', function (Blueprint $table) {
            $table->foreignId('pok_transport_item_id')->nullable()->after('pok_item_id')->constrained('pok_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('periode_kegiatans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pok_transport_item_id');
        });
    }
};
