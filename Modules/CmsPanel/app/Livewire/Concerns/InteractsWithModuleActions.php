<?php

namespace Modules\CmsPanel\Livewire\Concerns;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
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
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Gives Filament's own actions the permissions, model and label of the module's
 * resource. In the panel the resource pages do this; outside it nothing does, and
 * an action without it is open to everyone.
 */
trait InteractsWithModuleActions
{
    use InteractsWithActions;

    #[Unexposed]
    public function getDefaultActionAuthorizationResponse(Action $action): ?Response
    {
        $ability = match (true) {
            $action instanceof CreateAction => 'create',
            $action instanceof DeleteAction => 'delete',
            $action instanceof DeleteBulkAction => 'deleteAny',
            $action instanceof EditAction => 'update',
            $action instanceof ForceDeleteAction => 'forceDelete',
            $action instanceof ForceDeleteBulkAction => 'forceDeleteAny',
            $action instanceof ReplicateAction => 'replicate',
            $action instanceof RestoreAction => 'restore',
            $action instanceof RestoreBulkAction => 'restoreAny',
            $action instanceof ViewAction => 'view',
            default => null,
        };

        return $ability === null ? null : static::$resource::getAuthorizationResponse($ability);
    }

    #[Unexposed]
    public function getDefaultActionRecordTitle(Action $action): ?string
    {
        $record = $action->getRecord();

        return $record instanceof Model ? (string) static::$resource::getRecordTitle($record) : null;
    }

    /**
     * @return class-string<Model>
     */
    #[Unexposed]
    public function getDefaultActionModel(Action $action): string
    {
        return static::$resource::getModel();
    }

    #[Unexposed]
    public function getDefaultActionModelLabel(Action $action): string
    {
        return static::$resource::getModelLabel();
    }
}
