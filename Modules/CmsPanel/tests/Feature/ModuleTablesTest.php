<?php

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Attribute\Livewire\AttributesTable;
use Modules\Banner\Livewire\BannerGroupsTable;
use Modules\Banner\Livewire\BannersTable;
use Modules\Block\Livewire\BlocksTable;
use Modules\Blog\Livewire\BlogCategoriesTable;
use Modules\Blog\Livewire\BlogPostCommentsTable;
use Modules\Blog\Livewire\BlogPostsTable;
use Modules\Column\Livewire\ColumnsTable;
use Modules\Contact\Livewire\ContactsTable;
use Modules\Cron\Livewire\CronSchedulesTable;
use Modules\Cron\Livewire\CronsTable;
use Modules\Customer\Livewire\CustomerGroupsTable;
use Modules\Customer\Livewire\CustomerLoginLogsTable;
use Modules\Customer\Livewire\CustomersTable;
use Modules\Customer\Livewire\DeletedCustomersTable;
use Modules\Customer\Livewire\OnlineCustomersTable;
use Modules\Language\Livewire\LanguagesTable;
use Modules\Mail\Livewire\MailLogsTable;
use Modules\Mail\Livewire\MailTemplatesTable;
use Modules\Pages\Livewire\PagesTable;
use Modules\Role\Livewire\RolesTable;
use Modules\User\Livewire\DeletedUsersTable;
use Modules\User\Livewire\UsersTable;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();
    moduleSettings('core', ['default_per_page' => 20, 'per_page' => '20,50', 'timezone' => 'Asia/Singapore']);
});

/**
 * Every list of the admin: its class, its route and the tables that need a row to show one.
 */
dataset('module tables', [
    'attributes' => [AttributesTable::class, 'admin.attribute.index', ['attribute', 'attribute_translation']],
    'banners' => [BannersTable::class, 'admin.banner.index', ['banner_group', 'banner_group_translation', 'banner', 'banner_translation']],
    'banner groups' => [BannerGroupsTable::class, 'admin.bannergroup.index', ['banner_group', 'banner_group_translation']],
    'blocks' => [BlocksTable::class, 'admin.block.index', ['cms_block', 'cms_block_translation']],
    'blog categories' => [BlogCategoriesTable::class, 'admin.blog_category.index', ['blog_category', 'blog_category_translation']],
    'blog posts' => [BlogPostsTable::class, 'admin.blog_post.index', ['blog_post', 'blog_post_translation']],
    'blog comments' => [BlogPostCommentsTable::class, 'admin.blog_post_comment.index', ['customer', 'blog_post', 'blog_post_translation', 'blog_post_comment']],
    'columns' => [ColumnsTable::class, 'admin.column.index', ['menu', 'columns']],
    'contacts' => [ContactsTable::class, 'admin.contact.index', ['contact']],
    'crons' => [CronsTable::class, 'admin.cron.index', ['cron']],
    'cron runs' => [CronSchedulesTable::class, 'admin.schedule.index', ['cron', 'cron_schedules']],
    'customers' => [CustomersTable::class, 'admin.customer.index', ['customer']],
    'customer groups' => [CustomerGroupsTable::class, 'admin.customer.group.index', ['customer_group' => ['is_default' => 2]]],
    'customer login log' => [CustomerLoginLogsTable::class, 'admin.customerloginlog.index', ['customer', 'customer_login_log' => ['action' => 'login']]],
    'deleted customers' => [DeletedCustomersTable::class, 'admin.customer.deletedCustomer', ['customer' => ['deleted_at' => '2026-01-01 00:00:00']]],
    'online customers' => [OnlineCustomersTable::class, 'admin.customerLog.index', ['customer']],
    'languages' => [LanguagesTable::class, 'admin.language.index', ['language']],
    'mail templates' => [MailTemplatesTable::class, 'admin.mail.index', ['mail_templates']],
    'mail log' => [MailLogsTable::class, 'admin.mail_log.index', ['mail_log']],
    'deleted users' => [DeletedUsersTable::class, 'admin.deleted_user.index', ['role' => ['slug' => 'editor'], 'admin' => ['deleted_at' => '2026-01-01 00:00:00']]],
    'pages' => [PagesTable::class, 'admin.page.index', ['pages', 'pages_translation']],
    // The one record is the signed-in admin.
    'roles' => [RolesTable::class, 'admin.role.index', []],
    'users' => [UsersTable::class, 'admin.user.index', ['role' => ['slug' => 'master_admin']]],
]);

/**
 * @param  list<string>  $tables
 */
function showOneRecord(array $tables): void
{
    DB::table('language')->whereIn('id', in_array('language', $tables, true) ? [1, 2] : [])->delete();

    foreach ($tables as $table => $values) {
        is_int($table) ? sampleRow($values) : sampleRow($table, $values);
    }
}

it('opens on the classic url', function (string $class, string $route, array $tables) {
    showOneRecord($tables);
    actingAsFullAdmin('Sample');

    $this->get(route($route))->assertSuccessful()->assertSeeLivewire($class);
})->with('module tables');

it('shows and sorts every column', function (string $class, string $route, array $tables) {
    showOneRecord($tables);
    actingAsFullAdmin('Sample');

    $table = Livewire::test($class)->toggleAllTableColumns()->assertCountTableRecords(1);
    $columns = $table->instance()->getTable()->getColumns();

    expect($columns)->not->toBeEmpty();

    foreach (array_filter($columns, fn (Column $column): bool => $column->isSortable()) as $name => $column) {
        foreach (['asc', 'desc'] as $direction) {
            $table->instance()->tableSort = "{$name}:{$direction}";
            $query = $table->instance()->getFilteredSortedTableQuery();

            expect($query->toSql())->toContain($direction)
                ->and($query->get())->toHaveCount(1);
        }
    }
})->with('module tables');

it('filters by every field', function (string $class, string $route, array $tables) {
    showOneRecord($tables);
    actingAsFullAdmin('Sample');

    $table = Livewire::test($class);
    $fields = $table->instance()->getTableFiltersForm()->getFlatFields();
    $count = function (array $values) use ($table): int {
        $table->instance()->tableFilters = ['grid' => $values];

        return $table->instance()->getFilteredTableQuery()->get()->count();
    };

    expect($fields)->not->toBeEmpty();

    foreach ($fields as $field) {
        $name = $field->getName();

        // Values that the sample row has, and one that no row has.
        [$match, $miss] = match (true) {
            $field instanceof DatePicker => str_ends_with($name, '_from') ? ['2000-01-01', '2100-01-01'] : ['2100-01-01', '2000-01-01'],
            $field instanceof Select => [array_key_first($field->getOptions()), null],
            $name === 'from' => [1, 100],
            $name === 'to' => [100, 0],
            $name === 'locale' => ['en', 'no such locale'],
            default => ['Sample', 'no such text'],
        };

        if ($field instanceof Select) {
            expect($count([$name => $match]))->toBeLessThan(2);

            continue;
        }

        expect([$name => $count([$name => $match])])->toBe([$name => 1])
            ->and([$name => $count([$name => $miss])])->toBe([$name => 0]);
    }

    // The same through the page.
    $table->filterTable('grid', ['from' => 100])->assertCountTableRecords(0)
        ->resetTableFilters()->assertCountTableRecords(1);
})->with('module tables');

it('switches a record off and on', function (string $class, string $route, array $tables) {
    showOneRecord($tables);
    actingAsFullAdmin('Sample');

    $table = Livewire::test($class);
    $switch = collect($table->instance()->getTable()->getColumns())->first(fn (Column $column): bool => $column instanceof ToggleColumn);

    if ($switch === null) {
        $this->markTestSkipped('The classic list has no switch either.');
    }

    $attribute = Str::after($switch->getName(), 'toggle_');
    $record = fn (): Model => $table->instance()->getFilteredTableQuery()->sole();

    foreach ([config('core.disabled') => false, config('core.enabled') => true] as $value => $isOn) {
        $table->call('updateTableColumnState', $switch->getName(), (string) $record()->getKey(), $isOn)->assertSuccessful()->assertNotified();
        expect($record()->getAttribute($attribute))->toEqual($value);
    }
})->with('module tables');

it('needs the permission of the classic list', function (string $class, string $route) {
    actingAsModuleAdmin(['admin.dashboard.index']);

    Livewire::test($class)->assertForbidden();
})->with('module tables');
