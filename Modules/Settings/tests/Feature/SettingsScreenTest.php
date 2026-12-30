<?php

use Livewire\Livewire;
use Modules\Settings\Livewire\SettingsForm;
use Modules\Settings\Models\Settings;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Language/database/migrations', 'Modules/Directory/database/migrations');
    config([
        'mail.mailers.smtp.host' => 'smtp.example.com',
        'mail.mailers.smtp.password' => 'secret-smtp',
        'mail.mailers.smtp.encryption' => null,
    ]);
});

it('opens on the classic url without the stored passwords', function () {
    moduleSettings('core', ['per_page' => '20,50', 'admin_password' => 'secret-core']);
    actingAsFullAdmin();

    $this->get(route('admin.settings.index'))
        ->assertSuccessful()
        ->assertSeeLivewire(SettingsForm::class)
        ->assertSee('smtp.example.com')
        ->assertDontSee('secret-core')
        ->assertDontSee('secret-smtp');
});

it('saves the module that was changed and leaves the others alone', function () {
    moduleSettings('core', ['per_page' => '20,50', 'default_per_page' => '20', 'timezone' => 'Asia/Singapore', 'admin_password' => 'secret-core']);
    moduleSettings('customer', ['max_upload_size' => '2', 'image_type' => 'png']);
    actingAsFullAdmin();
    $customer = Settings::firstWhere('name', 'customer')->value;

    Livewire::test(SettingsForm::class)
        ->fillForm(['core' => ['per_page' => '10,20', 'timezone' => 'UTC']])
        ->call('save')
        ->assertHasNoErrors()
        ->assertNotified(trans('settings::settings.messages.updated_success'));

    $core = json_decode(Settings::firstWhere('name', 'core')->value, true);

    expect(array_intersect_key($core, array_flip(['per_page', 'default_per_page', 'timezone', 'admin_password'])))
        ->toEqual(['per_page' => '10,20', 'default_per_page' => '20', 'timezone' => 'UTC', 'admin_password' => 'secret-core'])
        ->and(json_decode(Settings::firstWhere('name', 'customer')->value, true))->toMatchArray(json_decode($customer, true))
        ->and(Settings::where('name', 'mail')->exists())->toBeFalse();
});

it('lets the browser post what belongs in the .env file, and only what changed', function () {
    actingAsFullAdmin();
    $environment = file_get_contents(app()->environmentFilePath());

    $form = Livewire::test(SettingsForm::class)
        ->assertSchemaStateSet(['mail.MAIL_HOST' => 'smtp.example.com', 'mail.MAIL_PASSWORD' => '************'])
        ->fillForm(['mail' => ['MAIL_ENCRYPTION' => 'tls']])
        ->call('save')
        ->assertHasNoErrors();
    $script = json_encode($form->effects['xjs'] ?? []);

    expect($script)->toContain('MAIL_ENCRYPTION', 'last_module')
        ->not->toContain('MAIL_HOST')
        ->not->toContain('MAIL_PASSWORD')
        ->and(file_get_contents(app()->environmentFilePath()))->toBe($environment);
});

it('checks the limits of a number', function () {
    actingAsFullAdmin();

    Livewire::test(SettingsForm::class)
        ->fillForm(['customer' => ['min_password_length' => '-1']])
        ->call('save')
        ->assertHasFormErrors(['customer.min_password_length']);

    expect(Settings::count())->toBe(0);
});

it('needs the permissions of the classic page', function () {
    actingAsModuleAdmin(['admin.dashboard.index']);
    Livewire::test(SettingsForm::class)->assertForbidden();

    // The classic page loads the other modules through a route of its own.
    actingAsModuleAdmin(['admin.settings.index'], 'reader');
    $form = Livewire::test(SettingsForm::class)->assertDontSee(trans('core::core.buttons.save'));
    expect($form->get('data'))->toHaveCount(1);

    $form->call('save')->assertForbidden();
});
