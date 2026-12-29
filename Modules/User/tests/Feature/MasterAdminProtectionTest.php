<?php

use Modules\Role\Models\Role;
use Modules\User\Models\User;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
    $this->master = moduleAdmin(['admin.dashboard.index', 'admin.user.edit', 'admin.role.edit'], 'master_admin');
    $this->other = moduleAdmin([], 'editor');
    $this->manager = actingAsModuleAdmin([
        'admin.user.index', 'admin.user.create', 'admin.user.edit', 'admin.user.delete', 'admin.user.mass_delete',
        'admin.deleted_user.delete', 'admin.deleted_user.restore', 'admin.role.edit', 'admin.role.delete',
    ], 'manager');
});

function assertMasterRefused($response): void
{
    $response->assertRedirect()->assertSessionHas('error', trans('user::user.messages.master_admin_protected'));
}

it('will not open, change or delete a master admin account', function () {
    assertMasterRefused($this->get(route('admin.user.edit', $this->master->id)));
    assertMasterRefused($this->put(route('admin.user.update', $this->master->id), ['user' => ['name' => 'Taken', 'email' => $this->master->email]]));
    assertMasterRefused($this->put(route('admin.user.update', $this->other->id), ['id' => $this->master->id, 'user' => ['name' => 'Taken', 'email' => 'x@example.com']]));
    assertMasterRefused($this->delete(route('admin.user.delete', $this->master->id)));
    assertMasterRefused($this->delete(route('admin.user.mass_delete'), ['idsToDelete' => $this->other->id.','.$this->master->id]));

    expect($this->master->fresh())->name->toBe('Master_admin')->trashed()->toBeFalse()
        ->and($this->other->fresh()->trashed())->toBeFalse();
});

it('will not hand out or change the master admin role', function () {
    $masterRole = $this->master->role;

    assertMasterRefused($this->put(route('admin.user.update', $this->manager->id), [
        'user' => ['name' => 'Me', 'email' => $this->manager->email, 'role_id' => $masterRole->id],
    ]));
    assertMasterRefused($this->put(route('admin.role.update', $masterRole->id), ['role' => ['name' => 'Weakened', 'slug' => 'master_admin'], 'permissions' => []]));

    expect($this->manager->fresh()->role_id)->not->toBe($masterRole->id)
        ->and(Role::find($masterRole->id)->name)->not->toBe('Weakened');
});

it('leaves master admins out of a select-all delete', function () {
    $this->delete(route('admin.user.mass_delete'), ['selectAll' => 'on'])->assertRedirect();

    expect($this->master->fresh()->trashed())->toBeFalse()
        ->and(User::withTrashed()->find($this->other->id)->trashed())->toBeTrue();
});

it('still lets a manager edit everyone else, and a master admin edit a master admin', function () {
    $this->put(route('admin.user.update', $this->other->id), [
        'user' => ['name' => 'Renamed', 'email' => $this->other->email, 'role_id' => $this->other->role_id],
        'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
    ])->assertSessionHasNoErrors();
    expect($this->other->fresh()->name)->toBe('Renamed');

    $this->actingAs($this->master)->put(route('admin.user.update', $this->master->id), [
        'user' => ['name' => 'Still Master', 'email' => $this->master->email, 'role_id' => $this->master->role_id],
    ])->assertSessionHasNoErrors();
    expect($this->master->fresh()->name)->toBe('Still Master');
});
