<?php

declare(strict_types=1);

namespace Tests\Helpers\Class;

use Lion\Bundle\Commands\Lion\New\AESCommand;
use Lion\Bundle\Commands\Lion\New\ClassCommand;
use Lion\Bundle\Helpers\Class\ClassFinder;
use Lion\Bundle\Helpers\Class\ClassRegistry;
use Lion\Command\Command;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;

class ClassRegistryTest extends Test
{
    private ClassRegistry $registry;
    private string $tempDirectory;

    protected function setUp(): void
    {
        $this->tempDirectory = sys_get_temp_dir() . '/lion-class-registry-' . uniqid('', true);

        mkdir($this->tempDirectory . '/Commands', 0777, true);

        $this->registry = new ClassRegistry();

        $this->initReflection($this->registry);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDirectory);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function construct(): void
    {
        $this->assertInstanceOf(ClassFinder::class, $this->getPrivateProperty('finder'));
        $this->assertSame([], $this->getPrivateProperty('directories'));
        $this->assertSame([], $this->getPrivateProperty('classes'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function addDirectories(): void
    {
        $directories = [
            $this->tempDirectory . '/Commands',
            $this->tempDirectory . '/Extra',
        ];

        $result = $this->registry->addDirectories($directories);

        $this->assertSame($this->registry, $result);
        $this->assertSame($directories, $this->getPrivateProperty('directories'));
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function resolveWithRegisteredClassesAndDeduplication(): void
    {
        $this->setPrivateProperty('classes', [
            AESCommand::class,
            ClassCommand::class,
            AESCommand::class,
        ]);

        $resolved = $this->registry->resolve(Command::class);

        $this->assertSame([
            AESCommand::class,
            ClassCommand::class,
        ], $resolved);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected
     * class.
     */
    #[Testing]
    public function resolveWithDiscoveredClasses(): void
    {
        $commandsDir = $this->tempDirectory . '/Commands';

        $className = 'RegistrySampleCommand_' . uniqid();

        $fileContent = <<<PHP
        <?php

        declare(strict_types=1);

        namespace Tests\Fixtures\Console;

        use Lion\Command\Command;

        final class {$className} extends Command
        {
        }
        PHP;

        file_put_contents($commandsDir . '/' . $className . '.php', $fileContent);

        eval(substr($fileContent, 5));

        $this->setPrivateProperty('classes', [AESCommand::class]);

        $resolved = $this->registry
            ->addDirectories([$commandsDir])
            ->resolve(Command::class);

        $this->assertContains(AESCommand::class, $resolved);
        $this->assertContains('Tests\\Fixtures\\Console\\' . $className, $resolved);
        $this->assertCount(2, $resolved);
    }

    #[Testing]
    public function resolveWithEmptyDirectoriesAndClasses(): void
    {
        $resolved = $this->registry->resolve(Command::class);

        $this->assertSame([], $resolved);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . '/' . $item;

            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
