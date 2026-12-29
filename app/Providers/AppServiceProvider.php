<?php

namespace App\Providers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Policies\PaymentPolicy;
use App\Policies\SalePolicy;
use App\Policies\VehiclePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Sale::class, SalePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(Str::lower($request->string('username')->toString())).'|'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });

        View::composer('layouts.admin', function (\Illuminate\View\View $view): void {
            $pendingCount = 0;

            if (Schema::hasTable('payments')) {
                $pendingCount = Payment::where('status', PaymentStatus::Pending)->count();
            }

            $view->with('pendingPaymentsCount', $pendingCount);
        });
    }
}
