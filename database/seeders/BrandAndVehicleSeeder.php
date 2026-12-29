<?php

namespace Database\Seeders;

use App\Enums\BrandType;
use App\Models\Brand;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Database\Seeder;

class BrandAndVehicleSeeder extends Seeder
{
    /**
     * Seed vehicle & sparepart brands, vehicle models, and customer/fleet vehicles.
     */
    public function run(): void
    {
        $brands = [
            ['Toyota', 'Toyota_Logo.svg.webp', BrandType::Both, 'Merk kendaraan terkemuka & suku cadang Toyota Genuine Parts.'],
            ['Honda', 'Honda-Logo-2000-present.png', BrandType::Both, 'Merk mobil Honda dan suku cadang resmi Honda.'],
            ['Daihatsu', 'daihatsu-logo-png.png', BrandType::Vehicle, 'Merk mobil Daihatsu untuk kendaraan niaga & keluarga.'],
            ['Mitsubishi', 'mitsubishi-logo-png.png', BrandType::Vehicle, 'Merk mobil Mitsubishi termasuk armada niaga L300 & Xpander.'],
            ['Suzuki', 'suzuki-black-logo.png', BrandType::Vehicle, 'Merk mobil Suzuki keluarga & niaga ringan.'],
            ['Shell', 'shell-white-logo-oil-and-gas-company-icon-emblem-premium-quality-transparent-background-free-png.webp', BrandType::Sparepart, 'Pelumas mesin Shell Helix resmi bergaransi.'],
            ['Castrol', 'castrol-logo-png.png', BrandType::Sparepart, 'Oli mesin Castrol Magnatec & GTX original.'],
            ['Mobil 1', 'mobil-1-logo-black-and-white.png', BrandType::Sparepart, 'Pelumas full synthetic performa tinggi Mobil 1.'],
            ['NGK', 'ngk-logo-black-and-white-1.png', BrandType::Sparepart, 'Busi standar dan iridium original NGK.'],
            ['Denso', 'DENSO-Logo.png', BrandType::Sparepart, 'Filter udara, filter kabin AC, dan komponen kelistrikan Denso.'],
        ];

        $brandMap = [];
        foreach ($brands as [$name, $logo, $type, $description]) {
            $brandMap[$name] = Brand::updateOrCreate(
                ['name' => $name],
                [
                    'logo' => $logo,
                    'type' => $type,
                    'description' => $description,
                ],
            );
        }

        $models = [
            ['Toyota', 'Innova Zenix'],
            ['Toyota', 'Innova Reborn 2.0 G'],
            ['Toyota', 'Avanza 1.3 G'],
            ['Toyota', 'Corolla Cross'],
            ['Toyota', 'Rush TRD'],
            ['Honda', 'Jazz RS'],
            ['Honda', 'Civic 1.5T'],
            ['Honda', 'HR-V 1.5 SE'],
            ['Daihatsu', 'Xenia 1.3 R'],
            ['Mitsubishi', 'L300'],
            ['Mitsubishi', 'Xpander Ultimate'],
            ['Suzuki', 'Ertiga GX'],
        ];

        $modelMap = [];
        foreach ($models as [$brandName, $modelName]) {
            $modelMap["{$brandName} {$modelName}"] = VehicleModel::firstOrCreate([
                'brand_id' => $brandMap[$brandName]->brand_id,
                'name' => $modelName,
            ]);
        }

        $vehicles = [
            ['mitra_logistik', 'Toyota Innova Zenix', 'W 1842 AB', 'Unit operasional direksi PT Logistik Nusantara'],
            ['mitra_logistik', 'Mitsubishi L300', 'L 9921 CD', 'Armada pengiriman Gresik–Surabaya'],
            ['mitra_logistik', 'Toyota Avanza 1.3 G', 'W 1104 EF', 'Armada tim sales lapangan'],
            ['mitra_karya', 'Mitsubishi L300', 'L 8821 XY', 'Armada angkut proyek CV Karya Mandiri'],
            ['budi_santoso', 'Toyota Avanza 1.3 G', 'W 4412 KL', 'Mobil pribadi warna silver'],
            ['dian_rahayu', 'Honda Jazz RS', 'L 1528 MN', 'Servis rutin tiap 5.000 km'],
            ['rizky_pratama', 'Honda Civic 1.5T', 'W 2022 RP', 'Penggunaan harian tol'],
            ['siti_nurhaliza', 'Toyota Corolla Cross', 'L 3319 SN', 'Transmisi matic'],
            ['agus_firmansyah', 'Daihatsu Xenia 1.3 R', 'W 7720 AF', 'Mobil keluarga'],
            ['linda_kusuma', 'Mitsubishi Xpander Ultimate', 'L 6102 LK', 'Mobil harian'],
            ['hendra_wijaya', 'Toyota Innova Reborn 2.0 G', 'W 5509 HW', 'Innova diesel'],
            ['fitri_handayani', 'Suzuki Ertiga GX', 'W 9034 FH', 'Mobil keluarga'],
        ];

        foreach ($vehicles as [$username, $modelKey, $plate, $notes]) {
            $user = User::where('username', $username)->first();
            if (! $user || ! isset($modelMap[$modelKey])) {
                continue;
            }

            Vehicle::withTrashed()->updateOrCreate(
                ['license_plate' => $plate],
                [
                    'user_id' => $user->user_id,
                    'vehicle_model_id' => $modelMap[$modelKey]->vehicle_model_id,
                    'notes' => $notes,
                    'deleted_at' => null,
                ],
            );
        }
    }
}
