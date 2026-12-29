<?php

use Modules\Mail\Models\MailTemplate;
use Modules\Mail\Support\SiteMailTemplates;
use Modules\Mail\Support\TemplatedMail;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Mail/database/migrations');
});

function contactMailTemplate(string $body, int $status = 1): MailTemplate
{
    return MailTemplate::forceCreate(['name' => 'Contact', 'slug' => 'contact-us-inquiry', 'subject' => 'From ##name##', 'body' => $body, 'status' => $status]);
}

it('uses the template saved in the admin', function () {
    contactMailTemplate('<p>Custom text for ##name##</p>');

    $mail = TemplatedMail::resolve('contact-us-inquiry', ['name' => 'Asha']);

    expect($mail)->usedFallback->toBeFalse()->subject->toBe('From Asha')->body->toContain('Custom text for Asha');
});

it('falls back to the built-in text when the template is missing, disabled or blank', function (?string $body, int $status) {
    if ($body !== null) {
        contactMailTemplate($body, $status);
    }

    $mail = TemplatedMail::resolve('contact-us-inquiry', ['name' => 'Asha', 'email' => 'a@example.com', 'phone' => '1', 'question' => 'Why?']);

    expect($mail)->usedFallback->toBeTrue()->subject->not->toBe('')->body->toContain('Why?')->not->toContain('##');
})->with(['missing' => [null, 1], 'disabled' => ['<p>Off</p>', 2], 'blank' => ['<p>&nbsp;</p>', 1]]);

it('escapes what visitors typed', function () {
    $mail = TemplatedMail::resolve('contact-us-inquiry', ['name' => "Asha\r\nBcc: x@example.com", 'question' => '<img src=x onerror=alert(1)>']);

    expect($mail['body'])->not->toContain('<img src=x')
        ->and($mail['subject'])->not->toContain("\n");
});

it('has a complete default for every email the site sends', function (string $slug) {
    expect(SiteMailTemplates::definition($slug))->subject->not->toBeEmpty()->body->not->toBeEmpty();
})->with(['customer-register-verify-email', 'admin-notification-customer-registartion', 'customer-reset-password', 'admin-reset-password', 'contact-us-inquiry']);
