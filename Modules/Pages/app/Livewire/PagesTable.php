<?php

namespace Modules\Pages\Livewire;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Pages\Models\Pages;
use Modules\Pages\Repositories\PagesRepository;

class PagesTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.page';

    protected static string $repository = PagesRepository::class;

    protected static string $langPath = 'pages::pages.labels';

    public static function modelLabel(): string
    {
        return trans('pages::pages.titles.pages');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('title'),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request, getLanguageOptions(true), static::repository()->getStatusOptions(true));
    }

    protected function recordActions(): array
    {
        return [
            Action::make('preview')
                ->label(trans('core::core.labels.preview'))
                ->icon(Heroicon::Eye)
                ->color('gray')
                ->url(fn (Pages $record): string => url((config('core.translation_front') ? app()->getLocale().'/' : '').$record->slug), shouldOpenInNewTab: true),
            ...parent::recordActions(),
        ];
    }
}
