<?php

namespace App\Filament\Resources\EvaluasiBulananResource\Pages;

use App\Filament\Resources\EvaluasiBulananResource\EvaluasiBulananResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEvaluasiBulanans extends ListRecords
{
    protected static string $resource = EvaluasiBulananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
