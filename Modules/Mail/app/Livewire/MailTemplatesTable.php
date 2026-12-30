<?php

namespace Modules\Mail\Livewire;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Mail\Models\MailTemplate;
use Modules\Mail\Repositories\MailRepository;

class MailTemplatesTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.mail';

    protected static string $repository = MailRepository::class;

    protected static string $langPath = 'mail::mail.labels';

    public static function modelLabel(): string
    {
        return trans('mail::mail.titles.mail');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->textColumn('subject'),
            $this->textColumn('slug'),
            $this->textColumn('cc'),
            $this->textColumn('bcc'),
            $this->textColumn('body'),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function recordActions(): array
    {
        return [
            Action::make('preview')
                ->label(trans('core::core.labels.preview'))
                ->icon(Heroicon::Eye)
                ->color('gray')
                ->visible(fn (): bool => static::allows('preview'))
                ->url(fn (MailTemplate $record): ?string => static::routeUrl('preview', $record), shouldOpenInNewTab: true),
            ...parent::recordActions(),
        ];
    }
}
