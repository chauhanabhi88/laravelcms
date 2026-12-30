<?php

namespace Modules\Customer\Livewire;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Customer\Livewire\Concerns\HasAddressFields;
use Modules\Customer\Repositories\CustomerRepository;

class CustomerForm extends ModuleForm
{
    use HasAddressFields;

    protected static string $routePrefix = 'admin.customer';

    protected static string $repository = CustomerRepository::class;

    protected static ?string $inputKey = 'customer';

    public static function modelLabel(): string
    {
        return trans('customer::customer.titles.customers');
    }

    protected function recordTitle(Model $record): string
    {
        return $record->first_name.' '.$record->last_name;
    }

    protected function fields(): array
    {
        return [
            $this->nameField('first_name'),
            $this->nameField('last_name'),
            $this->emailField(),
            TextInput::make('contact_number')
                ->label(trans('customer::customer.labels.contact_number'))
                ->required()
                ->regex('/^[+\d]{8,10}$/'),
            $this->imageField('profile_picture', 'customer')
                ->label(trans('customer::customer.labels.profile_image')),
            StatusToggle::make('status')->label(trans('customer::customer.labels.status')),
            ...$this->passwordFields('customer::customer.labels'),
            // More addresses can be added once the customer exists.
            Section::make(trans('customer::customer.titles.address'))
                ->visible($this->isNew())
                ->statePath('address')
                ->schema($this->addressFields())
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    protected function formData(Model $record): array
    {
        return [
            ...$record->only(['first_name', 'last_name', 'email', 'contact_number', 'status']),
            'profile_picture' => $this->storedImage($record->profile_picture, 'customer'),
        ];
    }

    protected function input(array $data): array
    {
        $data = $this->imageInput($data, 'profile_picture', 'customer', 'remove_profile_picture');
        $outside = ['profile_picture', 'remove_profile_picture', 'password', 'password_confirmation', 'address'];

        return [...parent::input(Arr::except($data, $outside)), ...Arr::only($data, $outside)];
    }

    private function nameField(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(trans('customer::customer.labels.'.$name))
            ->required()
            ->maxLength(255)
            ->regex('/^[A-Za-z\s]+$/');
    }

    private function emailField(): TextInput
    {
        $field = TextInput::make('email')
            ->label(trans('customer::customer.labels.email'))
            ->email()
            ->required()
            ->maxLength(255);

        if ($this->isNew() || settings('core', 'email_verification') != config('core.yes')) {
            return $field;
        }

        $isVerified = $this->getRecord()->email_verified_at !== null;

        return $field
            ->suffixIcon(Heroicon::CheckCircle)
            ->suffixIconColor($isVerified ? 'success' : 'gray')
            ->helperText(trans('customer::customer.labels.'.($isVerified ? 'email_verified' : 'email_unverified')));
    }
}
