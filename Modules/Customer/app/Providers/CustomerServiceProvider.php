<?php

namespace Modules\Customer\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Customer\Models\Customer;
use Modules\Customer\Models\CustomerGroup;
use Modules\Customer\Models\CustomerLoginLog;
use Modules\Customer\Repositories\Cache\CacheCustomerDecorator;
use Modules\Customer\Repositories\Cache\CacheCustomerGroupDecorator;
use Modules\Customer\Repositories\Cache\CacheCustomerLoginLogDecorator;
use Modules\Customer\Repositories\Cache\CacheCustomerOnlineOfflineLogDecorator;
use Modules\Customer\Repositories\Cache\CacheDeletedCustomerDecorator;
use Modules\Customer\Repositories\Eloquent\EloquentCustomerGroupRepository;
use Modules\Customer\Repositories\Eloquent\EloquentCustomerLoginLogRepository;
use Modules\Customer\Repositories\Eloquent\EloquentCustomerOnlineOfflineLogRepository;
use Modules\Customer\Repositories\Eloquent\EloquentCustomerRepository;
use Modules\Customer\Repositories\Eloquent\EloquentDeletedCustomerRepository;

class CustomerServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = false;

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->registerBindings();
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }

    private function registerBindings()
    {
        $this->app->bind(
            'Modules\Customer\Repositories\CustomerRepository',
            function () {
                $repository = new EloquentCustomerRepository(new Customer);

                if (! getModule('customer', 'cache')) {
                    return $repository;
                }

                return new CacheCustomerDecorator($repository);
            }
        );
        $this->app->bind(
            'Modules\Customer\Repositories\DeletedCustomerRepository',
            function () {
                $repository = new EloquentDeletedCustomerRepository(new Customer);

                if (! getModule('customer', 'cache')) {
                    return $repository;
                }

                return new CacheDeletedCustomerDecorator($repository);
            }
        );

        $this->app->bind(
            'Modules\Customer\Repositories\CustomerGroupRepository',
            function () {
                $repository = new EloquentCustomerGroupRepository(new CustomerGroup);

                if (! getModule('customer', 'cache')) {
                    return $repository;
                }

                return new CacheCustomerGroupDecorator($repository);
            }
        );
        $this->app->bind(
            'Modules\Customer\Repositories\CustomerOnlineOfflineLogRepository',
            function () {
                $repository = new EloquentCustomerOnlineOfflineLogRepository(new Customer);

                if (! getModule('customer', 'cache')) {
                    return $repository;
                }

                return new CacheCustomerOnlineOfflineLogDecorator($repository);
            }
        );

        $this->app->bind(
            'Modules\Customer\Repositories\CustomerLoginLogRepository',
            function () {
                $repository = new EloquentCustomerLoginLogRepository(new CustomerLoginLog);

                if (! getModule('customer', 'cache')) {
                    return $repository;
                }

                return new CacheCustomerLoginLogDecorator($repository);
            }
        );
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../../config/config.php' => config_path('modules/customer.php'),
        ], 'config');
        $this->mergeConfigFrom(
            __DIR__.'/../../config/config.php', 'customer'
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/customer');

        $sourcePath = __DIR__.'/../../resources/views';

        $this->publishes([
            $sourcePath => $viewPath,
        ], 'views');

        $this->loadViewsFrom(array_map(function ($path) {
            return $path;
        }, [$sourcePath]), 'customer');
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $langPath = resource_path('lang/modules/customer');

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'customer');
        } else {
            $this->loadTranslationsFrom(__DIR__.'/../../resources/lang', 'customer');
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }
}
