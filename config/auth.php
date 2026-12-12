<?php

return [
    'defaults' => ['guard' => 'web', 'passwords' => 'members'],
    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
        'member' => ['driver' => 'session', 'provider' => 'members'],
    ],
    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => App\Models\User::class],
        'members' => ['driver' => 'eloquent', 'model' => App\Models\Member::class],
    ],
    'passwords' => [
        'members' => [
            'provider' => 'members',
            'table' => 'member_password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],
    'password_timeout' => 10800,
];
