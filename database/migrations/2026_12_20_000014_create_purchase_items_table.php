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
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->increments('purchase_item_id');
            $table->unsignedInteger('purchase_id');
            $table->unsignedInteger('supplier_product_id');
            $table->decimal('purchase_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 12, 2);

            $table->foreign('purchase_id')->references('purchase_id')->on('purchases')->cascadeOnDelete();
            $table->foreign('supplier_product_id')->references('supplier_product_id')->on('supplier_products')->restrictOnDelete();
            $table->index('purchase_id');
            $table->index('supplier_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};
