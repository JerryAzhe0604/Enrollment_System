<?php


return [
    'incoming_token' => env('USER_MANAGEMENT_API_TOKEN', ''),
    'classes' => [
        'url' => env('CLASS_SERVICE_URL', ''),
        'token' => env('CLASS_SERVICE_TOKEN', ''),
    ],
    'schedules' => [
        'url' => env('CLASS_SCHEDULE_SERVICE_URL', env('ENROLLMENT_SERVICE_URL', '')),
        'token' => env('CLASS_SCHEDULE_SERVICE_TOKEN', ''),
    ],
    'enrollments' => [
        'url' => env('ENROLLMENT_SERVICE_URL', ''),
        'token' => env('ENROLLMENT_SERVICE_TOKEN', ''),
    ],
];
