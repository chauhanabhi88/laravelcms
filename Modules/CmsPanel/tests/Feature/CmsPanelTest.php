<?php

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Modules\CmsPanel\Support\ClassicRoute;
use Modules\Contact\Livewire\ContactForm;
use Modules\Contact\Livewire\ContactsTable;
use Modules\Contact\Models\Contact;
use Modules\Menu\Livewire\MenuForm;
use Modules\Menu\Models\Menu;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Contact/database/migrations/2020_05_11_083706_create_contact_table.php');
});

function cmsPanelContact(string $name = 'Jane Doe'): Contact
{
    return Contact::create(['name' => $name, 'email' => 'jane@example.com', 'content' => 'Hello']);
}

it('has no admin panel of its own', function () {
    $routes = collect(Route::getRoutes()->getRoutesByName())->keys();

    expect($routes->filter(fn (string $name): bool => str_starts_with($name, 'filament.cms')))->toBeEmpty();

    actingAsFullAdmin();
    $this->get('backend/panel')->assertNotFound();
});

it('sends guests to the existing backend login', function () {
    $this->get(route('admin.contact.index'))->assertRedirect(route('backend_login'));
});

it('guards every contact page with the permission of the classic admin', function (string $page, string $permission) {
    $url = route('admin.contact.'.$page, $page === 'index' ? [] : [cmsPanelContact()->id]);

    actingAsModuleAdmin(['admin.dashboard.index']);
    $this->get($url)->assertRedirect(route('backend_login'));

    actingAsModuleAdmin(['admin.dashboard.index', 'admin.contact.index', $permission], 'editor');
    $this->get($url)->assertSuccessful();
})->with([
    ['index', 'admin.contact.index'],
    ['view', 'admin.contact.view'],
    ['edit', 'admin.contact.edit'],
]);

it('denies actions that have no matching route or permission', function () {
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.forceDelete']);
    $route = app(ClassicRoute::class);

    expect($route->allows('admin.contact.index'))->toBeTrue()
        ->and($route->allows('admin.contact.edit'))->toBeFalse()
        ->and($route->allows('admin.contact.forceDelete'))->toBeFalse();
});

it('hides the actions an admin has no permission for', function () {
    $contact = cmsPanelContact();
    actingAsModuleAdmin(['admin.contact.index']);

    Livewire::test(ContactsTable::class)
        ->assertCanSeeTableRecords([$contact])
        ->assertActionHidden(TestAction::make(EditAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(DeleteBulkAction::class)->table()->bulk());
});

it('saves through the module repository, which strips html', function () {
    $contact = cmsPanelContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->fillForm(['name' => '<b>John</b> Smith'])
        ->call('saveAndContinue')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertSchemaStateSet(['name' => 'John Smith']);

    expect($contact->fresh()->name)->toBe('John Smith');
});

it('validates like the classic form', function () {
    $contact = cmsPanelContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->fillForm(['name' => '', 'email' => 'nope', 'contact_number' => str_repeat('1', 21)])
        ->call('save')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'email', 'contact_number' => 'max']);
});

it('creates through the module repository, which strips html', function () {
    actingAsFullAdmin();

    Livewire::test(MenuForm::class)
        ->fillForm(['label' => '<i>Ann</i>', 'dropdown_link' => 'admin.role.index'])
        ->call('save')
        ->assertHasNoErrors();

    expect(Menu::sole()->label)->toBe('Ann');
});

it('deletes one or many contacts', function () {
    [$first, $second, $third] = [cmsPanelContact('A'), cmsPanelContact('B'), cmsPanelContact('C')];
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.delete', 'admin.contact.mass_delete']);

    Livewire::test(ContactsTable::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($first))
        ->selectTableRecords([$second->id])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    expect(Contact::pluck('id')->all())->toBe([$third->id]);
});

it('keeps the public contact page working while its form component is not registered', function () {
    // Module files are loaded with include_once, so only the first test of a run gets Core's view composers.
    require base_path('Modules/Core/composers.php');

    $this->get(route('contact.index'))
        ->assertSuccessful()
        ->assertDontSee('@livewire', false);
});
