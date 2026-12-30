<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Sale;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_company_profile_brands_and_featured_items(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Kardi Putra Motor');
        $response->assertSee('Servis Mobil Cepat');
        $response->assertSee('4.8');
        $response->assertSee('Toyota');
        $response->assertSee('Shell');
        $response->assertSee(route('login'), false);
    }

    public function test_public_catalog_filters_by_type_category_and_search_with_pagination(): void
    {
        $serviceCat = ProductCategory::factory()->service()->create(['name' => 'Perawatan Rutin', 'slug' => 'perawatan-rutin']);
        $goodsCat = ProductCategory::factory()->goods()->create(['name' => 'Oli & Pelumas', 'slug' => 'oli-pelumas']);

        for ($i = 1; $i <= 7; $i++) {
            Product::factory()->service()->create([
                'product_category_id' => $serviceCat->product_category_id,
                'name' => "Servis Berkala {$i}",
                'slug' => "servis-berkala-{$i}",
            ]);
        }

        Product::factory()->goods()->create([
            'product_category_id' => $goodsCat->product_category_id,
            'name' => 'Shell Helix HX7 4L',
            'slug' => 'shell-helix-hx7-4l',
            'stock_quantity' => 12,
        ]);

        // Filter SERVICE + pagination (6 per page, ascending order)
        $servicePage = $this->get(route('products.index', ['type' => 'SERVICE']));
        $servicePage->assertOk();
        $servicePage->assertSee('Servis Berkala 1');
        $servicePage->assertSee('Servis Berkala 6');
        $servicePage->assertDontSee('Servis Berkala 7');
        $servicePage->assertDontSee('Shell Helix HX7 4L');

        // Filter GOODS + search
        $goodsPage = $this->get(route('products.index', ['type' => 'GOODS', 'search' => 'Helix']));
        $goodsPage->assertOk();
        $goodsPage->assertSee('Shell Helix HX7 4L');
        $goodsPage->assertSee('Stok: 12 unit');
        $goodsPage->assertDontSee('Servis Berkala 1');

        // Legacy /layanan redirects cleanly to /produk
        $this->get('/layanan')->assertRedirect('/produk');
        $this->get('/layanan/shell-helix-hx7-4l')->assertRedirect(route('products.show', 'shell-helix-hx7-4l'));
    }

    public function test_product_detail_page_and_contact_page_load(): void
    {
        $this->seed();

        $detail = $this->get(route('products.show', 'ganti-oli-mesin'));
        $detail->assertOk();
        $detail->assertSee('Ganti Oli Mesin');
        $detail->assertSee('Estimasi Durasi');
        $detail->assertSee('Booking Servis Sekarang');
        $detail->assertSee('wa.me/');

        $kontak = $this->get(route('kontak'));
        $kontak->assertOk();
        $kontak->assertSee('Hubungi Kami');
        $kontak->assertSee('@'.config('bengkel.instagram'));
    }

    public function test_public_testimonials_respect_anonymous_privacy_toggle(): void
    {
        $sale = Sale::factory()->completed()->create();
        $sale->customer->update(['name' => 'PT Rahasia Nusantara']);

        Testimonial::factory()->create([
            'sale_id' => $sale->sale_id,
            'is_anonymous' => true,
            'rating' => 5,
            'comment' => 'Pelayanan bengkel sangat memuaskan dan transparan.',
        ]);

        $response = $this->get(route('testimoni.index'));
        $response->assertOk();
        $response->assertSee('Pelanggan Terverifikasi (Anonim)');
        $response->assertDontSee('PT Rahasia Nusantara');
    }

    public function test_storage_fallback_route_serves_uploaded_images_and_blocks_traversal(): void
    {
        Storage::fake('public');
        $storedPath = UploadedFile::fake()->image('oil.jpg', 300, 200)->store('products', 'public');
        $filename = basename($storedPath);

        $this->get("/storage/products/{$filename}")->assertOk();
        $this->get('/storage/products/missing.jpg')->assertNotFound();
        $this->get('/storage/products/..secret.jpg')->assertNotFound();
        $this->get('/storage/private/file.jpg')->assertForbidden();
    }

    public function test_all_seeded_brand_logo_files_exist_on_disk(): void
    {
        $this->seed();

        Brand::whereNotNull('logo')->get()->each(function (Brand $brand): void {
            $this->assertFileExists(public_path('images/logo-brand/'.$brand->logo));
        });
    }
}
