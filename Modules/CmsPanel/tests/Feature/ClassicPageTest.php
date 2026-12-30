<?php

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Contact\Filament\Resources\Contacts\ContactResource;
use Modules\Contact\Livewire\ContactForm;
use Modules\Contact\Livewire\ContactsTable;
use Modules\Contact\Models\Contact;
use Modules\Core\Http\Middleware\Authorization;
use Modules\Core\Http\Middleware\Localization;
use Modules\User\Http\Middleware\Backend;
use Nwidart\Modules\Facades\Module;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Contact/database/migrations/2020_05_11_083706_create_contact_table.php');
});

/**
 * An entity without classic pages: its actions have nothing to link to.
 */
class PopupContactResource extends ContactResource
{
    protected static string $permissionPrefix = 'admin.popup_contact';

    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->headerActions([static::createAction()])
            ->recordActions([ViewAction::make(), static::editAction()]);
    }
}

class PopupContactsTable extends ModuleTable
{
    protected static string $resource = PopupContactResource::class;
}

class PopupContactForm extends ModuleForm
{
    protected static string $resource = PopupContactResource::class;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function classicPageContact(array $attributes = []): Contact
{
    return Contact::forceCreate(['name' => 'Jane Doe', 'email' => 'jane@example.com', 'content' => 'Hello', ...$attributes]);
}

it('leaves the classic contact pages alone until the switch is on', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.edit']);

    $this->get(route('admin.contact.index'))
        ->assertSuccessful()
        ->assertViewIs('contact::backend.index')
        ->assertDontSee('fi-scope')
        ->assertDontSee('livewire');

    $this->get(route('admin.contact.edit', $contact->id))
        ->assertSuccessful()
        ->assertViewIs('contact::backend.edit')
        ->assertDontSee('livewire');
});

it('shows the filament list and form on the same urls when the switch is on', function () {
    config(['contact.use_filament' => true]);
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.edit']);

    $this->get(route('admin.contact.index'))
        ->assertSuccessful()
        ->assertSeeLivewire(ContactsTable::class)
        ->assertSee('Jane Doe')
        ->assertSee('modules/cmspanel/css/filament-scoped.css');

    $this->get(route('admin.contact.edit', $contact->id))
        ->assertSuccessful()
        ->assertSeeLivewire(ContactForm::class);
});

it('falls back to the classic pages when the panel module is disabled', function () {
    config(['contact.use_filament' => true]);
    $modules = Mockery::mock(Module::getFacadeRoot());
    $modules->shouldReceive('isEnabled')->with('CmsPanel')->andReturnFalse();
    Module::swap($modules);
    actingAsModuleAdmin(['admin.contact.index']);

    $this->get(route('admin.contact.index'))->assertSuccessful()->assertViewIs('contact::backend.index');
});

it('names module components after their module', function () {
    expect(app('livewire.finder')->normalizeName(ContactsTable::class))->toBe('contact::contacts-table')
        ->and(app('livewire.finder')->resolveClassComponentClassName('contact::contacts-table'))->toBe(ContactsTable::class);
});

it('keeps the middleware of the classic routes on component requests', function () {
    expect(Livewire::getPersistentMiddleware())->toContain(Backend::class, Authorization::class, Localization::class);
});

it('checks the list permission on every request', function () {
    $admin = actingAsModuleAdmin(['admin.contact.index']);
    $table = Livewire::test(ContactsTable::class)->assertSuccessful();

    $admin->role->update(['permissions' => json_encode(['admin.dashboard.index'])]);
    $this->actingAs($admin->fresh());

    $table->call('$refresh')->assertForbidden();
    Livewire::test(ContactsTable::class)->assertForbidden();
});

it('checks the edit permission on every request', function () {
    $contact = classicPageContact();
    $admin = actingAsModuleAdmin(['admin.contact.edit']);
    $form = Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->assertSuccessful()
        ->fillForm(['name' => 'Changed']);

    $admin->role->update(['permissions' => json_encode(['admin.contact.index', 'admin.contact.create'])]);
    $this->actingAs($admin->fresh());

    $form->call('save')->assertForbidden();
    Livewire::test(ContactForm::class, ['recordId' => $contact->id])->assertForbidden();

    expect($contact->fresh()->name)->toBe('Jane Doe');
});

it('does not let the browser switch to another record', function () {
    actingAsModuleAdmin(['admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => classicPageContact()->id])
        ->set('recordId', classicPageContact()->id);
})->throws(CannotUpdateLockedPropertyException::class);

it('does not let the browser call the internal methods', function (string $method) {
    actingAsModuleAdmin(['admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => classicPageContact()->id])->call($method);
})->with(['saveRecord', 'getRecord', 'finish'])->throws(MethodNotFoundException::class);

it('shows a missing record as not found', function () {
    actingAsModuleAdmin(['admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => 999])->assertNotFound();
});

it('saves through the repository and returns to the list', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->assertSchemaStateSet(['name' => 'Jane Doe', 'email' => 'jane@example.com'])
        ->fillForm(['name' => '<b>John</b> Smith'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('admin.contact.index'));

    expect($contact->fresh()->name)->toBe('John Smith')
        ->and(session('success'))->toBe(trans('contact::contact.messages.updated_success'));
});

it('stays on the form and shows what was stored when continuing', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->fillForm(['name' => '<b>John</b> Smith'])
        ->call('saveAndContinue')
        ->assertNoRedirect()
        ->assertNotified(trans('contact::contact.messages.updated_success'))
        ->assertSchemaStateSet(['name' => 'John Smith']);
});

it('deletes from the form and returns to the list', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.edit', 'admin.contact.delete']);

    Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->mountAction('delete')
        ->assertMountedActionModalSee('Delete Jane Doe')
        ->callMountedAction()
        ->assertRedirect(route('admin.contact.index'));

    expect(Contact::count())->toBe(0)
        ->and(session('success'))->toBe(trans('contact::contact.messages.deleted_success'));
});

it('offers no delete on the form without the permission or for a new record', function () {
    actingAsModuleAdmin(['admin.contact.edit', 'admin.popup_contact.create', 'admin.popup_contact.delete']);

    Livewire::test(ContactForm::class, ['recordId' => classicPageContact()->id])->assertActionHidden('delete');
    Livewire::test(PopupContactForm::class)->assertActionHidden('delete');
});

it('validates before saving', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.edit']);

    Livewire::test(ContactForm::class, ['recordId' => $contact->id])
        ->fillForm(['name' => '', 'email' => 'nope'])
        ->call('save')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'email'])
        ->assertNoRedirect();

    expect($contact->fresh()->name)->toBe('Jane Doe');
});

it('creates a record when no id is given', function () {
    actingAsModuleAdmin(['admin.popup_contact.create']);

    Livewire::test(PopupContactForm::class)
        ->fillForm(['name' => '<i>New</i> Person', 'email' => 'new@example.com'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Contact::sole()->name)->toBe('New Person');
});

it('needs the create permission for a new record', function () {
    actingAsModuleAdmin(['admin.popup_contact.edit']);

    Livewire::test(PopupContactForm::class)->assertForbidden();
});

it('links actions to the classic pages', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.view', 'admin.contact.edit']);

    Livewire::test(ContactsTable::class)
        ->assertActionHasUrl(TestAction::make(ViewAction::class)->table($contact), route('admin.contact.view', $contact->id))
        ->assertActionHasUrl(TestAction::make(EditAction::class)->table($contact), route('admin.contact.edit', $contact->id));
});

it('hides the actions an admin has no permission for on a classic page', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index']);

    Livewire::test(ContactsTable::class)
        ->assertCanSeeTableRecords([$contact])
        ->assertActionHidden(TestAction::make(ViewAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(EditAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertActionHidden(TestAction::make('export')->table());
});

it('deletes one or several records', function () {
    [$first, $second, $third, $kept] = array_map(fn () => classicPageContact(), range(1, 4));
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.delete', 'admin.contact.mass_delete']);

    Livewire::test(ContactsTable::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($first))
        ->assertNotified()
        ->selectTableRecords([$second->id, $third->id])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    expect(Contact::pluck('id')->all())->toBe([$kept->id]);
});

it('edits and creates in a popup, through the repository, when there is no classic page', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.popup_contact.index', 'admin.popup_contact.view', 'admin.popup_contact.edit', 'admin.popup_contact.create']);

    Livewire::test(PopupContactsTable::class)
        ->mountAction(TestAction::make(ViewAction::class)->table($contact))
        ->assertMountedActionModalSee('jane@example.com')
        ->unmountAction()
        ->callAction(TestAction::make(EditAction::class)->table($contact), ['name' => '<b>John</b> Smith'])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make(CreateAction::class)->table(), ['name' => '<b>New</b> Person', 'email' => 'new@example.com'])
        ->assertHasNoFormErrors();

    expect(Contact::orderBy('id')->pluck('name')->all())->toBe(['John Smith', 'New Person']);
});

it('filters like the classic grid', function (array $filter, array $expected) {
    moduleSettings('core', ['timezone' => 'Asia/Kolkata']);
    $contacts = collect([
        'first' => classicPageContact(['name' => 'Asha', 'email' => 'asha@one.test', 'contact_number' => '111', 'created_at' => '2026-03-09 18:29:59']),
        // Already 10 March in India.
        'second' => classicPageContact(['name' => 'Bala', 'email' => 'bala@two.test', 'contact_number' => '222', 'created_at' => '2026-03-09 18:30:00']),
        'third' => classicPageContact(['name' => 'Chitra', 'email' => 'chitra@two.test', 'contact_number' => '333', 'created_at' => '2026-03-10 18:30:00']),
    ]);
    actingAsModuleAdmin(['admin.contact.index']);

    Livewire::test(ContactsTable::class)
        ->filterTable('grid', $filter)
        ->assertCanSeeTableRecords($contacts->only($expected))
        ->assertCanNotSeeTableRecords($contacts->except($expected));
})->with([
    'id range' => [['from' => 2, 'to' => 2], ['second']],
    'name' => [['name' => 'sha'], ['first']],
    'email' => [['email' => '@two'], ['second', 'third']],
    'number' => [['contact_number' => '33'], ['third']],
    'date in the site timezone' => [['created_at_from' => '2026-03-10', 'created_at_to' => '2026-03-10'], ['second']],
]);

it('labels the active filters', function () {
    actingAsModuleAdmin(['admin.contact.index']);

    $table = Livewire::test(ContactsTable::class)
        ->filterTable('grid', ['name' => 'Jane', 'from' => 1])
        ->instance()->getTable();

    expect(array_map(fn ($indicator) => $indicator->getLabel(), $table->getFilterIndicators()))
        ->toBe(['Id From: 1', 'Customer Name: Jane']);
});

it('uses the records per page of the settings', function () {
    moduleSettings('core', ['default_per_page' => 20, 'per_page' => '10,50']);
    actingAsModuleAdmin(['admin.contact.index']);

    $component = Livewire::test(ContactsTable::class)->assertSet('tableRecordsPerPage', 20)->instance();

    expect($component->getTable()->getPaginationPageOptions())->toBe([10, 20, 50]);
});

it('exports with the filters and sorting on screen', function () {
    $contact = classicPageContact();
    actingAsModuleAdmin(['admin.contact.index', 'admin.contact.export']);

    Livewire::test(ContactsTable::class)
        ->filterTable('grid', ['name' => 'Jane'])
        ->sortTable('email')
        ->assertCanSeeTableRecords([$contact])
        ->assertActionHasUrl(TestAction::make('export')->table(), route('admin.contact.export', [
            'from' => '', 'to' => '', 'name' => 'Jane', 'email' => '', 'contact_number' => '',
            'created_at_from' => '', 'created_at_to' => '', 'order_by' => 'email', 'dir' => 'asc',
        ]));
});

it('ships a stylesheet built from the installed filament version', function () {
    $filament = str_replace("\r", '', file_get_contents(public_path('css/filament/filament/app.css')));
    $scoped = file_get_contents(base_path('Modules/CmsPanel/resources/assets/css/filament-scoped.css'));

    // Both fail after a Filament update until "npm run build:filament" is run.
    expect($scoped)->toContain(sha1($filament))
        ->and(file_get_contents(public_path('modules/cmspanel/css/filament-scoped.css')))->toBe($scoped);
});
