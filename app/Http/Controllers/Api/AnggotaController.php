<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EvaluasiBulanan;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\Nilai;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Services\PoinService;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AnggotaController extends Controller
{
    public function __construct(private PoinService $poinService) {}

    public function piketSaya(Request $request): JsonResponse
    {
        $user = $request->user();
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $now = now();

        $jadwal = JadwalPiket::with(['absensi' => fn ($q) => $q->where('user_id', $user->id)])
            ->whereHas('anggota', fn ($q) => $q->where('users.id', $user->id))
            ->orderByDesc('hari')
            ->limit(50)
            ->get()
            ->map(fn (JadwalPiket $j) => $this->petaPiket($j, $user, $now, $zona));

        return response()->json(['jadwal_piket' => $jadwal]);
    }

    public function kegiatanSaya(Request $request): JsonResponse
    {
        $user = $request->user();
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $now = now();

        $kegiatan = Kegiatan::with([
            'absensi' => fn ($q) => $q->where('user_id', $user->id),
            'anggota' => fn ($q) => $q->where('users.id', $user->id),
            'logbook' => fn ($q) => $q->where('user_id', $user->id)->latest('id'),
            'nilai' => fn ($q) => $q->where('user_id', $user->id),
        ])
            ->whereHas('anggota', fn ($q) => $q->where('users.id', $user->id))
            ->orderByDesc('tanggal')
            ->limit(50)
            ->get()
            ->map(fn (Kegiatan $k) => $this->petaKegiatan($k, $user, $now, $zona));

        return response()->json(['kegiatan' => $kegiatan]);
    }

    /**
     * @return array<string, mixed>
     */
    private function petaPiket(JadwalPiket $j, User $user, CarbonInterface $now, string $zona): array
    {
        $mulai = Carbon::parse($j->hari->toDateString().' '.$j->jam_mulai, $zona);
        $selesai = Carbon::parse($j->hari->toDateString().' '.$j->jam_selesai, $zona);
        if ($selesai->lt($mulai)) {
            $selesai->addDay();
        }

        $absensi = $j->absensi->first();

        return [
            'id' => $j->id,
            'nama' => 'Piket Redaksi',
            'hari' => $j->hari->format('Y-m-d'),
            'jam_mulai' => $j->jam_mulai,
            'jam_selesai' => $j->jam_selesai,
            'buka_at' => $mulai->copy()->subHour()->toIso8601String(),
            'tutup_at' => $selesai->toIso8601String(),
            'sedang_terbuka' => $now->between($mulai->copy()->subHour(), $selesai),
            'can_absen' => $now->between($mulai->copy()->subHour(), $selesai)
                && ! in_array($absensi?->status?->value, ['hadir', 'terlambat', 'izin', 'sakit'], true),
            'lokasi' => null,
            'absensi' => $absensi,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function petaKegiatan(Kegiatan $k, User $user, CarbonInterface $now, string $zona): array
    {
        $mulai = Carbon::parse($k->tanggal->toDateString().' '.$k->waktu_mulai, $zona);
        $selesai = Carbon::parse($k->tanggal->toDateString().' '.$k->waktu_selesai, $zona);
        if ($selesai->lt($mulai)) {
            $selesai->addDay();
        }
        $absensi = $k->absensi->first();

        return [
            'id' => $k->id,
            'nama' => $k->nama,
            'jenis' => $k->jenis,
            'tanggal' => $k->tanggal->format('Y-m-d'),
            'waktu_mulai' => $k->waktu_mulai,
            'waktu_selesai' => $k->waktu_selesai,
            'lokasi' => $k->lokasi,
            'deskripsi' => $k->deskripsi,
            'status' => $k->status,
            'tugas_saya' => $k->anggota->firstWhere('id', $user->id)?->pivot?->tugas
                ?? \DB::table('kegiatan_anggota')
                    ->where('kegiatan_id', $k->id)
                    ->where('user_id', $user->id)
                    ->value('tugas'),
            'buka_at' => $mulai->copy()->subHour()->toIso8601String(),
            'tutup_at' => $selesai->toIso8601String(),
            'sedang_terbuka' => $k->status->aktif()
                && $now->between($mulai->copy()->subHour(), $selesai),
            'can_absen' => $k->status->aktif()
                && $now->between($mulai->copy()->subHour(), $selesai)
                && ! in_array($absensi?->status?->value, ['hadir', 'terlambat', 'izin', 'sakit'], true),
            'absensi' => $absensi?->only(['status', 'waktu_scan', 'waktu_terima']),
            'logbook' => $k->logbook->first(),
            'nilai' => $k->nilai->first(),
        ];
    }

    /**
     * Ringkas muatan beranda crew: sesi aktif/hari ini, tugas terdekat, dan poin.
     * Riwayat lama tidak ikut terkirim — dimuat lewat endpoint tersendiri saat dibuka.
     */
    public function beranda(Request $request): JsonResponse
    {
        $user = $request->user();
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $now = now();
        $hariIni = $now->setTimezone($zona)->toDateString();

        // Sesi yang masih bisa diakses hari ini (piket & kegiatan berjalan/selesai).
        $piket = JadwalPiket::with(['absensi' => fn ($q) => $q->where('user_id', $user->id)])
            ->whereHas('anggota', fn ($q) => $q->where('users.id', $user->id))
            ->whereDate('hari', $hariIni)
            ->orderBy('jam_mulai')
            ->get()
            ->map(fn (JadwalPiket $j) => $this->petaPiket($j, $user, $now, $zona));

        $kegiatan = Kegiatan::with([
            'absensi' => fn ($q) => $q->where('user_id', $user->id),
            'anggota' => fn ($q) => $q->where('users.id', $user->id),
            'logbook' => fn ($q) => $q->where('user_id', $user->id)->latest('id'),
            'nilai' => fn ($q) => $q->where('user_id', $user->id),
        ])
            ->whereHas('anggota', fn ($q) => $q->where('users.id', $user->id))
            ->whereDate('tanggal', $hariIni)
            ->get()
            ->map(fn (Kegiatan $k) => $this->petaKegiatan($k, $user, $now, $zona));

        // Tugas terdekat: kegiatan aktif mulai hari ini ke depan, paling dekat dahulu.
        $terdekat = Kegiatan::with([
            'absensi' => fn ($q) => $q->where('user_id', $user->id),
            'anggota' => fn ($q) => $q->where('users.id', $user->id),
            'logbook' => fn ($q) => $q->where('user_id', $user->id)->latest('id'),
            'nilai' => fn ($q) => $q->where('user_id', $user->id),
        ])
            ->whereHas('anggota', fn ($q) => $q->where('users.id', $user->id))
            ->whereDate('tanggal', '>=', $hariIni)
            ->whereIn('status', ['berjalan', 'selesai'])
            ->orderBy('tanggal')
            ->orderBy('waktu_mulai')
            ->limit(5)
            ->get()
            ->map(fn (Kegiatan $k) => $this->petaKegiatan($k, $user, $now, $zona));

        $tahun = (int) $now->setTimezone($zona)->year;
        $bulan = (int) $now->setTimezone($zona)->month;
        $awal = Carbon::create($tahun, $bulan, 1, 0, 0, 0, $zona);
        $akhir = $awal->copy()->endOfMonth();

        $poin = $this->poinService->saldo($user, $awal, $akhir);

        return response()->json([
            'hari' => $hariIni,
            'zona' => $zona,
            'sesi' => [
                ...$piket->map(fn (array $s) => [...$s, 'tipe' => 'piket']),
                ...$kegiatan->map(fn (array $s) => [...$s, 'tipe' => 'kegiatan']),
            ],
            'terdekat' => $terdekat,
            'poin' => $poin,
        ]);
    }

    public function nilaiSaya(Request $request): JsonResponse
    {
        $nilai = Nilai::with('kegiatan:id,nama,tanggal,jenis')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        $rataRata = round((float) $nilai->avg('nilai_total'), 2);

        return response()->json(['nilai' => $nilai, 'rata_rata' => $rataRata]);
    }

    public function poinSaya(Request $request): JsonResponse
    {
        $user = $request->user();
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $awal = Carbon::now($zona)->startOfMonth();
        $akhir = Carbon::now($zona)->endOfMonth();

        $riwayat = PoinMutasi::where('user_id', $user->id)
            ->whereDate('periode', '>=', $awal->toDateString())
            ->whereDate('periode', '<=', $akhir->toDateString())
            ->latest()
            ->limit(30)
            ->get();

        return response()->json([
            'saldo' => $this->poinService->saldo($user, $awal, $akhir),
            'rincian' => $this->poinService->rincian($user, $awal, $akhir),
            'peringkat' => $this->poinService->peringkat($user, $awal, $akhir),
            'riwayat' => $riwayat,
            'periode' => [
                'dari' => $awal->toDateString(),
                'sampai' => $akhir->toDateString(),
                'label' => $awal->locale('id')->translatedFormat('F Y'),
                'zona' => $zona,
            ],
        ]);
    }

    public function evaluasiSaya(Request $request): JsonResponse
    {
        $evaluasi = EvaluasiBulanan::with('penilai:id,name')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('bulan')
            ->limit(24)
            ->get();

        return response()->json([
            'evaluasi' => $evaluasi->map(fn ($e) => [
                'id' => $e->id,
                'bulan' => $e->bulan->format('Y-m'),
                'bulan_label' => $e->bulan->locale('id')->translatedFormat('F Y'),
                'catatan' => $e->catatan,
                'penilai' => $e->penilai?->name,
                'diubah_at' => $e->updated_at?->toIso8601String(),
            ]),
        ]);
    }
}
