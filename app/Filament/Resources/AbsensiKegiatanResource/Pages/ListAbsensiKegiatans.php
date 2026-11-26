<?php

namespace App\Filament\Resources\AbsensiKegiatanResource\Pages;

use App\Filament\Concerns\HasAbsensiExportActions;
use App\Filament\Resources\AbsensiKegiatanResource\AbsensiKegiatanResource;
use Filament\Resources\Pages\ListRecords;

class ListAbsensiKegiatans extends ListRecords
{
    use HasAbsensiExportActions;

    protected static string $resource = AbsensiKegiatanResource::class;

    protected function getHeaderActions(): array
    {
        return $this->absensiExportActions('kegiatan');
    }
}
