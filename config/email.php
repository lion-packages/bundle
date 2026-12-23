<?php

/**
 * -----------------------------------------------------------------------------
 * Start mail service.
 * -----------------------------------------------------------------------------
 */

return [
    'default' => env('MAIL_NAME', 'lion-bundle'),
    'accounts' => [
        env('MAIL_NAME', 'lion-bundle') => [
            'name' => env('MAIL_NAME', 'lion-bundle'),
            'type' => env('MAIL_TYPE', 'phpmailer'),
            'host' => env('MAIL_HOST', 'mailhog'),
            'username' => env('MAIL_USER_NAME', 'lion-bundle'),
            'password' => env('MAIL_PASSWORD', 'lion'),
            'port' => (int) env('MAIL_PORT', 1025),
            'encryption' => env('MAIL_ENCRYPTION', false),
            'debug' => env('MAIL_DEBUG', false),
        ],
    ],
];
