<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled
    |--------------------------------------------------------------------------
    |
    | Turnstile is only rendered and verified when it is enabled and both keys
    | are set. This allows sharing form blueprints between environments while
    | only protecting the forms in the environments where this is turned on.
    |
    */

    'enabled' => env('TURNSTILE_ENABLED', false),

    'site_key' => env('TURNSTILE_SITE_KEY'),

    'secret_key' => env('TURNSTILE_SECRET_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Sites
    |--------------------------------------------------------------------------
    |
    | Keys per Statamic site handle, for multisites that need a different
    | Turnstile widget per site. A key set here overrides the global key
    | above; an empty key turns Turnstile off for that site.
    |
    */

    'sites' => [
        // 'nl' => [
        //     'site_key' => env('TURNSTILE_NL_SITE_KEY'),
        //     'secret_key' => env('TURNSTILE_NL_SECRET_KEY'),
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Verification
    |--------------------------------------------------------------------------
    |
    | When "fail_open" is enabled, submissions are accepted when Cloudflare
    | cannot be reached. When "check_hostname" is enabled, the hostname the
    | token was issued for must match the host of the submission request.
    |
    */

    'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',

    'timeout' => 5,

    'fail_open' => env('TURNSTILE_FAIL_OPEN', false),

    'check_hostname' => env('TURNSTILE_CHECK_HOSTNAME', true),

];
