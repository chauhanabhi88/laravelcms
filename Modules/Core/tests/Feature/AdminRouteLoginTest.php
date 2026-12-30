<?php

use Illuminate\Http\UploadedFile;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules();
    $this->uploads = fakeUploads();
});

it('sends a guest to the admin login instead of running the route', function (string $method, string $route, array $parameters) {
    $this->call($method, route($route, $parameters), ['columns' => [1 => 'true']])
        ->assertRedirect(route('backend_login'));
})->with([
    'editor image upload' => ['POST', 'admin.summernote.image_upload_temp', []],
    'column choice' => ['POST', 'admin.column.save', []],
    'grid filter reset' => ['GET', 'admin.reset_filter', ['module_name' => 'blog']],
]);

it('stores no file for a guest', function () {
    $this->post(route('admin.summernote.image_upload_temp'), ['image' => UploadedFile::fake()->image('photo.png')]);

    expect($this->uploads->allFiles())->toBeEmpty();
});

it('stores an editor image for any signed-in admin', function () {
    actingAsModuleAdmin([]);

    $response = $this->post(route('admin.summernote.image_upload_temp'), ['image' => UploadedFile::fake()->image('photo.png')])
        ->assertSuccessful();

    expect($response->json('imagePath'))->toStartWith('/storage/summernote_temp/')
        ->and($this->uploads->allFiles('summernote_temp'))->toHaveCount(1);
});

it('refuses an editor upload that is not an image', function (UploadedFile $file) {
    actingAsModuleAdmin([]);

    $this->post(route('admin.summernote.image_upload_temp'), ['image' => $file])
        ->assertUnprocessable()
        ->assertJson(['type' => 'error']);

    expect($this->uploads->allFiles())->toBeEmpty();
})->with([
    'php script' => fn () => UploadedFile::fake()->createWithContent('photo.php', '<?php echo 1;'),
    'html page' => fn () => UploadedFile::fake()->createWithContent('photo.html', '<html><body>x</body></html>'),
    'svg drawing' => fn () => UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
    // A real file: a fake one reports the type of its name, not of its content.
    'text renamed to png' => function () {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, 'not an image');

        return new UploadedFile($path, 'photo.png', null, null, true);
    },
]);
