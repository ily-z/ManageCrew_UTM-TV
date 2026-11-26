<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\TambahStaff;
use App\Filament\Resources\StaffAhliResource\Pages\ListStaffAhli;
use App\Filament\Resources\StaffMudaResource\Pages\ListStaffMuda;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AnggotaCrewMenuTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private Division $divisi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'status_aktif' => true,
        ]);

        $this->divisi = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);
    }

    public function test_menu_anggota_crew_tampil_di_sidebar_admin(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/superadmin')
            ->assertOk()
            ->assertSee('Anggota Crew')
            ->assertSee('Tambah Staff')
            ->assertSee('Staff Ahli')
            ->assertSee('Staff Muda');
    }

    public function test_tombol_tambah_staff_tersedia_di_daftar_anggota(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(ListStaffAhli::class)
            ->assertSee('Tambah Staff');

        Livewire::actingAs($this->superAdmin)
            ->test(ListStaffMuda::class)
            ->assertSee('Tambah Staff');

        $staffAhli = User::factory()->create([
            'role' => 'staff_ahli',
            'divisi_id' => $this->divisi->id,
            'status_aktif' => true,
        ]);

        Livewire::actingAs($staffAhli)
            ->test(ListStaffMuda::class)
            ->assertDontSee('Tambah Staff');
    }

    public function test_tambah_staff_menyimpan_anggota_baru(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(TambahStaff::class)
            ->fillForm([
                'role' => UserRole::StaffMuda->value,
                'name' => 'Budi Santoso',
                'no_induk' => '200123456',
                'email' => 'budi@student.trunojoyo.ac.id',
                'divisi_id' => $this->divisi->id,
                'jurusan' => 'Teknik Informatika',
                'foto' => UploadedFile::fake()->image('foto.jpg'),
                'password' => 'rahasia123',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'name' => 'Budi Santoso',
            'no_induk' => '200123456',
            'email' => 'budi@student.trunojoyo.ac.id',
            'role' => 'staff_muda',
            'divisi_id' => $this->divisi->id,
            'divisi' => 'Reporter',
            'jurusan' => 'Teknik Informatika',
            'status_aktif' => true,
        ]);
    }

    public function test_tambah_staff_menolak_email_di_luar_kampus(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(TambahStaff::class)
            ->fillForm([
                'role' => UserRole::StaffMuda->value,
                'name' => 'Budi Santoso',
                'no_induk' => '200123456',
                'email' => 'budi@gmail.com',
                'divisi_id' => $this->divisi->id,
                'jurusan' => 'Teknik Informatika',
                'foto' => UploadedFile::fake()->image('foto.jpg'),
            ])
            ->call('simpan')
            ->assertHasFormErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'budi@gmail.com']);
    }

    public function test_staff_ahli_menampilkan_semua_staff_dan_staff_muda_terpisah(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status_aktif' => true]);
        $staffAhli = User::factory()->create(['role' => 'staff_ahli', 'status_aktif' => true]);
        $staffMuda = User::factory()->create([
            'role' => 'staff_muda',
            'divisi_id' => $this->divisi->id,
            'status_aktif' => true,
        ]);

        Livewire::actingAs($this->superAdmin)
            ->test(ListStaffAhli::class)
            ->assertCanSeeTableRecords([$this->superAdmin, $admin, $staffAhli])
            ->assertCanNotSeeTableRecords([$staffMuda]);

        Livewire::actingAs($this->superAdmin)
            ->test(ListStaffMuda::class)
            ->assertCanSeeTableRecords([$staffMuda])
            ->assertCanNotSeeTableRecords([$this->superAdmin, $admin, $staffAhli]);
    }
}
