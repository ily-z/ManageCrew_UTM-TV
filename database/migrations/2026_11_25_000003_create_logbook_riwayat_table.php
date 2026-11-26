<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('logbook_id')->constrained('logbook')->cascadeOnDelete();
            $table->unsignedInteger('versi')->default(1);
            $table->string('status', 30);
            $table->text('isi');
            $table->string('file_lampiran')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diperiksa_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['logbook_id', 'versi'], 'logbook_riwayat_versi_uq');
        });

        DB::table('logbook')->orderBy('id')->get()->each(function ($row) {
            DB::table('logbook_riwayat')->insert([
                'logbook_id' => $row->id,
                'versi' => $row->versi ?? 1,
                'status' => $row->status,
                'isi' => $row->isi,
                'file_lampiran' => $row->file_lampiran,
                'catatan_admin' => $row->catatan_admin,
                'diperiksa_oleh' => $row->diperiksa_oleh,
                'diperiksa_at' => $row->diperiksa_at,
                'submitted_at' => $row->submitted_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_riwayat');
    }
};
