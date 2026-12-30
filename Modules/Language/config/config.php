<?php

return [
    'name' => 'Language',
    'admin_key' => '1',
    'frontend_key' => '2',
    'import_headers' => ['module', 'file', 'key', 'en', 'cn'],
    'lang_path' => 'language::language.labels',

    /*
    | Show the Filament list and form on the classic admin pages. Set it to false for the classic
    | ones. Run "php artisan optimize" afterwards.
    */
    'use_filament' => true,
];
