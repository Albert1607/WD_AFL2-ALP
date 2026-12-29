<?php

namespace Database\Seeders;

use App\Enums\ProductCategoryType;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Seed product categories (SERVICE & GOODS) and unified services + sparepart products.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Perawatan Rutin',
                'slug' => 'perawatan-rutin',
                'description' => 'Layanan perawatan berkala untuk menjaga performa mobil tetap prima. Meliputi ganti oli, tune up, dan pengecekan rutin agar mobil selalu dalam kondisi terbaik.',
                'type' => ProductCategoryType::Service,
            ],
            [
                'name' => 'Mesin & Injeksi',
                'slug' => 'mesin-injeksi',
                'description' => 'Servis mendalam untuk sistem mesin dan injeksi bahan bakar. Dari tune up injeksi hingga perawatan transmisi untuk performa dan efisiensi bahan bakar yang optimal.',
                'type' => ProductCategoryType::Service,
            ],
            [
                'name' => 'Kaki-kaki & Rem',
                'slug' => 'kaki-kaki-rem',
                'description' => 'Perawatan sistem suspensi, spooring balancing, pengereman, dan roda mobil. Pastikan kenyamanan berkendara dan keselamatan Anda di jalan.',
                'type' => ProductCategoryType::Service,
            ],
            [
                'name' => 'Kelistrikan & Aki',
                'slug' => 'kelistrikan-aki',
                'description' => 'Diagnosis dan perbaikan sistem kelistrikan mobil, penggantian aki, busi, dan komponen kelistrikan lainnya agar mobil tidak mogok di jalan.',
                'type' => ProductCategoryType::Service,
            ],
            [
                'name' => 'Oli & Pelumas',
                'slug' => 'oli-pelumas',
                'description' => 'Oli mesin dan pelumas kendaraan original dari distributor resmi untuk menjaga keawetan mesin.',
                'type' => ProductCategoryType::Goods,
            ],
            [
                'name' => 'Filter & Suku Cadang',
                'slug' => 'filter-suku-cadang',
                'description' => 'Suku cadang dan filter genuine (filter oli, filter kabin, kampas rem, busi) siap pasang di bengkel.',
                'type' => ProductCategoryType::Goods,
            ],
            [
                'name' => 'Aki & Kelistrikan Mobil',
                'slug' => 'aki-kelistrikan-mobil',
                'description' => 'Aki kendaraan dan komponen pengapian bergaransi resmi siap pasang.',
                'type' => ProductCategoryType::Goods,
            ],
        ];

        $catMap = [];
        foreach ($categories as $category) {
            $catMap[$category['slug']] = ProductCategory::updateOrCreate(
                ['slug' => $category['slug']],
                $category,
            );
        }

        $brands = Brand::pluck('brand_id', 'name');

        $services = [
            [
                'category' => 'perawatan-rutin',
                'name' => 'Ganti Oli Mesin (Oil Service)',
                'slug' => 'ganti-oli-mesin',
                'description' => 'Penggantian oli mesin mobil menggunakan oli berkualitas tinggi (Shell Helix, Castrol GTX, Mobil 1) sesuai spesifikasi pabrikan. Termasuk pengecekan level oli, filter oli, dan kondisi mesin secara umum.',
                'service_starting_price' => 150000,
                'service_estimated_duration' => '30–45 menit',
                'service_interval_days' => 90,
                'image' => 'layanan-ganti-oli.jpg',
            ],
            [
                'category' => 'perawatan-rutin',
                'name' => 'Servis Ringan & Filter Kabin',
                'slug' => 'servis-ringan',
                'description' => 'Paket servis rutin mencakup ganti oli, pembersihan/penggantian filter udara & filter kabin AC, pengecekan rem, tekanan ban, air radiator, serta pembersihan throttle body.',
                'service_starting_price' => 250000,
                'service_estimated_duration' => '60–90 menit',
                'service_interval_days' => 120,
                'image' => 'layanan-servis-ringan.jpg',
            ],
            [
                'category' => 'perawatan-rutin',
                'name' => 'Servis Besar (Overhaul)',
                'slug' => 'servis-besar-overhaul',
                'description' => 'Paket servis menyeluruh meliputi bongkar mesin ringan, pembersihan ruang bakar (decarbonizing), penggantian paking kepala silinder, setel celah klep, filter oli, busi, dan kalibrasi sistem.',
                'service_starting_price' => 800000,
                'service_estimated_duration' => '4–8 jam',
                'service_interval_days' => 365,
                'image' => 'layanan-servis-besar.jpg',
            ],
            [
                'category' => 'mesin-injeksi',
                'name' => 'Vehicle Engine Diagnostic & Tune Up',
                'slug' => 'tune-up-injeksi',
                'description' => 'Diagnosis mendalam sistem mesin menggunakan scanner diagnostik digital OBD-II. Menemukan kode error DTC, membersihkan injektor, throttle body, intake manifold, serta kalibrasi ECU.',
                'service_starting_price' => 350000,
                'service_estimated_duration' => '90–120 menit',
                'service_interval_days' => 180,
                'image' => 'layanan-tune-up-injeksi.jpg',
            ],
            [
                'category' => 'mesin-injeksi',
                'name' => 'Servis Transmisi Otomatis',
                'slug' => 'servis-transmisi-otomatis',
                'description' => 'Perawatan sistem transmisi otomatis (AT) dan CVT mobil meliputi penggantian / flushing oli transmisi, pengecekan torque converter, valve body, dan sensor transmisi.',
                'service_starting_price' => 500000,
                'service_estimated_duration' => '2–3 jam',
                'service_interval_days' => 365,
                'image' => 'layanan-servis-transmisi.jpg',
            ],
            [
                'category' => 'kaki-kaki-rem',
                'name' => 'Ganti Kampas Rem (Brakes)',
                'slug' => 'ganti-kampas-rem',
                'description' => 'Penggantian kampas rem (brake pads) depan dan/atau belakang original sesuai tipe mobil disertai pembersihan kaliper, cek piringan cakram, dan bleeding minyak rem.',
                'service_starting_price' => 180000,
                'service_estimated_duration' => '45–60 menit',
                'service_interval_days' => 180,
                'image' => 'layanan-kampas-rem.jpg',
            ],
            [
                'category' => 'kaki-kaki-rem',
                'name' => 'Servis Rem Cakram & Kaliper',
                'slug' => 'servis-rem-cakram',
                'description' => 'Perawatan menyeluruh sistem rem cakram meliputi pembersihan dan pelumasan pin kaliper, penggantian seal piston, pengurasan minyak rem DOT4, serta tes daya pengereman.',
                'service_starting_price' => 300000,
                'service_estimated_duration' => '60–90 menit',
                'service_interval_days' => 180,
                'image' => 'layanan-rem-cakram.jpg',
            ],
            [
                'category' => 'kaki-kaki-rem',
                'name' => 'Spooring & Balancing Roda',
                'slug' => 'spooring-balancing',
                'description' => 'Penyetelan sudut keselarasan roda (camber, caster, toe) menggunakan 3D wheel alignment presisi tinggi serta balancing 4 roda untuk kestabilan setir.',
                'service_starting_price' => 250000,
                'service_estimated_duration' => '60–90 menit',
                'service_interval_days' => 180,
                'image' => 'layanan-spooring.jpg',
            ],
            [
                'category' => 'kaki-kaki-rem',
                'name' => 'Ganti Ban Mobil',
                'slug' => 'ganti-ban',
                'description' => 'Penggantian ban mobil baru dari merk ternama dengan tyre changer hidrolik aman untuk velg, pentil tubeless baru, dan pengisian nitrogen.',
                'service_starting_price' => 350000,
                'service_estimated_duration' => '45–60 menit',
                'service_interval_days' => 365,
                'image' => 'layanan-ganti-ban.jpg',
            ],
            [
                'category' => 'kaki-kaki-rem',
                'name' => 'Servis Suspensi & Kaki-kaki',
                'slug' => 'servis-suspensi-kaki-kaki',
                'description' => 'Perbaikan dan rekondisi suspensi: shock absorber, link stabilizer, tie rod, rack end, ball joint, dan bushing arm untuk mengembalikan kestabilan berkendara.',
                'service_starting_price' => 400000,
                'service_estimated_duration' => '2–4 jam',
                'service_interval_days' => 365,
                'image' => 'layanan-suspensi.jpg',
            ],
            [
                'category' => 'kelistrikan-aki',
                'name' => 'Ganti Aki Mobil (Battery Care)',
                'slug' => 'ganti-aki',
                'description' => 'Penggantian aki mobil bergaransi resmi tipe basah maupun Maintenance Free lengkap dengan uji voltase alternator, tes CCA, dan pembersihan klem aki.',
                'service_starting_price' => 400000,
                'service_estimated_duration' => '30–45 menit',
                'service_interval_days' => 365,
                'image' => 'layanan-ganti-aki.jpg',
            ],
            [
                'category' => 'kelistrikan-aki',
                'name' => 'Servis AC Mobil & Kelistrikan (Air Conditioning & Electrical)',
                'slug' => 'ganti-busi-cek-kelistrikan',
                'description' => 'Perawatan komprehensif sistem AC mobil dan kelistrikan meliputi pengisian freon R134a, pembersihan blower & evaporator, penggantian busi iridium, dan pengecekan alternator.',
                'service_starting_price' => 250000,
                'service_estimated_duration' => '60–90 menit',
                'service_interval_days' => 180,
                'image' => 'layanan-busi-listrik.jpg',
            ],
        ];

        foreach ($services as $item) {
            Product::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'product_category_id' => $catMap[$item['category']]->product_category_id,
                    'brand_id' => null,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'image' => $item['image'],
                    'service_starting_price' => $item['service_starting_price'],
                    'service_estimated_duration' => $item['service_estimated_duration'],
                    'service_interval_days' => $item['service_interval_days'],
                    'stock_quantity' => 0,
                    'min_stock' => 0,
                    'selling_price' => null,
                    'deleted_at' => null,
                ],
            );
        }

        $goods = [
            [
                'category' => 'oli-pelumas',
                'brand' => 'Shell',
                'name' => 'Shell Helix HX7 10W-40 (4L)',
                'slug' => 'shell-helix-hx7-10w40-4l',
                'description' => 'Oli mesin synthetic technology original distributor resmi untuk perlindungan keausan optimal mesin bensin maupun diesel ringan.',
                'selling_price' => 365000,
                'stock_quantity' => 5,
                'min_stock' => 6,
                'image' => 'layanan-ganti-oli.jpg',
            ],
            [
                'category' => 'oli-pelumas',
                'brand' => 'Castrol',
                'name' => 'Castrol Magnatec 10W-40 (4L)',
                'slug' => 'castrol-magnatec-10w40-4l',
                'description' => 'Pelumas mesin dengan molekul pintar yang menempel pada komponen mesin sejak pertama kali dinyalakan.',
                'selling_price' => 385000,
                'stock_quantity' => 18,
                'min_stock' => 6,
                'image' => 'layanan-ganti-oli.jpg',
            ],
            [
                'category' => 'oli-pelumas',
                'brand' => 'Mobil 1',
                'name' => 'Mobil 1 Full Synthetic 5W-30 (4L)',
                'slug' => 'mobil-1-full-synthetic-5w30-4l',
                'description' => 'Oli full synthetic premium untuk mobil modern dengan efisiensi bahan bakar dan stabilitas suhu ekstrem.',
                'selling_price' => 620000,
                'stock_quantity' => 12,
                'min_stock' => 4,
                'image' => 'layanan-ganti-oli.jpg',
            ],
            [
                'category' => 'filter-suku-cadang',
                'brand' => 'Toyota',
                'name' => 'Filter Oli Toyota Genuine',
                'slug' => 'filter-oli-toyota-genuine',
                'description' => 'Filter oli original Toyota untuk Avanza, Innova, Rush, dan armada operasional Toyota lainnya.',
                'selling_price' => 65000,
                'stock_quantity' => 3,
                'min_stock' => 8,
                'image' => 'layanan-servis-ringan.jpg',
            ],
            [
                'category' => 'filter-suku-cadang',
                'brand' => 'Denso',
                'name' => 'Filter Kabin AC Denso Original',
                'slug' => 'filter-kabin-ac-denso',
                'description' => 'Filter kabin AC Denso menyaring debu halus dan menjaga hembusan AC tetap bersih dan dingin.',
                'selling_price' => 95000,
                'stock_quantity' => 14,
                'min_stock' => 5,
                'image' => 'layanan-busi-listrik.jpg',
            ],
            [
                'category' => 'filter-suku-cadang',
                'brand' => 'Toyota',
                'name' => 'Kampas Rem Depan OEM Set',
                'slug' => 'kampas-rem-depan-oem-set',
                'description' => 'Satu set brake pads depan kualitas OEM non-asbes, pakem, dan minim debu.',
                'selling_price' => 320000,
                'stock_quantity' => 7,
                'min_stock' => 4,
                'image' => 'layanan-kampas-rem.jpg',
            ],
            [
                'category' => 'aki-kelistrikan-mobil',
                'brand' => 'NGK',
                'name' => 'Busi NGK Iridium IX (Set 4 Pcs)',
                'slug' => 'busi-ngk-iridium-ix-set-4',
                'description' => 'Paket 4 busi NGK Iridium IX original untuk pengapian lebih responsif dan pembakaran sempurna.',
                'selling_price' => 340000,
                'stock_quantity' => 9,
                'min_stock' => 5,
                'image' => 'layanan-tune-up-injeksi.jpg',
            ],
            [
                'category' => 'aki-kelistrikan-mobil',
                'brand' => 'Denso',
                'name' => 'Aki Maintenance Free NS60 12V 45Ah',
                'slug' => 'aki-mf-ns60-12v-45ah',
                'description' => 'Aki kering bebas perawatan (Maintenance Free) bergaransi resmi siap pasang di tempat.',
                'selling_price' => 920000,
                'stock_quantity' => 4,
                'min_stock' => 4,
                'image' => 'layanan-ganti-aki.jpg',
            ],
        ];

        foreach ($goods as $item) {
            Product::withTrashed()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'product_category_id' => $catMap[$item['category']]->product_category_id,
                    'brand_id' => $brands[$item['brand']] ?? null,
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'image' => $item['image'],
                    'service_starting_price' => null,
                    'service_estimated_duration' => null,
                    'service_interval_days' => null,
                    'stock_quantity' => $item['stock_quantity'],
                    'min_stock' => $item['min_stock'],
                    'selling_price' => $item['selling_price'],
                    'deleted_at' => null,
                ],
            );
        }
    }
}
