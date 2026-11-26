<?php

namespace App\Filament\Resources\StaffMudaResource\Pages;

use App\Filament\Pages\TambahStaff;
use App\Filament\Resources\StaffMudaResource\StaffMudaResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListStaffMuda extends ListRecords
{
    protected static string $resource = StaffMudaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tambahStaff')
                ->label('Tambah Staff')
                ->icon('heroicon-m-user-plus')
                ->url(fn () => TambahStaff::getUrl())
                ->visible(fn () => auth()->user()?->isAdminUtama()),
        ];
    }
}
