<?php

declare(strict_types=1);

namespace Lion\Bundle\Kernel;

use Composer\InstalledVersions;
use DI\DependencyException;
use DI\NotFoundException;
use Exception;
use Lion\Bundle\Commands\CommandHandler;
use Lion\Bundle\Helpers\Class\ClassRegistry;
use Lion\Bundle\Interface\Kernel\HandleKernelInterface;
use Lion\Command\Command;

/**
 * Console kernel responsible for bootstrapping environment, database,
 * command discovery, and execution.
 */
final class ConsoleKernel extends BootKernel implements HandleKernelInterface
{
    /**
     * ConsoleKernel constructor.
     *
     * @param string $basePath Application root path.
     * @param string $name Console application name.
     * @param array<int, string> $commandDirectories Directories to scan for
     * commands.
     */
    public function __construct(
        protected string $basePath,
        private readonly string $name = 'Lion-Bundle',
        private readonly array $commandDirectories = [],
    ) {
        parent::__construct(
            basePath: trim($this->basePath),
            appIndex: false,
            appEnvironment: BootKernel::KERNEL_CLI
        );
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
     * @return void
     *
     * @throws DependencyException Error while resolving a dependency.
     * @throws Exception When running fails.
     * @throws NotFoundException Entry not found in container.
     *
     * @codeCoverageIgnore
     */
    public function handle(): void
    {
        $this->boot();

        $directories = $this->commandDirectories !== []
            ? $this->commandDirectories
            : $this->defaultCommandDirectories();

        $registry = new ClassRegistry();

        $registry->addDirectories($directories);

        /** @var array<int, class-string<Command>> $commands */
        $commands = $registry->resolve(Command::class);

        $handler = new CommandHandler($this->name)
            ->registerCommandClasses($commands);

        $handler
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
     *
     * @return string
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
}
