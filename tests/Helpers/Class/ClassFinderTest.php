<?php

declare(strict_types=1);

namespace Tests\Helpers\Class;

use Lion\Bundle\Helpers\Class\ClassFinder;
use Lion\Command\Command;
use Lion\Files\Store;
use Lion\Route\Interface\MiddlewareInterface;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;
use stdClass;

class ClassFinderTest extends Test
{
    private ClassFinder $classFinder;
    private string $tempDirectory;

    protected function setUp(): void
    {
        $this->tempDirectory = sys_get_temp_dir() . '/lion-class-finder-' . uniqid('', true);

        mkdir($this->tempDirectory . '/Sub', 0777, true);

        $this->classFinder = new ClassFinder();

        $this->initReflection($this->classFinder);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDirectory);
    }

    /**
     * @throws ReflectionException If the property does not exist in the reflected class.
     */
    #[Testing]
    public function construct(): void
    {
        $this->assertInstanceOf(Store::class, $this->getPrivateProperty('store'));
    }

    #[Testing]
    public function findIgnoresNonExistentDirectoriesAndNonPhpFiles(): void
    {
        file_put_contents($this->tempDirectory . '/README.md', '# Not PHP');

        file_put_contents($this->tempDirectory . '/data.json', '{"ok": true}');

        $result = $this->classFinder->find([
            $this->tempDirectory . '/DoesNotExist',
            $this->tempDirectory,
        ], Command::class);

        $this->assertSame([], $result);
    }

    #[Testing]
    public function findDiscoversCommandsAndIgnoresAbstractOrNonMatchingClasses(): void
    {
        $suffix = uniqid();

        $commandClass = 'FinderSampleCommand_' . $suffix;

        $abstractClass = 'FinderAbstractCommand_' . $suffix;

        $plainClass = 'FinderPlainClass_' . $suffix;

        $commandCode = <<<PHP
        <?php

        declare(strict_types=1);

        namespace Tests\Fixtures\Finder;

        use Lion\Command\Command;

        final class {$commandClass} extends Command
        {
        }
        PHP;

        $abstractCode = <<<PHP
        <?php

        declare(strict_types=1);

        namespace Tests\Fixtures\Finder;

        use Lion\Command\Command;

        abstract class {$abstractClass} extends Command
        {
        }
        PHP;

        $plainCode = <<<PHP
        <?php

        declare(strict_types=1);

        namespace Tests\Fixtures\Finder;

        final class {$plainClass}
        {
        }
        PHP;

        file_put_contents($this->tempDirectory . '/' . $commandClass . '.php', $commandCode);

        file_put_contents($this->tempDirectory . '/Sub/' . $abstractClass . '.php', $abstractCode);

        file_put_contents($this->tempDirectory . '/Sub/' . $plainClass . '.php', $plainCode);

        eval(substr($commandCode, 5));

        eval(substr($abstractCode, 5));

        eval(substr($plainCode, 5));

        $result = $this->classFinder->find([$this->tempDirectory], Command::class);

        $this->assertSame([
            'Tests\\Fixtures\\Finder\\' . $commandClass,
        ], $result);
    }

    #[Testing]
    public function findDiscoversMiddlewareByInterface(): void
    {
        $suffix = uniqid();

        $middlewareClass = 'FinderSampleMiddleware_' . $suffix;

        $middlewareCode = <<<PHP
        <?php

        declare(strict_types=1);

        namespace Tests\Fixtures\Finder;

        use Lion\Route\Interface\MiddlewareInterface;

        final class {$middlewareClass} implements MiddlewareInterface
        {
            public function process(): void
            {
            }
        }
        PHP;

        file_put_contents($this->tempDirectory . '/' . $middlewareClass . '.php', $middlewareCode);

        eval(substr($middlewareCode, 5));

        $result = $this->classFinder->find([$this->tempDirectory], MiddlewareInterface::class);

        $this->assertSame([
            'Tests\\Fixtures\\Finder\\' . $middlewareClass,
        ], $result);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function extractFqcnWithAnonymousAndClassConstTokens(): void
    {
        $suffix = uniqid();

        $realClass = 'FinderTokenCommand_' . $suffix;

        $filePath = $this->tempDirectory . '/' . $realClass . '.php';

        $code = <<<PHP
        <?php

        declare(strict_types=1);

        namespace Tests\Fixtures\Finder;

        use Lion\Command\Command;

        final class {$realClass} extends Command
        {
            public function demo(): void
            {
                \$classRef = self::class;
                \$anon = new class () extends Command {};
                unset(\$classRef, \$anon);
            }
        }
        PHP;

        file_put_contents($filePath, $code);

        $fqcn = $this->getPrivateMethod('extractFqcn', ['file' => $filePath]);

        $this->assertSame('Tests\\Fixtures\\Finder\\' . $realClass, $fqcn);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function extractFqcnReturnsNullWhenNoClassExists(): void
    {
        $filePath = $this->tempDirectory . '/helpers.php';

        file_put_contents($filePath, "<?php\n\ndeclare(strict_types=1);\n\nfunction sampleHelper(): void {}\n");

        $fqcn = $this->getPrivateMethod('extractFqcn', ['file' => $filePath]);

        $this->assertNull($fqcn);
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    public function matchesType(): void
    {
        $this->assertFalse($this->getPrivateMethod('matchesType', [
            'fqcn' => stdClass::class,
            'baseType' => Command::class,
        ]));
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
