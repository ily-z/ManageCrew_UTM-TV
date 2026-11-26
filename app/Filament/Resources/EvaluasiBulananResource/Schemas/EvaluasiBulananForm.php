<?php

namespace App\Filament\Resources\EvaluasiBulananResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class EvaluasiBulananForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    Select::make('user_id')
                        ->label('Crew')
                        ->relationship(
                            'user',
                            'name',
                            function (Builder $query) {
                                $user = auth()->user();
                                $query->crew();

                                // Koordinator hanya menilai anggota divisinya sendiri.
                                if ($user?->isKoordinator() && $user->divisi_id) {
                                    $query->where('divisi_id', $user->divisi_id);
                                }

                                return $query;
                            },
                        )
                        ->searchable()
                        ->preload()
                        ->required()
                        ->helperText('Anggota yang dievaluasi. Koordinator hanya bisa memilih divisinya sendiri.'),
                    DatePicker::make('bulan')
                        ->label('Bulan')
                        ->default(now())
                        ->displayFormat('F Y')
                        ->format('Y-m-01')
                        ->required()
                        ->helperText('Bulan kalender Asia/Jakarta yang dievaluasi.'),
                ]),
                Textarea::make('catatan')
                    ->label('Catatan Evaluasi')
                    ->required()
                    ->rows(5)
                    ->columnSpanFull()
                    ->helperText('Umpan balik bulanan untuk crew. Terbaca oleh crew di web app.'),
            ]);
    }
}
