<?php

namespace App\Models;

use App\Enums\StatusLogbook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Logbook extends Model
{
    protected $table = 'logbook';

    protected $fillable = [
        'kegiatan_id',
        'penugasan_id',
        'kunci_unik',
        'user_id',
        'isi',
        'file_lampiran',
        'status',
        'versi',
        'catatan_admin',
        'diperiksa_oleh',
        'diperiksa_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'diperiksa_at' => 'datetime',
            'status' => StatusLogbook::class,
            'versi' => 'integer',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(LogbookRiwayat::class)->orderBy('versi');
    }
}
