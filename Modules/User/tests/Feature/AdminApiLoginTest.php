<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
    Http::fake();
});

it('asks APP_URL for the admin token whatever Host header the client sends', function () {
    $this->postJson('http://attacker.test'.route('admin.login', updateUrlParams(), false), [
        'email' => 'admin@example.com',
        'password' => 'Str0ng!Passw0rd',
    ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === rtrim(config('app.url'), '/').'/oauth/token');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'attacker.test'));
});
