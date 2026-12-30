<?php

namespace Modules\Customer\Livewire;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Customer\Livewire\Concerns\HasAddressFields;
use Modules\Customer\Models\CustomerAddress;
use Modules\Customer\Repositories\CustomerRepository;

/**
 * The addresses of one customer, below the edit form.
 */
class CustomerAddressesTable extends ModuleTable
{
    use HasAddressFields;

    protected static string $routePrefix = 'admin.address';

    protected static string $repository = CustomerRepository::class;

    protected static string $langPath = 'customer::customer.labels';

    protected static array $routes = [
        'index' => 'admin.customer.edit',
        'save' => 'admin.customer.address',
    ];

    #[Locked]
    public int $customerId;

    public static function modelLabel(): string
    {
        return trans('customer::customer.titles.address');
    }

    protected function recordTitle(Model $record): string
    {
        return (string) $record->tag;
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('tag')
                ->description(fn (CustomerAddress $record): ?string => $this->isDefault($record)
                    ? trans('customer::customer.labels.default')
                    : null),
            $this->textColumn('street_name'),
            $this->textColumn('building'),
            $this->textColumn('unit_no'),
            $this->textColumn('postal_code'),
        ];
    }

    protected function filters(Request $request): array
    {
        return [];
    }

    protected function query(Request $request): Builder
    {
        return CustomerAddress::query()->where('customer_id', $this->customerId);
    }

    protected function recordActions(): array
    {
        return [
            $this->saveAction('editAddress')
                ->label(trans('core::core.labels.edit'))
                ->icon(Heroicon::PencilSquare)
                ->fillForm(fn (CustomerAddress $record): array => $record->attributesToArray()),
            $this->deleteRecordAction()->hidden(fn (CustomerAddress $record): bool => $this->isDefault($record)),
        ];
    }

    protected function bulkActions(): array
    {
        return [];
    }

    protected function toolbarActions(): array
    {
        return [$this->saveAction('addAddress')->label(trans('customer::customer.permissions.add_new_address'))];
    }

    private function saveAction(string $name): Action
    {
        return Action::make($name)
            ->visible(fn (): bool => static::allows('save'))
            ->schema([
                ...$this->addressFields(),
                // Another address takes the mark over, so there is always a default one.
                StatusToggle::make('is_default_address')
                    ->label(trans('customer::customer.labels.is_default'))
                    ->disabled(fn (?CustomerAddress $record): bool => $record !== null && $this->isDefault($record)),
            ])
            ->modalSubmitActionLabel(trans('customer::customer.buttons.save'))
            ->action(function (array $data, ?CustomerAddress $record): void {
                $isDefault = ($data['is_default_address'] ?? false) || ($record !== null && $this->isDefault($record));

                $this->notify($this->runClassic('save', [
                    'customer_id' => $this->customerId,
                    'address_id' => $record?->getKey(),
                    'address' => [...$data, 'is_default_address' => $isDefault ? 'on' : null],
                ]));
            });
    }

    private function isDefault(CustomerAddress $address): bool
    {
        return $address->is_default_address == config('customer.is_default_address.yes');
    }
}
