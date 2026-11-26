<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->enum('jenis', ['liputan', 'kerjasama', 'podcast', 'ngonten', 'agenda', 'lainnya'])
                ->default('lainnya')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('kegiatan', function (Blueprint $table) {
            $table->enum('jenis', ['liputan', 'kerjasama', 'podcast', 'ngonten', 'lainnya'])
                ->default('lainnya')
                ->change();
        });
    }
};
