<?php

namespace Modules\Customer\Livewire;

use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Customer\Repositories\CustomerGroupRepository;

class CustomerGroupForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.customer.group';

    protected static string $repository = CustomerGroupRepository::class;

    public static function modelLabel(): string
    {
        return trans('customer::customer_group.titles.customer_group');
    }

    public function deleteAction(): DeleteAction
    {
        return parent::deleteAction()->hidden($this->isNew() || $this->isDefault());
    }

    protected function fields(): array
    {
        return [
            TextInput::make('name')
                ->label(trans('customer::customer_group.labels.name'))
                ->required()
                ->maxLength(255),
            StatusToggle::make('is_default')
                ->label(trans('customer::customer_group.labels.is_default'))
                ->disabled($this->isDefault()),
        ];
    }

    private function isDefault(): bool
    {
        return $this->getRecord()?->is_default == config('core.enabled');
    }
}
