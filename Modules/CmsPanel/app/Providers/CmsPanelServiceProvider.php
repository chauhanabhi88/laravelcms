<?php

namespace Modules\CmsPanel\Providers;

use Illuminate\Support\ServiceProvider;

class CmsPanelServiceProvider extends ServiceProvider
{
    /**
     * Merged here rather than in boot(), as the other modules do, because
     * Filament builds the panel while it boots, which is before any module boots.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/config.php', 'cmspanel');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/config.php' => config_path('modules/cmspanel.php'),
        ], 'config');

        $langPath = resource_path('lang/modules/cmspanel');

        $this->loadTranslationsFrom(is_dir($langPath) ? $langPath : __DIR__.'/../../resources/lang', 'cmspanel');
    }
}
