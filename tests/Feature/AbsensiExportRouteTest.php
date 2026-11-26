<?php

namespace Tests\Feature;

use App\Models\AbsensiPiket;
use App\Models\Division;
use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiExportRouteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(bool $aktif = true): User
    {
        return User::factory()->create(['role' => 'super_admin', 'status_aktif' => $aktif]);
    }

    private function jadwal(): JadwalPiket
    {
        return JadwalPiket::create([
            'hari' => now(config('app.redaksi_timezone', 'Asia/Jakarta'))->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ]);
    }

    private function absensi(JadwalPiket $jadwal, User $crew, string $status): AbsensiPiket
    {
        return AbsensiPiket::create([
            'jadwal_piket_id' => $jadwal->id,
            'user_id' => $crew->id,
            'waktu_scan' => now(),
            'status' => $status,
        ]);
    }

    public function test_csv_export_menghormati_filter_divisi_dan_status(): void
    {
        $divisi = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);
        $hadir = User::factory()->create([
            'name' => 'Crew Hadir',
            'role' => 'staff_muda',
            'status_aktif' => true,
            'divisi_id' => $divisi->id,
        ]);
        $izin = User::factory()->create([
            'name' => 'Crew Izin',
            'role' => 'staff_muda',
            'status_aktif' => true,
            'divisi_id' => $divisi->id,
        ]);

        $jadwal = $this->jadwal();
        $jadwal->anggota()->attach([$hadir->id, $izin->id]);
        $this->absensi($jadwal, $hadir, 'hadir');
        $this->absensi($jadwal, $izin, 'izin');

        $response = $this->actingAs($this->admin())->get(route('superadmin.absensi.export', [
            'jenis' => 'piket',
            'bulan' => now(config('app.redaksi_timezone'))->format('Y-m'),
            'divisi_id' => $divisi->id,
            'status' => 'hadir',
            'format' => 'csv',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $isi = $response->getFile()->getContent();
        $this->assertStringContainsString('Crew Hadir', $isi);
        $this->assertStringNotContainsString('Crew Izin', $isi);
        $this->assertStringContainsString('Subtotal per Divisi', $isi);
        $this->assertStringContainsString('Reporter","1 baris', $isi);
    }

    public function test_cetak_menampilkan_subtotal_divisi(): void
    {
        $divisi = Division::create(['nama' => 'Editor', 'slug' => 'editor']);
        $crew = User::factory()->create([
            'name' => 'Crew Editor',
            'role' => 'staff_muda',
            'status_aktif' => true,
            'divisi_id' => $divisi->id,
        ]);

        $jadwal = $this->jadwal();
        $jadwal->anggota()->attach($crew->id);
        $this->absensi($jadwal, $crew, 'hadir');

        $this->actingAs($this->admin())
            ->get(route('superadmin.absensi.cetak', [
                'jenis' => 'piket',
                'bulan' => now(config('app.redaksi_timezone'))->format('Y-m'),
            ]))
            ->assertOk()
            ->assertSee('Crew Editor')
            ->assertSee('Subtotal Editor');
    }

    public function test_export_ditolak_untuk_bukan_admin(): void
    {
        $koordinator = User::factory()->create(['role' => 'staff_ahli', 'status_aktif' => true]);

        $this->actingAs($koordinator)
            ->get(route('superadmin.absensi.export'))
            ->assertForbidden();
    }

    public function test_export_ditolak_untuk_admin_nonaktif(): void
    {
        $this->actingAs($this->admin(false))
            ->get(route('superadmin.absensi.export'))
            ->assertForbidden();
    }
}
