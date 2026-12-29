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
        Schema::create('products', function (Blueprint $table) {
            $table->increments('product_id');
            $table->unsignedInteger('product_category_id');
            $table->unsignedInteger('brand_id')->nullable();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->string('image', 255)->nullable();
            $table->decimal('service_starting_price', 12, 2)->nullable();
            $table->string('service_estimated_duration', 100)->nullable();
            $table->unsignedInteger('service_interval_days')->nullable();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedInteger('min_stock')->default(0);
            $table->decimal('selling_price', 12, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('product_category_id')->references('product_category_id')->on('product_categories')->restrictOnDelete();
            $table->foreign('brand_id')->references('brand_id')->on('brands')->nullOnDelete();
            $table->index('product_category_id');
            $table->index('brand_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
