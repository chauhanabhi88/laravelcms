<?php

namespace Modules\Blog\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Blog\Models\BlogPostTranslation;
use Modules\Blog\Repositories\BlogPostRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class BlogPostsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.blog_post';

    protected static string $repository = BlogPostRepository::class;

    protected static string $langPath = 'blog::blog_post.labels';

    public static function modelLabel(): string
    {
        return trans('blog::blog_post.titles.blog_post');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->imageColumn('image', config('blog.name').'/'.config('blog.blog_post_name'), ['image-type' => 'resize', 'image-size' => 100]),
            $this->textColumn('title')->sortable(query: $this->sortByTranslation(BlogPostTranslation::class, 'blog_post_id')),
            // The Column module knows the author by this name.
            $this->textColumn('auther')->state(fn ($record): ?string => $record->author)->sortable(['author']),
            $this->textColumn('slug'),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->optionColumn('is_featured', static::repository()->getYesNoOptions()),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('translations');
    }
}
