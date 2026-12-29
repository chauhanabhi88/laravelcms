<?php

namespace Modules\Contact\Filament\Resources\Contacts\Pages;

use Modules\CmsPanel\Filament\Resources\Pages\EditModuleRecord;
use Modules\Contact\Filament\Resources\Contacts\ContactResource;

class EditContact extends EditModuleRecord
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ContactResource::deleteAction(),
        ];
    }
}
