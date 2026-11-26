<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('jurusan')->nullable()->after('angkatan');
        });

        DB::table('users')->where('role', 'admin_utama')->update(['role' => 'super_admin']);
        DB::table('users')->where('role', 'pimred')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'redaktur')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'koordinator')->update(['role' => 'staff_ahli']);
        DB::table('users')->whereIn('role', ['crew', 'anggota'])->update(['role' => 'staff_muda']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('staff_muda')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('crew')->change();
        });

        DB::table('users')->where('role', 'staff_muda')->update(['role' => 'crew']);
        DB::table('users')->where('role', 'staff_ahli')->update(['role' => 'koordinator']);
        DB::table('users')->where('role', 'admin')->update(['role' => 'redaktur']);
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin_utama']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('jurusan');
        });
    }
};
