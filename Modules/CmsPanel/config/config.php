<?php

return [
    'name' => 'CmsPanel',

    /*
    |--------------------------------------------------------------------------
    | Panel path
    |--------------------------------------------------------------------------
    | Two segments on purpose: the Pages module answers any single-segment URL
    | with a CMS page, so a one-word path could hide a page with that slug.
    | If you change core.admin-prefix, change the first segment here as well.
    */
    'path' => 'backend/panel',

    /*
    |--------------------------------------------------------------------------
    | Permission required to open the panel
    |--------------------------------------------------------------------------
    | The same permission that opens the classic dashboard, so existing roles
    | work unchanged. Each resource still checks its own permissions.
    */
    'access_permission' => 'admin.dashboard.index',
];
