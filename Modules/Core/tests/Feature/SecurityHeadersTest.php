<?php

use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
});

it('sends the browser protection headers on web pages', function () {
    $this->get(route('backend_login'))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeaderMissing('X-Powered-By')
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('asks browsers to keep to HTTPS only on a secure request', function () {
    $this->get(str_replace('http://', 'https://', route('backend_login')))
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});
