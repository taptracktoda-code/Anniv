<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'throw' => false],
        'anniversary' => [
            'driver' => 'local',
            'root' => env('ANNIVERSARY_MEDIA_ROOT', storage_path('app/private/anniversary')),
            'visibility' => 'private',
            'throw' => true,
        ],
    ],
];
