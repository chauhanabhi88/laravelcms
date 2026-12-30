<?php

use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Banner\Livewire\BannerForm;
use Modules\Banner\Livewire\BannerGroupForm;
use Modules\Banner\Models\Banner;
use Modules\Banner\Models\BannerGroup;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateAllModules();

    sampleRow('banner_group');
    sampleRow('banner_group_translation');

    $this->disk = fakeUploads();
});

it('creates a banner with its image', function () {
    actingAsFullAdmin();

    Livewire::test(BannerForm::class)
        ->fillForm([
            'hi.title' => 'Sale',
            'hi.content' => 'Sab kuchh',
            'en.title' => 'Sale',
            'en.content' => 'Everything must go',
            'group_id' => 1,
            'code' => 'sale',
            'sort_order' => 5,
            'image' => UploadedFile::fake()->image('sale.png', 300, 200),
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.banner.index'));

    $banner = Banner::sole();

    expect($banner->only('code', 'status', 'is_featured'))->toEqual(['code' => 'sale', 'status' => 2, 'is_featured' => 2])
        ->and($banner->image)->toEndWith('.png');
    $this->disk->assertExists('banner/'.$banner->image);
});

it('needs an image for a new banner only', function () {
    sampleRow('banner', ['url' => null, 'image' => null]);
    sampleRow('banner_translation');
    sampleRow('banner_translation', ['locale' => 'hi']);
    actingAsFullAdmin();

    Livewire::test(BannerForm::class)->call('save')->assertHasFormErrors(['image' => 'required']);
    Livewire::test(BannerForm::class, ['recordId' => 1])->call('save')->assertHasNoErrors();
});

it('replaces and removes the image', function () {
    sampleRow('banner', ['url' => null, 'image' => 'sample-old.png']);
    sampleRow('banner_translation');
    sampleRow('banner_translation', ['locale' => 'hi']);
    $this->disk->put('banner/sample-old.png', 'old');
    actingAsFullAdmin();

    Livewire::test(BannerForm::class, ['recordId' => 1])
        ->set('data.image', [])
        ->fillForm(['image' => UploadedFile::fake()->image('new.png', 300, 200)])
        ->call('saveAndContinue')
        ->assertHasNoErrors();

    $image = Banner::sole()->image;
    expect($image)->not->toBe('sample-old.png');
    $this->disk->assertMissing('banner/sample-old.png');
    $this->disk->assertExists('banner/'.$image);

    Livewire::test(BannerForm::class, ['recordId' => 1])
        ->fillForm(['image' => null])
        ->call('save')
        ->assertHasNoErrors();

    expect(Banner::sole()->image)->toBeNull();
    $this->disk->assertMissing('banner/'.$image);
});

it('refuses a file type the settings do not allow', function () {
    moduleSettings('banner', ['image_type' => 'png']);
    sampleRow('banner', ['url' => null, 'image' => null]);
    sampleRow('banner_translation');
    sampleRow('banner_translation', ['locale' => 'hi']);
    actingAsFullAdmin();

    Livewire::test(BannerForm::class, ['recordId' => 1])
        ->fillForm(['image' => UploadedFile::fake()->image('photo.gif', 300, 200)])
        ->call('save')
        ->assertHasFormErrors(['image']);
});

it('creates a banner group', function () {
    actingAsFullAdmin();

    Livewire::test(BannerGroupForm::class)
        ->fillForm(['en.name' => 'Home', 'hi.name' => 'Ghar', 'code' => 'home', 'sort_order' => 1, 'status' => true])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.bannergroup.index'));

    expect(BannerGroup::latest('id')->first()->only('code', 'status'))->toEqual(['code' => 'home', 'status' => 1]);
});
