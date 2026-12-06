<?php

declare(strict_types=1);

namespace Tests\Helpers\Commands\Factory;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Helpers\Commands\Factory\CommandFactory;
use Lion\Dependency\Injection\Container;
use Lion\Helpers\Arr;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use Symfony\Component\Console\Helper\TableSeparator;

class CommandFactoryTest extends Test
{
    private CommandFactory $commandFactory;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var CommandFactory $commandFactory */
        $commandFactory = new Container()->resolve(CommandFactory::class);

        $this->commandFactory = $commandFactory;

        $this->initReflection($this->commandFactory);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function setArr(): void
    {
        $this->assertInstanceOf(CommandFactory::class, $this->commandFactory->setArr(new Arr()));
        $this->assertInstanceOf(Arr::class, $this->getPrivateProperty('arr'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function resetLibraries(): void
    {
        $this->setPrivateProperty('libraries', [['pkg', '1.0.0', 'desc'], new TableSeparator()]);
        $this->setPrivateProperty('count', 1);

        $this->getPrivateMethod('resetLibraries');

        $this->assertSame([], $this->commandFactory->getLibraries());
        $this->assertSame(0, $this->commandFactory->getCount());
    }

    #[Testing]
    public function getLibraries(): void
    {
        $this->assertSame([], $this->commandFactory->getLibraries());
    }

    #[Testing]
    public function getCountFactory(): void
    {
        $this->assertSame(0, $this->commandFactory->getCount());
    }
}
