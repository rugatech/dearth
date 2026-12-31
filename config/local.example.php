<?php

declare(strict_types=1);

return [
    'app' => [
        'env' => 'development',
        'debug' => true,
        'url' => 'http://localhost:8094',
    ],

    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'chemical_inventory',
        'username' => 'chemical_user',
        'password' => 'your_password',
    ],

    'dropbox' => [
        'app_key' => 'your_app_key',
        'app_secret' => 'your_app_secret',
        'refresh_token' => 'your_refresh_token',
        'root_folder' => '/dearth',
    ],
];