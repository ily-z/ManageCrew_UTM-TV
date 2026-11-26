<?php

namespace Tests\Feature;

use App\Enums\PoinSumber;
use App\Filament\Pages\LaporanBulanan;
use App\Filament\Resources\EvaluasiBulananResource\Pages\CreateEvaluasiBulanan;
use App\Filament\Widgets\KlasemenDivisi;
use App\Filament\Widgets\StatsOverview;
use App\Models\Division;
use App\Models\EvaluasiBulanan;
use App\Models\PoinMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_koordinator_dan_halaman_laporan_admin_merender(): void
    {
        $divisi = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);

        $koordinator = User::factory()->create([
            'role' => 'staff_ahli',
            'divisi_id' => $divisi->id,
            'status_aktif' => true,
        ]);

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'status_aktif' => true,
        ]);

        Livewire::actingAs($koordinator)
            ->test(StatsOverview::class)
            ->assertOk();

        Livewire::actingAs($koordinator)
            ->test(KlasemenDivisi::class)
            ->assertOk()
            ->assertSee('Klasemen Divisi');

        Livewire::actingAs($admin)
            ->test(LaporanBulanan::class)
            ->assertOk();
    }

    public function test_klasemen_koordinator_menampilkan_peringkat_organisasi_dan_evaluasi(): void
    {
        $reporter = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);
        $host = Division::create(['nama' => 'Host', 'slug' => 'host']);

        $koordinator = User::factory()->create([
            'role' => 'staff_ahli',
            'divisi_id' => $reporter->id,
            'status_aktif' => true,
        ]);
        $anggota = User::factory()->create([
            'name' => 'Anggota Reporter',
            'role' => 'staff_muda',
            'divisi_id' => $reporter->id,
            'status_aktif' => true,
        ]);
        $lain = User::factory()->create([
            'name' => 'Anggota Host',
            'role' => 'staff_muda',
            'divisi_id' => $host->id,
            'status_aktif' => true,
        ]);

        PoinMutasi::create([
            'user_id' => $anggota->id,
            'sumber' => PoinSumber::Piket,
            'sumber_id' => 1,
            'periode' => now()->toDateString(),
            'nilai' => 10,
        ]);
        PoinMutasi::create([
            'user_id' => $lain->id,
            'sumber' => PoinSumber::Piket,
            'sumber_id' => 2,
            'periode' => now()->toDateString(),
            'nilai' => 2,
        ]);
        EvaluasiBulanan::create([
            'user_id' => $anggota->id,
            'penilai_id' => $koordinator->id,
            'bulan' => now()->startOfMonth()->toDateString(),
            'catatan' => 'Konsisten dan cepat.',
        ]);

        Livewire::actingAs($koordinator)
            ->test(KlasemenDivisi::class)
            ->assertOk()
            ->assertSee('Anggota Reporter')
            ->assertSee('#1')
            ->assertSee('Konsisten dan cepat.')
            ->assertDontSee('Anggota Host');
    }

    public function test_laporan_absensi_hanya_untuk_admin_utama(): void
    {
        $crew = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);
        $admin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);

        $this->actingAs($crew)->get('/superadmin/laporan/absensi')->assertForbidden();
        $this->actingAs($admin)->get('/superadmin/laporan/absensi')->assertOk();
    }

    public function test_super_admin_bisa_melakukan_apa_yang_admin_bisa(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'status_aktif' => true]);
        $staffAhli = User::factory()->create(['role' => 'staff_ahli', 'status_aktif' => true]);
        $staffMuda = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);

        $this->assertTrue($superAdmin->canEvaluateMonthly());
        $this->assertSame($admin->canEvaluateMonthly(), $superAdmin->canEvaluateMonthly());
        $this->assertTrue($staffAhli->canEvaluateMonthly());
        $this->assertFalse($staffMuda->canEvaluateMonthly());

        Livewire::actingAs($superAdmin)
            ->test(CreateEvaluasiBulanan::class)
            ->fillForm([
                'user_id' => $staffMuda->id,
                'bulan' => now()->startOfMonth()->toDateString(),
                'catatan' => 'Kinerja bulan ini baik.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('evaluasi_bulanan', [
            'user_id' => $staffMuda->id,
            'penilai_id' => $superAdmin->id,
            'catatan' => 'Kinerja bulan ini baik.',
        ]);
    }
}
