<?php

namespace Modules\Pages\Livewire;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Modules\CmsPanel\Forms\Components\HtmlEditor;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Pages\Repositories\PagesRepository;

class PageForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.page';

    protected static string $repository = PagesRepository::class;

    public static function modelLabel(): string
    {
        return trans('pages::pages.titles.pages');
    }

    protected function fields(): array
    {
        return [
            $this->translatable(fn (string $locale): array => [
                $this->slugSource(TextInput::make('title'), $locale)
                    ->label(trans('pages::pages.labels.title'))
                    ->required()
                    ->maxLength(255),
                HtmlEditor::make('body')
                    ->label(trans('pages::pages.labels.body'))
                    ->required(),
                TextInput::make('meta_title')
                    ->label(trans('pages::pages.labels.meta_title'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('meta_description')
                    ->label(trans('pages::pages.labels.meta_description'))
                    ->maxLength(255)
                    ->rows(5),
            ]),
            TextInput::make('slug')
                ->label(trans('pages::pages.labels.slug'))
                ->required()
                ->maxLength(255),
            StatusToggle::make('status')->label(trans('pages::pages.labels.status')),
        ];
    }
}
