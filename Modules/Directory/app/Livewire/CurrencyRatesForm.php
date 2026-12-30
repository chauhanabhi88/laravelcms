<?php

namespace Modules\Directory\Livewire;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Modules\CmsPanel\Livewire\ModuleSettingsForm;
use Modules\Directory\Repositories\DirectoryCurrencyRateRepository;
use Modules\Directory\Repositories\DirectoryCurrencySetupRepository;

/**
 * What one unit of the base currency is worth in the other allowed ones.
 */
class CurrencyRatesForm extends ModuleSettingsForm
{
    protected static string $routePrefix = 'admin.directory';

    protected static string $repository = DirectoryCurrencyRateRepository::class;

    protected static ?string $inputKey = 'rate';

    public static function modelLabel(): string
    {
        return trans('directory::directory.titles.currency_rate');
    }

    protected function fields(): array
    {
        $base = app(DirectoryCurrencySetupRepository::class)->getBaseCurrency()?->code;

        return [
            Section::make(static::modelLabel())
                ->schema(array_map(
                    fn (string $code): TextInput => TextInput::make($code)
                        ->label($code)
                        ->prefix("1 {$base} =")
                        ->required()
                        ->rules(['numeric', 'not_in:0']),
                    array_keys($this->values()),
                ))
                ->columns(3)
                ->columnSpanFull(),
        ];
    }

    protected function values(): array
    {
        return static::repository()->getAllowedCurrenciesRate();
    }
}
