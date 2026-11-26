<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poin_mutasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('sumber', 30);
            $table->unsignedBigInteger('sumber_id');
            $table->date('periode');
            $table->integer('nilai');
            $table->unsignedInteger('versi')->default(1);
            $table->string('keterangan')->nullable();
            $table->foreignId('diperbarui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'sumber', 'sumber_id'], 'poin_mutasi_peristiwa_uq');
            $table->index(['user_id', 'periode']);
            $table->index(['sumber', 'sumber_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poin_mutasi');
    }
};
