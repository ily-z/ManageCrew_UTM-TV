<?php

namespace App\Models;

use App\Enums\StatusNotifikasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiPenugasan extends Model
{
    protected $table = 'notifikasi_penugasan';

    protected $fillable = [
        'penugasan_id',
        'user_id',
        'kanal',
        'status',
        'versi',
        'percobaan',
        'pesan',
        'terkirim_at',
        'terakhir_error',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusNotifikasi::class,
            'versi' => 'integer',
            'percobaan' => 'integer',
            'terkirim_at' => 'datetime',
        ];
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
