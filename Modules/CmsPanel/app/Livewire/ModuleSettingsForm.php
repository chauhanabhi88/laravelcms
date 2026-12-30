<?php

namespace Modules\CmsPanel\Livewire;

use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Modules\CmsPanel\Support\ClassicResult;

/**
 * A form on a page of its own, without a record: it saves to "<prefix>.save" and shows the page again.
 */
abstract class ModuleSettingsForm extends ModuleForm
{
    /**
     * What the fields show.
     *
     * @return array<string, mixed>
     */
    abstract protected function values(): array;

    #[Unexposed]
    public function render(): View
    {
        return view('cmspanel::livewire.module-settings-form', ['canSave' => static::allows('save')]);
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::allows('index'), 403);
    }

    protected function isNew(): bool
    {
        return false;
    }

    protected function getRecord(): ?Model
    {
        return null;
    }

    protected function fillForm(): void
    {
        $this->form->fill($this->values());
    }

    protected function send(array $input): ClassicResult
    {
        return $this->runClassic('save', $input);
    }
}
