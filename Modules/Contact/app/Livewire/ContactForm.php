<?php

namespace Modules\Contact\Livewire;

use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Contact\Filament\Resources\Contacts\ContactResource;

class ContactForm extends ModuleForm
{
    protected static string $resource = ContactResource::class;

    protected function getSavedMessage(): string
    {
        return trans('contact::contact.messages.updated_success');
    }

    protected function getDeletedMessage(): string
    {
        return trans('contact::contact.messages.deleted_success');
    }
}
