<?php

namespace Modules\Language\Livewire;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Language\Repositories\LanguageRepository;

class LanguageForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.language';

    protected static string $repository = LanguageRepository::class;

    protected static ?string $inputKey = 'language';

    public static function modelLabel(): string
    {
        return trans('language::language.titles.language');
    }

    protected function fields(): array
    {
        return [
            TextInput::make('title')
                ->label(trans('language::language.labels.title'))
                ->required()
                ->maxLength(255),
            TextInput::make('locale')
                ->label(trans('language::language.labels.locale'))
                ->required()
                ->maxLength(255),
            Select::make('is_default')
                ->label(trans('language::language.labels.is_default'))
                ->options(static::repository()->getYesNoOptions())
                ->required(),
            StatusToggle::make('status')->label(trans('language::language.labels.status')),
        ];
    }
}
