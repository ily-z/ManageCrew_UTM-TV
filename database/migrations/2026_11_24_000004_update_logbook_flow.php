<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('logbook')->where('status', 'pending')->update(['status' => 'dikirim']);
        DB::table('logbook')->where('status', 'approved')->update(['status' => 'disetujui']);
        DB::table('logbook')->where('status', 'revisi')->update(['status' => 'perlu_revisi']);

        Schema::table('logbook', function (Blueprint $table) {
            $table->string('status', 30)->default('draft')->change();
            $table->unsignedInteger('versi')->default(1)->after('status');
            $table->foreignId('diperiksa_oleh')->nullable()->after('catatan_admin')->constrained('users')->nullOnDelete();
            $table->dateTime('diperiksa_at')->nullable()->after('diperiksa_oleh');
        });

        Schema::table('logbook', function (Blueprint $table) {
            $table->unique(['kegiatan_id', 'user_id'], 'logbook_penugasan_uq');
        });
    }

    public function down(): void
    {
        Schema::table('logbook', function (Blueprint $table) {
            $table->dropUnique('logbook_penugasan_uq');
            $table->dropConstrainedForeignId('diperiksa_oleh');
            $table->dropColumn(['versi', 'diperiksa_at']);
            $table->enum('status', ['pending', 'approved', 'revisi'])->default('pending')->change();
        });

        DB::table('logbook')->where('status', 'dikirim')->update(['status' => 'pending']);
        DB::table('logbook')->where('status', 'disetujui')->update(['status' => 'approved']);
        DB::table('logbook')->where('status', 'perlu_revisi')->update(['status' => 'revisi']);
    }
};
