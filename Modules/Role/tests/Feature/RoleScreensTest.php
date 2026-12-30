<?php

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Role\Livewire\RoleForm;
use Modules\Role\Livewire\RolesTable;
use Modules\Role\Models\Role;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
});

it('creates a role with permissions of several modules', function () {
    actingAsFullAdmin();
    $form = Livewire::test(RoleForm::class);
    $lists = $form->instance()->form->getFlatFields();
    $listWith = fn (string $permission): string => collect($lists)
        ->first(fn ($field): bool => str_starts_with($field->getName(), 'permissions.') && array_key_exists($permission, $field->getOptions()))
        ->getName();

    $form->set('data.name', 'Blog editor')
        ->assertSchemaStateSet(['slug' => 'blog-editor'])
        ->set('data.'.$listWith('admin.blog_post.edit'), ['admin.blog_post.index', 'admin.blog_post.edit'])
        ->set('data.'.$listWith('admin.contact.index'), ['admin.contact.index'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.role.index'));

    $role = Role::firstWhere('slug', 'blog-editor');

    expect(json_decode($role->permissions))
        ->toEqualCanonicalizing(['admin.blog_post.index', 'admin.blog_post.edit', 'admin.contact.index']);
});

it('allows and denies everything at once', function () {
    actingAsFullAdmin();
    $role = sampleRow('role', ['slug' => 'editor', 'permissions' => '["admin.role.index"]']);
    $permissions = fn (): array => json_decode(Role::find($role)->permissions);

    $form = Livewire::test(RoleForm::class, ['recordId' => $role])
        ->callAction(TestAction::make('allowAll')->schemaComponent())
        ->call('saveAndContinue')
        ->assertHasNoErrors();
    expect($permissions())->toContain('admin.role.index', 'admin.user.delete', 'admin.settings.save');

    $form->callAction(TestAction::make('denyAll')->schemaComponent())->call('saveAndContinue');
    expect($permissions())->toBe([]);
});

it('does not offer to delete the master admin role', function () {
    actingAsFullAdmin();
    $master = Role::sole();
    $editor = Role::find(sampleRow('role', ['slug' => 'editor']));

    Livewire::test(RolesTable::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($master))
        ->assertActionVisible(TestAction::make(EditAction::class)->table($master))
        ->assertActionVisible(TestAction::make(DeleteAction::class)->table($editor));

    Livewire::test(RoleForm::class, ['recordId' => $master->id])
        ->assertActionHidden('delete')
        ->set('data.name', 'Owner')
        ->assertSchemaStateSet(['slug' => 'master_admin']);
});

it('lets only a master admin change the master admin role', function () {
    actingAsFullAdmin();
    $master = Role::sole();
    actingAsFullAdmin('editor');

    Livewire::test(RoleForm::class, ['recordId' => $master->id])
        ->fillForm(['name' => 'Hacked'])
        ->call('save');

    expect($master->fresh()->name)->toBe('Master_admin');
});
