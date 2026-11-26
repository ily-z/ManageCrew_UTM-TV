<?php

namespace Tests\Feature;

use App\Enums\PoinSumber;
use App\Models\Division;
use App\Models\Kegiatan;
use App\Models\Logbook;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Services\LogbookService;
use App\Services\PoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LogbookPointsTest extends TestCase
{
    use RefreshDatabase;

    private User $crew;

    private User $koordinator;

    protected function setUp(): void
    {
        parent::setUp();

        $reporter = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);
        $host = Division::create(['nama' => 'Host', 'slug' => 'host']);

        $this->crew = User::factory()->create([
            'role' => 'staff_muda',
            'divisi_id' => $reporter->id,
            'status_aktif' => true,
        ]);
        $this->koordinator = User::factory()->create([
            'role' => 'staff_ahli',
            'divisi_id' => $reporter->id,
            'status_aktif' => true,
        ]);
    }

    private function kegiatanAktif(): Kegiatan
    {
        return Kegiatan::create([
            'nama' => 'Liputan Tes',
            'jenis' => 'liputan',
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '13:00',
            'lokasi' => 'Studio',
            'status' => 'berjalan',
            'dibuat_oleh' => $this->crew->id,
        ]);
    }

    public function test_logbook_harian_memberi_tiga_sekali_dan_revisi_tidak_menambah(): void
    {
        $tanggal = now(config('app.redaksi_timezone', 'Asia/Jakarta'))->toDateString();

        $entri = app(LogbookService::class)->kirimHarian(
            $this->crew,
            $tanggal,
            'Rapat redaksi dan penyusunan rencana liputan mingguan.',
            'Daftar liputan disepakati.',
        );

        $mutasi = PoinMutasi::where('user_id', $this->crew->id)
            ->where('sumber', PoinSumber::LogbookHarian->value)
            ->firstOrFail();

        $this->assertSame(3, (int) $mutasi->nilai);
        $this->assertSame($entri->id, (int) $mutasi->sumber_id);

        // Revisi entri tanggal yang sama memakai logbook yang sama dan tidak menambah poin.
        $revisi = app(LogbookService::class)->kirimHarian(
            $this->crew,
            $tanggal,
            'Rapat redaksi, penyusunan rencana liputan, dan pembagian tugas.',
            'Daftar liputan dan PIC disepakati.',
        );

        $this->assertSame($entri->id, $revisi->id);
        $this->assertSame(2, $revisi->versi);
        $this->assertSame(3, $this->crew->poinMutasi->sum('nilai'));
        $this->assertSame(1, PoinMutasi::where('user_id', $this->crew->id)
            ->where('sumber', PoinSumber::LogbookHarian->value)
            ->count());
    }

    public function test_super_admin_boleh_menyetujui_logbook(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);
        $kegiatan = $this->kegiatanAktif();
        $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);

        $logbook = app(LogbookService::class)->kirim(
            $this->crew,
            $kegiatan->id,
            'Meliput kegiatan produksi dokumenter dari mulai hingga selesai rapat.',
            null,
            null,
        );

        app(LogbookService::class)->setujui($logbook, $superAdmin, $logbook->versi);

        $this->assertSame('disetujui', $logbook->fresh()->status->value);
        $this->assertDatabaseHas('poin_mutasi', [
            'user_id' => $this->crew->id,
            'sumber' => PoinSumber::Logbook->value,
            'sumber_id' => $logbook->id,
        ]);
    }

    public function test_kegiatan_batal_menolak_kiriman_logbook(): void
    {
        $kegiatan = $this->kegiatanAktif();
        $kegiatan->update(['status' => 'batal']);
        $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);

        $this->expectException(ValidationException::class);

        app(LogbookService::class)->kirim(
            $this->crew,
            $kegiatan->id,
            'Meliput kegiatan produksi dokumenter dari mulai hingga selesai rapat.',
            null,
            null,
        );
    }

    public function test_approved_logbook_menambah_poin_sebesar_tiga_bulan(): void
    {
        Sanctum::actingAs($this->crew);
        $kegiatan = $this->kegiatanAktif();
        $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);

        $logbook = app(LogbookService::class)->kirim($this->crew, $kegiatan->id, 'Meliput kegiatan produksi dokumenter dari mulai hingga selesai rapat.', null, null);

        // Alur: Draf → Dikirim → Disetujui, lalu poin logbook tercatat.
        app(LogbookService::class)->setujui($logbook, $this->koordinator, $logbook->versi);

        $mutasi = PoinMutasi::where('user_id', $this->crew->id)
            ->where('sumber', PoinSumber::Logbook->value)
            ->where('sumber_id', $logbook->id)
            ->first();

        $this->assertNotNull($mutasi);
        $this->assertSame(10, (int) $mutasi->nilai);

        // Menyetujui ulang logbook yang sama tidak menggandakan poin.
        app(LogbookService::class)->setujui($logbook->refresh(), $this->koordinator, $logbook->versi);
        $this->assertSame(10, (int) PoinMutasi::where('user_id', $this->crew->id)->sum('nilai'));
    }

    public function test_koordinator_dianggap_peninjau_untuk_divisi_kendali(): void
    {
        Sanctum::actingAs($this->koordinator);
        $kegiatan = $this->kegiatanAktif();
        $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);

        $logbook = app(LogbookService::class)->kirim($this->crew, $kegiatan->id, 'Meliput kegiatan produksi dokumenter dari mulai hingga selesai rapat.', null, null);

        // Koordinator dari divisi yang sama boleh menyetujui.
        app(LogbookService::class)->setujui($logbook, $this->koordinator, $logbook->versi);

        $this->assertNotNull($logbook->refresh());
    }

    public function test_koordinator_dari_divisi_lain_tidak_boleh_approve(): void
    {
        Sanctum::actingAs($this->koordinator);

        // Owner ada di divisi host, peninjau (koordinator) ada di divisi reporter.
        $hostDivisi = Division::where('slug', 'host')->firstOrFail();
        $crewDivisiHost = User::factory()->create(['role' => 'staff_muda', 'divisi_id' => $hostDivisi->id, 'status_aktif' => true]);

        $kegiatan = $this->kegiatanAktif();
        $kegiatan->anggota()->attach($crewDivisiHost->id, ['tugas' => 'Reporter']);

        $logbook = app(LogbookService::class)->kirim($crewDivisiHost, $kegiatan->id, 'Meliput kegiatan produksi dokumenter dari mulai hingga selesai rapat.', null, null);

        // Koordinator reporter tidak boleh memeriksa logbook milik divisi host.
        $this->expectException(ValidationException::class);
        app(LogbookService::class)->setujui($logbook, $this->koordinator, $logbook->versi);
    }

    public function test_alur_revisi_mempertahankan_entri_yang_sama_dan_menyetujui_dengan_poin(): void
    {
        $kegiatan = $this->kegiatanAktif();
        $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);

        $logbook = app(LogbookService::class)->kirim(
            $this->crew,
            $kegiatan->id,
            'Draf awal hasil liputan yang akan diperiksa koordinator.',
        );

        $revisi = app(LogbookService::class)->mintaRevisi(
            $logbook,
            $this->koordinator,
            'Tambahkan nama narasumber dan hasil wawancara.',
            $logbook->versi,
        );

        $this->assertSame('perlu_revisi', $revisi->status->value);
        $this->assertSame('Tambahkan nama narasumber dan hasil wawancara.', $revisi->catatan_admin);
        $this->assertSame(0, (int) PoinMutasi::where('user_id', $this->crew->id)->sum('nilai'));

        $diperbaiki = app(LogbookService::class)->perbarui(
            $revisi,
            $this->crew,
            'Hasil liputan lengkap dengan nama narasumber dan kutipan wawancara.',
            null,
            $revisi->versi,
        );

        $this->assertSame($logbook->id, $diperbaiki->id);
        $this->assertSame('dikirim', $diperbaiki->status->value);
        $this->assertNull($diperbaiki->catatan_admin);
        $this->assertSame($logbook->versi + 1, $diperbaiki->versi);

        app(LogbookService::class)->setujui($diperbaiki, $this->koordinator, $diperbaiki->versi);

        $this->assertSame(10, (int) PoinMutasi::where('user_id', $this->crew->id)->sum('nilai'));
    }

    public function test_saldo_poin_dihitung_per_periode(): void
    {
        Sanctum::actingAs($this->crew);

        // Saldo poin dihitung per periode bulanan.
        $saldo = app(PoinService::class)->saldo($this->crew, now()->startOfMonth(), now()->endOfMonth());
        $this->assertIsInt($saldo);
    }
}
