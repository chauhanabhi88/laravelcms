<?php

use Livewire\Livewire;
use Modules\Column\Livewire\ColumnForm;
use Modules\Column\Models\Column;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
});

it('creates a column', function () {
    $menu = sampleRow('menu', ['label' => 'Blog posts', 'parent_id' => 0]);
    actingAsFullAdmin();

    Livewire::test(ColumnForm::class)
        ->fillForm([
            'name' => 'Title',
            'code' => 'title',
            'description' => 'Title of the post',
            'sort_order' => 3,
            'is_default' => 1,
            'is_sortable' => 2,
            'menu_id' => $menu,
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.column.index'));

    expect(Column::sole()->only('name', 'code', 'sort_order', 'is_default', 'is_sortable', 'menu_id'))
        ->toEqual(['name' => 'Title', 'code' => 'title', 'sort_order' => 3, 'is_default' => 1, 'is_sortable' => 2, 'menu_id' => $menu]);
});
