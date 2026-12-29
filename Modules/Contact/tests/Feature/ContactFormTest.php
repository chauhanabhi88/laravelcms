<?php

use Illuminate\Support\Facades\Mail;
use Modules\Contact\Models\Contact;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Contact/database/migrations', 'Modules/Mail/database/migrations');
    moduleSettings('mail', ['recipient_admin_email' => 'office@example.com', 'sender_email' => 'cms@example.com', 'sender_name' => 'CMS']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contactFormPayload(array $overrides = []): array
{
    return array_merge([
        'name' => "Asha O'Brien",
        'email' => 'asha@example.com',
        'contact_number' => '+91 98765 43210',
        'content' => 'Please call me back.',
        'website_url' => '',
        'form_ts' => encrypt(now()->subSeconds(30)->getTimestamp()),
    ], $overrides);
}

it('shows the form at the existing address', function () {
    expect(route('contact.index', [], false))->toBe('/contact/info');

    $this->get('/contact/info')->assertOk()
        ->assertSee('action="'.route('contact.store').'"', false)
        ->assertSee('name="content"', false)
        ->assertSee('name="form_ts"', false);
});

it('stores a message and emails the office', function () {
    $this->post(route('contact.store'), contactFormPayload(['content' => '<b>Hello</b> <script>x</script>there']))
        ->assertRedirect(route('contact.index'))
        ->assertSessionHas('success');

    expect(Contact::sole())->name->toBe("Asha O'Brien")->contact_number->toBe('+91 98765 43210')->content->toBe('Hello xthere');

    $mail = sentMail()->sole();
    expect($mail->getTo()[0]->getAddress())->toBe('office@example.com')
        ->and($mail->getFrom()[0]->getAddress())->toBe('cms@example.com')
        ->and($mail->getHtmlBody())->toContain('Hello xthere', '+91 98765 43210');
});

it('keeps the message when the email cannot be sent', function () {
    Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('SMTP is down'));

    $this->post(route('contact.store'), contactFormPayload())->assertSessionHas('success');

    expect(Contact::count())->toBe(1);
});

it('rejects bad input and keeps what was typed', function (array $input, string $field) {
    $this->post(route('contact.store'), contactFormPayload($input))
        ->assertRedirect(route('contact.index'))
        ->assertSessionHasErrors($field)
        ->assertSessionHasInput('contact_number');

    expect(Contact::count())->toBe(0);
    expect(sentMail())->toBeEmpty();
})->with([
    'no name' => [['name' => ''], 'name'],
    'a bad address' => [['email' => 'nope'], 'email'],
    'a bad phone' => [['contact_number' => 'call me'], 'contact_number'],
    'only markup' => [['content' => '<p></p>'], 'content'],
    'a filled-in spam trap' => [['website_url' => 'http://spam.test'], 'website_url'],
    'no timestamp' => [['form_ts' => null], 'website_url'],
    'a forged timestamp' => [['form_ts' => '1'], 'website_url'],
]);

it('limits how often one visitor can post', function () {
    foreach (range(1, 5) as $ignored) {
        $this->post(route('contact.store'), contactFormPayload())->assertRedirect();
    }

    $this->post(route('contact.store'), contactFormPayload())->assertTooManyRequests();
    expect(Contact::count())->toBe(5);
});
