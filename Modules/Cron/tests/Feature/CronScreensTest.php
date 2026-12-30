<?php

use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Modules\Cron\Livewire\CronForm;
use Modules\Cron\Livewire\CronRunsTable;
use Modules\Cron\Livewire\CronSchedulesTable;
use Modules\Cron\Livewire\CronsTable;
use Modules\Cron\Models\Cron;
use Modules\Cron\Models\CronSchedule;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();
});

it('shows the runs of a job below its form', function () {
    sampleRow('cron', ['title' => 'Clean up', 'command' => 'sample:clean']);
    sampleRow('cron');
    sampleRow('cron_schedules', ['cron_id' => 1, 'message' => 'Mine']);
    sampleRow('cron_schedules', ['cron_id' => 2, 'message' => 'Of another job']);
    actingAsFullAdmin();

    $this->get(route('admin.cron.edit', 1))
        ->assertSuccessful()
        ->assertSeeLivewire(CronForm::class)
        ->assertSeeLivewire(CronRunsTable::class)
        ->assertSee('Mine')
        ->assertDontSee('Of another job');
});

it('does not change the command of a stored job', function () {
    sampleRow('cron', ['command' => 'sample:clean', 'description' => 'Cleans']);
    actingAsFullAdmin();

    Livewire::test(CronForm::class, ['recordId' => 1])
        ->fillForm(['title' => 'Clean up', 'command' => 'sample:other', 'cron_expression' => '0 1 * * *', 'status' => false])
        ->call('save')
        ->assertHasNoErrors();

    expect(Cron::sole()->only('title', 'command', 'cron_expression', 'status'))
        ->toEqual(['title' => 'Clean up', 'command' => 'sample:clean', 'cron_expression' => '0 1 * * *', 'status' => 2]);
});

it('deletes runs from both lists', function (string $class, array $parameters) {
    sampleRow('cron');

    foreach (range(1, 3) as $id) {
        sampleRow('cron_schedules', ['cron_id' => 1]);
    }
    actingAsFullAdmin();

    Livewire::test($class, $parameters)
        ->callAction(TestAction::make('delete')->table(CronSchedule::find(1)))
        ->selectTableRecords([2])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    expect(CronSchedule::pluck('id')->all())->toBe([3]);
})->with([
    'all runs' => [CronSchedulesTable::class, []],
    'runs of one job' => [CronRunsTable::class, ['cronId' => 1]],
]);

it('runs a job on request', function () {
    sampleRow('cron', ['command' => 'sample:clean']);
    actingAsFullAdmin();
    Artisan::shouldReceive('call')->once()->with('sample:clean');
    Artisan::shouldReceive('call')->once()->with('cache:clear');

    Livewire::test(CronsTable::class)
        ->callAction(TestAction::make('run')->table(Cron::sole()))
        ->assertNotified(trans('cron::cron.messages.run_cron'));
});
