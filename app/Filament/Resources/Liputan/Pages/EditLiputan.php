<?php

namespace App\Filament\Resources\Liputan\Pages;

use App\Enums\JenisKegiatan;
use App\Filament\Resources\Liputan\LiputanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Carbon;

class EditLiputan extends EditRecord
{
    protected static string $resource = LiputanResource::class;

    protected static ?string $title = 'Ubah Liputan';

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['jenis'] = JenisKegiatan::Liputan->value;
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
