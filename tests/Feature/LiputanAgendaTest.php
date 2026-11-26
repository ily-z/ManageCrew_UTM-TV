<?php

namespace Tests\Feature;

use App\Filament\Resources\Agenda\Pages\CreateAgenda;
use App\Filament\Resources\Liputan\Pages\CreateLiputan;
use App\Filament\Resources\Liputan\Pages\ListLiputan;
use App\Models\Division;
use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LiputanAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_membuat_liputan_lalu_menugaskan_anggota(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);
        $reporter = Division::create(['nama' => 'Reporter', 'slug' => 'reporter', 'aktif' => true]);
        $crew = User::factory()->create([
            'name' => 'Umar Reporter',
            'role' => 'staff_muda',
            'divisi_id' => $reporter->id,
            'status_aktif' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(CreateLiputan::class)
            ->fillForm([
                'nama' => 'Liputan HUT Kampus',
                'tanggal' => '2026-12-01',
                'waktu_mulai' => '09:00',
                'lokasi' => 'Gedung Rektorat',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $liputan = Kegiatan::where('nama', 'Liputan HUT Kampus')->firstOrFail();

        $this->assertSame('liputan', $liputan->jenis->value);
        $this->assertSame('berjalan', $liputan->status->value);
        $this->assertSame('Gedung Rektorat', $liputan->lokasi);
        $this->assertSame('11:00:00', $liputan->waktu_selesai);

        Livewire::actingAs($admin)
            ->test(ListLiputan::class)
            ->callTableAction('tugaskanAnggota', $liputan, data: [
                'jobdesk_reporter' => $crew->id,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('produksi_slot', [
            'kegiatan_id' => $liputan->id,
            'jobdesk' => 'Reporter',
        ]);
        $this->assertDatabaseHas('penugasan', [
            'kegiatan_id' => $liputan->id,
            'user_id' => $crew->id,
            'jobdesk' => 'Reporter',
            'selesai_at' => null,
        ]);
        $this->assertDatabaseHas('kegiatan_anggota', [
            'kegiatan_id' => $liputan->id,
            'user_id' => $crew->id,
        ]);
    }

    public function test_admin_membuat_agenda(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);

        Livewire::actingAs($admin)
            ->test(CreateAgenda::class)
            ->fillForm([
                'nama' => 'Rapat Redaksi',
                'tanggal' => '2026-12-02',
                'waktu_mulai' => '13:30',
                'lokasi' => 'Ruang Rapat',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('kegiatan', [
            'nama' => 'Rapat Redaksi',
            'jenis' => 'agenda',
            'status' => 'berjalan',
            'lokasi' => 'Ruang Rapat',
        ]);
    }
}
