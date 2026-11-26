<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('qr_sessions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['personal_qr_token']);
            $table->dropColumn('personal_qr_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('personal_qr_token')->nullable()->unique()->after('status_aktif');
        });

        Schema::create('qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->enum('tipe', ['piket', 'kegiatan']);
            $table->unsignedBigInteger('reference_id');
            $table->string('token')->unique();
            $table->dateTime('expired_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tipe', 'reference_id']);
        });
    }
};
