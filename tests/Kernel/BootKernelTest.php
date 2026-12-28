<?php

declare(strict_types=1);

namespace Tests\Kernel;

use Lion\Bundle\Kernel\BootKernel;
use Lion\Test\Test;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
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
                parent::__construct(
                    basePath: $this->basePath,
                    mutableEnv: true,
                    appIndex: false,
                    appEnvironment: BootKernel::KERNEL_TEST
                );
            }
        };

        $this->initReflection($bootKernel);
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
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function bootDatabaseWithoutConfigFile(): void
    {
        $this->getPrivateMethod('bootDatabase');

        $this->expectNotToPerformAssertions();
    }

    /**
     * @throws ReflectionException If the method does not exist.
     */
    #[Testing]
    #[RunInSeparateProcess]
    public function bootEmailWithEmptyConfig(): void
    {
        $content = <<<PHP
        <?php

        return [
            'default' => 'default',
            'accounts' => [
                env('MAIL_NAME', 'lion-bundle') => [
                'name' => env('MAIL_NAME', 'lion-bundle'),
                'type' => env('MAIL_TYPE', 'phpmailer'),
                'host' => env('MAIL_HOST', 'mailhog'),
                'username' => env('MAIL_USER_NAME', 'lion-bundle'),
                'password' => env('MAIL_PASSWORD', 'lion'),
                'port' => (int) env('MAIL_PORT', 1025),
                'encryption' => env('MAIL_ENCRYPTION', false),
                'debug' => env('MAIL_DEBUG', false),
                ],
            ],
        ];
        PHP;

        file_put_contents($this->tempBasePath . '/config/email.php', $content);

        $this->getPrivateMethod('bootEmail');

        $this->expectNotToPerformAssertions();
    }
}
