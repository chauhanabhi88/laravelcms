<?php

namespace Modules\Column\Livewire;

use Illuminate\Http\Request;
use Modules\CmsPanel\Livewire\ModuleTable;
use Modules\Column\Repositories\ColumnRepository;

class ColumnsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.column';

    protected static string $repository = ColumnRepository::class;

    protected static string $langPath = 'column::column.labels';

    public static function modelLabel(): string
    {
        return trans('column::column.titles.column');
    }

    protected function columns(): array
    {
        $yesNoOptions = static::repository()->getYesNoOptions();

        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->textColumn('code'),
            $this->textColumn('menu'),
            $this->textColumn('description'),
            $this->optionColumn('is_sortable', $yesNoOptions),
            $this->textColumn('sort_order'),
            $this->optionColumn('is_default', $yesNoOptions),
            $this->dateColumn('created_at'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters(
            $request,
            static::repository()->getYesNoOptions(true),
            static::repository()->getMenuOptions(),
        );
    }
}
