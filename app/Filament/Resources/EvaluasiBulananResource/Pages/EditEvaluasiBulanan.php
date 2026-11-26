<?php

namespace App\Filament\Resources\EvaluasiBulananResource\Pages;

use App\Filament\Concerns\ValidatesPenilaianTarget;
use App\Filament\Resources\EvaluasiBulananResource\EvaluasiBulananResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEvaluasiBulanan extends EditRecord
{
    use ValidatesPenilaianTarget;

    protected static string $resource = EvaluasiBulananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pastikanTargetPenilaianValid((int) $data['user_id']);

        $data['penilai_id'] = auth()->id();

        return $data;
    }
}
