<?php

namespace Tests\Feature;

use App\Filament\Resources\StaffMudaResource\Pages\ListStaffMuda;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Tests\TestCase;

class RolePanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_setiap_peran_hanya_bisa_membuka_panelnya_sendiri(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'status_aktif' => true]);
        $staffAhli = User::factory()->create(['role' => 'staff_ahli', 'status_aktif' => true]);

        $this->actingAs($superAdmin)->get('/superadmin')->assertOk();
        $this->actingAs($superAdmin)->get('/admin')->assertForbidden();
        $this->actingAs($superAdmin)->get('/staff-ahli')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/superadmin')->assertForbidden();
        $this->actingAs($admin)->get('/staff-ahli')->assertForbidden();

        $this->actingAs($staffAhli)->get('/staff-ahli')->assertOk();
        $this->actingAs($staffAhli)->get('/admin')->assertForbidden();
        $this->actingAs($staffAhli)->get('/superadmin')->assertForbidden();
    }

    public function test_staff_muda_tidak_bisa_membuka_panel_staff(): void
    {
        $crew = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);

        $this->actingAs($crew)->get('/superadmin')->assertForbidden();
        $this->actingAs($crew)->get('/admin')->assertForbidden();
        $this->actingAs($crew)->get('/staff-ahli')->assertForbidden();
    }

    public function test_portal_crew_melayani_rute_bersarang(): void
    {
        $crew = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);

        $this->actingAs($crew)->get('/staff-muda')->assertOk();
        $this->actingAs($crew)->get('/staff-muda/absen')->assertOk();
        $this->actingAs($crew)->get('/staff-muda/logbook')->assertOk();
    }

    public function test_login_mengembalikan_tujuan_sesuai_peran(): void
    {
        $harapan = [
            'super_admin' => '/superadmin',
            'admin' => '/admin',
            'staff_ahli' => '/staff-ahli',
            'staff_muda' => '/staff-muda',
        ];

        foreach ($harapan as $role => $redirect) {
            $user = User::factory()->create([
                'role' => $role,
                'status_aktif' => true,
                'password' => 'password',
            ]);

            $this->withHeader('Referer', config('app.url').'/login')
                ->postJson('/api/auth/login', [
                    'email' => $user->email,
                    'password' => 'password',
                ])
                ->assertOk()
                ->assertJsonPath('redirect', $redirect);

            $this->withHeader('Referer', config('app.url').'/login')
                ->postJson('/api/auth/logout');
        }
    }

    public function test_google_callback_mengarahkan_panel_ke_backend_dan_crew_ke_frontend(): void
    {
        $superAdmin = User::factory()->create([
            'email' => 'superadmin.oauth@example.com',
            'role' => 'super_admin',
            'status_aktif' => true,
        ]);

        Socialite::shouldReceive('driver->user')->once()->andReturn(SocialiteUser::fake([
            'id' => 'google-superadmin',
            'email' => $superAdmin->email,
            'name' => $superAdmin->name,
        ]));

        $this->get('/api/auth/google/callback')->assertRedirect(url('/superadmin'));

        $this->assertAuthenticatedAs($superAdmin);

        $crew = User::factory()->create([
            'email' => 'crew.oauth@example.com',
            'role' => 'staff_muda',
            'status_aktif' => true,
        ]);

        Socialite::shouldReceive('driver->user')->once()->andReturn(SocialiteUser::fake([
            'id' => 'google-crew',
            'email' => $crew->email,
            'name' => $crew->name,
        ]));

        $frontend = rtrim(config('app.frontend_url') ?: env('FRONTEND_URL', url('/')), '/');

        $this->get('/api/auth/google/callback')->assertRedirect($frontend.'/staff-muda');

        $this->assertAuthenticatedAs($crew);
    }

    public function test_menu_super_admin_lengkap(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);

        $this->actingAs($superAdmin)
            ->get('/superadmin')
            ->assertOk()
            ->assertSee('Tambah Staff')
            ->assertSee('Realisasi Bulanan')
            ->assertSee('Jadwal Piket');
    }

    public function test_menu_admin_terfilter(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status_aktif' => true]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Jadwal Piket')
            ->assertDontSee('Tambah Staff')
            ->assertDontSee('Realisasi Bulanan');
    }

    public function test_menu_staff_ahli_terfilter(): void
    {
        $staffAhli = User::factory()->create(['role' => 'staff_ahli', 'status_aktif' => true]);

        $this->actingAs($staffAhli)
            ->get('/staff-ahli')
            ->assertOk()
            ->assertSee('Staff Muda')
            ->assertSee('Logbook')
            ->assertDontSee('Tambah Staff')
            ->assertDontSee('Realisasi Bulanan')
            ->assertDontSee('Jadwal Piket')
            ->assertDontSee('Liputan')
            ->assertDontSee('Agenda');
    }

    public function test_staff_ahli_hanya_melihat_staff_muda_divisinya(): void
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

        Livewire::actingAs($koordinator)
            ->test(ListStaffMuda::class)
            ->assertCanSeeTableRecords([$anggota])
            ->assertCanNotSeeTableRecords([$lain]);
    }
}
