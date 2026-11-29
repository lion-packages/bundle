<?php

declare(strict_types=1);

use Lion\Bundle\Middleware\RouteListMiddleware;
use Lion\Bundle\Support\Http\Routes;

/**
 * -----------------------------------------------------------------------------
 * Web middleware
 * -----------------------------------------------------------------------------
 * This is where you can register web middleware for your application
 * -----------------------------------------------------------------------------
 **/

Routes::setMiddleware([
    RouteListMiddleware::NAME => RouteListMiddleware::class,
]);
