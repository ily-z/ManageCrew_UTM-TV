<?php

namespace App\Filament\Resources\AbsensiPiketResource\Tables;

use App\Filament\Resources\AbsensiRekap\Tables\AbsensiRekapTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AbsensiPiketTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Anggota')
                    ->searchable(),
                TextColumn::make('user.divisiRelasi.nama')
                    ->label('Divisi')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('jadwalPiket.hari')
                    ->label('Tanggal Piket')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('jadwalPiket.jam_mulai')
                    ->label('Jam')
                    ->state(fn ($record) => $record->jadwalPiket
                        ? substr($record->jadwalPiket->jam_mulai, 0, 5).' - '.substr($record->jadwalPiket->jam_selesai, 0, 5)
                        : '-'),
                TextColumn::make('waktu_scan')
                    ->label('Waktu Scan')
                    ->dateTime('H:i', config('app.redaksi_timezone', 'Asia/Jakarta'))
                    ->placeholder('-'),
                TextColumn::make('waktu_terima')
                    ->label('Diterima')
                    ->dateTime('H:i', config('app.redaksi_timezone', 'Asia/Jakarta'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge(),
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
                TextColumn::make('keterangan')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters(AbsensiRekapTable::commonFilters(
                fn ($query, $date, $op) => $query->whereRelation('jadwalPiket', 'hari', $op, $date)
            ))
            ->recordActions([
                AbsensiRekapTable::koreksiAction('piket'),
                ...AbsensiRekapTable::approveRejectActions(),
            ]);
    }
}
