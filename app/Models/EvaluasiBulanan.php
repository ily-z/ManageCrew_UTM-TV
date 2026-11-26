<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluasiBulanan extends Model
{
    protected $table = 'evaluasi_bulanan';

    protected $fillable = [
        'user_id',
        'penilai_id',
        'bulan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }
}
