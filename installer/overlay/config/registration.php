<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    |
    | Controls whether visitors can create a new account from the login page.
    | Overridden by the database setting "settings::registration:enabled".
    |
    */
    'enabled' => env('APP_REGISTRATION', true),
];