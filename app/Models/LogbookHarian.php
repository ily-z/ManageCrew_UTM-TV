<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookHarian extends Model
{
    protected $table = 'logbook_harian';

    protected $fillable = [
        'user_id',
        'tanggal',
        'uraian',
        'hasil',
        'file_lampiran',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'versi' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
