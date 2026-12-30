<?php

namespace Modules\CmsPanel\Livewire;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Concerns\RestrictsFileUploadsToSchemaComponents;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Modules\CmsPanel\Filament\Resources\ModuleResource;
use Modules\CmsPanel\Livewire\Concerns\InteractsWithModuleActions;

/**
 * A module's Filament table on a page of the classic admin.
 *
 * Columns, actions, permissions and repository come from the module's resource,
 * so one definition serves both the panel and the classic page. Override table()
 * to change the table for this page only.
 *
 * Render it inside <x-cmspanel::filament>, which loads the assets.
 */
abstract class ModuleTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithModuleActions;
    use InteractsWithSchemas;
    use InteractsWithTable {
        makeTable as makeBaseTable;
    }
    use RestrictsFileUploadsToSchemaComponents;

    /**
     * @var class-string<ModuleResource>
     */
    protected static string $resource;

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
    public function render(): View
    {
        return view('cmspanel::livewire.module-table');
    }

    /**
     * An action links to the entity's classic page when that route exists.
     * Otherwise it opens its form in a popup.
     */
    #[Unexposed]
    public function getDefaultActionUrl(Action $action): ?string
    {
        return match (true) {
            $action instanceof CreateAction => static::$resource::getClassicUrl('create'),
            $action instanceof EditAction => static::$resource::getClassicUrl('edit', $action->getRecord()),
            $action instanceof ViewAction => static::$resource::getClassicUrl('view', $action->getRecord()),
            default => null,
        };
    }

    #[Unexposed]
    public function getDefaultActionSchemaResolver(Action $action): ?Closure
    {
        return match (true) {
            $action instanceof CreateAction, $action instanceof EditAction => fn (Schema $schema): Schema => static::$resource::form($schema->columns(2)),
            $action instanceof ViewAction => fn (Schema $schema): Schema => static::$resource::infolist($schema->columns(2)),
            default => null,
        };
    }

    /**
     * Livewire keeps the page's middleware on later requests, but a component can
     * be placed on any page, so it also checks the permission itself every time.
     */
    protected function authorizeAccess(): void
    {
        abort_unless(static::$resource::canViewAny(), 403);
    }

    protected function makeTable(): Table
    {
        $table = $this->makeBaseTable()
            ->query(fn (): Builder => static::$resource::getEloquentQuery())
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistSortInSession();

        static::$resource::configureTable($table);

        return $this->paginateLikeClassicGrid($table);
    }

    /**
     * Use the "records per page" settings of the classic grids.
     */
    protected function paginateLikeClassicGrid(Table $table): Table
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
}
