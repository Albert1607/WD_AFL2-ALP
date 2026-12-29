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
        Schema::create('testimonials', function (Blueprint $table) {
            $table->increments('testimonial_id');
            $table->unsignedInteger('sale_id')->unique();
            $table->boolean('is_anonymous')->default(false);
            $table->string('comment', 500)->nullable();
            $table->unsignedTinyInteger('rating');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('sale_id')->references('sale_id')->on('sales')->cascadeOnDelete();
            $table->index('rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
