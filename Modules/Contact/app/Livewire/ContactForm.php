<?php

namespace Modules\Contact\Livewire;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Contact\Repositories\ContactRepository;

class ContactForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.contact';

    protected static string $repository = ContactRepository::class;

    protected static ?string $inputKey = 'contact';

    public static function modelLabel(): string
    {
        return trans('contact::contact.titles.contact');
    }

    protected function fields(): array
    {
        return [
            TextInput::make('name')
                ->label(trans('contact::contact.labels.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(trans('contact::contact.labels.email'))
                ->email()
                ->required()
                ->maxLength(255),
            TextInput::make('contact_number')
                ->label(trans('contact::contact.labels.contact_number'))
                ->maxLength(20),
            Textarea::make('content')
                ->label(trans('contact::contact.labels.content'))
                ->rows(6)
                ->columnSpanFull(),
        ];
    }
}
