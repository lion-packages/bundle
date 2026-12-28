<?php

declare(strict_types=1);

namespace Lion\Bundle\Kernel;

use Closure;
use Composer\InstalledVersions;
use DI\DependencyException;
use DI\NotFoundException;
use Dotenv\Dotenv;
use Lion\Bundle\Helpers\Class\ClassRegistry;
use Lion\Bundle\Middleware\RouteListMiddleware;
use Lion\Database\Connection;
use Lion\Database\Driver;
use Lion\Exceptions\Serialize;
use Lion\Files\Store;
use Lion\Mailer\Exceptions\MailerAccountConfigException;
use Lion\Mailer\Mailer;
use Lion\Request\Http;
use Lion\Route\Interface\MiddlewareInterface;
use Lion\Route\Route;
use RuntimeException;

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
     * Core for a console-based application.
     */
    public const string KERNEL_CLI = 'cli';

    /**
     * Core for a test-based application.
     */
    public const string KERNEL_TEST = 'test';

    /**
     * Core for an API-based application.
     */
    public const string KERNEL_API = 'api';

    /**
     * BootKernel constructor.
     *
     * @param string $basePath Application root path.
     * @param bool $appIndex Whether the kernel runs from the web index entry point.
     * @param string $appEnvironment Application runtime environment identifier.
     * @param bool $mutableEnv Whether environment variables from .env should
     * overwrite existing ones.
     */
    public function __construct(
        protected string $basePath,
        private readonly bool $mutableEnv,
        private readonly bool $appIndex,
        private readonly string $appEnvironment
    ) {
        if (!defined('APP_INDEX')) {
            define('APP_INDEX', $this->appIndex);
        }

        if (!defined('APP_ENVIRONMENT')) {
            define('APP_ENVIRONMENT', $this->appEnvironment);
        }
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
    public function boot(): void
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

        $envPath = $this->basePath . '/.env';

        if (!isSuccess($store->exist($envPath))) {
            return;
        }

        $dotenv = $this->mutableEnv
            ? Dotenv::createMutable($this->basePath)
            : Dotenv::createImmutable($this->basePath);

        $dotenv->load();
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

            /**
             * @var array{
             *      default: string,
             *      connections: array<string, array{
             *          type: string,
             *          host?: string,
             *          port?: int,
             *          dbname: string,
             *          user?: string,
             *          password?: string,
             *          options?: array<int, int>
             *      }>
             * } $config Database connection configuration.
             */
            $config = require($configPath);

            if (!APP_INDEX && APP_ENVIRONMENT === self::KERNEL_TEST) {
                /**
                 * @var array<string, array{
                 *     type: string,
                 *     host?: string,
                 *     port?: int,
                 *     dbname: string,
                 *     user?: string,
                 *     password?: string,
                 *     options?: array<int, int>
                 * }> $connections List of defined connections.
                 */
                $connections = $config[Connection::CONNECTION_CONNECTIONS];

                if (!defined('NUMBER_OF_ACTIVE_CONNECTIONS')) {
                    define('NUMBER_OF_ACTIVE_CONNECTIONS', count($connections));
                }
            }

            Driver::run($config);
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

            /**
             * @var array{
             *     default: string,
             *     accounts: array<string, array{
             *          name: string,
             *          type: string,
             *          host: string,
             *          username: string,
             *          password: string,
             *          port: int,
             *          encryption: bool,
             *          debug?: bool
             *     }>
             * } $config List of email account settings.
             */
            $config = require($configPath);

            Mailer::initialize($config['accounts'], $config['default']);
        }
    }

    /**
     * List and add the headers to the web server.
     *
     * @return void
     */
    private function bootCors(): void
    {
        if (!APP_INDEX || APP_ENVIRONMENT !== BootKernel::KERNEL_API) {
            return;
        }

        $configPath = rtrim($this->basePath, '/') . '/config/cors.php';

        if (!is_file($configPath)) {
            return;
        }

        /** @var array<string, mixed> $config */
        $config = require($configPath);

        if ($config === []) {
            return;
        }

        /** @var array<string, bool|int|string> $headers */
        $headers = isset($config['headers']) && is_array($config['headers'])
            ? $config['headers']
            : $config;

        foreach ($headers as $name => $value) {
            /** @phpstan-ignore-next-line */
            if (!is_string($name) || $value === null || $value === '') {
                continue;
            }

            if (in_array($name, ['headers', 'remove_headers', 'ini'], true)) {
                continue;
            }

            header($name . ': ' . (string) $value);
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? '';

        if (Http::OPTIONS === $method) {
            http_response_code(Http::OK);

            exit(0);
        }

        if (isset($config['remove_headers']) && is_array($config['remove_headers'])) {
            foreach ($config['remove_headers'] as $headerName) {
                if (is_string($headerName) && $headerName !== '') {
                    @header_remove($headerName);
                }
            }
        }

        if (isset($config['ini']) && is_array($config['ini'])) {
            foreach ($config['ini'] as $option => $value) {
                if (is_string($option) && $option !== '' && $value !== null && $value !== '') {
                    /** @phpstan-ignore-next-line */
                    @ini_set($option, (string) $value);
                }
            }
        }
    }

    /**
     * Serialize exceptions to JSON format.
     *
     * @return void
     */
    private function bootExceptionSerializable(): void
    {
        if (!APP_INDEX || APP_ENVIRONMENT !== BootKernel::KERNEL_API) {
            return;
        }

        $configPath = $this->basePath . '/config/exception.handler.php';

        if (!is_file($configPath)) {
            return;
        }

        /** @var array{ addInformation: bool, callback: Closure|null } $serializeConfig */
        $serializeConfig = require($configPath);

        new Serialize()
            ->exceptionHandler(
                callback: $serializeConfig['callback'],
                addInformation: $serializeConfig['addInformation']
            );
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
        if (!APP_INDEX || APP_ENVIRONMENT !== BootKernel::KERNEL_API) {
            return;
        }

        Route::init();

        $this->bootMiddleware();

        $configPath = $this->basePath . '/routes/web.php';

        if (!is_file($configPath)) {
            return;
        }

        require($configPath);

        Route::get('route-list', fn () => Route::getFullRoutes(), [RouteListMiddleware::NAME]);

        Route::dispatch();
    }

    /**
     * Initialize the list of web filters from bundle and application directories.
     *
     * @return void
     */
    private function bootMiddleware(): void
    {
        $middleware = $this->resolveMiddleware();

        if ($middleware !== []) {
            Route::addMiddleware($middleware);
        }
    }

    /**
     * Resolve existing middleware directories for the bundle and application.
     *
     * @return array<int, string>
     */
    private function resolveMiddlewareDirectories(): array
    {
        $bundleRoot = $this->resolveBundleRoot();

        $candidates = [
            $bundleRoot . '/src/LionBundle/Middleware',
            $this->basePath . '/app/Http/Middleware',
        ];

        $directories = [];

        foreach (array_unique($candidates) as $directory) {
            if (is_dir($directory)) {
                $directories[] = $directory;
            }
        }

        return $directories;
    }

    /**
     * Resolve the root directory of the lion/bundle package.
     *
     * @return string
     */
    private function resolveBundleRoot(): string
    {
        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('lion/bundle')) {
            $path = InstalledVersions::getInstallPath('lion/bundle');

            if ($path !== null && is_dir($path)) {
                return rtrim($path, '/');
            }
        }

        return dirname(__DIR__, 4);
    }

    /**
     * Discover and validate middleware classes from bundle and application directories.
     *
     * @return array<string, class-string<MiddlewareInterface>>
     */
    public function resolveMiddleware(): array
    {
        $directories = $this->resolveMiddlewareDirectories();

        if ($directories === []) {
            return [];
        }

        $registry = new ClassRegistry();

        $registry->addDirectories($directories);

        /** @var array<int, class-string<MiddlewareInterface>> $classes */
        $classes = $registry->resolve(MiddlewareInterface::class);

        $middleware = [];

        foreach ($classes as $class) {
            $constant = $class . '::NAME';

            if (!defined($constant)) {
                throw new RuntimeException(
                    sprintf('Middleware [%s] must define the NAME constant.', $class)
                );
            }

            $name = constant($constant);

            if (!is_string($name) || $name === '') {
                throw new RuntimeException(
                    sprintf('Middleware [%s]::NAME must be a non-empty string.', $class)
                );
            }

            if (isset($middleware[$name]) && $middleware[$name] !== $class) {
                throw new RuntimeException(
                    sprintf(
                        'Duplicate middleware NAME [%s] between [%s] and [%s].',
                        $name,
                        $middleware[$name],
                        $class
                    )
                );
            }

            $middleware[$name] = $class;
        }

        return $middleware;
    }
}
