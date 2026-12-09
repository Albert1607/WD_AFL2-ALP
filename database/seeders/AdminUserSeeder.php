<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default administrator accounts.
     */
    public function run(): void
    {
        $admins = [
            [
                'username' => 'admin@kardiputramotor.com',
                'name' => 'Admin Kardi Putra Motor',
                'password' => 'password',
            ],
            [
                'username' => 'admin',
                'name' => 'Edric',
                'password' => 'edric_ganteng',
            ],
        ];

        foreach ($admins as $data) {
            $admin = User::firstOrNew([
                'username' => $data['username'],
            ]);

            $admin->name = $data['name'];
            $admin->email_verified_at ??= now();

            if (! $admin->exists) {
                $admin->password = $data['password'];
            }

            $admin->is_admin = true;
            $admin->save();
        }
    }
}
