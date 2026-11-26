<?php

namespace App\Filament\Resources\Agenda\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AgendaTable
{
    public static function configure(Table $table): Table
    {
        $bolehKelola = fn (): bool => auth()->user()?->isAdminUtama() === true;

        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Acara')
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('tanggal')
                    ->label('Tanggal Acara')
                    ->date('D, d M Y')
                    ->sortable(),
                TextColumn::make('waktu_mulai')
                    ->label('Waktu')
                    ->time('H:i'),
                TextColumn::make('lokasi')
                    ->label('Tempat Acara')
                    ->limit(40),
                TextColumn::make('status')
                    ->badge(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Acara')
                    ->visible($bolehKelola),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible($bolehKelola),
                DeleteAction::make()
                    ->visible($bolehKelola),
            ]);
    }
}
