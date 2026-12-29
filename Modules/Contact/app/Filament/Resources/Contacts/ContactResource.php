<?php

namespace Modules\Contact\Filament\Resources\Contacts;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\CmsPanel\Filament\Resources\ModuleResource;
use Modules\Contact\Filament\Resources\Contacts\Pages\EditContact;
use Modules\Contact\Filament\Resources\Contacts\Pages\ListContacts;
use Modules\Contact\Filament\Resources\Contacts\Pages\ViewContact;
use Modules\Contact\Models\Contact;
use Modules\Contact\Repositories\ContactRepository;

class ContactResource extends ModuleResource
{
    protected static ?string $model = Contact::class;

    protected static string $permissionPrefix = 'admin.contact';

    protected static string $repository = ContactRepository::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getModelLabel(): string
    {
        return trans('contact::contact.titles.contact');
    }

    public static function getPluralModelLabel(): string
    {
        return trans('contact::contact.titles.contacts');
    }

    /**
     * The rules mirror Modules\Contact\Http\Requests\UpdateRequest.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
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
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label(trans('contact::contact.labels.name')),
            TextEntry::make('email')->label(trans('contact::contact.labels.email')),
            TextEntry::make('contact_number')->label(trans('contact::contact.labels.contact_number')),
            TextEntry::make('created_at')
                ->label(trans('contact::contact.labels.created_at'))
                ->dateTime(getGridDateFormat())
                ->timezone(fn (): ?string => settings('core', 'timezone')),
            TextEntry::make('content')
                ->label(trans('contact::contact.labels.content'))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label(trans('contact::contact.labels.id'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(trans('contact::contact.labels.customer_name'))
                    ->limit(40)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(trans('contact::contact.labels.email'))
                    ->limit(40)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('contact_number')
                    ->label(trans('contact::contact.labels.contact_number'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(trans('contact::contact.labels.created_at'))
                    ->dateTime(getGridDateFormat())
                    ->timezone(fn (): ?string => settings('core', 'timezone'))
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                static::deleteAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    static::deleteBulkAction(),
                ]),
            ]);
    }

    /**
     * No create page: enquiries come from the public form, as in the classic admin.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListContacts::route('/'),
            'view' => ViewContact::route('/{record}'),
            'edit' => EditContact::route('/{record}/edit'),
        ];
    }
}
