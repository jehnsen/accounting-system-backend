<?php

namespace App\Providers;

use App\Models\Bill;
use App\Models\Invoice;
use App\Observers\BillObserver;
use App\Observers\InvoiceObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register model observers
        Invoice::observe(InvoiceObserver::class);
        Bill::observe(BillObserver::class);
    }
}
