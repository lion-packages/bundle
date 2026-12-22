<?php

/**
 * -----------------------------------------------------------------------------
 * Web middleware
 * -----------------------------------------------------------------------------
 * This is where you can register web middleware for your application
 * -----------------------------------------------------------------------------
 */

use Lion\Bundle\Middleware\RouteListMiddleware;

return [
    RouteListMiddleware::NAME => RouteListMiddleware::class,
];
