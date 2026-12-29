<?php

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\CmsPanel\Filament\Resources\Pages\CreateModuleRecord;
use Modules\Contact\Filament\Resources\Contacts\ContactResource;
use Modules\Contact\Filament\Resources\Contacts\Pages\EditContact;
use Modules\Contact\Filament\Resources\Contacts\Pages\ListContacts;
use Modules\Contact\Models\Contact;
use Modules\Role\Models\Role;
use Modules\User\Models\User;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Stop before migrating if the suite is ever pointed at a real database.
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');

    $this->artisan('migrate', ['--force' => true, '--path' => [
        'Modules/Role/database/migrations/2020_01_20_090630_create_role_table.php',
        'Modules/User/database/migrations/2020_01_26_093505_create_user_table.php',
        'Modules/Settings/database/migrations/2020_01_26_093505_create_settings_table.php',
        'Modules/Contact/database/migrations/2020_05_11_083706_create_contact_table.php',
    ]]);
});

/**
 * @param  list<string>  $permissions
 */
function cmsPanelAdmin(array $permissions, int $status = 1): User
{
    $role = Role::create(['name' => 'Tester', 'slug' => 'tester', 'permissions' => json_encode($permissions)]);

    return User::create([
        'name' => 'Test Admin',
        'email' => 'admin@example.com',
        'password' => 'secret',
        'role_id' => $role->id,
        'status' => $status,
    ]);
}

function cmsPanelContact(string $name = 'Jane Doe'): Contact
{
    return Contact::create(['name' => $name, 'email' => 'jane@example.com', 'content' => 'Hello']);
}

it('sends guests to the existing backend login', function () {
    $this->get(route('filament.cms.pages.dashboard'))->assertRedirect(route('backend_login'));
});

it('opens for an enabled admin with the dashboard permission', function () {
    $this->actingAs(cmsPanelAdmin(['admin.dashboard.index']))
        ->get(route('filament.cms.pages.dashboard'))
        ->assertSuccessful()
        ->assertDontSee(ContactResource::getUrl());
});

it('stays closed for other admins', function (array $permissions, int $status) {
    $this->actingAs(cmsPanelAdmin($permissions, $status))
        ->get(route('filament.cms.pages.dashboard'))
        ->assertForbidden();
})->with([
    'without the dashboard permission' => [['admin.contact.index'], 1],
    'with a disabled account' => [['admin.dashboard.index'], 2],
]);

it('guards every contact page with the permission of the classic admin', function (string $page, string $permission) {
    $url = ContactResource::getUrl($page, $page === 'index' ? [] : ['record' => cmsPanelContact()]);
    $admin = cmsPanelAdmin(['admin.dashboard.index']);

    $this->actingAs($admin)->get($url)->assertForbidden();

    $admin->role->update(['permissions' => json_encode(['admin.dashboard.index', 'admin.contact.index', $permission])]);

    $this->actingAs($admin->fresh())->get($url)->assertSuccessful();
})->with([
    ['index', 'admin.contact.index'],
    ['view', 'admin.contact.view'],
    ['edit', 'admin.contact.edit'],
]);

it('denies abilities that have no matching permission', function () {
    $this->actingAs(cmsPanelAdmin(['admin.contact.index', 'admin.contact.forceDelete']));

    expect(ContactResource::canViewAny())->toBeTrue()
        ->and(ContactResource::can('forceDelete', cmsPanelContact()))->toBeFalse();
});

it('hides the actions an admin has no permission for', function () {
    $contact = cmsPanelContact();
    $this->actingAs(cmsPanelAdmin(['admin.dashboard.index', 'admin.contact.index']));

    Livewire::test(ListContacts::class)
        ->assertCanSeeTableRecords([$contact])
        ->assertActionHidden(TestAction::make(EditAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($contact))
        ->assertActionHidden(TestAction::make(DeleteBulkAction::class)->table()->bulk());
});

it('saves through the module repository, which strips html', function () {
    $contact = cmsPanelContact();
    $this->actingAs(cmsPanelAdmin(['admin.dashboard.index', 'admin.contact.index', 'admin.contact.edit']));

    Livewire::test(EditContact::class, ['record' => $contact->id])
        ->fillForm(['name' => '<b>John</b> Smith'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertSchemaStateSet(['name' => 'John Smith']);

    expect($contact->fresh()->name)->toBe('John Smith');
});

it('validates like the classic form', function () {
    $contact = cmsPanelContact();
    $this->actingAs(cmsPanelAdmin(['admin.dashboard.index', 'admin.contact.index', 'admin.contact.edit']));

    Livewire::test(EditContact::class, ['record' => $contact->id])
        ->fillForm(['name' => '', 'email' => 'nope', 'contact_number' => str_repeat('1', 21)])
        ->call('save')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'email', 'contact_number' => 'max']);
});

it('creates through the module repository, which strips html', function () {
    $page = new class extends CreateModuleRecord
    {
        protected static string $resource = ContactResource::class;

        /**
         * @param  array<string, mixed>  $data
         */
        public function store(array $data): Contact
        {
            return $this->handleRecordCreation($data);
        }
    };

    expect($page->store(['name' => '<i>Ann</i>', 'email' => 'ann@example.com'])->fresh()->name)->toBe('Ann');
});

it('deletes one or many contacts', function () {
    [$first, $second, $third] = [cmsPanelContact('A'), cmsPanelContact('B'), cmsPanelContact('C')];
    $this->actingAs(cmsPanelAdmin([
        'admin.dashboard.index', 'admin.contact.index', 'admin.contact.delete', 'admin.contact.mass_delete',
    ]));

    Livewire::test(ListContacts::class)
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
