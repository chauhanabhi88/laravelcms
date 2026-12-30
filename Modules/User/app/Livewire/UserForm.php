<?php

namespace Modules\User\Livewire;

use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Role\Repositories\RoleRepository;
use Modules\User\Repositories\UserRepository;

class UserForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.user';

    protected static string $repository = UserRepository::class;

    protected static ?string $inputKey = 'user';

    public static function modelLabel(): string
    {
        return trans('user::user.titles.users');
    }

    public function deleteAction(): DeleteAction
    {
        return parent::deleteAction()->hidden($this->isNew() || $this->isOwnAccount() || $this->isMasterAdmin());
    }

    protected function fields(): array
    {
        return [
            TextInput::make('name')
                ->label(trans('user::user.labels.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('email')
                ->label(trans('user::user.labels.email'))
                ->email()
                ->required()
                ->maxLength(255),
            Select::make('role_id')
                ->label(trans('user::user.labels.role'))
                ->options(fn (): array => app(RoleRepository::class)->getRoleOptions())
                ->required()
                ->disabled($this->isOwnAccount() || $this->isMasterAdmin()),
            // Nobody switches off the own account, or the only master admin that is left.
            StatusToggle::make('status')
                ->label(trans('user::user.labels.status'))
                ->disabled($this->isOwnAccount() || $this->isLastMasterAdmin()),
            ...$this->passwordFields('user::user.labels'),
        ];
    }

    protected function formData(Model $record): array
    {
        return $record->only(['name', 'email', 'role_id', 'status']);
    }

    protected function input(array $data): array
    {
        $password = Arr::only($data, ['password', 'password_confirmation']);

        if (! $this->isNew() && ! $this->isOwnAccount() && $this->isLastMasterAdmin()) {
            $data['status'] = $this->getRecord()->status;
        }

        return [...parent::input(Arr::except($data, array_keys($password))), ...$password];
    }

    private function isOwnAccount(): bool
    {
        return $this->getRecord()?->is(auth()->user()) ?? false;
    }

    private function isMasterAdmin(): bool
    {
        return $this->getRecord()?->role?->slug === config('role.master_admin_slug');
    }

    private function isLastMasterAdmin(): bool
    {
        return $this->isMasterAdmin() && static::repository()
            ->where('status', config('core.enabled'))
            ->where('role_id', $this->getRecord()->role_id)
            ->count() <= 1;
    }
}
