<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_piket', function (Blueprint $table) {
            $table->index('hari', 'jadwal_piket_hari_idx');
        });

        Schema::table('logbook', function (Blueprint $table) {
            $table->index(['status', 'submitted_at'], 'logbook_antrean_idx');
            $table->index(['user_id', 'status'], 'logbook_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('logbook', function (Blueprint $table) {
            $table->dropIndex('logbook_antrean_idx');
            $table->dropIndex('logbook_user_status_idx');
        });

        Schema::table('jadwal_piket', function (Blueprint $table) {
            $table->dropIndex('jadwal_piket_hari_idx');
        });
    }
};
