<?php

declare(strict_types=1);

namespace Tests\Middleware;

use Lion\Bundle\Exceptions\MiddlewareException;
use Lion\Bundle\Middleware\RouteListMiddleware;
use Lion\Exceptions\Exception;
use Lion\Request\Http;
use Lion\Request\Status;
use Lion\Route\Interface\MiddlewareInterface;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;

class RouteListMiddlewareTest extends Test
{
    private MiddlewareInterface $routeMiddleware;

    protected function setUp(): void
    {
        $this->routeMiddleware = new RouteListMiddleware();
    }

    /**
     * @throws Exception
     */
    #[Testing]
    public function protectRouteListWithoutHeader(): void
    {
        $this
            ->exception(MiddlewareException::class)
            ->exceptionMessage('Secure hash not found.')
            ->exceptionStatus(Status::ERROR)
            ->exceptionCode(Http::UNAUTHORIZED)
            ->expectLionException(function (): void {
                $this->routeMiddleware->process();
            });
    }

    /**
     * @throws Exception
     */
    #[Testing]
    public function protectedRouteListDiferentHash(): void
    {
        $this
            ->exception(MiddlewareException::class)
            ->exceptionMessage('You do not have access to this resource.')
            ->exceptionStatus(Status::ERROR)
            ->exceptionCode(Http::UNAUTHORIZED)
            ->expectLionException(function (): void {
                $hash = 'ff1d1bcda9afa5873bdc8205c11e880a43351ea56dc059f6544116961f6f5c0e';

                $_SERVER[RouteListMiddleware::HTTP_HEADER_LION_AUTH] = $hash;

                $this->routeMiddleware->process();

                unset($_SERVER[RouteListMiddleware::HTTP_HEADER_LION_AUTH]);

                $this->assertArrayNotHasKey(RouteListMiddleware::HTTP_HEADER_LION_AUTH, $_SERVER);
            });
    }
}
