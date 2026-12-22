<?php

declare(strict_types=1);

namespace Lion\Bundle\Middleware;

use Lion\Bundle\Exceptions\MiddlewareException;
use Lion\Request\Http;
use Lion\Request\Status;
use Lion\Route\Interface\MiddlewareInterface;

/**
 * Responsible for filtering and validating the defined web routes.
 */
class RouteListMiddleware implements MiddlewareInterface
{
    /**
     * Filter name.
     */
    public const string NAME = 'route-list';

    /**
     * Security header for accessing protected routes.
     */
    public const string HTTP_HEADER_LION_AUTH = 'HTTP_LION_AUTH';

    /**
     * {@inheritDoc}
     *
     * @throws MiddlewareException If something goes wrong with the filter.
     */
    public function process(): void
    {
        if (empty($_SERVER[self::HTTP_HEADER_LION_AUTH])) {
            throw new MiddlewareException('Secure hash not found.', Status::ERROR, Http::UNAUTHORIZED);
        }

        if (env('SERVER_HASH') != $_SERVER[self::HTTP_HEADER_LION_AUTH]) {
            throw new MiddlewareException(
                'You do not have access to this resource.',
                Status::ERROR,
                Http::UNAUTHORIZED
            );
        }
    }
}
