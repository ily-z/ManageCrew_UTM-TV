<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Support\AnggotaCard;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->contentGrid(AnggotaCard::GRID)
            ->recordClasses(AnggotaCard::RECORD_CLASSES)
            ->columns([
                AnggotaCard::make(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(UserRole::class),
                SelectFilter::make('divisi_id')
                    ->label('Divisi')
                    ->relationship('divisiRelasi', 'nama')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('status_aktif'),
            ])
            ->recordActionsAlignment(Alignment::Center->value)
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
