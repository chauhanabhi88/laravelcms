<?php

namespace Modules\Role\Livewire;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Role\Repositories\RoleRepository;

class RoleForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.role';

    protected static string $repository = RoleRepository::class;

    protected static ?string $inputKey = 'role';

    /**
     * @var list<array{label: string, options: array<string, string>}>|null
     */
    private ?array $permissionGroups = null;

    public static function modelLabel(): string
    {
        return trans('role::role.titles.roles');
    }

    public function deleteAction(): DeleteAction
    {
        return parent::deleteAction()->hidden($this->isNew() || $this->isMasterAdmin());
    }

    protected function fields(): array
    {
        $name = TextInput::make('name')
            ->label(trans('role::role.labels.name'))
            ->required()
            ->maxLength(255);

        return [
            Tabs::make('role')->columnSpanFull()->tabs([
                Tab::make(trans('role::role.titles.role_info'))->columns(2)->schema([
                    $this->isMasterAdmin() ? $name : $this->slugSource($name),
                    TextInput::make('slug')
                        ->label(trans('role::role.labels.slug'))
                        ->readOnly(),
                ]),
                Tab::make(trans('role::role.titles.permissions'))->schema([
                    Actions::make([
                        $this->setPermissionsAction('allowAll', trans('role::role.labels.allow'), true),
                        $this->setPermissionsAction('denyAll', trans('role::role.labels.deny'), false),
                    ]),
                    ...array_map($this->permissionList(...), array_keys($this->permissionGroups())),
                ]),
            ]),
        ];
    }

    protected function formData(Model $record): array
    {
        $allowed = json_decode((string) $record->permissions, true) ?: [];

        return [
            ...parent::formData($record),
            'permissions' => array_map(
                fn (array $group): array => array_values(array_intersect(array_keys($group['options']), $allowed)),
                $this->permissionGroups(),
            ),
        ];
    }

    protected function input(array $data): array
    {
        $permissions = Arr::flatten(Arr::pull($data, 'permissions') ?? []);

        return [...parent::input($data), 'permissions' => $permissions];
    }

    private function isMasterAdmin(): bool
    {
        return $this->getRecord()?->slug === config('role.master_admin_slug');
    }

    /**
     * What a role may be allowed, by module.
     *
     * @return list<array{label: string, options: array<string, string>}>
     */
    private function permissionGroups(): array
    {
        return $this->permissionGroups ??= collect(static::repository()->getModulePermissions())
            ->flatMap(fn (array $modules): array => array_map(
                fn (string $module, array $permissions): array => ['label' => trans($module), 'options' => array_map(trans(...), $permissions)],
                array_keys($modules),
                $modules,
            ))
            ->values()
            ->all();
    }

    private function permissionList(int $index): Component
    {
        ['label' => $label, 'options' => $options] = $this->permissionGroups()[$index];

        return Section::make($label)->collapsible()->compact()->schema([
            CheckboxList::make("permissions.{$index}")
                ->hiddenLabel()
                ->options($options)
                ->columns(3)
                ->bulkToggleable(),
        ]);
    }

    private function setPermissionsAction(string $name, string $label, bool $isAllowed): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($isAllowed ? 'primary' : 'gray')
            ->action(function () use ($isAllowed): void {
                $this->data['permissions'] = array_map(
                    fn (array $group): array => $isAllowed ? array_keys($group['options']) : [],
                    $this->permissionGroups(),
                );
            });
    }
}
