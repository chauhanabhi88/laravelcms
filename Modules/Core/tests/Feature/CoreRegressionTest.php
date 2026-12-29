<?php

use Modules\Core\Repositories\Eloquent\EloquentBaseRepository;
use Modules\Settings\Models\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

uses(TestCase::class);

it('answers an unknown address with status 404', function () {
    migrateModules();

    $this->get('/no/such/page')->assertNotFound();
});

it('has the admin prefix on every backend route without a cached config', function () {
    expect(app()->configurationIsCached())->toBeFalse()
        ->and(route('admin.user.index', [], false))->toBe('/backend/user')
        ->and(route('admin.column.index', [], false))->toStartWith('/backend/');
});

it('writes each exported row under its own headings', function () {
    $repository = new class(new Settings) extends EloquentBaseRepository {};
    $sheet = new Spreadsheet;
    $write = new ReflectionMethod(EloquentBaseRepository::class, '_setExportData');
    $write->invoke($repository, 'A', 'B', ['id' => 5, 'name' => 'Asha'], $sheet, 2, ['id', 'name']);

    expect($sheet->getActiveSheet()->getCell('A2')->getValue())->toBe(5)
        ->and($sheet->getActiveSheet()->getCell('B2')->getValue())->toBe('Asha');
});
