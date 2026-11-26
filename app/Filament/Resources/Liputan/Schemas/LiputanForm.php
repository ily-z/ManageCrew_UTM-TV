<?php

namespace App\Filament\Resources\Liputan\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class LiputanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama Acara')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                DatePicker::make('tanggal')
                    ->label('Tanggal Acara')
                    ->required(),
                TimePicker::make('waktu_mulai')
                    ->label('Waktu Acara')
                    ->seconds(false)
                    ->required(),
                TextInput::make('lokasi')
                    ->label('Tempat Acara')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }
}
