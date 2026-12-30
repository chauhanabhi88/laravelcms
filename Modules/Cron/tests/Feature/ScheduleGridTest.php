<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Column\Models\Column;
use Modules\Cron\Models\Cron;
use Modules\Cron\Models\CronSchedule;
use Tests\TestCase;

uses(TestCase::class);

// The run history only has rows where the scheduler runs, and both screens failed as soon as one existed.
beforeEach(function () {
    migrateModules('Modules/Cron/database/migrations', 'Modules/Language/database/migrations');
    // These are about the classic pages, which stay available behind the switch.
    config(['cron.use_filament' => false]);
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

it('shows no finished date for a run that is still pending', function (string $method, string $route, bool $ofOneCron) {
    actingAsModuleAdmin([$route, 'admin.schedule.mass_delete'], 'scheduler');

    // The list reads its columns from the menu entry that links to it.
    $menuId = DB::table('menu')->insertGetId(['label' => 'Cron Schedule List', 'link' => 'admin.schedule.index', 'status' => 1]);
    foreach (['id', 'execute_date', 'finished_date'] as $order => $code) {
        Column::create(['name' => $code, 'code' => $code, 'sort_order' => $order, 'is_default' => 1, 'menu_id' => $menuId, 'is_sortable' => 1]);
    }

    CronSchedule::query()->delete();
    CronSchedule::forceCreate([
        'cron_id' => $this->cron->id, 'title' => 'Queue worker is running', 'command' => $this->cron->command,
        'status' => config('cron.cron_schedule_status_pending'), 'execute_date' => '2026-01-15 12:00:00',
    ]);

    $response = $this->{$method}(route($route, $ofOneCron ? [$this->cron->id] : []))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->baseResponse instanceof JsonResponse ? $response->json('content.html') : $response->getContent());
    $xpath = new DOMXPath($document);
    $cell = fn (string $column): string => trim($xpath->evaluate(
        'string(//tr[@class="data-heading"]/ancestor::table/tbody/tr/td[count(//th[@data-field="'.$column.'"]/preceding-sibling::th) + 1])'
    ));

    expect($cell('execute_date'))->toContain('15 Jan 2026')
        ->and($cell('finished_date'))->toBe('-');
})->with([
    'schedule list' => ['get', 'admin.schedule.index', false],
    'schedule list refresh' => ['post', 'admin.schedule.filters', false],
    'cron edit page' => ['get', 'admin.cron.edit', true],
    'cron edit page refresh' => ['post', 'admin.cron_schedule.filters', true],
]);
