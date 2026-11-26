<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penugasan extends Model
{
    protected $table = 'penugasan';

    protected $fillable = [
        'slot_id',
        'jobdesk',
        'kegiatan_id',
        'user_id',
        'divisi_id',
        'slot_aktif_id',
        'versi',
        'mulai_at',
        'selesai_at',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ProduksiSlot::class, 'slot_id');
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'divisi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(NotifikasiPenugasan::class, 'penugasan_id');
    }

    public function notifikasiTerakhir(): HasOne
    {
        return $this->hasOne(NotifikasiPenugasan::class, 'penugasan_id')->latestOfMany();
    }

    public function logbook(): HasOne
    {
        return $this->hasOne(Logbook::class, 'penugasan_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('selesai_at');
    }

    public function scopeUntukKegiatan(Builder $query, int $kegiatanId): Builder
    {
        return $query->where('kegiatan_id', $kegiatanId);
    }
}
