<?php

namespace Modules\CmsPanel\Filament\Resources;

use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Core\Repositories\BaseRepository;
use UnitEnum;

/**
 * Base class for every module's Filament resource.
 *
 * It connects Filament to two conventions of this CMS:
 *  - permissions are route names ("admin.contact.edit"), not model policies;
 *  - writes go through the module repository, which strips HTML and flushes the
 *    entity's cache.
 */
abstract class ModuleResource extends Resource
{
    /**
     * Permission prefix of the entity, for example "admin.contact".
     */
    protected static string $permissionPrefix;

    /**
     * Repository interface of the entity.
     *
     * @var class-string<BaseRepository>
     */
    protected static string $repository;

    /**
     * Filament ability => last segment of the permission. Anything that is not
     * listed is denied.
     *
     * @var array<string, string>
     */
    protected static array $permissions = [
        'viewAny' => 'index',
        'view' => 'view',
        'create' => 'create',
        'update' => 'edit',
        'delete' => 'delete',
        'deleteAny' => 'mass_delete',
    ];

    /**
     * Every resource check in Filament ends up here. Its default implementation
     * asks the Gate for "viewAny", "update" and so on, which Core's Gate::before
     * denies for everyone because no role has a permission with such a name.
     */
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $ability = match (true) {
            $action instanceof BackedEnum => $action->value,
            $action instanceof UnitEnum => $action->name,
            default => $action,
        };

        $permission = static::$permissions[$ability] ?? null;

        if ($permission === null) {
            return Response::deny();
        }

        return Filament::auth()->user()?->can(static::$permissionPrefix.'.'.$permission)
            ? Response::allow()
            : Response::deny();
    }

    public static function repository(): BaseRepository
    {
        return app(static::$repository);
    }

    /**
     * URL of the entity's page in the classic admin, or null when it has none.
     * It relies on permissions being the names of the classic routes.
     */
    public static function getClassicUrl(string $page, ?Model $record = null): ?string
    {
        $route = static::$permissionPrefix.'.'.$page;

        return Route::has($route)
            ? route($route, updateUrlParams($record === null ? [] : [$record->getKey()]))
            : null;
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()
            ->using(fn (array $data): Model => static::repository()->create($data));
    }

    public static function editAction(): EditAction
    {
        return EditAction::make()
            ->using(fn (Model $record, array $data): Model => static::repository()->update($record, $data));
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(fn (Model $record): bool => (bool) static::repository()->destroy($record));
    }

    public static function deleteBulkAction(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->using(function (DeleteBulkAction $action, Collection $records): void {
                $records->each(function (Model $record) use ($action): void {
                    if (! static::repository()->destroy($record)) {
                        $action->reportBulkProcessingFailure();
                    }
                });
            });
    }
}
