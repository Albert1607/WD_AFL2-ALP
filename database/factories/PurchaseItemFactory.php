<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\SupplierProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseItem>
 */
class PurchaseItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = 100000;
        $qty = 5;

        return [
            'purchase_id' => Purchase::factory(),
            'supplier_product_id' => SupplierProduct::factory(),
            'purchase_price' => $price,
            'quantity' => $qty,
            'subtotal' => $price * $qty,
        ];
    }
}
