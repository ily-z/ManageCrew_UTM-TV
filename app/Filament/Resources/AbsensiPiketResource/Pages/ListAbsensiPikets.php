<?php

namespace App\Filament\Resources\AbsensiPiketResource\Pages;

use App\Filament\Concerns\HasAbsensiExportActions;
use App\Filament\Resources\AbsensiPiketResource\AbsensiPiketResource;
use Filament\Resources\Pages\ListRecords;

class ListAbsensiPikets extends ListRecords
{
    use HasAbsensiExportActions;

    protected static string $resource = AbsensiPiketResource::class;

    protected function getHeaderActions(): array
    {
        return $this->absensiExportActions('piket');
    }
}
