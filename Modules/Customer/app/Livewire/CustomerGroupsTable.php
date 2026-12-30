<?php

namespace Modules\Customer\Livewire;

use Filament\Actions\EditAction;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Customer\Models\CustomerGroup;
use Modules\Customer\Repositories\CustomerGroupRepository;

/**
 * One group is always the default one: it can be replaced, but not switched off or deleted.
 */
class CustomerGroupsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.customer.group';

    protected static string $repository = CustomerGroupRepository::class;

    protected static string $langPath = 'customer::customer.labels';

    public static function modelLabel(): string
    {
        return trans('customer::customer_group.titles.customer_group');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table->checkIfRecordIsSelectableUsing(fn (CustomerGroup $record): bool => ! $this->isDefault($record));
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->dateColumn('created_at'),
            $this->toggleColumn('is_default', 'update_is_default', 'is_default')
                ->label(trans('customer::customer_group.labels.is_default'))
                ->disabled(fn (CustomerGroup $record): bool => $this->isDefault($record)),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request);
    }

    protected function recordActions(): array
    {
        return [
            EditAction::make(),
            $this->deleteRecordAction()->hidden(fn (CustomerGroup $record): bool => $this->isDefault($record)),
        ];
    }

    private function isDefault(CustomerGroup $group): bool
    {
        return $group->is_default == config('core.enabled');
    }
}
