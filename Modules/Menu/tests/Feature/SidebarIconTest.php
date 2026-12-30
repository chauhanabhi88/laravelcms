<?php

use Modules\Menu\Database\Seeders\MenuTableSeeder;
use Modules\Menu\Models\Menu;
use Modules\Menu\Repositories\MenuRepository;
use Tests\TestCase;

uses(TestCase::class);

it('gives every top-level item of a new installation its own icon', function () {
    migrateModules();
    $this->seed(MenuTableSeeder::class);

    $topLevel = Menu::where('parent_id', 0)->pluck('icon', 'label');

    expect($topLevel)->toHaveCount(8)
        ->and($topLevel->filter())->toHaveCount(8)
        ->and($topLevel->unique())->toHaveCount(8);

    actingAsModuleAdmin(Menu::whereNotNull('link')->pluck('link')->all());

    expect(app(MenuRepository::class)->getMenu())->toContain(
        ...$topLevel->map(fn (string $icon): string => '<i class="menu-icon '.$icon.'"></i>')->values(),
    );
});
