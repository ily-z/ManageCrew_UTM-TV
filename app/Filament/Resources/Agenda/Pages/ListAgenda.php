<?php

namespace App\Filament\Resources\Agenda\Pages;

use App\Filament\Resources\Agenda\AgendaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAgenda extends ListRecords
{
    protected static string $resource = AgendaResource::class;

    protected static ?string $title = 'Daftar Acara';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Acara'),
        ];
    }
}
