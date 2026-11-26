<?php

namespace App\Models;

use App\Enums\StatusLogbook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogbookRiwayat extends Model
{
    protected $table = 'logbook_riwayat';

    protected $fillable = [
        'logbook_id',
        'versi',
        'status',
        'isi',
        'file_lampiran',
        'catatan_admin',
        'diperiksa_oleh',
        'diperiksa_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusLogbook::class,
            'versi' => 'integer',
            'diperiksa_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class);
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }
}
