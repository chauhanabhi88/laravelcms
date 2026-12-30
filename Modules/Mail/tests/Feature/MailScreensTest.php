<?php

use Livewire\Livewire;
use Modules\Mail\Livewire\MailTemplateForm;
use Modules\Mail\Models\MailTemplate;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();
});

it('creates a template and keeps the html of its body', function () {
    actingAsFullAdmin();

    Livewire::test(MailTemplateForm::class)
        ->set('data.name', 'Order shipped')
        ->assertSchemaStateSet(['slug' => 'order-shipped'])
        ->fillForm(['subject' => 'On its way', 'body' => '<p>Dear ##name##</p>', 'status' => true])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.mail.index'));

    expect(MailTemplate::sole()->only('name', 'slug', 'body', 'status'))
        ->toEqual(['name' => 'Order shipped', 'slug' => 'order-shipped', 'body' => '<p>Dear ##name##</p>', 'status' => 1]);
});

it('leaves the slug of a stored template alone and lists its placeholders', function () {
    sampleRow('mail_templates', ['slug' => 'contact-us-inquiry']);
    actingAsFullAdmin();

    Livewire::test(MailTemplateForm::class, ['recordId' => 1])
        ->assertSee('##question##')
        ->assertSee('##app_name##')
        ->set('data.name', 'Renamed')
        ->assertSchemaStateSet(['slug' => 'contact-us-inquiry']);
});

it('saves and opens the preview', function () {
    sampleRow('mail_templates');
    actingAsFullAdmin();

    Livewire::test(MailTemplateForm::class, ['recordId' => 1])
        ->fillForm(['subject' => 'Changed'])
        ->callAction('preview')
        ->assertNoRedirect()
        ->assertNotified(trans('mail::mail.messages.updated_success'));

    expect(MailTemplate::sole()->subject)->toBe('Changed');
});

it('offers the preview only with its permission', function () {
    sampleRow('mail_templates');
    actingAsModuleAdmin(['admin.mail.edit']);

    Livewire::test(MailTemplateForm::class, ['recordId' => 1])->assertActionHidden('preview');
});
