<?php

namespace Tests\Feature;

use App\Enums\BrandType;
use App\Enums\ProductCategoryType;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_brands_vehicle_models_and_categories(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        // Brand create + upload logo
        $this->actingAs($admin)->post(route('admin.brands.store'), [
            'name' => 'Mazda',
            'type' => BrandType::Vehicle->value,
            'description' => 'Merk mobil Mazda',
            'logo' => UploadedFile::fake()->image('mazda.png', 200, 100),
        ])->assertRedirect(route('admin.brands.index'));

        $brand = Brand::where('name', 'Mazda')->firstOrFail();
        $this->assertNotNull($brand->logo);
        Storage::disk('public')->assertExists($brand->logo);

        // Vehicle model create
        $this->actingAs($admin)->post(route('admin.vehicle-models.store'), [
            'brand_id' => $brand->brand_id,
            'name' => 'CX-5',
        ])->assertRedirect(route('admin.vehicle-models.index'));

        $model = VehicleModel::where('name', 'CX-5')->firstOrFail();
        $this->assertSame('Mazda CX-5', $model->fullName());

        // Category create with auto-slug
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Pelumas Transmisi',
            'type' => ProductCategoryType::Goods->value,
            'description' => 'Oli transmisi AT/CVT',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('product_categories', [
            'slug' => 'pelumas-transmisi',
            'type' => 'GOODS',
        ]);
    }

    public function test_admin_can_create_soft_delete_and_restore_products(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $goodsCat = ProductCategory::factory()->goods()->create();
        $brand = Brand::factory()->sparepart()->create();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'product_category_id' => $goodsCat->product_category_id,
            'brand_id' => $brand->brand_id,
            'name' => 'Oli Gardan Premium 1L',
            'slug' => '',
            'description' => 'Pelumas gardan kualitas tinggi.',
            'selling_price' => 115000,
            'stock_quantity' => 15,
            'min_stock' => 4,
            'image' => UploadedFile::fake()->image('gardan.jpg', 500, 500),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'oli-gardan-premium-1l')->firstOrFail();
        $this->assertSame(15, $product->stock_quantity);
        Storage::disk('public')->assertExists($product->image);

        // Soft delete
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted('products', ['product_id' => $product->product_id]);

        // Restore
        $this->actingAs($admin)->post(route('admin.products.restore', $product->product_id))
            ->assertRedirect(route('admin.products.index'));
        $this->assertNotSoftDeleted('products', ['product_id' => $product->product_id]);
    }

    public function test_customer_cannot_access_admin_master_data_routes(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->get(route('admin.brands.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.vehicle-models.index'))->assertForbidden();
    }
}
