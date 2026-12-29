<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Enums\StockLogChangeType;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockLog;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class SalesAndTestimonialSeeder extends Seeder
{
    /**
     * Seed realistic completed sales (with verified testimonials & burn-rate data),
     * active partner orders, and pending BCA payment verification queue.
     */
    public function run(): void
    {
        if (Sale::exists()) {
            return;
        }

        $admin = User::where('username', 'admin@kardiputramotor.com')->firstOrFail();
        $products = Product::all()->keyBy('slug');
        $vehicles = Vehicle::all()->keyBy('license_plate');
        $users = User::all()->keyBy('username');

        $completedScenarios = [
            [
                'customer' => 'mitra_logistik',
                'plate' => 'L 9921 CD',
                'days_ago' => 83,
                'mileage' => 42500,
                'items' => [
                    ['ganti-oli-mesin', 1],
                    ['shell-helix-hx7-10w40-4l', 1],
                    ['filter-oli-toyota-genuine', 1],
                ],
                'method' => PaymentMethod::NonCash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Armada L300 kami rutin servis di Kardi Putra Motor. Riwayat per plat nomor tercatat jelas sehingga memudahkan rekonsiliasi akuntan perusahaan.',
                ],
            ],
            [
                'customer' => 'mitra_logistik',
                'plate' => 'W 1104 EF',
                'days_ago' => 14,
                'mileage' => 61200,
                'items' => [
                    ['tune-up-injeksi', 1],
                    ['ganti-kampas-rem', 1],
                    ['kampas-rem-depan-oem-set', 1],
                ],
                'method' => PaymentMethod::NonCash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => true,
                    'comment' => 'Pengerjaan tune up dan rem cepat sekali, estimasi biaya transparan dari awal dan tidak ada biaya tersembunyi.',
                ],
            ],
            [
                'customer' => 'budi_santoso',
                'plate' => 'W 4412 KL',
                'days_ago' => 3,
                'mileage' => 35400,
                'items' => [
                    ['ganti-oli-mesin', 1],
                    ['shell-helix-hx7-10w40-4l', 1],
                    ['filter-oli-toyota-genuine', 2],
                ],
                'method' => PaymentMethod::Cash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Servis sangat cepat dan mekaniknya ramah! Ganti oli cuma 30 menit, langsung beres. Harga sesuai yang tertulis, pasti balik lagi ke Kardi Putra Motor.',
                ],
            ],
            [
                'customer' => 'dian_rahayu',
                'plate' => 'L 1528 MN',
                'days_ago' => 6,
                'mileage' => 48200,
                'items' => [
                    ['servis-ringan', 1],
                    ['filter-kabin-ac-denso', 1],
                    ['shell-helix-hx7-10w40-4l', 2],
                ],
                'method' => PaymentMethod::Cash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Paket servis ringannya lengkap banget, ganti filter kabin AC dan cek rem. Mobil jadi terasa dingin dan tarikannya enteng. Recommended bengkel mobil di Driyorejo!',
                ],
            ],
            [
                'customer' => 'rizky_pratama',
                'plate' => 'W 2022 RP',
                'days_ago' => 9,
                'mileage' => 28900,
                'items' => [
                    ['tune-up-injeksi', 1],
                    ['busi-ngk-iridium-ix-set-4', 1],
                ],
                'method' => PaymentMethod::NonCash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Mobil saya brebet dan ada check engine menyala. Di-scan pake alat diagnostik OBD langsung ketahuan sensornya kotor. Setelah tune up, tarikan balik halus seperti baru.',
                ],
            ],
            [
                'customer' => 'siti_nurhaliza',
                'plate' => 'L 3319 SN',
                'days_ago' => 11,
                'mileage' => 22100,
                'items' => [
                    ['servis-transmisi-otomatis', 1],
                    ['filter-oli-toyota-genuine', 3],
                ],
                'method' => PaymentMethod::NonCash,
                'testimonial' => [
                    'rating' => 4,
                    'is_anonymous' => false,
                    'comment' => 'Servis transmisi otomatis dan kuras oli matic di sini rapi. Hasilnya perpindahan gigi jadi jauh lebih halus. Pengerjaan teliti walau bengkel agak ramai.',
                ],
            ],
            [
                'customer' => 'agus_firmansyah',
                'plate' => 'W 7720 AF',
                'days_ago' => 15,
                'mileage' => 95000,
                'items' => [
                    ['servis-besar-overhaul', 1],
                    ['shell-helix-hx7-10w40-4l', 3],
                    ['filter-oli-toyota-genuine', 4],
                ],
                'method' => PaymentMethod::Cash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Servis besar yang komprehensif. Mobil saya yang sudah 5 tahun jadi segar lagi performanya. Mekanik menjelaskan kondisi setiap komponen dengan transparan sebelum diganti.',
                ],
            ],
            [
                'customer' => 'linda_kusuma',
                'plate' => 'L 6102 LK',
                'days_ago' => 18,
                'mileage' => 51300,
                'items' => [
                    ['ganti-kampas-rem', 1],
                    ['kampas-rem-depan-oem-set', 1],
                    ['filter-oli-toyota-genuine', 3],
                ],
                'method' => PaymentMethod::Cash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Rem mobil mulai bunyi gesekan dan kurang pakem. Ganti kampas rem depan di sini cepat hanya 45 menit. Cakram juga dibersihkan dan dicek ketebalannya sekalian.',
                ],
            ],
            [
                'customer' => 'hendra_wijaya',
                'plate' => 'W 5509 HW',
                'days_ago' => 21,
                'mileage' => 76400,
                'items' => [
                    ['ganti-aki', 1],
                    ['aki-mf-ns60-12v-45ah', 1],
                    ['shell-helix-hx7-10w40-4l', 2],
                ],
                'method' => PaymentMethod::Cash,
                'testimonial' => [
                    'rating' => 5,
                    'is_anonymous' => false,
                    'comment' => 'Mobil sempat susah distarter pagi hari karena aki sudah 3 tahun. Di Kardi Putra Motor dicek voltasenya, langsung diganti aki original bergaransi. Mantap pelayanannya!',
                ],
            ],
            [
                'customer' => 'fitri_handayani',
                'plate' => 'W 9034 FH',
                'days_ago' => 0,
                'mileage' => 31800,
                'items' => [
                    ['ganti-busi-cek-kelistrikan', 1],
                    ['filter-kabin-ac-denso', 1],
                    ['shell-helix-hx7-10w40-4l', 2],
                    ['filter-oli-toyota-genuine', 3],
                ],
                'method' => PaymentMethod::Cash,
                'testimonial' => [
                    'rating' => 4,
                    'is_anonymous' => false,
                    'comment' => 'AC mobil kurang dingin dan lampu kabin redup. Diperiksa ternyata freon berkurang dan filter AC penuh debu. Setelah di-service AC-nya dingin lagi. Harga ramah di kantong.',
                ],
            ],
        ];

        foreach ($completedScenarios as $scenario) {
            $customer = $users[$scenario['customer']];
            $vehicle = $vehicles[$scenario['plate']];
            $completedAt = now()->subDays($scenario['days_ago'])->setTime(14, 30);
            $startedAt = $completedAt->copy()->subHours(2);

            $total = 0;
            $minInterval = null;
            $resolvedItems = [];

            foreach ($scenario['items'] as [$slug, $qty]) {
                $product = $products[$slug];
                $unitPrice = $product->effectivePrice();
                $subtotal = $unitPrice * $qty;
                $total += $subtotal;

                if ($product->service_interval_days !== null) {
                    $minInterval = $minInterval === null
                        ? $product->service_interval_days
                        : min($minInterval, $product->service_interval_days);
                }

                $resolvedItems[] = [$product, $unitPrice, $qty, $subtotal];
            }

            $sale = Sale::create([
                'customer_id' => $customer->user_id,
                'cashier_id' => $admin->user_id,
                'vehicle_id' => $vehicle->vehicle_id,
                'status' => SaleStatus::Completed,
                'booking_date' => $startedAt->toDateString(),
                'complaint' => 'Perawatan berkala sesuai jadwal operasional.',
                'total_amount' => $total,
                'service_started_at' => $startedAt,
                'service_completed_at' => $completedAt,
                'service_mileage' => $scenario['mileage'],
                'next_service_estimate' => $minInterval ? $completedAt->copy()->addDays($minInterval)->toDateString() : null,
                'created_at' => $startedAt,
                'updated_at' => $completedAt,
            ]);

            foreach ($resolvedItems as [$product, $unitPrice, $qty, $subtotal]) {
                SaleItem::create([
                    'sale_id' => $sale->sale_id,
                    'product_id' => $product->product_id,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ]);

                if ($product->isGoods()) {
                    StockLog::create([
                        'product_id' => $product->product_id,
                        'user_id' => $admin->user_id,
                        'change_type' => StockLogChangeType::Sale,
                        'stock_before' => $product->stock_quantity + $qty,
                        'stock_after' => $product->stock_quantity,
                        'notes' => "Penjualan {$sale->orderCode()}",
                        'created_at' => $startedAt,
                    ]);
                }
            }

            Payment::create([
                'sale_id' => $sale->sale_id,
                'verified_by' => $admin->user_id,
                'type' => PaymentType::Settlement,
                'method' => $scenario['method'],
                'amount' => $total,
                'payment_proof' => null,
                'status' => PaymentStatus::Verified,
                'notes' => 'Pembayaran lunas',
                'verified_at' => $completedAt,
                'created_at' => $completedAt,
            ]);

            Testimonial::create([
                'sale_id' => $sale->sale_id,
                'is_anonymous' => $scenario['testimonial']['is_anonymous'],
                'comment' => $scenario['testimonial']['comment'],
                'rating' => $scenario['testimonial']['rating'],
                'created_at' => $completedAt->copy()->addHours(2),
            ]);
        }

        // Active IN_PROGRESS partner order with verified DEPOSIT (ready for settlement)
        $mitraLogistik = $users['mitra_logistik'];
        $innova = $vehicles['W 1842 AB'];
        $tuneUp = $products['tune-up-injeksi'];
        $shell = $products['shell-helix-hx7-10w40-4l'];
        $filter = $products['filter-oli-toyota-genuine'];
        $rem = $products['kampas-rem-depan-oem-set'];

        $activeTotal = $tuneUp->effectivePrice() + $shell->effectivePrice() + $filter->effectivePrice() + $rem->effectivePrice();
        $activeSale = Sale::create([
            'customer_id' => $mitraLogistik->user_id,
            'cashier_id' => $admin->user_id,
            'vehicle_id' => $innova->vehicle_id,
            'status' => SaleStatus::InProgress,
            'booking_date' => now()->toDateString(),
            'complaint' => 'Servis berkala 40.000 km + cek bunyi rem depan.',
            'total_amount' => $activeTotal,
            'service_started_at' => now()->subHour(),
            'service_mileage' => 40850,
        ]);

        foreach ([$tuneUp, $shell, $filter, $rem] as $prod) {
            SaleItem::create([
                'sale_id' => $activeSale->sale_id,
                'product_id' => $prod->product_id,
                'unit_price' => $prod->effectivePrice(),
                'quantity' => 1,
                'subtotal' => $prod->effectivePrice(),
            ]);
        }

        Payment::create([
            'sale_id' => $activeSale->sale_id,
            'verified_by' => $admin->user_id,
            'type' => PaymentType::Deposit,
            'method' => PaymentMethod::NonCash,
            'amount' => 500000,
            'payment_proof' => null,
            'status' => PaymentStatus::Verified,
            'notes' => 'Transfer BCA deposit verified',
            'verified_at' => now()->subHours(2),
            'created_at' => now()->subHours(3),
        ]);

        // Pending BOOKING from CV Karya Mandiri awaiting Admin BCA payment verification
        $mitraKarya = $users['mitra_karya'];
        $l300Karya = $vehicles['L 8821 XY'];
        $servisRingan = $products['servis-ringan'];
        $bookingTotal = $servisRingan->effectivePrice() + $shell->effectivePrice();

        $pendingBooking = Sale::create([
            'customer_id' => $mitraKarya->user_id,
            'cashier_id' => null,
            'vehicle_id' => $l300Karya->vehicle_id,
            'status' => SaleStatus::Booking,
            'booking_date' => now()->addDay()->toDateString(),
            'complaint' => 'Ganti oli dan pengecekan kopling sebelum pengiriman luar kota.',
            'total_amount' => $bookingTotal,
        ]);

        foreach ([$servisRingan, $shell] as $prod) {
            SaleItem::create([
                'sale_id' => $pendingBooking->sale_id,
                'product_id' => $prod->product_id,
                'unit_price' => $prod->effectivePrice(),
                'quantity' => 1,
                'subtotal' => $prod->effectivePrice(),
            ]);
        }

        Payment::create([
            'sale_id' => $pendingBooking->sale_id,
            'verified_by' => null,
            'type' => PaymentType::Deposit,
            'method' => PaymentMethod::NonCash,
            'amount' => 300000,
            'payment_proof' => null,
            'status' => PaymentStatus::Pending,
            'notes' => 'Transfer BCA m-Banking deposit booking',
            'created_at' => now()->subMinutes(25),
        ]);
    }
}
