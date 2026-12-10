<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode_kegiatans', function (Blueprint $table) {
            $table->json('honor_pok_item_ids')->nullable()->after('pok_item_id');
            $table->json('translok_pok_item_ids')->nullable()->after('pok_transport_item_id');
        });

        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->foreignId('pok_item_id')->nullable()->after('honor_per_satuan')->constrained('pok_items')->nullOnDelete();
            $table->foreignId('pok_transport_item_id')->nullable()->after('pok_item_id')->constrained('pok_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sub_kegiatans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pok_transport_item_id');
            $table->dropConstrainedForeignId('pok_item_id');
        });

        Schema::table('periode_kegiatans', function (Blueprint $table) {
            $table->dropColumn(['honor_pok_item_ids', 'translok_pok_item_ids']);
        });
    }
};
