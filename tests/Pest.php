<?php

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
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

    // The "web" middleware shares it, but a component under test does not go through it.
    View::share('errors', new ViewErrorBag);
}

/**
 * The languages that migrateAllModules() installs. Forms have a tab for each of them.
 */
const SAMPLE_LANGUAGES = ['en' => 'English', 'hi' => 'Hindi'];

/**
 * Migrate the tables of every module, for tests that go through all admin screens.
 */
function migrateAllModules(): void
{
    // SQLite cannot drop a foreign key by name. The columns of this one are not used any more.
    $unsupported = base_path('Modules/User/database/migrations/2021_03_12_130614_update_user_table.php');

    migrateModules(...array_map(
        fn (string $file): string => substr($file, strlen(base_path()) + 1),
        array_diff(glob(base_path('Modules/*/database/migrations/*.php')), [$unsupported]),
    ));

    foreach (SAMPLE_LANGUAGES as $locale => $title) {
        sampleRow('language', ['title' => $title, 'locale' => $locale, 'is_default' => $locale === 'en' ? 1 : 2]);
    }
}

/**
 * Insert a row with a sample in every column. Give the values that matter for the test.
 *
 * @param  array<string, mixed>  $values
 */
function sampleRow(string $table, array $values = []): int
{
    $row = ['locale' => 'en', 'deleted_at' => null];

    foreach (Schema::getColumns($table) as $column) {
        $row[$column['name']] = match (true) {
            array_key_exists($column['name'], $values) => $values[$column['name']],
            $column['auto_increment'] => null,
            array_key_exists($column['name'], $row) => $row[$column['name']],
            in_array($column['type_name'], ['datetime', 'date', 'timestamp'], true) => now()->toDateTimeString(),
            in_array($column['type_name'], ['varchar', 'text'], true) => 'Sample',
            default => 1,
        };
    }

    return DB::table($table)->insertGetId(array_intersect_key($row, array_flip(Schema::getColumnListing($table))));
}

/**
 * Keep uploads in a folder of their own. Storage::fake() is not enough: the repositories delete files
 * by their path below storage_path().
 */
function fakeUploads(): Filesystem
{
    $path = base_path('storage/framework/testing/uploads'.ParallelTesting::token());
    File::deleteDirectory($path);

    app()->useStoragePath($path);
    config(['core.aws_upload' => config('core.no'), 'filesystems.disks.public.root' => $path.'/app/public']);
    Storage::forgetDisk('public');

    return Storage::disk('public');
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
 * Sign in an admin who may do everything.
 */
function actingAsFullAdmin(string $slug = 'master_admin'): User
{
    $permissions = collect(Route::getRoutes()->getRoutes())
        ->flatMap(fn ($route): array => (array) $route->getAction('middleware'))
        ->filter(fn (string $middleware): bool => str_starts_with($middleware, 'can:'))
        ->map(fn (string $middleware): string => substr($middleware, 4))
        ->unique()
        ->values();

    return actingAsModuleAdmin($permissions->all(), $slug);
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
