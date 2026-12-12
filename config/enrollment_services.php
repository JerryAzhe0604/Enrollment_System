<?php

return [
    'incoming_token' => env('ENROLLMENT_SERVICE_TOKEN', ''),
    'user_service' => [
        'url' => env(
                'USER_SERVICE_URL',
                'http://127.0.0.1:8001'
        ),
        'token' => env('USER_SERVICE_TOKEN', ''),
    ],
    'course_service' => [
        'url' => env(
                'COURSE_SERVICE_URL',
                'http://127.0.0.1:8001'
        ),
        'token' => env('COURSE_SERVICE_TOKEN', ''),
    ],
    'schedule_service' => [
        'url' => env(
                'CLASS_SCHEDULE_SERVICE_URL',
                'http://127.0.0.1:8001'
        ),
        'token' => env('CLASS_SCHEDULE_SERVICE_TOKEN', ''),
    ],
];
