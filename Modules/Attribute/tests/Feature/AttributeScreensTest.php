<?php

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Attribute\Livewire\AttributeForm;
use Modules\Attribute\Models\Attribute;
use Modules\Attribute\Models\AttributeOption;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();

    $this->disk = fakeUploads();
});

/**
 * @param  array<string, mixed>  $values
 * @return array<string, mixed>
 */
function attributeOption(string $name, array $values = []): array
{
    return ['en' => ['name' => $name], 'hi' => ['name' => $name], 'sort_order' => 1, 'image' => null, ...$values];
}

it('creates a text attribute without options', function () {
    actingAsFullAdmin();

    Livewire::test(AttributeForm::class)
        ->fillForm(['en.name' => 'Size', 'hi.name' => 'Size', 'code' => 'size', 'input_type' => 'textbox', 'is_required' => 1])
        ->assertFormFieldHidden('options')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.attribute.index'));

    expect(Attribute::sole()->only('code', 'input_type', 'is_required'))
        ->toEqual(['code' => 'size', 'input_type' => 'textbox', 'is_required' => 1])
        ->and(AttributeOption::count())->toBe(0);
});

it('creates the options of a select attribute', function () {
    actingAsFullAdmin();

    Livewire::test(AttributeForm::class)
        ->fillForm(['en.name' => 'Color', 'hi.name' => 'Color', 'code' => 'color', 'input_type' => 'select', 'is_required' => 2, 'custom_value' => true])
        ->fillForm([
            'options' => [
                'a' => attributeOption('Red', ['custom_option' => 'R']),
                'b' => attributeOption('Blue', ['custom_option' => 'B', 'sort_order' => 2, 'default' => true]),
            ],
        ])
        ->set('data.options.a.image', [UploadedFile::fake()->image('red.png')])
        ->set('data.options.b.image', [UploadedFile::fake()->image('blue.png')])
        ->call('save')
        ->assertHasNoErrors();

    $options = AttributeOption::orderBy('sort_order')->get();

    expect($options->map(fn (AttributeOption $option): array => [
        $option->translations->first()->name, $option->custom_option, (int) $option->default,
    ])->all())->toBe([['Red', 'R', 2], ['Blue', 'B', 1]]);
    $this->disk->assertExists('attribute/'.$options[0]->image);
});

it('changes, adds and deletes options', function () {
    $attribute = sampleRow('attribute', ['code' => 'color', 'input_type' => 'select', 'custom_value' => 2]);
    sampleRow('attribute_translation', ['attribute_id' => $attribute]);
    sampleRow('attribute_translation', ['attribute_id' => $attribute, 'locale' => 'hi']);

    foreach (['Red', 'Blue'] as $name) {
        $option = sampleRow('attribute_option', ['attribute_id' => $attribute, 'image' => $name.'.png', 'default' => 2, 'custom_option' => $name]);
        sampleRow('attribute_option_translation', ['option_id' => $option, 'attribute_option_id' => $option, 'name' => $name]);
        sampleRow('attribute_option_translation', ['option_id' => $option, 'attribute_option_id' => $option, 'name' => $name, 'locale' => 'hi']);
        $this->disk->put("attribute/{$name}.png", $name);
    }

    actingAsFullAdmin();

    $form = Livewire::test(AttributeForm::class, ['recordId' => $attribute]);
    $red = array_find_key($form->get('data.options'), fn (array $option): bool => $option['custom_option'] === 'Red');

    $form->set("data.options.{$red}.en.name", 'Dark red')
        ->set('data.options', [
            $red => $form->get("data.options.{$red}"),
            'new' => attributeOption('Green'),
        ])
        ->set('data.options.new.image', [UploadedFile::fake()->image('green.png')])
        ->call('save')
        ->assertHasNoErrors();

    expect(AttributeOption::all()->map(fn (AttributeOption $option): string => $option->translations->first()->name)->all())
        ->toBe(['Dark red', 'Green'])
        ->and(AttributeOption::first()->image)->toBe('Red.png');
});

it('shows a refused option image at its row', function () {
    actingAsFullAdmin();

    Livewire::test(AttributeForm::class)
        ->fillForm(['en.name' => 'Color', 'hi.name' => 'Color', 'code' => 'color', 'input_type' => 'select', 'is_required' => 2])
        ->fillForm(['options' => ['a' => attributeOption('Red'), 'b' => attributeOption('Blue')]])
        ->set('data.options.a.image', [UploadedFile::fake()->image('red.png')])
        ->set('data.options.b.image', [UploadedFile::fake()->image('blue.gif')])
        ->call('save')
        ->assertHasFormErrors(['options.b.image'])
        ->assertHasNoFormErrors(['options.a.image']);

    expect(Attribute::count())->toBe(0);
});
