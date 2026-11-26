<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisKegiatan: string implements HasLabel
{
    case Liputan = 'liputan';
    case Kerjasama = 'kerjasama';
    case Podcast = 'podcast';
    case Ngonten = 'ngonten';
    case Agenda = 'agenda';
    case Lainnya = 'lainnya';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Liputan => 'Liputan',
            self::Kerjasama => 'Kerjasama',
            self::Podcast => 'Podcast',
            self::Ngonten => 'Konten',
            self::Agenda => 'Agenda',
            self::Lainnya => 'Lainnya',
        };
    }
}
