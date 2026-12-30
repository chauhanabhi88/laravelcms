<?php

namespace Modules\Attribute\Livewire;

use Modules\Attribute\Repositories\AttributeRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class AttributesTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.attribute';

    protected static string $repository = AttributeRepository::class;

    protected static string $langPath = 'attribute::attribute.labels';

    public static function modelLabel(): string
    {
        return trans('attribute::attribute.titles.attribute');
    }

    protected function columns(): array
    {
        $yesNoOptions = static::repository()->getYesNoOptions();

        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->textColumn('code'),
            $this->textColumn('input_type'),
            $this->optionColumn('is_required', $yesNoOptions),
            $this->optionColumn('custom_value', $yesNoOptions),
            $this->dateColumn('created_at'),
        ];
    }
}
