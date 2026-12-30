<?php

namespace Modules\Role\Livewire;

use Filament\Actions\EditAction;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Role\Models\Role;
use Modules\Role\Repositories\RoleRepository;

class RolesTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.role';

    protected static string $repository = RoleRepository::class;

    protected static string $langPath = 'role::role.labels';

    public static function modelLabel(): string
    {
        return trans('role::role.titles.roles');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table->checkIfRecordIsSelectableUsing(fn (Role $record): bool => ! $this->isMasterAdmin($record));
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->textColumn('slug'),
            $this->dateColumn('created_at'),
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
            $this->deleteRecordAction()->hidden(fn (Role $record): bool => $this->isMasterAdmin($record)),
        ];
    }

    private function isMasterAdmin(Role $role): bool
    {
        return $role->slug === config('role.master_admin_slug');
    }
}
