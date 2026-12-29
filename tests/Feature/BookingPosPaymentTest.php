<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Enums\StockLogChangeType;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingPosPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_booking_payment_rejection_reupload_verification_and_completion(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $mitra = User::factory()->customer()->create(['name' => 'PT Armada Hebat', 'phone_number' => '08123456789']);
        $otherMitra = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['user_id' => $mitra->user_id, 'license_plate' => 'W 1234 XX']);

        $oilService = Product::factory()->service()->create([
            'service_starting_price' => 200000,
            'service_interval_days' => 90,
        ]);
        $oilGoods = Product::factory()->goods()->create([
            'selling_price' => 300000,
            'stock_quantity' => 10,
            'min_stock' => 3,
        ]);

        // 1. Customer creates booking (total 500.000, status BOOKING, stock untouched)
        $this->actingAs($mitra)->post(route('portal.bookings.store'), [
            'vehicle_id' => $vehicle->vehicle_id,
            'booking_date' => now()->addDay()->toDateString(),
            'complaint' => 'Ganti oli rutin',
            'items' => [
                ['product_id' => $oilService->product_id, 'quantity' => 1],
                ['product_id' => $oilGoods->product_id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame(SaleStatus::Booking, $sale->status);
        $this->assertNull($sale->cashier_id);
        $this->assertSame('500000.00', $sale->total_amount);
        $this->assertSame(10, $oilGoods->fresh()->stock_quantity);

        // 2. Customer uploads first DEPOSIT proof -> stored privately on local disk
        $this->actingAs($mitra)->post(route('portal.orders.payments.store', $sale), [
            'type' => PaymentType::Deposit->value,
            'amount' => 200000,
            'payment_proof' => UploadedFile::fake()->image('bca-wrong.jpg', 400, 600),
            'notes' => 'Transfer deposit pertama',
        ])->assertRedirect(route('portal.orders.show', $sale))
            ->assertSessionHas('wa_redirect_url');

        $firstPayment = Payment::firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $firstPayment->status);
        Storage::disk('local')->assertExists($firstPayment->payment_proof);

        // Private proof policy check: owner & admin OK, other customer 403
        $this->actingAs($mitra)->get(route('payments.proof', $firstPayment))->assertOk();
        $this->actingAs($admin)->get(route('payments.proof', $firstPayment))->assertOk();
        $this->actingAs($otherMitra)->get(route('payments.proof', $firstPayment))->assertForbidden();

        // 3. Admin rejects first payment -> customer CAN re-upload DEPOSIT without hitting 2-payment cap
        $this->actingAs($admin)->post(route('admin.payments.reject', $firstPayment), [
            'notes' => 'Foto buram, mohon upload ulang.',
        ])->assertRedirect(route('admin.payments.index'))
            ->assertSessionHas('wa_redirect_url');

        $this->assertSame(PaymentStatus::Rejected, $firstPayment->fresh()->status);

        // 4. Customer re-uploads valid DEPOSIT proof
        $this->actingAs($mitra)->post(route('portal.orders.payments.store', $sale), [
            'type' => PaymentType::Deposit->value,
            'amount' => 200000,
            'payment_proof' => UploadedFile::fake()->image('bca-valid.jpg', 400, 600),
        ])->assertRedirect(route('portal.orders.show', $sale));

        $validDeposit = Payment::latest('payment_id')->firstOrFail();

        // 5. Admin atomically verifies DEPOSIT -> sale auto-promotes BOOKING -> QUEUED & cashier_id filled
        $this->actingAs($admin)->post(route('admin.payments.verify', $validDeposit), [
            'notes' => 'Mutasi BCA cocok',
        ])->assertRedirect(route('admin.payments.index'))
            ->assertSessionHas('wa_redirect_url');

        $sale->refresh();
        $this->assertSame(SaleStatus::Queued, $sale->status);
        $this->assertSame($admin->user_id, $sale->cashier_id);

        // 6. Admin transitions QUEUED -> IN_PROGRESS with odometer -> GOODS stock deducted atomically + StockLog created
        $this->actingAs($admin)->patch(route('admin.sales.status.update', $sale), [
            'status' => SaleStatus::InProgress->value,
            'service_mileage' => 45000,
        ])->assertRedirect(route('admin.sales.show', $sale));

        $this->assertSame(9, $oilGoods->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $oilGoods->product_id,
            'change_type' => StockLogChangeType::Sale->value,
            'stock_before' => 10,
            'stock_after' => 9,
        ]);

        // 7. Partial settlement (installment) MUST be rejected
        $this->actingAs($mitra)->post(route('portal.orders.payments.store', $sale), [
            'type' => PaymentType::Settlement->value,
            'amount' => 100000, // Remaining is 300.000 — installments forbidden!
            'payment_proof' => UploadedFile::fake()->image('partial.jpg', 400, 600),
        ])->assertSessionHasErrors('amount');

        // 8. Exact SETTLEMENT (300.000) succeeds & Admin verifies
        $this->actingAs($mitra)->post(route('portal.orders.payments.store', $sale), [
            'type' => PaymentType::Settlement->value,
            'amount' => 300000,
            'payment_proof' => UploadedFile::fake()->image('bca-lunas.jpg', 400, 600),
        ])->assertRedirect(route('portal.orders.show', $sale));

        $settlement = Payment::latest('payment_id')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.payments.verify', $settlement))->assertRedirect();

        // 9. Admin marks COMPLETED -> next_service_estimate calculated (+90 days)
        $this->actingAs($admin)->patch(route('admin.sales.status.update', $sale), [
            'status' => SaleStatus::Completed->value,
            'service_mileage' => 45010,
        ])->assertRedirect(route('admin.sales.show', $sale));

        $sale->refresh();
        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertNotNull($sale->service_completed_at);
        $this->assertSame($sale->service_completed_at->copy()->addDays(90)->toDateString(), $sale->next_service_estimate->toDateString());
        $this->assertTrue($sale->isFullyPaid());
    }

    public function test_walk_in_pos_deducts_stock_and_cancelling_in_progress_sale_restores_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $walkIn = User::factory()->walkIn()->create();
        $filter = Product::factory()->goods()->create(['selling_price' => 50000, 'stock_quantity' => 5]);

        // Insufficient stock is rejected atomically
        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'customer_id' => $walkIn->user_id,
            'status' => SaleStatus::InProgress->value,
            'items' => [['product_id' => $filter->product_id, 'quantity' => 99]],
            'payment_type' => PaymentType::Settlement->value,
            'payment_method' => PaymentMethod::Cash->value,
            'payment_amount' => 50000 * 99,
        ])->assertSessionHasErrors('items');
        $this->assertSame(5, $filter->fresh()->stock_quantity);

        // Valid walk-in IN_PROGRESS deducts 2 units
        $this->actingAs($admin)->post(route('admin.sales.store'), [
            'customer_id' => $walkIn->user_id,
            'status' => SaleStatus::InProgress->value,
            'items' => [['product_id' => $filter->product_id, 'quantity' => 2]],
            'payment_type' => PaymentType::Settlement->value,
            'payment_method' => PaymentMethod::Cash->value,
            'payment_amount' => 100000,
        ])->assertRedirect();

        $sale = Sale::firstOrFail();
        $this->assertSame(3, $filter->fresh()->stock_quantity);

        // Cancelling IN_PROGRESS restores the 2 units & logs OTHER
        $this->actingAs($admin)->patch(route('admin.sales.status.update', $sale), [
            'status' => SaleStatus::Cancelled->value,
        ])->assertRedirect();

        $this->assertSame(5, $filter->fresh()->stock_quantity);
        $this->assertSame(2, StockLog::where('product_id', $filter->product_id)->count());
    }
}
