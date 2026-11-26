<?php

namespace App\Filament\Resources\Agenda\Pages;

use App\Enums\JenisKegiatan;
use App\Filament\Resources\Agenda\AgendaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;

class EditAgenda extends EditRecord
{
    protected static string $resource = AgendaResource::class;

    protected static ?string $title = 'Ubah Acara';

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['jenis'] = JenisKegiatan::Agenda->value;
        $data['waktu_selesai'] = Carbon::parse($data['waktu_mulai'])->addHours(2)->format('H:i:s');

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->syncAbsensiRows();
    }
}
