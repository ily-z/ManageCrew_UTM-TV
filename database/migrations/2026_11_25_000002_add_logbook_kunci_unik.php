<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logbook', function (Blueprint $table) {
            $table->string('kunci_unik', 120)->nullable()->after('penugasan_id');
        });

        DB::table('logbook')
            ->whereNull('penugasan_id')
            ->orderBy('id')
            ->get(['id', 'kegiatan_id', 'user_id'])
            ->each(function ($row) {
                DB::table('logbook')->where('id', $row->id)->update([
                    'kunci_unik' => 'kegiatan:'.$row->kegiatan_id.':user:'.$row->user_id,
                ]);
            });

        Schema::table('logbook', function (Blueprint $table) {
            $table->unique('kunci_unik', 'logbook_kunci_unik_uq');
        });
    }

    public function down(): void
    {
        Schema::table('logbook', function (Blueprint $table) {
            $table->dropUnique('logbook_kunci_unik_uq');
            $table->dropColumn('kunci_unik');
        });
    }
};
