<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matriks_jarak_waktus', function (Blueprint $table) {
            $table->id();
            $table->string('asal_iddesa', 15)->index();
            $table->string('asal_desa', 100);
            $table->string('asal_kecamatan', 100)->index();
            $table->string('tujuan_iddesa', 15)->index();
            $table->string('tujuan_desa', 100);
            $table->string('tujuan_kecamatan', 100)->index();
            $table->decimal('jarak_km', 8, 2)->default(0);
            $table->decimal('waktu_tempuh_jam', 8, 2)->default(0);
            $table->timestamps();

            $table->unique(['asal_iddesa', 'tujuan_iddesa'], 'matriks_jarak_asal_tujuan_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriks_jarak_waktus');
    }
};
