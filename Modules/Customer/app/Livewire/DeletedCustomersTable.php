<?php

namespace Modules\Customer\Livewire;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Customer\Repositories\DeletedCustomerRepository;

class DeletedCustomersTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.customer';

    protected static string $repository = DeletedCustomerRepository::class;

    protected static string $langPath = 'customer::customer.labels';

    protected static array $routes = [
        'index' => 'admin.customer.deletedCustomer',
        'delete' => 'admin.deletedCustomer.delete',
        'mass_delete' => 'admin.deletedCustomer.mass_delete',
    ];

    public static function modelLabel(): string
    {
        return trans('customer::customer.titles.deleted_customers');
    }

    protected function recordTitle(Model $record): string
    {
        return $record->first_name.' '.$record->last_name;
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('first_name'),
            $this->imageColumn('profile_picture', config('customer.name')),
            $this->textColumn('email'),
            $this->textColumn('contact_number'),
            $this->dateColumn('created_at'),
            $this->dateColumn('deleted_at'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request);
    }

    protected function recordActions(): array
    {
        return [$this->restoreRecordAction(), $this->deleteRecordAction()];
    }

    protected function bulkActions(): array
    {
        return [$this->restoreSelectedAction(), $this->deleteSelectedAction()];
    }

    protected function toolbarActions(): array
    {
        return [];
    }
}
