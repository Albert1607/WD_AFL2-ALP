<?php

namespace Database\Seeders;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed default administrators, corporate partner (Mitra) accounts, and personal/walk-in customers.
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
            $admin->customer_type = CustomerType::Personal;
            $admin->deleted_at = null;
            $admin->save();
        }

        $customers = [
            [
                'username' => 'mitra_logistik',
                'email' => 'akuntan@logistiknusantara.co.id',
                'name' => 'PT Logistik Nusantara',
                'customer_type' => CustomerType::Mitra,
                'company_name' => 'PT Logistik Nusantara',
                'company_address' => 'Jl. Raya Driyorejo KM 24, Kawasan Industri Gresik, Jawa Timur',
                'company_pic_name' => 'Rina Kusumawati (Akuntan)',
                'company_npwp' => '01.234.567.8-612.000',
                'phone_number' => '081234567890',
                'password' => 'password',
            ],
            [
                'username' => 'mitra_karya',
                'email' => 'ops@karyamandiri.co.id',
                'name' => 'CV Karya Mandiri',
                'customer_type' => CustomerType::Mitra,
                'company_name' => 'CV Karya Mandiri',
                'company_address' => 'Jl. Veteran No. 112, Kabupaten Gresik, Jawa Timur',
                'company_pic_name' => 'Bambang Setiawan (Kepala Operasional)',
                'company_npwp' => '02.987.654.3-612.000',
                'phone_number' => '081298765432',
                'password' => 'password',
            ],
            [
                'username' => 'budi_santoso',
                'email' => 'budi.santoso@example.com',
                'name' => 'Budi Santoso',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085611223344',
                'password' => 'password',
            ],
            [
                'username' => 'dian_rahayu',
                'email' => null,
                'name' => 'Dian Rahayu',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085622334455',
                'password' => 'password',
            ],
            [
                'username' => 'rizky_pratama',
                'email' => null,
                'name' => 'Rizky Pratama',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085633445566',
                'password' => 'password',
            ],
            [
                'username' => 'siti_nurhaliza',
                'email' => null,
                'name' => 'Siti Nurhaliza',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085644556677',
                'password' => 'password',
            ],
            [
                'username' => 'agus_firmansyah',
                'email' => null,
                'name' => 'Agus Firmansyah',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085655667788',
                'password' => 'password',
            ],
            [
                'username' => 'linda_kusuma',
                'email' => null,
                'name' => 'Linda Kusuma',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085666778899',
                'password' => 'password',
            ],
            [
                'username' => 'hendra_wijaya',
                'email' => null,
                'name' => 'Hendra Wijaya',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085677889900',
                'password' => 'password',
            ],
            [
                'username' => 'fitri_handayani',
                'email' => null,
                'name' => 'Fitri Handayani',
                'customer_type' => CustomerType::Personal,
                'phone_number' => '085688990011',
                'password' => 'password',
            ],
        ];

        foreach ($customers as $data) {
            $customer = User::withTrashed()->firstOrNew(['username' => $data['username']]);
            $customer->name = $data['name'];
            $customer->email = $data['email'];
            $customer->phone_number = $data['phone_number'];
            $customer->company_name = $data['company_name'] ?? null;
            $customer->company_address = $data['company_address'] ?? null;
            $customer->company_pic_name = $data['company_pic_name'] ?? null;
            $customer->company_npwp = $data['company_npwp'] ?? null;
            $customer->email_verified_at ??= now();

            if (! $customer->exists) {
                $customer->password = $data['password'];
            }

            $customer->role = UserRole::Customer;
            $customer->customer_type = $data['customer_type'];
            $customer->deleted_at = null;
            $customer->save();
        }
    }
}
