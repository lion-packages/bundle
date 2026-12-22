<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Kernel;

use Composer\InstalledVersions;
use DI\DependencyException;
use DI\NotFoundException;
use Dotenv\Dotenv;
use Lion\Database\Driver;
use Lion\Exceptions\Serialize;
use Lion\Files\Store;
use Lion\Mailer\Exceptions\MailerAccountConfigException;
use Lion\Mailer\Mailer;
use Lion\Request\Http;
use Lion\Route\Route;

/**
 * Base kernel responsible for bootstrapping environment variables, database
 * connections, mail accounts, CORS headers, exception serialization,
 * middleware, and web routes.
 *
 * @codeCoverageIgnore
 */
abstract class BootKernel
{
    /**
     * ConsoleKernel constructor.
     *
     * @param string $basePath Application root path.
     */
    public function __construct(
        protected string $basePath,
    ) {
    }

    /**
     * Initiates the system processes.
     *
     * @return void
     *
     * @throws DependencyException Error while resolving the entry.
     * @throws MailerAccountConfigException If the parameters are not defined.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function boot(): void
    {
        $this->bootEnv();

        $this->bootCors();

        $this->bootDatabase();

        $this->bootEmail();

        $this->bootExceptionSerializable();

        $this->bootRoutes();
    }

    /**
     * Load environment variables from .env if present.
     *
     * @return void
     */
    private function bootEnv(): void
    {
        $store = new Store();

        /** @phpstan-ignore-next-line */
        $fileName = IS_INDEX ? '.env' : '/.env';

        if (isSuccess($store->exist($this->basePath . $fileName))) {
            Dotenv::createImmutable($this->basePath)->load();
        }
    }

    /**
     * Initialize database connections from config/database.php.
     *
     * @return void
     */
    private function bootDatabase(): void
    {
        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('lion/database')) {
            $configPath = $this->basePath . '/config/database.php';

            if (!is_file($configPath)) {
                return;
            }

            $config = require($configPath);

            if (is_array($config) && $config !== []) {
                /** @phpstan-ignore-next-line */
                Driver::run($config);
            }
        }
    }

    /**
     * Initialize the email accounts from email.php.
     *
     * @return void
     *
     * @throws MailerAccountConfigException If the parameters are not defined.
     */
    private function bootEmail(): void
    {
        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('lion/mailer')) {
            $configPath = $this->basePath . '/config/email.php';

            if (!is_file($configPath)) {
                return;
            }

            $config = require($configPath);

            if (is_array($config) && $config !== []) {
                /** @phpstan-ignore-next-line */
                Mailer::initialize($config);
            }
        }
    }

    /**
     * List and add the headers to the web server.
     *
     * @return void
     */
    private function bootCors(): void
    {
        $configPath = rtrim($this->basePath, '/') . '/config/cors.php';

        if (!is_file($configPath)) {
            return;
        }

        /** @var array<string, bool|int|string> $headers */
        $headers = require($configPath);

        /** @phpstan-ignore-next-line */
        if (!is_array($headers) || $headers === []) {
            return;
        }

        foreach ($headers as $name => $value) {
            /** @phpstan-ignore-next-line */
            if (!is_string($name) || $value === null || $value === '') {
                continue;
            }

            header($name . ': ' . (string) $value);
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? '';

        if (Http::OPTIONS === $method) {
            http_response_code(Http::OK);

            exit(0);
        }

        @ini_set('expose_php', 'off');

        @header_remove('X-Powered-By');
    }

    /**
     * Serialize exceptions to JSON format.
     *
     * @return void
     */
    private function bootExceptionSerializable(): void
    {
        new Serialize()->exceptionHandler();
    }

    /**
     * Initializes the web routes.
     *
     * @return void
     *
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    private function bootRoutes(): void
    {
        /** @phpstan-ignore-next-line */
        if (!IS_INDEX) {
            return;
        }

        Route::init();

        $this->bootMiddleware();

        $configPath = rtrim($this->basePath, '/') . '/routes/web.php';

        if (!is_file($configPath)) {
            return;
        }

        require($configPath);

        Route::dispatch();
    }

    /**
     * Initialize the list of web filters.
     *
     * @return void
     */
    private function bootMiddleware(): void
    {
        $configPath = rtrim($this->basePath, '/') . '/config/cors.php';

        if (!is_file($configPath)) {
            return;
        }

        /** @var array<string, class-string> $middleware */
        $middleware = require($configPath);

        /** @phpstan-ignore-next-line */
        if (!is_array($middleware) || $middleware === []) {
            return;
        }

        Route::addMiddleware($middleware);
    }
}
