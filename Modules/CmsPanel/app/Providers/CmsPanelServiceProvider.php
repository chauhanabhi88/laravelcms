<?php

namespace Modules\CmsPanel\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Core\Http\Middleware\Authorization;
use Modules\Core\Http\Middleware\Localization;
use Modules\User\Http\Middleware\Backend;
use Modules\User\Http\Middleware\ProtectMasterAdmin;
use Nwidart\Modules\Facades\Module;

class CmsPanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'cmspanel');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/config.php' => config_path('modules/cmspanel.php'),
        ], 'config');

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'cmspanel');

        $this->registerModuleComponents();
    }

    /**
     * Make the classes in each enabled module's app/Livewire folder available as
     * "<module>::<component>", for example "contact::contacts-table".
     */
    protected function registerModuleComponents(): void
    {
        foreach (Module::allEnabled() as $module) {
            Livewire::addNamespace(
                $module->getLowerName(),
                classNamespace: 'Modules\\'.$module->getStudlyName().'\\Livewire',
            );
        }

        // Livewire re-runs the page's middleware on every component request, but
        // only the classes it knows. These are the ones on the classic admin routes.
        Livewire::addPersistentMiddleware([
            Backend::class,
            Authorization::class,
            Localization::class,
            ProtectMasterAdmin::class,
        ]);
    }
}
