<?php

return [
    'incoming_token' => env(
            'CLASS_SERVICE_TOKEN',
            ''
    ),
    'user_service' => [
        'url' => env(
                'USER_SERVICE_URL',
                'http://127.0.0.1:8001'
        ),
        'token' => env(
                'USER_SERVICE_TOKEN',
                ''
        ),
    ],
    'class_service' => [
        'url' => env(
                'CLASS_SERVICE_URL',
                'http://127.0.0.1:8001'
        ),
        'token' => env(
                'CLASS_SERVICE_TOKEN',
                ''
        ),
    ],
];
