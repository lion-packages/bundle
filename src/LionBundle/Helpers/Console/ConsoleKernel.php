<?php

declare(strict_types=1);

namespace Lion\Bundle\Helpers\Console;

use DI\DependencyException;
use DI\NotFoundException;
use Dotenv\Dotenv;
use Exception;
use Lion\Bundle\Commands\CommandHandler;
use Lion\Bundle\Helpers\Class\ClassRegistry;
use Lion\Command\Command;
use Lion\Database\Driver;
use Lion\Files\Store;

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
        return new self($basePath, $name, [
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
        return new self($basePath, $name, [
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
        return [
            $this->basePath . '/src/LionBundle/Commands/Lion',
            $this->basePath . '/app/Console/Commands',
        ];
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
        $configPath = $this->basePath . '/config/database.php';

        if (!is_file($configPath)) {
            return;
        }

        /** @var array<string, mixed> $config */
        $config = require_once($configPath);

        if ($config !== []) {
            /** @phpstan-ignore-next-line */
            Driver::run($config);
        }
    }
}
