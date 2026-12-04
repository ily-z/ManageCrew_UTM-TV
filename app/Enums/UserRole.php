<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case StaffAhli = 'staff_ahli';
    case StaffMuda = 'staff_muda';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::StaffAhli => 'Staff Ahli',
            self::StaffMuda => 'Staff Muda',
        };
    }

    public function getColor(): ?string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Admin => 'warning',
            self::StaffAhli => 'info',
            self::StaffMuda => 'gray',
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::StaffMuda;
    }

    public function panelId(): string
    {
        return match ($this) {
            self::SuperAdmin => 'superadmin',
            self::Admin => 'admin',
            self::StaffAhli => 'staff-ahli',
            self::StaffMuda => 'staff-muda',
        };
    }

    public function homePath(): string
    {
        return '/'.$this->panelId();
    }

    public function canApproveLogbook(): bool
    {
        // Admin Utama hanya membaca logbook; keputusan ada pada koordinator.
        return $this === self::StaffAhli;
    }

    public function canEvaluateMonthly(): bool
    {
        // Admin Utama hanya membaca evaluasi; penilaian oleh Pimred/Redaktur dan koordinator.
        return in_array($this, [self::Admin, self::StaffAhli], true);
    }

    public function canManageOperations(): bool
    {
        return $this === self::SuperAdmin;
    }

    public function canViewAllDivisions(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }
}
