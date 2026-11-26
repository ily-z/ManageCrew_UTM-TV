<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['absensi_piket', 'absensi_kegiatan'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->string('foto_file')->nullable();
                $table->decimal('lokasi_lat', 10, 7)->nullable();
                $table->decimal('lokasi_lng', 10, 7)->nullable();
                $table->string('kunci_permintaan', 64)->nullable();
                $table->dateTime('waktu_terima')->nullable();
                $table->string('dikirim_via', 20)->default('form');

                $table->unique(['user_id', 'kunci_permintaan'], $tableName.'_kunci_permintaan_uq');
            });
        }

        Schema::create('koreksi_absensi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->unsignedBigInteger('absensi_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pelaku_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_lama', 20)->nullable();
            $table->string('status_baru', 20);
            $table->text('alasan');
            $table->timestamps();

            $table->index(['jenis', 'absensi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koreksi_absensi');

        foreach (['absensi_piket', 'absensi_kegiatan'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropUnique($tableName.'_kunci_permintaan_uq');
                $table->dropColumn(['foto_file', 'lokasi_lat', 'lokasi_lng', 'kunci_permintaan', 'waktu_terima', 'dikirim_via']);
            });
        }
    }
};
