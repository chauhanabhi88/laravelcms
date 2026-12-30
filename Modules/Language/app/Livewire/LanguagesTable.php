<?php

namespace Modules\Language\Livewire;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\Concerns\ImportsFiles;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\CmsPanel\Support\ClassicRoute;
use Modules\Language\Repositories\LanguageRepository;

class LanguagesTable extends ModuleTable
{
    use ImportsFiles;

    protected static string $routePrefix = 'admin.language';

    protected static string $repository = LanguageRepository::class;

    protected static string $langPath = 'language::language.labels';

    public static function modelLabel(): string
    {
        return trans('language::language.titles.language');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('title'),
            $this->optionColumn('is_default', static::repository()->getYesNoOptions()),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->textColumn('locale'),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request, static::repository()->getStatusOptions(true), static::repository()->getYesNoOptions(true));
    }

    protected function recordActions(): array
    {
        return [EditAction::make()];
    }

    protected function toolbarActions(): array
    {
        return [
            $this->importAction('import', 'import_file', settings('core', 'import_translation_type'), settings('language', 'max_upload_size'))
                ->label(trans('core::core.buttons.import_translations')),
            $this->exportTranslationsAction(),
            ...parent::toolbarActions(),
        ];
    }

    private function exportTranslationsAction(): Action
    {
        return Action::make('exportTranslations')
            ->label(trans('core::core.buttons.export_translations'))
            ->color('gray')
            ->visible(fn (): bool => static::allows('exporttranslation'))
            ->modalSubmitActionLabel(trans('core::core.buttons.export'))
            ->schema([
                CheckboxList::make('options')
                    ->label(trans('language::language.labels.translation_side'))
                    ->options(static::repository()->getTranslationOptions())
                    ->required(),
            ])
            ->action(fn (array $data) => $this->redirect(
                app(ClassicRoute::class)->url(static::routeName('exporttranslation'), ['options' => $data['options']]),
            ));
    }
}
