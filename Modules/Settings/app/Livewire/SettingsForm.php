<?php

namespace Modules\Settings\Livewire;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Js;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\CmsPanel\Livewire\ModuleSettingsForm;
use Modules\Settings\Repositories\SettingsRepository;
use Nwidart\Modules\Contracts\RepositoryInterface;
use Nwidart\Modules\Module;

/**
 * The settings every module declares in its config/settings.php, one tab per module.
 *
 * @phpstan-type Definition array{type: string, storage: string, env_key?: string, label?: string, comment?: string, placeholder?: string, help?: string, default?: mixed, options?: array<int|string, string>, min?: int, max?: int, rows?: int}
 */
class SettingsForm extends ModuleSettingsForm
{
    /**
     * Shown for a stored password. The classic action keeps the password when it gets this back.
     */
    private const string PASSWORD_MASK = '************';

    protected static string $routePrefix = 'admin.settings';

    protected static string $repository = SettingsRepository::class;

    /**
     * @var array<string, array<string, array<string, Definition>>>|null
     */
    private ?array $definitions = null;

    public static function modelLabel(): string
    {
        return trans('settings::settings.titles.setting');
    }

    protected function fields(): array
    {
        $modules = array_keys($this->definitions());

        return [
            Tabs::make('modules')
                ->vertical()
                ->persistTabInQueryString('module')
                ->activeTab((int) array_search(old('tabpanel'), $modules, true) + 1)
                ->tabs(array_map($this->moduleTab(...), $modules))
                ->columnSpanFull(),
        ];
    }

    protected function values(): array
    {
        $values = [];

        foreach ($this->definitions() as $module => $groups) {
            $stored = $this->storedValues($module);

            foreach (array_merge(...array_values($groups)) as $name => $definition) {
                $field = $this->fieldName($name, $definition);
                $values[$module][$field] = $stored[$field] ?? $definition['default'] ?? null;
            }
        }

        return $values;
    }

    /**
     * Save the modules that differ from what is stored, like the classic page saves the ones that were opened.
     */
    protected function submit(array $extra = []): void
    {
        [$input, $environment] = $this->changes($this->form->getState());

        if ($input !== [] || $environment === []) {
            $result = $this->runClassic('save', $input);

            if (! $result->successful || $environment === []) {
                $result->successful ? $this->afterContinue($result) : $this->notify($result);

                return;
            }
        }

        $this->postEnvironment($environment);
    }

    private function moduleTab(string $module): Tab
    {
        $sections = [];

        foreach ($this->definitions()[$module] as $heading => $fields) {
            $sections[] = Section::make(trans($heading))
                ->schema(array_map($this->field(...), array_keys($fields), $fields))
                ->columns(2)
                ->collapsible();
        }

        return Tab::make($this->modules()->find($module)->getName())
            ->key($module)
            ->statePath($module)
            ->schema($sections);
    }

    /**
     * @param  Definition  $definition
     */
    private function field(string $name, array $definition): Field
    {
        $placeholder = isset($definition['placeholder']) ? trans($definition['placeholder']) : null;
        $comment = $definition['comment'] ?? $definition['help'] ?? null;
        $field = $this->fieldName($name, $definition);

        $field = match ($definition['type']) {
            'image' => FileUpload::make($field)->disk('public')->visibility('public')->image()->storeFiles(false),
            'number' => $this->numberField($field, $definition)->placeholder($placeholder),
            'password' => TextInput::make($field)->password()->autocomplete('new-password')->placeholder($placeholder),
            'select' => Select::make($field)
                ->options(array_filter($definition['options'], fn (int|string $value): bool => $value !== '', ARRAY_FILTER_USE_KEY))
                ->searchable(count($definition['options']) > 10),
            'textarea' => Textarea::make($field)->rows($definition['rows'] ?? 3)->placeholder($placeholder),
            default => TextInput::make($field)->placeholder($placeholder),
        };

        return $field
            ->label(isset($definition['label']) ? trans($definition['label']) : $name)
            ->helperText($comment === null ? null : trans($comment));
    }

    /**
     * @param  Definition  $definition
     */
    private function numberField(string $name, array $definition): TextInput
    {
        $limits = array_filter(['min' => $definition['min'] ?? 0, 'max' => $definition['max'] ?? null], is_numeric(...));

        // Not numeric(): it would store numbers where the classic form stores text.
        return TextInput::make($name)
            ->type('number')
            ->extraInputAttributes($limits)
            ->rules(['nullable', 'numeric', ...array_map(
                fn (string $rule, int|string $limit): string => "{$rule}:{$limit}",
                array_keys($limits),
                $limits,
            )]);
    }

    /**
     * What the classic action needs: all values of each changed module, and the changed lines of the .env file.
     *
     * @param  array<string, array<string, mixed>>  $data
     * @return array{array<string, mixed>, array<string, array<string, mixed>>}
     */
    private function changes(array $data): array
    {
        $input = $environment = [];

        foreach ($this->definitions() as $module => $groups) {
            $stored = $this->storedValues($module);
            $values = [];
            $isChanged = false;

            foreach (array_merge(...array_values($groups)) as $name => $definition) {
                $field = $this->fieldName($name, $definition);
                $value = $data[$module][$field] ?? null;
                $hasChanged = $value instanceof TemporaryUploadedFile || (string) $value !== (string) ($stored[$field] ?? '');

                if ($definition['storage'] !== 'db') {
                    if ($hasChanged) {
                        $environment[$module][$field] = (string) $value;
                    }

                    continue;
                }

                $isChanged = $isChanged || $hasChanged;

                if ($definition['type'] !== 'image') {
                    $values[$field] = $value;
                } elseif ($hasChanged) {
                    $input[$value === null ? 'db_remove' : 'db_file'][$module][$field] = $value ?? 1;
                }
            }

            if ($isChanged) {
                $input['db'][$module] = $values;
            }
        }

        return [$input, $environment];
    }

    /**
     * The classic action rebuilds the config cache after it writes the .env file. That boots the
     * application a second time, which a running Livewire request does not survive, so the browser
     * posts these values like the classic form does.
     *
     * @param  array<string, array<string, mixed>>  $environment
     */
    private function postEnvironment(array $environment): void
    {
        $url = Js::from(static::routeUrl('save'));
        $fields = ['_token' => csrf_token()];

        foreach ($environment as $module => $values) {
            $fields['last_module'] = $module;

            foreach ($values as $key => $value) {
                $fields["env[{$module}][{$key}]"] = $value;
            }
        }

        $fields = Js::from($fields);

        $this->js(<<<JS
            const form = Object.assign(document.createElement('form'), { method: 'post', action: {$url} })

            for (const [name, value] of Object.entries({$fields})) {
                form.append(Object.assign(document.createElement('input'), { type: 'hidden', name, value }))
            }

            document.body.append(form)
            form.submit()
        JS);
    }

    /**
     * The stored values by field, passwords masked.
     *
     * @return array<string, mixed>
     */
    private function storedValues(string $module): array
    {
        $settings = json_decode(static::repository()->getModuleSettings($module)?->value ?? '', true) ?: [];
        $values = [];

        foreach (array_merge(...array_values($this->definitions()[$module])) as $name => $definition) {
            $value = $definition['storage'] === 'db' ? ($settings[$name] ?? null) : config($name);

            $values[$this->fieldName($name, $definition)] = $definition['type'] === 'password' && filled($value)
                ? self::PASSWORD_MASK
                : $value;
        }

        return $values;
    }

    /**
     * A setting of the .env file goes by its key there: the name of its config value has dots.
     *
     * @param  Definition  $definition
     */
    private function fieldName(string $name, array $definition): string
    {
        return $definition['storage'] === 'db' ? $name : $definition['env_key'];
    }

    /**
     * Module, heading, setting name. Without the permission to open the others, only the first module.
     *
     * @return array<string, array<string, array<string, Definition>>>
     */
    private function definitions(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        $definitions = collect($this->modules()->all())
            ->filter(fn (Module $module): bool => is_file($module->getPath().'/config/settings.php'))
            ->mapWithKeys(fn (Module $module): array => [
                $module->getLowerName() => require $module->getPath().'/config/settings.php',
            ]);

        return $this->definitions = $definitions
            ->take(static::allows('getModuleSetting') ? $definitions->count() : 1)
            ->all();
    }

    private function modules(): RepositoryInterface
    {
        return app(RepositoryInterface::class);
    }
}
