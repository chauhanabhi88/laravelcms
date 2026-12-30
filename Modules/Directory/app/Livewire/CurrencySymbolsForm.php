<?php

namespace Modules\Directory\Livewire;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Collection;
use Modules\CmsPanel\Livewire\ModuleSettingsForm;
use Modules\Directory\Models\DirectoryCurrencySetup;
use Modules\Directory\Repositories\DirectoryCurrencySetupRepository;

class CurrencySymbolsForm extends ModuleSettingsForm
{
    protected static string $routePrefix = 'admin.directory';

    protected static string $repository = DirectoryCurrencySetupRepository::class;

    public static function modelLabel(): string
    {
        return trans('directory::directory.titles.currency_symbol');
    }

    protected function fields(): array
    {
        return [
            Section::make(static::modelLabel())
                ->schema($this->currencies()
                    ->map(fn (DirectoryCurrencySetup $currency): TextInput => TextInput::make('currency_'.$currency->id)
                        ->label($currency->label)
                        ->required())
                    ->all())
                ->columns(3)
                ->columnSpanFull(),
        ];
    }

    protected function values(): array
    {
        return $this->currencies()
            ->mapWithKeys(fn (DirectoryCurrencySetup $currency): array => ['currency_'.$currency->id => $currency->symbol])
            ->all();
    }

    /**
     * The classic form names the symbols after the label of their currency.
     */
    protected function input(array $data): array
    {
        return ['symbol' => $this->currencies()
            ->mapWithKeys(fn (DirectoryCurrencySetup $currency): array => [$currency->label => $data['currency_'.$currency->id]])
            ->all()];
    }

    /**
     * @return Collection<int, DirectoryCurrencySetup>
     */
    private function currencies(): Collection
    {
        return static::repository()->getAllowedCurrenciesRow();
    }
}
