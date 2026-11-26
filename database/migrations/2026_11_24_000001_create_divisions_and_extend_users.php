<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('slug')->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('crew')->change();
            $table->foreignId('divisi_id')->nullable()->after('divisi')->constrained('divisions')->nullOnDelete();
        });

        DB::table('users')->where('role', 'admin')->update(['role' => 'admin_utama']);
        DB::table('users')->where('role', 'anggota')->update(['role' => 'crew']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('divisi_id');
            $table->enum('role', ['admin', 'anggota'])->default('anggota')->change();
        });

        DB::table('users')->where('role', 'admin_utama')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'crew')->update(['role' => 'anggota']);

        Schema::dropIfExists('divisions');
    }
};
