<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Role\Models\Role;
use Modules\Settings\Models\Settings;
use Modules\User\Models\User;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Migrate the tables most module screens read, plus any extra migration files, on the in-memory
 * test database. Module feature tests call it from beforeEach().
 */
function migrateModules(string ...$extra): void
{
    // Stop before migrating if the suite is ever pointed at a real database.
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');

    test()->artisan('migrate', ['--force' => true, '--path' => [
        'Modules/Role/database/migrations/2020_01_20_090630_create_role_table.php',
        'Modules/User/database/migrations/2020_01_26_093505_create_user_table.php',
        'Modules/Settings/database/migrations/2020_01_26_093505_create_settings_table.php',
        'Modules/Menu/database/migrations',
        'Modules/Column/database/migrations',
        ...$extra,
    ]]);

    // Module `files` load once per process, so later applications miss their view composers.
    require base_path('Modules/Core/composers.php');
}

/**
 * The emails handed to the array mailer: each one was really built and rendered.
 *
 * @return Collection<int, Email>
 */
function sentMail(): Collection
{
    return app('mailer')->getSymfonyTransport()->messages()->map(fn ($sent) => $sent->getOriginalMessage());
}

/**
 * Sign in an admin whose role holds exactly these permissions.
 *
 * @param  list<string>  $permissions
 */
function actingAsModuleAdmin(array $permissions, string $slug = 'tester'): User
{
    $admin = moduleAdmin($permissions, $slug);
    test()->actingAs($admin);

    return $admin;
}

/**
 * @param  list<string>  $permissions
 */
function moduleAdmin(array $permissions, string $slug = 'tester'): User
{
    $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'permissions' => json_encode($permissions)]);

    return User::create([
        'name' => ucfirst($slug),
        'email' => $slug.User::withTrashed()->count().'@example.com',
        'password' => bcrypt('Str0ng!Passw0rd'),
        'role_id' => $role->id,
        'status' => 1,
    ]);
}

/**
 * @param  array<string, mixed>  $values
 */
function moduleSettings(string $module, array $values): void
{
    Settings::updateOrCreate(['name' => $module], ['value' => json_encode($values)]);
}
