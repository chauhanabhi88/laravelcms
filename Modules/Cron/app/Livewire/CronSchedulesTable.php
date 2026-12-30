<?php

namespace Modules\Cron\Livewire;

use Filament\Actions\DeleteBulkAction;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Cron\Repositories\CronScheduleRepository;

/**
 * The runs of all cron jobs.
 */
class CronSchedulesTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.schedule';

    protected static string $repository = CronScheduleRepository::class;

    protected static string $langPath = 'cron::cron_schedule.titles';

    public static function modelLabel(): string
    {
        return trans('cron::cron.labels.scheduled_cron');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('title'),
            $this->textColumn('command'),
            $this->textColumn('message'),
            $this->dateColumn('execute_date'),
            $this->dateColumn('finished_date'),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->dateColumn('created_at'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request);
    }

    protected function deleteSelectedAction(): DeleteBulkAction
    {
        // The route wants the cron the list belongs to, to know which page to go back to.
        return parent::deleteSelectedAction()->action(fn (Collection $selectedRecords) => $this->notify(
            $this->runClassic('mass_delete', ['idsToDelete' => $selectedRecords->implode(',')], ['null']),
        ));
    }
}
