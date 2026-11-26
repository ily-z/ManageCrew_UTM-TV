<?php

namespace App\Filament\Resources\NilaiResource\Pages;

use App\Filament\Concerns\ValidatesPenilaianTarget;
use App\Filament\Resources\NilaiResource\NilaiResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNilai extends CreateRecord
{
    use ValidatesPenilaianTarget;

    protected static string $resource = NilaiResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pastikanTargetPenilaianValid((int) $data['user_id']);

        $data['dinilai_oleh'] = auth()->id();

        $kriteria = array_filter($data['kriteria'] ?? [], fn ($v) => $v !== null && $v !== '');
        $data['nilai_total'] = count($kriteria) > 0
            ? round(array_sum($kriteria) / count($kriteria), 2)
            : 0;

        return $data;
    }
}
