<?php

namespace App\Providers;

use App\Models\Vendor;
use App\Services\AI\VisionPreprocessorService;
use App\Services\AI\AudioPreprocessorService;
use App\Services\AI\DocumentPreprocessorService;
use App\Services\AI\ModelSelectorService;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Load php-gettext legacy functions (needed for translations)
        if (file_exists(app_path('Libraries/php-gettext/gettext.inc'))) {
            require_once app_path('Libraries/php-gettext/gettext.inc');
        }

        // Load app-helpers first (functions.php is loaded via composer autoload)
        if (file_exists(app_path('Helpers/app-helpers.php'))) {
            require_once app_path('Helpers/app-helpers.php');
        }
        // Load functions.php which defines helpers needed by app-helpers
        if (file_exists(app_path('Helpers/functions.php'))) {
            require_once app_path('Helpers/functions.php');
        }

        // Register AI Preprocessor Services
        $this->app->singleton(ModelSelectorService::class, function ($app) {
            return new ModelSelectorService();
        });

        $this->app->singleton(VisionPreprocessorService::class, function ($app) {
            return new VisionPreprocessorService($app->make(ModelSelectorService::class));
        });

        $this->app->singleton(AudioPreprocessorService::class, function ($app) {
            return new AudioPreprocessorService($app->make(ModelSelectorService::class));
        });

        $this->app->singleton(DocumentPreprocessorService::class, function ($app) {
            return new DocumentPreprocessorService($app->make(ModelSelectorService::class));
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Only force HTTPS scheme in web context (not CLI)
        if ($this->app->runningInConsole() === false && config('__misc.force_https', false)) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Load stub files for essential helpers
        $this->app->booted(function () {
            if (file_exists(app_path('Helpers/YesFileStorageStub.php'))) {
                require_once app_path('Helpers/YesFileStorageStub.php');
            }
            if (file_exists(app_path('Helpers/SecurityStubs.php'))) {
                require_once app_path('Helpers/SecurityStubs.php');
            }
        });

        // Configure Cashier with migrated Vendor model
        Cashier::useCustomerModel(Vendor::class);

        // Run getAppSettings checks after helpers are loaded
        // TEMPORALMENTE COMENTADO PARA PERMITIR MIGRACIÓN
        // $this->app->booted(function () {
        //     if (function_exists('getAppSettings')) {
        //         if (getAppSettings('enable_stripe') and getAppSettings('stripe_enable_calculate_taxes')) {
        //             \Laravel\Cashier\Cashier::calculateTaxes();
        //         }
        //     }
        // });
    }
}
