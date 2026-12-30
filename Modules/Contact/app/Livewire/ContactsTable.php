<?php

namespace Modules\Contact\Livewire;

use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Contact\Repositories\ContactRepository;

class ContactsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.contact';

    protected static string $repository = ContactRepository::class;

    protected static string $langPath = 'contact::contact.labels';

    public static function modelLabel(): string
    {
        return trans('contact::contact.titles.contact');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->textColumn('email'),
            $this->textColumn('contact_number'),
            $this->dateColumn('created_at'),
        ];
    }

    /**
     * No "create": enquiries come from the public form.
     */
    protected function toolbarActions(): array
    {
        return [$this->exportAction()];
    }
}
