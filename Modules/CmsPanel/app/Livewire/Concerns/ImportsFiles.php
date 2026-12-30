<?php

namespace Modules\CmsPanel\Livewire\Concerns;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Modules\CmsPanel\Support\ClassicResult;

/**
 * The "Import" button of the classic pages: a dialog that posts a file.
 */
trait ImportsFiles
{
    /**
     * @param  string  $name  the classic action, for example "import"
     * @param  string  $input  the file field of the classic form
     * @param  string|null  $types  allowed file extensions, separated by commas
     */
    protected function importAction(string $name, string $input, ?string $types = null, ?string $size = null): Action
    {
        $types = $types ?: 'xlsx';

        return Action::make($name)
            ->label(trans('core::core.buttons.import'))
            ->color('gray')
            ->visible(fn (): bool => static::allows($name))
            ->modalSubmitActionLabel(trans('core::core.buttons.import'))
            ->schema([
                FileUpload::make('file')
                    ->label(trans('core::core.labels.choose_file'))
                    ->required()
                    ->storeFiles(false)
                    ->rule('extensions:'.str_replace(' ', '', $types))
                    ->helperText(new HtmlString(collect([
                        trans('core::core.image-note.file-type', ['file_type' => $types]),
                        $size ? trans('core::core.image-note.max-size', ['size' => $size]) : null,
                    ])->filter()->map(e(...))->implode('<br>'))),
            ])
            ->action(function (Action $action, array $data) use ($name, $input): void {
                try {
                    $result = $this->runClassic($name, [$input => $data['file']]);
                } catch (ValidationException $exception) {
                    // A file with the right extension but other contents.
                    $this->notify(new ClassicResult(false, $exception->getMessage()));
                    $action->halt();
                }

                $message = $result->message ?: ($result->successful ? trans('core::core.import_xlsx_modal.imported') : null);
                $this->notify(new ClassicResult($result->successful, $message));
            });
    }
}
