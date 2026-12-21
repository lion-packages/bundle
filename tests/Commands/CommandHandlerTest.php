<?php

declare(strict_types=1);

namespace Tests\Commands;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Commands\CommandHandler;
use Lion\Bundle\Commands\Lion\New\AESCommand;
use Lion\Bundle\Commands\Lion\New\ClassCommand;
use Lion\Dependency\Injection\Container;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use Symfony\Component\Console\Application;

class CommandHandlerTest extends Test
{
    private const string APP_NAME = 'Lion-Bundle';

    private CommandHandler $commandHandler;

    protected function setUp(): void
    {
        $this->commandHandler = new CommandHandler(self::APP_NAME);

        $this->initReflection($this->commandHandler);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function construct(): void
    {
        $application = $this->getPrivateProperty('application');

        $this->assertInstanceOf(Application::class, $application);
        $this->assertSame(self::APP_NAME, $application->getName());

        $container = $this->getPrivateProperty('container');

        $this->assertInstanceOf(Container::class, $container);
    }

    #[Testing]
    public function getApplication(): void
    {
        $application = $this->commandHandler->getApplication();

        $this->assertSame(self::APP_NAME, $application->getName());
    }

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    #[Testing]
    public function registerCommandClasses(): void
    {
        $handler = $this->commandHandler->registerCommandClasses([
            AESCommand::class,
            ClassCommand::class,
        ]);

        $this->assertSame($this->commandHandler, $handler);

        $application = $this->commandHandler->getApplication();

        $this->assertTrue($application->has('new:aes'));
        $this->assertTrue($application->has('new:class'));
        $this->assertInstanceOf(AESCommand::class, $application->find('new:aes'));
        $this->assertInstanceOf(ClassCommand::class, $application->find('new:class'));
    }

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    #[Testing]
    public function registerCommandClassesEmpty(): void
    {
        $handler = $this->commandHandler->registerCommandClasses([]);

        $this->assertSame($this->commandHandler, $handler);
        $this->assertFalse($this->commandHandler->getApplication()->has('new:aes'));
    }

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    #[Testing]
    public function registerCommandClassesNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        /** @phpstan-ignore-next-line */
        $this->commandHandler->registerCommandClasses(['App\\Console\\Commands\\NonExistentCommand']);
    }
}
