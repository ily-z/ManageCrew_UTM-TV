<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PoinSumber: string implements HasLabel
{
    case Piket = 'piket';
    case Kegiatan = 'kegiatan';
    case Logbook = 'logbook';
    case LogbookHarian = 'logbook_harian';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Piket => 'Piket Redaksi',
            self::Kegiatan => 'Kegiatan',
            self::Logbook => 'Logbook Penugasan',
            self::LogbookHarian => 'Logbook Harian',
        };
    }

    public function bobot(): int
    {
        return match ($this) {
            self::Piket => 2,
            self::Kegiatan => 3,
            self::Logbook => 10,
            self::LogbookHarian => 3,
        };
    }
}
