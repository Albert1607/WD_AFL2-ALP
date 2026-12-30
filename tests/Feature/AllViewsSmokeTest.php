<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllViewsSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_and_portal_pages_render_without_errors(): void
    {
        $this->seed();

        $admin = User::where('username', 'admin@kardiputramotor.com')->firstOrFail();
        $mitra = User::where('username', 'mitra_logistik')->firstOrFail();

        $brand = Brand::firstOrFail();
        $vehicleModel = VehicleModel::firstOrFail();
        $category = ProductCategory::firstOrFail();
        $product = Product::firstOrFail();
        $supplier = Supplier::firstOrFail();
        $purchase = Purchase::firstOrFail();
        $sale = Sale::firstOrFail();
        $vehicle = Vehicle::where('user_id', $mitra->user_id)->firstOrFail();
        $mitraSale = Sale::where('customer_id', $mitra->user_id)->firstOrFail();

        // Admin views
        $adminUrls = [
            route('admin.dashboard'),
            route('admin.brands.index'),
            route('admin.brands.edit', $brand),
            route('admin.vehicle-models.index'),
            route('admin.vehicle-models.edit', $vehicleModel),
            route('admin.categories.index'),
            route('admin.categories.edit', $category),
            route('admin.products.index'),
            route('admin.products.create'),
            route('admin.products.edit', $product),
            route('admin.users.index'),
            route('admin.users.edit', $mitra),
            route('admin.vehicles.index'),
            route('admin.vehicles.edit', $vehicle),
            route('admin.vehicles.history', $vehicle->vehicle_id),
            route('admin.sales.index'),
            route('admin.sales.create'),
            route('admin.sales.show', $sale),
            route('admin.payments.index'),
            route('admin.suppliers.index'),
            route('admin.suppliers.edit', $supplier),
            route('admin.purchases.index'),
            route('admin.purchases.create'),
            route('admin.purchases.show', $purchase),
            route('admin.stock-logs.index'),
            route('admin.testimonials.index'),
            route('admin.reports.sales'),
        ];

        foreach ($adminUrls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // Mitra Perusahaan Portal views
        $mitraUrls = [
            route('portal.mitra.dashboard'),
            route('portal.orders.index'),
            route('portal.orders.show', $mitraSale),
            route('portal.bookings.create'),
            route('portal.vehicles.index'),
            route('portal.vehicles.edit', $vehicle),
            route('portal.vehicles.history', $vehicle),
            route('portal.profile.edit'),
        ];

        foreach ($mitraUrls as $url) {
            $this->actingAs($mitra)->get($url)->assertOk();
        }

        // Personal Client Portal views
        $client = User::where('username', 'budi_santoso')->firstOrFail();
        $clientUrls = [
            route('portal.client.dashboard'),
            route('portal.orders.index'),
            route('portal.bookings.create'),
            route('portal.vehicles.index'),
            route('portal.profile.edit'),
        ];

        foreach ($clientUrls as $url) {
            $this->actingAs($client)->get($url)->assertOk();
        }

        // Guest auth pages
        $this->post(route('logout'));
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->get(route('register', ['type' => 'mitra']))->assertOk();
    }
}
