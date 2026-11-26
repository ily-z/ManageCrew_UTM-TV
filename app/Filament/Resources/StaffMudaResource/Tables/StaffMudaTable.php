<?php

namespace App\Filament\Resources\StaffMudaResource\Tables;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StaffMudaTable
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
                TextColumn::make('angkatan')
                    ->label('Angkatan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                TernaryFilter::make('status_aktif')
                    ->label('Status Aktif'),
            ]);
    }
}
