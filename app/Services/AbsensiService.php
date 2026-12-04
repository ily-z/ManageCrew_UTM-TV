<?php

namespace App\Services;

use App\Enums\PoinSumber;
use App\Enums\StatusAbsensi;
use App\Enums\StatusApprovalIzin;
use App\Models\AbsensiKegiatan;
use App\Models\AbsensiPiket;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\KoreksiAbsensi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AbsensiService
{
    public const TOLERANSI_TERLAMBAT_MENIT = 15;

    public const BUKA_SEBELUM_MENIT = 60;

    public function __construct(private PoinService $poinService) {}

    /**
     * @param  array{status: string, keterangan?: ?string, foto_file?: ?string, bukti_file?: ?string, lokasi_lat?: mixed, lokasi_lng?: mixed, kunci_permintaan?: ?string}  $data
     * @return array{0: AbsensiPiket|AbsensiKegiatan, 1: string, 2: bool}
     */
    public function kirim(User $user, string $tipe, int $referenceId, array $data): array
    {
        return $this->simpan($user, $tipe, $referenceId, $data, 'form');
    }

    /**
     * @param  array{status: string, keterangan?: ?string, foto_file?: ?string, bukti_file?: ?string, lokasi_lat?: mixed, lokasi_lng?: mixed, kunci_permintaan?: ?string}  $data
     * @return array{0: AbsensiPiket|AbsensiKegiatan, 1: string, 2: bool}
     */
    private function simpan(User $user, string $tipe, int $referenceId, array $data, string $kanal): array
    {
        if (! $user->status_aktif) {
            throw ValidationException::withMessages(['status' => 'Akun Anda nonaktif. Hubungi admin.']);
        }

        $statusDiminta = StatusAbsensi::from($data['status']);
        if (! in_array($statusDiminta, [StatusAbsensi::Hadir, StatusAbsensi::Izin, StatusAbsensi::Sakit], true)) {
            throw ValidationException::withMessages(['status' => 'Status absensi tidak dikenal.']);
        }

        if (! in_array($tipe, ['piket', 'kegiatan'], true)) {
            throw ValidationException::withMessages(['tipe' => 'Jenis absensi tidak dikenal.']);
        }

        $kunci = $data['kunci_permintaan'] ?? null;
        $absensiClass = $tipe === 'piket' ? AbsensiPiket::class : AbsensiKegiatan::class;
        $kolomReferensi = $tipe === 'piket' ? 'jadwal_piket_id' : 'kegiatan_id';

        // Kirim ulang dengan kunci yang sama harus mengembalikan hasil tersimpan,
        // termasuk setelah jam sesi ditutup atau lampiran tidak dikirim ulang.
        if ($kunci) {
            $tersimpan = $absensiClass::where($kolomReferensi, $referenceId)
                ->where('user_id', $user->id)
                ->where('kunci_permintaan', $kunci)
                ->first();

            if ($tersimpan) {
                return [$tersimpan, $tipe, true];
            }
        }

        [$absensiClass, $kolomReferensi, $referensi, $mulai, $selesai, $periode] = $this->resolveReferensi(
            $user,
            $tipe,
            $referenceId,
        );

        $now = now();
        if ($now->lt($mulai->copy()->subMinutes(self::BUKA_SEBELUM_MENIT))) {
            throw ValidationException::withMessages([
                'status' => 'Window absensi belum dibuka ('.$mulai->format('H:i').').',
            ]);
        }
        if ($now->gt($selesai)) {
            throw ValidationException::withMessages([
                'status' => 'Window absensi sudah ditutup.',
            ]);
        }

        if ($statusDiminta === StatusAbsensi::Hadir) {
            if ($kanal === 'form') {
                if (empty($data['foto_file'])) {
                    throw ValidationException::withMessages(['foto' => 'Foto kehadiran wajib diambil.']);
                }
                if (! isset($data['lokasi_lat'], $data['lokasi_lng'])) {
                    throw ValidationException::withMessages(['lokasi' => 'Lokasi wajib diaktifkan untuk absensi Hadir.']);
                }
            }
        } else {
            if (blank($data['keterangan'] ?? null)) {
                throw ValidationException::withMessages(['keterangan' => 'Keterangan wajib diisi untuk Izin atau Sakit.']);
            }
            if (empty($data['bukti_file'])) {
                throw ValidationException::withMessages(['bukti' => 'Bukti wajib diunggah untuk Izin atau Sakit.']);
            }
        }

        try {
            return DB::transaction(function () use (
                $absensiClass,
                $kolomReferensi,
                $referenceId,
                $user,
                $statusDiminta,
                $data,
                $kanal,
                $now,
                $mulai,
                $periode,
                $kunci,
                $tipe,
            ) {
                /** @var AbsensiPiket|AbsensiKegiatan|null $absensi */
                $absensi = $absensiClass::where($kolomReferensi, $referenceId)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($absensi && $kunci && $absensi->kunci_permintaan === $kunci) {
                    return [$absensi, $tipe, true];
                }

                if ($absensi && in_array($absensi->status, [StatusAbsensi::Hadir, StatusAbsensi::Terlambat], true)) {
                    throw ValidationException::withMessages([
                        'status' => "Anda sudah tercatat dengan status '{$absensi->status->getLabel()}' pada sesi ini.",
                    ]);
                }

                if (! $absensi) {
                    $absensi = new $absensiClass;
                    $absensi->{$kolomReferensi} = $referenceId;
                    $absensi->user_id = $user->id;
                }

                $statusAkhir = $statusDiminta;
                $waktuScan = null;

                if ($statusDiminta === StatusAbsensi::Hadir) {
                    $batasTerlambat = $mulai->copy()->addMinutes(self::TOLERANSI_TERLAMBAT_MENIT);
                    $statusAkhir = $now->lte($batasTerlambat) ? StatusAbsensi::Hadir : StatusAbsensi::Terlambat;
                    $waktuScan = $now;
                }

                $absensi->status = $statusAkhir;
                $absensi->waktu_scan = $waktuScan;
                $absensi->waktu_terima = $now;
                $absensi->dikirim_via = $kanal;
                $absensi->keterangan = $data['keterangan'] ?? null;
                $absensi->kunci_permintaan = $kunci;
                $absensi->foto_file = $data['foto_file'] ?? $absensi->foto_file;
                $absensi->bukti_file = $data['bukti_file'] ?? $absensi->bukti_file;

                if (isset($data['lokasi_lat'])) {
                    $absensi->lokasi_lat = $data['lokasi_lat'];
                }
                if (isset($data['lokasi_lng'])) {
                    $absensi->lokasi_lng = $data['lokasi_lng'];
                }

                if ($statusAkhir === StatusAbsensi::Hadir || $statusAkhir === StatusAbsensi::Terlambat) {
                    $absensi->status_approval_izin = null;
                } else {
                    $absensi->status_approval_izin = StatusApprovalIzin::Pending;
                }

                $absensi->save();

                $this->sinkronkanPoin($absensi, $tipe, $periode);

                return [$absensi->refresh(), $tipe, false];
            });
        } catch (QueryException $e) {
            if (! $this->pelanggaranUnik($e)) {
                throw $e;
            }

            // Dua permintaan identik bisa menyentuh batas unik (sesi, user) atau
            // (user, kunci) secara bersamaan. Kembalikan baris yang sudah tersimpan.
            $tersimpan = $absensiClass::where($kolomReferensi, $referenceId)
                ->where('user_id', $user->id)
                ->when($kunci, fn ($q) => $q->where('kunci_permintaan', $kunci))
                ->first();

            if (! $tersimpan) {
                throw $e;
            }

            return [$tersimpan, $tipe, true];
        }
    }

    private function pelanggaranUnik(QueryException $e): bool
    {
        $kode = (string) $e->getCode();

        return in_array($kode, ['23000', '23505'], true)
            || str_contains(strtolower($e->getMessage()), 'unique');
    }

    public function koreksi(
        User $pelaku,
        string $tipe,
        int $absensiId,
        StatusAbsensi $statusBaru,
        string $alasan,
    ): AbsensiPiket|AbsensiKegiatan {
        if (! in_array($statusBaru, [StatusAbsensi::Hadir, StatusAbsensi::Alpa, StatusAbsensi::Izin, StatusAbsensi::Sakit], true)) {
            throw ValidationException::withMessages(['status' => 'Koreksi hanya untuk Hadir, Alpa, Izin, atau Sakit.']);
        }

        $class = $tipe === 'piket' ? AbsensiPiket::class : AbsensiKegiatan::class;

        return DB::transaction(function () use ($class, $absensiId, $pelaku, $statusBaru, $alasan, $tipe) {
            /** @var AbsensiPiket|AbsensiKegiatan $absensi */
            $absensi = $class::lockForUpdate()->findOrFail($absensiId);
            $statusLama = $absensi->status;

            if ($statusLama === $statusBaru) {
                return $absensi;
            }

            $periode = $tipe === 'piket'
                ? $absensi->jadwalPiket?->hari
                : $absensi->kegiatan?->tanggal;

            $absensi->status = $statusBaru;
            if ($statusBaru === StatusAbsensi::Hadir) {
                $absensi->waktu_scan ??= now();
                $absensi->waktu_terima ??= now();
                $absensi->status_approval_izin = null;
            } elseif ($statusBaru === StatusAbsensi::Alpa) {
                $absensi->status_approval_izin = null;
            } else {
                $absensi->status_approval_izin = StatusApprovalIzin::Approved;
            }
            $absensi->save();

            KoreksiAbsensi::create([
                'jenis' => $tipe,
                'absensi_id' => $absensi->id,
                'user_id' => $absensi->user_id,
                'pelaku_id' => $pelaku->id,
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru,
                'alasan' => $alasan,
            ]);

            $this->sinkronkanPoin($absensi, $tipe, $periode, $pelaku);

            return $absensi->refresh();
        });
    }

    public function sinkronkanPoin(
        AbsensiPiket|AbsensiKegiatan $absensi,
        string $tipe,
        ?CarbonInterface $periode,
        ?User $oleh = null,
    ): void {
        $user = $absensi->user;
        $sumber = $tipe === 'piket' ? PoinSumber::Piket : PoinSumber::Kegiatan;

        if ($absensi->status === StatusAbsensi::Hadir) {
            $this->poinService->catat(
                $user,
                $sumber,
                $absensi->id,
                $periode,
                $oleh,
                'Absensi '.$tipe.' hadir',
            );
        } else {
            $this->poinService->batalkan(
                $user,
                $sumber,
                $absensi->id,
                $oleh,
                'Absensi '.$tipe.' tidak hadir',
            );
        }
    }

    /**
     * @return array{0: class-string<AbsensiPiket|AbsensiKegiatan>, 1: string, 2: JadwalPiket|Kegiatan, 3: Carbon, 4: Carbon, 5: Carbon}
     */
    private function resolveReferensi(User $user, string $tipe, int $referenceId): array
    {
        if ($tipe === 'piket') {
            /** @var JadwalPiket|null $jadwal */
            $jadwal = JadwalPiket::find($referenceId);

            if (! $jadwal) {
                throw ValidationException::withMessages(['reference_id' => 'Jadwal piket tidak ditemukan.']);
            }

            if (! $jadwal->anggota()->where('users.id', $user->id)->exists()) {
                throw ValidationException::withMessages(['reference_id' => 'Anda tidak terjadwal pada piket ini.']);
            }

            [$mulai, $selesai] = $this->windowWaktu(
                $this->waktuLokal($jadwal->hari->toDateString(), $jadwal->jam_mulai),
                $this->waktuLokal($jadwal->hari->toDateString(), $jadwal->jam_selesai),
            );

            return [AbsensiPiket::class, 'jadwal_piket_id', $jadwal, $mulai, $selesai, $jadwal->hari->copy()];
        }

        if ($tipe !== 'kegiatan') {
            throw ValidationException::withMessages(['tipe' => 'Jenis absensi tidak dikenal.']);
        }

        /** @var Kegiatan|null $kegiatan */
        $kegiatan = Kegiatan::find($referenceId);

        if (! $kegiatan || ! $kegiatan->status->aktif()) {
            throw ValidationException::withMessages(['reference_id' => 'Kegiatan tidak ditemukan / belum aktif / dibatalkan.']);
        }

        $terjadwal = DB::table('kegiatan_anggota')
            ->where('kegiatan_id', $kegiatan->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $terjadwal) {
            throw ValidationException::withMessages(['reference_id' => 'Anda bukan peserta kegiatan ini.']);
        }

        [$mulai, $selesai] = $this->windowWaktu(
            $this->waktuLokal($kegiatan->tanggal->toDateString(), $kegiatan->waktu_mulai),
            $this->waktuLokal($kegiatan->tanggal->toDateString(), $kegiatan->waktu_selesai),
        );

        return [AbsensiKegiatan::class, 'kegiatan_id', $kegiatan, $mulai, $selesai, $kegiatan->tanggal->copy()];
    }

    private function waktuLokal(string $tanggal, string $jam): Carbon
    {
        return Carbon::parse($tanggal.' '.$jam, config('app.redaksi_timezone', 'Asia/Jakarta'));
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function windowWaktu(CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $mulai = Carbon::parse($mulai);
        $selesai = Carbon::parse($selesai);

        if ($selesai->lt($mulai)) {
            $selesai = $selesai->addDay();
        }

        return [$mulai, $selesai];
    }
}
