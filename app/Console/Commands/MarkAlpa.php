<?php

namespace App\Console\Commands;

use App\Enums\StatusAbsensi;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MarkAlpa extends Command
{
    protected $signature = 'absensi:mark-alpa';

    protected $description = 'Set status Alpa untuk slot piket/kegiatan yang sudah lewat tanpa absen & tanpa izin approved';

    public function handle(): int
    {
        $now = now();
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $wib = now($zona);
        $tanggal = $wib->toDateString();
        $jam = $wib->format('H:i:s');

        // --- Backfill: pastikan tiap anggota terjadwal punya baris absensi ---
        JadwalPiket::query()->whereDate('hari', '<=', $tanggal)->get()->each->syncAbsensiRows();
        Kegiatan::query()
            ->whereDate('tanggal', '<=', $tanggal)
            ->whereIn('status', ['berjalan', 'selesai'])
            ->get()->each->syncAbsensiRows();

        // --- Piket ---
        $piketTerlambat = DB::table('absensi_piket as a')
            ->join('jadwal_piket as j', 'j.id', '=', 'a.jadwal_piket_id')
            ->where('a.status', StatusAbsensi::BelumAbsen->value)
            ->where(function ($q) use ($tanggal, $jam) {
                $q->where(function ($sub) use ($tanggal, $jam) {
                    // Jadwal hari sebelumnya: sesi normal sudah lewat, sedangkan
                    // sesi lintas hari baru Alpa setelah jam selesainya lewat hari ini.
                    $sub->whereDate('j.hari', '<', $tanggal)
                        ->where(function ($selesai) use ($jam) {
                            $selesai->whereColumn('j.jam_selesai', '>=', 'j.jam_mulai')
                                ->orWhere(function ($lintas) use ($jam) {
                                    $lintas->whereColumn('j.jam_selesai', '<', 'j.jam_mulai')
                                        ->whereTime('j.jam_selesai', '<=', $jam);
                                });
                        });
                })->orWhere(function ($sub) use ($tanggal, $jam) {
                    // Jadwal hari ini: sesi lintas hari berakhir besok, jadi jangan
                    // ditandai Alpa sebelum tanggal berganti.
                    $sub->whereDate('j.hari', '=', $tanggal)
                        ->whereColumn('j.jam_selesai', '>=', 'j.jam_mulai')
                        ->whereTime('j.jam_selesai', '<', $jam);
                });
            })
            ->update([
                'a.status' => StatusAbsensi::Alpa->value,
                'a.updated_at' => $now,
            ]);

        // --- Kegiatan (kecuali masih draft) ---
        $kegiatanTerlambat = DB::table('absensi_kegiatan as a')
            ->join('kegiatan as k', 'k.id', '=', 'a.kegiatan_id')
            ->where('a.status', StatusAbsensi::BelumAbsen->value)
            ->whereIn('k.status', ['berjalan', 'selesai'])
            ->where(function ($q) use ($tanggal, $jam) {
                $q->where(function ($sub) use ($tanggal, $jam) {
                    // Kegiatan hari sebelumnya: sesi normal sudah lewat, sedangkan
                    // sesi lintas hari baru Alpa setelah jam selesainya lewat hari ini.
                    $sub->whereDate('k.tanggal', '<', $tanggal)
                        ->where(function ($selesai) use ($jam) {
                            $selesai->whereColumn('k.waktu_selesai', '>=', 'k.waktu_mulai')
                                ->orWhere(function ($lintas) use ($jam) {
                                    $lintas->whereColumn('k.waktu_selesai', '<', 'k.waktu_mulai')
                                        ->whereTime('k.waktu_selesai', '<=', $jam);
                                });
                        });
                })->orWhere(function ($sub) use ($tanggal, $jam) {
                    // Kegiatan hari ini: sesi lintas hari berakhir besok.
                    $sub->whereDate('k.tanggal', '=', $tanggal)
                        ->whereColumn('k.waktu_selesai', '>=', 'k.waktu_mulai')
                        ->whereTime('k.waktu_selesai', '<', $jam);
                });
            })
            ->update([
                'a.status' => StatusAbsensi::Alpa->value,
                'a.updated_at' => $now,
            ]);

        $this->info("Piket ditandai alpa: {$piketTerlambat}, kegiatan ditandai alpa: {$kegiatanTerlambat}");

        return self::SUCCESS;
    }
}
