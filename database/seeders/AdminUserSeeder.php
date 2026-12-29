<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed default administrators, corporate partner (Mitra) accounts, and sample walk-in customers.
     */
    public function run(): void
    {
        $admins = [
            [
                'username' => 'admin@kardiputramotor.com',
                'email' => 'admin@kardiputramotor.com',
                'name' => 'Admin Kardi Putra Motor',
                'phone_number' => '082329840652',
                'password' => 'password',
            ],
            [
                'username' => 'admin',
                'email' => 'edric@kardiputramotor.com',
                'name' => 'Edric',
                'phone_number' => '082329840652',
                'password' => 'edric_ganteng',
            ],
        ];

        foreach ($admins as $data) {
            $admin = User::withTrashed()->firstOrNew(['username' => $data['username']]);
            $admin->name = $data['name'];
            $admin->email = $data['email'];
            $admin->phone_number = $data['phone_number'];
            $admin->email_verified_at ??= now();

            if (! $admin->exists) {
                $admin->password = $data['password'];
            }

            $admin->role = UserRole::Admin;
            $admin->deleted_at = null;
            $admin->save();
        }

        $customers = [
            [
                'username' => 'mitra_logistik',
                'email' => 'akuntan@logistiknusantara.co.id',
                'name' => 'PT Logistik Nusantara',
                'phone_number' => '081234567890',
                'password' => 'password',
            ],
            [
                'username' => 'mitra_karya',
                'email' => 'ops@karyamandiri.co.id',
                'name' => 'CV Karya Mandiri',
                'phone_number' => '081298765432',
                'password' => 'password',
            ],
            [
                'username' => 'budi_santoso',
                'email' => null,
                'name' => 'Budi Santoso',
                'phone_number' => '085611223344',
                'password' => 'password',
            ],
            [
                'username' => 'dian_rahayu',
                'email' => null,
                'name' => 'Dian Rahayu',
                'phone_number' => '085622334455',
                'password' => 'password',
            ],
            [
                'username' => 'rizky_pratama',
                'email' => null,
                'name' => 'Rizky Pratama',
                'phone_number' => '085633445566',
                'password' => 'password',
            ],
            [
                'username' => 'siti_nurhaliza',
                'email' => null,
                'name' => 'Siti Nurhaliza',
                'phone_number' => '085644556677',
                'password' => 'password',
            ],
            [
                'username' => 'agus_firmansyah',
                'email' => null,
                'name' => 'Agus Firmansyah',
                'phone_number' => '085655667788',
                'password' => 'password',
            ],
            [
                'username' => 'linda_kusuma',
                'email' => null,
                'name' => 'Linda Kusuma',
                'phone_number' => '085666778899',
                'password' => 'password',
            ],
            [
                'username' => 'hendra_wijaya',
                'email' => null,
                'name' => 'Hendra Wijaya',
                'phone_number' => '085677889900',
                'password' => 'password',
            ],
            [
                'username' => 'fitri_handayani',
                'email' => null,
                'name' => 'Fitri Handayani',
                'phone_number' => '085688990011',
                'password' => 'password',
            ],
        ];

        foreach ($customers as $data) {
            $customer = User::withTrashed()->firstOrNew(['username' => $data['username']]);
            $customer->name = $data['name'];
            $customer->email = $data['email'];
            $customer->phone_number = $data['phone_number'];
            $customer->email_verified_at ??= now();

            if (! $customer->exists) {
                $customer->password = $data['password'];
            }

            $customer->role = UserRole::Customer;
            $customer->deleted_at = null;
            $customer->save();
        }
    }
}
