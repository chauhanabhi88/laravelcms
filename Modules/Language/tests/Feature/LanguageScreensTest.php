<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\CmsPanel\Support\ClassicResult;
use Modules\CmsPanel\Support\ClassicRoute;
use Modules\Language\Livewire\LanguageForm;
use Modules\Language\Livewire\LanguagesTable;
use Modules\Language\Livewire\TranslationsTable;
use Modules\Language\Models\Language;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();
});

it('makes another language the default', function () {
    actingAsFullAdmin();

    $this->get(route('admin.language.edit', 2))->assertSuccessful()->assertSeeLivewire(LanguageForm::class);

    Livewire::test(LanguageForm::class, ['recordId' => 2])
        ->assertSchemaStateSet(['title' => 'Hindi', 'locale' => 'hi', 'is_default' => 2, 'status' => true])
        ->fillForm(['is_default' => 1])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(Language::orderBy('id')->pluck('is_default')->all())->toEqual([2, 1]);
});

it('keeps a default language and tells why', function () {
    actingAsFullAdmin();

    Livewire::test(LanguageForm::class, ['recordId' => 1])
        ->fillForm(['title' => 'British English', 'is_default' => 2])
        ->call('save')
        ->assertNotified(trans('language::language.messages.is_defalut_value'))
        ->assertNoRedirect()
        ->assertSchemaStateSet(['title' => 'British English']);

    expect(Language::find(1)->only('title', 'is_default'))->toEqual(['title' => 'English', 'is_default' => 1]);
});

it('posts the import file to the classic action', function () {
    actingAsFullAdmin();
    $classic = Mockery::mock(app(ClassicRoute::class))->makePartial();
    $classic->shouldReceive('run')->once()
        ->withArgs(fn (string $name, array $input): bool => $name === 'admin.language.import' && $input['import_file']->getClientOriginalName() === 'texts.xlsx')
        ->andReturn(new ClassicResult(true, 'Imported'));
    $this->instance(ClassicRoute::class, $classic);

    Livewire::test(LanguagesTable::class)
        ->callAction(TestAction::make('import')->table(), ['file' => UploadedFile::fake()->create('texts.xlsx', 1)])
        ->assertHasNoFormErrors()
        ->assertNotified('Imported');
});

it('downloads the export of the chosen side', function () {
    actingAsFullAdmin();

    Livewire::test(LanguagesTable::class)
        ->callAction(TestAction::make('exportTranslations')->table(), ['options' => ['1']])
        ->assertRedirect(route('admin.language.exporttranslation', ['options' => ['1']]));
});

it('lists the texts of a module and finds one', function () {
    actingAsFullAdmin();

    $this->get(route('admin.translation.index', ['moduleName' => 'contact']))
        ->assertSuccessful()
        ->assertSeeLivewire(TranslationsTable::class)
        ->assertSee('contact::contact.');

    Livewire::test(TranslationsTable::class)
        ->assertCountTableRecords(0)
        ->filterTable('module', 'language')
        ->searchTable('There should be a default language')
        ->assertCountTableRecords(1)
        ->assertSee('language::language.messages.is_defalut_value');
});

it('saves a text through the classic action', function () {
    actingAsFullAdmin();
    $key = 'language::language.messages.is_defalut_value';
    $classic = Mockery::mock(app(ClassicRoute::class))->makePartial();
    $classic->shouldReceive('run')->once()
        ->with('admin.translation.update', ['locale' => 'hi', 'key' => $key, 'value' => 'Ek bhasha'], [])
        ->andReturn(new ClassicResult(true, 'success'));
    $this->instance(ClassicRoute::class, $classic);

    Livewire::test(TranslationsTable::class, ['module' => 'language'])
        ->searchTable('There should be a default language')
        ->call('updateTableColumnState', 'hi', $key, 'Ek bhasha')
        ->assertNotNotified();
});
