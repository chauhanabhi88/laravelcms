<?php

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Customer\Livewire\CustomerAddressesTable;
use Modules\Customer\Livewire\CustomerForm;
use Modules\Customer\Livewire\CustomerGroupForm;
use Modules\Customer\Livewire\CustomerGroupsTable;
use Modules\Customer\Livewire\CustomerLoginLogsTable;
use Modules\Customer\Livewire\CustomersTable;
use Modules\Customer\Livewire\DeletedCustomersTable;
use Modules\Customer\Livewire\OnlineCustomersTable;
use Modules\Customer\Models\Customer;
use Modules\Customer\Models\CustomerAddress;
use Modules\Customer\Models\CustomerGroup;
use Modules\Customer\Repositories\CustomerLoginLogRepository;
use Tests\TestCase;

uses(TestCase::class);

const CUSTOMER_INPUT = [
    'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com', 'contact_number' => '12345678', 'status' => true,
    'password' => 'N3w!Passw0rd', 'password_confirmation' => 'N3w!Passw0rd',
    'address' => ['street_name' => 'Main Street', 'building' => '1', 'unit_no' => '2', 'postal_code' => '123456', 'tag' => 'Home'],
];

beforeEach(function () {
    migrateModules('Modules/Customer/database/migrations');
    moduleSettings('core', ['timezone' => 'Asia/Singapore']);
});

function sampleCustomer(array $values = []): Customer
{
    $number = Customer::withTrashed()->count() + 1;

    return Customer::withTrashed()->find(sampleRow('customer', ['email' => "customer{$number}@example.com", 'contact_number' => '12345678', ...$values]));
}

it('creates a customer with a picture and a default address', function () {
    $disk = fakeUploads();
    actingAsFullAdmin();

    Livewire::test(CustomerForm::class)
        ->fillForm(CUSTOMER_INPUT)
        ->set('data.profile_picture', [UploadedFile::fake()->image('jane.jpg')])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.customer.index'));

    $customer = Customer::sole();

    expect($customer->only('first_name', 'last_name', 'email', 'contact_number', 'status'))
        ->toEqual(['first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com', 'contact_number' => '12345678', 'status' => 1])
        ->and(Hash::check('N3w!Passw0rd', $customer->password))->toBeTrue()
        ->and($disk->exists('customer/'.$customer->profile_picture))->toBeTrue()
        ->and($customer->address()->sole()->only('street_name', 'building', 'unit_no', 'postal_code', 'tag', 'is_default_address'))
        ->toEqual([...CUSTOMER_INPUT['address'], 'is_default_address' => 1]);
});

it('shows the errors of the form request at the fields', function (array $input, string $field) {
    sampleCustomer(['email' => 'taken@example.com']);
    actingAsFullAdmin();

    Livewire::test(CustomerForm::class)
        ->fillForm([...CUSTOMER_INPUT, ...$input])
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect(Customer::count())->toBe(1);
})->with([
    'email in use' => [['email' => 'taken@example.com'], 'email'],
    'weak password' => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
    'letters in the number' => [['contact_number' => 'abcdefgh'], 'contact_number'],
    'no postal code' => [['address' => [...CUSTOMER_INPUT['address'], 'postal_code' => null]], 'address.postal_code'],
]);

it('never sends the password hash to the browser', function () {
    $customer = sampleCustomer(['password' => 'secret-hash', 'remember_token' => 'secret-token']);
    actingAsFullAdmin();

    $this->get(route('admin.customer.edit', $customer->id))
        ->assertSuccessful()
        ->assertSeeLivewire(CustomerForm::class)
        ->assertSeeLivewire(CustomerAddressesTable::class)
        ->assertDontSee('secret-hash')
        ->assertDontSee('secret-token');
});

it('adds, edits and deletes addresses', function () {
    $customer = sampleCustomer();
    $other = CustomerAddress::find(sampleRow('customer_address', ['customer_id' => sampleCustomer()->id, 'tag' => 'Not mine']));
    $home = CustomerAddress::find(sampleRow('customer_address', ['customer_id' => $customer->id, 'tag' => 'Home', 'postal_code' => '111', 'is_default_address' => 1]));
    actingAsFullAdmin();
    $address = CUSTOMER_INPUT['address'];

    $table = Livewire::test(CustomerAddressesTable::class, ['customerId' => $customer->id])
        ->assertCanSeeTableRecords([$home])
        ->assertCanNotSeeTableRecords([$other])
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($home))
        ->callAction(TestAction::make('editAddress')->table($home), ['tag' => 'Old home'])
        ->assertHasNoFormErrors();

    expect($home->fresh()->only('tag', 'is_default_address'))->toEqual(['tag' => 'Old home', 'is_default_address' => 1]);

    $table->callAction(TestAction::make('addAddress')->table(), [...$address, 'tag' => 'Office', 'is_default_address' => true])
        ->assertHasNoFormErrors();
    $office = CustomerAddress::firstWhere('tag', 'Office');

    expect($office->only('customer_id', 'is_default_address'))->toEqual(['customer_id' => $customer->id, 'is_default_address' => 1])
        ->and($home->fresh()->is_default_address)->not->toEqual(1);

    $table->callAction(TestAction::make(DeleteAction::class)->table($home->fresh()));

    expect(CustomerAddress::pluck('tag')->all())->toBe(['Not mine', 'Office']);
});

it('needs the permission to change addresses', function () {
    $customer = sampleCustomer();
    $address = CustomerAddress::find(sampleRow('customer_address', ['customer_id' => $customer->id]));
    actingAsModuleAdmin(['admin.customer.edit']);

    Livewire::test(CustomerAddressesTable::class, ['customerId' => $customer->id])
        ->assertActionHidden(TestAction::make('addAddress')->table())
        ->assertActionHidden(TestAction::make('editAddress')->table($address));
});

it('needs the address permissions to read or delete an address', function () {
    $address = CustomerAddress::find(sampleRow('customer_address', ['customer_id' => sampleCustomer()->id, 'is_default_address' => config('customer.is_default_address.no')]));
    $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
    actingAsModuleAdmin(['admin.customer.index', 'admin.customer.edit']);

    $this->get(route('admin.address.get_address', updateUrlParams()).'?id='.$address->id, $ajax)->assertForbidden();
    $this->delete(route('admin.address.delete', updateUrlParams([$address->id])), [], $ajax)->assertForbidden();
    expect(CustomerAddress::find($address->id))->not->toBeNull();

    actingAsModuleAdmin(['admin.address.get_address', 'admin.address.delete'], 'address_admin');

    $this->get(route('admin.address.get_address', updateUrlParams()).'?id='.$address->id, $ajax)
        ->assertOk()
        ->assertJsonPath('data.id', $address->id);
    $this->delete(route('admin.address.delete', updateUrlParams([$address->id])))->assertRedirect();
    expect(CustomerAddress::find($address->id))->toBeNull();
});

it('shows whether the email address is verified', function () {
    moduleSettings('core', ['email_verification' => config('core.yes')]);
    sampleCustomer(['email_verified_at' => null]);
    actingAsFullAdmin();

    Livewire::test(CustomersTable::class)->assertSee(trans('customer::customer.labels.email_unverified'));
    Livewire::test(CustomerForm::class, ['recordId' => 1])->assertSee(trans('customer::customer.labels.email_unverified'));
});

it('moves customers to the bin, restores them and deletes them for good', function () {
    $disk = fakeUploads();
    $disk->put('customer/jane.jpg', 'image');
    actingAsFullAdmin();
    [$one, $two, $three] = [sampleCustomer(), sampleCustomer(), sampleCustomer(['profile_picture' => 'jane.jpg'])];

    Livewire::test(CustomersTable::class)
        ->mountAction(TestAction::make(DeleteAction::class)->table($one))
        ->assertMountedActionModalSee("Delete {$one->first_name} {$one->last_name}")
        ->callMountedAction()
        ->selectTableRecords([$two->id, $three->id])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    expect(Customer::count())->toBe(0);

    Livewire::test(DeletedCustomersTable::class)
        ->callAction(TestAction::make(RestoreAction::class)->table($one))
        ->selectTableRecords([$two->id])
        ->callAction(TestAction::make(RestoreBulkAction::class)->table()->bulk())
        ->callAction(TestAction::make(DeleteAction::class)->table($three));

    expect(Customer::pluck('id')->all())->toBe([$one->id, $two->id])
        ->and(Customer::withTrashed()->count())->toBe(2)
        ->and($disk->exists('customer/jane.jpg'))->toBeFalse();
});

it('always keeps one default group', function () {
    $default = CustomerGroup::find(sampleRow('customer_group', ['is_default' => 1]));
    $other = CustomerGroup::find(sampleRow('customer_group', ['is_default' => 2]));
    actingAsFullAdmin();

    $table = Livewire::test(CustomerGroupsTable::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($default))
        ->assertActionVisible(TestAction::make(DeleteAction::class)->table($other))
        ->call('updateTableColumnState', 'toggle_is_default', (string) $default->id, false);
    expect($default->fresh()->is_default)->toEqual(1);

    $table->call('updateTableColumnState', 'toggle_is_default', (string) $other->id, true);
    expect($default->fresh()->is_default)->toEqual(2)->and($other->fresh()->is_default)->toEqual(1);

    Livewire::test(CustomerGroupForm::class, ['recordId' => $other->id])
        ->assertFormFieldDisabled('is_default')
        ->assertActionHidden('delete')
        ->fillForm(['name' => 'Renamed'])
        ->call('save');
    expect($other->fresh()->only('name', 'is_default'))->toEqual(['name' => 'Renamed', 'is_default' => 1]);
});

it('shows who is online', function () {
    config(['cache.stores.customer' => ['driver' => 'array']]);
    $online = sampleCustomer();
    $offline = sampleCustomer();
    Cache::store('customer')->put('customer-is-online-'.$online->id, true);
    actingAsFullAdmin();

    Livewire::test(OnlineCustomersTable::class)
        ->assertTableColumnFormattedStateSet('status', 'Online', $online)
        ->assertTableColumnFormattedStateSet('status', 'Offline', $offline)
        ->filterTable('grid', ['status' => config('customer.customer_log.online')])
        ->assertCanSeeTableRecords([$online])
        ->assertCanNotSeeTableRecords([$offline]);
});

it('exports the last login of each customer', function () {
    $customer = sampleCustomer(['first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.com']);
    sampleRow('customer_login_log', ['customer_id' => $customer->id, 'action' => 'login', 'created_at' => '2026-01-01 10:00:00']);
    sampleRow('customer_login_log', ['customer_id' => $customer->id, 'action' => 'login', 'created_at' => '2026-01-02 10:00:00']);
    actingAsFullAdmin();

    Livewire::test(CustomerLoginLogsTable::class)
        ->assertCountTableRecords(1)
        ->assertActionHasUrl(TestAction::make('export')->table(), route('admin.customerloginlog.export', [
            ...array_fill_keys(['from', 'to', 'name', 'email', 'last_login_date_from', 'last_login_date_to'], ''),
            'order_by' => 'id',
            'dir' => 'desc',
        ]));

    // The classic action ends the process once it has sent the file, so look at its rows.
    expect(app(CustomerLoginLogRepository::class)->export(new Request))
        ->toHaveCount(1)
        ->sequence(fn ($row) => $row->toMatchArray(['customer_id' => $customer->id, 'customer_name' => 'Jane Doe', 'email' => 'jane@example.com']));
});
