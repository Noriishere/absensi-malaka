<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the initial super admin account. The temporary password must be changed on first login.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['nim' => 'superadmin'],
            [
                'name' => 'Super Admin',
                'role' => Role::SuperAdmin,
                'is_active' => true,
                'must_change_password' => true,
                'password' => 'password',
            ],
        );
    }
}
