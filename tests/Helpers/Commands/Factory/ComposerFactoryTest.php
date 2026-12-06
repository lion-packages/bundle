<?php

declare(strict_types=1);

namespace Tests\Helpers\Commands\Factory;

use DI\DependencyException;
use DI\NotFoundException;
use Lion\Bundle\Helpers\Commands\Factory\ComposerFactory;
use Lion\Bundle\Interface\CommandFactoryInterface;
use Lion\Dependency\Injection\Container;
use Lion\Files\Store;
use Lion\Helpers\Arr;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use stdClass;

class ComposerFactoryTest extends Test
{
    private const string COMPOSER_JSON = './composer.json';

    private ComposerFactory $composerFactory;

    /**
     * @throws DependencyException Error while resolving the entry.
     * @throws NotFoundException No entry found for the given name.
     */
    protected function setUp(): void
    {
        /** @var ComposerFactory $composerFactory */
        $composerFactory = new Container()->resolve(ComposerFactory::class);

        $this->composerFactory = $composerFactory;

        $this->initReflection($this->composerFactory);
    }

    private function getComposerJson(): stdClass
    {
        /** @var string $file */
        $file = new Store()->get(self::COMPOSER_JSON);

        /** @var stdClass $json */
        $json = json_decode($file);

        return $json;
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected class.
     */
    #[Testing]
    public function setArr(): void
    {
        $this->assertInstanceOf(ComposerFactory::class, $this->composerFactory->setArr(new Arr()));
        $this->assertInstanceOf(Arr::class, $this->getPrivateProperty('arr'));
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function getLockedPackages(): void
    {
        $packages = $this->getPrivateMethod('getLockedPackages');

        $this->assertIsArray($packages);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected class.
     */
    #[Testing]
    public function libraries(): void
    {
        $result = $this->composerFactory->libraries($this->getComposerJson());

        $this->assertInstanceOf(CommandFactoryInterface::class, $result);

        $libraries = $this->getPrivateProperty('libraries');

        $this->assertIsArray($libraries);
        $this->assertNotEmpty($libraries);
    }

    #[Testing]
    public function getLibraries(): void
    {
        $libraries = $this->composerFactory
            ->libraries($this->getComposerJson())
            ->getLibraries();

        $this->assertNotEmpty($libraries);
    }

    #[Testing]
    public function getCountFactory(): void
    {
        $count = $this->composerFactory
            ->libraries($this->getComposerJson())
            ->getCount();

        $this->assertGreaterThanOrEqual(0, $count);
    }
}
