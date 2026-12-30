<?php

namespace Modules\Directory\Livewire;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Modules\CmsPanel\Livewire\ModuleSettingsForm;
use Modules\Directory\Repositories\DirectoryCurrencySetupRepository;

class CurrencySetupForm extends ModuleSettingsForm
{
    protected static string $routePrefix = 'admin.directory';

    protected static string $repository = DirectoryCurrencySetupRepository::class;

    protected static ?string $inputKey = 'currencySetup';

    public static function modelLabel(): string
    {
        return trans('directory::directory.titles.currency_setup');
    }

    protected function fields(): array
    {
        return [
            Section::make(static::modelLabel())
                ->schema([
                    Select::make('currency')
                        ->label(trans('directory::directory.labels.allowed_currencies'))
                        ->options(fn (): array => static::repository()->getCurrencyOptions())
                        ->multiple()
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set, array $state): void {
                            foreach (['base_currency', 'display_currency'] as $field) {
                                if (! in_array($get($field), $state, true)) {
                                    $set($field, null);
                                }
                            }
                        })
                        ->columnSpanFull(),
                    $this->allowedCurrencyField('base_currency', 'base_currency'),
                    $this->allowedCurrencyField('display_currency', 'default_display_currency'),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    protected function values(): array
    {
        return [
            'currency' => static::repository()->getAllowedCurrencies(),
            'base_currency' => static::repository()->getBaseCurrency()?->label,
            'display_currency' => static::repository()->getDisplayCurrency()?->label,
        ];
    }

    private function allowedCurrencyField(string $name, string $label): Select
    {
        return Select::make($name)
            ->label(trans('directory::directory.labels.'.$label))
            ->options(fn (Get $get): array => array_combine($get('currency') ?? [], $get('currency') ?? []))
            ->required();
    }
}
