<?php

namespace Modules\Directory\Livewire;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Modules\CmsPanel\Livewire\Concerns\ImportsFiles;
use Modules\CmsPanel\Livewire\ModuleSettingsForm;
use Modules\Directory\Repositories\DirectoryCountryRepository;

/**
 * The countries the shop allows, and the files with countries, states and cities.
 */
class CountriesForm extends ModuleSettingsForm
{
    use ImportsFiles;

    protected static string $routePrefix = 'admin.country';

    protected static string $repository = DirectoryCountryRepository::class;

    protected static array $routes = [
        'country_import' => 'admin.country.import',
        'country_export' => 'admin.country.export',
        'country_sample' => 'admin.country.importSample',
        'state_import' => 'admin.state.import',
        'state_export' => 'admin.state.export',
        'state_sample' => 'admin.state.importSample',
        'city_import' => 'admin.city.import',
        'city_export' => 'admin.city.export',
        'city_sample' => 'admin.city.importSample',
    ];

    public static function modelLabel(): string
    {
        return trans('directory::country.titles.country');
    }

    protected function fields(): array
    {
        return [
            $this->fileSection('country')->schema([
                Select::make('country')
                    ->label(trans('directory::country.labels.country'))
                    ->options(fn (): array => static::repository()->getCountryOptions())
                    ->multiple()
                    ->searchable()
                    ->required(),
            ]),
            $this->fileSection('state'),
            $this->fileSection('city'),
        ];
    }

    protected function values(): array
    {
        return ['country' => static::repository()->getAllowedCountriesCode()];
    }

    private function fileSection(string $entity): Section
    {
        $sample = Action::make($entity.'_sample')
            ->label(trans('directory::country.buttons.import_sample'))
            ->color('gray')
            ->url(static::routeUrl($entity.'_sample'));

        return Section::make(trans('directory::country.titles.'.$entity))
            ->key($entity.'_files')
            ->headerActions([
                $this->importAction(
                    $entity.'_import',
                    $entity.'_import_file',
                    settings('directory', 'import_country_type'),
                    settings('directory', 'max_upload_size'),
                )
                    ->label(trans('directory::country.buttons.import_'.$entity))
                    ->extraModalFooterActions([$sample]),
                Action::make($entity.'_export')
                    ->label(trans('directory::country.buttons.export'))
                    ->color('gray')
                    ->visible(static::allows($entity.'_export'))
                    ->url(static::routeUrl($entity.'_export')),
            ])
            ->columnSpanFull();
    }
}
