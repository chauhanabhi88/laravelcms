<?php

namespace Modules\Column\Livewire;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Arr;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Column\Repositories\ColumnRepository;

class ColumnForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.column';

    protected static string $repository = ColumnRepository::class;

    protected static ?string $inputKey = 'column';

    public static function modelLabel(): string
    {
        return trans('column::column.titles.column');
    }

    protected function fields(): array
    {
        $yesNoOptions = static::repository()->getYesNoOptions();

        return [
            TextInput::make('name')
                ->label(trans('column::column.labels.name'))
                ->required()
                ->minLength(2)
                ->maxLength(255),
            TextInput::make('code')
                ->label(trans('column::column.labels.code'))
                ->required()
                ->maxLength(255),
            TextInput::make('description')
                ->label(trans('column::column.labels.description'))
                ->required(),
            TextInput::make('sort_order')
                ->label(trans('column::column.labels.sort_order'))
                ->numeric()
                ->default(999)
                ->required(),
            Select::make('is_default')
                ->label(trans('column::column.labels.is_default'))
                ->options($yesNoOptions)
                ->required(),
            Select::make('is_sortable')
                ->label(trans('column::column.labels.is_sortable'))
                ->options($yesNoOptions)
                ->required(),
            Select::make('menu_id')
                ->label(trans('column::column.labels.menu'))
                ->options(fn (): array => Arr::except(static::repository()->getMenuOptions(), ['']))
                ->searchable()
                ->required(),
        ];
    }
}
