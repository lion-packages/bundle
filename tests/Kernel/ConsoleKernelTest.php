<?php

declare(strict_types=1);

namespace Tests\Kernel;

use Lion\Bundle\Kernel\ConsoleKernel;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;

class ConsoleKernelTest extends Test
{
    private const string APP_NAME = 'Lion-Bundle';

    private string $tempBasePath;

    protected function setUp(): void
    {
        $this->tempBasePath = sys_get_temp_dir() . '/lion-console-kernel-' . uniqid('', true);

        mkdir($this->tempBasePath . '/config', 0777, true);

        mkdir($this->tempBasePath . '/src/LionBundle/Commands/Lion', 0777, true);

        mkdir($this->tempBasePath . '/src/LionBundle/Commands/Npm', 0777, true);

        mkdir($this->tempBasePath . '/app/Console/Commands', 0777, true);

        $consoleKernel = new ConsoleKernel(
            basePath: $this->tempBasePath,
            mutableEnv: true,
            name: self::APP_NAME
        );

        $this->initReflection($consoleKernel);
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively($this->tempBasePath);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function construct(): void
    {
        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertSame(self::APP_NAME, $this->getPrivateProperty('name'));
        $this->assertSame([], $this->getPrivateProperty('commandDirectories'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function constructTrimsBasePath(): void
    {
        $kernel = new ConsoleKernel(
            basePath: '  ' . $this->tempBasePath . '  ',
            mutableEnv: true,
            name: self::APP_NAME
        );

        $this->initReflection($kernel);

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function forCli(): void
    {
        $kernel = ConsoleKernel::forCli(
            basePath: $this->tempBasePath,
            mutableEnv: true,
            name: self::APP_NAME
        );

        $this->initReflection($kernel);

        /** @var string $bundleRoot */
        $bundleRoot = $this->getPrivateMethod('resolveBundleRoot');

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertSame(self::APP_NAME, $this->getPrivateProperty('name'));
        $this->assertSame([
            $bundleRoot . '/src/LionBundle/Commands/Lion',
            $this->tempBasePath . '/src/LionBundle/Commands/Lion',
            $this->tempBasePath . '/app/Console/Commands',
        ], $this->getPrivateProperty('commandDirectories'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function forNpm(): void
    {
        $kernel = ConsoleKernel::forNpm(
            basePath: $this->tempBasePath,
            mutableEnv: true,
            name: self::APP_NAME
        );

        $this->initReflection($kernel);

        /** @var string $bundleRoot */
        $bundleRoot = $this->getPrivateMethod('resolveBundleRoot');

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertSame(self::APP_NAME, $this->getPrivateProperty('name'));
        $this->assertSame([
            $bundleRoot . '/src/LionBundle/Commands/Npm',
            $this->tempBasePath . '/src/LionBundle/Commands/Npm',
            $this->tempBasePath . '/app/Console/Commands/Npm',
        ], $this->getPrivateProperty('commandDirectories'));
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function defaultCommandDirectories(): void
    {
        $directories = $this->getPrivateMethod('defaultCommandDirectories');

        $bundleRoot = $this->getPrivateMethod('resolveBundleRoot');

        $this->assertSame([
            $bundleRoot . '/src/LionBundle/Commands/Lion',
            $this->tempBasePath . '/src/LionBundle/Commands/Lion',
            $this->tempBasePath . '/app/Console/Commands',
        ], $directories);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function resolveBundleRoot(): void
    {
        $resolvedPath = $this->getPrivateMethod('resolveBundleRoot');

        $this->assertIsString($resolvedPath);
        $this->assertNotSame('', $resolvedPath);
        $this->assertDirectoryExists($resolvedPath);
    }
}
