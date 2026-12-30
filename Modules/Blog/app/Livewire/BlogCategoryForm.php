<?php

namespace Modules\Blog\Livewire;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Modules\Blog\Repositories\BlogCategoryRepository;
use Modules\CmsPanel\Forms\Components\HtmlEditor;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;

class BlogCategoryForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.blog_category';

    protected static string $repository = BlogCategoryRepository::class;

    public static function modelLabel(): string
    {
        return trans('blog::blog_category.titles.blog_category');
    }

    protected function fields(): array
    {
        return [
            $this->translatable(fn (string $locale): array => [
                $this->slugSource(TextInput::make('title'), $locale)
                    ->label(trans('blog::blog_category.labels.title'))
                    ->required()
                    ->maxLength(255),
                HtmlEditor::make('description')
                    ->label(trans('blog::blog_category.labels.description'))
                    ->required(),
                TextInput::make('meta_keywords')
                    ->label(trans('blog::blog_category.labels.meta_keywords'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('meta_description')
                    ->label(trans('blog::blog_category.labels.meta_description'))
                    ->required()
                    ->rows(4),
            ]),
            TextInput::make('slug')
                ->label(trans('blog::blog_category.labels.slug'))
                ->required()
                ->maxLength(255),
            $this->sortOrderField()
                ->label(trans('blog::blog_category.labels.sort_order'))
                ->required(),
            StatusToggle::make('status')->label(trans('blog::blog_category.labels.status')),
        ];
    }
}
