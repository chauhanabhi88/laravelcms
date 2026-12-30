<?php

use Illuminate\Support\Facades\Schema;
use Modules\User\Models\User;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/User/database/migrations/2020_01_28_093505_create_password_resets_table.php', 'Modules/Mail/database/migrations');
});

function adminLoginMessage(string $email, string $password): string
{
    test()->post(route('backend_post_login'), [config('user.login_column') => $email, 'password' => $password]);

    return (string) data_get(app('session.store')->get('errors'), 'default.messages.'.config('user.login_column').'.0');
}

it('gives the same answer for an unknown address and a wrong password, whatever the account state', function (array $state) {
    $admin = moduleAdmin(['admin.dashboard.index']);
    // The test database enforces the role key; a live database may hold admins without a role.
    Schema::withoutForeignKeyConstraints(fn () => $admin->forceFill($state)->save());
    $wrongCredentials = adminLoginMessage('nobody@example.com', 'Wr0ng!Passw0rd');

    expect($wrongCredentials)->toStartWith(trans('user::user.messages.wrong_credentials'))
        ->and(adminLoginMessage($admin->email, 'Wr0ng!Passw0rd'))->toStartWith(trans('user::user.messages.wrong_credentials'));
    $this->assertGuest();
})->with([
    'active' => [[]],
    'disabled' => [['status' => 2]],
    'without a role' => [['role_id' => 0]],
]);

it('tells only the owner of the password that the account is disabled or has no role', function (array $state, string $message) {
    $admin = moduleAdmin(['admin.dashboard.index']);
    // The test database enforces the role key; a live database may hold admins without a role.
    Schema::withoutForeignKeyConstraints(fn () => $admin->forceFill($state)->save());

    expect(adminLoginMessage($admin->email, 'Str0ng!Passw0rd'))->toStartWith(trans($message));
    $this->assertGuest();
})->with([
    'disabled' => [['status' => 2], 'user::user.messages.user_disabled'],
    'without a role' => [['role_id' => 0], 'user::user.messages.user_not_any_role'],
]);

it('logs in an active admin with the right password', function () {
    $admin = moduleAdmin(['admin.dashboard.index']);

    $this->post(route('backend_post_login'), [config('user.login_column') => $admin->email, 'password' => 'Str0ng!Passw0rd'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs(User::find($admin->id));
});

it('answers a reset request for an unknown address like one for an admin', function () {
    $admin = moduleAdmin(['admin.dashboard.index']);

    $this->post(route('reset.post'), ['email' => 'nobody@example.com'])
        ->assertSessionHas('success', trans('user::user.messages.reset_link_sent_success'));
    $this->post(route('reset.post'), ['email' => $admin->email])
        ->assertSessionHas('success', trans('user::user.messages.reset_link_sent_success'));
});
