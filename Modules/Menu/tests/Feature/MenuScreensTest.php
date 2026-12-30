<?php

use Livewire\Livewire;
use Modules\Menu\Livewire\MenuForm;
use Modules\Menu\Models\Menu;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
});

it('creates an entry for a page of the admin', function () {
    actingAsFullAdmin();

    Livewire::test(MenuForm::class)
        ->assertFormFieldVisible('dropdown_link')
        ->assertFormFieldHidden('text_link')
        ->fillForm(['label' => 'Roles', 'dropdown_link' => 'admin.role.index', 'status' => true])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.menu.index'));

    expect(Menu::sole()->only('label', 'link', 'sort_order', 'link_target', 'is_system', 'status'))
        ->toEqual(['label' => 'Roles', 'link' => 'admin.role.index', 'sort_order' => 0, 'link_target' => 2, 'is_system' => 2, 'status' => 1]);
});

it('keeps a link that is not a page of this project', function (string $link) {
    sampleRow('menu', ['link' => $link, 'parent_id' => 0]);
    actingAsFullAdmin();

    Livewire::test(MenuForm::class, ['recordId' => 1])
        ->assertSchemaStateSet(['custom_link' => true, 'text_link' => $link])
        ->fillForm(['label' => 'Renamed'])
        ->call('save')
        ->assertHasNoErrors();

    expect(Menu::sole()->only('label', 'link'))->toBe(['label' => 'Renamed', 'link' => $link]);
})->with(['https://example.com', 'admin.product.index']);

it('deletes an entry with or without its children', function (bool $withChildren, array $left) {
    sampleRow('menu', ['parent_id' => 0]);
    sampleRow('menu', ['parent_id' => 1, 'label' => 'Child']);
    actingAsFullAdmin();

    Livewire::test(MenuForm::class, ['recordId' => 1])
        ->callAction('delete', ['deleteAllChild' => $withChildren])
        ->assertRedirect(route('admin.menu.index'));

    expect(Menu::pluck('label')->all())->toBe($left);
})->with([
    'with children' => [true, []],
    'without children' => [false, ['Child']],
]);
