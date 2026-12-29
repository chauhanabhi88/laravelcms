<?php

namespace Modules\CmsPanel\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

abstract class CreateModuleRecord extends CreateRecord
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return static::getResource()::repository()->create($data);
    }
}
