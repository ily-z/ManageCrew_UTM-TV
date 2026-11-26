<?php

namespace App\Filament\Resources\JadwalPiket\RelationManagers;

use App\Enums\StatusAbsensi;
use App\Filament\Resources\AbsensiRekap\Tables\AbsensiRekapTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AbsensiRelationManager extends RelationManager
{
    protected static string $relationship = 'absensi';

    public static function canViewForRecord(Model $ownerRecord, string $panel): bool
    {
        return true;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Anggota')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('waktu_scan')
                    ->label('Waktu Scan')
                    ->dateTime('d M Y H:i', config('app.redaksi_timezone', 'Asia/Jakarta'))
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('keterangan')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(),
                IconColumn::make('foto_file')
                    ->label('Foto')
                    ->boolean()
                    ->state(fn ($record) => filled($record->foto_file))
                    ->url(fn ($record) => $record->foto_file ? url("/api/absensi/piket/{$record->id}/foto") : null, shouldOpenInNewTab: true),
                IconColumn::make('bukti_file')
                    ->label('Bukti')
                    ->boolean()
                    ->state(fn ($record) => filled($record->bukti_file))
                    ->url(fn ($record) => $record->bukti_file ? url("/api/absensi/piket/{$record->id}/bukti") : null, shouldOpenInNewTab: true),
                TextColumn::make('status_approval_izin')
                    ->label('Approval')
                    ->badge()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(StatusAbsensi::class),
            ])
            ->recordActions([
                AbsensiRekapTable::koreksiAction('piket'),
                ...AbsensiRekapTable::approveRejectActions(),
            ]);
    }
}
