<?php

return [
    /*
      |--------------------------------------------------------------------------
      | Incoming Class Management Web Service
      |--------------------------------------------------------------------------
     */

    'incoming_token' => env(
            'CLASS_SERVICE_TOKEN',
            ''
    ),
    /*
      |--------------------------------------------------------------------------
      | User Management Web Service
      |--------------------------------------------------------------------------
     */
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
    /*
      |--------------------------------------------------------------------------
      | Class Management Web Service
      |--------------------------------------------------------------------------
      |
      | Class Schedule Management consumes this service
      | to retrieve active classes.
      |
     */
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
