<?php

namespace Modules\Blog\Livewire;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Modules\Blog\Repositories\BlogCategoryRepository;
use Modules\Blog\Repositories\BlogPostCategoryRelationRepository;
use Modules\Blog\Repositories\BlogPostRepository;
use Modules\CmsPanel\Forms\Components\HtmlEditor;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;

class BlogPostForm extends ModuleForm
{
    private const string FOLDER = 'blog/blogpost';

    protected static string $routePrefix = 'admin.blog_post';

    protected static string $repository = BlogPostRepository::class;

    public static function modelLabel(): string
    {
        return trans('blog::blog_post.titles.blog_post');
    }

    protected function fields(): array
    {
        return [
            $this->translatable(fn (string $locale): array => [
                $this->slugSource(TextInput::make('title'), $locale)
                    ->label(trans('blog::blog_post.labels.title'))
                    ->required()
                    ->maxLength(255),
                HtmlEditor::make('short_content')
                    ->label(trans('blog::blog_post.labels.short_content'))
                    ->required(),
                HtmlEditor::make('content')
                    ->label(trans('blog::blog_post.labels.content'))
                    ->required(),
                TextInput::make('meta_keywords')
                    ->label(trans('blog::blog_post.labels.meta_keywords'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('meta_description')
                    ->label(trans('blog::blog_post.labels.meta_description'))
                    ->required()
                    ->rows(4),
            ]),
            Select::make('blog_categories')
                ->label(trans('blog::blog_post.labels.blog_categories'))
                ->options(fn (): array => app(BlogCategoryRepository::class)->getAllBlogCategory())
                ->multiple()
                ->required(),
            TextInput::make('slug')
                ->label(trans('blog::blog_post.labels.slug'))
                ->required()
                ->maxLength(255),
            $this->imageField('image', 'blog')->label(trans('blog::blog_post.labels.image')),
            TextInput::make('author')
                ->label(trans('blog::blog_post.labels.author'))
                ->required()
                ->maxLength(255),
            DatePicker::make('post_date')
                ->label(trans('blog::blog_post.labels.post_date'))
                ->required(),
            StatusToggle::make('is_featured')->label(trans('blog::blog_post.labels.is_featured')),
            StatusToggle::make('status')->label(trans('blog::blog_post.labels.status')),
        ];
    }

    protected function formData(Model $record): array
    {
        return [
            ...parent::formData($record),
            'image' => $this->storedImage($record->image, self::FOLDER),
            'blog_categories' => app(BlogPostCategoryRelationRepository::class)->getAllPostCategories($record->id),
        ];
    }

    protected function input(array $data): array
    {
        $data['post_date'] = Carbon::parse($data['post_date'])->format(config('core.encrypt.php_datepicker_format'));

        return $this->imageInput($data, 'image', self::FOLDER, 'remove_image');
    }
}
