<?php

namespace Modules\Blog\Livewire;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Modules\Blog\Repositories\BlogPostCommentRepository;
use Modules\Blog\Repositories\BlogPostRepository;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Customer\Repositories\CustomerRepository;

class BlogPostCommentForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.blog_post_comment';

    protected static string $repository = BlogPostCommentRepository::class;

    protected static ?string $inputKey = 'comment';

    public static function modelLabel(): string
    {
        return trans('blog::blog_post_comment.titles.blog_post_comment');
    }

    protected function fields(): array
    {
        return [
            TextInput::make('subject')
                ->label(trans('blog::blog_post_comment.labels.subject'))
                ->disabled(),
            TextInput::make('post_title')
                ->label(trans('blog::blog_post_comment.labels.post_title'))
                ->disabled(),
            Textarea::make('comment')
                ->label(trans('blog::blog_post_comment.labels.comment'))
                ->required()
                ->rows(6)
                ->columnSpanFull(),
            TextInput::make('customer_name')
                ->label(trans('blog::blog_post_comment.labels.customer_name'))
                ->disabled(),
            // Approving or rejecting a comment is final.
            Select::make('status')
                ->label(trans('blog::blog_post_comment.labels.status'))
                ->options(static::repository()->getCommentStatusOption())
                ->required()
                ->disabled(fn (): bool => $this->getRecord()->status != config('blog.comment_status.pending')),
        ];
    }

    protected function formData(Model $record): array
    {
        return [
            ...parent::formData($record),
            'post_title' => head(app(BlogPostRepository::class)->getAllPostTitle($record->post_id)) ?: null,
            'customer_name' => head(app(CustomerRepository::class)->getAllCustomerName($record->customer_id)) ?: null,
        ];
    }
}
