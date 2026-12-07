<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default administrator account.
     */
    public function run(): void
    {
        $admin = User::firstOrNew([
            'email' => 'admin@kardiputramotor.com',
        ]);

        $admin->name = 'Admin Kardi Putra Motor';
        $admin->email_verified_at ??= now();

        if (! $admin->exists) {
            $admin->password = 'password';
        }

        $admin->is_admin = true;
        $admin->save();
    }
}
