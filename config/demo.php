<?php

return [
    'enabled' => (bool) env('DEMO_MODE', false),
    'user' => [
        'name' => 'デモ採用担当者',
        'email' => env('DEMO_USER_EMAIL'),
        'password' => env('DEMO_USER_PASSWORD'),
    ],
    'reset' => [
        'time' => '04:00',
        'timezone' => 'Asia/Tokyo',
    ],
];
