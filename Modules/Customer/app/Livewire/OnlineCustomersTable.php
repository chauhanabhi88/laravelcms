<?php

namespace Modules\Customer\Livewire;

use Filament\Tables\Columns\TextColumn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Customer\Models\Customer;
use Modules\Customer\Repositories\CustomerOnlineOfflineLogRepository;

class OnlineCustomersTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.customerLog';

    protected static string $repository = CustomerOnlineOfflineLogRepository::class;

    protected static string $langPath = 'customer::customer.labels';

    public static function modelLabel(): string
    {
        return trans('customer::customer_online_offline.titles.customer_online_logs');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('first_name')
                ->state(fn (Customer $record): string => trim($record->first_name.' '.$record->last_name)),
            $this->textColumn('email'),
            TextColumn::make('status')
                ->state(fn (Customer $record): string => $this->isOnline($record) ? 'online' : 'offline')
                ->formatStateUsing(fn (string $state): string => trans('customer::customer_online_offline.customer_log.'.$state))
                ->badge()
                ->color(fn (string $state): string => $state === 'online' ? 'success' : 'danger'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request);
    }

    protected function recordActions(): array
    {
        return [];
    }

    protected function bulkActions(): array
    {
        return [];
    }

    protected function toolbarActions(): array
    {
        return [];
    }

    private function isOnline(Customer $customer): bool
    {
        return (bool) Cache::store('customer')->get('customer-is-online-'.$customer->id);
    }
}
