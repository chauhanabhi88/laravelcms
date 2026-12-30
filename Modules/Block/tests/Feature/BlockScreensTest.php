<?php

use Filament\Actions\DeleteAction;
use Livewire\Livewire;
use Modules\Block\Livewire\BlockForm;
use Modules\Block\Livewire\BlocksTable;
use Modules\Block\Models\Block;
use Tests\TestCase;

uses(TestCase::class);

const HINDI_BLOCK = ['hi.title' => 'Ghar', 'hi.content' => 'Namaste'];

beforeEach(function () {
    migrateAllModules();
});

it('creates a block through the classic action', function () {
    actingAsFullAdmin();

    Livewire::test(BlockForm::class)
        ->fillForm([...HINDI_BLOCK, 'en.content' => '<p>Welcome</p>', 'is_enabled' => true])
        ->set('data.en.title', 'Home banner')
        ->assertSchemaStateSet(['slug' => 'home-banner'])
        ->fillForm(['en.title' => 'Home <b>banner</b>', 'slug' => 'home-banner'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.block.index'));

    $block = Block::sole();
    $translations = $block->translations->keyBy('locale');

    expect($block->only('slug', 'is_enabled'))->toEqual(['slug' => 'home-banner', 'is_enabled' => 1])
        // Only the content may hold HTML.
        ->and($translations['en']->only('title', 'content'))->toBe(['title' => 'Home banner', 'content' => '<p>Welcome</p>'])
        ->and($translations['hi']->title)->toBe('Ghar');
});

it('stays on a new block after "save and continue"', function () {
    actingAsFullAdmin();

    Livewire::test(BlockForm::class)
        ->fillForm([...HINDI_BLOCK, 'en.title' => 'Home', 'en.content' => 'Welcome', 'slug' => 'home'])
        ->call('saveAndContinue')
        ->assertRedirect(route('admin.block.edit', Block::sole()->id));

    expect(Block::sole()->is_enabled)->toEqual(config('core.disabled'));
});

it('shows the errors of the form request at their field', function () {
    sampleRow('cms_block', ['slug' => 'taken']);
    actingAsFullAdmin();

    Livewire::test(BlockForm::class)
        ->fillForm([...HINDI_BLOCK, 'en.title' => '', 'en.content' => 'Welcome', 'slug' => 'taken'])
        ->call('save')
        ->assertHasFormErrors(['en.title' => 'required'])
        ->fillForm(['en.title' => 'Home', 'slug' => 'taken'])
        ->call('save')
        ->assertHasFormErrors(['slug'])
        ->assertNoRedirect();

    expect(Block::count())->toBe(1);
});

it('opens a new block with the create permission only', function () {
    actingAsModuleAdmin(['admin.block.create']);

    Livewire::test(BlockForm::class)->assertSuccessful()->assertActionHidden(DeleteAction::class);
    Livewire::test(BlockForm::class, ['recordId' => 1])->assertForbidden();
});

it('switches a block on and off in the list', function () {
    sampleRow('cms_block');
    sampleRow('cms_block_translation');
    actingAsFullAdmin();

    $table = Livewire::test(BlocksTable::class);

    $table->call('updateTableColumnState', 'toggle_is_enabled', '1', false)->assertNotified();
    expect(Block::sole()->is_enabled)->toEqual(config('core.disabled'));

    $table->call('updateTableColumnState', 'toggle_is_enabled', '1', true);
    expect(Block::sole()->is_enabled)->toEqual(config('core.enabled'));
});
