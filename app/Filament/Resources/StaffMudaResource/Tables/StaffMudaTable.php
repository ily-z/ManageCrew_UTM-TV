<?php

namespace App\Filament\Resources\StaffMudaResource\Tables;

use App\Support\AnggotaCard;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StaffMudaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->contentGrid(AnggotaCard::GRID)
            ->recordClasses(AnggotaCard::RECORD_CLASSES)
            ->columns([
                AnggotaCard::make(),
            ])
            ->filters([
                SelectFilter::make('divisi_id')
                    ->label('Divisi')
                    ->relationship('divisiRelasi', 'nama')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('status_aktif')
                    ->label('Status Aktif'),
            ]);
    }
}
