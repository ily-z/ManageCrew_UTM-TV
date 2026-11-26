<?php

namespace App\Filament\Resources\StaffAhliResource\Pages;

use App\Filament\Pages\TambahStaff;
use App\Filament\Resources\StaffAhliResource\StaffAhliResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListStaffAhli extends ListRecords
{
    protected static string $resource = StaffAhliResource::class;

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
