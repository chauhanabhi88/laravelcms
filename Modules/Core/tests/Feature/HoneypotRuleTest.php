<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Modules\Core\Rules\Honeypot;
use Tests\TestCase;

uses(TestCase::class);

function honeypotPasses(array $data): bool
{
    return Validator::make($data, ['website_url' => [new Honeypot]])->passes();
}

it('fails when the hidden field is filled in', function () {
    $stamp = encrypt(now()->subSeconds(30)->getTimestamp());

    expect(honeypotPasses(['website_url' => 'http://spam.test', 'form_ts' => $stamp]))->toBeFalse();
});

it('fails when the form was posted less than 3 seconds after it was shown', function () {
    expect(honeypotPasses(['website_url' => '', 'form_ts' => encrypt(now()->subSecond()->getTimestamp())]))->toBeFalse();
});

it('passes when the form was shown 10 seconds ago and the field is empty', function () {
    $stamp = encrypt(now()->subSeconds(10)->getTimestamp());

    expect(honeypotPasses(['website_url' => '', 'form_ts' => $stamp]))->toBeTrue()
        ->and(honeypotPasses(['form_ts' => $stamp]))->toBeTrue();
});

it('fails when the timestamp is older than two hours', function () {
    expect(honeypotPasses(['website_url' => '', 'form_ts' => encrypt(now()->subHours(3)->getTimestamp())]))->toBeFalse();
});

it('fails when the timestamp is tampered with or missing', function () {
    expect(honeypotPasses(['website_url' => '', 'form_ts' => 'not-encrypted']))->toBeFalse()
        ->and(honeypotPasses(['website_url' => '', 'form_ts' => time() - 30]))->toBeFalse()
        ->and(honeypotPasses(['website_url' => '']))->toBeFalse();
});

it('renders a hidden field and a signed timestamp', function () {
    $html = Blade::render("@include('core::partials.honeypot')");

    expect($html)->toContain('name="website_url"')
        ->toContain('name="form_ts"')
        ->toContain('tabindex="-1"');
});
