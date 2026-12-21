<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Creates the first super admin from SUPER_ADMIN_* env values (never hard-coded). */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('expotrack.super_admin');

        if (blank($cfg['email']) || blank($cfg['password'])) {
            $this->command?->warn('SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD are not set in .env: super admin not created.');

            return;
        }

        if (User::query()->where('email', mb_strtolower($cfg['email']))->exists()) {
            $this->command?->info('Super admin already exists; leaving it unchanged.');

            return;
        }

        User::query()->create([
            'name' => $cfg['name'] ?: 'Super Admin',
            'username' => $cfg['username'] ?: 'superadmin',
            'email' => $cfg['email'],
            'password' => $cfg['password'],
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $this->command?->info("Super admin created: {$cfg['email']}. Two-factor authentication can be turned on under Security.");
    }
}
