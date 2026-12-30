<?php

namespace Modules\ImportReport\Livewire;

use Filament\Actions\Action;
use Filament\Schemas\Components\Section;
use Modules\CmsPanel\Livewire\Concerns\ImportsFiles;
use Modules\CmsPanel\Livewire\ModuleSettingsForm;
use Modules\ImportReport\Repositories\ImportReportRepository;

/**
 * Uploads the two files the report is made of, and downloads the report. It has nothing to save.
 */
class ImportReportForm extends ModuleSettingsForm
{
    use ImportsFiles;

    protected static string $routePrefix = 'admin.importreport';

    protected static string $repository = ImportReportRepository::class;

    public static function modelLabel(): string
    {
        return trans('importreport::importreport.titles.importreport');
    }

    protected function fields(): array
    {
        $size = min((int) ini_get('upload_max_filesize'), (int) ini_get('post_max_size'));

        return [
            Section::make(static::modelLabel())
                ->key('files')
                ->headerActions([
                    $this->importAction('import_competitor_mapping', 'competitorMapping', 'csv', (string) $size)
                        ->label(trans('importreport::importreport.labels.import_competitor_mapping')),
                    $this->importAction('prisync_vertical_report', 'prisyncverticalreport', 'csv', (string) $size)
                        ->label(trans('importreport::importreport.labels.prisync_vertical_report')),
                    Action::make('export')
                        ->label(trans('importreport::importreport.buttons.export'))
                        ->visible(static::allows('export'))
                        ->url(static::routeUrl('export'))
                        ->postToUrl(),
                ])
                ->columnSpanFull(),
        ];
    }

    protected function values(): array
    {
        return [];
    }
}
