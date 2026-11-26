<?php

namespace App\Models;

use App\Enums\JenisKegiatan;
use App\Enums\StatusAbsensi;
use App\Enums\StatusKegiatan;
use App\Services\ProduksiService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Kegiatan extends Model
{
    protected $table = 'kegiatan';

    protected $fillable = [
        'nama',
        'jenis',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'lokasi',
        'deskripsi',
        'status',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis' => JenisKegiatan::class,
            'status' => StatusKegiatan::class,
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $kegiatan) {
            if ($kegiatan->wasChanged('status') && $kegiatan->status === StatusKegiatan::Batal) {
                app(ProduksiService::class)->batalkanKegiatan($kegiatan);
            }
        });

        static::deleting(function (self $kegiatan) {
            if ($kegiatan->penugasan()->exists()) {
                throw ValidationException::withMessages([
                    'kegiatan' => 'Kegiatan ini sudah punya riwayat penugasan. Batalkan kegiatan alih-alih menghapusnya.',
                ]);
            }
        });
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'kegiatan_anggota')->withPivot('tugas');
    }

    public function peserta()
    {
        return $this->hasMany(KegiatanAnggota::class, 'kegiatan_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(AbsensiKegiatan::class, 'kegiatan_id');
    }

    public function logbook(): HasMany
    {
        return $this->hasMany(Logbook::class, 'kegiatan_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function slot(): HasMany
    {
        return $this->hasMany(ProduksiSlot::class)->orderBy('urutan');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class);
    }

    public function penugasanAktif(): HasMany
    {
        return $this->hasMany(Penugasan::class)->whereNull('selesai_at');
    }

    /**
     * Sinkronkan baris absensi kegiatan dengan daftar peserta saat ini.
     * Baris yang sudah berisi keputusan (hadir/izin/sakit/alpa) dipertahankan
     * agar riwayat crew yang di-rolling tidak hilang.
     */
    public function syncAbsensiRows(): void
    {
        $userIds = $this->anggota()->pluck('users.id');

        AbsensiKegiatan::where('kegiatan_id', $this->id)
            ->whereNotIn('user_id', $userIds)
            ->where('status', StatusAbsensi::BelumAbsen)
            ->delete();

        foreach ($userIds as $userId) {
            AbsensiKegiatan::firstOrCreate(
                ['kegiatan_id' => $this->id, 'user_id' => $userId],
                ['status' => StatusAbsensi::BelumAbsen]
            );
        }
    }
}
