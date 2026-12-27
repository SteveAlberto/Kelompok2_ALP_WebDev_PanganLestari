<?php

return [
    'driver' => env('MEDIA_DRIVER', 'local'),

    'max_size_kb' => 2048,

    'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp'],

    'local_disk' => 'public',

    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS', 'storage/app/firebase-service-account.json'),
        'bucket' => env('FIREBASE_STORAGE_BUCKET'),
    ],
];
