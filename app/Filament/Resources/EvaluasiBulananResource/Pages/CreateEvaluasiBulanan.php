<?php

namespace App\Filament\Resources\EvaluasiBulananResource\Pages;

use App\Filament\Concerns\ValidatesPenilaianTarget;
use App\Filament\Resources\EvaluasiBulananResource\EvaluasiBulananResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEvaluasiBulanan extends CreateRecord
{
    use ValidatesPenilaianTarget;

    protected static string $resource = EvaluasiBulananResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pastikanTargetPenilaianValid((int) $data['user_id']);

        $data['penilai_id'] = auth()->id();

        return $data;
    }
}
