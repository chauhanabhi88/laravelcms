<?php

return [
    'name' => 'Contact',
    'lang_path' => 'contact::contact.labels',

    /*
    |--------------------------------------------------------------------------
    | Filament screens
    |--------------------------------------------------------------------------
    | Show the classic contact list and edit page with Filament's table and form.
    | Same URLs, menu and permissions. It needs the CmsPanel module to be enabled.
    | Run "php artisan optimize" after changing it, because the config is cached.
    */
    'use_filament' => false,
];
