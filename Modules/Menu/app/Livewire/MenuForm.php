<?php

namespace Modules\Menu\Livewire;

use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Menu\Repositories\MenuRepository;
use Modules\Role\Repositories\RoleRepository;

class MenuForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.menu';

    protected static string $repository = MenuRepository::class;

    protected static ?string $inputKey = 'menu';

    public static function modelLabel(): string
    {
        return trans('menu::menu.titles.menu');
    }

    public function deleteAction(): DeleteAction
    {
        return parent::deleteAction()
            ->schema([Checkbox::make('deleteAllChild')->label('Delete all child items?')])
            ->action(fn (array $data) => $this->leave($this->runClassic('delete', $data, [$this->recordId])));
    }

    protected function recordTitle(Model $record): string
    {
        return $record->label;
    }

    protected function fields(): array
    {
        return [
            TextInput::make('label')
                ->label(trans('menu::menu.labels.label'))
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Toggle::make('custom_link')
                ->label(trans('menu::menu.labels.custom_link'))
                ->inline(false)
                ->live(),
            TextInput::make('text_link')
                ->label(trans('menu::menu.labels.link'))
                ->visible(fn (Get $get): bool => (bool) $get('custom_link')),
            Select::make('dropdown_link')
                ->label(trans('menu::menu.labels.link'))
                ->options(fn (): array => $this->routeOptions())
                ->searchable()
                ->hidden(fn (Get $get): bool => (bool) $get('custom_link')),
            TextInput::make('css_class')
                ->label(trans('menu::menu.labels.css_class'))
                ->maxLength(255),
            TextInput::make('icon')
                ->label(trans('menu::menu.labels.icon'))
                ->maxLength(255),
            $this->sortOrderField()
                ->label(trans('menu::menu.labels.sort_order'))
                ->default(0),
            StatusToggle::make('link_target')->label(trans('menu::menu.labels.link_target')),
            StatusToggle::make('is_system')->label(trans('menu::menu.labels.is_system')),
            StatusToggle::make('status')->label(trans('menu::menu.labels.status')),
        ];
    }

    protected function formData(Model $record): array
    {
        // A link the list does not offer is shown as text. Otherwise saving would clear it.
        $isListed = blank($record->link) || collect($this->routeOptions())->contains(
            fn (array $routes): bool => array_key_exists($record->link, $routes),
        );

        return [
            ...parent::formData($record),
            'custom_link' => ! $isListed,
            'text_link' => $record->link,
            'dropdown_link' => $isListed ? $record->link : null,
        ];
    }

    protected function input(array $data): array
    {
        return parent::input(['text_link' => null, 'dropdown_link' => null, ...$data]);
    }

    /**
     * The lists and "create" pages of all modules, by module.
     *
     * @return array<string, array<string, string>>
     */
    private function routeOptions(): array
    {
        $options = [];

        foreach (app(RoleRepository::class)->getModulePermissions() as $modules) {
            foreach ($modules as $module => $permissions) {
                foreach ($permissions as $permission => $label) {
                    if (array_intersect(['index', 'create'], explode('.', $permission)) !== []) {
                        $options[trans($module)][$permission] = trans($label);
                    }
                }
            }
        }

        return $options;
    }
}
