<?php

namespace App\Services;

use App\Enums\StatusNotifikasi;
use App\Models\NotifikasiPenugasan;
use App\Models\Penugasan;
use Illuminate\Support\Facades\Log;

class NotifikasiService
{
    /**
     * Buat/segarkan antrean notifikasi untuk sebuah penugasan.
     * Dipanggil di dalam transaksi; pengiriman dilakukan worker setelah commit.
     */
    public function antre(Penugasan $penugasan, string $kanal = 'wa'): NotifikasiPenugasan
    {
        return NotifikasiPenugasan::updateOrCreate(
            ['penugasan_id' => $penugasan->id, 'kanal' => $kanal],
            [
                'user_id' => $penugasan->user_id,
                'status' => StatusNotifikasi::Menunggu,
                'versi' => $penugasan->versi,
                'terkirim_at' => null,
                'terakhir_error' => null,
            ],
        );
    }

    /**
     * Adapter lokal untuk pengembangan. Ganti dengan penyedia WA/email
     * sesungguhnya tanpa mengubah pemanggil di worker.
     */
    public function kirim(NotifikasiPenugasan $notifikasi): void
    {
        $notifikasi->loadMissing(['penugasan.slot', 'penugasan.kegiatan', 'user']);

        $penugasan = $notifikasi->penugasan;

        if (! $penugasan) {
            $notifikasi->update(['status' => StatusNotifikasi::Dilewati]);

            return;
        }

        // Jangan kirim bila penugasan sudah berubah versi (mis. di-rolling).
        if ((int) $penugasan->versi !== (int) $notifikasi->versi) {
            $notifikasi->update([
                'status' => StatusNotifikasi::Dilewati,
                'terakhir_error' => 'Penugasan sudah berubah sebelum notifikasi terkirim.',
            ]);

            return;
        }

        $kegiatan = $penugasan->kegiatan;
        $jobdesk = $penugasan->jobdesk ?? $penugasan->slot?->jobdesk ?? 'Tugas';

        $pesan = sprintf(
            'Tugas baru: %s — %s, %s pukul %s. Buka %s untuk melihat detail.',
            $kegiatan?->nama ?? 'Kegiatan',
            $jobdesk,
            $kegiatan?->tanggal?->locale('id')->translatedFormat('d F Y') ?? '-',
            substr((string) $kegiatan?->waktu_mulai, 0, 5),
            url('/login'),
        );

        Log::info('notifikasi.penugasan.terkirim', [
            'notifikasi_id' => $notifikasi->id,
            'penugasan_id' => $penugasan->id,
            'kanal' => $notifikasi->kanal,
            'versi' => $notifikasi->versi,
        ]);

        $notifikasi->update([
            'status' => StatusNotifikasi::Terkirim,
            'percobaan' => $notifikasi->percobaan + 1,
            'pesan' => $pesan,
            'terkirim_at' => now(),
            'terakhir_error' => null,
        ]);
    }

    public function tandaiGagal(NotifikasiPenugasan $notifikasi, string $error): void
    {
        $notifikasi->update([
            'status' => StatusNotifikasi::Gagal,
            'percobaan' => $notifikasi->percobaan + 1,
            'terakhir_error' => $error,
        ]);
    }
}
