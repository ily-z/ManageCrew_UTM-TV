<?php

namespace App\Filament\Resources\StaffAhliResource\Tables;

use App\Enums\UserRole;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StaffAhliTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('foto')
                    ->label('Foto')
                    ->circular()
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name='.urlencode($record->name)),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->sortable(),
                TextColumn::make('divisiRelasi.nama')
                    ->label('Divisi')
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('no_induk')
                    ->label('NIM')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('jurusan')
                    ->label('Jurusan')
                    ->placeholder('-')
                    ->toggleable(),
                IconColumn::make('status_aktif')
                    ->label('Aktif')
                    ->boolean(),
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
