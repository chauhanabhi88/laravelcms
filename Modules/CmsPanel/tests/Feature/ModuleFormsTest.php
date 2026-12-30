<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Attribute\Livewire\AttributeForm;
use Modules\Banner\Livewire\BannerForm;
use Modules\Banner\Livewire\BannerGroupForm;
use Modules\Block\Livewire\BlockForm;
use Modules\Blog\Livewire\BlogCategoryForm;
use Modules\Blog\Livewire\BlogPostCommentForm;
use Modules\Blog\Livewire\BlogPostForm;
use Modules\Column\Livewire\ColumnForm;
use Modules\Contact\Livewire\ContactForm;
use Modules\Cron\Livewire\CronForm;
use Modules\Customer\Livewire\CustomerForm;
use Modules\Customer\Livewire\CustomerGroupForm;
use Modules\Mail\Livewire\MailTemplateForm;
use Modules\Menu\Livewire\MenuForm;
use Modules\Pages\Livewire\PageForm;
use Modules\Role\Livewire\RoleForm;
use Modules\User\Livewire\UserForm;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();
    fakeUploads();
});

/**
 * Every form of the admin: its class, its route prefix and the rows a stored record consists of,
 * by table. The record itself has the id 1.
 */
dataset('module forms', [
    'attribute' => [AttributeForm::class, 'admin.attribute', [
        'attribute' => ['input_type' => 'select'], 'attribute_translation' => [],
        'attribute_option' => ['image' => 'sample-photo.png'], 'attribute_option_translation' => [],
    ]],
    'banner' => [BannerForm::class, 'admin.banner', [
        'banner_group' => [], 'banner_group_translation' => [],
        'banner' => ['image' => 'sample-photo.png', 'url' => 'https://example.com'], 'banner_translation' => [],
    ]],
    'banner group' => [BannerGroupForm::class, 'admin.bannergroup', ['banner_group' => [], 'banner_group_translation' => []]],
    'block' => [BlockForm::class, 'admin.block', ['cms_block' => [], 'cms_block_translation' => []]],
    'blog category' => [BlogCategoryForm::class, 'admin.blog_category', ['blog_category' => [], 'blog_category_translation' => []]],
    'blog post' => [BlogPostForm::class, 'admin.blog_post', [
        'blog_category' => [], 'blog_category_translation' => [],
        'blog_post' => ['image' => 'sample-photo.png', 'post_date' => '2026-01-31'], 'blog_post_translation' => [], 'blog_post_category' => [],
    ]],
    'blog comment' => [BlogPostCommentForm::class, 'admin.blog_post_comment', [
        'customer' => [], 'blog_post' => [], 'blog_post_translation' => [], 'blog_post_comment' => [],
    ]],
    'column' => [ColumnForm::class, 'admin.column', ['menu' => [], 'columns' => []]],
    'contact' => [ContactForm::class, 'admin.contact', ['contact' => ['email' => 'jane@example.com']]],
    'cron' => [CronForm::class, 'admin.cron', ['cron' => ['command' => 'contact:sample']]],
    'mail template' => [MailTemplateForm::class, 'admin.mail', ['mail_templates' => []]],
    'customer' => [CustomerForm::class, 'admin.customer', ['customer' => ['email' => 'jane@example.com', 'contact_number' => '12345678']]],
    'customer group' => [CustomerGroupForm::class, 'admin.customer.group', ['customer_group' => []]],
    'menu' => [MenuForm::class, 'admin.menu', ['menu' => ['link' => 'https://example.com', 'parent_id' => 0]]],
    'page' => [PageForm::class, 'admin.page', ['pages' => [], 'pages_translation' => []]],
    'role' => [RoleForm::class, 'admin.role', ['role' => ['permissions' => '["admin.role.index","admin.user.edit"]']]],
    'user' => [UserForm::class, 'admin.user', ['role' => ['slug' => 'editor'], 'admin' => ['email' => 'editor@example.com']]],
]);

/**
 * @param  array<string, array<string, mixed>>  $rows
 */
function storeSampleRows(array $rows): void
{
    foreach ($rows as $table => $values) {
        $locales = str_ends_with($table, '_translation') ? array_keys(SAMPLE_LANGUAGES) : ['en'];

        foreach ($locales as $locale) {
            sampleRow($table, ['locale' => $locale, ...$values]);
        }
    }

    foreach (['attribute', 'banner', 'blog/blogpost'] as $folder) {
        Storage::disk(getStorageDisk())->put($folder.'/sample-photo.png', 'image');
    }
}

/**
 * @param  list<string>  $tables
 * @return array<string, list<array<string, mixed>>>
 */
function storedRows(array $tables): array
{
    return collect($tables)->mapWithKeys(fn (string $table): array => [
        $table => DB::table($table)->get()->map(fn (stdClass $row): array => Arr::except((array) $row, ['updated_at']))->all(),
    ])->all();
}

it('opens on the classic urls', function (string $class, string $prefix, array $rows) {
    storeSampleRows($rows);
    actingAsFullAdmin();

    $this->get(route($prefix.'.edit', 1))->assertSuccessful()->assertSeeLivewire($class);

    if (Route::has($prefix.'.create')) {
        $this->get(route($prefix.'.create'))->assertSuccessful()->assertSeeLivewire($class)->assertDontSee('x-mousetrap.global.mod-d', false);
    }
})->with('module forms');

it('changes nothing when a record is saved as it is', function (string $class, string $prefix, array $rows, int $status) {
    storeSampleRows($rows);

    foreach (array_keys($rows) as $table) {
        $switches = array_intersect(Schema::getColumnListing($table), ['status', 'is_enabled', 'is_featured', 'is_default', 'default', 'is_required', 'is_sortable']);

        if ($switches !== []) {
            DB::table($table)->update(array_fill_keys($switches, $status));
        }
    }

    actingAsFullAdmin();
    $stored = storedRows(array_keys($rows));

    Livewire::test($class, ['recordId' => 1])
        ->call('save')
        ->assertHasNoErrors()
        ->assertNotNotified()
        ->assertRedirect(route($prefix.'.index'));

    expect(storedRows(array_keys($rows)))->toBe($stored)
        ->and(session('success'))->not->toBeEmpty();
})->with('module forms')->with(['switched on' => 1, 'switched off' => 2]);

it('needs the permissions of the classic form', function (string $class) {
    actingAsModuleAdmin(['admin.dashboard.index']);

    Livewire::test($class)->assertForbidden();
    Livewire::test($class, ['recordId' => 1])->assertForbidden();
})->with('module forms');
