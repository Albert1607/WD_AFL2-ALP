<?php

use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProductCategoryController as AdminProductCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\PurchaseController as AdminPurchaseController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SaleController as AdminSaleController;
use App\Http\Controllers\Admin\StockLogController as AdminStockLogController;
use App\Http\Controllers\Admin\SupplierController as AdminSupplierController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VehicleController as AdminVehicleController;
use App\Http\Controllers\Admin\VehicleModelController as AdminVehicleModelController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\Portal\BookingController as PortalBookingController;
use App\Http\Controllers\Portal\OrderController as PortalOrderController;
use App\Http\Controllers\Portal\PaymentController as PortalPaymentController;
use App\Http\Controllers\Portal\ProfileController as PortalProfileController;
use App\Http\Controllers\Portal\TestimonialController as PortalTestimonialController;
use App\Http\Controllers\Portal\VehicleController as PortalVehicleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TestimoniController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\CustomerOnly;
use Illuminate\Support\Facades\Route;

// ─── Public Company Profile & Unified Catalog (W-01, W-02) ──────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('products.show');

// Backward-compatible redirects from AFL2 /layanan URLs
Route::redirect('/layanan', '/produk', 301)->name('layanan.index');
Route::get('/layanan/{slug}', fn (string $slug) => redirect()->route('products.show', $slug, 301))->name('layanan.show');

// Fallback storage serving route for shared hosting without storage symlink
Route::get('/storage/{folder}/{filename}', [ProductController::class, 'serveStorageImage'])
    ->whereIn('folder', ['products', 'brands', 'layanan'])
    ->name('storage.image');

Route::get('/testimoni', [TestimoniController::class, 'index'])->name('testimoni.index');
Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');

// ─── Authentication & Google OAuth (W-03) ───────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:login')
        ->name('register.store');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ─── Private Policy-Protected Payment Proof Streaming (W-08, W-09) ──────────
Route::get('/payments/{payment}/proof', [PaymentProofController::class, 'show'])
    ->middleware('auth')
    ->name('payments.proof');

// ─── Customer & Mitra Portal (W-05, W-06, W-08, W-10, W-11, W-15) ──────────
Route::middleware(['auth', CustomerOnly::class])->group(function () {
    Route::get('/mitra/dashboard', [PortalOrderController::class, 'mitraDashboard'])->name('portal.mitra.dashboard');
});

Route::prefix('portal')
    ->name('portal.')
    ->middleware(['auth', CustomerOnly::class])
    ->group(function () {
        Route::get('/dashboard', [PortalOrderController::class, 'clientDashboard'])->name('client.dashboard');
        Route::get('/orders', [PortalOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{sale}', [PortalOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{sale}/payments', [PortalPaymentController::class, 'store'])->name('orders.payments.store');

        Route::get('/bookings/create', [PortalBookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [PortalBookingController::class, 'store'])->name('bookings.store');

        Route::get('/vehicles', [PortalVehicleController::class, 'index'])->name('vehicles.index');
        Route::post('/vehicles', [PortalVehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [PortalVehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [PortalVehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [PortalVehicleController::class, 'destroy'])->name('vehicles.destroy');
        Route::get('/vehicles/{vehicle}/history', [PortalVehicleController::class, 'history'])->name('vehicles.history');

        Route::get('/orders/{sale}/testimonial', [PortalTestimonialController::class, 'create'])->name('testimonials.create');
        Route::post('/orders/{sale}/testimonial', [PortalTestimonialController::class, 'store'])->name('testimonials.store');

        Route::get('/profile', [PortalProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [PortalProfileController::class, 'update'])->name('profile.update');
    });

// ─── Admin Management System (W-04, W-05, W-07, W-09–W-16) ──────────────────
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', AdminOnly::class])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Master Data: Brands, Vehicle Models, Categories, Products (W-04)
        Route::get('/brands', [AdminBrandController::class, 'index'])->name('brands.index');
        Route::post('/brands', [AdminBrandController::class, 'store'])->name('brands.store');
        Route::get('/brands/{brand}/edit', [AdminBrandController::class, 'edit'])->name('brands.edit');
        Route::put('/brands/{brand}', [AdminBrandController::class, 'update'])->name('brands.update');
        Route::delete('/brands/{brand}', [AdminBrandController::class, 'destroy'])->name('brands.destroy');

        Route::get('/vehicle-models', [AdminVehicleModelController::class, 'index'])->name('vehicle-models.index');
        Route::post('/vehicle-models', [AdminVehicleModelController::class, 'store'])->name('vehicle-models.store');
        Route::get('/vehicle-models/{vehicleModel}/edit', [AdminVehicleModelController::class, 'edit'])->name('vehicle-models.edit');
        Route::put('/vehicle-models/{vehicleModel}', [AdminVehicleModelController::class, 'update'])->name('vehicle-models.update');
        Route::delete('/vehicle-models/{vehicleModel}', [AdminVehicleModelController::class, 'destroy'])->name('vehicle-models.destroy');

        Route::get('/categories', [AdminProductCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminProductCategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [AdminProductCategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/categories/{category}', [AdminProductCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminProductCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
        Route::post('/products/{productId}/restore', [AdminProductController::class, 'restore'])->name('products.restore');

        // Users & Fleet Vehicles + History (W-05, W-10)
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{userId}/restore', [AdminUserController::class, 'restore'])->name('users.restore');

        Route::get('/vehicles', [AdminVehicleController::class, 'index'])->name('vehicles.index');
        Route::post('/vehicles', [AdminVehicleController::class, 'store'])->name('vehicles.store');
        Route::get('/vehicles/{vehicle}/edit', [AdminVehicleController::class, 'edit'])->name('vehicles.edit');
        Route::put('/vehicles/{vehicle}', [AdminVehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('/vehicles/{vehicle}', [AdminVehicleController::class, 'destroy'])->name('vehicles.destroy');
        Route::post('/vehicles/{vehicleId}/restore', [AdminVehicleController::class, 'restore'])->name('vehicles.restore');
        Route::get('/vehicles/{vehicleId}/history', [AdminVehicleController::class, 'history'])->name('vehicles.history');

        // POS Sales & Status Workflow (W-07)
        Route::get('/sales', [AdminSaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/create', [AdminSaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [AdminSaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}', [AdminSaleController::class, 'show'])->name('sales.show');
        Route::patch('/sales/{sale}/status', [AdminSaleController::class, 'updateStatus'])->name('sales.status.update');
        Route::post('/sales/{sale}/items', [AdminSaleController::class, 'addItems'])->name('sales.items.store');
        Route::post('/sales/{sale}/payments', [AdminSaleController::class, 'storePayment'])->name('sales.payments.store');

        // Payment Verification Queue (W-09)
        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');

        // Suppliers, Supplier Products & Purchase Orders (W-12)
        Route::get('/suppliers', [AdminSupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [AdminSupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [AdminSupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [AdminSupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/suppliers/{supplier}', [AdminSupplierController::class, 'destroy'])->name('suppliers.destroy');
        Route::post('/suppliers/{supplierId}/restore', [AdminSupplierController::class, 'restore'])->name('suppliers.restore');
        Route::post('/suppliers/{supplier}/products', [AdminSupplierController::class, 'storeProduct'])->name('suppliers.products.store');
        Route::delete('/suppliers/{supplier}/products/{supplierProduct}', [AdminSupplierController::class, 'destroyProduct'])->name('suppliers.products.destroy');

        Route::get('/purchases', [AdminPurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [AdminPurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [AdminPurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [AdminPurchaseController::class, 'show'])->name('purchases.show');
        Route::put('/purchases/{purchase}', [AdminPurchaseController::class, 'update'])->name('purchases.update');

        // Stock Logs & Manual Opname (W-13)
        Route::get('/stock-logs', [AdminStockLogController::class, 'index'])->name('stock-logs.index');
        Route::post('/stock-logs/adjust', [AdminStockLogController::class, 'storeAdjustment'])->name('stock-logs.adjust');

        // Testimonials Moderation (W-15)
        Route::get('/testimonials', [AdminTestimonialController::class, 'index'])->name('testimonials.index');
        Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy'])->name('testimonials.destroy');

        // Sales Reports & Excel Export (W-16)
        Route::get('/reports/sales', [AdminReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/sales/export', [AdminReportController::class, 'exportSales'])->name('reports.sales.export');
    });
