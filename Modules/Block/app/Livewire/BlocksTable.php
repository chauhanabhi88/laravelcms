<?php

namespace Modules\Block\Livewire;

use Illuminate\Http\Request;
use Modules\Block\Repositories\BlockRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class BlocksTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.block';

    protected static string $repository = BlockRepository::class;

    protected static string $langPath = 'block::block.labels';

    public static function modelLabel(): string
    {
        return trans('block::block.titles.blocks');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('title'),
            $this->optionColumn('is_enabled', static::repository()->getStatusOptions()),
            $this->dateColumn('created_at'),
            $this->toggleColumn('is_enabled'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request, getLanguageOptions(true), static::repository()->getStatusOptions(true));
    }
}
