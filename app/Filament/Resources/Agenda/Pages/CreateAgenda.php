<?php

namespace App\Filament\Resources\Agenda\Pages;

use App\Enums\JenisKegiatan;
use App\Enums\StatusKegiatan;
use App\Filament\Resources\Agenda\AgendaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreateAgenda extends CreateRecord
{
    protected static string $resource = AgendaResource::class;

    protected static ?string $title = 'Tambah Acara';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['jenis'] = JenisKegiatan::Agenda->value;
        $data['status'] = StatusKegiatan::Berjalan->value;
        $data['waktu_selesai'] = Carbon::parse($data['waktu_mulai'])->addHours(2)->format('H:i:s');
        $data['dibuat_oleh'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->syncAbsensiRows();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
