<?php

declare(strict_types=1);

namespace Tests\Helpers\Console;

use Lion\Bundle\Helpers\Console\ConsoleKernel;
use Lion\Test\Test;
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

        $consoleKernel = new ConsoleKernel($this->tempBasePath, self::APP_NAME);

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
    public function forCli(): void
    {
        $kernel = ConsoleKernel::forCli($this->tempBasePath, self::APP_NAME);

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
    public function forNpm(): void
    {
        $kernel = ConsoleKernel::forNpm($this->tempBasePath, self::APP_NAME);

        $this->initReflection($kernel);

        /** @var string $bundleRoot */
        $bundleRoot = $this->getPrivateMethod('resolveBundleRoot');

        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
        $this->assertSame(self::APP_NAME, $this->getPrivateProperty('name'));
        $this->assertSame([
            $bundleRoot . '/src/LionBundle/Commands/Npm',
            $this->tempBasePath . '/src/LionBundle/Commands/Npm',
        ], $this->getPrivateProperty('commandDirectories'));
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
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
    public function resolveBundleRoot(): void
    {
        $resolvedPath = $this->getPrivateMethod('resolveBundleRoot');

        $this->assertIsString($resolvedPath);
        $this->assertNotSame('', $resolvedPath);
        $this->assertDirectoryExists($resolvedPath);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function loadEnv(): void
    {
        $envFile = $this->tempBasePath . '/.env';

        file_put_contents($envFile, "KERNEL_TEST_VAR=loaded_from_kernel\n");

        $this->getPrivateMethod('loadEnv');

        $this->assertSame('loaded_from_kernel', $_ENV['KERNEL_TEST_VAR'] ?? null);

        unset($_ENV['KERNEL_TEST_VAR']);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function loadEnvWithoutFile(): void
    {
        $this->getPrivateMethod('loadEnv');

        $this->assertNull($_ENV['KERNEL_TEST_VAR'] ?? null);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function bootDatabaseWithoutConfigFile(): void
    {
        $this->getPrivateMethod('bootDatabase');

        $this->expectNotToPerformAssertions();
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function bootDatabaseWithEmptyConfig(): void
    {
        file_put_contents($this->tempBasePath . '/config/database.php', "<?php\n\nreturn [];\n");

        $this->getPrivateMethod('bootDatabase');

        $this->expectNotToPerformAssertions();
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function bootEmailWithoutConfigFile(): void
    {
        $this->getPrivateMethod('bootEmail');

        $this->expectNotToPerformAssertions();
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function bootEmailWithEmptyConfig(): void
    {
        file_put_contents($this->tempBasePath . '/config/email.php', "<?php\n\nreturn [];\n");

        $this->getPrivateMethod('bootEmail');

        $this->expectNotToPerformAssertions();
    }
}
