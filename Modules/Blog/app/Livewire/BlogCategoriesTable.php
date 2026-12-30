<?php

namespace Modules\Blog\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Blog\Models\BlogCategoryTranslation;
use Modules\Blog\Repositories\BlogCategoryRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class BlogCategoriesTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.blog_category';

    protected static string $repository = BlogCategoryRepository::class;

    protected static string $langPath = 'blog::blog_category.labels';

    public static function modelLabel(): string
    {
        return trans('blog::blog_category.titles.blog_category');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('title')->sortable(query: $this->sortByTranslation(BlogCategoryTranslation::class, 'blog_category_id')),
            $this->optionColumn('status', static::repository()->getStatusOptions()),
            $this->dateColumn('created_at'),
            $this->toggleColumn('status'),
        ];
    }

    protected function query(Request $request): Builder
    {
        return parent::query($request)->with('translations');
    }
}
