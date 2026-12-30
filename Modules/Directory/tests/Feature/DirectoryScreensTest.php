<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Directory\Livewire\CountriesForm;
use Modules\Directory\Livewire\CurrencyRatesForm;
use Modules\Directory\Livewire\CurrencySetupForm;
use Modules\Directory\Livewire\CurrencySymbolsForm;
use Modules\Directory\Models\DirectoryCountry;
use Modules\Directory\Models\DirectoryCurrencyRate;
use Modules\Directory\Models\DirectoryCurrencySetup;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Directory/database/migrations', 'Modules/Language/database/migrations');
});

function sampleCurrencies(): void
{
    foreach (['SGD' => 'Singapore Dollar', 'USD' => 'U.S. Dollar', 'INR' => 'Indian Rupee'] as $code => $label) {
        sampleRow('directory_currency_setup', [
            'code' => $code, 'label' => $label, 'symbol' => $code,
            'is_allowed_currency' => $code === 'INR' ? 2 : 1,
            'is_base_currency' => $code === 'SGD' ? 1 : 2,
            'is_display_currency' => $code === 'SGD' ? 1 : 2,
        ]);
    }
}

it('opens on the classic urls', function (string $route, array $forms) {
    sampleCurrencies();
    actingAsFullAdmin();

    $response = $this->get(route($route))->assertSuccessful();

    foreach ($forms as $form) {
        $response->assertSeeLivewire($form);
    }
})->with([
    'countries' => ['admin.country.index', [CountriesForm::class]],
    'currencies' => ['admin.directory.index', [CurrencySetupForm::class, CurrencySymbolsForm::class, CurrencyRatesForm::class]],
]);

it('needs the permission of the classic page', function (string $form) {
    actingAsModuleAdmin(['admin.dashboard.index']);

    Livewire::test($form)->assertForbidden();
})->with([CountriesForm::class, CurrencySetupForm::class, CurrencySymbolsForm::class, CurrencyRatesForm::class]);

it('saves the allowed countries', function () {
    foreach (['SG' => 1, 'IN' => 1, 'US' => 2] as $code => $isAllowed) {
        $id = sampleRow('directory_country', ['code' => $code, 'is_allowed_country' => $isAllowed]);
        sampleRow('directory_country_translation', ['directory_country_id' => $id, 'name' => $code, 'locale' => 'en']);
    }
    actingAsFullAdmin();

    Livewire::test(CountriesForm::class)
        ->assertSchemaStateSet(['country' => ['SG', 'IN']])
        ->fillForm(['country' => ['SG', 'US']])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.country.index'));

    expect(DirectoryCountry::where('is_allowed_country', 1)->pluck('code')->all())->toBe(['SG', 'US']);
});

it('imports files with the messages of the classic page', function (string $entity) {
    actingAsFullAdmin();
    $contents = Excel::raw(new class implements FromArray
    {
        public function array(): array
        {
            return [['Wrong heading'], ['value']];
        }
    }, ExcelWriter::XLSX);
    $action = TestAction::make($entity.'_import')->schemaComponent($entity.'_files');

    Livewire::test(CountriesForm::class)
        ->callAction($action, ['file' => UploadedFile::fake()->createWithContent('import.xlsx', $contents)])
        ->assertHasNoFormErrors()
        ->assertNotified(trans('core::core.import_xlsx_modal.mentioned_headers'));

    Livewire::test(CountriesForm::class)
        ->callAction($action, ['file' => UploadedFile::fake()->create('import.txt')])
        ->assertHasFormErrors(['file']);
})->with(['country', 'state', 'city']);

it('links the exports only for admins who may use them', function () {
    actingAsModuleAdmin(['admin.country.index', 'admin.state.export']);

    Livewire::test(CountriesForm::class)
        ->assertDontSee(trans('core::core.buttons.save'))
        ->assertActionDoesNotExist(TestAction::make('country_export')->schemaComponent('country_files'))
        ->assertActionDoesNotExist(TestAction::make('country_import')->schemaComponent('country_files'))
        ->assertActionHasUrl(TestAction::make('state_export')->schemaComponent('state_files'), route('admin.state.export'));
});

it('saves the currencies', function () {
    sampleCurrencies();
    actingAsFullAdmin();

    Livewire::test(CurrencySetupForm::class)
        ->assertSchemaStateSet([
            'currency' => ['Singapore Dollar', 'U.S. Dollar'],
            'base_currency' => 'Singapore Dollar',
            'display_currency' => 'Singapore Dollar',
        ])
        ->set('data.currency', ['U.S. Dollar', 'Indian Rupee'])
        ->assertSchemaStateSet(['base_currency' => null, 'display_currency' => null])
        ->fillForm(['base_currency' => 'U.S. Dollar', 'display_currency' => 'Indian Rupee'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.directory.index'));

    $codes = fn (string $column): array => DirectoryCurrencySetup::where($column, 1)->pluck('code')->all();

    expect($codes('is_allowed_currency'))->toBe(['USD', 'INR'])
        ->and($codes('is_base_currency'))->toBe(['USD'])
        ->and($codes('is_display_currency'))->toBe(['INR']);
});

it('saves the symbols and rates of the allowed currencies', function () {
    sampleCurrencies();
    actingAsFullAdmin();

    Livewire::test(CurrencySymbolsForm::class)
        ->fillForm(['currency_1' => 'S$', 'currency_2' => '$'])
        ->call('save')
        ->assertHasNoErrors();
    Livewire::test(CurrencyRatesForm::class)->fillForm(['USD' => '0'])->call('save')->assertHasFormErrors(['USD']);
    Livewire::test(CurrencyRatesForm::class)->fillForm(['USD' => '0.75'])->call('save')->assertHasNoErrors();

    expect(DirectoryCurrencySetup::pluck('symbol', 'code')->all())->toBe(['SGD' => 'S$', 'USD' => '$', 'INR' => 'INR'])
        ->and(DirectoryCurrencyRate::sole()->only('currency_from', 'currency_to', 'rate'))
        ->toEqual(['currency_from' => 'SGD', 'currency_to' => 'USD', 'rate' => 0.75]);
});
