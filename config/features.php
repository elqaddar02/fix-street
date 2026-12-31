<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Report comments
    |--------------------------------------------------------------------------
    |
    | Comments are switched off for the pilot. Nothing is deleted: the table,
    | the models and the admin moderation queue all stay in place, so existing
    | threads survive and turning this back on restores the feature exactly as
    | it was.
    |
    | While it is off, the comment form and existing threads are hidden from
    | the public pages and the POST endpoint refuses new comments, so the flag
    | cannot be bypassed by posting directly.
    |
    */

    'comments' => (bool) env('FEATURE_COMMENTS', false),

    /*
    |--------------------------------------------------------------------------
    | Status emails
    |--------------------------------------------------------------------------
    |
    | Email citizens when an admin changes their report's status. On in
    | production only, unless FEATURE_STATUS_EMAILS says otherwise: a local
    | copy may be set up with a real mailbox and real addresses.
    |
    */

    'status_emails' => (bool) env('FEATURE_STATUS_EMAILS', env('APP_ENV', 'production') === 'production'),

];
