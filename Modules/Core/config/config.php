<?php

return [
    'name' => 'Core',
    /*
    |--------------------------------------------------------------------------
    | The prefix that'll be used for the administration
    |--------------------------------------------------------------------------
    */
    'admin-prefix' => 'backend',

    /*
    |--------------------------------------------------------------------------
    | Location where your themes are located
    |--------------------------------------------------------------------------
    */
    'themes_path' => base_path().'/themes',

    /*
    |--------------------------------------------------------------------------
    | Which administration theme to use for the back end interface
    |--------------------------------------------------------------------------
    */
    'admin-theme' => 'admin',

    'skin' => 'skin-black',
    'default_per_page' => 20,
    'cache_expired_after' => 3600, // cache expired after seconds

    /*
    | common config options
    */
    'yes' => 1,
    'no' => 2,
    'enabled' => 1,
    'disabled' => 2,
    'defaultPerPage' => 20,
    'on' => 1,
    'off' => 2,

    /*
    | common input type maxlength
    */
    'smallint_maxlength' => '6',
    'varchar_maxlength' => '255',

    /**
     * Entity Join Options
     */
    'hasOne' => 1,
    'hasMany' => 2,
    'belongsToOne' => 3,
    'belongsToMany' => 4,

    'oneToOne' => 1,
    'oneToMany' => 2,
    'manyToOne' => 3,
    'ManyToMany' => 4,

    'create' => 1,
    'update' => 2,
    'delete' => 3,

    'isBaseCurrency' => 1,
    'isDisplayCurrency' => 1,
    /*
    | Used by encrypt_It() / decrypt_It() to obfuscate record ids in urls.
    | The previous default (bf-cbc) is no longer shipped by OpenSSL 3, where it
    | made every encrypted id come back as an empty string.
    */
    /*
    | The key and iv are secrets: set CORE_ENCRYPT_PASSWORD and CORE_ENCRYPT_IV in .env. Without
    | them, both are derived from APP_KEY, so no install ever falls back to a value in the code.
    | Changing them only breaks restore and profile forms that are open at that moment.
    */
    'encrypt' => [
        'password' => env('CORE_ENCRYPT_PASSWORD') ?: substr(hash_hmac('sha256', 'core.encrypt.password', (string) env('APP_KEY')), 0, 32),
        'method' => env('CORE_ENCRYPT_METHOD', 'aes-256-cbc'),
        'iv' => env('CORE_ENCRYPT_IV') ?: substr(hash_hmac('sha256', 'core.encrypt.iv', (string) env('APP_KEY')), 0, 16),
        'datepicker_format' => 'dd-mm-yy',
        'php_datepicker_format' => 'd-m-Y',
    ],

    /*
    | flag for backend url language perams
    */
    'translation' => 0,

    /*
    | flag for frontend url language perams
    */
    'translation_front' => 0,

    /*
    | flag for api language perams
    */
    'translation_api' => 0,

    /*
    | flag for define route type
    */
    'route_type' => 'front',

    /*
        for enabled or disabled file log
    */
    'is_filelog_enabled' => 1,

    'summernote_temp_folder_name' => 'summernote_temp',

    /*
    | Whether the module and entity builders and the cron command maker may write PHP files and
    | run migrations and seeders (see AllowCodeGeneration). Only the master admin can use them even
    | when this is on. Off by default outside APP_ENV=local; set CORE_CODE_GENERATION=true to allow it.
    */
    'code_generation' => (bool) env('CORE_CODE_GENERATION', env('APP_ENV', 'production') === 'local'),

    'special_character_regex_server' => '/[@$\"!%*#?&.{|}()+,:;\\[\\]<\\\=>^_`~\'-\\/]/',

    'cache' => [
        'notification_log' => 'NotificationLog',
    ],

    'api_versions' => [
        'v1',
    ],

    'cache_file_log' => [
        'file_name' => 'cache_file_log',
        'is_enabled' => 1,
        'module' => 'core',
    ],

    /*
    | HTTP status codes used by ApiController response helpers.
    */
    'http_success' => [
        'http_ok' => 200,
    ],

    'http_fail' => [
        'bad_request' => 400,
        'internal_server_error' => 500,
        'unauthorized' => 401,
        'forbidden' => 403,
        'not_found' => 404,
        'method_not_allowed' => 405,
        'not_acceptable' => 406,
        'exceptional_fail' => 417,
        'failed_dependancy' => 424,
    ],

];
