<?php

namespace Modules\CmsPanel\Livewire;

use Filament\Actions\Contracts\HasActions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Concerns\RestrictsFileUploadsToSchemaComponents;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\CmsPanel\Filament\Resources\ModuleResource;
use Modules\CmsPanel\Livewire\Concerns\InteractsWithModuleActions;

/**
 * A module's Filament form on a page of the classic admin.
 *
 * It edits the record whose id is passed as "recordId", or creates one when no id
 * is passed. Fields, permissions and repository come from the module's resource.
 *
 * Render it inside <x-cmspanel::filament>, which loads the assets.
 *
 * @property-read Schema $form
 */
abstract class ModuleForm extends Component implements HasActions, HasSchemas
{
    use InteractsWithModuleActions;
    use InteractsWithSchemas;
    use RestrictsFileUploadsToSchemaComponents;

    /**
     * @var class-string<ModuleResource>
     */
    protected static string $resource;

    #[Locked]
    public int|string|null $recordId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected ?Model $record = null;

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
            ->model($this->getRecord() ?? static::$resource::getModel())
            ->operation($this->recordId === null ? 'create' : 'edit')
            ->statePath('data');
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return static::$resource::form($schema);
    }

    /**
     * Save and go back to the list, as the classic "Save" button does.
     */
    public function save(): void
    {
        $this->saveRecord();

        $this->finish(static::$resource::getClassicUrl('index'));
    }

    /**
     * Save and stay on the record, as the classic "Save & Continue" button does.
     */
    public function saveAndContinue(): void
    {
        $isNew = $this->recordId === null;
        $record = $this->saveRecord();

        $this->finish($isNew ? static::$resource::getClassicUrl('edit', $record) : null);
    }

    /**
     * Shown when the record exists, the admin may delete it and there is a list to return to.
     */
    public function deleteAction(): DeleteAction
    {
        $listUrl = static::$resource::getClassicUrl('index');

        return static::$resource::deleteAction()
            ->record($this->getRecord())
            // Replaces Filament's own condition, which needs a record and fails on a new one.
            ->hidden($this->recordId === null || $listUrl === null)
            ->successNotification(null)
            ->after(fn () => session()->flash('success', $this->getDeletedMessage()))
            ->successRedirectUrl($listUrl);
    }

    #[Unexposed]
    public function render(): View
    {
        return view('cmspanel::livewire.module-form', [
            'cancelUrl' => static::$resource::getClassicUrl('index'),
        ]);
    }

    /**
     * Override these two to show the module's own messages.
     */
    protected function getSavedMessage(): string
    {
        return trans('cmspanel::cmspanel.messages.saved');
    }

    protected function getDeletedMessage(): string
    {
        return trans('cmspanel::cmspanel.messages.deleted');
    }

    protected function authorizeAccess(): void
    {
        abort_unless($this->recordId === null ? static::$resource::canCreate() : static::$resource::canEdit($this->getRecord()), 403);
    }

    protected function getRecord(): ?Model
    {
        if ($this->recordId === null) {
            return null;
        }

        return $this->record ??= static::$resource::repository()->find($this->recordId) ?? abort(404);
    }

    protected function fillForm(): void
    {
        $this->form->fill($this->getRecord()?->attributesToArray());
    }

    /**
     * Write through the repository, which strips HTML and flushes the cache.
     */
    protected function saveRecord(): Model
    {
        $data = $this->form->getState();
        $record = $this->getRecord();

        if ($record !== null) {
            return static::$resource::repository()->update($record, $data);
        }

        $record = static::$resource::repository()->create($data);
        $this->form->model($record)->saveRelationships();

        return $record;
    }

    /**
     * Leave the page with the classic flash message, or stay and show a toast.
     */
    protected function finish(?string $url): void
    {
        if ($url !== null) {
            session()->flash('success', $this->getSavedMessage());
            $this->redirect($url);

            return;
        }

        // The repository may have cleaned the input, so show what was stored.
        $this->record = null;
        $this->fillForm();

        Notification::make()->success()->title($this->getSavedMessage())->send();
    }
}
