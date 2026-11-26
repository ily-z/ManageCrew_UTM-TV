<?php

namespace App\Models;

use App\Enums\StatusAbsensi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoreksiAbsensi extends Model
{
    protected $table = 'koreksi_absensi';

    protected $fillable = [
        'jenis',
        'absensi_id',
        'user_id',
        'pelaku_id',
        'status_lama',
        'status_baru',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'status_lama' => StatusAbsensi::class,
            'status_baru' => StatusAbsensi::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
