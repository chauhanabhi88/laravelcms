<?php

namespace Modules\Settings\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Settings\Events\SettingsSaved;
use Modules\Settings\Livewire\SettingsForm;
use Modules\Settings\Models\Settings;
use Modules\Settings\Repositories\SettingsRepository;
use Nwidart\Modules\Contracts\RepositoryInterface;

class SettingsController extends BackendController
{
    protected $settings;

    public function __construct(SettingsRepository $settings)
    {
        parent::__construct();
        $this->settings = $settings;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(RepositoryInterface $modules)
    {
        try {
            if ($this->usesFilament('settings')) {
                return $this->filamentPage(trans('settings::settings.titles.setting'), SettingsForm::class);
            }

            $settings = $this->settings;
            $moduleList = $modules->all();

            return view('settings::backend.index', compact('moduleList', 'settings'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard.index', updateUrlParams())->with('error', $e->getMessage());
        }
    }

    public function getModuleSetting(Request $request, RepositoryInterface $modules)
    {
        try {
            $setting = $this->settings->getModuleSettings($request->get('module'));

            $settingData = [];
            if ($setting) {
                $settingData = json_decode($setting->value, true);
            }

            $module = $modules->find($request->get('module'));
            $path = $module->getPath();
            if (file_exists($path.'/config/settings.php')) {
                $elements = require $path.'/config/settings.php';
                $view = view('settings::backend.partials.settings', compact('elements', 'module', 'settingData'));
            }

            return response()->json([
                'type' => 'success',
                'content' => [
                    'element' => $module->getLowerName().'-content',
                    'html' => $view->__toString(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function save(Request $request, Settings $settingEntity, RepositoryInterface $modules)
    {
        $redirectTab = null;
        try {

            $params = $request->all();
            $firstModuleSettingOn = 1;
            $redirectTab = $params['last_module'] ?? null;
            $moduleNames = collect(array_keys($params['db'] ?? []))
                ->merge(array_keys($request->file('db_file') ?? []))
                ->merge(array_keys($params['db_remove'] ?? []))
                ->unique();

            if ($moduleNames->isNotEmpty()) {
                foreach ($moduleNames as $moduleName) {
                    $settings = $this->settings->getModuleSettings($moduleName);
                    $oldValues = $settings ? (json_decode($settings->value, true) ?: []) : [];
                    $values = $params['db'][$moduleName] ?? $oldValues;
                    $passwordFields = [];
                    $elements = [];

                    $module = $modules->find($moduleName);
                    $path = $module->getPath();

                    if (file_exists($path.'/config/settings.php')) {
                        $elements = require $path.'/config/settings.php';

                        $passwordFields = collect($elements)
                            ->flatMap(fn ($settings) => $settings)
                            ->filter(fn ($field) => ($field['type'] ?? null) === 'password')
                            ->keys()
                            ->toArray();

                        foreach ($passwordFields as $passwordField) {
                            if (($values[$passwordField] ?? null) === '************') {
                                if ($settings) {
                                    $oldStoredValue = $oldValues[$passwordField] ?? null;
                                    $values[$passwordField] = $oldStoredValue;
                                }
                            }
                        }
                    }

                    [$values, $newFiles, $oldFiles] = $this->handleSettingFiles($request, $moduleName, $elements, $values, $oldValues);

                    try {
                        $data = [
                            'name' => $moduleName,
                            'value' => json_encode($values, JSON_THROW_ON_ERROR),
                        ];

                        if (! $settings) {
                            $this->settings->create($data, ['value']);
                        } else {
                            $this->settings->update($settings, $data, ['value']);
                        }
                    } catch (\Throwable $e) {
                        Storage::disk('public')->delete($newFiles);

                        throw $e;
                    }

                    Storage::disk('public')->delete($oldFiles);

                    SettingsSaved::dispatch(
                        $moduleName,
                        $this->maskSecrets($oldValues, $passwordFields),
                        $this->maskSecrets($values, $passwordFields),
                        auth()->id() ? (int) auth()->id() : null,
                    );
                }
                $this->settings->flushCache(config('settings.name'));
            }
            if (isset($params['env']) && $params['env']) {
                $envData = [];
                foreach ($params['env'] as $moduleName => $values) {
                    $envData += $values;
                }
                if ($envData) {
                    $this->settings->setEnvironmentValues($envData);
                    $response = redirect()->route('admin.settings.index', updateUrlParams())->withInput(['tab' => '#'.$redirectTab.'-tab', 'tabpanel' => $redirectTab, 'firstModuleSettingOn' => $firstModuleSettingOn])->with('success', trans('settings::settings.messages.updated_success'));
                    \Artisan::call('config:cache');

                    return $response;
                }
            }

            return redirect()->route('admin.settings.index', updateUrlParams())->withInput(['tab' => '#'.$redirectTab.'-tab', 'tabpanel' => $redirectTab, 'firstModuleSettingOn' => $firstModuleSettingOn])->with('success', trans('settings::settings.messages.updated_success'));
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.index', updateUrlParams())->withInput(['tab' => '#'.$redirectTab.'-tab'])->with('error', $e->getMessage());
        }
    }

    /**
     * Apply image uploads and removals for one module tab.
     *
     * Validates every uploaded file before anything is stored. An image field that is neither
     * uploaded nor removed keeps its stored path (the form has no text input for it).
     *
     * @param  array<string, array<string, array<string, mixed>>>  $elements  The module's config/settings.php.
     * @param  array<string, mixed>  $values  Posted values for the module.
     * @param  array<string, mixed>  $oldValues  Values currently stored.
     * @return array{0: array<string, mixed>, 1: array<int, string>, 2: array<int, string>} Values to store, newly stored files, replaced files to delete once saved.
     *
     * @throws ValidationException
     */
    private function handleSettingFiles(Request $request, string $moduleName, array $elements, array $values, array $oldValues): array
    {
        $imageFields = collect($elements)
            ->flatMap(fn ($fields) => $fields)
            ->filter(fn ($field) => ($field['type'] ?? null) === 'image' && ($field['storage'] ?? 'db') === 'db');

        $uploads = [];
        foreach ($imageFields as $key => $definition) {
            $file = $request->file("db_file.{$moduleName}.{$key}");
            if (! $file) {
                continue;
            }

            $mimes = $definition['mimes'] ?? 'jpg,jpeg,png,webp';
            $maxKb = (int) ($definition['max_kb'] ?? 2048);
            // A field may add its own rules (e.g. `dimensions`) and a message for them.
            $rules = ['file', 'mimes:'.$mimes, 'max:'.$maxKb, ...($definition['rules'] ?? [])];
            $messages = isset($definition['dimensions_message'])
                ? ['file.dimensions' => trans($definition['dimensions_message'])]
                : [];
            Validator::make(['file' => $file], ['file' => $rules], $messages + [
                'file.*' => trans('settings::settings.messages.invalid_image', [
                    'field' => $key,
                    'types' => $mimes,
                    'max' => $maxKb,
                ]),
            ])->validate();

            if (strtolower($file->getClientOriginalExtension()) === 'svg' || $file->getMimeType() === 'image/svg+xml') {
                $contents = (string) file_get_contents($file->getRealPath());
                if ($key !== 'logo' || preg_match('/<script|\bon\w+\s*=|javascript:/i', $contents)) {
                    throw ValidationException::withMessages([
                        'file' => trans('settings::settings.messages.invalid_svg', ['field' => $key]),
                    ]);
                }
            }

            $uploads[$key] = $file;
        }

        $newFiles = [];
        $oldFiles = [];
        foreach ($imageFields as $key => $definition) {
            $old = $oldValues[$key] ?? null;
            $removeRequested = (bool) $request->input("db_remove.{$moduleName}.{$key}");

            if (isset($uploads[$key])) {
                $extension = strtolower($uploads[$key]->getClientOriginalExtension() ?: $uploads[$key]->guessExtension() ?: 'png');
                $name = $key.'-'.now()->format('YmdHisu').'.'.$extension;
                $stored = Storage::disk('public')->putFileAs('settings/'.$moduleName, $uploads[$key], $name);
                $newFiles[] = $stored;
                $values[$key] = $stored;
                if ($old && str_starts_with($old, 'settings/')) {
                    $oldFiles[] = $old;
                }
            } elseif ($removeRequested) {
                $values[$key] = '';
                if ($old && str_starts_with($old, 'settings/')) {
                    $oldFiles[] = $old;
                }
            } elseif ($old !== null) {
                $values[$key] = $old;
            }
        }

        return [$values, $newFiles, $oldFiles];
    }

    /**
     * Replace secret values with '***' so event listeners never receive them.
     *
     * @param  array<string, mixed>  $values
     * @param  array<int, string>  $passwordFields
     * @return array<string, mixed>
     */
    private function maskSecrets(array $values, array $passwordFields): array
    {
        foreach ($passwordFields as $field) {
            if (array_key_exists($field, $values) && $values[$field] !== null && $values[$field] !== '') {
                $values[$field] = '***';
            }
        }

        return $values;
    }
}
