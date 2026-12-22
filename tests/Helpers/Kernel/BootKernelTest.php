<?php

declare(strict_types=1);

namespace Tests\Helpers\Kernel;

use Lion\Bundle\Helpers\Kernel\BootKernel;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\Test as Testing;
use ReflectionException;

class BootKernelTest extends Test
{
    private string $tempBasePath;

    protected function setUp(): void
    {
        $this->tempBasePath = sys_get_temp_dir() . '/lion-boot-kernel-' . uniqid('', true);

        mkdir($this->tempBasePath . '/config', 0777, true);

        $bootKernel = new class($this->tempBasePath) extends BootKernel {
            public function __construct(protected string $basePath)
            {
                parent::__construct($this->basePath);
            }
        };

        $this->initReflection($bootKernel);
    }

    protected function tearDown(): void
    {
        $this->rmdirRecursively($this->tempBasePath);
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    public function construct(): void
    {
        $this->assertSame($this->tempBasePath, $this->getPrivateProperty('basePath'));
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    public function bootDatabaseWithoutConfigFile(): void
    {
        $this->getPrivateMethod('bootDatabase');

        $this->expectNotToPerformAssertions();
    }

    /**
     * @throws ReflectionException
     */
    #[Testing]
    public function bootEmailWithEmptyConfig(): void
    {
        file_put_contents($this->tempBasePath . '/config/email.php', "<?php\n\nreturn [];\n");

        $this->getPrivateMethod('bootEmail');

        $this->expectNotToPerformAssertions();
    }
}
