<?php

namespace App\Support;

use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;

final class AnggotaCard
{
    /**
     * Jumlah kartu per baris pada tiap breakpoint.
     *
     * @var array<string, int>
     */
    public const GRID = [
        'default' => 1,
        'sm' => 2,
        'lg' => 3,
        'xl' => 4,
    ];

    /**
     * Gaya kartu per record (diterapkan Filament pada pembungkus kartu).
     */
    public const RECORD_CLASSES = 'transition duration-200 hover:-translate-y-0.5 hover:shadow-md';

    public static function make(): Stack
    {
        return Stack::make([
            ViewColumn::make('kartu_anggota')
                ->view('filament.tables.columns.anggota-card'),
            TextColumn::make('name')
                ->searchable()
                ->hidden(),
            TextColumn::make('email')
                ->searchable()
                ->hidden(),
        ])->alignCenter();
    }
}
