<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@redaksi.test'],
            [
                'name' => 'Admin Redaksi',
                'password' => 'password',
                'role' => UserRole::SuperAdmin,
                'status_aktif' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
