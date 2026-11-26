<?php

namespace Tests\Feature\Api;

use App\Enums\PoinSumber;
use App\Models\EvaluasiBulanan;
use App\Models\JadwalPiket;
use App\Models\Kegiatan;
use App\Models\PoinMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HomeApiTest extends TestCase
{
    use RefreshDatabase;

    private User $crew;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crew = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);
    }

    public function test_beranda_mengembalikan_sesi_hari_ini_dan_poin_ringkas(): void
    {
        $zona = config('app.redaksi_timezone', 'Asia/Jakarta');
        $hariIni = now($zona)->toDateString();

        $jadwal = JadwalPiket::create([
            'hari' => $hariIni,
            'jam_mulai' => now($zona)->addMinutes(30)->format('H:i'),
            'jam_selesai' => now($zona)->addMinutes(150)->format('H:i'),
        ]);
        $jadwal->anggota()->attach($this->crew->id);

        // Sesi kemarin tidak boleh ikut beranda.
        JadwalPiket::create([
            'hari' => now($zona)->subDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
        ])->anggota()->attach($this->crew->id);

        PoinMutasi::create([
            'user_id' => $this->crew->id,
            'sumber' => PoinSumber::Piket,
            'sumber_id' => 1,
            'periode' => now()->toDateString(),
            'nilai' => 2,
        ]);

        Sanctum::actingAs($this->crew);

        $response = $this->getJson('/api/beranda')->assertOk();

        $body = $response->json();
        $this->assertSame($hariIni, $body['hari']);
        $this->assertSame(2, $body['poin']);

        // Hanya satu sesi (hari ini), bukan riwayat lengkap.
        $this->assertCount(1, $body['sesi']);
        $this->assertSame('piket', $body['sesi'][0]['tipe']);

        // Tugas terdekat selalu berupa array (boleh kosong).
        $this->assertIsArray($body['terdekat']);
    }

    public function test_beranda_tidak_menambah_kueri_per_tugas(): void
    {
        $hariIni = now(config('app.redaksi_timezone', 'Asia/Jakarta'))->toDateString();

        foreach (range(1, 5) as $nomor) {
            $kegiatan = Kegiatan::create([
                'nama' => "Liputan {$nomor}",
                'jenis' => 'liputan',
                'tanggal' => $hariIni,
                'waktu_mulai' => '08:00',
                'waktu_selesai' => '12:00',
                'lokasi' => 'Studio',
                'status' => 'berjalan',
            ]);
            $kegiatan->anggota()->attach($this->crew->id, ['tugas' => 'Reporter']);
        }

        Sanctum::actingAs($this->crew);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/api/beranda')->assertOk();

        $jumlahKueri = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Jumlah kueri tidak tumbuh mengikuti jumlah tugas (hindari N+1).
        $this->assertLessThan(15, $jumlahKueri);
        $this->assertCount(5, $response->json('sesi'));
        $this->assertCount(5, $response->json('terdekat'));
    }

    public function test_poin_saya_hanya_memuat_saldo_dan_peringkat_milik_crew(): void
    {
        $lain = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);

        PoinMutasi::create([
            'user_id' => $this->crew->id,
            'sumber' => PoinSumber::Piket,
            'sumber_id' => 11,
            'periode' => now()->toDateString(),
            'nilai' => 2,
        ]);
        PoinMutasi::create([
            'user_id' => $lain->id,
            'sumber' => PoinSumber::Piket,
            'sumber_id' => 12,
            'periode' => now()->toDateString(),
            'nilai' => 10,
        ]);

        Sanctum::actingAs($this->crew);

        $body = $this->getJson('/api/poin/saya')->assertOk()->json();

        $this->assertSame(2, $body['saldo']);
        $this->assertSame(2, $body['peringkat']['total']);
        $this->assertSame(2, $body['peringkat']['jumlah_crew']);
        $this->assertSame(2, $body['peringkat']['peringkat']);
        $this->assertSame([$this->crew->id], collect($body['riwayat'])->pluck('user_id')->unique()->values()->all());
    }

    public function test_evaluasi_saya_hanya_mengembalikan_umpan_balik_milik_sendiri(): void
    {
        $lain = User::factory()->create(['role' => 'staff_muda', 'status_aktif' => true]);

        EvaluasiBulanan::create([
            'user_id' => $this->crew->id,
            'penilai_id' => null,
            'bulan' => now()->toDateString(),
            'catatan' => 'Kerja bagus bulan ini.',
        ]);
        // Evaluasi milik crew lain tidak boleh muncul.
        EvaluasiBulanan::create([
            'user_id' => $lain->id,
            'penilai_id' => null,
            'bulan' => now()->toDateString(),
            'catatan' => 'Rahasia crew lain.',
        ]);

        Sanctum::actingAs($this->crew);

        $response = $this->getJson('/api/evaluasi/saya')->assertOk();

        $body = $response->json();
        $this->assertCount(1, $body['evaluasi']);
        $this->assertSame('Kerja bagus bulan ini.', $body['evaluasi'][0]['catatan']);
    }
}
