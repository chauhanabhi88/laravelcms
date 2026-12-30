<?php

namespace Modules\Contact\Livewire;

use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Width;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Contact\Filament\Resources\Contacts\ContactResource;

/**
 * The contact list of the classic admin. It adds to the resource's table what the
 * classic grid has and the panel does not: its filters, column picker and export.
 */
class ContactsTable extends ModuleTable
{
    protected static string $resource = ContactResource::class;

    #[Unexposed]
    public function table(Table $table): Table
    {
        foreach ($table->getColumns() as $column) {
            $column->toggleable();
        }

        return $table
            // The filter covers the same columns, and the export understands it.
            ->searchable(false)
            ->filters([$this->gridFilter()])
            ->filtersFormWidth(Width::TwoExtraLarge)
            ->pushToolbarActions([
                Action::make('export')
                    ->label(trans('contact::contact.buttons.export'))
                    ->color('gray')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('admin.contact.export'))
                    ->url(fn (): string => $this->getExportUrl())
                    ->postToUrl(),
            ]);
    }

    /**
     * The names are the ones the classic grid posts, so the export accepts them.
     *
     * @return array<string, Field>
     */
    protected function filterFields(): array
    {
        [$id, $createdOn, $from, $to] = array_map(
            fn (string $label): string => trans('core::core.labels.'.$label),
            ['id', 'created_on', 'from', 'to'],
        );

        $fields = [
            TextInput::make('from')->label("{$id} {$from}")->integer(),
            TextInput::make('to')->label("{$id} {$to}")->integer(),
            TextInput::make('name')->label(trans('contact::contact.labels.customer_name')),
            TextInput::make('email')->label(trans('contact::contact.labels.email')),
            TextInput::make('contact_number')->label(trans('contact::contact.labels.contact_number')),
            DatePicker::make('created_at_from')->label("{$createdOn} {$from}"),
            DatePicker::make('created_at_to')->label("{$createdOn} {$to}"),
        ];

        return array_combine(array_map(fn (Field $field): string => $field->getName(), $fields), $fields);
    }

    protected function gridFilter(): Filter
    {
        return Filter::make('grid')
            ->schema(array_values($this->filterFields()))
            ->columns(2)
            ->query(fn (Builder $query, array $data): Builder => $this->applyFilters($query, array_filter($data, filled(...))))
            ->indicateUsing(fn (array $data): array => $this->filterIndicators(array_filter($data, filled(...))));
    }

    /**
     * One removable label per active filter.
     *
     * @param  array<string, string>  $filters
     * @return list<Indicator>
     */
    protected function filterIndicators(array $filters): array
    {
        $indicators = [];

        foreach (array_intersect_key($this->filterFields(), $filters) as $name => $field) {
            $indicators[] = Indicator::make("{$field->getLabel()}: {$filters[$name]}")->removeField($name);
        }

        return $indicators;
    }

    /**
     * @param  array<string, string>  $filters
     */
    protected function applyFilters(Builder $query, array $filters): Builder
    {
        foreach ($filters as $name => $value) {
            match ($name) {
                'from' => $query->where('id', '>=', $value),
                'to' => $query->where('id', '<=', $value),
                'name', 'email', 'contact_number' => $query->where($name, 'like', "%{$value}%"),
                'created_at_from' => $query->where('created_at', '>=', $this->localDate($value)->startOfDay()->utc()),
                'created_at_to' => $query->where('created_at', '<=', $this->localDate($value)->endOfDay()->utc()),
            };
        }

        return $query;
    }

    /**
     * Dates are stored in UTC and shown in the timezone of the settings.
     */
    protected function localDate(string $date): Carbon
    {
        return Carbon::parse($date, settings('core', 'timezone') ?: config('app.timezone'));
    }

    /**
     * The classic export, with the filters and sorting of this table. Empty filters
     * are sent too: the export would otherwise use those left in the session by the
     * classic grid.
     */
    protected function getExportUrl(): string
    {
        $filters = $this->getTableFilterState('grid') ?? [];

        return route('admin.contact.export', [
            ...updateUrlParams(),
            ...array_map(fn (Field $field): string => (string) ($filters[$field->getName()] ?? ''), $this->filterFields()),
            'order_by' => $this->getTableSortColumn() ?? 'id',
            'dir' => $this->getTableSortDirection() ?? 'desc',
        ]);
    }
}
