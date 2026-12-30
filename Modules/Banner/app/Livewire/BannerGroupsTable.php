<?php

namespace Modules\Banner\Livewire;

use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class BannerGroupsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.bannergroup';

    protected static string $repository = BannerGroupRepository::class;

    protected static string $langPath = 'banner::banner.labels';

    public static function modelLabel(): string
    {
        return trans('banner::banner_group.titles.bannergroup');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('name'),
            $this->textColumn('code'),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }
}
