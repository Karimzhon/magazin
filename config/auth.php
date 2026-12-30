<?php

use App\Models\User;

return [
    'defaults' => [
        'guard' => 'web',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],

    // Суперадмин, который создаётся при первом запуске. Значения берутся из файла .env.
    'admin' => [
        'login' => env('ADMIN_LOGIN', 'admin'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
