<?php

namespace Modules\Block\Livewire;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Modules\Block\Repositories\BlockRepository;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;

class BlockForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.block';

    protected static string $repository = BlockRepository::class;

    public static function modelLabel(): string
    {
        return trans('block::block.titles.blocks');
    }

    protected function fields(): array
    {
        return [
            $this->translatable(fn (string $locale): array => [
                $this->slugSource(TextInput::make('title'), $locale)
                    ->label(trans('block::block.labels.title'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('content')
                    ->label(trans('block::block.labels.content'))
                    ->required()
                    ->rows(12),
            ]),
            TextInput::make('slug')
                ->label(trans('block::block.labels.slug'))
                ->required()
                ->maxLength(255),
            StatusToggle::make('is_enabled')->label(trans('block::block.labels.status')),
        ];
    }
}
