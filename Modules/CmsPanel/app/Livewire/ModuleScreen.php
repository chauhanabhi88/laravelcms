<?php

namespace Modules\CmsPanel\Livewire;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Concerns\RestrictsFileUploadsToSchemaComponents;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use Modules\CmsPanel\Support\ClassicResult;
use Modules\CmsPanel\Support\ClassicRoute;
use Modules\Core\Repositories\BaseRepository;

/**
 * A Filament table, form or other screen on a page of the classic admin.
 *
 * Its routes give the links, the permissions and the actions that write, so a component names the
 * route prefix and nothing else has to be repeated.
 */
abstract class ModuleScreen extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use RestrictsFileUploadsToSchemaComponents;

    /**
     * Route and permission prefix of the entity, for example "admin.blog_post".
     */
    protected static string $routePrefix;

    /**
     * Repository interface of the entity.
     *
     * @var class-string<BaseRepository>
     */
    protected static string $repository;

    /**
     * Actions whose route is not "<prefix>.<action>".
     *
     * @var array<string, string>
     */
    protected static array $routes = [];

    /**
     * Name of one record, for example "Blog Post".
     */
    abstract public static function modelLabel(): string;

    /**
     * What to call a record in "Delete ...?".
     */
    protected function recordTitle(Model $record): string
    {
        return (string) ($record->getAttribute('title') ?? $record->getAttribute('name') ?? static::modelLabel());
    }

    protected static function repository(): BaseRepository
    {
        return app(static::$repository);
    }

    protected static function routeName(string $action): string
    {
        return static::$routes[$action] ?? static::$routePrefix.'.'.$action;
    }

    /**
     * Link to a page of the entity, or null when it has none.
     */
    protected static function routeUrl(string $action, ?Model $record = null): ?string
    {
        $route = app(ClassicRoute::class);
        $name = static::routeName($action);

        return $route->exists($name) ? $route->url($name, $record === null ? [] : [$record->getKey()]) : null;
    }

    protected static function allows(string $action): bool
    {
        return app(ClassicRoute::class)->allows(static::routeName($action));
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int|string, mixed>  $parameters
     */
    protected function runClassic(string $action, array $input = [], array $parameters = []): ClassicResult
    {
        return app(ClassicRoute::class)->run(static::routeName($action), $input, $parameters);
    }

    protected function notify(ClassicResult $result): void
    {
        if (blank($result->message)) {
            return;
        }

        Notification::make()
            ->title($result->message)
            ->status($result->successful ? 'success' : 'danger')
            ->send();
    }

    /**
     * Filament leaves an action open to everyone unless it is told otherwise.
     */
    #[Unexposed]
    public function getDefaultActionAuthorizationResponse(Action $action): ?Response
    {
        $name = match (true) {
            $action instanceof CreateAction => 'create',
            $action instanceof DeleteAction => 'delete',
            $action instanceof DeleteBulkAction => 'mass_delete',
            $action instanceof EditAction => 'edit',
            $action instanceof ForceDeleteAction => 'force_delete',
            $action instanceof ForceDeleteBulkAction => 'mass_force_delete',
            $action instanceof ReplicateAction => 'replicate',
            $action instanceof RestoreAction => 'restore',
            $action instanceof RestoreBulkAction => 'mass_restore',
            $action instanceof ViewAction => 'view',
            default => null,
        };

        if ($name === null) {
            return null;
        }

        return static::allows($name) ? Response::allow() : Response::deny();
    }

    #[Unexposed]
    public function getDefaultActionUrl(Action $action): ?string
    {
        return match (true) {
            $action instanceof CreateAction => static::routeUrl('create'),
            $action instanceof EditAction => static::routeUrl('edit', $action->getRecord()),
            $action instanceof ViewAction => static::routeUrl('view', $action->getRecord()),
            default => null,
        };
    }

    #[Unexposed]
    public function getDefaultActionRecordTitle(Action $action): ?string
    {
        $record = $action->getRecord();

        return $record instanceof Model ? $this->recordTitle($record) : null;
    }

    #[Unexposed]
    public function getDefaultActionModelLabel(Action $action): string
    {
        return static::modelLabel();
    }

    protected function deleteRecordAction(): DeleteAction
    {
        return DeleteAction::make()
            // Filament hides it for trashed records, but the "deleted" lists show nothing else.
            ->hidden(false)
            ->action(function (Model $record): void {
                $this->notify($this->runClassic('delete', parameters: [$record->getKey()]));
            });
    }
}
