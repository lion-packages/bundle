<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Console;

use Composer\InstalledVersions;
use DI\DependencyException;
use DI\NotFoundException;
use Dotenv\Dotenv;
use Exception;
use Lion\Bundle\Commands\CommandHandler;
use Lion\Bundle\Helpers\Class\ClassRegistry;
use Lion\Command\Command;
use Lion\Database\Driver;
use Lion\Files\Store;
use Lion\Mailer\Exceptions\MailerAccountConfigException;
use Lion\Mailer\Mailer;

/**
 * Console kernel responsible for bootstrapping environment, database,
 * command discovery, and execution.
 */
final readonly class ConsoleKernel
{
    /**
     * ConsoleKernel constructor.
     *
     * @param string $basePath Application root path.
     * @param string $name Console application name.
     * @param array<int, string> $commandDirectories Directories to scan for commands.
     */
    public function __construct(
        private string $basePath,
        private string $name = 'Lion-Bundle',
        private array $commandDirectories = [],
    ) {
    }

    /**
     * Create a console kernel configured for the default Lion CLI binary.
     *
     * @param string $basePath Application root path.
     * @param string $name Console application name.
     *
     * @return self
     */
    public static function forCli(string $basePath, string $name = 'Lion-Bundle'): self
    {
        $bundleRoot = self::resolveBundleRoot();

        return new self($basePath, $name, [
            $bundleRoot . '/src/LionBundle/Commands/Lion',
            $basePath . '/src/LionBundle/Commands/Lion',
            $basePath . '/app/Console/Commands',
        ]);
    }

    /**
     * Create a console kernel configured for the NPM CLI binary.
     *
     * @param string $basePath Application root path.
     * @param string $name Console application name.
     *
     * @return self
     */
    public static function forNpm(string $basePath, string $name = 'Lion-Bundle'): self
    {
        $bundleRoot = self::resolveBundleRoot();

        return new self($basePath, $name, [
            $bundleRoot . '/src/LionBundle/Commands/Npm',
            $basePath . '/src/LionBundle/Commands/Npm',
        ]);
    }

    /**
     * Bootstrap and execute the console application.
     *
     * @return int
     *
     * @throws DependencyException Error while resolving a dependency.
     * @throws Exception When running fails.
     * @throws NotFoundException Entry not found in container.
     *
     * @codeCoverageIgnore
     */
    public function handle(): int
    {
        $this->loadEnv();

        $this->bootDatabase();

        $this->bootEmail();

        $directories = $this->commandDirectories !== []
            ? $this->commandDirectories
            : $this->defaultCommandDirectories();

        $registry = new ClassRegistry();

        $registry->addDirectories($directories);

        /** @var array<int, class-string<Command>> $commands */
        $commands = $registry->resolve(Command::class);

        $handler = new CommandHandler($this->name)
            ->registerCommandClasses($commands);

        return $handler
            ->getApplication()
            ->run();
    }

    /**
     * Default directories for Lion CLI commands.
     *
     * @return array<int, string>
     */
    protected function defaultCommandDirectories(): array
    {
        $bundleRoot = self::resolveBundleRoot();

        return [
            $bundleRoot . '/src/LionBundle/Commands/Lion',
            $this->basePath . '/src/LionBundle/Commands/Lion',
            $this->basePath . '/app/Console/Commands',
        ];
    }

    /**
     * Resolve the root directory of the lion/bundle package.
     */
    private static function resolveBundleRoot(): string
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
     * Load environment variables from .env if present.
     */
    private function loadEnv(): void
    {
        $store = new Store();

        if (isSuccess($store->exist($this->basePath . '/.env'))) {
            Dotenv::createImmutable($this->basePath)->load();
        }
    }

    /**
     * Initialize database connections from config/database.php.
     */
    private function bootDatabase(): void
    {
        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('lion/database')) {
            $configPath = $this->basePath . '/config/database.php';

            if (!is_file($configPath)) {
                return;
            }

            $config = require_once($configPath);

            if (is_array($config) && $config !== []) {
                /** @phpstan-ignore-next-line */
                Driver::run($config);
            }
        }
    }

    /**
     * Initialize the email accounts from email.php.
     *
     * @throws MailerAccountConfigException
     */
    private function bootEmail(): void
    {
        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('lion/mailer')) {
            $configPath = $this->basePath . '/config/email.php';

            if (!is_file($configPath)) {
                return;
            }

            $config = require_once($configPath);

            if (is_array($config) && $config !== []) {
                /** @phpstan-ignore-next-line */
                Mailer::initialize($config);
            }
        }
    }
}
