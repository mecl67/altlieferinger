<?php

return [
    'disks' => [
        // Bestehender Joomla-Ordner images/. Pfade in der Datenbank sind relativ dazu.
        'images' => [
            'driver' => 'local',
            'root' => env('MEDIA_ROOT', storage_path('app/images')),
            'url' => env('MEDIA_URL', 'http://localhost:8080/images'),
            'visibility' => 'public',
        ],
    ],
];
