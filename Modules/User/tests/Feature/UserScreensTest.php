<?php

use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\User\Livewire\DeletedUsersTable;
use Modules\User\Livewire\ProfileForm;
use Modules\User\Livewire\UserForm;
use Modules\User\Livewire\UsersTable;
use Modules\User\Models\User;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
});

it('creates an admin with a hashed password', function () {
    actingAsFullAdmin();
    $role = sampleRow('role', ['slug' => 'editor']);

    Livewire::test(UserForm::class)
        ->fillForm([
            'name' => 'Jane', 'email' => 'jane@example.com', 'role_id' => $role, 'status' => true,
            'password' => 'N3w!Passw0rd', 'password_confirmation' => 'N3w!Passw0rd',
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.user.index'));

    $user = User::firstWhere('email', 'jane@example.com');

    expect($user->only('name', 'role_id', 'status'))->toEqual(['name' => 'Jane', 'role_id' => $role, 'status' => 1])
        ->and(Hash::check('N3w!Passw0rd', $user->password))->toBeTrue();
});

it('shows password errors at the password', function (string $password, string $confirmation) {
    actingAsFullAdmin();

    Livewire::test(UserForm::class)
        ->fillForm([
            'name' => 'Jane', 'email' => 'jane@example.com', 'role_id' => sampleRow('role', ['slug' => 'editor']),
            'password' => $password, 'password_confirmation' => $confirmation,
        ])
        ->call('save')
        ->assertHasFormErrors(['password']);

    expect(User::count())->toBe(1);
})->with([
    'too weak' => ['password', 'password'],
    'not repeated' => ['N3w!Passw0rd', 'Other!Passw0rd1'],
]);

it('keeps the password when none is typed and never shows it', function () {
    actingAsFullAdmin();
    $editor = moduleAdmin([], 'editor');

    Livewire::test(UserForm::class, ['recordId' => $editor->id])
        ->assertDontSee($editor->password)
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoErrors();

    expect($editor->fresh()->only('name', 'password', 'status'))
        ->toEqual(['name' => 'Renamed', 'password' => $editor->password, 'status' => 1]);
});

it('protects the own account and the last master admin', function () {
    $master = actingAsFullAdmin();

    Livewire::test(UserForm::class, ['recordId' => $master->id])
        ->assertFormFieldDisabled('role_id')
        ->assertFormFieldDisabled('status')
        ->assertActionHidden('delete');

    Livewire::test(UsersTable::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($master))
        ->call('updateTableColumnState', 'toggle_status', (string) $master->id, false)
        ->assertNotified(trans('user::user.messages.one_master_admin_active'));

    expect($master->fresh()->status)->toEqual(config('core.enabled'));
});

it('lets an admin change only the own profile', function () {
    $other = moduleAdmin([], 'other');
    $admin = actingAsModuleAdmin(['admin.user.editProfile'], 'editor');

    $this->get(route('admin.user.editProfile'))->assertSuccessful()->assertSeeLivewire(ProfileForm::class);

    Livewire::test(ProfileForm::class, ['recordId' => $other->id])
        ->assertSchemaStateSet(['email' => $admin->email])
        ->fillForm(['name' => 'Me', 'password' => 'N3w!Passw0rd', 'password_confirmation' => 'N3w!Passw0rd'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.user.editProfile'));

    expect($admin->fresh()->only('name', 'role_id', 'status'))->toEqual(['name' => 'Me', 'role_id' => $admin->role_id, 'status' => 1])
        ->and(Hash::check('N3w!Passw0rd', $admin->fresh()->password))->toBeTrue()
        ->and($other->fresh()->name)->toBe('Other');
});

it('restores and deletes removed admins', function () {
    actingAsFullAdmin();
    $removed = collect(range(1, 3))->map(fn (): User => tap(moduleAdmin([], 'editor'))->delete());

    Livewire::test(DeletedUsersTable::class)
        ->assertCanSeeTableRecords($removed)
        ->callAction(TestAction::make(RestoreAction::class)->table($removed[0]))
        ->selectTableRecords([$removed[1]->id])
        ->callAction(TestAction::make(RestoreBulkAction::class)->table()->bulk())
        ->callAction(TestAction::make(DeleteAction::class)->table($removed[2]));

    expect(User::pluck('id')->all())->toContain($removed[0]->id, $removed[1]->id)
        ->and(User::withTrashed()->find($removed[2]->id))->toBeNull();
});
