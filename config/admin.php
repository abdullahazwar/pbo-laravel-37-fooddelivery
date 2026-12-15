<?php

return [
    'name' => env('ADMIN_NAME', 'Admin Backoffice'),
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD', env('ADMIN_DEFAULT_PASSWORD')),
    'demo_user_password' => env('DEMO_USER_PASSWORD'),
];
