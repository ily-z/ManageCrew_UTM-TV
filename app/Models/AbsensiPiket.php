<?php

namespace App\Models;

use App\Enums\StatusAbsensi;
use App\Enums\StatusApprovalIzin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiPiket extends Model
{
    protected $table = 'absensi_piket';

    protected $fillable = [
        'jadwal_piket_id',
        'user_id',
        'waktu_scan',
        'waktu_terima',
        'status',
        'keterangan',
        'bukti_file',
        'foto_file',
        'lokasi_lat',
        'lokasi_lng',
        'kunci_permintaan',
        'dikirim_via',
        'status_approval_izin',
    ];

    protected function casts(): array
    {
        return [
            'waktu_scan' => 'datetime',
            'waktu_terima' => 'datetime',
            'lokasi_lat' => 'float',
            'lokasi_lng' => 'float',
            'status' => StatusAbsensi::class,
            'status_approval_izin' => StatusApprovalIzin::class,
        ];
    }

    public function jadwalPiket(): BelongsTo
    {
        return $this->belongsTo(JadwalPiket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
