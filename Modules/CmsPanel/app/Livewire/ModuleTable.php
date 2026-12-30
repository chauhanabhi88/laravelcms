<?php

namespace Modules\CmsPanel\Livewire;

use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\CmsPanel\Support\ClassicResult;
use Modules\CmsPanel\Support\ClassicRoute;

/**
 * The list of an entity on its classic admin page, as a Filament table.
 *
 * It reads what the classic grid reads: the rows and filters come from the repository, the columns
 * from the Column module (order, label, default visibility and the admin's own choice) and the page
 * sizes from the settings. A module only describes how its columns look.
 *
 * Render it with BackendController::filamentPage(), or inside <x-cmspanel::filament>.
 */
abstract class ModuleTable extends ModuleScreen implements HasTable
{
    use InteractsWithTable {
        makeTable as makeBaseTable;
        applyTableColumnManager as applyBaseTableColumnManager;
        resetTableColumnManager as resetBaseTableColumnManager;
    }

    /**
     * Translation group with the column labels, for example "blog::blog_post.labels".
     */
    protected static string $langPath;

    /**
     * Date filters that read another column than the one they are named after.
     *
     * @var array<string, string>
     */
    protected static array $dateColumns = [];

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $columnRows = null;

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $filterDefinitions = null;

    /**
     * Every column the list can show. The Column module decides which ones it does.
     *
     * @return list<Column>
     */
    abstract protected function columns(): array;

    #[Unexposed]
    public function mount(): void
    {
        $this->authorizeAccess();
    }

    #[Unexposed]
    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table;
    }

    #[Unexposed]
    public function render(): View
    {
        return view('cmspanel::livewire.module-table');
    }

    /**
     * Remember the choice where the classic grid does, so it holds for later visits.
     *
     * @param  array<int, array<string, mixed>>|null  $state
     */
    #[Exposed]
    public function applyTableColumnManager(?array $state = null, bool $wasReordered = false): void
    {
        $this->applyBaseTableColumnManager($state, $wasReordered);

        if (filled($state)) {
            $this->saveColumnChoice(array_column($this->tableColumns, 'isToggled', 'name'));
        }
    }

    /**
     * Back to the defaults of the Column module, not to the admin's earlier choice.
     */
    #[Exposed]
    public function resetTableColumnManager(): void
    {
        $defaults = array_column($this->columnRows(), 'is_default', 'code');

        if ($defaults === []) {
            $this->resetBaseTableColumnManager();

            return;
        }

        $this->applyTableColumnManager(array_map(
            fn (array $column): array => [...$column, 'isToggled' => ($defaults[$column['name']] ?? 1) == config('core.enabled')],
            $this->getDefaultTableColumnState(),
        ));
    }

    /**
     * Livewire keeps the page's middleware on later requests, but a component can
     * be placed on any page, so it also checks the permission itself every time.
     */
    protected function authorizeAccess(): void
    {
        abort_unless(static::allows('index'), 403);
    }

    protected function makeTable(): Table
    {
        $table = $this->makeBaseTable()
            ->query(fn (): Builder => $this->listQuery())
            ->modelLabel(static::modelLabel())
            ->recordTitle(fn (Model $record): string => $this->recordTitle($record))
            ->columns($this->gridColumns())
            ->persistColumnsInSession(false)
            ->columnManagerColumns(2)
            ->defaultSort('id', 'desc')
            ->filters($this->filterDefinitions() === [] ? [] : [$this->gridFilter()])
            ->filtersFormWidth(Width::TwoExtraLarge)
            ->persistFiltersInSession()
            ->persistSortInSession()
            ->recordActions($this->recordActions())
            ->toolbarActions([
                BulkActionGroup::make($this->bulkActions()),
                ...$this->toolbarActions(),
            ]);

        return $this->paginateLikeClassicGrid($table);
    }

    /**
     * An action without its route or permission stays hidden.
     *
     * @return list<Action>
     */
    protected function recordActions(): array
    {
        return [ViewAction::make(), EditAction::make(), $this->deleteRecordAction()];
    }

    /**
     * @return list<Action>
     */
    protected function bulkActions(): array
    {
        return [$this->deleteSelectedAction()];
    }

    /**
     * @return list<Action>
     */
    protected function toolbarActions(): array
    {
        return [CreateAction::make()->label(trans('core::core.buttons.create'))];
    }

    /**
     * The filter fields of the classic grid.
     *
     * @return list<array<string, mixed>>
     */
    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request, static::repository()->getStatusOptions(true));
    }

    /**
     * The query of the classic grid. The request holds the filters, dates excepted.
     */
    protected function query(Request $request): Builder
    {
        return static::repository()->filter($request);
    }

    /**
     * Text, cut like the classic grid cuts it.
     */
    protected function textColumn(string $name): TextColumn
    {
        return TextColumn::make($name)
            ->formatStateUsing(fn (mixed $state): string => strip_tags((string) $state))
            ->limit(50)
            ->tooltip(fn (TextColumn $column, mixed $state): ?string => mb_strlen((string) $state) > 50 ? strip_tags((string) $state) : null)
            ->sortable();
    }

    /**
     * A date in the timezone of the settings.
     */
    protected function dateColumn(string $name, ?string $attribute = null): TextColumn
    {
        return TextColumn::make($name)
            ->state(fn (Model $record): mixed => $record->getAttribute($attribute ?? $name))
            ->dateTime(getGridDateFormat())
            ->timezone($this->timezone())
            ->sortable([$attribute ?? $name]);
    }

    /**
     * The label of an option, for example "Enable" for 1.
     *
     * @param  array<int|string, string>  $options
     */
    protected function optionColumn(string $name, array $options): TextColumn
    {
        return TextColumn::make($name)
            ->formatStateUsing(fn (mixed $state): string => (string) ($options[$state] ?? $state))
            ->sortable();
    }

    /**
     * Sorting for a translated attribute the repository does not join.
     *
     * @param  class-string<Model>  $translation
     * @return Closure(Builder, string): Builder
     */
    protected function sortByTranslation(string $translation, string $foreignKey, string $attribute = 'title'): Closure
    {
        return fn (Builder $query, string $direction): Builder => $query->orderBy(
            $translation::query()
                ->select($attribute)
                ->whereColumn($foreignKey, $query->getModel()->getQualifiedKeyName())
                ->where('locale', app()->getLocale())
                ->limit(1),
            $direction,
        );
    }

    /**
     * A thumbnail that opens the stored image.
     *
     * @param  string  $folder  the "module" of getImageUrl()
     * @param  array<string, mixed>  $size  options of getImageUrl()
     */
    protected function imageColumn(string $name, string $folder, array $size = ['image-type' => 'thumbnail']): ImageColumn
    {
        $url = fn (Model $record, array $options = []): ?string => getImageUrl([
            'module' => $folder,
            'image' => $record->getAttribute($name),
            ...$options,
        ]) ?: null;

        return ImageColumn::make($name)
            ->state(fn (Model $record): ?string => $url($record, $size))
            ->url(fn (Model $record): ?string => $url($record), shouldOpenInNewTab: true)
            ->imageHeight(60);
    }

    /**
     * The switch of the classic grid. It follows the stored value, because the classic action
     * answers "success" even when it refuses the change.
     */
    protected function toggleColumn(string $attribute, string $action = 'update_status', string $input = 'status'): ToggleColumn
    {
        $isOn = fn (Model $record): bool => $record->getAttribute($attribute) == config('core.enabled');

        return ToggleColumn::make('toggle_'.$attribute)
            ->label(trans('core::core.labels.status'))
            ->state($isOn)
            ->visible(fn (): bool => static::allows($action))
            ->updateStateUsing(function (Model $record, bool $state) use ($action, $input, $isOn): bool {
                $result = $this->runClassic($action, [
                    'id' => $record->getKey(),
                    $input => config($state ? 'core.enabled' : 'core.disabled'),
                ]);

                $stored = $isOn(static::repository()->find($record->getKey()));
                $message = $result->message ?: trans('core::core.messages.status_change_success');
                $this->notify(new ClassicResult($stored === $state, $message));

                return $stored;
            });
    }

    protected function deleteSelectedAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->fetchSelectedRecords(false)
            ->action(fn (Collection $selectedRecords) => $this->notify(
                $this->runClassic('mass_delete', ['idsToDelete' => $selectedRecords->implode(',')]),
            ));
    }

    protected function restoreRecordAction(): RestoreAction
    {
        return RestoreAction::make()
            ->action(fn (Model $record) => $this->notify(
                $this->runClassic('restore', parameters: [encrypt_It($record->getKey())]),
            ));
    }

    protected function restoreSelectedAction(): RestoreBulkAction
    {
        return RestoreBulkAction::make()
            ->fetchSelectedRecords(false)
            ->action(fn (Collection $selectedRecords) => $this->notify(
                $this->runClassic('mass_restore', ['restoreIdToDelete' => $selectedRecords->implode(',')]),
            ));
    }

    /**
     * The classic export, with the filters and sorting of this table. Empty filters are sent too:
     * the export would otherwise use those left in the session by the classic grid.
     */
    protected function exportAction(): Action
    {
        return Action::make('export')
            ->label(trans('core::core.buttons.export'))
            ->color('gray')
            ->visible(fn (): bool => static::allows('export'))
            ->url(fn (): string => app(ClassicRoute::class)->url(static::routeName('export'), [
                ...array_map(strval(...), $this->filterValues()),
                'order_by' => $this->getTableSortColumn() ?? 'id',
                'dir' => $this->getTableSortDirection() ?? 'desc',
            ]))
            ->postToUrl();
    }

    protected function timezone(): string
    {
        return settings('core', 'timezone') ?: config('app.timezone');
    }

    private function listQuery(): Builder
    {
        $dates = $this->filterNames('date_range');
        $values = $this->filterValues();

        // The filters are always named, as the repository looks in the session for those that are not.
        // It also adds up dates in a way that only MySQL and timezones east of UTC understand.
        $query = $this->query(new Request([...$values, ...array_fill_keys($dates, null)]));

        foreach (array_filter(Arr::only($values, $dates), filled(...)) as $name => $date) {
            $this->filterDate($query, $name, $date);
        }

        return $query;
    }

    private function filterDate(Builder $query, string $name, string $value): void
    {
        $column = Str::beforeLast($name, '_');
        $column = $query->qualifyColumn(static::$dateColumns[$column] ?? $column);
        $date = Carbon::parse($value, $this->timezone());

        if (str_ends_with($name, '_from')) {
            $query->where($column, '>=', $date->startOfDay()->utc());
        } else {
            $query->where($column, '<=', $date->endOfDay()->utc());
        }
    }

    /**
     * Use the "records per page" settings of the classic grids.
     */
    private function paginateLikeClassicGrid(Table $table): Table
    {
        $default = (int) settings('core', 'default_per_page');

        if ($default < 1) {
            return $table;
        }

        $options = array_filter(array_map(intval(...), explode(',', (string) settings('core', 'per_page'))));
        $options = array_unique([...$options, $default]);
        sort($options);

        return $table
            ->paginationPageOptions($options)
            ->defaultPaginationPageOption($default);
    }

    /**
     * The columns as the Column module lists them, or all of them when it lists none.
     *
     * @return list<Column>
     */
    private function gridColumns(): array
    {
        $columns = [];

        foreach ($this->columns() as $column) {
            $columns[$column->getName()] = $column;
        }

        $switches = array_filter($columns, fn (Column $column): bool => $column instanceof ToggleColumn);
        $columns = array_diff_key($columns, $switches);

        if ($this->columnRows() === []) {
            foreach ($columns as $code => $column) {
                $column->label($this->columnLabel($code, Str::headline($code)))->toggleable();
            }

            return array_values([...$columns, ...$switches]);
        }

        $listed = [];

        foreach ($this->columnRows() as $row) {
            $column = $columns[$row['code']] ?? $this->unknownColumn($row['code']);

            if ($row['is_sortable'] == config('core.no')) {
                $column->sortable(false);
            }

            $listed[] = $column
                ->label($this->columnLabel($row['code'], $row['name']))
                ->toggleable(isToggledHiddenByDefault: ! $row['checkbox_checked']);
        }

        return array_values([...$listed, ...$switches]);
    }

    /**
     * An admin can list any attribute in the Column module.
     */
    private function unknownColumn(string $code): Column
    {
        $table = static::repository()->allWithBuilder()->getModel()->getTable();

        return $this->textColumn($code)->sortable(Schema::hasColumn($table, $code));
    }

    private function columnLabel(string $code, string $default): string
    {
        $key = static::$langPath.'.'.$code;
        $label = trans($key);

        return is_string($label) && $label !== $key ? $label : $default;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function columnRows(): array
    {
        return $this->columnRows ??= getColumnObject()->getColumns($this->menuId());
    }

    private function menuId(): ?int
    {
        return getActiveMenuId(menuRouteName: static::routeName('index'));
    }

    /**
     * @param  array<string, bool>  $visible
     */
    private function saveColumnChoice(array $visible): void
    {
        $choice = [];

        foreach ($this->columnRows() as $row) {
            $choice[$row['id']] = ($visible[$row['code']] ?? false) ? 'true' : 'false';
        }

        if ($choice === []) {
            return;
        }

        $this->notify(app(ClassicRoute::class)->run('admin.column.save', [
            'active_menu_id' => $this->menuId(),
            'columns' => $choice,
        ]));

        $this->columnRows = null;
    }

    private function gridFilter(): Filter
    {
        return Filter::make('grid')
            ->schema(fn (): array => $this->filterFields())
            ->columns(2)
            ->indicateUsing(fn (array $data): array => $this->filterIndicators(array_filter($data, filled(...))));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function filterDefinitions(): array
    {
        return $this->filterDefinitions ??= array_values(array_filter(
            $this->filters(new Request),
            fn (array $definition): bool => isset($definition['name']),
        ));
    }

    /**
     * @return list<string>
     */
    private function filterNames(?string $type = null): array
    {
        $definitions = $type === null
            ? $this->filterDefinitions()
            : array_filter($this->filterDefinitions(), fn (array $definition): bool => $definition['type'] === $type);

        return Arr::flatten(array_column($definitions, 'name'));
    }

    /**
     * @return array<string, mixed> every filter by name, null when it is not used
     */
    private function filterValues(): array
    {
        $state = $this->getTableFilterState('grid') ?? [];
        $values = [];

        foreach ($this->filterNames() as $name) {
            $values[$name] = filled($state[$name] ?? null) ? $state[$name] : null;
        }

        return $values;
    }

    /**
     * @return list<Field>
     */
    private function filterFields(): array
    {
        $fields = [];

        foreach ($this->filterDefinitions() as $definition) {
            foreach (Arr::wrap($definition['name']) as $name) {
                $label = $this->filterLabel($definition, $name);

                $fields[] = match ($definition['type']) {
                    'number_range' => TextInput::make($name)->label($label)->integer(),
                    'date_range' => DatePicker::make($name)->label($label),
                    'select' => Select::make($name)->label($label)->options($this->filterOptions($definition)),
                    default => TextInput::make($name)->label($label),
                };
            }
        }

        return $fields;
    }

    /**
     * Ranges carry their label on the first field: "Id" + "From", "" + "To".
     *
     * @param  array<string, mixed>  $definition
     */
    private function filterLabel(array $definition, string $name): string
    {
        $options = $definition['options'];

        if (is_array($definition['name'])) {
            return trim(($options[$definition['name'][0]]['label'] ?? '').' '.($options[$name]['placeholder'] ?? ''));
        }

        return $options['label'] ?? $options['placeholder'] ?? Str::headline($name);
    }

    /**
     * Without the "-- Select --" of the classic drop-down.
     *
     * @param  array<string, mixed>  $definition
     * @return array<int|string, string>
     */
    private function filterOptions(array $definition): array
    {
        return array_filter(
            Collection::make($definition['select_options'] ?? [])->all(),
            fn (int|string $value): bool => $value !== '',
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * One removable label per active filter.
     *
     * @param  array<string, mixed>  $values
     * @return list<Indicator>
     */
    private function filterIndicators(array $values): array
    {
        $indicators = [];

        foreach ($this->filterDefinitions() as $definition) {
            foreach (array_intersect(Arr::wrap($definition['name']), array_keys($values)) as $name) {
                $value = match ($definition['type']) {
                    'select' => $this->filterOptions($definition)[$values[$name]] ?? $values[$name],
                    'date_range' => Carbon::parse($values[$name])->format(config('core.encrypt.php_datepicker_format')),
                    default => $values[$name],
                };

                $indicators[] = Indicator::make("{$this->filterLabel($definition, $name)}: {$value}")->removeField($name);
            }
        }

        return $indicators;
    }
}
