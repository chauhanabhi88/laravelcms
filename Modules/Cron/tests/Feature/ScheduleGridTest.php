<?php

use Modules\Cron\Models\Cron;
use Modules\Cron\Models\CronSchedule;
use Tests\TestCase;

uses(TestCase::class);

// The run history only has rows where the scheduler runs, and both screens failed as soon as one existed.
beforeEach(function () {
    migrateModules('Modules/Cron/database/migrations', 'Modules/Language/database/migrations');
    actingAsModuleAdmin(['admin.schedule.index', 'admin.cron.index', 'admin.cron.edit']);

    $this->cron = Cron::forceCreate([
        'title' => 'Queue worker', 'description' => 'Runs the queue', 'command' => 'queue:work --stop-when-empty', 'cron_expression' => '* * * * *', 'status' => 1,
    ]);
    CronSchedule::forceCreate([
        'cron_id' => $this->cron->id, 'title' => 'Queue worker has run', 'command' => $this->cron->command,
        'status' => config('cron.cron_schedule_status_success'), 'execute_date' => now(), 'finished_date' => now(),
    ]);
});

it('lists the run history of all jobs and of one job', function () {
    $this->get(route('admin.schedule.index'))->assertOk()->assertSee('select-item', false);
    $this->get(route('admin.cron.edit', $this->cron->id))->assertOk()->assertSee('select-item', false);
});
