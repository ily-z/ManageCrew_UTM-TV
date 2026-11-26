<?php

namespace App\Models;

use App\Enums\PoinSumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoinMutasi extends Model
{
    protected $table = 'poin_mutasi';

    protected $fillable = [
        'user_id',
        'sumber',
        'sumber_id',
        'periode',
        'nilai',
        'versi',
        'keterangan',
        'diperbarui_oleh',
    ];

    protected function casts(): array
    {
        return [
            'sumber' => PoinSumber::class,
            'periode' => 'date',
            'nilai' => 'integer',
            'versi' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }
}
