<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_piket', function (Blueprint $table) {
            $table->unique(['hari', 'jam_mulai', 'jam_selesai'], 'jadwal_piket_slot_uq');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_piket', function (Blueprint $table) {
            $table->dropUnique('jadwal_piket_slot_uq');
        });
    }
};
