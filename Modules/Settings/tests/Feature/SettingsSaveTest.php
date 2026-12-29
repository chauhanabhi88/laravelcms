<?php

use Illuminate\Support\Facades\Event;
use Modules\Settings\Events\SettingsSaved;
use Modules\Settings\Models\Settings;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Language/database/migrations', 'Modules/Directory/database/migrations');
    actingAsModuleAdmin(['admin.settings.index', 'admin.settings.save', 'admin.settings.getModuleSetting']);
});

/**
 * Only the `db` inputs: `env` fields rewrite .env.
 *
 * @return array<string, array<string, mixed>>
 */
function storedSettingFields(string $module): array
{
    return collect(require base_path("Modules/{$module}/config/settings.php"))
        ->flatMap(fn (array $fields) => $fields)
        ->filter(fn (array $field) => ($field['storage'] ?? 'db') === 'db')
        ->all();
}

it('keeps every value when a tab is saved unchanged, masked passwords included', function (string $module) {
    $key = strtolower($module);
    $stored = array_map(fn (array $field) => $field['type'] === 'number' ? '7' : 'a value', storedSettingFields($module));
    $posted = array_map(fn (array $field) => $field['type'] === 'password' ? '************' : ($field['type'] === 'number' ? '7' : 'a value'), storedSettingFields($module));
    moduleSettings($key, $stored);

    $this->post(route('admin.settings.save'), ['db' => [$key => $posted]])->assertSessionHas('success');

    expect(json_decode(Settings::where('name', $key)->value('value'), true))->toBe($stored);
})->with(['Core', 'Customer', 'Mail', 'Cron']);

it('creates the row for a tab that was never saved and announces the change', function () {
    Event::fake([SettingsSaved::class]);

    $this->post(route('admin.settings.save'), ['db' => ['core' => ['per_page' => '40']]])->assertSessionHas('success');

    expect(settings('core', 'per_page'))->toBe('40')
        ->and(settings('core', 'missing'))->toBeNull()
        ->and(settings('core', 'missing', 'fallback'))->toBe('fallback')
        ->and(settings('nope', 'anything', 'fallback'))->toBe('fallback');
    Event::assertDispatched(SettingsSaved::class);
});
