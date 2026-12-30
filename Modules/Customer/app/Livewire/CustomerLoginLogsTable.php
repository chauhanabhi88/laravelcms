<?php

namespace Modules\Customer\Livewire;

use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Customer\Models\CustomerLoginLog;
use Modules\Customer\Repositories\CustomerLoginLogRepository;

/**
 * The last login of every customer. A row groups the logins of one customer, so it has no id of its own.
 */
class CustomerLoginLogsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.customerloginlog';

    protected static string $repository = CustomerLoginLogRepository::class;

    protected static string $langPath = 'customer::customer.labels';

    protected static array $dateColumns = ['last_login_date' => 'created_at'];

    public static function modelLabel(): string
    {
        return trans('customer::customer.titles.customer_login_log');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('customer_id', 'desc')
            ->defaultKeySort(false);
    }

    #[Unexposed]
    public function getTableRecordKey(Model|array $record): string
    {
        return (string) $record['customer_id'];
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id')
                ->state(fn (CustomerLoginLog $record): int => $record->customer_id)
                ->sortable(['customer_id']),
            $this->textColumn('first_name')
                ->state(fn (CustomerLoginLog $record): string => trim($record->first_name.' '.$record->last_name)),
            $this->textColumn('email'),
            $this->dateColumn('last_login_date'),
            $this->dateColumn('created_at', 'last_login_date'),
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
        return [$this->exportAction()];
    }
}
