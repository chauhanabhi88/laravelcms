<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Modules\Customer\Models\Customer;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules(
        'Modules/Customer/database/migrations/2020_03_02_093505_create_customer_table.php',
        'Modules/Customer/database/migrations/2021_07_05_053443_create_customer_login_log_table.php',
    );
    // With multi-device login allowed, the login goes straight to the token request.
    moduleSettings('customer', ['multi_device_login' => config('core.enabled')]);
    Http::fake();
});

it('asks APP_URL for the customer token whatever Host header the client sends', function () {
    Customer::create([
        'first_name' => 'Asha',
        'last_name' => 'Verma',
        'email' => 'asha@example.com',
        'password' => Hash::make('Str0ng!Pass'),
        'status' => config('core.enabled'),
    ]);

    $this->postJson('http://attacker.test'.route('customer_api.login', updateUrlParams(), false), [
        'email' => 'asha@example.com',
        'password' => 'Str0ng!Pass',
        'client_id' => 'client',
        'client_secret' => 'secret',
    ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === rtrim(config('app.url'), '/').'/oauth/token');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'attacker.test'));
});
