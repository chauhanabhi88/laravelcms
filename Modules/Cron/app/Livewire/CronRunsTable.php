<?php

namespace Modules\Cron\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;

/**
 * The runs of one cron job, below its edit form.
 */
class CronRunsTable extends CronSchedulesTable
{
    protected static array $routes = [
        'index' => 'admin.cron.edit',
        'delete' => 'admin.cron_schedule.delete',
    ];

    #[Locked]
    public int $cronId;

    protected function query(Request $request): Builder
    {
        return parent::query($request->merge(['id' => $this->cronId]));
    }
}
