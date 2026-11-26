<?php

namespace App\Filament\Resources\EvaluasiBulananResource\Tables;

use App\Models\Division;
use App\Models\EvaluasiBulanan;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

class EvaluasiBulananTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('bulan', 'desc')
            ->columns([
                TextColumn::make('bulan')
                    ->date('F Y')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Crew')
                    ->searchable(),
                TextColumn::make('user.divisiRelasi.nama')
                    ->label('Divisi')
                    ->badge()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('catatan')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('penilai.name')
                    ->label('Dinilai Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('bulan')
                    ->label('Periode')
                    ->options(function () {
                        return EvaluasiBulanan::query()
                            ->pluck('bulan')
                            ->map(fn ($b) => $b->format('Y-m'))
                            ->unique()
                            ->sortDesc()
                            ->mapWithKeys(fn ($m) => [$m => Carbon::parse($m)->translatedFormat('F Y')])
                            ->all();
                    })
                    ->query(fn ($query, array $data) => $query
                        ->when($data['value'] ?? null, function ($q, $periode) {
                            $awal = Carbon::parse($periode)->startOfMonth();

                            return $q->whereBetween('bulan', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()]);
                        })),
                SelectFilter::make('divisi_id')
                    ->label('Divisi')
                    ->options(fn () => Division::query()->orderBy('nama')->pluck('nama', 'id'))
                    ->query(fn ($query, array $data) => $query
                        ->when($data['value'] ?? null, fn ($q, $divisiId) => $q->whereHas(
                            'user',
                            fn ($u) => $u->where('divisi_id', $divisiId),
                        ))),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
