<?php

namespace App\Filament\Resources\StaffAhliResource\Tables;

use App\Enums\UserRole;
use App\Support\AnggotaCard;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StaffAhliTable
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
                SelectFilter::make('role')
                    ->label('Peran')
                    ->options([
                        UserRole::SuperAdmin->value => UserRole::SuperAdmin->getLabel(),
                        UserRole::Admin->value => UserRole::Admin->getLabel(),
                        UserRole::StaffAhli->value => UserRole::StaffAhli->getLabel(),
                    ]),
                TernaryFilter::make('status_aktif')
                    ->label('Status Aktif'),
            ]);
    }
}
