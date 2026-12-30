<?php

namespace Modules\Customer\Livewire\Concerns;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

trait HasAddressFields
{
    /**
     * @return list<Component>
     */
    protected function addressFields(): array
    {
        return [
            Textarea::make('street_name')
                ->label(trans('customer::customer.labels.street_name'))
                ->required()
                ->rows(3)
                ->columnSpanFull(),
            TextInput::make('building')
                ->label(trans('customer::customer.labels.building'))
                ->required()
                ->maxLength(255),
            TextInput::make('unit_no')
                ->label(trans('customer::customer.labels.unit_no'))
                ->required()
                ->maxLength(255),
            TextInput::make('postal_code')
                ->label(trans('customer::customer.labels.postal_code'))
                ->required()
                ->rule('numeric'),
            TextInput::make('tag')
                ->label(trans('customer::customer.labels.tag'))
                ->required()
                ->maxLength(255),
        ];
    }
}
