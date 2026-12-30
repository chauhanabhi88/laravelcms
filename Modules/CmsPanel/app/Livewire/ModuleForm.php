<?php

namespace Modules\CmsPanel\Livewire;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component as SchemaComponent;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\CmsPanel\Support\ClassicResult;

/**
 * The create and edit screen of an entity on its classic admin page, as a Filament form.
 *
 * It posts to the classic "store" and "update" actions, so their form requests have the last word
 * on what is valid. Rules on the fields only answer sooner. Do not use unique() or exists() here:
 * those look for a Filament panel.
 *
 * Render it with BackendController::filamentPage(), or inside <x-cmspanel::filament>.
 *
 * @property-read Schema $form
 */
abstract class ModuleForm extends ModuleScreen
{
    /**
     * The array the classic form wraps its fields in: "contact" for contact[name].
     */
    protected static ?string $inputKey = null;

    #[Locked]
    public int|string|null $recordId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected ?Model $record = null;

    /**
     * @return list<SchemaComponent>
     */
    abstract protected function fields(): array;

    #[Unexposed]
    public function mount(int|string|null $recordId = null): void
    {
        $this->recordId = $recordId;

        $this->authorizeAccess();

        $this->fillForm();
    }

    #[Unexposed]
    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    #[Unexposed]
    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->operation($this->isNew() ? 'create' : 'edit')
            ->statePath('data');
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields());
    }

    /**
     * Save and go back to the list, as the classic "Save" button does.
     */
    public function save(): void
    {
        $this->submit();
    }

    /**
     * Save and stay on the record, as the classic "Save & Continue" button does.
     */
    public function saveAndContinue(): void
    {
        $this->submit(['snc' => 1]);
    }

    public function deleteAction(): DeleteAction
    {
        return $this->deleteRecordAction()
            ->record($this->getRecord())
            ->hidden($this->isNew())
            ->action(fn () => $this->leave($this->runClassic('delete', parameters: [$this->recordId])));
    }

    #[Unexposed]
    public function render(): View
    {
        return view('cmspanel::livewire.module-form', ['cancelUrl' => $this->cancelUrl()]);
    }

    protected function cancelUrl(): ?string
    {
        return static::routeUrl('index');
    }

    /**
     * Buttons next to "Save", for example a preview.
     *
     * @return list<Action>
     */
    #[Unexposed]
    public function extraActions(): array
    {
        return [];
    }

    protected function isNew(): bool
    {
        return $this->recordId === null;
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::allows($this->isNew() ? 'create' : 'edit'), 403);

        $this->getRecord();
    }

    protected function getRecord(): ?Model
    {
        if ($this->isNew()) {
            return null;
        }

        return $this->record ??= static::repository()->find($this->recordId) ?? abort(404);
    }

    protected function fillForm(): void
    {
        $record = $this->getRecord();

        $this->form->fill($record === null ? null : $this->formData($record));
    }

    /**
     * What the fields show for a stored record. Translations go under their locale.
     *
     * @return array<string, mixed>
     */
    protected function formData(Model $record): array
    {
        $data = $record->attributesToArray();

        if (method_exists($record, 'translations')) {
            foreach ($record->translations as $translation) {
                $data[$translation->locale] = $translation->attributesToArray();
            }
        }

        return $data;
    }

    /**
     * Turn the state of the fields into what the classic form posts.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function input(array $data): array
    {
        return static::$inputKey === null ? $data : [static::$inputKey => $data];
    }

    /**
     * The field an error of the form request belongs to.
     */
    protected function errorField(string $key): string
    {
        return static::$inputKey === null ? $key : Str::chopStart($key, static::$inputKey.'.');
    }

    /**
     * @param  array<string, mixed>  $extra  the pressed button
     */
    protected function submit(array $extra = []): void
    {
        $input = [...$this->input($this->form->getState()), ...$extra];

        try {
            $result = $this->send($input);
        } catch (ValidationException $exception) {
            $this->showErrors($exception);
        }

        if (! $result->successful) {
            // Keep what was typed: the classic page would come back empty.
            $this->notify($result);

            return;
        }

        if ($extra === [] || $this->isNew()) {
            $this->leave($result);

            return;
        }

        $this->afterContinue($result);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function send(array $input): ClassicResult
    {
        return $this->isNew()
            ? $this->runClassic('store', $input)
            : $this->runClassic('update', $input, [$this->recordId]);
    }

    /**
     * The repository may have cleaned the input, so show what was stored.
     */
    protected function afterContinue(ClassicResult $result): void
    {
        $this->record = null;
        $this->fillForm();
        $this->notify($result);
    }

    /**
     * Follow the redirect of the classic action, with its flash message.
     */
    protected function leave(ClassicResult $result): void
    {
        session()->flash($result->successful ? 'success' : 'error', $result->message);

        $this->redirect($result->url);
    }

    /**
     * Put the errors of the form request at their fields, and the rest in a notification.
     *
     * @throws ValidationException
     */
    protected function showErrors(ValidationException $exception): never
    {
        $fields = array_map(fn (Field $field): string => $field->getStatePath(), $this->form->getFlatFields());
        $atFields = $elsewhere = [];

        foreach ($exception->errors() as $key => $messages) {
            $path = 'data.'.$this->errorField($key);

            if (in_array($path, $fields, true)) {
                $atFields[$path] = $messages;
            } else {
                array_push($elsewhere, ...$messages);
            }
        }

        if ($elsewhere !== []) {
            Notification::make()->danger()->title(implode(' ', $elsewhere))->send();
        }

        // Opens the tab with the first error, as Filament does for its own rules.
        $this->dispatch('form-validation-error', livewireId: $this->getId());

        throw ValidationException::withMessages($atFields);
    }

    /**
     * The same fields for every language, in tabs when there is more than one.
     *
     * @param  Closure(string): list<SchemaComponent>  $fields  receives the locale
     * @param  string  $name  sets apart several groups of language tabs on one form
     */
    protected function translatable(Closure $fields, string $name = 'languages'): SchemaComponent
    {
        $languages = getLanguageOptions();

        if (count($languages) === 1) {
            $locale = (string) array_key_first($languages);

            return Group::make($fields($locale))->statePath($locale)->columnSpanFull();
        }

        return Tabs::make($name)
            ->tabs(collect($languages)
                ->map(fn (string $language, string $locale): Tab => Tab::make($language)->statePath($locale)->schema($fields($locale)))
                ->values()
                ->all())
            ->activeTab(max(1, (int) array_search(app()->getLocale(), array_keys($languages), true) + 1))
            ->columnSpanFull();
    }

    /**
     * Write the slug while the title is typed: the one of the admin's language, if it has several.
     */
    protected function slugSource(TextInput $title, ?string $locale = null): TextInput
    {
        if ($locale !== null && $locale !== app()->getLocale()) {
            return $title;
        }

        return $title
            ->live(onBlur: true)
            ->afterStateUpdated(function (Set $set, ?string $state) use ($locale): void {
                if (filled($slug = Str::slug((string) $state))) {
                    $set($locale === null ? 'slug' : '../slug', $slug);
                }
            });
    }

    /**
     * The password and its confirmation, needed only for a new record.
     *
     * @param  string  $langPath  translation group with "password" and "cpassword"
     * @return list<TextInput>
     */
    protected function passwordFields(string $langPath): array
    {
        $isRevealable = (settings('core', 'view_password') ?: config('core.on')) == config('core.on');

        return array_map(
            fn (string $name, string $label): TextInput => TextInput::make($name)
                ->label(trans($langPath.'.'.$label))
                ->password()
                ->revealable($isRevealable)
                ->autocomplete('new-password')
                ->required($this->isNew()),
            ['password', 'password_confirmation'],
            ['password', 'cpassword'],
        );
    }

    protected function sortOrderField(): TextInput
    {
        return TextInput::make('sort_order')
            ->integer()
            ->minValue(0)
            ->maxValue(10 ** config('core.smallint_maxlength') - 1);
    }

    /**
     * An image upload with the limits of the module's settings. The form request checks them.
     */
    protected function imageField(string $name, string $module): FileUpload
    {
        $types = settings($module, 'image_type') ?: 'jpeg,jpg,png';
        $size = settings($module, 'max_upload_size');

        return FileUpload::make($name)
            ->disk(getStorageDisk())
            ->visibility('public')
            ->image()
            ->storeFiles(false)
            ->helperText(new HtmlString(collect([
                trans('core::core.image-note.file-type', ['file_type' => $types]),
                $size ? trans('core::core.image-note.max-size', ['size' => $size]) : null,
            ])->filter()->map(e(...))->implode('<br>')));
    }

    /**
     * What an image field holds for a stored file. A file that is gone shows as no image.
     */
    protected function storedImage(?string $file, string $folder): ?string
    {
        $path = $folder.'/'.$file;

        return filled($file) && Storage::disk(getStorageDisk())->exists($path) ? $path : null;
    }

    /**
     * Post an image field like the classic form: the new file, the "remove" box or nothing.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function imageInput(array $data, string $name, string $folder, string $removeInput): array
    {
        $image = $data[$name] ?? null;
        unset($data[$name]);

        if ($image instanceof TemporaryUploadedFile) {
            $data[$name] = $image;
        } elseif ($image === null && $this->storedImage($this->getRecord()?->getAttribute($name), $folder) !== null) {
            $data[$removeInput] = 1;
        }

        return $data;
    }
}
