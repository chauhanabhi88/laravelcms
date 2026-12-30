<?php

namespace Modules\Mail\Livewire;

use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Mail\Repositories\MailLogRepository;

class MailLogsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.mail_log';

    protected static string $repository = MailLogRepository::class;

    protected static string $langPath = 'mail::mail.labels';

    public static function modelLabel(): string
    {
        return trans('mail::mail_log.titles.mail_log');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('from_email'),
            $this->textColumn('from_name'),
            $this->textColumn('to_email'),
            $this->textColumn('to_name'),
            $this->textColumn('cc'),
            $this->textColumn('bcc'),
            $this->textColumn('subject'),
            $this->textColumn('body'),
            $this->textColumn('exception'),
            $this->textColumn('status'),
            $this->dateColumn('created_at'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request);
    }
}
