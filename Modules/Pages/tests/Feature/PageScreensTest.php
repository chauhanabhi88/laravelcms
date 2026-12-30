<?php

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Pages\Livewire\PageForm;
use Modules\Pages\Livewire\PagesTable;
use Modules\Pages\Models\Pages;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();
});

it('creates a page and keeps the html of its body', function () {
    actingAsFullAdmin();

    Livewire::test(PageForm::class)
        ->set('data.en.title', 'About us')
        ->assertSchemaStateSet(['slug' => 'about-us'])
        ->fillForm([
            'hi.title' => 'Hamare bare mein',
            'hi.body' => '<p>Hum</p>',
            'hi.meta_title' => 'Hum',
            'en.body' => '<h2>Who we are</h2>',
            'en.meta_title' => 'About',
            'status' => true,
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.page.index'));

    $page = Pages::sole();

    expect($page->only('slug', 'status'))->toEqual(['slug' => 'about-us', 'status' => 1])
        ->and($page->translations->firstWhere('locale', 'en')->body)->toContain('<h2>Who we are</h2>');
});

it('links to the page on the website', function () {
    sampleRow('pages', ['slug' => 'about-us']);
    sampleRow('pages_translation');
    actingAsFullAdmin();

    Livewire::test(PagesTable::class)
        ->assertActionHasUrl(TestAction::make('preview')->table(Pages::sole()), url('about-us'));
});
