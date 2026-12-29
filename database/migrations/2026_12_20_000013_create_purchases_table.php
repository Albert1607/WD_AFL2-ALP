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
        Schema::create('purchases', function (Blueprint $table) {
            $table->increments('purchase_id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('supplier_id');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('total_paid', 12, 2)->default(0);
            $table->enum('delivery_status', ['QUEUED', 'SHIPPING', 'RECEIVED'])->default('QUEUED');
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->restrictOnDelete();
            $table->foreign('supplier_id')->references('supplier_id')->on('suppliers')->restrictOnDelete();
            $table->index(['supplier_id', 'delivery_status']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
