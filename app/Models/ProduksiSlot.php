<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class ProduksiSlot extends Model
{
    protected $table = 'produksi_slot';

    protected $fillable = [
        'kegiatan_id',
        'jobdesk',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $slot) {
            if ($slot->penugasan()->exists()) {
                throw ValidationException::withMessages([
                    'slot' => 'Slot ini sudah punya riwayat penugasan dan tidak bisa dihapus.',
                ]);
            }
        });
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'slot_id');
    }

    public function penugasanAktif()
    {
        return $this->hasOne(Penugasan::class, 'slot_id')->whereNull('selesai_at');
    }
}
