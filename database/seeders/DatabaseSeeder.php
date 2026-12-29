<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed all 15 ERD_ALP_V5 tables in dependency order.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            BrandAndVehicleSeeder::class,
            CatalogSeeder::class,
            SupplierAndPurchaseSeeder::class,
            SalesAndTestimonialSeeder::class,
        ]);
    }
}
