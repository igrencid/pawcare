<?php

return [
    'default' => env('FILESYSTEM_DISK', 'public'),

    'monitoring_disk' => env('PAWCARE_MONITORING_DISK', 'local'),

    'disks' => [
        'monitoring_private' => [
            'driver' => 'local',
            'root' => env('PAWCARE_MONITORING_ROOT', storage_path('app/monitoring-private')),
            'visibility' => 'private',
            'throw' => false,
        ],
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/') . '/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        'r2' => [
            'driver' => 's3',
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
            'region' => 'auto',
            'bucket' => env('R2_BUCKET'),
            'url' => env('R2_PUBLIC_URL'),
            'endpoint' => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => false,
            'throw' => false,
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];