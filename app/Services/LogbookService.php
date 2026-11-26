<?php

namespace App\Services;

use App\Enums\PoinSumber;
use App\Enums\StatusLogbook;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\LogbookHarian;
use App\Models\LogbookRiwayat;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LogbookService
{
    public function __construct(private PoinService $poinService) {}

    public function kirim(
        User $user,
        int $kegiatanId,
        string $isi,
        ?string $lampiran = null,
        ?int $versiDiharapkan = null,
    ): Logbook {
        $kegiatan = Kegiatan::findOrFail($kegiatanId);
        $this->pastikanPeserta($user, $kegiatan);

        for ($percobaan = 0; $percobaan < 2; $percobaan++) {
            try {
                return DB::transaction(function () use ($user, $kegiatan, $isi, $lampiran, $versiDiharapkan) {
                    $penugasan = Penugasan::where('kegiatan_id', $kegiatan->id)
                        ->where('user_id', $user->id)
                        ->whereNull('selesai_at')
                        ->lockForUpdate()
                        ->latest('id')
                        ->first();

                    /** @var Logbook|null $logbook */
                    $logbook = $penugasan
                        ? Logbook::where('penugasan_id', $penugasan->id)->lockForUpdate()->first()
                        : Logbook::where('kegiatan_id', $kegiatan->id)
                            ->where('user_id', $user->id)
                            ->whereNull('penugasan_id')
                            ->lockForUpdate()
                            ->latest('id')
                            ->first();

                    if (! $logbook) {
                        $logbook = new Logbook([
                            'kegiatan_id' => $kegiatan->id,
                            'penugasan_id' => $penugasan?->id,
                            'user_id' => $user->id,
                            'versi' => 1,
                        ]);
                    }

                    return $this->simpanLogbook($logbook, $isi, $lampiran, $versiDiharapkan);
                });
            } catch (QueryException $e) {
                if ($percobaan === 1) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal menyimpan logbook.');
    }

    public function perbarui(
        Logbook $logbook,
        User $user,
        string $isi,
        ?string $lampiran = null,
        ?int $versiDiharapkan = null,
    ): Logbook {
        $this->pastikanBisaDiperbarui($logbook, $user);

        return DB::transaction(function () use ($logbook, $user, $isi, $lampiran, $versiDiharapkan) {
            /** @var Logbook $segar */
            $segar = Logbook::lockForUpdate()->findOrFail($logbook->id);

            $this->pastikanBisaDiperbarui($segar, $user);

            return $this->simpanLogbook($segar, $isi, $lampiran, $versiDiharapkan);
        });
    }

    public function pastikanBisaDiperbarui(Logbook $logbook, User $user): void
    {
        if ($logbook->user_id !== $user->id) {
            throw ValidationException::withMessages(['logbook' => 'Logbook ini bukan milik Anda.']);
        }

        if ($logbook->kegiatan && ! $logbook->kegiatan->status->aktif()) {
            throw ValidationException::withMessages([
                'kegiatan_id' => 'Kegiatan sudah dibatalkan atau belum aktif.',
            ]);
        }

        if ($logbook->penugasan_id === null) {
            return;
        }

        $penugasan = Penugasan::find($logbook->penugasan_id);

        if (! $penugasan || $penugasan->selesai_at !== null) {
            throw ValidationException::withMessages([
                'penugasan' => 'Penugasan Anda sudah berakhir. Logbook tidak bisa dikirim ulang.',
            ]);
        }

        $aktif = Penugasan::where('kegiatan_id', $logbook->kegiatan_id)
            ->where('user_id', $user->id)
            ->whereNull('selesai_at')
            ->latest('id')
            ->first();

        if (! $aktif || $aktif->id !== $logbook->penugasan_id) {
            throw ValidationException::withMessages([
                'penugasan' => 'Tautan logbook ini sudah tidak berlaku. Muat ulang daftar tugas Anda.',
            ]);
        }
    }

    private function simpanLogbook(
        Logbook $logbook,
        string $isi,
        ?string $lampiran,
        ?int $versiDiharapkan,
    ): Logbook {
        if ($logbook->exists && $logbook->status === StatusLogbook::Disetujui) {
            throw ValidationException::withMessages(['isi' => 'Logbook sudah disetujui dan tidak bisa diubah.']);
        }

        if ($logbook->exists && $versiDiharapkan !== null && $logbook->versi !== $versiDiharapkan) {
            throw ValidationException::withMessages([
                'versi' => 'Isi logbook sudah berubah. Muat ulang sebelum menyimpan keputusan.',
            ]);
        }

        if (! $logbook->exists) {
            $logbook->versi = 1;
        } else {
            $logbook->versi += 1;
        }

        $logbook->isi = $isi;
        if ($lampiran !== null) {
            $logbook->file_lampiran = $lampiran;
        }
        $logbook->kunci_unik = $logbook->penugasan_id === null
            ? 'kegiatan:'.$logbook->kegiatan_id.':user:'.$logbook->user_id
            : null;
        $logbook->status = StatusLogbook::Dikirim;
        $logbook->catatan_admin = null;
        $logbook->diperiksa_oleh = null;
        $logbook->diperiksa_at = null;
        $logbook->submitted_at = now();
        $logbook->save();

        $this->catatRiwayat($logbook);

        return $logbook->refresh();
    }

    private function catatRiwayat(Logbook $logbook): void
    {
        LogbookRiwayat::updateOrCreate(
            ['logbook_id' => $logbook->id, 'versi' => $logbook->versi],
            [
                'status' => $logbook->status,
                'isi' => $logbook->isi,
                'file_lampiran' => $logbook->file_lampiran,
                'catatan_admin' => $logbook->catatan_admin,
                'diperiksa_oleh' => $logbook->diperiksa_oleh,
                'diperiksa_at' => $logbook->diperiksa_at,
                'submitted_at' => $logbook->submitted_at,
            ],
        );
    }

    public function pastikanPeserta(User $user, Kegiatan $kegiatan): void
    {
        if (! $kegiatan->status->aktif()) {
            throw ValidationException::withMessages(['kegiatan_id' => 'Kegiatan belum aktif atau sudah dibatalkan.']);
        }

        $peserta = DB::table('kegiatan_anggota')
            ->where('kegiatan_id', $kegiatan->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $peserta) {
            throw ValidationException::withMessages(['kegiatan_id' => 'Anda bukan peserta kegiatan ini.']);
        }
    }

    public function setujui(Logbook $logbook, User $pemeriksa, ?int $versiDiharapkan = null): Logbook
    {
        $this->pastikanBolehMemeriksa($logbook, $pemeriksa);

        return DB::transaction(function () use ($logbook, $pemeriksa, $versiDiharapkan) {
            /** @var Logbook $segar */
            $segar = Logbook::lockForUpdate()->findOrFail($logbook->id);

            if ($segar->status === StatusLogbook::Disetujui) {
                return $segar;
            }

            if ($segar->status !== StatusLogbook::Dikirim) {
                throw ValidationException::withMessages(['status' => 'Hanya logbook berstatus Dikirim yang bisa disetujui.']);
            }

            if ($versiDiharapkan !== null && $segar->versi !== $versiDiharapkan) {
                throw ValidationException::withMessages([
                    'versi' => 'Versi logbook sudah berubah. Muat ulang daftar sebelum memutuskan.',
                ]);
            }

            $segar->status = StatusLogbook::Disetujui;
            $segar->diperiksa_oleh = $pemeriksa->id;
            $segar->diperiksa_at = now();
            $segar->save();

            $this->catatRiwayat($segar);

            $this->poinService->catat(
                $segar->user,
                PoinSumber::Logbook,
                $segar->id,
                $segar->kegiatan?->tanggal,
                $pemeriksa,
                'Logbook penugasan disetujui',
            );

            return $segar->refresh();
        });
    }

    public function mintaRevisi(
        Logbook $logbook,
        User $pemeriksa,
        string $catatan,
        ?int $versiDiharapkan = null,
    ): Logbook {
        $this->pastikanBolehMemeriksa($logbook, $pemeriksa);

        if (blank($catatan)) {
            throw ValidationException::withMessages(['catatan_admin' => 'Catatan wajib diisi saat meminta revisi.']);
        }

        return DB::transaction(function () use ($logbook, $pemeriksa, $catatan, $versiDiharapkan) {
            /** @var Logbook $segar */
            $segar = Logbook::lockForUpdate()->findOrFail($logbook->id);

            if ($segar->status !== StatusLogbook::Dikirim) {
                throw ValidationException::withMessages(['status' => 'Hanya logbook berstatus Dikirim yang bisa diminta revisi.']);
            }

            if ($versiDiharapkan !== null && $segar->versi !== $versiDiharapkan) {
                throw ValidationException::withMessages([
                    'versi' => 'Versi logbook sudah berubah. Muat ulang daftar sebelum memutuskan.',
                ]);
            }

            $segar->status = StatusLogbook::PerluRevisi;
            $segar->catatan_admin = $catatan;
            $segar->diperiksa_oleh = $pemeriksa->id;
            $segar->diperiksa_at = now();
            $segar->save();

            $this->catatRiwayat($segar);

            $this->poinService->batalkan(
                $segar->user,
                PoinSumber::Logbook,
                $segar->id,
                $pemeriksa,
                'Logbook perlu revisi',
            );

            return $segar->refresh();
        });
    }

    public function kirimHarian(
        User $user,
        string $tanggal,
        string $uraian,
        ?string $hasil = null,
        ?string $lampiran = null,
    ): LogbookHarian {
        $hariIni = now(config('app.redaksi_timezone', 'Asia/Jakarta'))->toDateString();

        if (Carbon::parse($tanggal)->toDateString() !== $hariIni) {
            throw ValidationException::withMessages([
                'tanggal' => 'Logbook harian hanya bisa diisi untuk hari ini.',
            ]);
        }

        $tanggal = $hariIni;

        return DB::transaction(function () use ($user, $tanggal, $uraian, $hasil, $lampiran) {
            /** @var LogbookHarian|null $entri */
            $entri = LogbookHarian::where('user_id', $user->id)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            $baru = ! $entri;

            if (! $entri) {
                $entri = new LogbookHarian([
                    'user_id' => $user->id,
                    'tanggal' => $tanggal,
                    'versi' => 1,
                ]);
            } else {
                $entri->versi += 1;
            }

            $entri->uraian = $uraian;
            $entri->hasil = $hasil;
            if ($lampiran !== null) {
                $entri->file_lampiran = $lampiran;
            }
            $entri->save();

            if ($baru) {
                $this->poinService->catat(
                    $user,
                    PoinSumber::LogbookHarian,
                    $entri->id,
                    $entri->tanggal,
                    null,
                    'Logbook harian pertama',
                );
            }

            return $entri->refresh();
        });
    }

    private function pastikanBolehMemeriksa(Logbook $logbook, User $pemeriksa): void
    {
        if (! $pemeriksa->canApproveLogbook()) {
            throw ValidationException::withMessages(['pemeriksa' => 'Anda tidak berwenang menyetujui logbook.']);
        }

        if ($pemeriksa->isKoordinator()) {
            $divisiPemilik = $logbook->user?->divisi_id;
            if ($divisiPemilik === null || $pemeriksa->divisi_id !== $divisiPemilik) {
                throw ValidationException::withMessages(['pemeriksa' => 'Logbook ini berada di luar divisi Anda.']);
            }
        }
    }
}
