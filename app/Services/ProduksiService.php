<?php

namespace App\Services;

use App\Enums\StatusAbsensi;
use App\Enums\StatusLogbook;
use App\Enums\UserRole;
use App\Jobs\KirimNotifikasiPenugasan;
use App\Models\AbsensiKegiatan;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\Penugasan;
use App\Models\ProduksiSlot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProduksiService
{
    public function __construct(private NotifikasiService $notifikasiService) {}

    public function tambahSlot(Kegiatan $kegiatan, string $jobdesk, ?int $urutan = null): ProduksiSlot
    {
        $jobdesk = trim($jobdesk);

        if ($jobdesk === '') {
            throw ValidationException::withMessages(['jobdesk' => 'Nama jobdesk wajib diisi.']);
        }

        $urutan ??= ((int) $kegiatan->slot()->max('urutan')) + 1;

        return $kegiatan->slot()->create([
            'jobdesk' => $jobdesk,
            'urutan' => $urutan,
        ]);
    }

    /**
     * Tempatkan crew pada slot. Bila slot sudah terisi, penugasan lama
     * diakhiri lalu crew baru mendapat draf logbook kosong.
     *
     * @param  int|null  $diharapkanAktifId  ID penugasan aktif yang dilihat admin;
     *                                       jika sudah berubah, minta muat ulang.
     */
    public function tugaskan(
        ProduksiSlot $slot,
        User $crew,
        ?User $pelaku = null,
        ?int $diharapkanAktifId = null,
    ): Penugasan {
        $this->pastikanCrewValid($crew);

        return DB::transaction(function () use ($slot, $crew, $pelaku, $diharapkanAktifId) {
            /** @var ProduksiSlot $slotSegar */
            $slotSegar = ProduksiSlot::lockForUpdate()->findOrFail($slot->id);
            $kegiatan = $slotSegar->kegiatan;

            $aktif = Penugasan::where('slot_id', $slotSegar->id)
                ->whereNull('selesai_at')
                ->lockForUpdate()
                ->first();

            if ($diharapkanAktifId !== null && ($aktif?->id ?? 0) !== $diharapkanAktifId) {
                throw ValidationException::withMessages([
                    'slot_id' => 'Slot ini baru saja diubah admin lain. Muat ulang lalu coba lagi.',
                ]);
            }

            if ($aktif && $aktif->user_id === $crew->id) {
                return $aktif->load(['slot', 'user', 'kegiatan']);
            }

            if ($aktif) {
                $this->akhiri($aktif);
            }

            $penugasan = Penugasan::create([
                'slot_id' => $slotSegar->id,
                'jobdesk' => $slotSegar->jobdesk,
                'kegiatan_id' => $kegiatan->id,
                'user_id' => $crew->id,
                'divisi_id' => $crew->divisi_id,
                'slot_aktif_id' => $slotSegar->id,
                'versi' => 1,
                'mulai_at' => now(),
                'dibuat_oleh' => $pelaku?->id,
            ]);

            $this->siapkanDrafLogbook($penugasan);
            $this->sinkronPeserta($kegiatan);

            foreach (['wa', 'email'] as $kanal) {
                $notifikasi = $this->notifikasiService->antre($penugasan, $kanal);
                KirimNotifikasiPenugasan::dispatch($notifikasi->id)->afterCommit();
            }

            return $penugasan->refresh()->load(['slot', 'user', 'kegiatan']);
        });
    }

    public function ganti(Penugasan $lama, User $crew, ?User $pelaku = null): Penugasan
    {
        return $this->tugaskan($lama->slot, $crew, $pelaku, $lama->id);
    }

    public function batalkan(Penugasan $penugasan, ?User $pelaku = null): void
    {
        DB::transaction(function () use ($penugasan, $pelaku) {
            /** @var Penugasan $segar */
            $segar = Penugasan::lockForUpdate()->findOrFail($penugasan->id);

            if ($segar->selesai_at !== null) {
                return;
            }

            $this->akhiri($segar, $pelaku);
            $this->sinkronPeserta($segar->kegiatan);
        });
    }

    public function batalkanKegiatan(Kegiatan $kegiatan, ?User $pelaku = null): void
    {
        DB::transaction(function () use ($kegiatan, $pelaku) {
            $aktif = Penugasan::where('kegiatan_id', $kegiatan->id)
                ->whereNull('selesai_at')
                ->lockForUpdate()
                ->get();

            foreach ($aktif as $penugasan) {
                $this->akhiri($penugasan, $pelaku);
            }

            if ($kegiatan->slot()->exists()) {
                $kegiatan->anggota()->sync([]);
            }

            $kegiatan->syncAbsensiRows();

            AbsensiKegiatan::where('kegiatan_id', $kegiatan->id)
                ->where('status', StatusAbsensi::BelumAbsen)
                ->delete();
        });
    }

    private function akhiri(Penugasan $penugasan, ?User $pelaku = null): void
    {
        $penugasan->update([
            'selesai_at' => Carbon::now(),
            'slot_aktif_id' => null,
            'versi' => $penugasan->versi + 1,
            'dibuat_oleh' => $penugasan->dibuat_oleh ?? $pelaku?->id,
        ]);
    }

    private function siapkanDrafLogbook(Penugasan $penugasan): void
    {
        Logbook::firstOrCreate(
            ['penugasan_id' => $penugasan->id],
            [
                'kegiatan_id' => $penugasan->kegiatan_id,
                'user_id' => $penugasan->user_id,
                'isi' => '',
                'status' => StatusLogbook::Draft,
                'versi' => 1,
            ],
        );
    }

    /**
     * Susun ulang daftar peserta kegiatan dari penugasan aktif. Bila kegiatan
     * belum punya slot, daftar peserta lama dibiarkan agar data historis aman.
     */
    private function sinkronPeserta(Kegiatan $kegiatan): void
    {
        if (! $kegiatan->slot()->exists()) {
            return;
        }

        $aktif = Penugasan::with('slot')
            ->where('kegiatan_id', $kegiatan->id)
            ->whereNull('selesai_at')
            ->get();

        $peserta = [];

        foreach ($aktif as $penugasan) {
            $peserta[$penugasan->user_id][] = $penugasan->slot?->jobdesk;
        }

        $sync = [];

        foreach ($peserta as $userId => $jobdesk) {
            $sync[$userId] = [
                'tugas' => implode(', ', array_unique(array_filter($jobdesk))),
            ];
        }

        $kegiatan->anggota()->sync($sync);
        $kegiatan->syncAbsensiRows();
    }

    private function pastikanCrewValid(User $crew): void
    {
        if (! $crew->status_aktif) {
            throw ValidationException::withMessages(['user_id' => 'Crew nonaktif tidak bisa ditugaskan.']);
        }

        if ($crew->role !== UserRole::StaffMuda) {
            throw ValidationException::withMessages(['user_id' => 'Hanya akun staff muda yang bisa menerima penugasan.']);
        }
    }
}
