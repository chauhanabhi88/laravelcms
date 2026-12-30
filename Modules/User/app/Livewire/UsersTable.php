<?php

namespace Modules\User\Livewire;

use Filament\Actions\EditAction;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\User\Models\User;
use Modules\User\Repositories\UserRepository;

class UsersTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.user';

    protected static string $repository = UserRepository::class;

    protected static string $langPath = 'user::user.labels';

    public static function modelLabel(): string
    {
        return trans('user::user.titles.users');
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table->checkIfRecordIsSelectableUsing(
            fn (User $record): bool => ! ($this->isMasterAdmin($record) && $record->status == config('core.enabled')),
        );
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->textColumn('email'),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('role');
    }

    protected function recordActions(): array
    {
        return [
            EditAction::make(),
            $this->deleteRecordAction()->hidden(
                fn (User $record): bool => $record->is(auth()->user()) || $this->isMasterAdmin($record),
            ),
        ];
    }

    private function isMasterAdmin(User $user): bool
    {
        return $user->role?->slug === config('role.master_admin_slug');
    }
}
