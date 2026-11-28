<?php

declare(strict_types=1);

namespace Tests\Commands\Lion\New;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Commands\Lion\New\FactoryCommand;
use Lion\Bundle\Helpers\Commands\ClassFactory;
use Lion\Dependency\Injection\Container;
use Lion\Files\Store;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class FactoryCommandTest extends Test
{
    private const string APP_PATH = './app/Factory/';
    private const string APP_NAMESPACE = 'App\\Factory\\';
    private const string DB_PATH = './database/Factory/';
    private const string DB_NAMESPACE = 'Database\\Factory\\';
    private const string CLASS_NAME = 'TestFactory';
    private const string FILE_NAME = self::CLASS_NAME . '.php';
    private const string OUTPUT_MESSAGE = 'The factory has been generated successfully.';
    private const array METHOD = [
        'definition',
    ];

    private CommandTester $commandTester;
    private FactoryCommand $factoryCommand;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var FactoryCommand $factoryCommand */
        $factoryCommand = new Container()->resolve(FactoryCommand::class);

        $this->factoryCommand = $factoryCommand;

        $application = new Application();

        $application->addCommand($this->factoryCommand);

        $this->commandTester = new CommandTester($application->find('new:factory'));

        $this->createDirectory(self::APP_PATH);

        $this->createDirectory(self::DB_PATH);

        $this->initReflection($this->factoryCommand);
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively('./app/');

        $this->rmdirRecursively('./database/');
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    public function setClassFactory(): void
    {
        $this->assertInstanceOf(FactoryCommand::class, $this->factoryCommand->setClassFactory(new ClassFactory()));
        $this->assertInstanceOf(ClassFactory::class, $this->getPrivateProperty('classFactory'));
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    public function setStore(): void
    {
        $this->assertInstanceOf(FactoryCommand::class, $this->factoryCommand->setStore(new Store()));
        $this->assertInstanceOf(Store::class, $this->getPrivateProperty('store'));
    }

    #[Testing]
    public function execute(): void
    {
        $objectName = self::APP_NAMESPACE . self::CLASS_NAME;

        $this->assertSame(Command::SUCCESS, $this->commandTester->execute([
            'factory' => self::CLASS_NAME,
        ]));

        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
        $this->assertFileExists(self::APP_PATH . self::FILE_NAME);

        /** @phpstan-ignore-next-line */
        $objClass = new ($objectName)();

        $this->assertIsObject($objClass);
        /** @phpstan-ignore-next-line */
        $this->assertInstanceOf($objectName, $objClass);
        $this->assertSame(self::METHOD, get_class_methods($objClass));
        /** @phpstan-ignore-next-line */
        $this->assertNull($objClass->definition());
    }

    #[Testing]
    public function executeDatabase(): void
    {
        $objectName = self::DB_NAMESPACE . self::CLASS_NAME;

        $this->assertSame(Command::SUCCESS, $this->commandTester->execute([
            'factory' => self::CLASS_NAME,
            '--database' => true,
        ]));

        $this->assertStringContainsString(self::OUTPUT_MESSAGE, $this->commandTester->getDisplay());
        $this->assertFileExists(self::DB_PATH . self::FILE_NAME);

        /** @phpstan-ignore-next-line */
        $objClass = new ($objectName)();

        $this->assertIsObject($objClass);
        /** @phpstan-ignore-next-line */
        $this->assertInstanceOf($objectName, $objClass);
        $this->assertSame(self::METHOD, get_class_methods($objClass));
        /** @phpstan-ignore-next-line */
        $this->assertNull($objClass->definition());
    }
}
