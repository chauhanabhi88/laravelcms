<?php

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
    config(['core.code_generation' => true]);
    Route::middleware(['web', 'backend', 'code.generation'])->get('/testing/code-generation/probe', fn () => 'generated');
});

it('guards every builder, migration, seeder and cron command route', function (string $route) {
    expect(Route::getRoutes()->getByName($route)?->gatherMiddleware())->toContain('code.generation');
})->with([
    'admin.module.update', 'admin.module.createmodule', 'admin.module.create', 'admin.module.createfolder',
    'admin.module.savefolder', 'admin.module.adddependency', 'admin.module.createseeder', 'admin.module.enable',
    'admin.module.migrate', 'admin.module.seed', 'admin.module.publish', 'admin.module.publishconfig',
    'admin.module.publishtranslation', 'admin.module.create_migration', 'admin.entity.save', 'admin.entity.edit',
    'admin.entity.entity', 'admin.cron.store', 'admin.cron.delete',
]);

it('lets the master admin generate code while it is switched on', function () {
    actingAsModuleAdmin([], config('user.master_admin_slug'));

    $this->get('/testing/code-generation/probe')->assertOk()->assertSee('generated');
});

it('refuses an admin who is not the master admin', function () {
    actingAsModuleAdmin(['admin.module.migrate', 'admin.module.seed'], 'developer');

    $this->get('/testing/code-generation/probe')
        ->assertRedirect(route('admin.dashboard.index'))
        ->assertSessionHas('error', trans('core::core.messages.code_generation_master_admin_only'));
});

it('refuses even the master admin while it is switched off', function () {
    config(['core.code_generation' => false]);
    actingAsModuleAdmin([], config('user.master_admin_slug'));

    $this->get('/testing/code-generation/probe')->assertSessionHas('error', trans('core::core.messages.code_generation_disabled'));
    $this->get('/testing/code-generation/probe', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertExactJson(['type' => 'error', 'message' => trans('core::core.messages.code_generation_disabled')]);
});

it('is off by default outside a local environment', function () {
    expect(config('app.env'))->not->toBe('local');

    $config = require base_path('Modules/Core/config/config.php');

    expect($config['code_generation'])->toBeFalse();
});
