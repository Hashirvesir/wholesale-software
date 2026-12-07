<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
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
        // Auto-invalidate offline master data cache when core inventory/ledger models change
        $invalidateOfflineCache = function () {
            Cache::forget('offline_master_data_payload');
        };
        foreach ([
            \App\Models\Product::class,
            \App\Models\Stock::class,
            \App\Models\Party::class,
            \App\Models\Sale::class,
            \App\Models\Purchase::class,
            \App\Models\Payment::class,
            \App\Models\Warehouse::class,
            \App\Models\ChartOfAccount::class,
            \App\Models\Setting::class,
        ] as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::saved($invalidateOfflineCache);
                $modelClass::deleted($invalidateOfflineCache);
            }
        }

        $defaultSettings = (object) [
            'company_name' => 'Wholesaler Software',
            'currency_symbol' => 'Rs.',
            'timezone' => 'Asia/Karachi',
            'invoice_prefix' => 'INV-',
            'low_stock_threshold' => 10,
            'show_sale_time' => false,
        ];

        // Share settings with all views without crashing during pre-setup CLI commands (e.g. package:discover)
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $settings = \App\Models\Setting::first() ?: $defaultSettings;
                view()->share('settings', $settings);

                if (isset($settings->timezone)) {
                    config(['app.timezone' => $settings->timezone]);
                    date_default_timezone_set($settings->timezone);
                }
            }
        } catch (\Throwable $e) {
            view()->share('settings', $defaultSettings);
        }
    }
}
