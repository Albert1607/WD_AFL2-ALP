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
        Schema::create('supplier_products', function (Blueprint $table) {
            $table->increments('supplier_product_id');
            $table->unsignedInteger('supplier_id');
            $table->unsignedInteger('product_id');
            $table->decimal('purchase_price', 12, 2);
            $table->unsignedInteger('min_order')->default(1);

            $table->foreign('supplier_id')->references('supplier_id')->on('suppliers')->restrictOnDelete();
            $table->foreign('product_id')->references('product_id')->on('products')->restrictOnDelete();
            $table->unique(['supplier_id', 'product_id']);
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_products');
    }
};
