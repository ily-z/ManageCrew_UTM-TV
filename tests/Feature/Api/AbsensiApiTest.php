<?php

namespace Tests\Feature\Api;

use App\Enums\PoinSumber;
use App\Enums\StatusAbsensi;
use App\Models\Division;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\PoinMutasi;
use App\Models\User;
use App\Services\AbsensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AbsensiApiTest extends TestCase
{
    use RefreshDatabase;

    private Division $divisi;

    private User $crew;

    protected function setUp(): void
    {
        parent::setUp();

        $this->divisi = Division::create(['nama' => 'Reporter', 'slug' => 'reporter']);
        $this->crew = User::factory()->create([
            'role' => 'staff_muda',
            'divisi_id' => $this->divisi->id,
            'status_aktif' => true,
        ]);
    }

    private function jadwalHariIni(int $menitMulai = 30): JadwalPiket
    {
        // Bangun jadwal dalam zona redaksi agar konsisten dengan perhitungan waktu server.
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $mulai = now($zona)->addMinutes($menitMulai);
        $selesai = $mulai->copy()->addMinutes(120);

        return JadwalPiket::create([
            'hari' => $mulai->toDateString(),
            'jam_mulai' => $mulai->format('H:i'),
            'jam_selesai' => $selesai->format('H:i'),
        ]);
    }

    private function payloadHadir(int $jadwalId, string $kunci): array
    {
        return [
            'tipe' => 'piket',
            'reference_id' => $jadwalId,
            'status' => 'hadir',
            'foto' => UploadedFile::fake()->image('bukti.jpg'),
            'lokasi_lat' => '-6.2',
            'lokasi_lng' => '106.8',
            'kunci_permintaan' => $kunci,
        ];
    }

    private function jsonHeaders(): array
    {
        return ['Accept' => 'application/json'];
    }

    public function test_crew_yang_terjadwal_bisa_absen_dan_mendapat_poin(): void
    {
        Storage::fake('local');
        $jadwal = $this->jadwalHariIni();
        $jadwal->anggota()->attach($this->crew->id);

        Sanctum::actingAs($this->crew);

        $response = $this->post('/api/absen/kirim', $this->payloadHadir($jadwal->id, 'kunci-1'), $this->jsonHeaders());

        $response->assertOk();

        $absensi = $this->crew->absensiPiket()->first();

        $this->assertDatabaseHas('absensi_piket', [
            'jadwal_piket_id' => $jadwal->id,
            'user_id' => $this->crew->id,
            'status' => 'hadir',
        ]);

        $mutasi = PoinMutasi::where('user_id', $this->crew->id)
            ->where('sumber', PoinSumber::Piket->value)
            ->where('sumber_id', $absensi->id)
            ->first();

        $this->assertNotNull($mutasi, 'Poin piket harus tercatat.');
        $this->assertSame(2, (int) $mutasi->nilai);
    }

    public function test_kegiatan_batal_tidak_bisa_diabsen(): void
    {
        Storage::fake('local');

        $kegiatan = Kegiatan::create([
            'nama' => 'Liputan Dibatalkan',
            'jenis' => 'liputan',
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => now()->format('H:i'),
            'waktu_selesai' => now()->addHour()->format('H:i'),
            'lokasi' => 'Studio',
            'status' => 'batal',
        ]);
        $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);

        Sanctum::actingAs($this->crew);

        $response = $this->post('/api/absen/kirim', [
            'tipe' => 'kegiatan',
            'reference_id' => $kegiatan->id,
            'status' => 'hadir',
            'foto' => UploadedFile::fake()->image('bukti.jpg'),
            'lokasi_lat' => '-6.2',
            'lokasi_lng' => '106.8',
            'kunci_permintaan' => 'kunci-batal',
        ], $this->jsonHeaders());

        $response->assertStatus(422);
        $this->assertDatabaseMissing('absensi_kegiatan', [
            'kegiatan_id' => $kegiatan->id,
            'user_id' => $this->crew->id,
        ]);
    }

    public function test_kirim_ulang_dengan_kunci_sama_tidak_menambah_poin_ganda(): void
    {
        Storage::fake('local');
        $jadwal = $this->jadwalHariIni();
        $jadwal->anggota()->attach($this->crew->id);

        Sanctum::actingAs($this->crew);

        $this->post('/api/absen/kirim', $this->payloadHadir($jadwal->id, 'kunci-tetap'), $this->jsonHeaders())->assertOk();
        // Kirim ulang: server menyimpan foto hanya bila belum ada; kunci sama → kembalikan hasil tersimpan.
        $this->post('/api/absen/kirim', $this->payloadHadir($jadwal->id, 'kunci-tetap'), $this->jsonHeaders())->assertOk();

        $jumlahMutasi = PoinMutasi::where('user_id', $this->crew->id)
            ->where('sumber', PoinSumber::Piket->value)
            ->where('sumber_id', $jadwal->id)
            ->count();

        // Satu record dengan nilai +2, bukan dua mutasi.
        $this->assertSame(1, $jumlahMutasi);
        $this->assertSame(2, $this->crew->poinMutasi->sum('nilai'));

        // Unggahan ulang tidak meninggalkan berkas yatim.
        $this->assertCount(1, Storage::disk('local')->allFiles('absensi/foto'));
    }

    public function test_kirim_ulang_setelah_sesi_ditutup_mengembalikan_hasil_tersimpan(): void
    {
        Storage::fake('local');
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $kemarin = now($zona)->subDay();

        $jadwal = JadwalPiket::create([
            'hari' => $kemarin->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
        ]);
        $jadwal->anggota()->attach($this->crew->id);

        $absensi = $this->crew->absensiPiket()->create([
            'jadwal_piket_id' => $jadwal->id,
            'status' => StatusAbsensi::Hadir,
            'waktu_scan' => $kemarin->copy()->setTime(9, 5),
            'waktu_terima' => $kemarin->copy()->setTime(9, 5),
            'kunci_permintaan' => 'kunci-setelah-tutup',
        ]);

        Sanctum::actingAs($this->crew);

        // Permintaan ulang identik tidak membawa foto/lokasi baru dan sesi sudah
        // ditutup; server harus mengembalikan hasil yang sudah tersimpan.
        $this->postJson('/api/absen/kirim', [
            'tipe' => 'piket',
            'reference_id' => $jadwal->id,
            'status' => 'hadir',
            'kunci_permintaan' => 'kunci-setelah-tutup',
        ])->assertOk()->assertJson([
            'tersimpan' => true,
            'status' => StatusAbsensi::Hadir->value,
        ]);

        $this->assertSame(1, $this->crew->absensiPiket()->count());
        $this->assertNull($absensi->refresh()->foto_file);
        $this->assertSame(0, PoinMutasi::where('user_id', $this->crew->id)->count());
    }

    public function test_crew_di_luar_jadwal_tidak_bisa_absen(): void
    {
        $jadwal = $this->jadwalHariIni();
        $lain = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);

        Sanctum::actingAs($lain);

        $this->post('/api/absen/kirim', $this->payloadHadir($jadwal->id, 'kunci-lain'), $this->jsonHeaders())->assertUnprocessable();

        $this->assertDatabaseMissing('absensi_piket', ['jadwal_piket_id' => $jadwal->id]);
    }

    public function test_hadir_wajib_foto_dan_lokasi(): void
    {
        Storage::fake('local');
        $jadwal = $this->jadwalHariIni();
        $jadwal->anggota()->attach($this->crew->id);

        Sanctum::actingAs($this->crew);

        // Tanpa foto dan lokasi → ditolak.
        $this->post('/api/absen/kirim', [
            'tipe' => 'piket',
            'reference_id' => $jadwal->id,
            'status' => 'hadir',
        ], $this->jsonHeaders())->assertUnprocessable();

        // Foto ada tapi lokasi belum → tetap ditolak.
        $this->post('/api/absen/kirim', [
            'tipe' => 'piket',
            'reference_id' => $jadwal->id,
            'status' => 'hadir',
            'foto' => UploadedFile::fake()->image('bukti.jpg'),
        ], $this->jsonHeaders())->assertUnprocessable();
    }

    public function test_izin_wajib_bukti_dan_jenis_berkas_dibatasi(): void
    {
        Storage::fake('local');
        $jadwal = $this->jadwalHariIni();
        $jadwal->anggota()->attach($this->crew->id);
        Sanctum::actingAs($this->crew);

        $tanpaBukti = [
            'tipe' => 'piket',
            'jenis' => 'izin',
            'reference_id' => $jadwal->id,
            'keterangan' => 'Ada keperluan keluarga mendadak.',
            'kunci_permintaan' => 'izin-tanpa-bukti',
        ];

        $this->post('/api/absen/izin', $tanpaBukti, $this->jsonHeaders())->assertUnprocessable();

        $this->post('/api/absen/izin', [
            ...$tanpaBukti,
            'bukti' => UploadedFile::fake()->create('skrip.php', 10, 'application/x-php'),
            'kunci_permintaan' => 'izin-berkas-berbahaya',
        ], $this->jsonHeaders())->assertUnprocessable();

        $this->post('/api/absen/izin', [
            ...$tanpaBukti,
            'bukti' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            'kunci_permintaan' => 'izin-sah',
        ], $this->jsonHeaders())->assertOk();

        $this->assertDatabaseHas('absensi_piket', [
            'jadwal_piket_id' => $jadwal->id,
            'user_id' => $this->crew->id,
            'status' => 'izin',
        ]);
    }

    public function test_crew_lain_tidak_bisa_membaca_foto_milik_crew_lain(): void
    {
        Storage::fake('local');
        $jadwal = $this->jadwalHariIni();
        $jadwal->anggota()->attach($this->crew->id);

        Sanctum::actingAs($this->crew);
        $this->post('/api/absen/kirim', $this->payloadHadir($jadwal->id, 'kunci-rahasia'), $this->jsonHeaders())->assertOk();

        $absensi = $this->crew->absensiPiket()->first();

        // Crew lain menolak akses foto milik crew pertama.
        $penyusup = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);
        Sanctum::actingAs($penyusup);

        $this->get("/api/absensi/piket/{$absensi->id}/foto")->assertForbidden();

        // Pimred melihat lintas divisi, koordinator hanya divisinya sendiri.
        $divisiLain = Division::create(['nama' => 'Host', 'slug' => 'host']);
        $pimred = User::factory()->create([
            'role' => 'admin',
            'divisi_id' => $divisiLain->id,
            'status_aktif' => true,
        ]);
        Sanctum::actingAs($pimred);
        $this->get("/api/absensi/piket/{$absensi->id}/foto")->assertOk();

        $koordinator = User::factory()->create([
            'role' => 'staff_ahli',
            'divisi_id' => $this->divisi->id,
            'status_aktif' => true,
        ]);
        Sanctum::actingAs($koordinator);
        $this->get("/api/absensi/piket/{$absensi->id}/foto")->assertOk();

        $koordinatorLain = User::factory()->create([
            'role' => 'staff_ahli',
            'divisi_id' => $divisiLain->id,
            'status_aktif' => true,
        ]);
        Sanctum::actingAs($koordinatorLain);
        $this->get("/api/absensi/piket/{$absensi->id}/foto")->assertForbidden();
    }

    public function test_koreksi_status_menyesuaikan_poin(): void
    {
        Storage::fake('local');
        $jadwal = $this->jadwalHariIni();
        $jadwal->anggota()->attach($this->crew->id);

        Sanctum::actingAs($this->crew);
        $this->post('/api/absen/kirim', $this->payloadHadir($jadwal->id, 'kunci-koreksi'), $this->jsonHeaders())->assertOk();

        $admin = User::factory()->create(['role' => 'super_admin', 'status_aktif' => true]);
        $absensi = $this->crew->absensiPiket()->first();

        // Admin mengoreksi Hadir → Sakit, poin piket harus nol.
        app(AbsensiService::class)->koreksi(
            $admin,
            'piket',
            $absensi->id,
            StatusAbsensi::Sakit,
            'Koreksi dari hadir karena keadaan mendadak',
        );

        $mutasi = PoinMutasi::where('user_id', $this->crew->id)
            ->where('sumber', PoinSumber::Piket->value)
            ->where('sumber_id', $absensi->id)
            ->first();

        $this->assertNotNull($mutasi);
        $this->assertSame(0, (int) $mutasi->nilai);
        $this->assertSame(0, $this->crew->poinMutasi->sum('nilai'));
    }
}
