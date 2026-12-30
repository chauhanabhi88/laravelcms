<?php

return [
    'name' => 'Mail',
    'cache' => [
        'name' => 'Mail',
        'mail_log' => 'MailLog',
    ],
    'mail_name' => 'mail',
    'enable_mail_log' => 1,
    'mail_log_status' => [
        'success' => 1,
        'failed' => 2,
    ],
    'lang_path' => 'mail::mail.labels',

    /*
     * ##keys## each template slug is sent with. Shown as help on the template edit page.
     */
    'template_placeholders' => [
        'customer-register-verify-email' => ['customer_name', 'link'],
        'admin-notification-customer-registartion' => ['customer_id', 'customer_name', 'customer_email', 'customer_contact', 'review_url'],
        'customer-reset-password' => ['email', 'token', 'reset_url'],
        'admin-reset-password' => ['email', 'token', 'reset_url'],
        'contact-us-inquiry' => ['name', 'email', 'phone', 'question'],
    ],

    /* Available in every template without being passed. */
    'global_placeholders' => ['base_url', 'app_name', 'media'],

    /*
    | Show the Filament list and form on the classic admin pages. Set it to false for the classic
    | ones. Run "php artisan optimize" afterwards.
    */
    'use_filament' => true,
];
