<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('chat_messages', 'resolved_at')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->timestamp('resolved_at')->nullable()->after('read_at')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('chat_messages', 'resolved_at')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropColumn('resolved_at');
            });
        }
    }
};
