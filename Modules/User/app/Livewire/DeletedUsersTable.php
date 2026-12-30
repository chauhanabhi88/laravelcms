<?php

namespace Modules\User\Livewire;

use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\User\Repositories\DeletedUserRepository;

class DeletedUsersTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.deleted_user';

    protected static string $repository = DeletedUserRepository::class;

    protected static string $langPath = 'user::user.labels';

    public static function modelLabel(): string
    {
        return trans('user::deleted_user.titles.deleted_user');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            // The Column module spells the code like this.
            $this->dateColumn('deleated_at', 'deleted_at'),
            $this->textColumn('email'),
            $this->dateColumn('created_at'),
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
}
