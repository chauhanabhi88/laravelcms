<?php

namespace Modules\CmsPanel\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

abstract class EditModuleRecord extends EditRecord
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return static::getResource()::repository()->update($record, $data);
    }

    /**
     * The repository may have cleaned the input, so show what was stored.
     */
    protected function afterSave(): void
    {
        $this->fillForm();
    }
}
