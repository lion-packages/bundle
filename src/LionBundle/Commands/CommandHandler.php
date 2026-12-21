<?php

declare(strict_types=1);

namespace Lion\Bundle\Commands;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Command\Command;
use Lion\Dependency\Injection\Container;
use Symfony\Component\Console\Application;

/**
 * Initialize the command application to execute its functions.
 */
class CommandHandler
{
    /**
     * An Application is the container for a collection of commands.
     *
     * @var Application $application
     */
    private Application $application;

    /**
     * Dependency Injection Container Wrapper.
     *
     * @var Container $container
     */
    private Container $container;

    /**
     * Class constructor.
     *
     * @param string $name Application name.
     */
    public function __construct(string $name = '')
    {
        $this->application = new Application($name);

        $this->application->setName($name);

        $this->container = new Container();
    }

    /**
     * Get the app.
     *
     * @return Application
     */
    public function getApplication(): Application
    {
        return $this->application;
    }

    /**
     * Add commands in the application.
     *
     * @param array<int, Command> $commands Command List.
     */
    private function addCommands(array $commands): void
    {
        $this->application->addCommands($commands);
    }

    /**
     * Register command classes resolved through the DI container.
     *
     * @param array<int, class-string<Command>> $commandClasses Command class names.
     *
     * @return CommandHandler
     *
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    public function registerCommandClasses(array $commandClasses): CommandHandler
    {
        $commands = [];

        foreach ($commandClasses as $class) {
            /** @var Command $command */
            $command = $this->container->resolve($class);

            $commands[] = $command;
        }

        $this->addCommands($commands);

        return $this;
    }
}
