<?php

namespace Modules\Banner\Livewire;

use Illuminate\Http\Request;
use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\Banner\Repositories\BannerRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class BannersTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.banner';

    protected static string $repository = BannerRepository::class;

    protected static string $langPath = 'banner::banner.labels';

    public static function modelLabel(): string
    {
        return trans('banner::banner.titles.head_title');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->imageColumn('image', config('banner.name')),
            $this->textColumn('title'),
            $this->textColumn('banner_group_title'),
            $this->textColumn('url'),
            $this->textColumn('code'),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters(
            $request,
            static::repository()->getStatusOptions(true),
            app(BannerGroupRepository::class)->getBannerGroups(true),
        );
    }
}
