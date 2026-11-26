<?php

namespace Tests\Feature\Api;

use App\Enums\StatusAbsensi;
use App\Enums\StatusLogbook;
use App\Enums\StatusNotifikasi;
use App\Jobs\KirimNotifikasiPenugasan;
use App\Models\AbsensiKegiatan;
use App\Models\Division;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\NotifikasiPenugasan;
use App\Models\Penugasan;
use App\Models\ProduksiSlot;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\ProduksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProduksiRollingTest extends TestCase
{
    use RefreshDatabase;

    private Division $divisi;

    private User $admin;

    private User $crewA;

    private User $crewB;

    private Kegiatan $kegiatan;

    private ProduksiSlot $slot;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->divisi = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);

        $this->admin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);
        $this->crewA = User::factory()->create([
            'role' => 'staff_muda',
            'divisi_id' => $this->divisi->id,
            'status_aktif' => true,
        ]);
        $this->crewB = User::factory()->create([
            'role' => 'staff_muda',
            'divisi_id' => $this->divisi->id,
            'status_aktif' => true,
        ]);

        $this->kegiatan = Kegiatan::create([
            'nama' => 'Liputan Rolling',
            'jenis' => 'liputan',
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '13:00',
            'lokasi' => 'Studio',
            'status' => 'berjalan',
            'dibuat_oleh' => $this->admin->id,
        ]);

        $this->slot = $this->kegiatan->slot()->create([
            'jobdesk' => 'Kameramen',
            'urutan' => 1,
        ]);
    }

    public function test_menugaskan_crew_membuat_penugasan_draf_logbook_dan_antrean_notifikasi(): void
    {
        $penugasan = app(ProduksiService::class)->tugaskan($this->slot, $this->crewA, $this->admin);

        $this->assertNull($penugasan->selesai_at);
        $this->assertSame($this->slot->id, (int) $penugasan->slot_aktif_id);
        $this->assertSame($this->divisi->id, (int) $penugasan->divisi_id);

        // Crew masuk daftar peserta dengan jobdesk slot.
        $this->assertDatabaseHas('kegiatan_anggota', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
            'tugas' => 'Kameramen',
        ]);

        // Draf logbook kosong sudah disiapkan untuk penugasan ini.
        $draf = Logbook::where('penugasan_id', $penugasan->id)->first();
        $this->assertNotNull($draf);
        $this->assertSame(StatusLogbook::Draft, $draf->status);
        $this->assertSame($this->crewA->id, (int) $draf->user_id);

        // Notifikasi masuk antrean worker.
        $this->assertDatabaseHas('notifikasi_penugasan', [
            'penugasan_id' => $penugasan->id,
            'user_id' => $this->crewA->id,
            'status' => StatusNotifikasi::Menunggu->value,
            'versi' => 1,
        ]);

        Queue::assertPushed(KirimNotifikasiPenugasan::class);

        // Jobdesk disalin ke penugasan agar riwayat tidak berubah saat slot diubah.
        $this->slot->update(['jobdesk' => 'Editor']);
        $this->assertSame('Kameramen', $penugasan->refresh()->jobdesk);
    }

    public function test_rolling_mengakhiri_penugasan_lama_dan_menolak_tautan_logbook_lama(): void
    {
        $service = app(ProduksiService::class);
        $lama = $service->tugaskan($this->slot, $this->crewA, $this->admin);
        $drafLama = Logbook::where('penugasan_id', $lama->id)->firstOrFail();

        // Riwayat absensi crew lama yang sudah final harus dipertahankan.
        AbsensiKegiatan::where('kegiatan_id', $this->kegiatan->id)
            ->where('user_id', $this->crewA->id)
            ->update([
                'status' => StatusAbsensi::Hadir,
                'waktu_scan' => now(),
            ]);

        $baru = $service->tugaskan($this->slot, $this->crewB, $this->admin);

        $this->assertNotNull($lama->refresh()->selesai_at);
        $this->assertNull($lama->slot_aktif_id);
        $this->assertSame(2, $lama->versi);
        $this->assertNull($baru->selesai_at);

        // Hanya satu penugasan aktif pada slot.
        $this->assertSame(1, Penugasan::where('slot_id', $this->slot->id)->whereNull('selesai_at')->count());

        // Crew lama keluar dari daftar peserta, crew baru masuk.
        $this->assertDatabaseMissing('kegiatan_anggota', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
        ]);
        $this->assertDatabaseHas('kegiatan_anggota', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewB->id,
            'tugas' => 'Kameramen',
        ]);

        // Draf lama tersimpan sebagai riwayat; crew baru mendapat draf baru.
        $this->assertDatabaseHas('logbook', ['id' => $drafLama->id, 'status' => StatusLogbook::Draft->value]);
        $this->assertNotSame($drafLama->id, Logbook::where('penugasan_id', $baru->id)->value('id'));

        // Absensi lama tidak terhapus.
        $this->assertDatabaseHas('absensi_kegiatan', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
            'status' => StatusAbsensi::Hadir->value,
        ]);

        // Crew lama tidak bisa mengirim ulang lewat tautan lama.
        Sanctum::actingAs($this->crewA);
        $this->putJson("/api/logbook/{$drafLama->id}", [
            'isi' => 'Saya mencoba mengirim logbook lewat tautan lama.',
            'versi' => $drafLama->versi,
        ])->assertUnprocessable();
    }

    public function test_notifikasi_penugasan_lama_dilewati_setelah_rolling(): void
    {
        $service = app(ProduksiService::class);
        $lama = $service->tugaskan($this->slot, $this->crewA, $this->admin);

        /** @var NotifikasiPenugasan $notifikasi */
        $notifikasi = NotifikasiPenugasan::where('penugasan_id', $lama->id)->firstOrFail();

        $service->tugaskan($this->slot, $this->crewB, $this->admin);

        app(NotifikasiService::class)->kirim($notifikasi->refresh());

        $this->assertSame(StatusNotifikasi::Dilewati, $notifikasi->refresh()->status);
        $this->assertNotNull($notifikasi->terakhir_error);
    }

    public function test_crew_nonaktif_tidak_bisa_ditugaskan(): void
    {
        $this->crewA->update(['status_aktif' => false]);

        $this->expectException(ValidationException::class);

        app(ProduksiService::class)->tugaskan($this->slot, $this->crewA->refresh(), $this->admin);
    }

    public function test_membatalkan_penugasan_mengeluarkan_crew_dari_peserta(): void
    {
        $service = app(ProduksiService::class);
        $penugasan = $service->tugaskan($this->slot, $this->crewA, $this->admin);

        $service->batalkan($penugasan, $this->admin);

        $this->assertNotNull($penugasan->refresh()->selesai_at);
        $this->assertDatabaseMissing('kegiatan_anggota', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
        ]);
    }

    public function test_ganti_menolak_bila_slot_sudah_diubah_admin_lain(): void
    {
        $service = app(ProduksiService::class);
        $lama = $service->tugaskan($this->slot, $this->crewA, $this->admin);

        // Admin lain sudah melakukan rolling sebelum admin pertama menyimpan.
        $service->tugaskan($this->slot, $this->crewB, $this->admin);

        $this->expectException(ValidationException::class);

        $service->ganti($lama->refresh(), $this->crewA, $this->admin);
    }

    public function test_menandai_kegiatan_batal_mengakhiri_penugasan_dan_menghapus_absensi_terbuka(): void
    {
        $penugasan = app(ProduksiService::class)->tugaskan($this->slot, $this->crewA, $this->admin);

        $this->assertDatabaseHas('absensi_kegiatan', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
            'status' => StatusAbsensi::BelumAbsen->value,
        ]);

        $this->kegiatan->update(['status' => 'batal']);

        $segar = $penugasan->refresh();

        $this->assertNotNull($segar->selesai_at);
        $this->assertNull($segar->slot_aktif_id);
        $this->assertDatabaseMissing('kegiatan_anggota', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
        ]);
        $this->assertDatabaseMissing('absensi_kegiatan', [
            'kegiatan_id' => $this->kegiatan->id,
            'user_id' => $this->crewA->id,
            'status' => StatusAbsensi::BelumAbsen->value,
        ]);

        // Draf logbook tetap tersimpan sebagai riwayat pekerjaan.
        $this->assertDatabaseHas('logbook', ['penugasan_id' => $penugasan->id]);
    }

    public function test_slot_dengan_riwayat_penugasan_tidak_bisa_dihapus(): void
    {
        app(ProduksiService::class)->tugaskan($this->slot, $this->crewA, $this->admin);

        try {
            $this->slot->delete();
            $this->fail('Slot dengan riwayat penugasan seharusnya tidak bisa dihapus.');
        } catch (ValidationException) {
            // Diharapkan.
        }

        $this->assertDatabaseHas('produksi_slot', ['id' => $this->slot->id]);
    }

    public function test_kegiatan_dengan_riwayat_penugasan_tidak_bisa_dihapus(): void
    {
        app(ProduksiService::class)->tugaskan($this->slot, $this->crewA, $this->admin);

        try {
            $this->kegiatan->delete();
            $this->fail('Kegiatan dengan riwayat penugasan seharusnya tidak bisa dihapus.');
        } catch (ValidationException) {
            // Diharapkan.
        }

        $this->assertDatabaseHas('kegiatan', ['id' => $this->kegiatan->id]);
    }

    public function test_crew_lama_tidak_bisa_absen_setelah_dirolling(): void
    {
        $service = app(ProduksiService::class);
        $service->tugaskan($this->slot, $this->crewA, $this->admin);
        $service->tugaskan($this->slot, $this->crewB, $this->admin);

        Sanctum::actingAs($this->crewA);

        $this->postJson('/api/absen/kirim', [
            'tipe' => 'kegiatan',
            'reference_id' => $this->kegiatan->id,
            'status' => 'hadir',
            'lokasi_lat' => -6.2,
            'lokasi_lng' => 106.8,
            'kunci_permintaan' => 'kunci-crew-lama',
        ])->assertUnprocessable()->assertJsonValidationErrors('reference_id');
    }
}
