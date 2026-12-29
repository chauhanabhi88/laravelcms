<?php

namespace Modules\CmsPanel\Providers;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Nwidart\Modules\Facades\Module;

class CmsPanelProvider extends PanelProvider
{
    /**
     * The panel has no login page of its own: it shares the "web" guard, and
     * guests are sent to backend_login by the handler in bootstrap/app.php.
     */
    public function panel(Panel $panel): Panel
    {
        $panel
            ->default()
            ->id('cms')
            ->path(config('cmspanel.path'))
            ->authGuard('web')
            ->pages([Dashboard::class])
            ->widgets([AccountWidget::class])
            ->navigationItems([
                NavigationItem::make('classic-admin')
                    ->label(fn (): string => trans('cmspanel::cmspanel.labels.classic_admin'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->url(fn (): string => route('admin.dashboard.index', updateUrlParams()))
                    ->sort(100),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);

        return $this->discoverModules($panel);
    }

    /**
     * Register whatever each enabled module keeps in app/Filament.
     */
    protected function discoverModules(Panel $panel): Panel
    {
        foreach (Module::allEnabled() as $module) {
            $path = $module->getPath().'/app/Filament';
            $namespace = 'Modules\\'.$module->getStudlyName().'\\Filament';

            $panel
                ->discoverResources(in: $path.'/Resources', for: $namespace.'\\Resources')
                ->discoverPages(in: $path.'/Pages', for: $namespace.'\\Pages')
                ->discoverWidgets(in: $path.'/Widgets', for: $namespace.'\\Widgets');
        }

        return $panel;
    }
}
