<?php

namespace Modules\Contact\Filament\Resources\Contacts\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Contact\Filament\Resources\Contacts\ContactResource;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;
}
