<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->increments('sale_id');
            $table->unsignedInteger('customer_id');
            $table->unsignedInteger('cashier_id')->nullable();
            $table->unsignedInteger('vehicle_id')->nullable();
            $table->enum('status', ['BOOKING', 'QUEUED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'])->default('BOOKING');
            $table->date('booking_date')->nullable();
            $table->text('complaint')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamp('service_started_at')->nullable();
            $table->timestamp('service_completed_at')->nullable();
            $table->unsignedInteger('service_mileage')->nullable();
            $table->date('next_service_estimate')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('user_id')->on('users')->restrictOnDelete();
            $table->foreign('cashier_id')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('vehicle_id')->references('vehicle_id')->on('vehicles')->nullOnDelete();
            $table->index(['customer_id', 'status']);
            $table->index(['vehicle_id', 'service_completed_at']);
            $table->index(['status', 'created_at']);
            $table->index('next_service_estimate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
