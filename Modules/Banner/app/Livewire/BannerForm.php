<?php

namespace Modules\Banner\Livewire;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Modules\Banner\Repositories\BannerGroupRepository;
use Modules\Banner\Repositories\BannerRepository;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;

class BannerForm extends ModuleForm
{
    private const string FOLDER = 'banner';

    protected static string $routePrefix = 'admin.banner';

    protected static string $repository = BannerRepository::class;

    public static function modelLabel(): string
    {
        return trans('banner::banner.titles.head_title');
    }

    protected function fields(): array
    {
        return [
            $this->translatable(fn (string $locale): array => [
                TextInput::make('title')
                    ->label(trans('banner::banner.labels.title'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('content')
                    ->label(trans('banner::banner.labels.content'))
                    ->required()
                    ->rows(6),
            ]),
            Select::make('group_id')
                ->label(trans('banner::banner.labels.banner_group'))
                ->options(fn (): array => app(BannerGroupRepository::class)->getBannerGroups())
                ->required(),
            TextInput::make('code')
                ->label(trans('banner::banner.labels.code'))
                ->required()
                ->maxLength(255),
            $this->imageField('image', 'banner')
                ->label(trans('banner::banner.labels.banner_image'))
                ->required($this->isNew()),
            TextInput::make('url')
                ->label(trans('banner::banner.labels.url'))
                ->url(),
            $this->sortOrderField()
                ->label(trans('banner::banner.labels.sort_order'))
                ->required(),
            StatusToggle::make('is_featured')->label(trans('banner::banner.labels.is_featured')),
            StatusToggle::make('status')->label(trans('banner::banner.labels.status')),
        ];
    }

    protected function formData(Model $record): array
    {
        return [
            ...parent::formData($record),
            'image' => $this->storedImage($record->image, self::FOLDER),
        ];
    }

    protected function input(array $data): array
    {
        return $this->imageInput($data, 'image', self::FOLDER, 'remove_banner');
    }
}
