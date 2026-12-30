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

it('edits a page beside its publishing and search listing settings', function () {
    sampleRow('pages', ['slug' => 'about-us', 'status' => 1]);
    sampleRow('pages_translation', ['locale' => 'en', 'title' => 'About us', 'meta_title' => 'About']);
    actingAsFullAdmin();

    Livewire::test(PageForm::class, ['recordId' => 1])
        ->assertSee([
            trans('pages::pages.labels.content'),
            trans('pages::pages.labels.publishing'),
            trans('pages::pages.labels.search_listing'),
        ])
        ->assertSchemaStateSet(['slug' => 'about-us', 'en.title' => 'About us', 'en.meta_title' => 'About'])
        ->assertActionVisible('viewPage')
        ->assertActionHasUrl('viewPage', url('about-us'));
});

it('offers no link to the website before the page exists', function () {
    actingAsFullAdmin();

    Livewire::test(PageForm::class)->assertActionHidden('viewPage');
});
