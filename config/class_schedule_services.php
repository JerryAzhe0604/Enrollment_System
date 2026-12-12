<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Incoming Class Schedule Web Service
    |--------------------------------------------------------------------------
    |
    | Enrollment Management uses this token when consuming
    | the Class Schedule Management Web Service.
    |
    */

    'incoming_token' => env(
        'CLASS_SCHEDULE_SERVICE_TOKEN',
        ''
    ),

];