<?php

namespace App\Filament\Resources\Liputan\Pages;

use App\Filament\Resources\Liputan\LiputanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLiputan extends ListRecords
{
    protected static string $resource = LiputanResource::class;

    protected static ?string $title = 'Liputan';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Liputan'),
        ];
    }
}
