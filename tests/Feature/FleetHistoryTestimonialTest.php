<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetHistoryTestimonialTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_manages_own_fleet_and_cannot_access_other_customers_vehicles(): void
    {
        $mitraA = User::factory()->customer()->create();
        $mitraB = User::factory()->customer()->create();
        $model = VehicleModel::factory()->create();

        // Mitra A registers a vehicle
        $this->actingAs($mitraA)->post(route('portal.vehicles.store'), [
            'vehicle_model_id' => $model->vehicle_model_id,
            'license_plate' => 'w 7788 ab',
            'notes' => 'Unit pengiriman timur',
        ])->assertRedirect(route('portal.vehicles.index'));

        $vehicleA = Vehicle::where('license_plate', 'W 7788 AB')->firstOrFail();
        $this->assertSame($mitraA->user_id, $vehicleA->user_id);

        // Mitra B cannot view history, edit, or delete Mitra A's vehicle (IDOR check)
        $this->actingAs($mitraB)->get(route('portal.vehicles.history', $vehicleA))->assertForbidden();
        $this->actingAs($mitraB)->get(route('portal.vehicles.edit', $vehicleA))->assertForbidden();
        $this->actingAs($mitraB)->delete(route('portal.vehicles.destroy', $vehicleA))->assertForbidden();
    }

    public function test_permanent_vehicle_history_lists_past_services_for_owner_and_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $mitra = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['user_id' => $mitra->user_id, 'license_plate' => 'L 9001 AA']);
        $oilService = Product::factory()->service()->create(['name' => 'Ganti Oli Mesin']);

        $sale = Sale::factory()->completed()->create([
            'customer_id' => $mitra->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
            'service_mileage' => 54000,
        ]);
        SaleItem::factory()->create([
            'sale_id' => $sale->sale_id,
            'product_id' => $oilService->product_id,
        ]);

        $this->actingAs($mitra)
            ->get(route('portal.vehicles.history', $vehicle))
            ->assertOk()
            ->assertSee('L 9001 AA')
            ->assertSee('Ganti Oli Mesin')
            ->assertSee('54.000 km');

        $this->actingAs($admin)
            ->get(route('admin.vehicles.history', $vehicle->vehicle_id))
            ->assertOk()
            ->assertSee('L 9001 AA')
            ->assertSee('Ganti Oli Mesin');
    }

    public function test_customer_can_submit_one_verified_testimonial_per_completed_sale_and_admin_can_moderate(): void
    {
        $admin = User::factory()->admin()->create();
        $mitra = User::factory()->customer()->create(['name' => 'PT Mitra Rahasia']);
        $otherMitra = User::factory()->customer()->create();

        $completedSale = Sale::factory()->completed()->create(['customer_id' => $mitra->user_id]);
        $bookingSale = Sale::factory()->create([
            'customer_id' => $mitra->user_id,
            'status' => SaleStatus::Booking,
        ]);

        // Cannot review incomplete sale or other customer's sale
        $this->actingAs($mitra)->get(route('portal.testimonials.create', $bookingSale))->assertForbidden();
        $this->actingAs($otherMitra)->get(route('portal.testimonials.create', $completedSale))->assertForbidden();

        // Submit anonymous testimonial
        $this->actingAs($mitra)->post(route('portal.testimonials.store', $completedSale), [
            'rating' => 5,
            'comment' => 'Servis mantap dan transparan.',
            'is_anonymous' => '1',
        ])->assertRedirect(route('portal.orders.show', $completedSale));

        $testimonial = Testimonial::where('sale_id', $completedSale->sale_id)->firstOrFail();
        $this->assertTrue($testimonial->is_anonymous);

        // Second testimonial for same sale forbidden (max 1 per transaction)
        $this->actingAs($mitra)->post(route('portal.testimonials.store', $completedSale), [
            'rating' => 4,
            'comment' => 'Duplikat',
        ])->assertForbidden();

        // Admin moderates / deletes
        $this->actingAs($admin)->delete(route('admin.testimonials.destroy', $testimonial))
            ->assertRedirect(route('admin.testimonials.index'));
        $this->assertDatabaseMissing('testimonials', ['testimonial_id' => $testimonial->testimonial_id]);
    }
}
