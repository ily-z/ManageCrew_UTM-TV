<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusNotifikasi: string implements HasColor, HasLabel
{
    case Menunggu = 'menunggu';
    case Terkirim = 'terkirim';
    case Gagal = 'gagal';
    case Dilewati = 'dilewati';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Terkirim => 'Terkirim',
            self::Gagal => 'Gagal',
            self::Dilewati => 'Dilewati',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Terkirim => 'success',
            self::Gagal => 'danger',
            self::Dilewati => 'gray',
        };
    }
}
