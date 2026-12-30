<?php

return [
    'name' => 'Cron',
    'cache' => [
        'entity_corn_schedule' => 'CronSchedule',
        'name' => 'Cron',
    ],
    'cron_schedule_status_pending' => 1,
    'cron_schedule_status_success' => 2,
    'cron_schedule_status_fail' => 3,
    'lang_path' => 'cron::cron.labels',

    /*
    | Show the Filament list and form on the classic admin pages. Set it to false for the classic
    | ones. Run "php artisan optimize" afterwards.
    */
    'use_filament' => true,
];
