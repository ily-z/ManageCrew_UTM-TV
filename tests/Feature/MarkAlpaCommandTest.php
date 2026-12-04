<?php

namespace Tests\Feature;

use App\Enums\StatusAbsensi;
use App\Models\Division;
use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MarkAlpaCommandTest extends TestCase
{
    use RefreshDatabase;

    private function crew(): User
    {
        $divisi = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);

        return User::factory()->create([
            'role' => 'staff_muda',
            'divisi_id' => $divisi->id,
            'status_aktif' => true,
        ]);
    }

    private function jadwal(string $hari, string $mulai, string $selesai, User $crew): JadwalPiket
    {
        $jadwal = JadwalPiket::create([
            'hari' => $hari,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
        ]);
        $jadwal->anggota()->attach($crew->id);
        $jadwal->syncAbsensiRows();

        return $jadwal;
    }

    public function test_sesi_lintas_hari_belum_alpa_sebelum_jam_selesai_berikutnya(): void
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $this->travelTo(Carbon::parse('2026-12-01 23:00:00', $zona));

        try {
            $crew = $this->crew();
            $this->jadwal('2026-12-01', '22:00', '02:00', $crew);

            $this->artisan('absensi:mark-alpa')->assertSuccessful();

            $this->assertSame(
                StatusAbsensi::BelumAbsen,
                $crew->absensiPiket()->firstOrFail()->status,
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_sesi_lintas_hari_menjadi_alpa_setelah_jam_selesai(): void
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $this->travelTo(Carbon::parse('2026-12-01 03:00:00', $zona));

        try {
            $crew = $this->crew();
            $this->jadwal('2026-11-30', '22:00', '02:00', $crew);

            $this->artisan('absensi:mark-alpa')->assertSuccessful();

            $this->assertSame(
                StatusAbsensi::Alpa,
                $crew->absensiPiket()->firstOrFail()->status,
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_sesi_normal_hari_ini_menjadi_alpa_setelah_jam_selesai(): void
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $this->travelTo(Carbon::parse('2026-12-01 13:00:00', $zona));

        try {
            $crew = $this->crew();
            $this->jadwal('2026-12-01', '08:00', '12:00', $crew);

            $this->artisan('absensi:mark-alpa')->assertSuccessful();

            $this->assertSame(
                StatusAbsensi::Alpa,
                $crew->absensiPiket()->firstOrFail()->status,
            );
        } finally {
            $this->travelBack();
        }
    }
}
