<?php

return [
    'headers' => [
        // 'Access-Control-Allow-Origin' => env('SERVER_URL_AUD'),
        'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, PATCH, OPTIONS',
        // 'Access-Control-Allow-Headers' => 'Content-Type, X-Tenant-Code, X-Tenant-Database',
        // 'Access-Control-Allow-Credentials' => 'true',
        'Access-Control-Max-Age' => '3600',
        // 'Cross-Origin-Resource-Policy' => 'cross-origin',
        // phpcs:ignore 'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: https:; script-src 'self' 'unsafe-inline' https:; style-src 'self' 'unsafe-inline' https:; frame-ancestors 'none';",
        // 'X-Frame-Options' => 'DENY',
        // 'X-Content-Type-Options' => 'nosniff',
        // 'X-XSS-Protection' => '1; mode=block',
        // 'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains; preload',
        // 'Referrer-Policy' => 'strict-origin-when-cross-origin',
        // 'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=()',
        // 'Cross-Origin-Opener-Policy' => 'same-origin',
        // 'Cross-Origin-Embedder-Policy' => 'require-corp',
        'Content-Type' => 'application/json; charset=UTF-8',
    ],
    'ini' => [
        'expose_php' => 'off',
    ],
    'remove_headers' => [
        'X-Powered-By',
    ],
];
