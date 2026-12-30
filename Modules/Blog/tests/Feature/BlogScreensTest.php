<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\Blog\Livewire\BlogCategoryForm;
use Modules\Blog\Livewire\BlogPostCommentForm;
use Modules\Blog\Livewire\BlogPostForm;
use Modules\Blog\Livewire\BlogPostsTable;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;
use Modules\Blog\Models\BlogPostComment;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();

    $this->disk = fakeUploads();
});

it('creates a category', function () {
    actingAsFullAdmin();

    Livewire::test(BlogCategoryForm::class)
        ->fillForm([
            'hi.title' => 'Khabar', 'hi.description' => 'Khabar', 'hi.meta_keywords' => 'Khabar', 'hi.meta_description' => 'Khabar',
            'en.title' => 'News', 'slug' => 'news', 'en.description' => '<p>All news</p>', 'en.meta_keywords' => 'news', 'en.meta_description' => 'All news',
            'sort_order' => 1, 'status' => true,
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.blog_category.index'));

    expect(BlogCategory::sole()->only('slug', 'status'))->toEqual(['slug' => 'news', 'status' => 1]);
});

it('creates a post with its categories, image and date', function () {
    $categories = [sampleRow('blog_category'), sampleRow('blog_category')];
    array_walk($categories, fn (int $id) => sampleRow('blog_category_translation', ['blog_category_id' => $id, 'title' => "Category {$id}"]));
    actingAsFullAdmin();

    Livewire::test(BlogPostForm::class)
        ->fillForm([
            'hi.title' => 'Namaste', 'hi.short_content' => 'Namaste', 'hi.content' => 'Namaste',
            'hi.meta_keywords' => 'Namaste', 'hi.meta_description' => 'Namaste',
            'en.title' => 'Hello world', 'slug' => 'hello-world', 'en.short_content' => '<p>Hi</p>', 'en.content' => '<p>Hello</p>',
            'en.meta_keywords' => 'hello', 'en.meta_description' => 'Hello',
            'blog_categories' => $categories, 'author' => 'Jane', 'post_date' => '2026-03-04', 'is_featured' => true,
            'image' => UploadedFile::fake()->image('post.png', 200, 200),
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.blog_post.index'));

    $post = BlogPost::sole();

    expect($post->only('slug', 'author', 'is_featured', 'status'))
        ->toEqual(['slug' => 'hello-world', 'author' => 'Jane', 'is_featured' => 1, 'status' => 2])
        ->and($post->post_date)->toStartWith('2026-03-04')
        ->and(DB::table('blog_post_category')->where('post_id', $post->id)->pluck('category_id')->all())->toEqual($categories);
    $this->disk->assertExists('blog/blogpost/'.$post->image);
});

it('refuses an image with another ratio than the settings', function () {
    sampleRow('blog_category');
    sampleRow('blog_category_translation');
    sampleRow('blog_post', ['image' => null]);
    sampleRow('blog_post_translation');
    sampleRow('blog_post_translation', ['locale' => 'hi']);
    sampleRow('blog_post_category');
    actingAsFullAdmin();

    Livewire::test(BlogPostForm::class, ['recordId' => 1])
        ->fillForm(['image' => UploadedFile::fake()->image('wide.png', 400, 200)])
        ->call('save')
        ->assertHasFormErrors(['image']);
});

it('switches a post off in the list', function () {
    sampleRow('blog_post');
    sampleRow('blog_post_translation');
    actingAsFullAdmin();

    Livewire::test(BlogPostsTable::class)->call('updateTableColumnState', 'toggle_status', '1', false);

    expect(BlogPost::sole()->status)->toEqual(config('core.disabled'));
});

it('decides about a comment once', function () {
    $status = config('blog.comment_status');
    sampleRow('customer');
    sampleRow('blog_post');
    sampleRow('blog_post_translation');
    sampleRow('blog_post_comment', ['status' => $status['pending']]);
    actingAsFullAdmin();
    $decision = collect($status)->first(fn (mixed $value): bool => $value != $status['pending']);

    Livewire::test(BlogPostCommentForm::class, ['recordId' => 1])
        ->fillForm(['status' => $decision])
        ->call('saveAndContinue')
        ->assertHasNoErrors()
        ->assertFormFieldDisabled('status')
        ->fillForm(['comment' => 'Edited'])
        ->call('save')
        ->assertHasNoErrors();

    expect(BlogPostComment::sole()->only('comment', 'status'))->toEqual(['comment' => 'Edited', 'status' => $decision]);
});
