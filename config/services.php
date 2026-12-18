<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'senhaunica' => [
        // Chaves padrão do Laravel Socialite (exigidas pelo socialiteproviders/manager)
        'client_id' => env('SENHAUNICA_KEY'),
        'client_secret' => env('SENHAUNICA_SECRET'),
        'redirect' => env('SENHAUNICA_CALLBACK_URL', '/callback'),

        // Chaves customizadas do uspdev/senhaunica-socialite
        'key' => env('SENHAUNICA_KEY'),
        'secret' => env('SENHAUNICA_SECRET'),
        'callback_id' => env('SENHAUNICA_CALLBACK_ID'),
        'callback_url' => env('SENHAUNICA_CALLBACK_URL', '/callback'),
        'dev' => env('SENHAUNICA_DEV'),
        'dev_admin' => env('SENHAUNICA_ADMINS'),
        'token' => env('SENHAUNICA_TOKEN'),
    ],

];
