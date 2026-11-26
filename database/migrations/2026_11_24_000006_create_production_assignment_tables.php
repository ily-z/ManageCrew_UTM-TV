<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produksi_slot', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->string('jobdesk', 100);
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['kegiatan_id', 'urutan']);
        });

        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slot_id')->constrained('produksi_slot')->cascadeOnDelete();
            $table->string('jobdesk', 100);
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('divisi_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->unsignedBigInteger('slot_aktif_id')->nullable()->unique();
            $table->unsignedInteger('versi')->default(1);
            $table->dateTime('mulai_at');
            $table->dateTime('selesai_at')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['kegiatan_id', 'user_id']);
            $table->index(['user_id', 'selesai_at']);
        });

        Schema::create('notifikasi_penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kanal', 20)->default('wa');
            $table->string('status', 20)->default('menunggu');
            $table->unsignedInteger('versi')->default(1);
            $table->unsignedInteger('percobaan')->default(0);
            $table->text('pesan')->nullable();
            $table->dateTime('terkirim_at')->nullable();
            $table->text('terakhir_error')->nullable();
            $table->timestamps();

            $table->unique(['penugasan_id', 'kanal'], 'notifikasi_penugasan_kanal_uq');
            $table->index(['status', 'created_at']);
        });

        Schema::table('logbook', function (Blueprint $table) {
            $table->dropUnique('logbook_penugasan_uq');
            $table->dateTime('submitted_at')->nullable()->change();
            $table->foreignId('penugasan_id')->nullable()->after('kegiatan_id')
                ->constrained('penugasan')->nullOnDelete();
            $table->unique('penugasan_id', 'logbook_per_penugasan_uq');
        });
    }

    public function down(): void
    {
        Schema::table('logbook', function (Blueprint $table) {
            $table->dropUnique('logbook_per_penugasan_uq');
            $table->dropConstrainedForeignId('penugasan_id');
            $table->unique(['kegiatan_id', 'user_id'], 'logbook_penugasan_uq');
        });

        Schema::dropIfExists('notifikasi_penugasan');
        Schema::dropIfExists('penugasan');
        Schema::dropIfExists('produksi_slot');
    }
};
