<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusLogbook: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Dikirim = 'dikirim';
    case Disetujui = 'disetujui';
    case PerluRevisi = 'perlu_revisi';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Dikirim => 'Dikirim',
            self::Disetujui => 'Disetujui',
            self::PerluRevisi => 'Perlu Revisi',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Dikirim => 'warning',
            self::Disetujui => 'success',
            self::PerluRevisi => 'danger',
        };
    }

    public function menungguPemeriksaan(): bool
    {
        return $this === self::Dikirim;
    }
}
