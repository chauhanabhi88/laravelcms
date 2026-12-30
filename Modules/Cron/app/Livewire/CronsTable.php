<?php

namespace Modules\Cron\Livewire;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Cron\Models\Cron;
use Modules\Cron\Repositories\CronRepository;

class CronsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.cron';

    protected static string $repository = CronRepository::class;

    protected static string $langPath = 'cron::cron.labels';

    public static function modelLabel(): string
    {
        return trans('cron::cron.titles.cron');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('title'),
            $this->textColumn('description'),
            $this->textColumn('command'),
            $this->textColumn('cron_expression'),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request);
    }

    protected function recordActions(): array
    {
        return [
            Action::make('run')
                ->label(trans('cron::cron.labels.runCron'))
                ->icon(Heroicon::Play)
                ->color('gray')
                ->visible(fn (): bool => static::allows('runCron'))
                ->action(fn (Cron $record) => $this->notify($this->runClassic('runCron', parameters: [$record->command]))),
            ...parent::recordActions(),
        ];
    }
}
