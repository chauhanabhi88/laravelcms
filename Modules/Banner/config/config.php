<?php

return [
    'name' => 'Banner',
    'cache' => [
        'name' => 'Banner',
        'banner_group_name' => 'BannerGroup',
    ],
    'path' => 'app/public/Banner',
    'status' => [
        'enable' => 1,
        'disable' => 2,
    ],
    // end
    'lang_path' => 'banner::banner.labels',

    /*
    | Show the Filament list and form on the classic admin pages. Set it to false for the classic
    | ones. Run "php artisan optimize" afterwards.
    */
    'use_filament' => true,
];
