<?php

namespace Modules\Customer\Livewire;

use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerRepository;

class CustomersTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.customer';

    protected static string $repository = CustomerRepository::class;

    protected static string $langPath = 'customer::customer.labels';

    public static function modelLabel(): string
    {
        return trans('customer::customer.titles.customers');
    }

    protected function recordTitle(Model $record): string
    {
        return $record->first_name.' '.$record->last_name;
    }

    protected function columns(): array
    {
        $email = $this->textColumn('email');

        if (settings('core', 'email_verification') == config('core.yes')) {
            $email
                ->icon(Heroicon::CheckCircle)
                ->iconColor(fn (Customer $record): string => $record->email_verified_at ? 'success' : 'gray')
                ->tooltip(fn (Customer $record): string => trans(
                    'customer::customer.labels.'.($record->email_verified_at ? 'email_verified' : 'email_unverified'),
                ));
        }

        return [
            $this->textColumn('id'),
            $this->textColumn('first_name'),
            $this->textColumn('last_name'),
            $this->imageColumn('profile_picture', config('customer.name')),
            $email,
            $this->textColumn('contact_number'),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }
}
