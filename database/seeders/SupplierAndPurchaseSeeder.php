<?php

namespace Database\Seeders;

use App\Enums\PurchaseDeliveryStatus;
use App\Enums\StockLogChangeType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockLog;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use Illuminate\Database\Seeder;

class SupplierAndPurchaseSeeder extends Seeder
{
    /**
     * Seed suppliers, supplier product pricing catalogs, and sample Purchase Orders.
     */
    public function run(): void
    {
        $suppliersData = [
            [
                'name' => 'CV Sumber Jaya',
                'phone_number' => '081330112233',
                'address' => 'Jl. Raya Krian No. 88, Sidoarjo, Jawa Timur',
                'notes' => 'Distributor utama filter oli Toyota, kampas rem OEM, dan suku cadang fast-moving.',
            ],
            [
                'name' => 'PT Pelumas Utama',
                'phone_number' => '081330445566',
                'address' => 'Kawasan Industri Margomulyo Blok B-12, Surabaya',
                'notes' => 'Distributor resmi oli Shell Helix, Castrol, dan Mobil 1.',
            ],
            [
                'name' => 'UD Suku Cadang Gresik',
                'phone_number' => '081330778899',
                'address' => 'Jl. Veteran No. 45, Gresik, Jawa Timur',
                'notes' => 'Pemasok alternatif sparepart, aki kering, dan busi NGK dengan pengiriman same-day.',
            ],
        ];

        $supplierMap = [];
        foreach ($suppliersData as $data) {
            $supplierMap[$data['name']] = Supplier::withTrashed()->updateOrCreate(
                ['name' => $data['name']],
                [...$data, 'deleted_at' => null],
            );
        }

        $products = Product::pluck('product_id', 'slug');

        $catalog = [
            ['CV Sumber Jaya', 'filter-oli-toyota-genuine', 42000, 10],
            ['UD Suku Cadang Gresik', 'filter-oli-toyota-genuine', 46500, 5],
            ['CV Sumber Jaya', 'filter-kabin-ac-denso', 65000, 6],
            ['UD Suku Cadang Gresik', 'filter-kabin-ac-denso', 68000, 4],
            ['CV Sumber Jaya', 'kampas-rem-depan-oem-set', 230000, 4],
            ['UD Suku Cadang Gresik', 'kampas-rem-depan-oem-set', 245000, 2],
            ['PT Pelumas Utama', 'shell-helix-hx7-10w40-4l', 295000, 6],
            ['UD Suku Cadang Gresik', 'shell-helix-hx7-10w40-4l', 310000, 4],
            ['PT Pelumas Utama', 'castrol-magnatec-10w40-4l', 310000, 6],
            ['PT Pelumas Utama', 'mobil-1-full-synthetic-5w30-4l', 515000, 4],
            ['UD Suku Cadang Gresik', 'busi-ngk-iridium-ix-set-4', 255000, 5],
            ['UD Suku Cadang Gresik', 'aki-mf-ns60-12v-45ah', 760000, 2],
            ['CV Sumber Jaya', 'aki-mf-ns60-12v-45ah', 785000, 2],
        ];

        $spMap = [];
        foreach ($catalog as [$supplierName, $slug, $price, $minOrder]) {
            if (! isset($products[$slug])) {
                continue;
            }

            $spMap["{$supplierName}|{$slug}"] = SupplierProduct::updateOrCreate(
                [
                    'supplier_id' => $supplierMap[$supplierName]->supplier_id,
                    'product_id' => $products[$slug],
                ],
                [
                    'purchase_price' => $price,
                    'min_order' => $minOrder,
                ],
            );
        }

        if (Purchase::exists()) {
            return;
        }

        $admin = User::where('username', 'admin@kardiputramotor.com')->first();
        if (! $admin) {
            return;
        }

        // Sample RECEIVED Purchase Order with audit log
        $po1Sp = $spMap['PT Pelumas Utama|shell-helix-hx7-10w40-4l'] ?? null;
        if ($po1Sp) {
            $po1 = Purchase::create([
                'user_id' => $admin->user_id,
                'supplier_id' => $supplierMap['PT Pelumas Utama']->supplier_id,
                'total_amount' => 295000 * 12,
                'total_paid' => 295000 * 12,
                'delivery_status' => PurchaseDeliveryStatus::Received,
                'created_at' => now()->subDays(22),
                'updated_at' => now()->subDays(20),
            ]);

            PurchaseItem::create([
                'purchase_id' => $po1->purchase_id,
                'supplier_product_id' => $po1Sp->supplier_product_id,
                'purchase_price' => 295000,
                'quantity' => 12,
                'subtotal' => 295000 * 12,
            ]);

            StockLog::create([
                'product_id' => $po1Sp->product_id,
                'user_id' => $admin->user_id,
                'change_type' => StockLogChangeType::Purchase,
                'stock_before' => 6,
                'stock_after' => 18,
                'notes' => "Penerimaan {$po1->poCode()} dari PT Pelumas Utama",
                'created_at' => now()->subDays(20),
            ]);
        }

        // Sample SHIPPING Purchase Order
        $po2Sp = $spMap['CV Sumber Jaya|filter-oli-toyota-genuine'] ?? null;
        if ($po2Sp) {
            $po2 = Purchase::create([
                'user_id' => $admin->user_id,
                'supplier_id' => $supplierMap['CV Sumber Jaya']->supplier_id,
                'total_amount' => 42000 * 15,
                'total_paid' => 300000,
                'delivery_status' => PurchaseDeliveryStatus::Shipping,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDay(),
            ]);

            PurchaseItem::create([
                'purchase_id' => $po2->purchase_id,
                'supplier_product_id' => $po2Sp->supplier_product_id,
                'purchase_price' => 42000,
                'quantity' => 15,
                'subtotal' => 42000 * 15,
            ]);
        }
    }
}
