<?php

namespace Modules\Banner\Livewire;

use Filament\Forms\Components\TextInput;
use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;

class BannerGroupForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.bannergroup';

    protected static string $repository = BannerGroupRepository::class;

    public static function modelLabel(): string
    {
        return trans('banner::banner_group.titles.bannergroup');
    }

    protected function fields(): array
    {
        return [
            $this->translatable(fn (string $locale): array => [
                TextInput::make('name')
                    ->label(trans('banner::banner_group.labels.name'))
                    ->required()
                    ->maxLength(255),
            ]),
            TextInput::make('code')
                ->label(trans('banner::banner_group.labels.code'))
                ->required()
                ->maxLength(255),
            $this->sortOrderField()
                ->label(trans('banner::banner_group.labels.sort_order'))
                ->required(),
            StatusToggle::make('status')->label(trans('banner::banner_group.labels.status')),
        ];
    }
}
