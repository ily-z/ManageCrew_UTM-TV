<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->text('uraian');
            $table->text('hasil')->nullable();
            $table->string('file_lampiran')->nullable();
            $table->unsignedInteger('versi')->default(1);
            $table->timestamps();

            $table->unique(['user_id', 'tanggal'], 'logbook_harian_per_tanggal_uq');
            $table->index('tanggal');
        });

        Schema::create('evaluasi_bulanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('penilai_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('bulan');
            $table->text('catatan');
            $table->timestamps();

            $table->unique(['user_id', 'bulan'], 'evaluasi_bulanan_uq');
            $table->index('bulan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluasi_bulanan');
        Schema::dropIfExists('logbook_harian');
    }
};
