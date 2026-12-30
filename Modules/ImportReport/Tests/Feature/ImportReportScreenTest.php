<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\CmsPanel\Support\ClassicResult;
use Modules\CmsPanel\Support\ClassicRoute;
use Modules\ImportReport\Livewire\ImportReportForm;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
});

it('opens on the classic url', function () {
    actingAsFullAdmin();

    $this->get(route('admin.importreport.index'))
        ->assertSuccessful()
        ->assertSeeLivewire(ImportReportForm::class)
        ->assertDontSee('wire:target="save"', false);
});

it('needs the permissions of the classic page', function () {
    actingAsModuleAdmin(['admin.dashboard.index']);
    Livewire::test(ImportReportForm::class)->assertForbidden();

    actingAsModuleAdmin(['admin.importreport.index', 'admin.importreport.export'], 'exporter');
    Livewire::test(ImportReportForm::class)
        ->assertActionDoesNotExist(TestAction::make('import_competitor_mapping')->schemaComponent('files'))
        ->assertActionDoesNotExist(TestAction::make('prisync_vertical_report')->schemaComponent('files'))
        ->assertActionHasUrl(TestAction::make('export')->schemaComponent('files'), route('admin.importreport.export'));
});

it('posts the file to the classic action', function (string $action, string $input) {
    actingAsFullAdmin();
    // The real action writes the file into the module and queues its import.
    $classic = Mockery::mock(app(ClassicRoute::class))->makePartial();
    $classic->shouldReceive('run')->once()
        ->withArgs(fn (string $name, array $data): bool => $name === 'admin.importreport.'.$action && $data[$input]->getClientOriginalName() === 'report.csv')
        ->andReturn(new ClassicResult(true));
    $this->instance(ClassicRoute::class, $classic);

    Livewire::test(ImportReportForm::class)
        ->callAction(TestAction::make($action)->schemaComponent('files'), ['file' => UploadedFile::fake()->create('report.csv', 1)])
        ->assertHasNoFormErrors()
        ->assertNotified(trans('core::core.import_xlsx_modal.imported'));
})->with([
    ['import_competitor_mapping', 'competitorMapping'],
    ['prisync_vertical_report', 'prisyncverticalreport'],
]);

it('says why the classic action refuses a file', function () {
    actingAsFullAdmin();

    Livewire::test(ImportReportForm::class)
        ->callAction(
            TestAction::make('import_competitor_mapping')->schemaComponent('files'),
            ['file' => UploadedFile::fake()->createWithContent('report.csv', "\x89PNG\r\n\x1a\n\0\0\0\rIHDR")],
        )
        ->assertNotified(trans('validation.mimes', ['attribute' => 'competitor mapping', 'values' => 'csv']));
});
