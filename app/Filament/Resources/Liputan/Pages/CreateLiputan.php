<?php

namespace App\Filament\Resources\Liputan\Pages;

use App\Enums\JenisKegiatan;
use App\Enums\StatusKegiatan;
use App\Filament\Resources\Liputan\LiputanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Carbon;

class CreateLiputan extends CreateRecord
{
    protected static string $resource = LiputanResource::class;

    protected static ?string $title = 'Tambah Liputan';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['jenis'] = JenisKegiatan::Liputan->value;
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
