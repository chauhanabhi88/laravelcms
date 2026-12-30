<?php

namespace Modules\Blog\Livewire;

use Illuminate\Http\Request;
use Modules\Blog\Models\BlogPostComment;
use Modules\Blog\Repositories\BlogPostCommentRepository;
use Modules\CmsPanel\Livewire\ModuleTable;

class BlogPostCommentsTable extends ModuleTable
{
    protected static string $routePrefix = 'admin.blog_post_comment';

    protected static string $repository = BlogPostCommentRepository::class;

    protected static string $langPath = 'blog::blog_post_comment.labels';

    public static function modelLabel(): string
    {
        return trans('blog::blog_post_comment.titles.blog_post_comment');
    }

    protected function columns(): array
    {
        return [
            $this->textColumn('id'),
            $this->textColumn('subject'),
            $this->textColumn('title'),
            $this->textColumn('first_name')->state(fn (BlogPostComment $record): string => trim($record->first_name.' '.$record->last_name)),
            $this->textColumn('comment'),
            $this->optionColumn('status', static::repository()->getCommentStatusOption()),
            $this->dateColumn('created_at'),
        ];
    }

    protected function filters(Request $request): array
    {
        return static::repository()->getFilters($request, static::repository()->getCommentStatusOption(true));
    }
}
