<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_super_admin_hanya_membaca_logbook_dan_evaluasi(): void
    {
        $role = UserRole::SuperAdmin;

        $this->assertTrue($role->isStaff());
        $this->assertFalse($role->canApproveLogbook());
        $this->assertFalse($role->canEvaluateMonthly());
        $this->assertTrue($role->canViewAllDivisions());
        $this->assertTrue($role->canManageOperations());
    }

    public function test_hak_akses_peran_lain_sesuai_hierarki(): void
    {
        $admin = UserRole::Admin;
        $this->assertTrue($admin->isStaff());
        $this->assertFalse($admin->canApproveLogbook());
        $this->assertTrue($admin->canEvaluateMonthly());
        $this->assertTrue($admin->canViewAllDivisions());
        $this->assertFalse($admin->canManageOperations());

        $staffAhli = UserRole::StaffAhli;
        $this->assertTrue($staffAhli->isStaff());
        $this->assertTrue($staffAhli->canApproveLogbook());
        $this->assertTrue($staffAhli->canEvaluateMonthly());
        $this->assertFalse($staffAhli->canViewAllDivisions());
        $this->assertFalse($staffAhli->canManageOperations());

        $staffMuda = UserRole::StaffMuda;
        $this->assertFalse($staffMuda->isStaff());
        $this->assertFalse($staffMuda->canApproveLogbook());
        $this->assertFalse($staffMuda->canEvaluateMonthly());
        $this->assertFalse($staffMuda->canViewAllDivisions());
        $this->assertFalse($staffMuda->canManageOperations());
    }
}
